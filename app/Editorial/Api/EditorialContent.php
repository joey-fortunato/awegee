<?php

namespace App\Editorial\Api;

use App\Editorial\Edition;
use App\Editorial\Workflow;
use App\Models\EditorialEntry;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EditorialContent
{
    public function __construct(private Edition $edition, private Workflow $workflow, private IntegrationAccess $access) {}

    public function create(Request $request, string $kind): JsonResponse
    {
        $integration = $this->access->authorize($request);
        $data = $request->validate([
            'language' => ['required', Rule::in(['pt', 'en'])],
            'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:100'],
            'title' => ['required', 'string', 'max:250'],
        ]);

        $entry = DB::transaction(function () use ($data, $kind, $integration): EditorialEntry {
            $entry = $this->edition->createDraft($kind, $data['language'], $data['slug'], $data['title']);
            if ($entry->wasRecentlyCreated) {
                DB::table('editorial_revisions')->insert([
                    'entry_id' => $entry->id, 'user_id' => $integration->user_id, 'integration_id' => $integration->id,
                    'event' => 'created', 'revision' => $entry->draft_revision,
                    'payload' => $entry->getRawOriginal('draft'), 'created_at' => now(),
                ]);
            }

            return $entry;
        });

        return response()->json(['data' => $this->resource($entry)], $entry->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, string $entry, string $locale, string $kind): JsonResponse
    {
        $this->access->authorize($request);
        $version = $this->version($kind, $entry, $locale);

        return response()->json(['data' => $this->resource($version)]);
    }

    public function update(Request $request, string $entry, string $locale, string $kind): JsonResponse
    {
        $integration = $this->access->authorize($request);
        $version = $this->version($kind, $entry, $locale);
        $data = $request->validate(['revision' => ['required', 'uuid']]);
        $this->revise($version, $data['revision'], fn () => $this->workflow->save(
            $version, array_replace($version->draft, $request->all()), $integration->user_id, integration: $integration->id,
        ));

        return response()->json(['data' => $this->resource($version->refresh())]);
    }

    public function publish(Request $request, string $entry, string $locale, string $kind): JsonResponse
    {
        $integration = $this->access->authorize($request, publish: true);
        $version = $this->version($kind, $entry, $locale);
        $data = $request->validate(['revision' => ['required', 'uuid']]);
        if ($version->published_revision !== $data['revision']) {
            $this->revise($version, $data['revision'], fn () => $this->workflow->publish(
                $version, $data['revision'], $integration->user_id, $integration->id,
            ));
        }

        return response()->json(['data' => [
            'id' => $version->id, 'language' => $version->language, 'url' => '/'.$version->route,
            'revision' => $data['revision'], 'published_at' => $version->refresh()->published_at?->toISOString(),
        ]]);
    }

    private function revise(EditorialEntry $entry, string $revision, Closure $apply): void
    {
        abort_unless($entry->draft_revision === $revision, 409, 'Esta revisão já foi substituída.');
        try {
            $apply();
        } catch (ValidationException $exception) {
            abort_unless($entry->refresh()->draft_revision === $revision, 409, 'Esta revisão já foi substituída.');

            throw $exception;
        }
    }

    private function version(string $kind, string $id, string $locale): EditorialEntry
    {
        $entry = EditorialEntry::query()->where('kind', $kind)->findOrFail($id);

        return EditorialEntry::query()->where('kind', $kind)->where('key', $entry->key)->where('language', $locale)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function resource(EditorialEntry $entry): array
    {
        $template = $this->edition->template($entry->template);

        return [
            'id' => $entry->id, 'kind' => $entry->kind, 'language' => $entry->language, 'url' => '/'.$entry->route,
            'draft' => $entry->draft, 'revision' => $entry->draft_revision, 'published_revision' => $entry->published_revision,
            'block_types' => array_map(fn (array $block): array => Arr::except($block, ['markup']), $template['blocks'] ?? []),
        ];
    }
}
