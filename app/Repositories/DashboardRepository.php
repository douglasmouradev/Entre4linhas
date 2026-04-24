<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class DashboardRepository
{
    private function ensureAvailabilityTable(): void
    {
        $pdo = Database::connection();
        $sql = "CREATE TABLE IF NOT EXISTS round_availability (
            id INT PRIMARY KEY AUTO_INCREMENT,
            round_id INT NOT NULL,
            user_id INT NOT NULL,
            status ENUM('confirmado', 'ausente') NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_round_user (round_id, user_id),
            INDEX idx_round_status (round_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

        $pdo->exec($sql);

        $hasCapacity = (bool) $pdo->query("SHOW COLUMNS FROM rounds LIKE 'capacity'")->fetch();
        if (!$hasCapacity) {
            $pdo->exec('ALTER TABLE rounds ADD COLUMN capacity INT NOT NULL DEFAULT 22 AFTER location');
        }

        $hasStatus = (bool) $pdo->query("SHOW COLUMNS FROM rounds LIKE 'status'")->fetch();
        if (!$hasStatus) {
            $pdo->exec("ALTER TABLE rounds ADD COLUMN status ENUM('aberta','fechada','encerrada') NOT NULL DEFAULT 'aberta' AFTER capacity");
        }
    }

    public function nextRound(): array
    {
        $this->ensureAvailabilityTable();
        $sql = "SELECT * FROM rounds WHERE status IN ('aberta','fechada') ORDER BY COALESCE(match_datetime, '2099-12-31 00:00:00'), id ASC LIMIT 1";
        $round = Database::connection()->query($sql)->fetch();

        return $round ?: [];
    }

    public function userAvailability(int $roundId, int $userId): ?string
    {
        $this->ensureAvailabilityTable();

        $sql = 'SELECT status FROM round_availability WHERE round_id = :round_id AND user_id = :user_id LIMIT 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'round_id' => $roundId,
            'user_id' => $userId,
        ]);

        $status = $stmt->fetchColumn();
        return $status !== false ? (string) $status : null;
    }

    public function saveAvailability(int $roundId, int $userId, string $status): void
    {
        $this->ensureAvailabilityTable();
        $round = $this->roundById($roundId);
        if (!$round || ($round['status'] ?? 'aberta') !== 'aberta') {
            throw new \RuntimeException('Rodada não está aberta para respostas.');
        }

        $safeStatus = in_array($status, ['confirmado', 'ausente'], true) ? $status : 'confirmado';
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $sql = "INSERT INTO round_availability (round_id, user_id, status)
                    VALUES (:round_id, :user_id, :status)
                    ON DUPLICATE KEY UPDATE status = VALUES(status), updated_at = CURRENT_TIMESTAMP";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'round_id' => $roundId,
                'user_id' => $userId,
                'status' => $safeStatus,
            ]);

            $this->recalculateCounters($roundId);
            $pdo->commit();
        } catch (\Throwable) {
            $pdo->rollBack();
            throw new \RuntimeException('Falha ao salvar disponibilidade da rodada.');
        }
    }

    private function recalculateCounters(int $roundId): void
    {
        $roundSql = 'SELECT capacity, confirmed_count, pending_count, absent_count FROM rounds WHERE id = :id LIMIT 1';
        $roundStmt = Database::connection()->prepare($roundSql);
        $roundStmt->execute(['id' => $roundId]);
        $round = $roundStmt->fetch();
        if (!$round) {
            return;
        }

        $countSql = "SELECT
                SUM(CASE WHEN status = 'confirmado' THEN 1 ELSE 0 END) AS confirmed,
                SUM(CASE WHEN status = 'ausente' THEN 1 ELSE 0 END) AS absent
            FROM round_availability
            WHERE round_id = :round_id";
        $countStmt = Database::connection()->prepare($countSql);
        $countStmt->execute(['round_id' => $roundId]);
        $counts = $countStmt->fetch() ?: [];

        $confirmed = (int) ($counts['confirmed'] ?? 0);
        $absent = (int) ($counts['absent'] ?? 0);
        $capacity = max(0, (int) ($round['capacity'] ?? 22));
        $pending = max(0, $capacity - ($confirmed + $absent));

        $update = 'UPDATE rounds SET confirmed_count = :confirmed, pending_count = :pending, absent_count = :absent WHERE id = :id';
        $updateStmt = Database::connection()->prepare($update);
        $updateStmt->execute([
            'confirmed' => $confirmed,
            'pending' => $pending,
            'absent' => $absent,
            'id' => $roundId,
        ]);
    }

    public function gameCenterCards(): array
    {
        return [
            ['title' => 'FANTASY LEAGUE', 'slug' => 'fantasy', 'class' => 'card-blue'],
            ['title' => 'FINANCEIRO', 'slug' => 'finance', 'class' => 'card-green'],
            ['title' => 'RANKINGS', 'slug' => 'ranking', 'class' => 'card-orange'],
            ['title' => 'RAIO X', 'slug' => 'raiox', 'class' => 'card-purple'],
            ['title' => 'RESENHAS', 'slug' => 'resenhas', 'class' => 'card-red'],
            ['title' => 'MINHA REGIÃO', 'slug' => 'regiao', 'class' => 'card-indigo'],
        ];
    }

    public function nextEvents(): array
    {
        $sql = 'SELECT * FROM events ORDER BY COALESCE(event_datetime, "2099-12-31 00:00:00"), id ASC LIMIT 5';
        return Database::connection()->query($sql)->fetchAll();
    }

    public function marketDemands(): array
    {
        $sql = "SELECT * FROM market_demands WHERE COALESCE(status, 'aberta') = 'aberta' ORDER BY COALESCE(demand_datetime, '2099-12-31 00:00:00'), id DESC";
        return Database::connection()->query($sql)->fetchAll();
    }

    public function payments(): array
    {
        $sql = 'SELECT * FROM payments ORDER BY COALESCE(payment_datetime, "2099-12-31 00:00:00"), id DESC LIMIT 10';
        return Database::connection()->query($sql)->fetchAll();
    }

    public function players(): array
    {
        $sql = 'SELECT * FROM players ORDER BY overall_rating DESC';
        return Database::connection()->query($sql)->fetchAll();
    }

    public function lastAvailabilityUpdate(int $roundId): ?string
    {
        $this->ensureAvailabilityTable();
        $stmt = Database::connection()->prepare('SELECT MAX(updated_at) FROM round_availability WHERE round_id = :round_id');
        $stmt->execute(['round_id' => $roundId]);
        $value = $stmt->fetchColumn();
        return $value !== false && $value !== null ? (string) $value : null;
    }

    public function pendingUsersForRound(int $roundId, int $limit = 5): array
    {
        $this->ensureAvailabilityTable();
        $sql = "SELECT u.id, u.name
                FROM users u
                LEFT JOIN round_availability ra ON ra.user_id = u.id AND ra.round_id = :round_id
                WHERE u.is_active = 1
                  AND u.role = 'user'
                  AND ra.id IS NULL
                ORDER BY u.name ASC
                LIMIT :limit";
        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue(':round_id', $roundId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function roundById(int $roundId): ?array
    {
        $this->ensureAvailabilityTable();
        $stmt = Database::connection()->prepare('SELECT * FROM rounds WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $roundId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function closeRound(int $roundId): void
    {
        $stmt = Database::connection()->prepare("UPDATE rounds SET status = 'fechada' WHERE id = :id");
        $stmt->execute(['id' => $roundId]);
    }

    public function createRound(string $title, string $location, string $matchDateTime, int $capacity): void
    {
        $formatted = date('d/m/Y H:i', strtotime($matchDateTime));
        $stmt = Database::connection()->prepare(
            'INSERT INTO rounds (title, match_date, match_datetime, location, capacity, status, confirmed_count, pending_count, absent_count)
             VALUES (:title, :match_date, :match_datetime, :location, :capacity, "aberta", 0, :pending, 0)'
        );
        $stmt->execute([
            'title' => $title,
            'match_date' => $formatted,
            'match_datetime' => $matchDateTime,
            'location' => $location,
            'capacity' => max(2, $capacity),
            'pending' => max(2, $capacity),
        ]);
    }

    public function createEvent(string $title, string $dateTime, string $status): void
    {
        $safeStatus = in_array($status, ['confirmado', 'pendente', 'agendado'], true) ? $status : 'agendado';
        $formatted = date('d/m/Y H:i', strtotime($dateTime));
        $stmt = Database::connection()->prepare(
            'INSERT INTO events (title, event_date, event_datetime, status) VALUES (:title, :event_date, :event_datetime, :status)'
        );
        $stmt->execute([
            'title' => $title,
            'event_date' => $formatted,
            'event_datetime' => $dateTime,
            'status' => $safeStatus,
        ]);
    }

    public function createDemand(string $teamName, string $level, string $dateTime, string $location, string $needs, string $reward): void
    {
        $pdo = Database::connection();
        $hasStatus = (bool) $pdo->query("SHOW COLUMNS FROM market_demands LIKE 'status'")->fetch();
        if (!$hasStatus) {
            $pdo->exec("ALTER TABLE market_demands ADD COLUMN status ENUM('aberta','preenchida','encerrada') NOT NULL DEFAULT 'aberta'");
        }
        $hasDateTime = (bool) $pdo->query("SHOW COLUMNS FROM market_demands LIKE 'demand_datetime'")->fetch();
        if (!$hasDateTime) {
            $pdo->exec("ALTER TABLE market_demands ADD COLUMN demand_datetime DATETIME NULL AFTER demand_date");
        }

        $formatted = date('d/m/Y H:i', strtotime($dateTime));
        $stmt = $pdo->prepare(
            'INSERT INTO market_demands (team_name, level, demand_date, demand_datetime, location, needs, reward, status)
             VALUES (:team_name, :level, :demand_date, :demand_datetime, :location, :needs, :reward, "aberta")'
        );
        $stmt->execute([
            'team_name' => $teamName,
            'level' => $level,
            'demand_date' => $formatted,
            'demand_datetime' => $dateTime,
            'location' => $location,
            'needs' => $needs,
            'reward' => $reward,
        ]);
    }

    public function createPayment(string $description, string $dateTime, float $amount, string $status): void
    {
        $pdo = Database::connection();
        $hasDateTime = (bool) $pdo->query("SHOW COLUMNS FROM payments LIKE 'payment_datetime'")->fetch();
        if (!$hasDateTime) {
            $pdo->exec("ALTER TABLE payments ADD COLUMN payment_datetime DATETIME NULL AFTER payment_date");
        }
        $hasStatus = (bool) $pdo->query("SHOW COLUMNS FROM payments LIKE 'status'")->fetch();
        if (!$hasStatus) {
            $pdo->exec("ALTER TABLE payments ADD COLUMN status ENUM('pago','pendente','vencido') NOT NULL DEFAULT 'pendente'");
        }
        $safeStatus = in_array($status, ['pago', 'pendente', 'vencido'], true) ? $status : 'pendente';
        $formatted = date('d/m/Y H:i', strtotime($dateTime));
        $stmt = $pdo->prepare(
            'INSERT INTO payments (description, payment_date, payment_datetime, amount, status) VALUES (:description, :payment_date, :payment_datetime, :amount, :status)'
        );
        $stmt->execute([
            'description' => $description,
            'payment_date' => $formatted,
            'payment_datetime' => $dateTime,
            'amount' => max(0, $amount),
            'status' => $safeStatus,
        ]);
    }
}
