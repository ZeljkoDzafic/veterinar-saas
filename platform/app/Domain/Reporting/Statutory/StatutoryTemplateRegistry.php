<?php

namespace App\Domain\Reporting\Statutory;

use InvalidArgumentException;

/**
 * Registar šablona iz config/statutory_reports.php. Neispravan šablon se ne učitava tiho: baca
 * izuzetak (test ga hvata), jer pogrešan obrazac je gori od nikakvog.
 */
final class StatutoryTemplateRegistry
{
    /** @var array<string, StatutoryTemplate>|null */
    private ?array $cache = null;

    public function __construct(private readonly TemplateValidator $validator = new TemplateValidator) {}

    /** @return array<string, StatutoryTemplate> */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $raw = config('statutory_reports.templates');
        $templates = [];

        foreach (is_array($raw) ? $raw : [] as $key => $def) {
            if (! is_string($key) || ! is_array($def)) {
                continue;
            }

            $template = new StatutoryTemplate(
                key: $key,
                titleKey: is_string($def['title_key'] ?? null) ? $def['title_key'] : $key,
                jurisdiction: is_string($def['jurisdiction'] ?? null) ? $def['jurisdiction'] : null,
                status: is_string($def['status'] ?? null) ? $def['status'] : '',
                kind: is_string($def['kind'] ?? null) ? $def['kind'] : '',
                sourceDocument: is_string($def['source_document'] ?? null) ? $def['source_document'] : null,
                columns: array_values(array_filter(is_array($def['columns'] ?? null) ? $def['columns'] : [], 'is_string')),
            );

            $errors = $this->validator->validate($template);

            if ($errors !== []) {
                throw new InvalidArgumentException("Šablon '{$key}': ".implode(' ', $errors));
            }

            $templates[$key] = $template;
        }

        return $this->cache = $templates;
    }

    public function find(string $key): ?StatutoryTemplate
    {
        return $this->all()[$key] ?? null;
    }
}
