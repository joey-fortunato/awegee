<?php

namespace App\Editorial;

use App\Models\EditorialEntry;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class Cms
{
    public function index(): InertiaResponse
    {
        return Inertia::render('cms/index', [
            'entries' => EditorialEntry::query()->orderBy('kind')->orderBy('route')->get()
                ->map(fn (EditorialEntry $entry): array => [
                    'id' => $entry->id, 'title' => $entry->draft['title'], 'route' => $entry->route,
                    'kind' => $entry->kind, 'language' => $entry->language, 'published' => $entry->published_at !== null,
                    'pending' => $entry->draft_revision !== $entry->published_revision,
                ]),
        ]);
    }

    public function create(Request $request, Edition $edition): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['article', 'issue', 'page'])],
            'language' => ['required', Rule::in(['pt', 'en'])],
            'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:100'],
            'title' => ['required', 'string', 'max:250'],
        ]);

        $prefix = match ($data['kind']) {
            'article' => 'artigo/',
            'issue' => 'newsletter/edicoes/',
            default => 'paginas/',
        };
        $key = $prefix.$data['slug'];
        $language = $data['language'];
        $route = match (true) {
            $language === 'pt' => $key,
            $data['kind'] === 'article' => $key.'/en',
            default => 'en/'.$key,
        };
        $template = $language.':@'.$data['kind'];
        $draft = $edition->defaults($edition->template($template));
        $draft['title'] = $data['title'];
        $draft['blocks'][0]['fields']['f1'] = $data['title'];

        $entry = EditorialEntry::query()->firstOrCreate(['key' => $key, 'language' => $language], [
            'kind' => $data['kind'], 'route' => $route, 'template' => $template,
            'draft' => $draft, 'draft_revision' => Str::uuid()->toString(),
        ]);

        return to_route('cms.edit', $entry);
    }

    public function edit(EditorialEntry $entry, Edition $edition): InertiaResponse
    {
        $template = $edition->template($entry->template);
        $other = EditorialEntry::query()->where('key', $entry->key)->where('language', '!=', $entry->language)->first();

        return Inertia::render('cms/edit', [
            'entry' => $entry->only(['id', 'draft', 'draft_revision', 'published_revision', 'published_at', 'kind', 'route', 'language']),
            'definitions' => array_map(fn (array $block): array => Arr::except($block, ['markup']), $template['blocks']),
            'canPublish' => Gate::allows('awegee-publish'),
            'other' => $other?->only(['id', 'language']),
            'history' => DB::table('editorial_revisions')->where('entry_id', $entry->id)
                ->leftJoin('users', 'users.id', '=', 'editorial_revisions.user_id')
                ->latest('editorial_revisions.id')->limit(25)
                ->get(['editorial_revisions.id', 'revision', 'event', 'editorial_revisions.created_at', 'users.name']),
        ]);
    }

    public function update(Request $request, EditorialEntry $entry, Workflow $workflow): RedirectResponse
    {
        $workflow->save($entry, $request->all(), (int) $request->user()->getAuthIdentifier());

        return to_route('cms.edit', $entry)->with('status', 'Rascunho guardado.');
    }

    public function preview(EditorialEntry $entry, PublicSite $site): Response
    {
        if ($entry->kind === 'layout') {
            $home = EditorialEntry::query()->where('key', 'home')->where('language', $entry->language)->firstOrFail();

            return $site->render($home, $home->published ?? $home->draft, layoutDraft: $entry->draft)
                ->header('Cache-Control', 'private, no-store');
        }

        return $site->render($entry, $entry->draft)->header('Cache-Control', 'private, no-store');
    }

    public function publish(Request $request, EditorialEntry $entry, Workflow $workflow): RedirectResponse
    {
        $data = $request->validate(['revision' => ['required', 'uuid']]);
        $workflow->publish($entry, $data['revision'], (int) $request->user()->getAuthIdentifier());

        return to_route('cms.edit', $entry)->with('status', 'Revisão publicada.');
    }

    public function contacts(): InertiaResponse
    {
        return Inertia::render('cms/contacts', [
            'contacts' => NewsletterSubscriber::query()->latest()->orderBy('id')->paginate(25),
        ]);
    }

    public function restore(Request $request, EditorialEntry $entry, Workflow $workflow): RedirectResponse
    {
        $data = $request->validate(['revision' => ['required', 'uuid'], 'source' => ['required', 'uuid']]);
        $workflow->restore($entry, $data['revision'], $data['source'], (int) $request->user()->getAuthIdentifier());

        return to_route('cms.edit', $entry);
    }

    public function archive(Request $request, EditorialEntry $entry, Workflow $workflow): RedirectResponse
    {
        $data = $request->validate(['revision' => ['required', 'uuid']]);
        $workflow->archive($entry, $data['revision'], (int) $request->user()->getAuthIdentifier());

        return to_route('cms.edit', $entry);
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): RedirectResponse
    {
        NewsletterSubscriber::query()->whereKey($subscriber->getKey())->whereNull('unsubscribed_at')
            ->update(['unsubscribed_at' => now()]);

        return back();
    }
}
