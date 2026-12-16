<?php

declare(strict_types=1);

namespace App\I18n;

final readonly class Translator
{
    /**
     * @param array<string, array<string, string|array<string, string>>> $catalogs
     */
    public function __construct(
        public string $locale,
        public string $direction,
        private array $catalogs,
        private PluralRules $plurals
    ) {
    }

    /** @param array<string, string|int|float> $parameters */
    public function text(string $key, array $parameters = []): string
    {
        foreach ($this->catalogs as $messages) {
            if (is_string($messages[$key] ?? null)) {
                return $this->interpolate($messages[$key], $parameters);
            }
        }
        return $key;
    }

    /** @param array<string, string|int|float> $parameters */
    public function plural(string $key, int $count, array $parameters = []): string
    {
        foreach ($this->catalogs as $locale => $messages) {
            $forms = $messages[$key] ?? null;
            if (is_array($forms)) {
                $category = $this->plurals->category($locale, $count);
                return $this->interpolate($forms[$category] ?? $forms['other'], ['count' => $count] + $parameters);
            }
        }
        return $key;
    }

    /** @param array<string, string|int|float> $parameters */
    private function interpolate(string $message, array $parameters): string
    {
        $replacements = [];
        foreach ($parameters as $key => $value) {
            $replacements['{' . $key . '}'] = (string) $value;
        }
        return strtr($message, $replacements);
    }
}
