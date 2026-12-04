<?php

use App\Editorial\CreateCmsUser;
use App\Models\EditorialIntegration;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('awegee:grant {email} {role}', function (): int {
    $role = $this->argument('role');
    if (! in_array($role, ['editor', 'publisher', 'admin', 'none'], true)) {
        $this->error('Use editor, publisher, admin ou none.');

        return 1;
    }

    $email = $this->argument('email');
    if (! is_string($email)) {
        $this->error('Introduza o email da conta.');

        return 1;
    }

    $user = User::query()->where('email', mb_strtolower($email))->first();
    if (! $user) {
        $this->error('A conta ainda não existe.');

        return 1;
    }

    $user->forceFill(['editorial_role' => $role === 'none' ? null : $role])->save();
    $this->info('Permissões actualizadas.');

    return 0;
})->purpose('Atribuir ou revogar permissões do CMS');

Artisan::command('awegee:bootstrap-admin {email} {name}', function (CreateCmsUser $creator): int {
    if (User::query()->where('editorial_role', 'admin')->exists()) {
        $this->error('Já existe um administrador. Crie outras contas pelo CMS.');

        return 1;
    }

    $password = $this->secret('Palavra-passe');
    $confirmation = $this->secret('Repita a palavra-passe');
    $creator->create([
        'email' => $this->argument('email'), 'name' => $this->argument('name'),
        'role' => 'admin', 'password' => $password, 'password_confirmation' => $confirmation,
    ]);
    $this->info('Administrador criado.');

    return 0;
})->purpose('Criar o primeiro administrador do CMS');

Artisan::command('awegee:api-token {email} {name} {--publish}', function (): int {
    $email = $this->argument('email');
    $name = $this->argument('name');
    if (! is_string($email) || ! is_string($name) || trim($name) === '' || mb_strlen($name) > 100) {
        $this->error('Indique o email da conta e um nome de integração até 100 caracteres.');

        return 1;
    }

    $user = User::query()->where('email', mb_strtolower($email))->first();
    $publish = (bool) $this->option('publish');
    if (! $user || ! Gate::forUser($user)->allows($publish ? 'awegee-publish' : 'awegee-edit')) {
        $this->error('A conta tem de ter a permissão pedida.');

        return 1;
    }

    $token = 'agw_'.bin2hex(random_bytes(32));
    $integration = EditorialIntegration::query()->create([
        'user_id' => $user->id, 'name' => $name, 'secret_hash' => hash('sha256', $token),
        'may_publish' => $publish, 'expires_at' => now()->addDays(90),
    ]);
    $this->info('Integração '.$integration->id.' · validade de 90 dias');
    $this->line($token);

    return 0;
})->purpose('Emitir uma credencial editorial para a API');

Artisan::command('awegee:api-revoke {id}', function (): int {
    $id = $this->argument('id');
    if (! is_string($id) || ! EditorialIntegration::query()->whereKey($id)->delete()) {
        $this->error('Integração desconhecida.');

        return 1;
    }

    $this->info('Credencial revogada.');

    return 0;
})->purpose('Revogar uma credencial editorial da API');
