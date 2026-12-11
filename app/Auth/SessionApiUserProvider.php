<?php

namespace App\Auth;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

class SessionApiUserProvider implements UserProvider
{
    /**
     * Khôi phục thông tin user từ session thay vì truy vấn bảng users.
     */
    public function retrieveById($identifier): ?Authenticatable
    {
        if (! app()->bound('session')) {
            return null;
        }

        $data = session('api_user');
        if (! is_array($data)) {
            return null;
        }

        $user = ApiUser::fromSessionArray($data);
        $expected = (string) $identifier;

        if ($user->firebase_uid !== $expected && $user->id !== $expected) {
            return null;
        }

        return $user;
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        return null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        return false;
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
    }
}
