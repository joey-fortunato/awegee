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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class Cms
{
    public function index(Request $request, string $section = ''): InertiaResponse
    {
        $entries = EditorialEntry::query();
        $title = match ($section) {
            'articles' => 'Artigos', 'categories' => 'Categorias', 'authors' => 'Autores',
            'homepage' => 'Homepage', 'pages' => 'Páginas', 'issues' => 'Newsletters',
            'header' => 'Header e navegação', 'footer' => 'Footer', default => 'Conteúdos',
        };
        match ($section) {
            'articles' => $entries->where('kind', 'article'),
            'categories' => $entries->where('kind', 'category'),
            'authors' => $entries->whereLike('route', 'autores/%'),
            'homepage' => $entries->where('key', 'home'),
            'pages' => $entries->where('kind', 'page')->where('key', '!=', 'home')->whereNotLike('route', '%autores/%'),
            'issues' => $entries->where('kind', 'issue'),
            'header', 'footer' => $entries->where('kind', 'layout'),
            default => null,
        };
        if (in_array($section, ['header', 'footer'], true)) {
            Gate::authorize('awegee-admin');
        } elseif (Gate::denies('awegee-admin')) {
            $entries->where('kind', '!=', 'layout');
        }

        $parameters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'language' => ['nullable', Rule::in(['pt', 'en'])],
            'kind' => ['nullable', Rule::in(['article', 'category', 'issue', 'layout', 'page'])],
            'state' => ['nullable', Rule::in(['published', 'draft', 'pending'])],
            'sort' => ['nullable', Rule::in(['updated', 'title'])],
            'scope' => ['nullable', Rule::in(['editorial'])],
        ]);
        $filters = ['q' => '', 'language' => '', 'kind' => '', 'state' => '', 'sort' => 'updated', ...array_filter($parameters)];
        if ($section === '' && ($filters['scope'] ?? null) === 'editorial') {
            $entries->whereIn('kind', ['article', 'issue', 'page'])->where('route', '!=', '404.html');
        }
        if ($filters['language'] !== '') {
            $entries->where('language', $filters['language']);
        }
        if ($section === '' && $filters['kind'] !== '') {
            $entries->where('kind', $filters['kind']);
        }
        if ($filters['q'] !== '') {
            $needle = '%'.$filters['q'].'%';
            $entries->where(fn ($query) => $query->whereLike('draft->title', $needle)->orWhereLike('route', $needle));
        }
        $counts = [
            'all' => (clone $entries)->count(),
            'published' => (clone $entries)->whereNotNull('published_at')->count(),
            'draft' => (clone $entries)->whereNull('published_at')->count(),
            'pending' => (clone $entries)->whereNotNull('published_at')->whereColumn('draft_revision', '!=', 'published_revision')->count(),
        ];
        match ($filters['state']) {
            'published' => $entries->whereNotNull('published_at'),
            'draft' => $entries->whereNull('published_at'),
            'pending' => $entries->whereNotNull('published_at')->whereColumn('draft_revision', '!=', 'published_revision'),
            default => null,
        };
        if ($filters['sort'] === 'title') {
            $entries->orderBy('draft->title');
        } else {
            $entries->latest('updated_at');
        }

        return Inertia::render('cms/index', [
            'section' => $section,
            'title' => $title,
            'filters' => $filters,
            'canDeleteCategories' => Gate::allows('awegee-publish'),
            'counts' => $counts,
            'entries' => $entries->orderBy('route')->paginate(20)->withQueryString()
                ->through(fn (EditorialEntry $entry): array => [
                    'id' => $entry->id, 'title' => $entry->draft['title'], 'route' => $entry->route,
                    'kind' => $entry->kind, 'language' => $entry->language, 'published' => $entry->published_at !== null,
                    'pending' => $entry->draft_revision !== $entry->published_revision,
                    'updated' => $entry->updated_at?->toISOString(), 'revision' => $entry->draft_revision,
                ]),
        ]);
    }

    public function create(Request $request, Edition $edition): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['article', 'category', 'issue', 'page'])],
            'language' => ['required', Rule::in(['pt', 'en'])],
            'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:100'],
            'title' => ['required', 'string', 'max:250'],
        ]);

        $entry = $edition->createDraft($data['kind'], $data['language'], $data['slug'], $data['title']);
        if ($data['kind'] === 'category' && ! $entry->wasRecentlyCreated) {
            throw ValidationException::withMessages(['slug' => 'Já existe uma categoria com este identificador neste idioma.']);
        }

        return to_route('cms.edit', $entry);
    }

    public function edit(EditorialEntry $entry, Edition $edition, Hero $hero, PublicSite $site, Categories $categories): InertiaResponse
    {
        $this->authorizeEntry($entry);
        $template = $edition->template($entry->template);
        $other = EditorialEntry::query()->where('key', $entry->key)->where('language', '!=', $entry->language)->first();

        $definitions = $this->definitions($template['blocks'], $entry->kind === 'layout' ? $this->area() : null);
        $categoryOptions = null;
        if ($entry->kind === 'article' && str_ends_with($entry->template, ':@article')) {
            $categoryOptions = $categories->published($entry->language);
            $draft = $entry->draft;
            foreach ($draft['blocks'] as &$block) {
                if ($block['type'] === 'heading') {
                    $block['fields']['f4'] = $categories->slug($block['fields']['f4'] ?? '');
                }
            }
            unset($block);
            $entry->draft = $draft;
        }
        if ($entry->kind === 'category') {
            foreach ($definitions as &$definition) {
                if ($definition['key'] === 'section-1') {
                    $definition['name'] = 'Cabeçalho da categoria';
                    $definition['fields'] = Arr::except($definition['fields'], ['f3', 'f4', 'f5']);
                }
            }
            unset($definition);
        }
        $heroSettings = null;
        if ($entry->key === 'home') {
            foreach ($definitions as &$definition) {
                if ($definition['key'] === Hero::BLOCK) {
                    $definition['name'] = 'Destaques da homepage';
                    $definition['fields'] = [];
                }
            }
            unset($definition);

            $heroSettings = [
                'block' => Hero::BLOCK,
                'limit' => Hero::LIMIT,
                'articles' => $hero->articles($entry->language)->get()->map(function (EditorialEntry $article) use ($site): array {
                    $summary = $site->summary($article);
                    $label = $summary['title'];
                    if (str_starts_with($label, 'Lorem ipsum') && $summary['alt'] !== '') {
                        $label = $summary['alt'];
                    }

                    return ['id' => $article->id, 'label' => $summary['category'] === '' ? $label : $summary['category'].' · '.$label];
                }),
            ];
        }

        return Inertia::render('cms/edit', [
            'entry' => $entry->only(['id', 'draft', 'draft_revision', 'published_revision', 'published_at', 'kind', 'route', 'language']),
            'definitions' => $definitions,
            'heroSettings' => $heroSettings,
            'categoryOptions' => $categoryOptions === null ? null : (object) $categoryOptions,
            'canPublish' => Gate::allows('awegee-publish'),
            'other' => $other?->only(['id', 'language']),
            'area' => $entry->kind === 'layout' ? $this->area() : null,
            'history' => DB::table('editorial_revisions')->where('entry_id', $entry->id)
                ->leftJoin('users', 'users.id', '=', 'editorial_revisions.user_id')
                ->latest('editorial_revisions.id')->limit(25)
                ->get(['editorial_revisions.id', 'revision', 'event', 'editorial_revisions.created_at', 'users.name']),
        ]);
    }

    public function update(Request $request, EditorialEntry $entry, Workflow $workflow): RedirectResponse
    {
        $this->authorizeEntry($entry);
        $workflow->save($entry, $request->all(), (int) $request->user()->getAuthIdentifier());

        return $this->editorRedirect($entry)->with('status', 'Rascunho guardado.');
    }

    public function preview(EditorialEntry $entry, PublicSite $site): Response
    {
        $this->authorizeEntry($entry);
        if ($entry->kind === 'layout') {
            $home = EditorialEntry::query()->where('key', 'home')->where('language', $entry->language)->firstOrFail();

            return $site->render($home, $home->published ?? $home->draft, layoutDraft: $entry->draft)
                ->header('Cache-Control', 'private, no-store');
        }

        return $site->render($entry, $entry->draft)->header('Cache-Control', 'private, no-store');
    }

    public function publish(Request $request, EditorialEntry $entry, Workflow $workflow): RedirectResponse
    {
        $this->authorizeEntry($entry);
        $data = $request->validate(['revision' => ['required', 'uuid']]);
        $workflow->publish($entry, $data['revision'], (int) $request->user()->getAuthIdentifier());

        return $this->editorRedirect($entry)->with('status', 'Revisão publicada.');
    }

    public function contacts(): InertiaResponse
    {
        return Inertia::render('cms/contacts', [
            'contacts' => NewsletterSubscriber::query()->latest()->orderBy('id')->paginate(25),
        ]);
    }

    public function restore(Request $request, EditorialEntry $entry, Workflow $workflow): RedirectResponse
    {
        $this->authorizeEntry($entry);
        $data = $request->validate(['revision' => ['required', 'uuid'], 'source' => ['required', 'uuid']]);
        $workflow->restore($entry, $data['revision'], $data['source'], (int) $request->user()->getAuthIdentifier());

        return $this->editorRedirect($entry);
    }

    public function archive(Request $request, EditorialEntry $entry, Workflow $workflow): RedirectResponse
    {
        $this->authorizeEntry($entry);
        $data = $request->validate(['revision' => ['required', 'uuid']]);
        $workflow->archive($entry, $data['revision'], (int) $request->user()->getAuthIdentifier());

        return to_route('cms.edit', $entry);
    }

    public function destroyCategory(Request $request, EditorialEntry $entry): RedirectResponse
    {
        Gate::authorize('awegee-publish');
        abort_unless($entry->kind === 'category', 404);
        $data = $request->validate(['revision' => ['required', 'uuid']]);
        $deleted = EditorialEntry::query()->whereKey($entry->id)->where('draft_revision', $data['revision'])->delete();
        if ($deleted === 0) {
            throw ValidationException::withMessages(['category' => 'A categoria mudou. Actualize a lista antes de eliminar.']);
        }

        return back();
    }

    private function authorizeEntry(EditorialEntry $entry): void
    {
        if ($entry->kind === 'layout') {
            Gate::authorize('awegee-admin');
        }
    }

    /** @param list<array<string, mixed>> $blocks
     * @return list<array<string, mixed>>
     */
    private function definitions(array $blocks, ?string $area): array
    {
        $definitions = [];
        foreach ($blocks as $block) {
            if ($area === 'header' && in_array($block['key'], ['global-4', 'global-5'], true)
                || $area === 'footer' && ! in_array($block['key'], ['global-3', 'global-4', 'global-5'], true)) {
                continue;
            }
            if ($area !== null && $block['key'] === 'global-3') {
                preg_match('~<footer\b[^>]*>.*?</footer>~s', $block['markup'], $footer);
                preg_match_all('/__AWEGEE_FIELD_(f\d+)__/', $footer[0] ?? '', $fields);
                $keys = array_flip($fields[1]);
                $block['fields'] = $area === 'footer' ? array_intersect_key($block['fields'], $keys) : array_diff_key($block['fields'], $keys);
                if ($area === 'footer') {
                    $block['name'] = 'Rodapé do menu móvel';
                }
            }
            if ($area !== null && $block['fields'] === []) {
                continue;
            }
            $definitions[] = Arr::except($block, ['markup']);
        }

        return $definitions;
    }

    private function area(): ?string
    {
        $area = request()->query('area');

        return $area === 'header' || $area === 'footer' ? $area : null;
    }

    private function editorRedirect(EditorialEntry $entry): RedirectResponse
    {
        return to_route('cms.edit', ['entry' => $entry, 'area' => $this->area()]);
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): RedirectResponse
    {
        NewsletterSubscriber::query()->whereKey($subscriber->getKey())->whereNull('unsubscribed_at')
            ->update(['unsubscribed_at' => now()]);

        return back();
    }
}
