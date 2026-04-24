<?php

declare(strict_types=1);

namespace App\Core;

final class Security
{
    private static function ensureLoginAttemptsTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS login_attempts (
            id INT PRIMARY KEY AUTO_INCREMENT,
            attempt_key VARCHAR(200) NOT NULL UNIQUE,
            attempts INT NOT NULL DEFAULT 0,
            window_start INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        Database::connection()->exec($sql);
    }

    public static function csrfToken(): string
    {
        if (!isset($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['_csrf_token'];
    }

    public static function csrfInput(): string
    {
        $token = htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf" value="' . $token . '">';
    }

    public static function validateCsrf(?string $token): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        return is_string($token) && is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token);
    }

    public static function tooManyAttempts(string $key, int $maxAttempts = 5, int $windowSeconds = 300): bool
    {
        $now = time();
        $_SESSION['_rate_limit'] ??= [];
        $entry = $_SESSION['_rate_limit'][$key] ?? ['count' => 0, 'start' => $now];

        if (($now - (int) $entry['start']) > $windowSeconds) {
            $entry = ['count' => 0, 'start' => $now];
        }

        $_SESSION['_rate_limit'][$key] = $entry;
        return (int) $entry['count'] >= $maxAttempts;
    }

    public static function addAttempt(string $key): void
    {
        $now = time();
        $_SESSION['_rate_limit'] ??= [];
        $entry = $_SESSION['_rate_limit'][$key] ?? ['count' => 0, 'start' => $now];
        $entry['count'] = (int) $entry['count'] + 1;
        $_SESSION['_rate_limit'][$key] = $entry;
    }

    public static function clearAttempts(string $key): void
    {
        if (isset($_SESSION['_rate_limit'][$key])) {
            unset($_SESSION['_rate_limit'][$key]);
        }
    }

    public static function tooManyAttemptsPersistent(string $key, int $maxAttempts = 5, int $windowSeconds = 300): bool
    {
        self::ensureLoginAttemptsTable();
        $now = time();
        $stmt = Database::connection()->prepare('SELECT attempts, window_start FROM login_attempts WHERE attempt_key = :attempt_key LIMIT 1');
        $stmt->execute(['attempt_key' => $key]);
        $entry = $stmt->fetch();
        if (!$entry) {
            return false;
        }

        $windowStart = (int) $entry['window_start'];
        if (($now - $windowStart) > $windowSeconds) {
            return false;
        }

        return (int) $entry['attempts'] >= $maxAttempts;
    }

    public static function addAttemptPersistent(string $key): void
    {
        self::ensureLoginAttemptsTable();
        $now = time();
        $sql = "INSERT INTO login_attempts (attempt_key, attempts, window_start)
                VALUES (:attempt_key, 1, :window_start)
                ON DUPLICATE KEY UPDATE
                attempts = IF((:window_start - window_start) > 300, 1, attempts + 1),
                window_start = IF((:window_start - window_start) > 300, :window_start, window_start)";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'attempt_key' => $key,
            'window_start' => $now,
        ]);
    }

    public static function clearAttemptsPersistent(string $key): void
    {
        self::ensureLoginAttemptsTable();
        $stmt = Database::connection()->prepare('DELETE FROM login_attempts WHERE attempt_key = :attempt_key');
        $stmt->execute(['attempt_key' => $key]);
    }
}
