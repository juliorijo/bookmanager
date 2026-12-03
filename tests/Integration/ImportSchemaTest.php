<?php

namespace BookManager\Tests\Integration;

use BookManager\Tests\Support\MySqlTestCase;
use PDO;

final class ImportSchemaTest extends MySqlTestCase
{
    protected function tearDown(): void
    {
        if (isset($this->pdo)) {
            foreach (['titulos', 'tiendas', 'publicadores', 'bookmanager_admins'] as $table) {
                $this->pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
            }
        }

        parent::tearDown();
    }

    public function testScopedImportPreservesSchemaAndSeedDataAndIsRerunnable(): void
    {
        self::assertSame([], $this->tableNames(), 'Use a fresh disposable database for this test.');

        $importPath = dirname(__DIR__, 2) . '/database/import.sql';
        self::assertFileExists($importPath);

        $this->runImport($importPath);
        $this->assertImportedTablesAndSchema();
        $this->assertPublisherSeedData();
        $this->assertStoreSeedData();
        $this->assertTitleSeedData();
        $firstImport = $this->snapshot();

        $this->runImport($importPath);

        self::assertSame($firstImport, $this->snapshot(), 'A repeated import must not change or duplicate data.');
    }

    private function runImport(string $path): void
    {
        $sql = file_get_contents($path);
        self::assertNotFalse($sql);

        $statement = $this->pdo->query($sql);
        self::assertInstanceOf(\PDOStatement::class, $statement);
        while ($statement->nextRowset()) {
        }
        $statement->closeCursor();
    }

    private function assertImportedTablesAndSchema(): void
    {
        self::assertSame(
            ['bookmanager_admins', 'publicadores', 'tiendas', 'titulos'],
            $this->tableNames(),
            'The import must create only the three required source tables and the app-owned admin table.'
        );

        $expectedColumns = [
            'publicadores' => [
                ['id_pub', 'varchar', 4, 'NO'],
                ['nombre_pub', 'varchar', 30, 'NO'],
                ['ciudad', 'varchar', 15, 'NO'],
                ['estado', 'varchar', 2, 'NO'],
            ],
            'tiendas' => [
                ['id_tienda', 'varchar', 4, 'NO'],
                ['nombre_tienda', 'varchar', 40, 'NO'],
                ['direcc_tienda', 'varchar', 40, 'NO'],
                ['ciudad', 'varchar', 15, 'NO'],
                ['estado', 'varchar', 2, 'NO'],
                ['pais', 'varchar', 3, 'NO'],
                ['cod_postal', 'varchar', 5, 'NO'],
                ['terminos', 'varchar', 6, 'NO'],
            ],
            'titulos' => [
                ['id_titulo', 'varchar', 6, 'NO'],
                ['titulo', 'varchar', 60, 'NO'],
                ['tipo', 'varchar', 15, 'NO'],
                ['id_pub', 'varchar', 4, 'NO'],
                ['precio', 'double', null, 'YES'],
                ['avance', 'double', null, 'YES'],
                ['total_ventas', 'int', null, 'YES'],
                ['notas', 'varchar', 255, 'NO'],
                ['fecha_pub', 'datetime', null, 'NO'],
                ['contrato', 'varchar', 1, 'NO'],
            ],
        ];

        foreach ($expectedColumns as $table => $expected) {
            $statement = $this->pdo->prepare(
                'SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table
                 ORDER BY ORDINAL_POSITION'
            );
            $statement->execute(['table' => $table]);
            self::assertSame($expected, $statement->fetchAll(PDO::FETCH_NUM), $table . ' source columns changed.');

            $tableStatement = $this->pdo->prepare(
                'SELECT ENGINE, TABLE_COLLATION
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table'
            );
            $tableStatement->execute(['table' => $table]);
            $tableInfo = $tableStatement->fetch(PDO::FETCH_NUM);
            self::assertSame('MyISAM', $tableInfo[0]);
            self::assertStringStartsWith('latin1_', $tableInfo[1]);
        }

        $adminColumns = $this->pdo->query(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'bookmanager_admins\'
             ORDER BY ORDINAL_POSITION'
        )->fetchAll(PDO::FETCH_COLUMN);
        self::assertSame(['setup_slot', 'admin_id', 'password_hash', 'created_at'], $adminColumns);
    }

