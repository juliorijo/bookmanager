<?php

namespace BookManager\Repository;

use PDO;
use PDOException;

final class AdminRepository implements AdminAccountStore
{
    public function __construct(private readonly PDO $pdo)
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS bookmanager_admins (
                setup_slot TINYINT UNSIGNED NOT NULL DEFAULT 1,
                admin_id VARCHAR(100) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (setup_slot),
                UNIQUE KEY uq_bookmanager_admins_admin_id (admin_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM bookmanager_admins')->fetchColumn();
    }

    public function passwordHashFor(string $adminId): ?string
    {
        $statement = $this->pdo->prepare(
            'SELECT password_hash FROM bookmanager_admins WHERE admin_id = :admin_id'
        );
        $statement->execute(['admin_id' => $adminId]);
        $hash = $statement->fetchColumn();

        return $hash === false ? null : (string) $hash;
    }

    public function createFirst(string $adminId, string $passwordHash): bool
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO bookmanager_admins (setup_slot, admin_id, password_hash)
             VALUES (1, :admin_id, :password_hash)'
        );

        try {
            $statement->execute([
                'admin_id' => $adminId,
                'password_hash' => $passwordHash,
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000' && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return false;
            }

            throw $exception;
        }

        return true;
    }
}
