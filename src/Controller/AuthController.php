<?php

namespace BookManager\Controller;

use BookManager\Repository\AdminAccountStore;
use BookManager\Security\Auth;
use BookManager\Security\Csrf;
final class AuthController
{
    public function __construct(
        private readonly AdminAccountStore $admins,
        private readonly Auth $auth,
        private readonly ?string $setupSecret = null
    ) {
    }

    public function setup(string $method, array $input, ?string $csrfToken): array
    {
        $submittedSecret = $input['setup_token'] ?? null;
        if ($this->setupSecret === null
            || strlen($this->setupSecret) < 32
            || !is_string($submittedSecret)
            || !hash_equals($this->setupSecret, $submittedSecret)
            || strtoupper($method) !== 'POST'
            || !Csrf::verify($csrfToken)
            || $this->admins->count() !== 0
        ) {
            return ['success' => false, 'message' => 'Administrator setup is unavailable.'];
        }

        $adminId = $input['admin_id'] ?? null;
        $password = $input['password'] ?? null;
        $confirmation = $input['password_confirmation'] ?? null;
        if (!is_string($adminId) || !is_string($password) || !is_string($confirmation)) {
            return ['success' => false, 'message' => 'Enter an administrator name and password.'];
        }

        $adminId = trim($adminId);
        if ($adminId === '' || strlen($adminId) > 100) {
            return ['success' => false, 'message' => 'Administrator name must contain 1 to 100 characters.'];
        }
        if (strlen($password) < 12 || $password !== $confirmation) {
            return ['success' => false, 'message' => 'Use a matching password of at least 12 characters.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (!$this->admins->createFirst($adminId, $hash)) {
            return ['success' => false, 'message' => 'Administrator setup is unavailable.'];
        }

        return ['success' => true, 'message' => 'Administrator account created. You may now sign in.'];
    }

    public function login(string $method, array $input, ?string $csrfToken): array
    {
        if (strtoupper($method) !== 'POST' || !Csrf::verify($csrfToken)) {
            return ['success' => false, 'message' => 'Invalid login request.'];
        }

        $adminId = $input['admin_id'] ?? null;
        $password = $input['password'] ?? null;
        if (!is_string($adminId) || !is_string($password) || !$this->auth->login(trim($adminId), $password)) {
            return ['success' => false, 'message' => 'Invalid administrator name or password.'];
        }

        return ['success' => true, 'message' => 'Signed in.'];
    }

    public function logout(string $method, ?string $csrfToken): array
    {
        if (strtoupper($method) !== 'POST' || !Csrf::verify($csrfToken)) {
            return ['success' => false, 'message' => 'Invalid logout request.'];
        }

        $this->auth->logout();

        return ['success' => true, 'message' => 'Signed out.'];
    }
}
