<?php

namespace App\Services;

use App\Enums\ConsentPurpose;
use App\Models\Consent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ConsentService
{
    /** Guarda la prueba de la autorización que exige la Ley 1581 de 2012. */
    public function grant(ConsentPurpose $purpose, string $email, string $channel, Request $request, ?User $user = null): Consent
    {
        return Consent::query()->create([
            'user_id' => $user?->id,
            'email' => Str::lower($email),
            'purpose' => $purpose,
            'policy_version' => config('academia.policy_version'),
            'channel' => $channel,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'granted_at' => now(),
        ]);
    }

    public function revoke(User $user, ConsentPurpose $purpose): void
    {
        $user->consents()->active()->where('purpose', $purpose)->update(['revoked_at' => now()]);
    }
}
