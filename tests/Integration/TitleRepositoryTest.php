<?php

namespace BookManager\Tests\Integration;

use BookManager\Repository\PublisherRepository;
use BookManager\Repository\TitleRepository;
use BookManager\Tests\Support\MySqlTestCase;
use PDO;

final class TitleRepositoryTest extends MySqlTestCase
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

    public function testTitleRepositorySupportsPreparedCrudAndPublisherChoices(): void
    {
        self::assertTrue(class_exists(TitleRepository::class), 'TitleRepository must exist before CRUD is tested.');
        self::assertTrue(class_exists(PublisherRepository::class), 'PublisherRepository must exist before lookup is tested.');

        $titles = new TitleRepository($this->pdo);
        $publishers = new PublisherRepository($this->pdo);
        self::assertCount(3, $publishers->all());
        self::assertSame('0736', $publishers->all()[0]['id_pub']);
        self::assertCount(18, $titles->all());
        self::assertSame('The Busy Executive\'s Database Guide', $titles->find('BU1032')['titulo']);

        $title = [
            'id_titulo' => 'TT1001',
            'titulo' => "Expert's Guide; DROP TABLE tiendas --",
            'tipo' => 'business',
            'id_pub' => '0736',
            'precio' => '0',
            'avance' => null,
            'total_ventas' => null,
            'notas' => '',
            'fecha_pub' => '2024-01-02 03:04:00',
            'contrato' => '1',
        ];
        $titles->create($title);
        $created = $titles->find('TT1001');
        self::assertSame($title['titulo'], $created['titulo']);
        self::assertSame('0736', $created['id_pub']);
        self::assertEquals(0.0, $created['precio']);
        self::assertNull($created['avance']);
        self::assertNull($created['total_ventas']);
        self::assertSame('', $created['notas']);

        $updated = array_replace($title, [
            'titulo' => "Updated ' Title",
            'precio' => '12.5',
            'avance' => '1.25',
            'total_ventas' => '3',
        ]);
        self::assertTrue($titles->update('TT1001', $updated));
        self::assertSame($updated['titulo'], $titles->find('TT1001')['titulo']);
        self::assertEquals(12.5, $titles->find('TT1001')['precio']);
        self::assertFalse($titles->update('TT9999', $updated));

        self::assertNull($titles->find("TT1001' OR '1'='1"));
        self::assertTrue($titles->delete('TT1001'));
        self::assertNull($titles->find('TT1001'));
        self::assertFalse($titles->delete('TT9999'));
        self::assertSame(18, count($titles->all()));
        self::assertCount(7, $this->pdo->query('SELECT * FROM tiendas')->fetchAll(PDO::FETCH_ASSOC));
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
