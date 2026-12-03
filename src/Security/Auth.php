<?php

namespace BookManager\Security;

use BookManager\Repository\AdminAccountStore;
use RuntimeException;

final class Auth
{
    public function __construct(private readonly AdminAccountStore $admins)
    {
    }

    public function check(): bool
    {
        return isset($_SESSION['admin_id']) && is_string($_SESSION['admin_id']);
    }

    public function requireAdmin(): void
    {
        if (!$this->check()) {
            throw new RuntimeException('Administrator authentication is required.');
        }
    }

    public function login(string $adminId, string $password): bool
    {
        $hash = $this->admins->passwordHashFor($adminId);
        if ($hash === null || !password_verify($password, $hash)) {
            return false;
        }

        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Unable to renew the administrator session.');
        }
        $_SESSION = ['admin_id' => $adminId];

        return true;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE && !session_regenerate_id(true)) {
            throw new RuntimeException('Unable to invalidate the administrator session.');
        }
    }
}
