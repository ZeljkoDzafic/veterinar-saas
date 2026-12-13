<?php

return array (
  'builder' => 
  array (
    'actions' => 
    array (
      'clone' => 
      array (
        'label' => 'Kloniraj',
      ),
      'add' => 
      array (
        'label' => 'Dodaj :label',
        'modal' => 
        array (
          'heading' => 'Dodaj u :label',
          'actions' => 
          array (
            'add' => 
            array (
              'label' => 'Dodaj',
            ),
          ),
        ),
      ),
      'add_between' => 
      array (
        'label' => 'Ubaci',
        'modal' => 
        array (
          'heading' => 'Dodaj u :label',
          'actions' => 
          array (
            'add' => 
            array (
              'label' => 'Dodaj',
            ),
          ),
        ),
      ),
      'delete' => 
      array (
        'label' => 'Izbriši',
      ),
      'edit' => 
      array (
        'label' => 'Uredi',
        'modal' => 
        array (
          'heading' => 'Uredi blok',
          'actions' => 
          array (
            'save' => 
            array (
              'label' => 'Sačuvaj izmjene',
            ),
          ),
        ),
      ),
      'reorder' => 
      array (
        'label' => 'Pomjeri',
      ),
      'move_down' => 
      array (
        'label' => 'Dolje',
      ),
      'move_up' => 
      array (
        'label' => 'Gore',
      ),
      'collapse' => 
      array (
        'label' => 'Sažimanje',
      ),
      'expand' => 
      array (
        'label' => 'Proširivanje',
      ),
      'collapse_all' => 
      array (
        'label' => 'Sažmi sve',
      ),
      'expand_all' => 
      array (
        'label' => 'Proširi sve',
      ),
    ),
    'reordering' => 
    array (
      'item' => 'Blok',
      'position' => ':label, pozicija :position od :count',
      'moved' => ':label: nova pozicija :position od :count',
    ),
    'block_picker' => 
    array (
      'no_search_results_message' => 'Nijedan blok ne odgovara pretrazi.',
      'search_prompt' => 'Pretraži blokove',
    ),
  ),
  'checkbox_list' => 
  array (
    'actions' => 
    array (
      'deselect_all' => 
      array (
        'label' => 'Odznači sve',
      ),
      'select_all' => 
      array (
        'label' => 'Označi sve',
      ),
    ),
    'required_description' => 'Izaberite bar jednu opciju.',
  ),
  'file_upload' => 
  array (
    'editor' => 
    array (
      'actions' => 
      array (
        'cancel' => 
        array (
          'label' => 'Otkaži',
        ),
        'drag_crop' => 
        array (
          'label' => 'Režim prevlačenja: isijecanje',
        ),
        'drag_move' => 
        array (
          'label' => 'Režim prevlačenja: pomjeranje',
        ),
        'flip_horizontal' => 
        array (
          'label' => 'Okreni sliku vodoravno',
        ),
        'flip_vertical' => 
        array (
          'label' => 'Okreni sliku okomito',
        ),
        'move_down' => 
        array (
          'label' => 'Pomjeri sliku dole',
        ),
        'move_left' => 
        array (
          'label' => 'Pomjeri sliku ulijevo',
        ),
        'move_right' => 
        array (
          'label' => 'Pomjeri sliku udesno',
        ),
        'move_up' => 
        array (
          'label' => 'Pomjeri sliku gore',
        ),
        'reset' => 
        array (
          'label' => 'Poništi',
        ),
        'rotate_left' => 
        array (
          'label' => 'Zarotiraj sliku ulijevo',
        ),
        'rotate_right' => 
        array (
          'label' => 'Zarotiraj sliku udesno',
        ),
        'set_aspect_ratio' => 
        array (
          'label' => 'Postavi omjer stranica na :ratio',
        ),
        'save' => 
        array (
          'label' => 'Sačuvaj',
        ),
        'zoom_100' => 
        array (
          'label' => 'Prikaži sliku u 100%',
        ),
        'zoom_in' => 
        array (
          'label' => 'Uvećaj',
        ),
        'zoom_out' => 
        array (
          'label' => 'Umanji',
        ),
      ),
      'fields' => 
      array (
        'height' => 
        array (
          'label' => 'Visina',
          'unit' => 'px',
        ),
        'rotation' => 
        array (
          'label' => 'Rotacija',
          'unit' => 'stepeni',
        ),
        'width' => 
        array (
          'label' => 'Širina',
          'unit' => 'px',
        ),
        'x_position' => 
        array (
          'label' => 'X',
          'unit' => 'px',
        ),
        'y_position' => 
        array (
          'label' => 'Y',
          'unit' => 'px',
        ),
      ),
      'aspect_ratios' => 
      array (
        'label' => 'Omjeri stranica',
        'no_fixed' => 
        array (
          'label' => 'Slobodno',
        ),
      ),
      'svg' => 
      array (
        'messages' => 
        array (
          'confirmation' => 'Uređivanje SVG datoteka se ne preporučuje jer pri skaliranju može doći do gubitka kvaliteta.
Jeste li sigurni da želite nastaviti?',
          'disabled' => 'Uređivanje SVG datoteka je onemogućeno jer pri skaliranju može doći do gubitka kvaliteta.',
        ),
      ),
      'label' => 'Uređivač slike',
    ),
    'placeholder' => 'Nema otpremljenih datoteka',
    'actions' => 
    array (
      'download' => 
      array (
        'label' => 'Preuzmi',
      ),
      'open' => 
      array (
        'label' => 'Otvori u novoj kartici',
      ),
    ),
  ),
  'key_value' => 
  array (
    'actions' => 
    array (
      'add' => 
      array (
        'label' => 'Dodaj red',
      ),
      'delete' => 
      array (
        'label' => 'Izbriši red',
      ),
      'reorder' => 
      array (
        'label' => 'Preuredi red',
      ),
      'move_down' => 
      array (
        'label' => 'Pomakni dole',
      ),
      'move_up' => 
      array (
        'label' => 'Pomakni gore',
      ),
    ),
    'fields' => 
    array (
      'key' => 
      array (
        'label' => 'Ključ',
      ),
      'value' => 
      array (
        'label' => 'Vrijednost',
      ),
    ),
    'columns' => 
    array (
      'actions' => 
      array (
        'label' => 'Radnje',
      ),
      'reorder' => 
      array (
        'label' => 'Promeni redosled',
      ),
    ),
    'reordering' => 
    array (
      'row' => 'Red',
      'position' => ':label, pozicija :position od :count',
      'moved' => ':label: nova pozicija :position od :count',
    ),
  ),
  'markdown_editor' => 
  array (
    'toolbar_buttons' => 
    array (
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
    ),
    'file_attachments_accepted_file_types_message' => 'Datoteke moraju biti tipa: :values.',
    'file_attachments_max_size_message' => 'Datoteka ne sme biti veća od :max kb.',
    'tools' => 
    array (
      'attach_files' => 'Dodaj datoteke',
      'blockquote' => 'Citat',
      'bold' => 'Podebljano',
      'bullet_list' => 'Lista',
      'code_block' => 'Blok koda',
      'heading' => 'Zaglavlje',
      'italic' => 'Nakošeno',
      'link' => 'Veza',
      'ordered_list' => 'Numerisana lista',
      'redo' => 'Ponovi',
      'strike' => 'Precrtano',
      'table' => 'Tablica',
      'undo' => 'Poništi',
    ),
  ),
  'radio' => 
  array (
    'boolean' => 
    array (
      'true' => 'Da',
      'false' => 'Ne',
    ),
  ),
  'repeater' => 
  array (
    'actions' => 
    array (
      'add' => 
      array (
        'label' => 'Dodaj :label',
      ),
      'add_between' => 
      array (
        'label' => 'Umetni između',
      ),
      'delete' => 
      array (
        'label' => 'Izbriši',
      ),
      'clone' => 
      array (
        'label' => 'Kloniraj',
      ),
      'reorder' => 
      array (
        'label' => 'Pomjeriti',
      ),
      'move_down' => 
      array (
        'label' => 'Dolje',
      ),
      'move_up' => 
      array (
        'label' => 'Gore',
      ),
      'collapse' => 
      array (
        'label' => 'Sažimanje',
      ),
      'expand' => 
      array (
        'label' => 'Proširivanje',
      ),
      'collapse_all' => 
      array (
        'label' => 'Sažmi sve',
      ),
      'expand_all' => 
      array (
        'label' => 'Proširi sve',
      ),
    ),
    'reordering' => 
    array (
      'item' => 'Stavka',
      'position' => ':label, pozicija :position od :count',
      'moved' => ':label: nova pozicija :position od :count',
    ),
    'columns' => 
    array (
      'actions' => 
      array (
        'label' => 'Radnje',
      ),
      'reorder' => 
      array (
        'label' => 'Promeni redosled',
      ),
    ),
  ),
  'rich_editor' => 
  array (
    'dialogs' => 
    array (
      'link' => 
      array (
        'actions' => 
        array (
          'link' => 'Link',
          'unlink' => 'Otkačite link',
        ),
        'label' => 'URL',
        'placeholder' => 'Unesite URL',
      ),
    ),
    'toolbar_buttons' => 
    array (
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
    ),
    'actions' => 
    array (
      'attach_files' => 
      array (
        'label' => 'Pošalji datoteku',
        'modal' => 
        array (
          'heading' => 'Slanje datoteke',
          'form' => 
          array (
            'file' => 
            array (
              'label' => 
              array (
                'new' => 'Datoteka',
                'existing' => 'Zameni datoteku',
              ),
            ),
            'alt' => 
            array (
              'label' => 
              array (
                'new' => 'Alternativni tekst',
                'existing' => 'Izmena alternativnog teksta',
              ),
            ),
          ),
        ),
      ),
      'close_panel' => 
      array (
        'label' => 'Zatvori panel',
      ),
      'custom_block' => 
      array (
        'modal' => 
        array (
          'actions' => 
          array (
            'insert' => 
            array (
              'label' => 'Umetni',
            ),
            'save' => 
            array (
              'label' => 'Sačuvaj',
            ),
          ),
        ),
      ),
      'grid' => 
      array (
        'label' => 'Mreža',
        'modal' => 
        array (
          'heading' => 'Mreža',
          'form' => 
          array (
            'preset' => 
            array (
              'label' => 'Predefinisano',
              'placeholder' => 'Ništa',
              'options' => 
              array (
                'two' => 'Jedan',
                'three' => 'Tri',
                'four' => 'Četiri',
                'five' => 'Pet',
                'two_start_third' => 'Dva (početak trećina)',
                'two_end_third' => 'Dva (kraj trećina)',
                'two_start_fourth' => 'Dva (početak četvrtina)',
                'two_end_fourth' => 'Dva (kraj četvrtina)',
              ),
            ),
            'columns' => 
            array (
              'label' => 'Kolone',
            ),
            'from_breakpoint' => 
            array (
              'label' => 'Za veličine ekrana',
              'options' => 
              array (
                'default' => 'Sve',
                'sm' => 'Male',
                'md' => 'Srednje',
                'lg' => 'Velike',
                'xl' => 'Ekstra velike',
                '2xl' => '2x ekstra velike',
              ),
            ),
            'is_asymmetric' => 
            array (
              'label' => 'Dve asimetrične kolone',
            ),
            'start_span' => 
            array (
              'label' => 'Početak raspona',
            ),
            'end_span' => 
            array (
              'label' => 'Kraj raspona',
            ),
          ),
        ),
      ),
      'link' => 
      array (
        'label' => 'Izmeni',
        'modal' => 
        array (
          'heading' => 'Veza',
          'form' => 
          array (
            'url' => 
            array (
              'label' => 'Internet adresa',
            ),
            'should_open_in_new_tab' => 
            array (
              'label' => 'Otvori u novom tabu',
            ),
          ),
        ),
      ),
      'text_color' => 
      array (
        'label' => 'Boja teksta',
        'modal' => 
        array (
          'heading' => 'Boja teksta',
          'form' => 
          array (
            'color' => 
            array (
              'label' => 'Boja',
              'options' => 
              array (
                'slate' => 'Škriljac',
                'gray' => 'Siva',
                'zinc' => 'Cink',
                'neutral' => 'Neutralna',
                'stone' => 'Kamena',
                'mauve' => 'Lila',
                'olive' => 'Maslinasta',
                'mist' => 'Magla',
                'taupe' => 'Tamnobež',
                'red' => 'Crvena',
                'orange' => 'Narandžasta',
                'amber' => 'Ćilibar',
                'yellow' => 'Žuta',
                'lime' => 'Limeta',
                'green' => 'Zelena',
                'emerald' => 'Smaragdna',
                'teal' => 'Plavozelena',
                'cyan' => 'Cijan',
                'sky' => 'Nebeskoplava',
                'blue' => 'Plava',
                'indigo' => 'Indigo',
                'violet' => 'Ljubičasta',
                'purple' => 'Purpurna',
                'fuchsia' => 'Fuksija',
                'pink' => 'Roze',
                'rose' => 'Ružičasta',
              ),
            ),
            'custom_color' => 
            array (
              'label' => 'Proizvoljna boja',
            ),
          ),
        ),
      ),
    ),
    'custom_blocks' => 
    array (
      'actions' => 
      array (
        'delete' => 
        array (
          'label' => 'Izbriši blok',
        ),
        'edit' => 
        array (
          'label' => 'Uredi blok',
        ),
      ),
      'no_search_results_message' => 'Nijedan blok ne odgovara pretrazi.',
      'search_label' => 'Pretraži blokove',
      'search_prompt' => 'Pretraži blokove',
    ),
    'file_attachments_accepted_file_types_message' => 'Datoteke moraju biti tipa: :values.',
    'file_attachments_max_size_message' => 'Datoteka ne sme biti veća od :max kb.',
    'no_merge_tag_search_results_message' => 'Bez rezultata spojenih oznaka.',
    'mentions' => 
    array (
      'no_options_message' => 'Nema dostupnih opcija.',
      'no_search_results_message' => 'Nijedan rezultat ne odgovara pretrazi.',
      'search_prompt' => 'Počnite da kucate za pretragu',
      'searching_message' => 'Pretraga...',
    ),
    'toolbar' => 
    array (
      'label' => 'Traka s alatima uređivača',
    ),
    'tools' => 
    array (
      'align_center' => 'Centrirano',
      'align_end' => 'Desno poravnanje',
      'align_justify' => 'Obostrano poravnanje',
      'align_start' => 'Levo poravnanje',
      'attach_files' => 'Dodaj datoteke',
      'blockquote' => 'Citat',
      'bold' => 'Podebljano',
      'bullet_list' => 'Lista',
      'clear_formatting' => 'Ukloni formatiranje',
      'code' => 'Kod',
      'code_block' => 'Blok koda',
      'custom_blocks' => 'Prilagođen blok',
      'details' => 'Detalji',
      'h1' => 'Naslov',
      'h2' => 'Zaglavlje',
      'h3' => 'Podnaslov',
      'h4' => 'Naslov 4',
      'h5' => 'Naslov 5',
      'h6' => 'Naslov 6',
      'grid' => 'Mreža',
      'grid_delete' => 'Izbriši mrežu',
      'highlight' => 'Označi',
      'horizontal_rule' => 'Horizontalna linija',
      'italic' => 'Nakošeno',
      'lead' => 'Uvodni tekst',
      'link' => 'Veza',
      'merge_tags' => 'Spojene oznake',
      'ordered_list' => 'Numerisana lista',
      'paragraph' => 'Pasus',
      'redo' => 'Ponovi',
      'small' => 'Mali tekst',
      'strike' => 'Precrtano',
      'subscript' => 'Indeks',
      'superscript' => 'Eksponent',
      'table' => 'Tabela',
      'table_delete' => 'Izbriši tabelu',
      'table_add_column_before' => 'Dodaj kolonu ispred',
      'table_add_column_after' => 'Dodaj kolonu posle',
      'table_delete_column' => 'Izbriši kolonu',
      'table_add_row_before' => 'Dodaj red iznad',
      'table_add_row_after' => 'Dodaj red ispod',
      'table_delete_row' => 'Izbriši red',
      'table_merge_cells' => 'Spoji ćelije',
      'table_split_cell' => 'Razdeli ćeliju',
      'table_toggle_header_row' => 'Prikaži/skrij red zaglavlja',
      'table_toggle_header_cell' => 'Uključi/isključi ćeliju zaglavlja',
      'text_color' => 'Boja teksta',
      'underline' => 'Podvučeno',
      'undo' => 'Poništi',
    ),
    'uploading_file_message' => 'Otpremanje datoteke...',
  ),
  'select' => 
  array (
    'actions' => 
    array (
      'create_option' => 
      array (
        'label' => 'Napravi',
        'modal' => 
        array (
          'heading' => 'Napravi',
          'actions' => 
          array (
            'create' => 
            array (
              'label' => 'Napravi',
            ),
            'create_another' => 
            array (
              'label' => 'Napravi i dodaj novi',
            ),
          ),
        ),
      ),
      'edit_option' => 
      array (
        'label' => 'Uredi',
        'modal' => 
        array (
          'heading' => 'Uredi',
          'actions' => 
          array (
            'save' => 
            array (
              'label' => 'Sačuvaj',
            ),
          ),
        ),
      ),
      'clear' => 
      array (
        'label' => 'Poništi izbor',
      ),
      'remove_option' => 
      array (
        'label' => 'Ukloni :label',
      ),
    ),
    'boolean' => 
    array (
      'true' => 'Da',
      'false' => 'Ne',
    ),
    'loading_message' => 'Učitavanje ...',
    'max_items_message' => 'Mogu se odabrati samo :count.',
    'no_search_results_message' => 'Nijedna opcija ne odgovara vašoj pretrazi.',
    'placeholder' => 'Izaberi opciju',
    'searching_message' => 'Traženje ...',
    'search_prompt' => 'Počni da kucate da biste pretraživali ...',
    'error_message' => 'Opcije nije moguće učitati. Pokušajte ponovo.',
    'no_options_message' => 'Nema dostupnih opcija.',
    'required_description' => 'Izaberite opciju.',
    'search_label' => 'Pretraga',
  ),
  'tags_input' => 
  array (
    'placeholder' => 'Nova oznaka',
    'actions' => 
    array (
      'delete' => 
      array (
        'label' => 'Izbriši',
      ),
    ),
    'tag_added' => 'Dodato: :tag',
    'tag_removed' => 'Uklonjeno: :tag',
  ),
  'text_input' => 
  array (
    'actions' => 
    array (
      'hide_password' => 
      array (
        'label' => 'Sakrij šifru',
      ),
      'show_password' => 
      array (
        'label' => 'Prikaži šifru',
      ),
      'copy' => 
      array (
        'label' => 'Kopiraj',
        'message' => 'Kopirano',
      ),
    ),
  ),
  'toggle_buttons' => 
  array (
    'boolean' => 
    array (
      'true' => 'Da',
      'false' => 'Ne',
    ),
    'required_description' => 'Izaberite bar jednu opciju.',
  ),
  'wizard' => 
  array (
    'actions' => 
    array (
      'previous_step' => 
      array (
        'label' => 'Nazad',
      ),
      'next_step' => 
      array (
        'label' => 'Dalje',
      ),
    ),
  ),
  'color_picker' => 
  array (
    'panel_label' => 'Birač boje',
  ),
  'date_time_picker' => 
  array (
    'month_select' => 
    array (
      'label' => 'Mesec',
    ),
    'year_input' => 
    array (
      'label' => 'Godina',
    ),
    'hour_input' => 
    array (
      'label' => 'Sat',
    ),
    'minute_input' => 
    array (
      'label' => 'Minut',
    ),
    'second_input' => 
    array (
      'label' => 'Sekunda',
    ),
  ),
  'modal_table_select' => 
  array (
    'actions' => 
    array (
      'select' => 
      array (
        'label' => 'Izbornik',
        'actions' => 
        array (
          'select' => 
          array (
            'label' => 'Izbornik',
          ),
        ),
      ),
    ),
  ),
);
