<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'phone' => (string) $user['phone'],
            'role' => (string) ($user['role'] ?? 'user'),
            'is_active' => (int) ($user['is_active'] ?? 1),
        ];
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function isOwner(): bool
    {
        return self::check() && (self::user()['role'] ?? 'user') === 'owner';
    }

    public static function logout(): void
    {
        unset($_SESSION['user']);
    }
}
