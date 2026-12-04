<?php

namespace Tests\Feature;

use App\Models\EditorialEntry;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CmsNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_all_management_destinations_in_the_v8_order(): void
    {
        $this->seed();
        $this->actingAs($this->account('admin'));
        $this->get('/cms')->assertInertia(fn (Assert $page) => $page
            ->component('cms/overview')
            ->has('cmsNavigation', 5)
            ->where('cmsNavigation.0.items.0.label', 'Visão geral')
            ->where('cmsNavigation.1.items.2.label', 'Autores')
            ->where('cmsNavigation.2.items.3.label', 'Footer')
            ->where('cmsNavigation.3.items.0.label', 'Newsletters')
            ->where('cmsNavigation.4.items.2.label', 'Configurações'));
        foreach (['artigos', 'categorias', 'autores', 'media', 'homepage', 'paginas', 'header', 'footer',
            'newsletters', 'contactos', 'utilizadores', 'actividade', 'configuracoes'] as $path) {
            $this->get('/cms/'.$path)->assertOk();
        }

        $entry = EditorialEntry::query()->where('kind', 'layout')->firstOrFail();
        $this->get(route('cms.edit', ['entry' => $entry, 'area' => 'footer']))->assertInertia(fn (Assert $page) => $page
            ->where('area', 'footer')->where('definitions.0.name', 'Rodapé do menu móvel')->where('definitions.1.key', 'global-4'));
    }

    public function test_restricted_entries_are_hidden_and_the_routes_reject_direct_access(): void
    {
        $this->seed();
        $this->actingAs($this->account('publisher'));
        $this->get('/cms')->assertInertia(fn (Assert $page) => $page
            ->has('cmsNavigation', 4)->has('cmsNavigation.2.items', 2)->has('cmsNavigation.3.items', 1));
        foreach (['header', 'footer', 'contactos', 'utilizadores', 'actividade', 'configuracoes'] as $path) {
            $this->get('/cms/'.$path)->assertForbidden();
        }
        $entry = EditorialEntry::query()->where('kind', 'layout')->firstOrFail();
        $this->get(route('cms.edit', $entry))->assertForbidden();
        $this->get(route('cms.preview', $entry))->assertForbidden();
        $this->patch(route('cms.update', $entry), $entry->draft)->assertForbidden();
        $this->post(route('cms.publish', $entry), ['revision' => $entry->draft_revision])->assertForbidden();
    }

    public function test_content_list_searches_filters_and_paginates_on_the_server(): void
    {
        $this->seed();
        $this->actingAs($this->account('admin'));

        $this->get('/cms/conteudos')->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 20)->where('entries.current_page', 1));
        $this->get('/cms/conteudos?page=2')->assertInertia(fn (Assert $page) => $page
            ->where('entries.current_page', 2));
        $this->get('/cms/artigos?language=pt&state=published&sort=title&q=moda-africana')->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.language', 'pt')
            ->where('entries.data.0.route', 'artigo/moda-africana-no-mundo')
            ->where('counts.published', 1));
        $this->get('/cms/artigos?state=draft')->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 0)->where('counts.draft', 0));
    }

    public function test_overview_links_editorial_counts_and_scopes_recent_activity_by_role(): void
    {
        $this->seed();
        NewsletterSubscriber::query()->create(['email' => 'leitora@example.test', 'language' => 'pt', 'consented_at' => now()]);
        $article = EditorialEntry::query()->where('route', 'artigo/moda-africana-no-mundo')->firstOrFail();
        $editor = $this->account('editor');
        $this->actingAs($editor)->patch(route('cms.update', $article), [
            ...$article->draft, 'title' => 'Alteração editorial do teste', 'revision' => $article->draft_revision,
        ])->assertSessionHasNoErrors();

        $this->get('/cms')->assertInertia(fn (Assert $page) => $page
            ->where('counts.pending', 1)->where('counts.subscribers', null)
            ->where('queue.0.title', 'Alteração editorial do teste')
            ->where('canSeeActivity', false)->has('activity', 1));
        $this->actingAs($this->account('publisher'))->get('/cms')->assertInertia(fn (Assert $page) => $page
            ->where('counts.pending', 1)->where('counts.subscribers', null)->has('activity', 0));
        $this->actingAs($this->account('admin'))->get('/cms')->assertInertia(fn (Assert $page) => $page
            ->where('counts.subscribers', 1)->where('canSeeActivity', true)->has('activity', 1));
        $this->get('/cms/conteudos?scope=editorial&state=pending')->assertInertia(fn (Assert $page) => $page
            ->where('filters.scope', 'editorial')->where('entries.total', 1));
    }

    private function account(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['editorial_role' => $role])->save();

        return $user;
    }
}
