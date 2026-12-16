<?php

declare(strict_types=1);

namespace App\I18n;

use RuntimeException;

final class PluralRules
{
    /**
     * CLDR cardinal rules for integers, reduced to ranges and modulo relations.
     *
     * @var array{
     *     locales: array<string, int>,
     *     groups: list<array<string, list<list<array{int, bool, list<array{int, int}>}>>>>
     * }|null
     */
    private ?array $data = null;

    public function __construct(private readonly string $path)
    {
    }

    public function category(string $locale, int $count): string
    {
        $data = $this->data ??= $this->load();
        $group = $data['locales'][$locale] ?? $data['locales'][explode('-', $locale, 2)[0]] ?? null;
        if ($group === null) {
            return 'other';
        }

        foreach ($data['groups'][$group] as $category => $alternatives) {
            foreach ($alternatives as $conditions) {
                foreach ($conditions as [$modulo, $positive, $ranges]) {
                    $value = abs($modulo === 0 ? $count : $count % $modulo);
                    $inRange = false;
                    foreach ($ranges as [$lower, $upper]) {
                        if ($value >= $lower && $value <= $upper) {
                            $inRange = true;
                            break;
                        }
                    }
                    if ($inRange !== $positive) {
                        continue 2;
                    }
                }
                return $category;
            }
        }

        return 'other';
    }

    /**
     * @return array{
     *     locales: array<string, int>,
     *     groups: list<array<string, list<list<array{int, bool, list<array{int, int}>}>>>>
     * }
     */
    private function load(): array
    {
        $contents = file_get_contents($this->path);
        $data = json_decode($contents === false ? '' : $contents, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data['locales'] ?? null) || !is_array($data['groups'] ?? null)) {
            throw new RuntimeException('Invalid CLDR cardinal rule table.');
        }
        return $data;
    }
}
