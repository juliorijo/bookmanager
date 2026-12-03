<?php

namespace BookManager\Tests\Integration;

use BookManager\Repository\StoreRepository;
use BookManager\Tests\Support\MySqlTestCase;
use PDO;

final class StoreRepositoryTest extends MySqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->importSchema();
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo)) {
            foreach (['titulos', 'tiendas', 'publicadores', 'bookmanager_admins'] as $table) {
                $this->pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
            }
        }

        parent::tearDown();
    }

    public function testStoreRepositoryUsesPreparedCrudAndHandlesMissingIds(): void
    {
        self::assertTrue(class_exists(StoreRepository::class), 'StoreRepository must exist before CRUD is tested.');

        $repository = new StoreRepository($this->pdo);
        self::assertCount(7, $repository->all());
        self::assertSame('Barnum\'s', $repository->find('7066')['nombre_tienda']);

        $store = [
            'id_tienda' => '9001',
            'nombre_tienda' => "O'Reilly ; DROP TABLE titulos --",
            'direcc_tienda' => "1 'Main' St.",
            'ciudad' => "St. John's",
            'estado' => 'CA',
            'pais' => 'USA',
            'cod_postal' => '90001',
            'terminos' => 'Net 30',
        ];
        $repository->create($store);
        self::assertSame($store, $repository->find('9001'));

        $updated = array_replace($store, ['nombre_tienda' => "Updated ' Shop"]);
        self::assertTrue($repository->update('9001', $updated));
        self::assertSame($updated, $repository->find('9001'));
        self::assertNull($repository->find('9002'));
        self::assertFalse($repository->update('9002', $updated));

        self::assertTrue($repository->delete('9001'));
        self::assertNull($repository->find('9001'));
        self::assertFalse($repository->delete('9002'));
        self::assertSame(7, count($repository->all()));
    }

    private function importSchema(): void
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/database/import.sql');
        self::assertNotFalse($sql);

        $statement = $this->pdo->query($sql);
        self::assertInstanceOf(\PDOStatement::class, $statement);
        while ($statement->nextRowset()) {
        }
        $statement->closeCursor();
    }
}
