<?php

declare(strict_types=1);

// A small autoloader, so the site runs on any PHP host without Composer.
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Jsonzy\\')) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 7)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
