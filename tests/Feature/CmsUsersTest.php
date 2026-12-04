<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CmsUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_cms_account_that_can_log_in_without_email_confirmation(): void
    {
        Notification::fake();
        $admin = User::factory()->unverified()->create();
        $admin->forceFill(['editorial_role' => 'admin'])->save();

        $this->actingAs($admin)->get(route('cms.users'))->assertInertia(fn (Assert $page) => $page
            ->where('userRoles.editor', 'Editor')->where('userRoles.admin', 'Administrador'));
        $this->post(route('cms.users.store'), $this->account())->assertRedirect(route('cms.users'));
        $user = User::query()->where('email', 'editora@example.test')->firstOrFail();
        $this->assertSame('editor', $user->getAttribute('editorial_role'));
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('UmaPalavraPasse!82', $user->password));
        $this->assertAuthenticatedAs($admin);
        Notification::assertNothingSent();

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'UmaPalavraPasse!82'])->assertRedirect(route('dashboard', absolute: false));
        $this->get('/dashboard')->assertRedirect(route('cms.index'));
        $this->get('/cms')->assertOk();
    }

    public function test_creation_is_restricted_and_checks_role_password_and_duplicate_email(): void
    {
        $this->post(route('cms.users.store'), $this->account())->assertRedirect(route('login'));
        $editor = User::factory()->create();
        $editor->forceFill(['editorial_role' => 'editor'])->save();
        $this->actingAs($editor)->post(route('cms.users.store'), $this->account())->assertForbidden();
        $admin = User::factory()->create();
        $admin->forceFill(['editorial_role' => 'admin'])->save();
        $this->actingAs($admin)->post(route('cms.users.store'), [
            ...$this->account(), 'role' => 'owner', 'password_confirmation' => 'diferente',
        ])->assertSessionHasErrors(['role', 'password']);
        $this->assertDatabaseMissing('users', ['email' => 'editora@example.test']);
        $this->post(route('cms.users.store'), $this->account())->assertSessionHasNoErrors();
        $this->post(route('cms.users.store'), [...$this->account(), 'email' => 'EDITORA@example.test'])->assertSessionHasErrors('email');
    }

    public function test_account_updates_and_deletion_are_admin_only_and_protect_the_current_admin(): void
    {
        $admin = User::factory()->create(['editorial_role' => 'admin']);
        $editor = User::factory()->create(['editorial_role' => 'editor']);
        $update = route('cms.users.update', $editor);
        $delete = route('cms.users.destroy', $editor);
        $profile = ['name' => 'Editora alterada', 'email' => 'editora.alterada@example.test', 'role' => 'publisher'];
        $password = $editor->password;

        $this->actingAs($editor)->patch($update, $profile)->assertForbidden();
        $this->delete($delete)->assertForbidden();
        $this->actingAs($admin)->patch($update, $profile)->assertRedirect(route('cms.users'));
        $this->assertDatabaseHas('users', [
            'id' => $editor->id, 'name' => $profile['name'], 'email' => $profile['email'],
            'editorial_role' => 'publisher', 'password' => $password,
        ]);
        $this->patch($update, [...$profile, 'password' => 'NovaPalavraPasse!82', 'password_confirmation' => 'NovaPalavraPasse!82'])
            ->assertRedirect(route('cms.users'));
        $this->assertTrue(Hash::check('NovaPalavraPasse!82', $editor->fresh()->password));
        $this->patch(route('cms.users.update', $admin), [...$profile, 'email' => $admin->email])->assertSessionHasErrors('role');
        $this->delete(route('cms.users.destroy', $admin))->assertSessionHasErrors('user');
        $this->delete($delete)->assertRedirect(route('cms.users'));
        $this->assertModelMissing($editor);
        $this->assertModelExists($admin);
    }

    public function test_public_registration_and_email_verification_routes_are_disabled(): void
    {
        foreach (['register', 'register.store', 'verification.notice', 'verification.verify', 'verification.send'] as $route) {
            $this->assertFalse(Route::has($route));
        }
    }

    public function test_first_admin_can_be_bootstrapped_without_public_registration(): void
    {
        $arguments = ['email' => 'admin@example.test', 'name' => 'Primeira administradora'];
        $this->artisan('awegee:bootstrap-admin', $arguments)
            ->expectsQuestion('Palavra-passe', 'UmaPalavraPasse!82')
            ->expectsQuestion('Repita a palavra-passe', 'UmaPalavraPasse!82')
            ->assertSuccessful();
        $this->assertDatabaseHas('users', ['email' => 'admin@example.test', 'editorial_role' => 'admin']);
        $this->artisan('awegee:bootstrap-admin', ['email' => 'outro@example.test', 'name' => 'Outro'])
            ->assertFailed();
    }

    /** @return array<string, string> */
    private function account(): array
    {
        return [
            'name' => 'Editora de teste', 'email' => 'Editora@example.test', 'role' => 'editor',
            'password' => 'UmaPalavraPasse!82', 'password_confirmation' => 'UmaPalavraPasse!82',
        ];
    }
}
