<?php

declare(strict_types=1);

namespace Jsonzy;

/**
 * Compares two API responses from the side of an app that reads them.
 *
 * Every field is compared through its samples. A normal field has one sample. A field inside a list
 * has one sample for each item, so the items are checked as a group and not by their position.
 */
final class Comparer
{
    public function compare(mixed $old, mixed $new): Node
    {
        return $this->field('response', '$', [$old], [$new]);
    }

    /**
     * @param mixed[] $old samples before the change
     * @param mixed[] $new samples after the change
     * @param bool $lostInSome the field is gone from some items of a list, but not from all
     */
    private function field(string $name, string $path, array $old, array $new, bool $lostInSome = false): Node
    {
        $before = Shape::types($old);
        $after = Shape::types($new);
        $oldNull = in_array(null, $old, true);
        $newNull = in_array(null, $new, true);
        $extra = array_values(array_diff($after, $before));

        [$change, $level] = match (true) {
            $before === [] && $after !== [] => ['filled', Level::Safe],
            $extra === ['decimal'] && in_array('integer', $before, true) => ['decimal', Level::Check],
            $extra === ['integer'] && in_array('decimal', $before, true) => ['value', Level::Safe],
            $extra !== [] && $before !== [] => ['type', Level::Breaks],
            $lostInSome => ['optional', Level::Check],
            $newNull && !$oldNull => ['null', Level::Check],
            $this->formatChanged($old, $new) => ['format', Level::Check],
            default => ['same', Level::Same],
        };

        $children = [];
        if ($change !== 'type') {
            $children = [...$this->objectFields($path, $old, $new), ...$this->listItems($path, $old, $new)];
        }
        // Lists and objects report their parts. Only simple values report "the value changed".
        $simple = array_intersect([...$before, ...$after], ['object', 'list']) === [];
        if ($change === 'same' && $simple && $this->texts($old) !== $this->texts($new)) {
            [$change, $level] = ['value', Level::Safe];
        }

        $format = $change === 'format';
        return new Node(
            $name,
            $path,
            $change,
            $level,
            $this->show($old),
            $change === 'optional' ? '' : $this->show($new, $change),
            $format ? (string) Shape::format($old) : (implode(' / ', $before) ?: 'null'),
            $format ? (string) (Shape::format($new) ?? 'text') : (implode(' / ', $after) ?: 'null'),
            children: $children,
        );
    }

    /** @return Node[] */
    private function objectFields(string $path, array $old, array $new): array
    {
        $oldObjects = array_map(get_object_vars(...), array_values(array_filter($old, is_object(...))));
        $newObjects = array_map(get_object_vars(...), array_values(array_filter($new, is_object(...))));
        if ($oldObjects === [] || $newObjects === []) {
            return [];
        }
        $names = [];
        foreach ([...$oldObjects, ...$newObjects] as $object) {
            foreach ($object as $name => $_) {
                $names[(string) $name] = true;
            }
        }

        $nodes = [];
        foreach (array_keys($names) as $name) {
            $name = (string) $name;
            $a = $this->samples($oldObjects, $name);
            $b = $this->samples($newObjects, $name);
            $at = $path . (preg_match('/^[A-Za-z_]\w*$/', $name) ? ".$name" : '[' . json_encode($name, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ']');
            $nodes[] = match (true) {
                $b === [] => new Node($name, $at, 'removed', Level::Breaks, $this->show($a), '', implode(' / ', Shape::types($a)) ?: 'null'),
                $a === [] => new Node($name, $at, 'added', Level::Safe, '', $this->show($b), '', implode(' / ', Shape::types($b)) ?: 'null'),
                default => $this->field($name, $at, $a, $b, count($a) === count($oldObjects) && count($b) < count($newObjects)),
            };
        }
        $this->findRenames($nodes, $oldObjects, $newObjects);
        return $nodes;
    }

    /** @return Node[] */
    private function listItems(string $path, array $old, array $new): array
    {
        $oldLists = array_filter($old, is_array(...));
        $newLists = array_filter($new, is_array(...));
        if ($oldLists === [] || $newLists === []) {
            return [];
        }
        $a = array_merge(...array_values($oldLists));
        $b = array_merge(...array_values($newLists));
        $at = $path . '[*]';
        if ($a === [] && $b === []) {
            return [];
        }
        if ($b === []) {
            return [new Node('[*]', $at, 'unknown', Level::Check, $this->show($a), '', implode(' / ', Shape::types($a)) ?: 'null')];
        }
        if ($a === []) {
            return [new Node('[*]', $at, 'filled', Level::Safe, '', $this->show($b), 'null', implode(' / ', Shape::types($b)) ?: 'null')];
        }
        return [$this->field('[*]', $at, $a, $b)];
    }

    /** A removed and an added field with the same values are probably one field with a new name. */
    private function findRenames(array $nodes, array $oldObjects, array $newObjects): void
    {
        $added = array_filter($nodes, static fn (Node $n) => $n->change === 'added');
        foreach ($nodes as $gone) {
            if ($gone->change !== 'removed') {
                continue;
            }
            $values = $this->samples($oldObjects, $gone->name);
            $same = array_filter($added, fn (Node $n) => $this->samples($newObjects, $n->name) == $values
                && Shape::types($values) === Shape::types($this->samples($newObjects, $n->name)));
            // true, 0 and similar values match by luck too often
            $telling = array_filter($values, static fn ($v) => !is_bool($v) && strlen((string) json_encode($v)) > 3);
            if (count($same) === 1 && $telling !== []) {
                $gone->renamedTo = reset($same)->name;
            }
        }
    }

    private function samples(array $objects, string $name): array
    {
        $found = [];
        foreach ($objects as $object) {
            if (array_key_exists($name, $object)) {
                $found[] = $object[$name];
            }
        }
        return $found;
    }

    private function formatChanged(array $old, array $new): bool
    {
        $format = Shape::format($old);
        return $format !== null && Shape::types($new) === ['text'] && Shape::format($new) !== $format;
    }

    /** @return string[] */
    private function texts(array $values): array
    {
        $texts = array_values(array_unique(array_map(static fn ($v) => (string) json_encode($v), $values)));
        sort($texts);
        return $texts;
    }

    /** A short preview. For a problem, show a sample that has the problem. */
    private function show(array $values, string $change = ''): string
    {
        $pick = $values[0] ?? null;
        if ($change === 'null') {
            $pick = null;
        } elseif ($change === 'type' || $change === 'decimal' || $change === 'format') {
            $counts = array_count_values(array_map(Shape::type(...), $values));
            foreach ($values as $v) {   // the rarest type is usually the surprise
                if ($counts[Shape::type($v)] < $counts[Shape::type($pick)] || ($change === 'decimal' && is_float($v))) {
                    $pick = $v;
                }
            }
        }
        return Shape::preview($pick);
    }
}
