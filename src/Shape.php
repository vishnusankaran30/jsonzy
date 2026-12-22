<?php

declare(strict_types=1);

namespace Jsonzy;

/** Describes JSON values: their type, their text format and a short preview. */
final class Shape
{
    public static function type(mixed $v): string
    {
        return match (true) {
            $v === null => 'null',
            is_bool($v) => 'boolean',
            is_int($v) => 'integer',
            is_float($v) => 'decimal',
            is_string($v) => 'text',
            is_array($v) => 'list',
            default => 'object',
        };
    }

    /** @param mixed[] $values @return string[] the types, without null */
    public static function types(array $values): array
    {
        $types = array_values(array_unique(array_map(self::type(...), $values)));
        sort($types);
        return array_values(array_diff($types, ['null']));
    }

    /** The format that all texts share, such as a date, or null. @param mixed[] $values */
    public static function format(array $values): ?string
    {
        $formats = [];
        foreach ($values as $v) {
            if (is_string($v)) {
                $formats[self::formatOf($v) ?? ''] = true;
            }
        }
        return count($formats) === 1 && key($formats) !== '' ? (string) key($formats) : null;
    }

    private static function formatOf(string $v): ?string
    {
        return match (1) {
            preg_match('/^\d{4}-\d\d-\d\d$/', $v) => 'YYYY-MM-DD',
            preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d(:\d\d(\.\d+)?)?(Z|[+-]\d\d:?\d\d)?$/', $v) => 'ISO 8601',
            preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d(:\d\d)?$/', $v) => 'YYYY-MM-DD HH:MM',
            preg_match('#^\d{1,2}/\d{1,2}/\d{4}$#', $v) => 'DD/MM/YYYY',
            preg_match('/^\d{1,2}-\d{1,2}-\d{4}$/', $v) => 'DD-MM-YYYY',
            preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]+$/', $v) => 'email',
            preg_match('#^https?://\S+$#', $v) => 'URL',
            preg_match('/^[0-9a-f]{8}-([0-9a-f]{4}-){3}[0-9a-f]{12}$/i', $v) => 'UUID',
            preg_match('/^-?\d+(\.\d+)?$/', $v) => 'number in text',
            default => null,
        };
    }

    public static function preview(mixed $v): string
    {
        if (is_object($v)) {
            return '{ ' . count(get_object_vars($v)) . ' }';
        }
        if (is_array($v)) {
            return '[ ' . count($v) . ' ]';
        }
        $text = (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE);
        return preg_match('/^.{61}/us', $text) ? preg_replace('/^(.{59}).*$/us', '$1…', $text) : $text;
    }
}
