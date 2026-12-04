<?php

namespace App\Editorial;

use App\Models\EditorialEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Workflow
{
    public function __construct(private Edition $edition, private Categories $categories) {}

    /** @param array<string, mixed> $input */
    public function save(EditorialEntry $entry, array $input, int $actor, string $event = 'saved', ?string $integration = null): void
    {
        $data = Validator::make($input, [
            'revision' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:250'],
            'description' => ['nullable', 'string', 'max:600'],
            'blocks' => ['required', 'array', 'max:40'],
            'blocks.*.id' => ['required', 'string', 'max:64', 'distinct'],
            'blocks.*.type' => ['required', 'string'],
            'blocks.*.visible' => ['required', 'boolean'],
            'blocks.*.fields' => ['present', 'array'],
            'menu' => ['sometimes', 'array', 'max:6'],
            'menu.*.label' => ['required', 'string', 'max:32'],
            'menu.*.url' => ['required', 'string', 'max:2048'],
            'menu.*.area' => ['required', 'in:both,desktop,mobile'],
            'hero' => ['sometimes', 'array:mode,articles'],
            'hero.mode' => ['required_with:hero', 'in:latest,manual'],
            'hero.articles' => ['array', 'max:'.Hero::LIMIT],
            'hero.articles.*' => ['uuid', 'distinct', Rule::exists('editorial_entries', 'id')
                ->where('kind', 'article')->where('language', $entry->language)],
        ])->validate();

        $template = $this->edition->template($entry->template);
        abort_if($template === null, 404);
        $definitions = array_column($template['blocks'], null, 'key');
        $blocks = [];
        $used = [];
        $previousBlocks = array_column($entry->draft['blocks'], null, 'id');
        foreach ($data['blocks'] as $index => $block) {
            $definition = $definitions[$block['type']] ?? null;
            if (! $definition) {
                throw ValidationException::withMessages(['blocks' => 'Escolha um bloco do modelo editorial.']);
            }
            if (isset($used[$block['type']]) && ! ($definition['repeatable'] ?? false)) {
                throw ValidationException::withMessages(['blocks' => 'Este bloco só pode ser usado uma vez na página.']);
            }
            $used[$block['type']] = true;

            $fields = [];
            foreach ($definition['fields'] as $key => $field) {
                $value = $block['fields'][$key] ?? '';
                $limit = $field['type'] === 'long' ? 20000 : 2048;
                if (! is_string($value) || mb_strlen($value) > $limit || ! $this->validField($field['type'], $value)
                    || (isset($field['options']) && ! in_array($value, $field['options'], true))) {
                    throw ValidationException::withMessages(["blocks.$index.fields.$key" => 'Reveja o valor deste campo.']);
                }

                if ($block['type'] === 'heading' && $key === 'f4' && $entry->kind === 'article') {
                    $value = $this->categories->slug($value);
                    $previous = $previousBlocks[$block['id']]['fields']['f4'] ?? '';
                    if ($value !== '' && $value !== $this->categories->slug($previous)
                        && ! isset($this->categories->published($entry->language)[$value])) {
                        throw ValidationException::withMessages(["blocks.$index.fields.$key" => 'Escolha uma categoria publicada neste idioma.']);
                    }
                }

                $fields[$key] = $value;
            }

            $blocks[] = ['id' => $block['id'], 'type' => $block['type'], 'visible' => (bool) $block['visible'], 'fields' => $fields];
        }

        if ($entry->kind === 'layout' && (array_column($blocks, 'type') !== array_keys($definitions) || in_array(false, array_column($blocks, 'visible'), true))) {
            throw ValidationException::withMessages(['blocks' => 'Mantenha a estrutura do cabeçalho, menu móvel e rodapé.']);
        }

        $draft = ['title' => $data['title'], 'description' => $data['description'] ?? '', 'blocks' => $blocks];
        if ($entry->key === 'home') {
            $mode = $data['hero']['mode'] ?? 'latest';
            $draft['hero'] = ['mode' => $mode, 'articles' => $mode === 'manual' ? array_values($data['hero']['articles'] ?? []) : []];
        }
        if ($entry->kind === 'layout') {
            $draft['menu'] = array_values($data['menu'] ?? []);
            foreach ($draft['menu'] as $index => $item) {
                if (! $this->validField('url', $item['url'])) {
                    throw ValidationException::withMessages(["menu.$index.url" => 'Introduza um endereço válido.']);
                }
            }
        }

        $entry->draft = $draft;
        $this->compareAndSave($entry, $data['revision'], [
            'draft' => $entry->getAttributes()['draft'],
            'draft_revision' => Str::uuid()->toString(),
        ], $actor, $event, $integration);
    }

    public function publish(EditorialEntry $entry, string $revision, int $actor, ?string $integration = null): void
    {
        if ($entry->draft_revision !== $revision) {
            throw ValidationException::withMessages(['revision' => 'Esta revisão mudou. Actualize a página antes de publicar.']);
        }

        if ($entry->draft_revision === $revision && $entry->published_revision === $revision) {
            return;
        }

        if (str_ends_with($entry->template, ':@'.$entry->kind) && in_array($entry->kind, ['article', 'issue', 'page'], true)) {
            $blocks = $this->edition->visibleBlocks($entry->draft);
            $title = $blocks->firstWhere('type', 'heading')['fields']['f1'] ?? '';
            $body = $blocks->where('type', 'body')->pluck('fields.f2')->implode(' ');
            if (trim($title) === '' || trim($body) === '') {
                throw ValidationException::withMessages(['revision' => 'Preencha o título e o texto em blocos visíveis antes de publicar.']);
            }
        }

        $this->compareAndSave($entry, $revision, [
            'published' => $entry->getRawOriginal('draft'),
            'published_revision' => $revision,
            'published_at' => now(),
        ], $actor, 'published', $integration);
    }

    public function restore(EditorialEntry $entry, string $revision, string $source, int $actor): void
    {
        $payload = DB::table('editorial_revisions')->where('entry_id', $entry->id)
            ->where('revision', $source)->latest('id')->value('payload');
        abort_unless(is_string($payload), 404);
        $draft = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        $this->save($entry, [...$draft, 'revision' => $revision], $actor, 'restored');
    }

    public function archive(EditorialEntry $entry, string $revision, int $actor): void
    {
        abort_if($entry->kind === 'layout' || $entry->key === 'home' || $entry->published_at === null, 422);
        $this->compareAndSave($entry, $revision, [
            'published' => null,
            'published_revision' => null,
            'published_at' => null,
            'draft_revision' => Str::uuid()->toString(),
        ], $actor, 'archived');
    }

    /** @param array<string, mixed> $changes */
    private function compareAndSave(EditorialEntry $entry, string $revision, array $changes, int $actor, string $event, ?string $integration = null): void
    {
        DB::transaction(function () use ($entry, $revision, $changes, $actor, $event, $integration): void {
            $query = EditorialEntry::query()->whereKey($entry->getKey())->where('draft_revision', $revision);
            if ($event === 'published') {
                $query->where(fn ($query) => $query->whereNull('published_revision')->orWhere('published_revision', '!=', $revision));
            }

            if ($query->update($changes)) {
                DB::table('editorial_revisions')->insert([
                    'entry_id' => $entry->getKey(), 'user_id' => $actor, 'event' => $event,
                    'integration_id' => $integration,
                    'revision' => $changes['draft_revision'] ?? $revision,
                    'payload' => $changes['draft'] ?? $changes['published'] ?? $entry->getRawOriginal('draft'),
                    'created_at' => now(),
                ]);

                return;
            }

            if ($event === 'published' && EditorialEntry::query()->whereKey($entry->getKey())->where('published_revision', $revision)->exists()) {
                return;
            }

            throw ValidationException::withMessages(['revision' => 'Esta revisão mudou. Actualize a página antes de voltar a guardar ou publicar.']);
        });
    }

    private function validField(string $type, string $value): bool
    {
        if (! in_array($type, ['url', 'image'], true) || $value === '') {
            return true;
        }

        if (preg_match('/[\x00-\x20\x7f\\\\]/u', $value)) {
            return false;
        }

        return (bool) preg_match('~^(?:/(?!/)|\#|https?://|mailto:|tel:)~i', $value);
    }
}
