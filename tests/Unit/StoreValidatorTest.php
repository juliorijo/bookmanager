<?php

namespace BookManager\Tests\Unit;

use BookManager\Validation\StoreValidator;
use PHPUnit\Framework\TestCase;

final class StoreValidatorTest extends TestCase
{
    public function testRejectsWhitespaceOnlyStoreName(): void
    {
        self::assertTrue(class_exists(StoreValidator::class), 'StoreValidator must exist before validation is tested.');

        $result = StoreValidator::validate($this->validStore(['nombre_tienda' => " \t "]));

        self::assertSame(['nombre_tienda' => 'Store name is required.'], $result['errors']);
    }

    public function testRequiresEveryNonNullableStoreField(): void
    {
        self::assertTrue(class_exists(StoreValidator::class), 'StoreValidator must exist before validation is tested.');

        $result = StoreValidator::validate([]);

        self::assertSame([
            'id_tienda',
            'nombre_tienda',
            'direcc_tienda',
            'ciudad',
            'estado',
            'pais',
            'cod_postal',
            'terminos',
        ], array_keys($result['errors']));
    }

    private function validStore(array $overrides = []): array
    {
        return array_replace([
            'id_tienda' => '9001',
            'nombre_tienda' => 'Example Books',
            'direcc_tienda' => '1 Library Way',
            'ciudad' => 'Boston',
            'estado' => 'MA',
            'pais' => 'USA',
            'cod_postal' => '02108',
            'terminos' => 'Net 30',
        ], $overrides);
    }
}
