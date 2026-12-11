<?php

namespace App\Auth;

use App\Enums\UserRole;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use InvalidArgumentException;

class ApiUser implements Authenticatable
{
    public function __construct(
        public string $id,
        public string $firebase_uid,
        public string $name,
        public ?string $email,
        public ?string $phone,
        public ?string $address,
        public ?string $avatar_url,
        public UserRole $role,
        public string $status = 'active',
        public bool $is_available = true,
        public ?CarbonInterface $birth_date = null,
    ) {
    }

    /**
     * Ánh xạ role từ Spring Boot/Android sang UserRole của Laravel.
     */
    public static function mapRole(?string $apiRole): UserRole
    {
        return match (mb_strtolower(trim((string) $apiRole))) {
            'user', 'customer' => UserRole::Customer,
            'restaurant', 'seller' => UserRole::Seller,
            'shipper', 'driver' => UserRole::Driver,
            'admin' => UserRole::Admin,
            default => throw new InvalidArgumentException('Vai trò tài khoản không hợp lệ.'),
        };
    }

    /**
     * Khởi tạo đối tượng user từ DTO UserProfileDto của Spring Boot.
     */
    public static function fromApiProfile(array $profile): self
    {
        $uid = trim((string) ($profile['uid'] ?? $profile['firebase_uid'] ?? ''));
        $id = trim((string) ($profile['id'] ?? $uid));
        $name = trim((string) ($profile['fullName'] ?? $profile['name'] ?? ''));
        $email = self::nullableString($profile['email'] ?? null);
        $phone = self::nullableString($profile['phoneNumber'] ?? $profile['phone'] ?? null);
        $address = self::nullableString($profile['address'] ?? null);
        $avatarUrl = self::nullableString($profile['avatarUrl'] ?? $profile['avatar_url'] ?? null);
        $status = mb_strtolower(trim((string) ($profile['status'] ?? 'active')));
        $isAvailable = array_key_exists('isAvailable', $profile) ? (bool) $profile['isAvailable'] : $status === 'active';
        $birthDate = ! empty($profile['birth_date']) ? Carbon::parse((string) $profile['birth_date']) : null;

        return new self(
            id: $id,
            firebase_uid: $uid !== '' ? $uid : $id,
            name: $name !== '' ? $name : ($email ?? 'Người dùng FoodHub'),
            email: $email,
            phone: $phone,
            address: $address,
            avatar_url: $avatarUrl,
            role: self::mapRole($profile['role'] ?? null),
            status: $status !== '' ? $status : 'active',
            is_available: $isAvailable,
            birth_date: $birthDate,
        );
    }

    public static function fromSessionArray(array $data): self
    {
        $birthDate = ! empty($data['birth_date']) ? Carbon::parse((string) $data['birth_date']) : null;

        return new self(
            id: (string) ($data['id'] ?? ''),
            firebase_uid: (string) ($data['firebase_uid'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            email: self::nullableString($data['email'] ?? null),
            phone: self::nullableString($data['phone'] ?? null),
            address: self::nullableString($data['address'] ?? null),
            avatar_url: self::nullableString($data['avatar_url'] ?? null),
            role: self::mapRole($data['role'] ?? 'customer'),
            status: (string) ($data['status'] ?? 'active'),
            is_available: (bool) ($data['is_available'] ?? true),
            birth_date: $birthDate,
        );
    }

    public function toSessionArray(): array
    {
        return [
            'id' => $this->id,
            'firebase_uid' => $this->firebase_uid,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'avatar_url' => $this->avatar_url,
            'role' => $this->role->value,
            'status' => $this->status,
            'is_available' => $this->is_available,
            'birth_date' => $this->birth_date?->toDateString(),
        ];
    }

    public function isRole(UserRole|string $role): bool
    {
        if (is_string($role)) {
            $role = UserRole::tryFrom($role);
        }

        return $this->role === $role;
    }

    public function __get(string $name): mixed
    {
        if ($name === 'masked_phone') {
            $phone = (string) ($this->phone ?? '');
            if ($phone === '') {
                return 'Chưa cập nhật';
            }
            if (strlen($phone) < 7) {
                return $phone;
            }

            return substr($phone, 0, 4).' ••• '.substr($phone, -3);
        }

        return null;
    }

    public function getAuthIdentifierName(): string
    {
        return 'firebase_uid';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->firebase_uid !== '' ? $this->firebase_uid : $this->id;
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    private static function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
