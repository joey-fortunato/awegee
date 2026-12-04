<?php

namespace App\Editorial\Api;

use App\Models\EditorialIntegration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class IntegrationAccess
{
    public function authorize(Request $request, bool $publish = false): EditorialIntegration
    {
        $token = $request->bearerToken();
        abort_unless(is_string($token) && preg_match('/\Aagw_[a-f0-9]{64}\z/', $token) === 1, 401);
        $integration = EditorialIntegration::query()->where('secret_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())->first();
        abort_if($integration === null, 401);
        $user = User::query()->find($integration->user_id);
        abort_unless($user instanceof User && $user->hasVerifiedEmail(), 403);
        abort_unless(Gate::forUser($user)->allows('awegee-edit'), 403);
        if ($publish) {
            abort_unless($integration->may_publish && Gate::forUser($user)->allows('awegee-publish'), 403);
        }

        return $integration;
    }
}
