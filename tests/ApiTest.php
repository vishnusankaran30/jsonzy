<?php

declare(strict_types=1);

use Jsonzy\{Api, JsonReader, Text};
use PHPUnit\Framework\TestCase;

final class ApiTest extends TestCase
{
    private function post(mixed $data, array $query = []): array
    {
        [$status, , $body] = Api::handle('POST', is_string($data) ? $data : json_encode($data), $query);
        return [$status, json_decode($body, true)];
    }

    public function testAcceptsValuesAndText(): void
    {
        [$status, $a] = $this->post('{"old":{"x":1},"new":{"x":"1"}}');
        $this->assertSame(200, $status);
        $this->assertTrue($a['breaking']);
        $this->assertSame(1, $a['summary']['breaks']);
        $this->assertSame($a, $this->post(['old_text' => '{"x":1}', 'new_text' => '{"x":"1"}'])[1]);
        $this->assertFalse($this->post('{"old":null,"new":null}')[1]['breaking'], 'null is a valid value');
    }

    public function testWrongRequests(): void
    {
        $this->assertSame(405, Api::handle('GET', '')[0]);
        foreach (['', 'x', '[]', '{}', '{"old":1}'] as $body) {
            $this->assertSame(400, $this->post($body)[0], $body);
        }
        $this->assertSame(413, $this->post(str_repeat(' ', 700_000))[0]);
        $this->assertSame(422, $this->post(['old_text' => str_repeat(' ', 250_000) . '1', 'new_text' => '1'])[0]);
        $this->assertSame(422, $this->post(['old_text' => str_repeat('[', 80) . str_repeat(']', 80), 'new_text' => '1'])[0]);
    }

    public function testDeepJsonThatIsAllowedWorks(): void
    {
        $deep = str_repeat('{"a":', 60) . '1' . str_repeat('}', 60);
        $this->assertSame(200, $this->post(['old_text' => $deep, 'new_text' => $deep])[0]);
    }

    public function testSyntaxErrorTellsTheSideAndTheLine(): void
    {
        [$status, $answer] = $this->post(['old_text' => '{"a":1}', 'new_text' => "{\n  \"a\": 1,\n  \"b\": 2,\n}"]);
        $this->assertSame([422, 'new', 4], [$status, $answer['side'], $answer['line']]);
    }

    public function testErrorLines(): void
    {
        $wrong = ["{\n\"a\" 1}" => 2, "{\n\"a\":\n'x'}" => 3, "[1,\n2" => 2, "[1\n2]" => 2, "{a:1}" => 1, "[\n01]" => 2, "[1]\n]" => 2, "[true,\nnope]" => 2, "{\"a\":1,\n}" => 2];
        foreach ($wrong as $json => $line) {
            $this->assertNull(json_decode($json), $json);
            $this->assertSame($line, JsonReader::errorLine($json), $json);
        }
        $right = (string) file_get_contents(__DIR__ . '/../examples/users.new.json');
        $this->assertSame(substr_count($right, "\n") + 1, JsonReader::errorLine($right), 'a correct text is read to its end');
    }

    public function testLanguageAndMarkdown(): void
    {
        $this->assertSame('ஆம், app உடையும்.', $this->post('{"old":{"x":1},"new":{},"lang":"ta"}')[1]['verdict']);
        $this->assertSame('Yes, it will break.', $this->post('{"old":{"x":1},"new":{},"lang":["ta"]}')[1]['verdict']);
        [, $type, $body] = Api::handle('POST', '{"old":{"x":"a`b"},"new":{}}', ['format' => 'markdown']);
        $this->assertStringStartsWith('text/markdown', $type);
        $this->assertStringContainsString('`` "a`b" ``', $body);
    }

    public function testEveryTextHasBothLanguagesAndTheSamePlaceholders(): void
    {
        foreach (Text::words() as $key => [$en, $ta]) {
            preg_match_all('/\{\w+\}/', $en, $a);
            preg_match_all('/\{\w+\}/', $ta, $b);
            sort($a[0]);
            sort($b[0]);
            $this->assertNotSame('', $ta, $key);
            $this->assertSame($a[0], $b[0], $key);
        }
    }
}
