<?php

namespace App\Editorial;

use App\Models\EditorialEntry;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class Navigation
{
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
        $entries = EditorialEntry::query()->whereIn('kind', ['article', 'issue', 'page']);

        return Inertia::render('cms/overview', [
            'counts' => [
                'Publicados' => (clone $entries)->whereNotNull('published_at')->count(),
                'Rascunhos' => (clone $entries)->whereNull('published_at')->count(),
                ...(Gate::allows('awegee-contacts') ? ['Subscritores activos' => NewsletterSubscriber::query()->whereNull('unsubscribed_at')->count()] : []),
            ],
        ]);
    }

    public function users(): Response
    {
        Gate::authorize('awegee-admin');

        return Inertia::render('cms/admin', [
            'title' => 'Utilizadores',
            'columns' => ['Nome', 'Email', 'Função'],
            'items' => User::query()->orderBy('name')->orderBy('id')->paginate(25)
                ->through(fn (User $user): array => [$user->name, $user->email, $user->getAttribute('editorial_role') ?? 'Sem acesso editorial']),
        ]);
    }

    public function activity(): Response
    {
        Gate::authorize('awegee-admin');
        $events = ['created' => 'Criação', 'saved' => 'Rascunho guardado', 'published' => 'Publicação', 'archived' => 'Publicação retirada', 'restored' => 'Revisão restaurada'];

        return Inertia::render('cms/admin', [
            'title' => 'Histórico de actividade',
            'columns' => ['Data', 'Acção', 'Endereço', 'Utilizador'],
            'items' => DB::table('editorial_revisions')->join('editorial_entries', 'editorial_entries.id', '=', 'editorial_revisions.entry_id')
                ->leftJoin('users', 'users.id', '=', 'editorial_revisions.user_id')
                ->orderByDesc('editorial_revisions.id')->paginate(25, [
                    'editorial_revisions.created_at', 'editorial_revisions.event', 'editorial_entries.route', 'users.name',
                ])->through(function ($event) use ($events): array {
                    $data = get_object_vars($event);

                    return [$data['created_at'], $events[$data['event']] ?? 'Alteração editorial',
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
