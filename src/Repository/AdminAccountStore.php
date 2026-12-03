<?php

namespace BookManager\Repository;

interface AdminAccountStore
{
    public function count(): int;

    public function passwordHashFor(string $adminId): ?string;

    public function createFirst(string $adminId, string $passwordHash): bool;
}
