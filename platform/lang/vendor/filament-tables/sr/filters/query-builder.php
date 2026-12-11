<?php

return [
    'label' => 'Izrada upita',
    'form' => [
        'operator' => [
            'label' => 'Operator',
        ],
        'or_groups' => [
            'label' => 'Grupe',
            'block' => [
                'label' => 'Disjunkcija (ILI)',
                'or' => 'ILI',
            ],
        ],
        'rules' => [
            'label' => 'Pravila',
            'item' => [
                'and' => 'I',
            ],
        ],
    ],
    'no_rules' => '(Nema pravila)',
    'item_separators' => [
        'and' => 'I',
        'or' => 'ILI',
    ],
    'operators' => [
        'is_filled' => [
            'label' => [
                'direct' => 'Je popunjeno',
                'inverse' => 'Je prazno',
            ],
            'summary' => [
                'direct' => ':attribute je popunjeno',
                'inverse' => ':attribute je prazno',
            ],
        ],
        'boolean' => [
            'is_true' => [
                'label' => [
                    'direct' => 'Je tačno',
                    'inverse' => 'Je netačno',
                ],
                'summary' => [
                    'direct' => ':attribute je tačno',
                    'inverse' => ':attribute je netačno',
                ],
            ],
        ],
        'date' => [
            'is_after' => [
                'label' => [
                    'direct' => 'Je poslije',
                    'inverse' => 'Nije poslije',
                ],
                'summary' => [
                    'direct' => ':attribute je poslije :date',
                    'inverse' => ':attribute nije poslije :date',
                ],
            ],
            'is_before' => [
                'label' => [
                    'direct' => 'Je prije',
                    'inverse' => 'Nije prije',
                ],
                'summary' => [
                    'direct' => ':attribute je prije :date',
                    'inverse' => ':attribute nije prije :date',
                ],
            ],
            'is_date' => [
                'label' => [
                    'direct' => 'Je datum',
                    'inverse' => 'Nije datum',
                ],
                'summary' => [
                    'direct' => ':attribute je :date',
                    'inverse' => ':attribute nije :date',
                ],
            ],
            'is_month' => [
                'label' => [
                    'direct' => 'Je mjesec',
                    'inverse' => 'Nije mjesec',
                ],
                'summary' => [
                    'direct' => ':attribute je :month',
                    'inverse' => ':attribute nije :month',
                ],
            ],
            'is_year' => [
                'label' => [
                    'direct' => 'Je godina',
                    'inverse' => 'Nije godina',
                ],
                'summary' => [
                    'direct' => ':attribute je :year',
                    'inverse' => ':attribute nije :year',
                ],
            ],
            'form' => [
                'date' => [
                    'label' => 'Datum',
                ],
                'month' => [
                    'label' => 'Mjesec',
                ],
                'year' => [
                    'label' => 'Godina',
                ],
            ],
        ],
        'number' => [
            'equals' => [
                'label' => [
                    'direct' => 'Jednako',
                    'inverse' => 'Nije jednako',
                ],
                'summary' => [
                    'direct' => ':attribute je jednako :number',
                    'inverse' => ':attribute nije jednako :number',
                ],
            ],
            'is_max' => [
                'label' => [
                    'direct' => 'Je najviše',
                    'inverse' => 'Je veće od',
                ],
                'summary' => [
                    'direct' => ':attribute je najviše :number',
                    'inverse' => ':attribute je veće od :number',
                ],
            ],
            'is_min' => [
                'label' => [
                    'direct' => 'Je najmanje',
                    'inverse' => 'Je manje od',
                ],
                'summary' => [
                    'direct' => ':attribute je najmanje :number',
                    'inverse' => ':attribute je manje od :number',
                ],
            ],
            'aggregates' => [
                'average' => [
                    'label' => 'Prosjek',
                    'summary' => 'Prosjek: :attribute',
                ],
                'max' => [
                    'label' => 'Maksimum',
                    'summary' => 'Maksimum: :attribute',
                ],
                'min' => [
                    'label' => 'Minimum',
                    'summary' => 'Minimum: :attribute',
                ],
                'sum' => [
                    'label' => 'Zbir',
                    'summary' => 'Zbir: :attribute',
                ],
            ],
            'form' => [
                'aggregate' => [
                    'label' => 'Agregat',
                ],
                'number' => [
                    'label' => 'Broj',
                ],
            ],
        ],
        'relationship' => [
            'equals' => [
                'label' => [
                    'direct' => 'Ima',
                    'inverse' => 'Nema',
                ],
                'summary' => [
                    'direct' => 'Ima :count (:relationship)',
                    'inverse' => 'Nema :count (:relationship)',
                ],
            ],
            'has_max' => [
                'label' => [
                    'direct' => 'Ima najviše',
                    'inverse' => 'Ima više od',
                ],
                'summary' => [
                    'direct' => 'Ima najviše :count (:relationship)',
                    'inverse' => 'Ima više od :count (:relationship)',
                ],
            ],
            'has_min' => [
                'label' => [
                    'direct' => 'Ima najmanje',
                    'inverse' => 'Ima manje od',
                ],
                'summary' => [
                    'direct' => 'Ima najmanje :count (:relationship)',
                    'inverse' => 'Ima manje od :count (:relationship)',
                ],
            ],
            'is_empty' => [
                'label' => [
                    'direct' => 'Je prazno',
                    'inverse' => 'Nije prazno',
                ],
                'summary' => [
                    'direct' => ':relationship je prazno',
                    'inverse' => ':relationship nije prazno',
                ],
            ],
            'is_related_to' => [
                'label' => [
                    'single' => [
                        'direct' => 'Je',
                        'inverse' => 'Nije',
                    ],
                    'multiple' => [
                        'direct' => 'Sadrži',
                        'inverse' => 'Ne sadrži',
                    ],
                ],
                'summary' => [
                    'single' => [
                        'direct' => ':relationship je :values',
                        'inverse' => ':relationship nije :values',
                    ],
                    'multiple' => [
                        'direct' => ':relationship sadrži :values',
                        'inverse' => ':relationship ne sadrži :values',
                    ],
                    'values_glue' => [
                        0 => ', ',
                        'final' => ' ili ',
                    ],
                ],
                'form' => [
                    'value' => [
                        'label' => 'Vrijednost',
                    ],
                    'values' => [
                        'label' => 'Vrijednosti',
                    ],
                ],
            ],
            'form' => [
                'count' => [
                    'label' => 'Broj',
                ],
            ],
        ],
        'select' => [
            'is' => [
                'label' => [
                    'direct' => 'Je',
                    'inverse' => 'Nije',
                ],
                'summary' => [
                    'direct' => ':attribute je :values',
                    'inverse' => ':attribute nije :values',
                    'values_glue' => [
                        0 => ', ',
                        'final' => ' ili ',
                    ],
                ],
                'form' => [
                    'value' => [
                        'label' => 'Vrijednost',
                    ],
                    'values' => [
                        'label' => 'Vrijednosti',
                    ],
                ],
            ],
        ],
        'text' => [
            'contains' => [
                'label' => [
                    'direct' => 'Sadrži',
                    'inverse' => 'Ne sadrži',
                ],
                'summary' => [
                    'direct' => ':attribute sadrži :text',
                    'inverse' => ':attribute ne sadrži :text',
                ],
            ],
            'ends_with' => [
                'label' => [
                    'direct' => 'Završava sa',
                    'inverse' => 'Ne završava sa',
                ],
                'summary' => [
                    'direct' => ':attribute završava sa :text',
                    'inverse' => ':attribute ne završava sa :text',
                ],
            ],
            'equals' => [
                'label' => [
                    'direct' => 'Jednako',
                    'inverse' => 'Nije jednako',
                ],
                'summary' => [
                    'direct' => ':attribute je jednako :text',
                    'inverse' => ':attribute nije jednako :text',
                ],
            ],
            'starts_with' => [
                'label' => [
                    'direct' => 'Počinje sa',
                    'inverse' => 'Ne počinje sa',
                ],
                'summary' => [
                    'direct' => ':attribute počinje sa :text',
                    'inverse' => ':attribute ne počinje sa :text',
                ],
            ],
            'form' => [
                'text' => [
                    'label' => 'Tekst',
                ],
            ],
        ],
    ],
    'actions' => [
        'add_rule' => [
            'label' => 'Dodaj pravilo',
        ],
        'add_rule_group' => [
            'label' => 'Dodaj grupu pravila',
        ],
    ],
];
