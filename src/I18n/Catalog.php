<?php

declare(strict_types=1);

namespace App\I18n;

use RuntimeException;

final class Catalog
{
    /** @var array<string, string> */
    private array $directories = [];
    private string $fallback;
    private PluralRules $plurals;

    public function __construct(string $directory, string $fallback)
    {
        foreach (glob($directory . '/*', GLOB_ONLYDIR) ?: [] as $path) {
            $locale = strtolower(basename($path));
            if (preg_match('/\A[a-z]{2,8}(?:-[a-z0-9]{1,8})*\z/', $locale) && !is_link($path)) {
                if (is_file($path . '/locale.json') && !is_link($path . '/locale.json')) {
                    if (isset($this->directories[$locale])) {
                        throw new RuntimeException("Duplicate language catalog: $locale.");
                    }
                    $this->directories[$locale] = $path;
                }
            }
        }

        if ($this->directories === []) {
            throw new RuntimeException('No language catalogs are available.');
        }

        $fallback = strtolower($fallback);
        $this->fallback = isset($this->directories[$fallback]) ? $fallback : array_key_first($this->directories);
        $this->plurals = new PluralRules($directory . '/_cardinals.json');
    }

    public function translator(string $header, string $preferred = ''): Translator
    {
        $preferred = strtolower($preferred);
        $locale = isset($this->directories[$preferred]) ? $preferred : $this->negotiate($header);
        $catalogs = [];
        $chain = [...$this->parents($locale), $this->fallback];
        foreach (array_unique($chain) as $candidate) {
            $catalogs[$candidate] = $this->messages($candidate);
        }

        return new Translator($locale, $this->direction($locale), $catalogs, $this->plurals);
    }

    /** @return array{errors: list<string>, missing: list<string>} */
    public function check(): array
    {
        $base = $this->messages($this->fallback);
        $errors = [];
        $required = [
            'messages' => ['app.title', 'welcome.title', 'welcome.message'],
            'mail' => ['account-code-body', 'account-code-subject'],
            'auth' => [
                'dashboard', 'sign-out', 'register-title', 'register-submit', 'sign-in', 'email', 'password',
                'forgot-password', 'verify-email', 'verify-email-title', 'forgot-password-title',
                'reset-password-title', 'new-password', 'send-code', 'email-code', 'submit-code',
                'enter-reset-code', 'invalid-credentials', 'short-password', 'code-requested', 'code-rejected',
                'invalid-form', 'expected-form', 'too-many-requests', 'invalid-action',
            ],
        ];
        foreach ($required as $domain => $keys) {
            foreach ($keys as $name) {
                $key = "$domain.$name";
                $expected = match ($key) {
                    'mail.account-code-body' => ['{code}', '{url}'],
                    'auth.short-password' => ['{min}'],
                    default => [],
                };
                if (!is_string($base[$key] ?? null) || $this->placeholders($base[$key]) !== $expected) {
                    $errors[] = "$this->fallback: missing or invalid required message $key.";
                }
            }
        }
        $missing = [];
        foreach (array_keys($this->directories) as $locale) {
            $this->direction($locale);
            $messages = $this->messages($locale);
            foreach ($base as $key => $original) {
                if (!isset($messages[$key])) {
                    $missing[] = "$locale: $key";
                    continue;
                }
                $translation = $messages[$key];
                if (
                    is_array($original) !== is_array($translation)
                    || !$this->compatible($original, $translation)
                ) {
                    $errors[] = "$locale: incompatible message or placeholders for $key.";
                }
            }
        }

        return ['errors' => $errors, 'missing' => $missing];
    }

    private function negotiate(string $header): string
    {
        $preferences = [];
        $pattern = '/\A(\*|[a-z]{2,8}(?:-[a-z0-9]{1,8})*)(?:\s*;\s*q=(0(?:\.\d{0,3})?|1(?:\.0{0,3})?))?\z/';
        foreach (explode(',', strtolower($header)) as $entry) {
            if (preg_match($pattern, trim($entry), $match)) {
                $preferences[$match[1]] ??= (float) ($match[2] ?? 1);
            }
        }
        arsort($preferences, SORT_NUMERIC);

        foreach ($preferences as $range => $quality) {
            if ($quality === 0.0) {
                continue;
            }
            if ($range === '*') {
                foreach ([$this->fallback, ...array_keys($this->directories)] as $locale) {
                    if (!isset($preferences[$locale])) {
                        return $locale;
                    }
                }
                continue;
            }
            foreach ($this->parents($range) as $candidate) {
                if (($preferences[$candidate] ?? 1.0) > 0) {
                    return $candidate;
                }
            }
        }

        return $this->fallback;
    }

    /** @return list<string> */
    private function parents(string $locale): array
    {
        $matches = [];
        do {
            if (isset($this->directories[$locale])) {
                $matches[] = $locale;
            }
            $separator = strrpos($locale, '-');
            $locale = $separator === false ? '' : substr($locale, 0, $separator);
        } while ($locale !== '');
        return $matches;
    }

    private function direction(string $locale): string
    {
        $metadata = $this->read($this->directories[$locale] . '/locale.json');
        $direction = $metadata['direction'] ?? null;
        if (!is_string($metadata['name'] ?? null) || !in_array($direction, ['ltr', 'rtl'], true)) {
            throw new RuntimeException("Invalid language metadata for $locale.");
        }
        return $direction;
    }

    /** @return array<string, string|array<string, string>> */
    private function messages(string $locale): array
    {
        $messages = [];
        foreach (glob($this->directories[$locale] . '/*.json') ?: [] as $path) {
            $domain = basename($path, '.json');
            if ($domain === 'locale' || !is_file($path) || is_link($path)) {
                continue;
            }
            foreach ($this->read($path) as $key => $value) {
                if (!is_string($key) || !preg_match('/\A[a-zA-Z0-9_.-]+\z/', $key)) {
                    throw new RuntimeException("Invalid key in $locale/$domain.json.");
                }
                $messages["$domain.$key"] = $this->message($value, "$locale/$domain.$key");
            }
        }
        return $messages;
    }

    /** @return string|array<string, string> */
    private function message(mixed $value, string $key): string|array
    {
        if (is_string($value)) {
            return $value;
        }
        if (!is_array($value) || !is_string($value['other'] ?? null)) {
            throw new RuntimeException("Invalid translation for $key.");
        }
        $forms = [];
        foreach ($value as $category => $form) {
            if (!in_array($category, ['zero', 'one', 'two', 'few', 'many', 'other'], true) || !is_string($form)) {
                throw new RuntimeException("Invalid plural form for $key.");
            }
            $forms[$category] = $form;
        }
        return $forms;
    }

    /**
     * @param string|array<string, string> $original
     * @param string|array<string, string> $translation
     */
    private function compatible(string|array $original, string|array $translation): bool
    {
        $reference = is_string($original) ? $original : $original['other'];
        $expected = $this->placeholders($reference);
        foreach ((array) $translation as $form) {
            if ($this->placeholders($form) !== $expected) {
                return false;
            }
        }
        return true;
    }

    /** @param string $value
     *  @return list<string>
     */
    private function placeholders(string $value): array
    {
        preg_match_all('/\{[a-zA-Z_][a-zA-Z0-9_]*\}/', $value, $matches);
        $names = array_values(array_unique($matches[0]));
        sort($names);
        return $names;
    }

    /** @return array<array-key, mixed> */
    private function read(string $path): array
    {
        $contents = file_get_contents($path);
        $data = json_decode($contents === false ? '' : $contents, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('A language catalog must contain translation keys.');
        }

        return $data;
    }
}
