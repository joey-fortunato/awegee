<?php

namespace Tests\Feature;

use App\Editorial\Edition;
use App\Models\EditorialEntry;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditorialCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_seeded_public_pages_have_a_renderable_route(): void
    {
        $this->seed();
        foreach (EditorialEntry::query()->where('kind', '!=', 'layout')->get() as $entry) {
            $response = $this->get('/'.$entry->route);
            $response->assertStatus($entry->route === '404.html' ? 404 : 200);
            $response->assertSee('<main ', false)->assertDontSee('__AWEGEE_FIELD_');
        }
        $this->get('/@layout/pt')->assertNotFound();
        $this->get('/index.html')->assertRedirect('/');
    }

    public function test_editor_can_save_and_preview_but_only_publisher_can_publish(): void
    {
        $this->seed();
        $entry = EditorialEntry::query()->where('route', '')->firstOrFail();
        $english = EditorialEntry::query()->where('route', 'en')->firstOrFail();
        $edit = route('cms.update', $entry);
        $publish = route('cms.publish', $entry);
        $original = $entry->draft_revision;
        $draft = [...$entry->draft, 'title' => 'Revisão de teste AWEGEE', 'revision' => $original];

        $this->get(route('cms.preview', $entry))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/cms')->assertForbidden();
        $this->actingAs($this->editor('editor'))->patch($edit, $draft)->assertRedirect(route('cms.edit', $entry));
        $this->get(route('cms.preview', $entry))->assertOk()->assertSee('Revisão de teste AWEGEE')->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/')->assertDontSee('Revisão de teste AWEGEE');
        $entry->refresh();
        $this->post($publish, ['revision' => $entry->draft_revision])->assertForbidden();

        $this->actingAs($this->editor('publisher'));
        $this->patchJson($edit, $draft)->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->post($publish, ['revision' => $entry->draft_revision])->assertRedirect();
        $this->get('/')->assertSee('Revisão de teste AWEGEE');
        $this->get('/en')->assertDontSee('Revisão de teste AWEGEE');
        $this->assertSame($english->published_revision, $english->fresh()->published_revision);
    }

    public function test_news_and_newsletter_publication_appear_in_their_respective_indexes(): void
    {
        $this->seed();
        $this->actingAs($this->editor('publisher'));

        foreach (['article' => '/arquivo', 'issue' => '/newsletter'] as $kind => $listing) {
            $title = 'Título de teste '.$kind;
            $this->post(route('cms.create'), [
                'title' => $title, 'kind' => $kind, 'language' => 'pt', 'slug' => 'novo-conteudo',
            ])->assertRedirect();
            $entry = EditorialEntry::query()->where('kind', $kind)->whereNull('published_at')->firstOrFail();
            $this->get('/'.$entry->route)->assertNotFound();
            $this->get($listing)->assertDontSee($title);
            $draft = [...$entry->draft, 'revision' => $entry->draft_revision];
            $draft['blocks'][2]['fields']['f2'] = 'Conteúdo de verificação da publicação.';
            if ($kind === 'article') {
                $template = app(Edition::class)->template($entry->template);
                $gallery = collect($template['blocks'])->firstWhere('key', 'gallery');
                $draft['blocks'][] = [
                    'id' => 'gallery',
                    'type' => 'gallery',
                    'visible' => true,
                    'fields' => array_map(fn (array $field): string => $field['value'], $gallery['fields']),
                ];
            }
            $this->patch(route('cms.update', $entry), $draft)->assertRedirect();
            $this->post(route('cms.publish', $entry), ['revision' => $entry->fresh()->draft_revision])->assertRedirect();
            $this->get('/'.$entry->route)->assertOk()->assertSee($title);
            if ($kind === 'article') {
                $this->get('/'.$entry->route)->assertSee('data-gallery-dialog', false);
            }
            $this->get($listing)->assertSee($title);
        }
        $this->get('/categoria/cultura')->assertSee('Título de teste article');
    }

    public function test_homepage_shows_published_articles_automatically_and_respects_published_selection(): void
    {
        $this->seed();
        $this->actingAs($this->editor('publisher'));
        $home = EditorialEntry::query()->where('key', 'home')->where('language', 'pt')->firstOrFail();
        $english = EditorialEntry::query()->where('kind', 'article')->where('language', 'en')->firstOrFail();

        $this->post(route('cms.create'), ['kind' => 'article', 'language' => 'pt', 'slug' => 'teste-hero', 'title' => 'Novo destaque da hero']);
        $latest = EditorialEntry::query()->where('route', 'artigo/teste-hero')->firstOrFail();
        $draft = [...$latest->draft, 'revision' => $latest->draft_revision];
        $draft['blocks'][2]['fields']['f2'] = 'Corpo do artigo de teste.';
        $this->patch(route('cms.update', $latest), $draft)->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('Novo destaque da hero');
        $this->travel(1)->minutes();
        $this->post(route('cms.publish', $latest), ['revision' => $latest->fresh()->draft_revision])->assertRedirect();
        $this->get('/')->assertSee('Novo destaque da hero');
        $this->get('/en')->assertDontSee('Novo destaque da hero');

        $old = EditorialEntry::query()->where('route', 'artigo/arte-e-cultura')->firstOrFail();
        $key = 'hero.articles.0';
        $save = [...$home->draft, 'revision' => $home->draft_revision];
        $this->patchJson(route('cms.update', $home), [
            ...$save, 'hero' => ['mode' => 'manual', 'articles' => [$english->id]],
        ])->assertJsonValidationErrors($key);

        $this->patch(route('cms.update', $home), [
            ...$save, 'hero' => ['mode' => 'manual', 'articles' => [$old->id]],
        ])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Novo destaque da hero');
        $this->get(route('cms.preview', $home))->assertDontSee('Novo destaque da hero')->assertDontSee('data-slide-to', false);
        $this->post(route('cms.publish', $home), ['revision' => $home->fresh()->draft_revision])->assertRedirect();
        $this->get('/')->assertDontSee('Novo destaque da hero')->assertSee('id="destaque-1"', false);
        $this->post(route('cms.archive', $old), ['revision' => $old->draft_revision])->assertRedirect();
        $this->get('/')->assertSee('Novo destaque da hero');
    }

    public function test_categories_can_be_created_edited_assigned_and_removed_without_removing_articles(): void
    {
        $this->seed();
        $this->actingAs($this->editor('publisher'));
        $this->post(route('cms.create'), [
            'kind' => 'category', 'language' => 'pt', 'slug' => 'fotografia', 'title' => 'Fotografia',
        ])->assertRedirect();
        $category = EditorialEntry::query()->where('route', 'categoria/fotografia')->firstOrFail();
        $path = '/'.$category->route;
        $this->get($path)->assertNotFound();
        $this->patch(route('cms.update', $category), [
            ...$category->draft, 'title' => 'Fotografia documental', 'revision' => $category->draft_revision,
        ])->assertSessionHasNoErrors();
        $category->refresh();
        $this->post(route('cms.publish', $category), ['revision' => $category->draft_revision])->assertRedirect();
        $this->get($path)->assertOk()->assertSee('Fotografia documental');

        $this->post(route('cms.create'), [
            'kind' => 'article', 'language' => 'pt', 'slug' => 'ensaio-fotografico', 'title' => 'Ensaio de teste',
        ])->assertRedirect();
        $article = EditorialEntry::query()->where('route', 'artigo/ensaio-fotografico')->firstOrFail();
        $draft = [...$article->draft, 'revision' => $article->draft_revision];
        $draft['blocks'][0]['fields']['f4'] = 'fotografia';
        $draft['blocks'][2]['fields']['f2'] = 'Corpo do artigo de teste.';
        $this->patch(route('cms.update', $article), $draft)->assertSessionHasNoErrors();
        $this->post(route('cms.publish', $article), ['revision' => $article->fresh()->draft_revision])->assertRedirect();
        $this->get($path)->assertSee('Ensaio de teste');

        $payload = ['revision' => $category->draft_revision];
        $url = route('cms.categories.destroy', $category);
        $this->actingAs($this->editor('editor'))->delete($url, $payload)->assertForbidden();
        $this->actingAs($this->editor('publisher'))->from('/cms/categorias')->delete($url, $payload)->assertRedirect('/cms/categorias');
        $this->get($path)->assertNotFound();
        $this->get('/'.$article->route)->assertOk()->assertSee('Ensaio de teste');
    }

    public function test_subscriptions_require_consent_and_contacts_require_administrator_access(): void
    {
        $endpoint = '/subscrever';
        $this->postJson($endpoint, ['email' => 'reader@example.test'])->assertUnprocessable();
        $this->postJson($endpoint, ['email' => 'Reader@Example.test', 'consent' => 'yes'])->assertOk();
        $this->postJson($endpoint, ['email' => 'reader@example.test', 'consent' => 'yes'])->assertOk();
        $this->assertDatabaseCount('newsletter_subscribers', 1);
        $subscriber = NewsletterSubscriber::query()->firstOrFail();
        $this->actingAs($this->editor('publisher'))->get('/cms/contactos')->assertForbidden();
        $this->actingAs($this->editor('admin'))->patch(route('cms.unsubscribe', $subscriber))->assertRedirect();
        $this->assertNotNull($subscriber->fresh()->unsubscribed_at);
    }

    public function test_global_navigation_uses_the_published_menu_of_each_language(): void
    {
        $this->seed();
        $entry = EditorialEntry::query()->where('route', '@layout/pt')->firstOrFail();
        $this->actingAs($this->editor('admin'));
        $this->patch(route('cms.update', $entry), [
            ...$entry->draft,
            'revision' => $entry->draft_revision,
            'menu' => [['label' => 'Ligações editoriais', 'url' => '/arquivo', 'area' => 'both']],
        ])->assertRedirect();
        $this->get(route('cms.preview', $entry))->assertSee('Ligações editoriais');
        $this->get('/')->assertDontSee('Ligações editoriais');
        $this->post(route('cms.publish', $entry), ['revision' => $entry->fresh()->draft_revision])->assertRedirect();
        $this->get('/categoria/cultura')->assertSee('Ligações editoriais');
        $this->get('/en')->assertDontSee('Ligações editoriais');
    }

    public function test_published_pages_can_be_restored_as_drafts_and_withdrawn(): void
    {
        $this->seed();
        $this->actingAs($this->editor('publisher'));
        $this->post(route('cms.create'), ['title' => 'Manifesto inicial', 'kind' => 'page', 'language' => 'pt', 'slug' => 'editorial'])->assertRedirect();
        $entry = EditorialEntry::query()->where('route', 'paginas/editorial')->firstOrFail();
        $draft = [...$entry->draft, 'revision' => $entry->draft_revision];
        $draft['blocks'][1]['fields']['f2'] = 'Corpo do manifesto.';
        $this->patch(route('cms.update', $entry), $draft)->assertSessionHasNoErrors();
        $first = $entry->fresh()->draft_revision;
        $this->get('/paginas/editorial')->assertNotFound();
        $this->get(route('cms.preview', $entry))->assertSee('Corpo do manifesto.');
        config(['editorial.indexable' => true]);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/paginas/editorial');
        $this->post(route('cms.publish', $entry), ['revision' => $first])->assertSessionHasNoErrors();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/paginas/editorial');
        $this->get(route('cms.preview', $entry))->assertSee('noindex,nofollow');
        $draft['title'] = 'Manifesto actualizado';
        $draft['revision'] = $first;
        $this->patch(route('cms.update', $entry), $draft)->assertSessionHasNoErrors();
        $this->post(route('cms.restore', $entry), ['revision' => $entry->fresh()->draft_revision, 'source' => $first])->assertSessionHasNoErrors();
        $this->assertSame('Manifesto inicial', $entry->fresh()->draft['title']);
        $this->get('/paginas/editorial')->assertOk()->assertSee('Manifesto inicial');
        $this->post(route('cms.archive', $entry), ['revision' => $entry->fresh()->draft_revision])->assertSessionHasNoErrors();
        $this->get('/paginas/editorial')->assertNotFound();
        $this->post(route('cms.publish', $entry), ['revision' => $entry->fresh()->draft_revision])->assertSessionHasNoErrors();
        $this->get('/paginas/editorial')->assertOk();
    }

    public function test_image_library_is_authorized_and_metadata_changes_preserve_the_url(): void
    {
        Storage::fake('local');
        $this->getJson(route('cms.media.search'))->assertUnauthorized();
        $this->actingAs($this->editor('editor'));
        $image = $this->postJson(route('cms.media.upload'), [
            'image' => UploadedFile::fake()->image('galeria.png'),
            'name' => 'Galeria',
            'alt' => 'Retrato na galeria',
        ])->assertCreated()->json();
        $this->patch(route('cms.media.update', $image['id']), ['name' => 'Galeria nova', 'credit' => 'AWEGEE'])->assertRedirect();
        $this->getJson(route('cms.media.search', ['q' => 'nova']))->assertJsonPath('data.0.url', $image['url'])->assertJsonPath('data.0.credit', 'AWEGEE');
        $this->get($image['url'])->assertOk();
    }

    private function editor(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['editorial_role' => $role])->save();

        return $user;
    }
}
