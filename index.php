<?php

declare(strict_types=1);

use Jsonzy\Text;

require __DIR__ . '/src/autoload.php';

$text = Text::for($_GET['lang'] ?? null);
$e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn (string $key): string => $e($text->get($key));

$examples = [];
foreach (['order', 'users', 'safe'] as $name) {
    $examples[$name] = [
        'old' => (string) file_get_contents(__DIR__ . "/examples/$name.old.json"),
        'new' => (string) file_get_contents(__DIR__ . "/examples/$name.new.json"),
    ];
}
$data = json_encode(
    ['lang' => $text->lang, 'text' => Text::forPage(), 'examples' => $examples],
    JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE,
);

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
?>
<!doctype html>
<html lang="<?= $text->lang ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Jsonzy: will this API change break your app?</title>
  <meta name="description" content="Compare two JSON API responses and find the changes that break an app.">
  <link rel="icon" href="assets/icon.png">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header>
  <img src="assets/logo.svg" alt="Jsonzy" height="38">
  <div class="languages" role="group" aria-label="Language">
<?php foreach (Text::LANGUAGES as $code => $label): ?>
    <button type="button" lang="<?= $code ?>" data-lang="<?= $code ?>" aria-pressed="<?= $code === $text->lang ? 'true' : 'false' ?>"><?= $e($label) ?></button>
<?php endforeach ?>
  </div>
</header>

<main>
  <section class="input">
    <h1 data-t="page.title"><?= $t('page.title') ?></h1>
    <p class="lead" data-t="page.lead"><?= $t('page.lead') ?></p>
    <form id="form" novalidate>
      <label for="example" data-t="page.example"><?= $t('page.example') ?></label>
      <select id="example">
<?php foreach (array_keys($examples) as $name): ?>
        <option value="<?= $name ?>" data-t="example.<?= $name ?>"><?= $t("example.$name") ?></option>
<?php endforeach ?>
      </select>
<?php foreach (['old', 'new'] as $side): ?>
      <label for="<?= $side ?>" data-t="page.<?= $side ?>"><?= $t("page.$side") ?></label>
      <textarea id="<?= $side ?>" rows="8" spellcheck="false" autocomplete="off" autocapitalize="off" aria-describedby="<?= $side ?>-error"><?= $e($examples['order'][$side]) ?></textarea>
      <p class="error" id="<?= $side ?>-error" role="alert" hidden></p>
<?php endforeach ?>
      <button class="main" id="compare" data-t="page.compare"><?= $t('page.compare') ?></button>
      <p class="error" id="form-error" role="alert" hidden></p>
    </form>
    <p class="small" data-t="page.privacy"><?= $t('page.privacy') ?></p>
  </section>

  <section class="result" id="result" hidden>
    <div class="top">
      <p class="verdict" id="verdict" role="status"></p>
      <ul class="counts" id="counts"></ul>
    </div>
    <div id="stage" role="img" aria-label="<?= $t('page.tree') ?>"></div>
    <p id="tip" hidden></p>
    <div class="slide">
      <span data-t="page.before"><?= $t('page.before') ?></span>
      <input type="range" id="slide" min="0" max="1000" value="1000" aria-label="<?= $t('page.slide') ?>">
      <span data-t="page.after"><?= $t('page.after') ?></span>
    </div>
    <ul class="legend">
      <li class="removed" data-t="legend.removed"><?= $t('legend.removed') ?></li>
      <li class="type" data-t="legend.type"><?= $t('legend.type') ?></li>
      <li class="check" data-t="legend.check"><?= $t('legend.check') ?></li>
      <li class="added" data-t="legend.added"><?= $t('legend.added') ?></li>
    </ul>
    <p class="small" id="cut" hidden></p>
  </section>

  <section class="changes" id="changes" hidden>
    <div class="bar">
      <h2 data-t="page.changes"><?= $t('page.changes') ?></h2>
      <button type="button" id="report" data-t="page.report"><?= $t('page.report') ?></button>
    </div>
    <ol id="list"></ol>
    <p id="none" data-t="page.none" hidden><?= $t('page.none') ?></p>
  </section>
</main>
<script type="application/json" id="data"><?= $data ?></script>
<script type="module" src="assets/app.js"></script>
</body>
</html>
