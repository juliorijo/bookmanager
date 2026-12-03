<?php

namespace BookManager\Validation;

use DateTimeImmutable;

final class TitleValidator
{
    private const REQUIRED_FIELDS = [
        'id_titulo' => 6,
        'titulo' => 60,
        'tipo' => 15,
        'id_pub' => 4,
        'notas' => 255,
        'fecha_pub' => 19,
        'contrato' => 1,
    ];

    /**
     * @param array<int, string> $publisherIds
     * @return array{values: array<string, string|null>, errors: array<string, string>}
     */
    public static function validate(array $input, array $publisherIds): array
    {
        $values = [];
        $errors = [];

        foreach (self::REQUIRED_FIELDS as $field => $maxLength) {
            $rawValue = $input[$field] ?? null;
            if (!is_string($rawValue) && !is_int($rawValue)) {
                $values[$field] = '';
                $errors[$field] = 'This field is required.';
                continue;
            }

            $value = trim((string)$rawValue);
            $values[$field] = $value;
            if ($value === '' && $field !== 'notas') {
                $errors[$field] = 'This field is required.';
                continue;
            }

            $length = self::characterLength($value);
            if ($length === null) {
                $errors[$field] = 'This field contains invalid text.';
            } elseif ($length > $maxLength) {
                $errors[$field] = 'This field exceeds its maximum length of ' . $maxLength . ' characters.';
            }
        }

        if (!isset($errors['fecha_pub']) && $values['fecha_pub'] !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $values['fecha_pub']);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if ($date === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            ) {
                $errors['fecha_pub'] = 'Enter a valid publication date and time.';
            } else {
                $values['fecha_pub'] = $date->format('Y-m-d H:i:s');
            }
        }

        foreach (['precio', 'avance'] as $field) {
            $rawValue = $input[$field] ?? null;
            if ($rawValue === null || $rawValue === '') {
                $values[$field] = null;
                continue;
            }

            if ((!is_string($rawValue) && !is_int($rawValue) && !is_float($rawValue))
                || !is_numeric($rawValue)
                || !is_finite((float)$rawValue)
            ) {
                $values[$field] = is_scalar($rawValue) ? (string)$rawValue : '';
                $errors[$field] = 'Enter a valid number or leave this field blank.';
                continue;
            }

            $value = trim((string)$rawValue);
            $values[$field] = $value;
            if ($field === 'precio' && (float)$value < 0) {
                $errors[$field] = 'Price must be zero or greater.';
            }
        }

        $rawSales = $input['total_ventas'] ?? null;
        if ($rawSales === null || $rawSales === '') {
            $values['total_ventas'] = null;
        } elseif ((!is_string($rawSales) && !is_int($rawSales))
            || filter_var($rawSales, FILTER_VALIDATE_INT) === false
        ) {
            $values['total_ventas'] = is_scalar($rawSales) ? (string)$rawSales : '';
            $errors['total_ventas'] = 'Enter a whole number or leave this field blank.';
        } else {
            $values['total_ventas'] = (string)$rawSales;
        }

        if (isset($values['id_pub']) && !isset($errors['id_pub'])
            && !in_array($values['id_pub'], array_map('strval', $publisherIds), true)
        ) {
            $errors['id_pub'] = 'Select an existing publisher.';
        }

        return ['values' => $values, 'errors' => $errors];
    }

    private static function characterLength(string $value): ?int
    {
        $length = preg_match_all('/./us', $value);
        return $length === false ? null : $length;
    }
}
