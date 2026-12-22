<?php

declare(strict_types=1);

use Jsonzy\{Comparer, Node, Report, Text};
use PHPUnit\Framework\TestCase;

final class ComparerTest extends TestCase
{
    /** @return array<string, array> changes by path */
    private function changes(string $old, string $new): array
    {
        $root = (new Comparer())->compare(
            json_decode($old, false, 512, JSON_THROW_ON_ERROR),
            json_decode($new, false, 512, JSON_THROW_ON_ERROR),
        );
        return array_column((new Report($root, new Text()))->toArray()['changes'], null, 'path');
    }

    private function assertChange(string $change, string $level, string $old, string $new, string $path = '$.a'): void
    {
        $found = $this->changes($old, $new);
        $this->assertArrayHasKey($path, $found, "$old -> $new");
        $this->assertSame([$change, $level], [$found[$path]['change'], $found[$path]['level']], "$old -> $new");
    }

    public function testSameResponseHasNoChanges(): void
    {
        $json = '{"a":1,"b":[{"c":null}],"d":{}}';
        $this->assertSame([], $this->changes($json, $json));
        $this->assertSame([], $this->changes('{"a":1,"b":2}', '{"b":2,"a":1}'), 'the order of fields does not matter');
    }

    public function testChangesOfOneField(): void
    {
        $this->assertChange('removed', 'breaks', '{"a":1}', '{}');
        $this->assertChange('added', 'safe', '{}', '{"a":1}');
        $this->assertChange('type', 'breaks', '{"a":1}', '{"a":"1"}');
        $this->assertChange('type', 'breaks', '{"a":{}}', '{"a":[]}');
        $this->assertChange('type', 'breaks', '{"a":true}', '{"a":1}');
        $this->assertChange('null', 'check', '{"a":1}', '{"a":null}');
        $this->assertChange('filled', 'safe', '{"a":null}', '{"a":1}');
        $this->assertChange('value', 'safe', '{"a":1}', '{"a":2}');
        $this->assertChange('decimal', 'check', '{"a":1}', '{"a":1.5}');
        $this->assertChange('value', 'safe', '{"a":1.5}', '{"a":2}');
    }

    public function testDateFormatChangeIsFound(): void
    {
        $this->assertChange('format', 'check', '{"a":"2026-01-31"}', '{"a":"31/01/2026"}');
        $this->assertChange('value', 'safe', '{"a":"2026-01-31"}', '{"a":"2026-02-01"}');
        $this->assertChange('value', 'safe', '{"a":"paid"}', '{"a":"pending"}');
    }

    public function testListItemsAreCheckedAsAGroup(): void
    {
        $old = '{"a":[{"id":1,"b":"x"},{"id":2,"b":"y"}]}';
        $this->assertSame([], array_filter($this->changes($old, '{"a":[{"id":2,"b":"y"},{"id":1,"b":"x"},{"id":1,"b":"x"}]}')), 'order and length do not matter');
        $this->assertChange('type', 'breaks', $old, '{"a":[{"id":1,"b":"x"},{"id":"2","b":"y"}]}', '$.a[*].id');
        $this->assertChange('optional', 'check', $old, '{"a":[{"id":1,"b":"x"},{"id":2}]}', '$.a[*].b');
        $this->assertChange('removed', 'breaks', $old, '{"a":[{"id":1},{"id":2}]}', '$.a[*].b');
        $this->assertChange('unknown', 'check', $old, '{"a":[]}', '$.a[*]');
        $this->assertChange('filled', 'safe', '{"a":[]}', $old, '$.a[*]');
    }

    public function testAFieldThatWasAlreadyOptionalIsNotAProblem(): void
    {
        $json = '[{"id":1,"b":"x"},{"id":2}]';
        $this->assertSame([], $this->changes($json, $json));
    }

    public function testRenameIsGuessedOnlyFromATellingValue(): void
    {
        $this->assertSame('mobile', $this->changes('{"phone":"9876543210"}', '{"mobile":"9876543210"}')['$.phone']['renamed_to']);
        $this->assertNull($this->changes('{"paid":true}', '{"done":true}')['$.paid']['renamed_to']);
        $this->assertNull($this->changes('{"a":"hello"}', '{"b":"hello","c":"hello"}')['$.a']['renamed_to'], 'two candidates');
        $this->assertSame('breaks', $this->changes('{"phone":"9876543210"}', '{"mobile":"9876543210"}')['$.phone']['level']);
    }

    public function testUnusualNamesAndRootValues(): void
    {
        $this->assertArrayHasKey('$["order id"]', $this->changes('{"order id":1}', '{}'));
        $this->assertArrayHasKey('$["0"]', $this->changes('{"0":1}', '{}'));
        $this->assertArrayHasKey('$[""]', $this->changes('{"":1}', '{}'));
        $this->assertChange('type', 'breaks', '[1]', '{"a":1}', '$');
        $this->assertChange('value', 'safe', '1', '2', '$');
    }

    public function testMostDangerousChangesComeFirst(): void
    {
        $levels = array_column($this->changes('{"a":1,"b":1,"c":1}', '{"b":null,"c":"1","d":1}'), 'level');
        $this->assertSame(['breaks', 'breaks', 'check', 'safe'], $levels);
    }
}
