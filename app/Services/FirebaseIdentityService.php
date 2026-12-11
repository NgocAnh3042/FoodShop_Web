<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseIdentityService
{
    /** Identify Google sign-ins from Firebase's verified provider data. */
    public function usesGoogleProvider(array $firebaseUser): bool
    {
        foreach (($firebaseUser['providerUserInfo'] ?? []) as $provider) {
            if (($provider['providerId'] ?? null) === 'google.com') {
                return true;
            }
        }

        return false;
    }

    /**
     * Verify a Firebase ID token by asking Firebase Identity Toolkit to look it up.
     *
     * @return array<string, mixed>
     * @throws ConnectionException
     */
    public function lookup(string $idToken): array
    {
        $apiKey = config('services.firebase.api_key');
        if (! $apiKey) {
            throw new RuntimeException('Firebase is not configured.');
        }

        $response = Http::timeout(10)->post(
            'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key='.urlencode($apiKey),
            ['idToken' => $idToken],
        );

        if (! $response->successful()) {
            return [];
        }

        $firebaseUser = $response->json('users.0');

        return is_array($firebaseUser) ? $firebaseUser : [];
    }

    /**
     * Find or link a FoodHub profile for a Firebase identity. A verified email can
     * reconcile an existing profile with a stale UID while keeping its role intact.
     */
    public function findOrLinkUser(string $uid, ?string $email, bool $emailVerified): ?User
    {
        $user = User::where('firebase_uid', $uid)->first();
        if ($user || ! $email || ! $emailVerified) {
            return $user;
        }

        $user = User::where('email', mb_strtolower($email))->first();
        if (! $user) {
            return null;
        }

        if ($user->firebase_uid !== $uid) {
            $user->forceFill(['firebase_uid' => $uid])->save();
        }

        return $user;
    }
}
