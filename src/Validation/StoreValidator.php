<?php

namespace BookManager\Validation;

final class StoreValidator
{
    private const FIELD_LENGTHS = [
        'id_tienda' => 4,
        'nombre_tienda' => 40,
        'direcc_tienda' => 40,
        'ciudad' => 15,
        'estado' => 2,
        'pais' => 3,
        'cod_postal' => 5,
        'terminos' => 6,
    ];

    /**
     * @return array{values: array<string, string|null>, errors: array<string, string>}
     */
    public static function validate(array $input): array
    {
        $values = [];
        $errors = [];

        foreach (self::FIELD_LENGTHS as $field => $maxLength) {
            $rawValue = $input[$field] ?? null;
            if (!is_string($rawValue) && !is_int($rawValue)) {
                $values[$field] = '';
                $errors[$field] = $field === 'nombre_tienda'
                    ? 'Store name is required.'
                    : 'This field is required.';
                continue;
            }

            $value = trim((string)$rawValue);
            $values[$field] = $value;
            if ($value === '') {
                $errors[$field] = $field === 'nombre_tienda'
                    ? 'Store name is required.'
                    : 'This field is required.';
                continue;
            }

            $length = self::characterLength($value);
            if ($length === null) {
                $errors[$field] = 'This field contains invalid text.';
            } elseif ($length > $maxLength) {
                $errors[$field] = 'This field exceeds its maximum length of ' . $maxLength . ' characters.';
            }
        }

        return ['values' => $values, 'errors' => $errors];
    }

    private static function characterLength(string $value): ?int
    {
        $length = preg_match_all('/./us', $value);
        return $length === false ? null : $length;
    }
}
