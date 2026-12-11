<?php

return [
    'builder' => [
        'actions' => [
            'clone' => [
                'label' => 'Kloniraj',
            ],
            'add' => [
                'label' => 'Dodaj :label',
                'modal' => [
                    'heading' => 'Dodaj u :label',
                    'actions' => [
                        'add' => [
                            'label' => 'Dodaj',
                        ],
                    ],
                ],
            ],
            'add_between' => [
                'label' => 'Ubaci',
                'modal' => [
                    'heading' => 'Dodaj u :label',
                    'actions' => [
                        'add' => [
                            'label' => 'Dodaj',
                        ],
                    ],
                ],
            ],
            'delete' => [
                'label' => 'Izbriši',
            ],
            'edit' => [
                'label' => 'Uredi',
                'modal' => [
                    'heading' => 'Uredi blok',
                    'actions' => [
                        'save' => [
                            'label' => 'Sačuvaj izmjene',
                        ],
                    ],
                ],
            ],
            'reorder' => [
                'label' => 'Pomjeri',
            ],
            'move_down' => [
                'label' => 'Dolje',
            ],
            'move_up' => [
                'label' => 'Gore',
            ],
            'collapse' => [
                'label' => 'Sažimanje',
            ],
            'expand' => [
                'label' => 'Proširivanje',
            ],
            'collapse_all' => [
                'label' => 'Sažmi sve',
            ],
            'expand_all' => [
                'label' => 'Proširi sve',
            ],
        ],
    ],
    'checkbox_list' => [
        'actions' => [
            'deselect_all' => [
                'label' => 'Odznači sve',
            ],
            'select_all' => [
                'label' => 'Označi sve',
            ],
        ],
    ],
    'file_upload' => [
        'editor' => [
            'actions' => [
                'cancel' => [
                    'label' => 'Otkaži',
                ],
                'drag_crop' => [
                    'label' => 'Režim prevlačenja: isijecanje',
                ],
                'drag_move' => [
                    'label' => 'Režim prevlačenja: pomjeranje',
                ],
                'flip_horizontal' => [
                    'label' => 'Okreni sliku vodoravno',
                ],
                'flip_vertical' => [
                    'label' => 'Okreni sliku okomito',
                ],
                'move_down' => [
                    'label' => 'Pomjeri sliku dole',
                ],
                'move_left' => [
                    'label' => 'Pomjeri sliku ulijevo',
                ],
                'move_right' => [
                    'label' => 'Pomjeri sliku udesno',
                ],
                'move_up' => [
                    'label' => 'Pomjeri sliku gore',
                ],
                'reset' => [
                    'label' => 'Poništi',
                ],
                'rotate_left' => [
                    'label' => 'Zarotiraj sliku ulijevo',
                ],
                'rotate_right' => [
                    'label' => 'Zarotiraj sliku udesno',
                ],
                'set_aspect_ratio' => [
                    'label' => 'Postavi omjer stranica na :ratio',
                ],
                'save' => [
                    'label' => 'Sačuvaj',
                ],
                'zoom_100' => [
                    'label' => 'Prikaži sliku u 100%',
                ],
                'zoom_in' => [
                    'label' => 'Uvećaj',
                ],
                'zoom_out' => [
                    'label' => 'Umanji',
                ],
            ],
            'fields' => [
                'height' => [
                    'label' => 'Visina',
                    'unit' => 'px',
                ],
                'rotation' => [
                    'label' => 'Rotacija',
                    'unit' => 'stepeni',
                ],
                'width' => [
                    'label' => 'Širina',
                    'unit' => 'px',
                ],
                'x_position' => [
                    'label' => 'X',
                    'unit' => 'px',
                ],
                'y_position' => [
                    'label' => 'Y',
                    'unit' => 'px',
                ],
            ],
            'aspect_ratios' => [
                'label' => 'Omjeri stranica',
                'no_fixed' => [
                    'label' => 'Slobodno',
                ],
            ],
            'svg' => [
                'messages' => [
                    'confirmation' => 'Uređivanje SVG datoteka se ne preporučuje jer pri skaliranju može doći do gubitka kvaliteta.
Jeste li sigurni da želite nastaviti?',
                    'disabled' => 'Uređivanje SVG datoteka je onemogućeno jer pri skaliranju može doći do gubitka kvaliteta.',
                ],
            ],
        ],
    ],
    'key_value' => [
        'actions' => [
            'add' => [
                'label' => 'Dodaj red',
            ],
            'delete' => [
                'label' => 'Izbriši red',
            ],
            'reorder' => [
                'label' => 'Preuredi red',
            ],
        ],
        'fields' => [
            'key' => [
                'label' => 'Ključ',
            ],
            'value' => [
                'label' => 'Vrijednost',
            ],
        ],
    ],
    'markdown_editor' => [
        'toolbar_buttons' => [
            'attach_files' => 'Priloži fajlove',
            'blockquote' => 'Citat',
            'bold' => 'Bold',
            'bullet_list' => 'Bullet list',
            'code_block' => 'Blok koda',
            'heading' => 'Naslov',
            'italic' => 'Kurziv',
            'link' => 'Link',
            'ordered_list' => 'Numerisana lista',
            'redo' => 'Ponovi',
            'strike' => 'Precrtano',
            'table' => 'Tabela',
            'undo' => 'Poništi',
        ],
    ],
    'radio' => [
        'boolean' => [
            'true' => 'Da',
            'false' => 'Ne',
        ],
    ],
    'repeater' => [
        'actions' => [
            'add' => [
                'label' => 'Dodaj :label',
            ],
            'add_between' => [
                'label' => 'Umetni između',
            ],
            'delete' => [
                'label' => 'Izbriši',
            ],
            'clone' => [
                'label' => 'Kloniraj',
            ],
            'reorder' => [
                'label' => 'Pomjeriti',
            ],
            'move_down' => [
                'label' => 'Dolje',
            ],
            'move_up' => [
                'label' => 'Gore',
            ],
            'collapse' => [
                'label' => 'Sažimanje',
            ],
            'expand' => [
                'label' => 'Proširivanje',
            ],
            'collapse_all' => [
                'label' => 'Sažmi sve',
            ],
            'expand_all' => [
                'label' => 'Proširi sve',
            ],
        ],
    ],
    'rich_editor' => [
        'dialogs' => [
            'link' => [
                'actions' => [
                    'link' => 'Link',
                    'unlink' => 'Otkačite link',
                ],
                'label' => 'URL',
                'placeholder' => 'Unesite URL',
            ],
        ],
        'toolbar_buttons' => [
            'attach_files' => 'Priloži fajlove',
            'blockquote' => 'Blok citat',
            'bold' => 'Bold',
            'bullet_list' => 'Bullet list',
            'code_block' => 'Blok koda',
            'h1' => 'Titula',
            'h2' => 'Naslov',
            'h3' => 'Podnaslov',
            'italic' => 'Kurziv',
            'link' => 'Link',
            'ordered_list' => 'Numerisana lista',
            'redo' => 'Ponovo uradite',
            'strike' => 'Precrtano',
            'underline' => 'Podvučeno',
            'undo' => 'Poništi',
        ],
    ],
    'select' => [
        'actions' => [
            'create_option' => [
                'label' => 'Napravi',
                'modal' => [
                    'heading' => 'Napravi',
                    'actions' => [
                        'create' => [
                            'label' => 'Napravi',
                        ],
                        'create_another' => [
                            'label' => 'Napravi i dodaj novi',
                        ],
                    ],
                ],
            ],
            'edit_option' => [
                'label' => 'Uredi',
                'modal' => [
                    'heading' => 'Uredi',
                    'actions' => [
                        'save' => [
                            'label' => 'Sačuvaj',
                        ],
                    ],
                ],
            ],
        ],
        'boolean' => [
            'true' => 'Da',
            'false' => 'Ne',
        ],
        'loading_message' => 'Učitavanje ...',
        'max_items_message' => 'Mogu se odabrati samo :count.',
        'no_search_results_message' => 'Nijedna opcija ne odgovara vašoj pretrazi.',
        'placeholder' => 'Izaberi opciju',
        'searching_message' => 'Traženje ...',
        'search_prompt' => 'Počni da kucate da biste pretraživali ...',
    ],
    'tags_input' => [
        'placeholder' => 'Nova oznaka',
    ],
    'text_input' => [
        'actions' => [
            'hide_password' => [
                'label' => 'Sakrij šifru',
            ],
            'show_password' => [
                'label' => 'Prikaži šifru',
            ],
        ],
    ],
    'toggle_buttons' => [
        'boolean' => [
            'true' => 'Da',
            'false' => 'Ne',
        ],
    ],
    'wizard' => [
        'actions' => [
            'previous_step' => [
                'label' => 'Nazad',
            ],
            'next_step' => [
                'label' => 'Dalje',
            ],
        ],
    ],
];
