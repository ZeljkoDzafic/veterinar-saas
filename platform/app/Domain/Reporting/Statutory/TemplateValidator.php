<?php

namespace App\Domain\Reporting\Statutory;

/**
 * Validator definicije šablona: ključ kolone mora postojati u katalogu metrika, bez duplikata, a
 * `confirmed` šablon mora imati izvor (zvaničnu specifikaciju) i bar jednu kolonu. Vraća listu
 * grešaka (prazna = ispravno).
 */
final class TemplateValidator
{
    /** @return list<string> */
    public function validate(StatutoryTemplate $template): array
    {
        $errors = [];
        $allowed = MetricCatalog::for($template->kind);

        if ($allowed === []) {
            $errors[] = "Nepoznat kind: {$template->kind}";
        }

        if (! in_array($template->status, [StatutoryTemplate::STATUS_INTERNAL, StatutoryTemplate::STATUS_UNCONFIRMED, StatutoryTemplate::STATUS_CONFIRMED], true)) {
            $errors[] = "Nepoznat status: {$template->status}";
        }

        if ($template->columns === []) {
            $errors[] = 'Šablon nema kolona.';
        }

        foreach ($template->columns as $column) {
            if (! in_array($column, $allowed, true)) {
                $errors[] = "Kolona '{$column}' ne postoji u katalogu metrika za {$template->kind}.";
            }
        }

        if (count($template->columns) !== count(array_unique($template->columns))) {
            $errors[] = 'Kolone se ponavljaju.';
        }

        if ($template->status === StatutoryTemplate::STATUS_CONFIRMED && ($template->sourceDocument === null || trim($template->sourceDocument) === '')) {
            $errors[] = 'Potvrđen šablon mora imati source_document (zvanična specifikacija).';
        }

        if ($template->jurisdiction !== null && $template->status === StatutoryTemplate::STATUS_INTERNAL) {
            $errors[] = 'Šablon vezan za jurisdikciju ne može biti interni.';
        }

        return $errors;
    }
}
