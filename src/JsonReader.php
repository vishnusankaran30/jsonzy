<?php

declare(strict_types=1);

namespace Jsonzy;

/** Reads JSON text. When it is wrong, finds the line, because json_decode() does not tell it. */
final class JsonReader
{
    public const MAX_BYTES = 200_000;
    public const MAX_DEPTH = 64;

    /** Objects stay objects, so {} and [] are not mixed up. */
    public static function read(string $text, string $side): mixed
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
        if (trim($text) === '') {
            throw new InputError('error.empty', $side);
        }
        if (strlen($text) > self::MAX_BYTES) {
            throw new InputError('error.size', $side);
        }
        $value = json_decode($text, false, self::MAX_DEPTH);
        if (json_last_error() === JSON_ERROR_DEPTH) {
            throw new InputError('error.depth', $side);
        }
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InputError('error.syntax', $side, self::errorLine($text));
        }
        return $value;
    }

    /** Walk through the tokens until one does not fit. Return its line. */
    public static function errorLine(string $text): int
    {
        $string = '"(?:[^"\\\\\x00-\x1F]|\\\\(?:["\\\\\/bfnrt]|u[0-9a-fA-F]{4}))*+"';
        $number = '-?(?:0|[1-9]\d*)(?:\.\d+)?(?:[eE][+-]?\d+)?';
        $at = 0;
        $open = [];
        $want = 'value';   // value, key, colon, or after (a comma or a closing bracket)
        $first = false;    // directly after { or [, a closing bracket is also fine
        $length = strlen($text);

        while (true) {
            $at += strspn($text, " \t\r\n", $at);
            if ($at >= $length) {
                break;
            }
            $c = $text[$at];
            $inside = end($open);
            if ($first && (($inside === '{' && $c === '}') || ($inside === '[' && $c === ']'))) {
                array_pop($open);
                $want = 'after';
                $at++;
            } elseif ($want === 'value' && ($c === '{' || $c === '[')) {
                $open[] = $c;
                $want = $c === '{' ? 'key' : 'value';
                $first = true;
                $at++;
                continue;
            } elseif ($want === 'value' && preg_match("/\G(?:$string|$number|true|false|null)(?![\w.])/", $text, $m, 0, $at)) {
                $want = 'after';
                $at += strlen($m[0]);
            } elseif ($want === 'key' && preg_match("/\G$string/", $text, $m, 0, $at)) {
                $want = 'colon';
                $at += strlen($m[0]);
            } elseif ($want === 'colon' && $c === ':') {
                $want = 'value';
                $at++;
            } elseif ($want === 'after' && $c === ',' && $inside) {
                $want = $inside === '{' ? 'key' : 'value';
                $at++;
            } elseif ($want === 'after' && (($inside === '{' && $c === '}') || ($inside === '[' && $c === ']'))) {
                array_pop($open);
                $at++;
            } else {
                break;
            }
            $first = false;
        }
        return substr_count($text, "\n", 0, min($at, $length)) + 1;
    }
}
