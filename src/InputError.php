<?php

declare(strict_types=1);

namespace Jsonzy;

/** The user sent JSON that cannot be read. The code is a key in Text. */
final class InputError extends \RuntimeException
{
    public function __construct(
        public readonly string $key,
        public readonly string $side,
        public readonly ?int $errorLine = null,
    ) {
        parent::__construct($key);
    }
}
