<?php

declare(strict_types=1);

namespace Jsonzy;

/** One field of the JSON, with what happened to it. */
final class Node
{
    /** @param Node[] $children */
    public function __construct(
        public readonly string $name,
        public readonly string $path,
        public readonly string $change,   // same, value, removed, added, type, null, optional, format, decimal, unknown, filled
        public readonly Level $level,
        public readonly string $old = '',
        public readonly string $new = '',
        public readonly string $oldType = '',
        public readonly string $newType = '',
        public ?string $renamedTo = null,
        public array $children = [],
    ) {
    }
}
