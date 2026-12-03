<?php

namespace BookManager\Tests\Unit;

use BookManager\Validation\TitleValidator;
use PHPUnit\Framework\TestCase;

final class TitleValidatorTest extends TestCase
{
    public function testRejectsNegativePrice(): void
    {
        self::assertTrue(class_exists(TitleValidator::class), 'TitleValidator must exist before validation is tested.');

        $result = TitleValidator::validate($this->validTitle(['precio' => '-0.01']), ['0736', '0877']);

        self::assertSame(['precio' => 'Price must be zero or greater.'], $result['errors']);
    }

    public function testAcceptsZeroPriceAndNullableSourceFields(): void
    {
        self::assertTrue(class_exists(TitleValidator::class), 'TitleValidator must exist before validation is tested.');

        $result = TitleValidator::validate($this->validTitle([
            'precio' => '0',
            'avance' => '',
            'total_ventas' => '',
            'notas' => '',
        ]), ['0736', '0877']);

        self::assertSame([], $result['errors']);
        self::assertSame('0', $result['values']['precio']);
        self::assertNull($result['values']['avance']);
        self::assertNull($result['values']['total_ventas']);
        self::assertSame('', $result['values']['notas']);
        self::assertSame('2024-01-02 03:04:00', $result['values']['fecha_pub']);
    }

    public function testRequiresNonNullableSourceFields(): void
    {
        self::assertTrue(class_exists(TitleValidator::class), 'TitleValidator must exist before validation is tested.');

        $result = TitleValidator::validate([], []);

        self::assertSame([
            'id_titulo',
            'titulo',
            'tipo',
            'id_pub',
            'notas',
            'fecha_pub',
            'contrato',
        ], array_keys($result['errors']));
    }

    public function testRejectsPublisherNotInDatabaseChoices(): void
    {
        self::assertTrue(class_exists(TitleValidator::class), 'TitleValidator must exist before validation is tested.');

        $result = TitleValidator::validate($this->validTitle(['id_pub' => '9999']), ['0736', '0877']);

        self::assertSame(['id_pub' => 'Select an existing publisher.'], $result['errors']);
    }

    private function validTitle(array $overrides = []): array
    {
        return array_replace([
            'id_titulo' => 'TT1001',
            'titulo' => 'Example Title',
            'tipo' => 'business',
            'id_pub' => '0736',
            'precio' => '12.50',
            'avance' => '0',
            'total_ventas' => '1',
            'notas' => 'Example note',
            'fecha_pub' => '2024-01-02T03:04',
            'contrato' => '1',
        ], $overrides);
    }
}
