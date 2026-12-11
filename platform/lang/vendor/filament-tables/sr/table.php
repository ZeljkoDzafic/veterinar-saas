<?php

return [
    'column_toggle' => [
        'heading' => 'Kolone',
    ],
    'columns' => [
        'actions' => [
            'label' => 'Radnja|Radnje',
        ],
        'text' => [
            'actions' => [
                'collapse_list' => 'Prikaži :count manje',
                'expand_list' => 'Prikaži još :count',
            ],
            'more_list_items' => 'i :count više',
        ],
    ],
    'fields' => [
        'bulk_select_page' => [
            'label' => 'Odaberi/poništi odabir svih stavki za grupne radnje.',
        ],
        'bulk_select_record' => [
            'label' => 'Odaberi/poništi odabir stavke :key za grupne radnje.',
        ],
        'bulk_select_group' => [
            'label' => 'Izaberi ili ukloni izbor grupe :title za grupne radnje.',
        ],
        'search' => [
            'label' => 'Pretraga',
            'placeholder' => 'Tražite',
            'indicator' => 'Pretraga',
        ],
    ],
    'summary' => [
        'heading' => 'Sažetak',
        'subheadings' => [
            'all' => 'Sve: :label',
            'group' => 'Sažetak: :group',
            'page' => 'Ova stranica',
        ],
        'summarizers' => [
            'average' => [
                'label' => 'Prosjek',
            ],
            'count' => [
                'label' => 'Broj',
            ],
            'sum' => [
                'label' => 'Zbir',
            ],
        ],
    ],
    'actions' => [
        'disable_reordering' => [
            'label' => 'Završi preuređivanje zapisa',
        ],
        'enable_reordering' => [
            'label' => 'Preuredi zapise',
        ],
        'filter' => [
            'label' => 'Filter',
        ],
        'group' => [
            'label' => 'Grupa',
        ],
        'open_bulk_actions' => [
            'label' => 'Otvorene akcije',
        ],
        'toggle_columns' => [
            'label' => 'Preklopiti kolone',
        ],
    ],
    'empty' => [
        'heading' => 'Nije pronađen nijedan zapis',
        'description' => 'Napravite zapis (:model) da biste počeli.',
    ],
    'filters' => [
        'actions' => [
            'apply' => [
                'label' => 'Primijeni filtere',
            ],
            'remove' => [
                'label' => 'Skloni filter',
            ],
            'remove_all' => [
                'label' => 'Skloni svi filteri',
                'tooltip' => 'Skloni svi filteri',
            ],
            'reset' => [
                'label' => 'Resetujte filtere',
            ],
        ],
        'heading' => 'Filteri',
        'indicator' => 'Aktivne filteri',
        'multi_select' => [
            'placeholder' => 'Svi',
        ],
        'select' => [
            'placeholder' => 'Svi',
        ],
        'trashed' => [
            'label' => 'Izbrisani zapisi',
            'only_trashed' => 'Samo izbrisani zapisi',
            'with_trashed' => 'Sa izbrisanim zapisima',
            'without_trashed' => 'Bez izbrisanih zapisa',
        ],
    ],
    'grouping' => [
        'fields' => [
            'group' => [
                'label' => 'Grupiši po',
                'placeholder' => 'Grupiši po',
            ],
            'direction' => [
                'label' => 'Smjer grupisanja',
                'options' => [
                    'asc' => 'Uzlazno',
                    'desc' => 'Silazno',
                ],
            ],
        ],
    ],
    'reorder_indicator' => 'Prevucite i ispustite zapise u red.',
    'selection_indicator' => [
        'selected_count' => '1 izabran zapis|:count izabrani zapisi',
        'actions' => [
            'select_all' => [
                'label' => 'Izaberite sve :count',
            ],
            'deselect_all' => [
                'label' => 'Poništitite izbor',
            ],
        ],
    ],
    'sorting' => [
        'fields' => [
            'column' => [
                'label' => 'Sortirajte po',
            ],
            'direction' => [
                'label' => 'Sortirajte po smjeru',
                'options' => [
                    'asc' => 'Uzlazno',
                    'desc' => 'Silazno',
                ],
            ],
        ],
    ],
];
