<?php

namespace BookManager\Repository;

use PDO;

final class TitleRepository
{
    private const COLUMNS = [
        'id_titulo',
        'titulo',
        'tipo',
        'id_pub',
        'precio',
        'avance',
        'total_ventas',
        'notas',
        'fecha_pub',
        'contrato',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM titulos ORDER BY id_titulo')->fetchAll();
    }

    public function find(string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM titulos WHERE id_titulo = :id');
        $statement->execute(['id' => $id]);
        $title = $statement->fetch();

        return $title === false ? null : $title;
    }

    public function create(array $fields): void
    {
        $columns = implode(', ', self::COLUMNS);
        $placeholders = implode(', ', array_map(
            static fn(string $column): string => ':' . $column,
            self::COLUMNS
        ));
        $statement = $this->pdo->prepare('INSERT INTO titulos (' . $columns . ') VALUES (' . $placeholders . ')');
        $statement->execute($this->values($fields, self::COLUMNS));
    }

    public function update(string $id, array $fields): bool
    {
        $editableColumns = array_slice(self::COLUMNS, 1);
        $assignments = implode(', ', array_map(
            static fn(string $column): string => $column . ' = :' . $column,
            $editableColumns
        ));
        $statement = $this->pdo->prepare(
            'UPDATE titulos SET ' . $assignments . ' WHERE id_titulo = :where_id'
        );
        $parameters = $this->values($fields, $editableColumns);
        $parameters['where_id'] = $id;
        $statement->execute($parameters);

        return $statement->rowCount() > 0;
    }

    public function delete(string $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM titulos WHERE id_titulo = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    private function values(array $fields, array $columns): array
    {
        $values = [];
        foreach ($columns as $column) {
            if (array_key_exists($column, $fields)) {
                $values[$column] = $fields[$column];
            }
        }

        return $values;
    }
}
