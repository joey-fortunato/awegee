<?php

namespace App\Editorial;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CmsAccounts
{
    use PasswordValidationRules, ProfileValidationRules;

    public const ROLES = ['editor' => 'Editor', 'publisher' => 'Publicador', 'admin' => 'Administrador'];

    /** @param array<string, mixed> $input */
    public function create(array $input): User
    {
        return $this->persist(new User, $input);
    }

    /** @param array<string, mixed> $input */
    public function update(User $actor, User $user, array $input): void
    {
        DB::transaction(function () use ($actor, $user, $input): void {
            $this->lockAdministrators($actor);
            if ($actor->is($user) && ($input['role'] ?? null) !== 'admin') {
                throw ValidationException::withMessages(['role' => 'Não pode alterar a função da sua própria conta.']);
            }

            $this->persist($user->refresh(), $input);
        }, 3);
    }

    public function delete(User $actor, User $user): void
    {
        DB::transaction(function () use ($actor, $user): void {
            $this->lockAdministrators($actor);
            if ($actor->is($user)) {
                throw ValidationException::withMessages(['user' => 'Não pode eliminar a sua própria conta.']);
            }

            $user->refresh()->delete();
        }, 3);
    }

    private function lockAdministrators(User $actor): void
    {
        $admins = User::query()->where('editorial_role', 'admin')->orderBy('id')->lockForUpdate()->get(['id']);
        abort_unless($admins->contains($actor), 403);
    }

    /** @param array<string, mixed> $input */
    private function persist(User $user, array $input): User
    {
        if (is_string($input['email'] ?? null)) {
            $input['email'] = mb_strtolower(trim($input['email']));
        }

        $passwordRules = $this->passwordRules();
        if ($user->exists) {
            $passwordRules[0] = 'nullable';
        }

        $data = Validator::make($input, [
            ...$this->profileRules($user->id),
            'password' => $passwordRules,
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
        ], [
            'email.unique' => 'Já existe uma conta com este email.',
            'email.email' => 'Introduza um endereço de email válido.',
            'password.confirmed' => 'As palavras-passe têm de coincidir.',
        ])->validate();

        $duplicates = User::query()->whereRaw('LOWER(email) = ?', [$data['email']]);
        if ($user->exists) {
            $duplicates->whereKeyNot($user->id);
        }
        if ($duplicates->exists()) {
            throw ValidationException::withMessages(['email' => 'Já existe uma conta com este email.']);
        }
        try {
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                ...(isset($data['password']) ? ['password' => $data['password']] : []),
                'editorial_role' => $data['role'],
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Já existe uma conta com este email.']);
        }

        return $user;
    }
}
