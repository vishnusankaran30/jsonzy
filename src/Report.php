<?php

declare(strict_types=1);

namespace Jsonzy;

/** Turns the compared tree into a result for the API, the website and the Markdown file. */
final class Report
{
    /** @var Node[] */
    private array $changes = [];
    private int $fields = 0;

    public function __construct(private readonly Node $root, private readonly Text $text)
    {
        $this->collect($root);
        $order = ['breaks' => 0, 'check' => 1, 'safe' => 2];
        usort($this->changes, static fn (Node $a, Node $b) => $order[$a->level->value] <=> $order[$b->level->value]);
    }

    private function collect(Node $node): void
    {
        $this->fields++;
        if ($node->level !== Level::Same) {
            $this->changes[] = $node;
        }
        array_map($this->collect(...), $node->children);
    }

    public function count(Level $level): int
    {
        return count(array_filter($this->changes, static fn (Node $n) => $n->level === $level));
    }

    public function breaks(): bool
    {
        return $this->count(Level::Breaks) > 0;
    }

    public function verdict(): string
    {
        return match (true) {
            $this->breaks() => $this->text->get('verdict.breaks'),
            $this->count(Level::Check) > 0 => $this->text->get('verdict.check'),
            default => $this->text->get('verdict.safe'),
        };
    }

    public function toArray(): array
    {
        return [
            'breaking' => $this->breaks(),
            'verdict' => $this->verdict(),
            'summary' => [
                'breaks' => $this->count(Level::Breaks),
                'check' => $this->count(Level::Check),
                'safe' => $this->count(Level::Safe),
                'fields' => $this->fields,
            ],
            'changes' => array_map($this->change(...), $this->changes),
            'tree' => $this->tree($this->root),
        ];
    }

    private function change(Node $n): array
    {
        $values = ['name' => $n->name === '[*]' ? $n->path : $n->name, 'old' => $n->oldType, 'new' => $n->newType, 'other' => (string) $n->renamedTo];
        $key = $n->renamedTo === null ? $n->change : 'renamed';
        return [
            'path' => $n->path,
            'change' => $n->change,
            'level' => $n->level->value,
            'old' => $n->old,
            'new' => $n->new,
            'old_type' => $this->text->type($n->oldType),
            'new_type' => $this->text->type($n->newType),
            'renamed_to' => $n->renamedTo,
            'message' => $this->text->get("why.$key", $values),
            'advice' => $n->level === Level::Safe ? '' : $this->text->get("fix.$key", $values),
        ];
    }

    private function tree(Node $n): array
    {
        return ['name' => $n->name, 'path' => $n->path, 'change' => $n->change, 'level' => $n->level->value,
            'old' => $n->old, 'new' => $n->new, 'children' => array_map($this->tree(...), $n->children)];
    }

    public function toMarkdown(): string
    {
        $lines = ['# ' . $this->text->get('report.title'), '', '**' . $this->verdict() . '**', ''];
        $titles = [Level::Breaks, Level::Check, Level::Safe];
        foreach ($titles as $level) {
            $found = array_filter($this->changes, static fn (Node $n) => $n->level === $level);
            if ($found === []) {
                continue;
            }
            $lines[] = '## ' . $this->text->get('level.' . $level->value) . ' (' . count($found) . ')';
            $lines[] = '';
            foreach ($found as $node) {
                $c = $this->change($node);
                $values = trim(($c['old'] !== '' ? self::code($c['old']) : '') . ($c['old'] !== '' && $c['new'] !== '' ? ' → ' : '') . ($c['new'] !== '' ? self::code($c['new']) : ''));
                $lines[] = '- ' . self::code($c['path']) . ": $values";
                $lines[] = "  {$c['message']}" . ($c['advice'] !== '' ? " {$c['advice']}" : '');
            }
            $lines[] = '';
        }
        return implode("\n", $lines);
    }

    /** Inline code that stays safe when the value itself has backticks. */
    private static function code(string $value): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);
        return str_contains($value, '`') ? "`` $value ``" : "`$value`";
    }
}