    private function assertPublisherSeedData(): void
    {
        $actual = $this->pdo->query('SELECT id_pub, nombre_pub, ciudad, estado FROM publicadores ORDER BY id_pub')
            ->fetchAll(PDO::FETCH_NUM);

        self::assertSame([
            ['0736', 'New Age Books', 'Boston', 'MA'],
            ['0877', 'Binnet & Hardley', 'Washington', 'DC'],
            ['1389', 'Algodata Infosystems', 'Berkeley', 'CA'],
        ], $actual);
    }

    private function assertStoreSeedData(): void
    {
        $actual = $this->pdo->query(
            'SELECT id_tienda, nombre_tienda, direcc_tienda, ciudad, estado, pais, cod_postal, terminos
             FROM tiendas ORDER BY id_tienda'
        )->fetchAll(PDO::FETCH_NUM);

        self::assertSame([
            ['5023', 'Thoreau Reading Discount Chain', '20435 Walden Expressway', 'Concord', 'MA', 'USA', '01776', 'Net 60'],
            ['6380', 'Eric the Read Books', '788 Catamaugus Ave.', 'Seattle', 'WA', 'USA', '98056', 'Net 60'],
            ['7066', 'Barnum\'s', '567 Pasadena Ave.', 'Tustin', 'CA', 'USA', '92789', 'Net 30'],
            ['7067', 'News & Brews', '577 First St.', 'Los Gatos', 'CA', 'USA', '96745', 'Net 30'],
            ['7131', 'Doc-U-Mat: Quality Laundry and Books', '24-A Avrogado Way', 'Remulade', 'WA', 'USA', '98014', 'Net 60'],
            ['7896', 'Fricative Bookshop', '89 Madison St.', 'Fremont', 'CA', 'USA', '90019', 'Net 60'],
            ['8042', 'Bookbeat', '679 Carson St.', 'Portland', 'OR', 'USA', '89076', 'Net 30'],
        ], $actual);
    }

    private function assertTitleSeedData(): void
    {
        $ids = $this->pdo->query('SELECT id_titulo FROM titulos ORDER BY id_titulo')
            ->fetchAll(PDO::FETCH_COLUMN);
        self::assertSame([
            'BU1032', 'BU1111', 'BU2075', 'BU7832', 'MC2222', 'MC3021', 'MC3026',
            'PC1035', 'PC8888', 'PC9999', 'PS1372', 'PS2091', 'PS2106', 'PS3333',
            'PS7777', 'TC3218', 'TC4203', 'TC7777',
        ], $ids);

        $titleStatement = $this->pdo->prepare(
            'SELECT titulo, tipo, id_pub, precio, avance, total_ventas, notas, fecha_pub, contrato
             FROM titulos WHERE id_titulo = :id'
        );
        $titleStatement->execute(['id' => 'BU1032']);
        self::assertSame([
            'titulo' => 'The Busy Executive\'s Database Guide',
            'tipo' => 'business',
            'id_pub' => '1389',
            'precio' => 20.0,
            'avance' => 5000.0,
            'total_ventas' => 4095,
            'notas' => 'An overview of available database systems with emphasis on common business applications.  Illustrated.',
            'fecha_pub' => '1986-06-12 12:00:00',
            'contrato' => '1',
        ], $titleStatement->fetch(PDO::FETCH_ASSOC));

        $titleStatement->execute(['id' => 'MC3026']);
        $nullableTitle = $titleStatement->fetch(PDO::FETCH_ASSOC);
        self::assertNull($nullableTitle['precio']);
        self::assertNull($nullableTitle['avance']);
        self::assertNull($nullableTitle['total_ventas']);
        self::assertSame('', $nullableTitle['notas']);
    }

    private function snapshot(): array
    {
        $snapshot = ['tables' => $this->tableNames()];
        foreach (['publicadores', 'tiendas', 'titulos'] as $table) {
            $snapshot[$table] = $this->pdo->query('SELECT * FROM ' . $table . ' ORDER BY 1')->fetchAll(PDO::FETCH_NUM);
        }

        return $snapshot;
    }

    private function tableNames(): array
    {
        return $this->pdo->query(
            'SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = \'BASE TABLE\'
             ORDER BY TABLE_NAME'
        )->fetchAll(PDO::FETCH_COLUMN);
    }
}
