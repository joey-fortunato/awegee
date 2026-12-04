<?php

namespace App\Editorial;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class Subscriptions
{
    public function api(Request $request): JsonResponse
    {
        $request->validate(['locale' => ['sometimes', 'in:pt,en']]);

        return $this->store($request);
    }

    public function store(Request $request): JsonResponse
    {
        $english = $request->input('language') === 'en' || $request->input('locale') === 'en';
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email:rfc', 'max:254'],
            'consent' => ['accepted'],
        ], [
            'email.*' => $english ? 'Enter a valid email address.' : 'Introduza um endereço de email válido.',
            'consent.accepted' => $english ? 'Confirm your consent.' : 'Confirme o consentimento.',
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $email = mb_strtolower(trim($validator->validated()['email']));
        $language = $english ? 'en' : 'pt';
        $subscriber = NewsletterSubscriber::query()->createOrFirst(
            ['email' => $email],
            ['language' => $language, 'consented_at' => now()],
        );
        if ($subscriber->unsubscribed_at !== null) {
            NewsletterSubscriber::query()->whereKey($subscriber->getKey())->whereNotNull('unsubscribed_at')->update([
                'unsubscribed_at' => null, 'language' => $language, 'consented_at' => now(),
            ]);
        }

        return response()->json(['message' => $english ? 'Subscription registered.' : 'Subscrição registada.']);
    }
}
