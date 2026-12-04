<?php

namespace Tests\Feature;

use App\Models\EditorialIntegration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorialApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_reads_and_repeatable_newsletter_subscription(): void
    {
        $this->seed();
        $this->getJson('/api/v1/pt/articles?per_page=1&category=cultura')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('meta.per_page', 1);
        $this->getJson('/api/v1/en/articles/arte-e-cultura')->assertOk()
            ->assertJsonPath('data.language', 'en')->assertJsonPath('data.translations.0.language', 'pt');
        $this->getJson('/api/v1/pt/site')->assertOk()->assertJsonStructure(['data' => ['blocks', 'menu']]);
        $this->getJson('/api/v1/en/pages/sobre')->assertOk();
        $this->getJson('/api/v1/pt/categories')->assertOk();
        $this->getJson('/api/v1/pt/newsletter/issues')->assertOk();
        $this->getJson('/api/v1/fr/articles')->assertNotFound();
        $this->getJson('/api/v1/newsletter/subscriptions')->assertNotFound();
        $body = ['email' => 'reader@example.test', 'locale' => 'pt', 'consent' => true];
        $this->postJson('/api/v1/newsletter/subscriptions', [...$body, 'consent' => false])->assertUnprocessable();
        $this->postJson('/api/v1/newsletter/subscriptions', $body)->assertOk();
        $this->postJson('/api/v1/newsletter/subscriptions', [...$body, 'email' => 'READER@example.test'])->assertOk();
        $this->assertDatabaseCount('newsletter_subscribers', 1);
    }

    public function test_integration_can_edit_and_publish_only_with_permission_and_current_revision(): void
    {
        $editor = $this->credential(false);
        $publisher = $this->credential(true);
        $endpoint = '/api/v1/editorial/articles';
        $payload = ['title' => 'Notícia de teste', 'slug' => 'noticia-teste', 'language' => 'pt'];
        $this->postJson($endpoint, $payload)->assertUnauthorized();
        $pt = $this->withToken($editor)->postJson($endpoint, $payload)->assertCreated()->json('data');
        $this->postJson($endpoint, [...$payload, 'title' => 'Outra versão'])->assertOk()->assertJsonPath('data.revision', $pt['revision']);
        $this->postJson($endpoint, [...$payload, 'language' => 'en'])->assertCreated();
        $translation = $endpoint.'/'.$pt['id'].'/translations/';
        $this->getJson($translation.'en')->assertOk()->assertJsonPath('data.language', 'en');
        $this->getJson('/api/v1/pt/articles/noticia-teste')->assertNotFound();

        $draft = $pt['draft'];
        $draft['blocks'][2]['fields']['f2'] = 'Texto para publicar na revisão portuguesa.';
        $new = $this->patchJson($translation.'pt', ['revision' => $pt['revision'], 'blocks' => $draft['blocks']])
            ->assertOk()->json('data');
        $this->postJson($translation.'pt/publish', ['revision' => $new['revision']])->assertForbidden();
        $this->withToken($publisher)->postJson($translation.'pt/publish', ['revision' => $pt['revision']])->assertConflict();
        $this->postJson($translation.'pt/publish', ['revision' => $new['revision']])->assertOk();
        $this->postJson($translation.'pt/publish', ['revision' => $new['revision']])->assertOk();
        $this->assertDatabaseCount('editorial_revisions', 4);
        $this->assertDatabaseHas('editorial_revisions', ['event' => 'published', 'revision' => $new['revision'],
            'integration_id' => EditorialIntegration::query()->where('secret_hash', hash('sha256', $publisher))->firstOrFail()->id]);
        $this->getJson('/api/v1/pt/articles/noticia-teste')->assertOk()
            ->assertJsonMissingPath('data.draft')->assertJsonMissingPath('data.revision')->assertJsonCount(0, 'data.translations');
        $this->getJson('/api/v1/en/articles/noticia-teste')->assertNotFound();
    }

    private function credential(bool $publish): string
    {
        $user = User::factory()->create();
        $user->forceFill(['editorial_role' => 'publisher'])->save();
        $token = 'agw_'.bin2hex(random_bytes(32));
        EditorialIntegration::query()->create([
            'user_id' => $user->id, 'name' => 'Integration under test',
            'secret_hash' => hash('sha256', $token), 'may_publish' => $publish,
            'expires_at' => now()->addDay(),
        ]);

        return $token;
    }
}
