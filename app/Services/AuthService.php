<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;

final class AuthService
{
    public function __construct(private readonly UserRepository $repository)
    {
    }

    public function attempt(string $phone, string $babaCode, string $pin): ?array
    {
        $user = $this->repository->findByPhoneAndCode($phone, strtoupper($babaCode));

        if (!$user) {
            return null;
        }

        if (!password_verify($pin, (string) $user['pin_hash'])) {
            return null;
        }

        if ((int) ($user['is_active'] ?? 1) !== 1) {
            return null;
        }

        return $user;
    }
}
