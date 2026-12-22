<?php

declare(strict_types=1);

namespace Jsonzy;

/** The HTTP API, without any echo or header() call, so that it can be tested. */
final class Api
{
    /** @return array{int, string, string} status, content type, body */
    public static function handle(string $method, string $body, array $query = []): array
    {
        $lang = Text::for($query['lang'] ?? null);
        if ($method !== 'POST') {
            return self::error(405, 'error.method', $lang);
        }
        if (strlen($body) > 3 * JsonReader::MAX_BYTES) {
            return self::error(413, 'error.size', $lang);
        }
        $request = json_decode($body, false, JsonReader::MAX_DEPTH + 2);
        if (!is_object($request)) {
            return self::error(400, 'error.request', $lang);
        }
        $lang = Text::for($request->lang ?? $lang->lang);

        try {
            $values = [];
            foreach (['old', 'new'] as $side) {
                if (is_string($request->{"{$side}_text"} ?? null)) {
                    $values[] = JsonReader::read($request->{"{$side}_text"}, $side);
                } elseif (property_exists($request, $side)) {
                    $values[] = $request->$side;
                } else {
                    return self::error(400, 'error.request', $lang);
                }
            }
        } catch (InputError $e) {
            return self::error(422, $e->key, $lang, ['side' => $e->side, 'line' => $e->errorLine]);
        }

        $report = new Report((new Comparer())->compare(...$values), $lang);
        if (($query['format'] ?? '') === 'markdown') {
            return [200, 'text/markdown; charset=utf-8', $report->toMarkdown()];
        }
        return [200, 'application/json; charset=utf-8', self::json($report->toArray())];
    }

    private static function error(int $status, string $key, Text $text, array $more = []): array
    {
        $message = $text->get($key, ['line' => (string) ($more['line'] ?? '')]);
        return [$status, 'application/json; charset=utf-8', self::json(['error' => $message] + array_filter($more, static fn ($v) => $v !== null))];
    }

    private static function json(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR, 256);
    }
}
