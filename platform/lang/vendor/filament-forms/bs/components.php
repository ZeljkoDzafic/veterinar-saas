<?php

return [
    'builder' => [
        'actions' => [
            'add' => [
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
                'modal' => [
                    'heading' => 'Dodaj u :label',
                    'actions' => [
                        'add' => [
                            'label' => 'Dodaj',
                        ],
                    ],
                ],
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
    'markdown_editor' => [
        'toolbar_buttons' => [
            'blockquote' => 'Citat',
            'heading' => 'Naslov',
            'redo' => 'Ponovi',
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
            'add_between' => [
                'label' => 'Umetni između',
            ],
        ],
    ],
    'rich_editor' => [
        'toolbar_buttons' => [
            'underline' => 'Podvučeno',
        ],
    ],
    'select' => [
        'actions' => [
            'create_option' => [
                'label' => 'Napravi',
                'modal' => [
                    'actions' => [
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
];
