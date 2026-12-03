<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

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
