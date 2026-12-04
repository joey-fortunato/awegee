<?php

namespace App\Editorial;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateCmsUser
{
    use PasswordValidationRules, ProfileValidationRules;

    public const ROLES = ['editor' => 'Editor', 'publisher' => 'Publicador', 'admin' => 'Administrador'];

    /** @param array<string, mixed> $input */
    public function create(array $input): User
    {
        if (is_string($input['email'] ?? null)) {
            $input['email'] = mb_strtolower(trim($input['email']));
        }

        $data = Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
        ], [
            'email.unique' => 'Já existe uma conta com este email.',
            'email.email' => 'Introduza um endereço de email válido.',
            'password.confirmed' => 'As palavras-passe têm de coincidir.',
        ])->validate();

        $user = new User;
        if (User::query()->whereRaw('LOWER(email) = ?', [$data['email']])->exists()) {
            throw ValidationException::withMessages(['email' => 'Já existe uma conta com este email.']);
        }
        try {
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'editorial_role' => $data['role'],
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Já existe uma conta com este email.']);
        }

        return $user;
    }
}
