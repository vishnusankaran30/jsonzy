<?php

declare(strict_types=1);

// Usage: php bin/jsonzy.php old.json new.json [--lang=ta]
// The exit code is 1 when the change breaks an app, so a CI job can stop on it. A wrong input gives 2.

use Jsonzy\{Comparer, InputError, JsonReader, Report, Text};

require __DIR__ . '/../src/autoload.php';

$files = array_values(array_filter(array_slice($argv, 1), static fn ($a) => !str_starts_with($a, '--')));
$text = Text::for(in_array('--lang=ta', $argv, true) ? 'ta' : 'en');
if (count($files) !== 2 || !is_readable($files[0]) || !is_readable($files[1])) {
    fwrite(STDERR, "Usage: php bin/jsonzy.php old.json new.json [--lang=ta]\n");
    exit(2);
}
try {
    $old = JsonReader::read((string) file_get_contents($files[0]), 'old');
    $new = JsonReader::read((string) file_get_contents($files[1]), 'new');
} catch (InputError $e) {
    fwrite(STDERR, $files[$e->side === 'old' ? 0 : 1] . ': ' . $text->get($e->key, ['line' => (string) $e->errorLine]) . "\n");
    exit(2);
}
$report = new Report((new Comparer())->compare($old, $new), $text);
echo $report->toMarkdown(), "\n";
exit($report->breaks() ? 1 : 0);
