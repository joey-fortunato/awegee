<?php

namespace App\Editorial;

use App\Models\EditorialEntry;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class Navigation
{
    private const EVENTS = [
        'created' => 'Rascunho criado',
        'saved' => 'Rascunho guardado',
        'published' => 'Publicação',
        'archived' => 'Publicação retirada',
        'restored' => 'Revisão restaurada',
    ];

    /** @return array<int, mixed> */
    public function groups(): array
    {
        $groups = [];
        foreach (config('cms.navigation', []) as $group) {
            $items = array_values(array_filter($group['items'], fn (array $item): bool => Gate::allows($item['ability'])));
            if ($items !== []) {
                $groups[] = ['label' => $group['label'], 'items' => $items];
            }
        }

        return $groups;
    }

    public function overview(): Response
    {
        $entries = EditorialEntry::query()->whereIn('kind', ['article', 'issue', 'page'])->where('route', '!=', '404.html');
        $published = (clone $entries)->whereNotNull('published_at')->whereNotNull('published_revision');
        $drafts = (clone $entries)->whereNull('published_at');
        $pending = (clone $published)->whereColumn('draft_revision', '!=', 'published_revision');
        $canSeeActivity = Gate::allows('awegee-admin');
        $events = DB::table('editorial_revisions as revisions')
            ->join('editorial_entries as entries', 'entries.id', '=', 'revisions.entry_id')
            ->whereIn('entries.kind', ['article', 'issue', 'page'])
            ->where('entries.route', '!=', '404.html')
            ->leftJoin('users', 'users.id', '=', 'revisions.user_id')
            ->when(! $canSeeActivity, fn ($query) => $query->where('revisions.user_id', request()->user()?->getAuthIdentifier()))
            ->orderByDesc('revisions.id')->limit(5)
            ->get(['revisions.id', 'revisions.entry_id', 'revisions.event', 'revisions.created_at', 'entries.draft', 'users.name']);

        return Inertia::render('cms/overview', [
            'counts' => [
                'published' => $published->count(),
                'pending' => $pending->count(),
                'drafts' => $drafts->count(),
                'subscribers' => Gate::allows('awegee-contacts') ? NewsletterSubscriber::query()->whereNull('unsubscribed_at')->count() : null,
            ],
            'queue' => (clone $entries)->where(fn ($query) => $query->whereNull('published_at')
                ->orWhereColumn('draft_revision', '!=', 'published_revision'))
                ->latest('updated_at')->orderBy('id')->limit(5)->get()
                ->map(fn (EditorialEntry $entry): array => $this->item($entry, published: false)),
            'latest' => $published->latest('published_at')->orderBy('id')->limit(4)->get()
                ->map(fn (EditorialEntry $entry): array => $this->item($entry, published: true)),
            'activity' => $events->map(function ($event): array {
                $fields = get_object_vars($event);
                $draft = json_decode($fields['draft'], true, flags: JSON_THROW_ON_ERROR);

                return [
                    'id' => $fields['id'], 'url' => '/cms/conteudos/'.$fields['entry_id'], 'title' => $draft['title'],
                    'event' => self::EVENTS[$fields['event']] ?? 'Alteração editorial',
                    'actor' => $fields['name'], 'date' => CarbonImmutable::parse($fields['created_at'])->toISOString(),
                ];
            }),
            'canSeeActivity' => $canSeeActivity,
        ]);
    }

    /** @return array<string, mixed> */
    private function item(EditorialEntry $entry, bool $published): array
    {
        return [
            'id' => $entry->id, 'kind' => $entry->kind, 'language' => $entry->language,
            'title' => $published ? $entry->published['title'] : $entry->draft['title'],
            'pending' => $entry->published_at !== null && $entry->draft_revision !== $entry->published_revision,
            'url' => $published ? '/'.$entry->route : '/cms/conteudos/'.$entry->id,
            'date' => ($published ? $entry->published_at : $entry->updated_at)?->toISOString(),
        ];
    }

    public function users(): Response
    {
        Gate::authorize('awegee-admin');

        return Inertia::render('cms/admin', [
            'title' => 'Utilizadores',
            'columns' => ['Nome', 'Email', 'Função'],
            'userRoles' => CmsAccounts::ROLES,
            'items' => User::query()->orderBy('name')->orderBy('id')->paginate(25)
                ->through(fn (User $user): array => [
                    'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                    'role' => $user->getAttribute('editorial_role'),
                    'own' => $user->is(request()->user()),
                ]),
        ]);
    }

    public function storeUser(Request $request, CmsAccounts $accounts): RedirectResponse
    {
        Gate::authorize('awegee-admin');
        $accounts->create($request->all());

        return to_route('cms.users');
    }

    public function updateUser(Request $request, User $user, CmsAccounts $accounts): RedirectResponse
    {
        Gate::authorize('awegee-admin');
        $accounts->update($request->user(), $user, $request->all());

        return to_route('cms.users');
    }

    public function destroyUser(Request $request, User $user, CmsAccounts $accounts): RedirectResponse
    {
        Gate::authorize('awegee-admin');
        $accounts->delete($request->user(), $user);

        return to_route('cms.users');
    }

    public function activity(): Response
    {
        Gate::authorize('awegee-admin');

        return Inertia::render('cms/admin', [
            'title' => 'Histórico de actividade',
            'columns' => ['Data', 'Acção', 'Endereço', 'Utilizador'],
            'items' => DB::table('editorial_revisions')->join('editorial_entries', 'editorial_entries.id', '=', 'editorial_revisions.entry_id')
                ->leftJoin('users', 'users.id', '=', 'editorial_revisions.user_id')
                ->orderByDesc('editorial_revisions.id')->paginate(25, [
                    'editorial_revisions.created_at', 'editorial_revisions.event', 'editorial_entries.route', 'users.name',
                ])->through(function ($event): array {
                    $data = get_object_vars($event);

                    return [$data['created_at'], self::EVENTS[$data['event']] ?? 'Alteração editorial',
                        '/'.$data['route'], $data['name'] ?? 'Sistema'];
                }),
        ]);
    }

    public function settings(): Response
    {
        Gate::authorize('awegee-admin');

        return Inertia::render('cms/admin', [
            'title' => 'Configurações',
            'columns' => ['Definição', 'Valor actual'],
            'items' => ['data' => [
                ['Idiomas editoriais', 'Português e inglês'],
                ['Indexação do website', config('editorial.indexable') ? 'Activa' : 'Desactivada'],
            ]],
        ]);
    }
}
