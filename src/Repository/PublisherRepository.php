<?php

namespace BookManager\Repository;

use PDO;

final class PublisherRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT id_pub, nombre_pub, ciudad, estado FROM publicadores ORDER BY id_pub')
            ->fetchAll();
    }
}
