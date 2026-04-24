<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    private function ensureUserColumns(): void
    {
        $pdo = Database::connection();
        $hasRole = (bool) $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
        if (!$hasRole) {
            $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('owner','user') NOT NULL DEFAULT 'user' AFTER pin_hash");
        }

        $hasActive = (bool) $pdo->query("SHOW COLUMNS FROM users LIKE 'is_active'")->fetch();
        if (!$hasActive) {
            $pdo->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role");
        }

        $hasOwner = (bool) $pdo->query("SELECT id FROM users WHERE role = 'owner' LIMIT 1")->fetch();
        if (!$hasOwner) {
            $pdo->exec("UPDATE users SET role = 'owner' WHERE id = (SELECT id FROM (SELECT id FROM users ORDER BY id ASC LIMIT 1) AS first_user)");
        }

        $hasAudit = (bool) $pdo->query("SHOW TABLES LIKE 'admin_audit_logs'")->fetch();
        if (!$hasAudit) {
            $pdo->exec("CREATE TABLE admin_audit_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                actor_user_id INT NOT NULL,
                target_user_id INT NULL,
                action VARCHAR(60) NOT NULL,
                ip_address VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                meta_json TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_actor (actor_user_id),
                INDEX idx_target (target_user_id),
                INDEX idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } else {
            $hasIp = (bool) $pdo->query("SHOW COLUMNS FROM admin_audit_logs LIKE 'ip_address'")->fetch();
            if (!$hasIp) {
                $pdo->exec("ALTER TABLE admin_audit_logs ADD COLUMN ip_address VARCHAR(45) NULL AFTER action");
            }
            $hasUa = (bool) $pdo->query("SHOW COLUMNS FROM admin_audit_logs LIKE 'user_agent'")->fetch();
            if (!$hasUa) {
                $pdo->exec("ALTER TABLE admin_audit_logs ADD COLUMN user_agent VARCHAR(255) NULL AFTER ip_address");
            }
        }
    }

    public function findByPhoneAndCode(string $phone, string $babaCode): ?array
    {
        $this->ensureUserColumns();
        $sql = 'SELECT * FROM users WHERE phone = :phone AND baba_code = :baba_code LIMIT 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'phone' => $phone,
            'baba_code' => $babaCode,
        ]);

        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function all(int $page = 1, int $perPage = 8, string $filterRole = '', string $search = ''): array
    {
        $this->ensureUserColumns();
        $offset = max(0, ($page - 1) * $perPage);
        $where = [];
        $params = [];

        if (in_array($filterRole, ['owner', 'user'], true)) {
            $where[] = 'role = :role';
            $params['role'] = $filterRole;
        }

        if ($search !== '') {
            $where[] = '(name LIKE :search OR phone LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $sql = 'SELECT id, name, phone, baba_code, role, is_active, created_at FROM users' . $whereSql . ' ORDER BY id DESC LIMIT :limit OFFSET :offset';
        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAll(string $filterRole = '', string $search = ''): int
    {
        $this->ensureUserColumns();
        $where = [];
        $params = [];

        if (in_array($filterRole, ['owner', 'user'], true)) {
            $where[] = 'role = :role';
            $params['role'] = $filterRole;
        }

        if ($search !== '') {
            $where[] = '(name LIKE :search OR phone LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM users' . $whereSql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function summaryCounts(): array
    {
        $this->ensureUserColumns();
        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_total,
                    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS blocked_total,
                    SUM(CASE WHEN role = 'owner' THEN 1 ELSE 0 END) AS owner_total
                FROM users";
        $row = Database::connection()->query($sql)->fetch();
        return $row ?: ['total' => 0, 'active_total' => 0, 'blocked_total' => 0, 'owner_total' => 0];
    }

    public function create(string $name, string $phone, string $babaCode, string $pin, string $role = 'user'): void
    {
        $this->ensureUserColumns();
        $safeRole = in_array($role, ['owner', 'user'], true) ? $role : 'user';

        $sql = 'INSERT INTO users (name, phone, baba_code, pin_hash, role, is_active) VALUES (:name, :phone, :baba_code, :pin_hash, :role, 1)';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'name' => $name,
            'phone' => $phone,
            'baba_code' => strtoupper($babaCode),
            'pin_hash' => password_hash($pin, PASSWORD_DEFAULT),
            'role' => $safeRole,
        ]);
    }

    public function setAccess(int $userId, bool $active): void
    {
        $this->ensureUserColumns();
        $sql = 'UPDATE users SET is_active = :is_active WHERE id = :id';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'is_active' => $active ? 1 : 0,
            'id' => $userId,
        ]);
    }

    public function userById(int $userId): ?array
    {
        $this->ensureUserColumns();
        $stmt = Database::connection()->prepare('SELECT id, role, is_active, name FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function ownerCount(): int
    {
        $this->ensureUserColumns();
        return (int) Database::connection()->query("SELECT COUNT(*) FROM users WHERE role = 'owner'")->fetchColumn();
    }

    public function setRole(int $userId, string $role): void
    {
        $this->ensureUserColumns();
        $safeRole = in_array($role, ['owner', 'user'], true) ? $role : 'user';
        $stmt = Database::connection()->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute(['role' => $safeRole, 'id' => $userId]);
    }

    public function resetPin(int $userId, string $pin): void
    {
        $this->ensureUserColumns();
        $stmt = Database::connection()->prepare('UPDATE users SET pin_hash = :pin_hash WHERE id = :id');
        $stmt->execute([
            'pin_hash' => password_hash($pin, PASSWORD_DEFAULT),
            'id' => $userId,
        ]);
    }

    public function logAdminAction(int $actorUserId, ?int $targetUserId, string $action, array $meta = []): void
    {
        $this->ensureUserColumns();
        $stmt = Database::connection()->prepare(
            'INSERT INTO admin_audit_logs (actor_user_id, target_user_id, action, ip_address, user_agent, meta_json)
             VALUES (:actor, :target, :action, :ip_address, :user_agent, :meta)'
        );
        $stmt->execute([
            'actor' => $actorUserId,
            'target' => $targetUserId,
            'action' => $action,
            'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'meta' => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }

    public function recentAuditLogs(int $limit = 20): array
    {
        $this->ensureUserColumns();
        $stmt = Database::connection()->prepare(
            'SELECT l.id, l.action, l.meta_json, l.created_at, l.ip_address, l.user_agent, actor.name AS actor_name, target.name AS target_name
             FROM admin_audit_logs l
             LEFT JOIN users actor ON actor.id = l.actor_user_id
             LEFT JOIN users target ON target.id = l.target_user_id
             ORDER BY l.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
