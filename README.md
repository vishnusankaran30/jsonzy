# Jsonzy

Paste the old and the new JSON response of an API. Jsonzy tells you which changes will break an app that uses it.

![Jsonzy screenshot](screenshot.png)

**Live demo:** add your link here

## What it finds

| Level | Changes |
|---|---|
| **Breaks the app** | A field is removed or renamed. A type changes, such as `2500` to `"2500"` |
| **Check it** | A value can be `null` now. A field is missing in some items of a list. A date format changes. A whole number becomes a decimal. A list is empty |
| **Safe** | A new field, or a new value of the same type |

- **3D tree:** the slider moves from the old response to the new one. Removed fields fall off their branch, changed tiles turn over, and new fields grow
- **Advice** for each dangerous change, and a Markdown report to download
- **English and Tamil**

## API

```bash
curl -X POST https://YOUR-SITE/api/compare \
  -H "Content-Type: application/json" \
  -d '{"old": {"total": 2500}, "new": {"total": "2500"}}'
```

```json
{
  "breaking": true,
  "verdict": "Yes, it will break.",
  "summary": { "breaks": 1, "check": 0, "safe": 0, "fields": 2 },
  "changes": [{ "path": "$.total", "change": "type", "level": "breaks", "old": "2500", "new": "\"2500\"" }]
}
```

The real answer has more keys, such as `message`, `advice` and `tree`. Add `"lang": "ta"` for Tamil. Add `?format=markdown` to the address for a Markdown report. To get the line of a syntax error, send the raw text as `old_text` and `new_text`.

| Status | Meaning |
|---|---|
| 200 | Compared |
| 400 | `old` or `new` is missing |
| 405 | The method is not POST |
| 413 | The request is too large |
| 422 | The JSON text is not valid, too large or too deep |

## Command line

```bash
php bin/jsonzy.php old.json new.json
```

The exit code is `1` when the change breaks an app, so a CI job can stop on it.

## Run it

You need PHP 8.2 or newer. There is nothing to install.

```bash
php -S localhost:8000
```

Open http://localhost:8000. With this server, the address of the API is `/api/compare.php`.

## Run it with Docker

```bash
docker build -t jsonzy .
docker run --rm -p 8080:8080 -e PORT=8080 jsonzy
```

Open http://localhost:8080.

## Deploy it on Render

1. Push this folder to a GitHub repository. Keep the files that start with a dot.
2. On Render, choose **New**, then **Blueprint**, and pick the repository. Render reads `render.yaml`.
3. Put the address that Render gives you at the top of this file.

On the free plan the site sleeps when nobody uses it, so the first visit takes about a minute.

## Test it

```bash
composer install
composer test
```

## How it works

| File | Job |
|---|---|
| `src/Comparer.php` | Compares the two responses and builds a tree of fields |
| `src/Shape.php` | Finds the type and the text format of a value |
| `src/JsonReader.php` | Reads JSON and finds the line of a mistake |
| `src/Report.php` | Makes the result for the API, the website and Markdown |
| `src/Api.php` | Handles a request, without any output, so that it can be tested |
| `src/Text.php` | All sentences in English and Tamil |
| `assets/app.js`, `frontend/tree.js` | The page and the 3D tree |

## Design decisions

- **It thinks like an app, not like a text diff.** A new field is a change, but old apps ignore it, so it is safe.
- **List items are checked as a group.** The order and the number of items can change on every call, so positions are not compared.
- **No framework and no packages.** It runs on any PHP host, and the code stays small.
- **Your JSON is not saved.** There is no database and no log of the content.

## Limits

- It compares two examples, not the full API. A problem that is not in the examples is not found.
- A new name is a guess. It works only when the value stays the same.
- The limits are 200 KB and 64 levels. The 3D tree shows 24 fields, and the list shows every change.

## Change the 3D tree

`assets/tree.bundle.js` is built from `frontend/tree.js`:

```bash
npm install three esbuild
npx esbuild frontend/tree.js --bundle --minify --format=esm --outfile=assets/tree.bundle.js
```

## Built with

PHP, JavaScript, Three.js. The fonts are Outfit and Noto Sans Tamil, under the SIL Open Font License (see `assets`).
