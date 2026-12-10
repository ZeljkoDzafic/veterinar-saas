<?php

/**
 * Registar šablona zakonskih/statističkih izvještaja (okvir; port iz dental-saas PX-33).
 *
 * VAŽNO, NEPOTVRĐENO: službene veterinarske evidencije i obrasci (evidencija vakcinacije, evidencija
 * lijekova/kontrolisanih supstanci, prijave inspekciji/komori, po državi) NISU dostavljeni ni
 * potvrđeni, pa ovdje NEMA izmišljenih polja. Šablon `vet-evidence-placeholder` je samo MJESTO za
 * tačna polja kad stigne specifikacija (status `unconfirmed`); izvoz iz njega je uvijek označen
 * NEPOTVRĐENO i ne smije se predati instituciji. Šablon postaje `confirmed` tek uz `source_document`
 * (naziv, verzija i datum zvanične specifikacije): TemplateValidator to provjerava.
 *
 * `kind`: `scalar` (jedan red po metrici), `vaccinations` (po vakcini) ili `species` (po vrsti).
 * `columns`: ključevi iz kataloga metrika (App\Domain\Reporting\Statutory\MetricCatalog).
 */
return [
    'templates' => [
        // Interni sažetak: nije obrazac nikoga, samo agregati koje ambulanta već ima.
        'internal-summary' => [
            'title_key' => 'statutory.tpl_internal_summary',
            'jurisdiction' => null,
            'status' => 'internal',
            'kind' => 'scalar',
            'source_document' => null,
            'columns' => ['completed_visits', 'new_animals', 'no_shows', 'cancelled'],
        ],
        'vaccinations-by-vaccine' => [
            'title_key' => 'statutory.tpl_vaccinations',
            'jurisdiction' => null,
            'status' => 'internal',
            'kind' => 'vaccinations',
            'source_document' => null,
            'columns' => ['vaccine', 'count', 'animals'],
        ],
        'animals-by-species' => [
            'title_key' => 'statutory.tpl_species',
            'jurisdiction' => null,
            'status' => 'internal',
            'kind' => 'species',
            'source_document' => null,
            'columns' => ['species', 'animals', 'visits'],
        ],
        // MJESTO ZA TAČNA POLJA: popuniti `columns`/`kind` iz zvanične specifikacije, zatim
        // postaviti `status => 'confirmed'` i `source_document`. Do tada NEPOTVRĐENO.
        'vet-evidence-placeholder' => [
            'title_key' => 'statutory.tpl_vet_evidence',
            'jurisdiction' => 'BA',
            'status' => 'unconfirmed',
            'kind' => 'vaccinations',
            'source_document' => null,
            'columns' => ['vaccine', 'count', 'animals'],
        ],
    ],
];
