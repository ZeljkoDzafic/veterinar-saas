<?php

return array (
  'column_toggle' => 
  array (
    'heading' => 'Kolone',
  ),
  'columns' => 
  array (
    'actions' => 
    array (
      'label' => 'Radnja|Radnje',
    ),
    'text' => 
    array (
      'actions' => 
      array (
        'collapse_list' => 'Prikaži :count manje',
        'expand_list' => 'Prikaži još :count',
      ),
      'more_list_items' => 'i :count više',
    ),
    'editable' => 
    array (
      'saving' => 'Čuvanje izmene...',
      'saved' => 'Izmena je sačuvana.',
      'failure' => 'Čuvanje nije potvrđeno. Osvežite stranicu pre nego što pokušate ponovo.',
      'unavailable' => 'Ova stavka se više ne može uređivati.',
    ),
    'icon' => 
    array (
      'boolean' => 
      array (
        'true' => 'Da',
        'false' => 'Ne',
      ),
    ),
    'select' => 
    array (
      'loading_message' => 'Učitavanje...',
      'no_options_message' => 'Nema dostupnih opcija.',
      'no_search_results_message' => 'Nijedna opcija ne se podudara.',
      'placeholder' => 'Izaberite opciju',
      'searching_message' => 'Pretraga...',
      'search_prompt' => 'Započnite unos za pretragu...',
    ),
  ),
  'fields' => 
  array (
    'bulk_select_page' => 
    array (
      'label' => 'Odaberi/poništi odabir svih stavki za grupne radnje.',
    ),
    'bulk_select_record' => 
    array (
      'label' => 'Odaberi/poništi odabir stavke :key za grupne radnje.',
    ),
    'bulk_select_group' => 
    array (
      'label' => 'Izaberi ili ukloni izbor grupe :title za grupne radnje.',
    ),
    'search' => 
    array (
      'label' => 'Pretraga',
      'placeholder' => 'Tražite',
      'indicator' => 'Pretraga',
    ),
  ),
  'summary' => 
  array (
    'heading' => 'Sažetak',
    'subheadings' => 
    array (
      'all' => 'Sve: :label',
      'group' => 'Sažetak: :group',
      'page' => 'Ova stranica',
    ),
    'summarizers' => 
    array (
      'average' => 
      array (
        'label' => 'Prosjek',
      ),
      'count' => 
      array (
        'label' => 'Broj',
      ),
      'sum' => 
      array (
        'label' => 'Zbir',
      ),
    ),
  ),
  'actions' => 
  array (
    'disable_reordering' => 
    array (
      'label' => 'Završi preuređivanje zapisa',
    ),
    'enable_reordering' => 
    array (
      'label' => 'Preuredi zapise',
    ),
    'filter' => 
    array (
      'label' => 'Filter',
    ),
    'group' => 
    array (
      'label' => 'Grupa',
    ),
    'open_bulk_actions' => 
    array (
      'label' => 'Otvorene akcije',
    ),
    'toggle_columns' => 
    array (
      'label' => 'Preklopiti kolone',
    ),
    'reorder_record' => 
    array (
      'label' => 'Promeni redosled stavke :key',
    ),
    'move_record_up' => 
    array (
      'label' => 'Pomakni :label gore',
    ),
    'move_record_down' => 
    array (
      'label' => 'Pomakni :label dole',
    ),
    'column_manager' => 
    array (
      'label' => 'Prikaži/sakrij kolone',
    ),
    'toggle_record_content' => 
    array (
      'label' => 'Proširi/skupi stavku :key',
    ),
  ),
  'empty' => 
  array (
    'heading' => 'Nije pronađen nijedan zapis',
    'description' => 'Napravite zapis (:model) da biste počeli.',
  ),
  'filters' => 
  array (
    'actions' => 
    array (
      'apply' => 
      array (
        'label' => 'Primijeni filtere',
      ),
      'remove' => 
      array (
        'label' => 'Skloni filter',
      ),
      'remove_all' => 
      array (
        'label' => 'Skloni svi filteri',
        'tooltip' => 'Skloni svi filteri',
      ),
      'reset' => 
      array (
        'label' => 'Resetujte filtere',
      ),
    ),
    'heading' => 'Filteri',
    'indicator' => 'Aktivne filteri',
    'multi_select' => 
    array (
      'placeholder' => 'Svi',
    ),
    'select' => 
    array (
      'placeholder' => 'Svi',
      'relationship' => 
      array (
        'empty_option_label' => 'Ništa',
      ),
    ),
    'trashed' => 
    array (
      'label' => 'Izbrisani zapisi',
      'only_trashed' => 'Samo izbrisani zapisi',
      'with_trashed' => 'Sa izbrisanim zapisima',
      'without_trashed' => 'Bez izbrisanih zapisa',
    ),
  ),
  'grouping' => 
  array (
    'fields' => 
    array (
      'group' => 
      array (
        'label' => 'Grupiši po',
        'placeholder' => 'Grupiši po',
      ),
      'direction' => 
      array (
        'label' => 'Smjer grupisanja',
        'options' => 
        array (
          'asc' => 'Uzlazno',
          'desc' => 'Silazno',
        ),
      ),
    ),
  ),
  'reorder_indicator' => 'Prevucite i ispustite zapise u red.',
  'selection_indicator' => 
  array (
    'selected_count' => '1 izabran zapis|:count izabrani zapisi',
    'actions' => 
    array (
      'select_all' => 
      array (
        'label' => 'Izaberite sve :count',
      ),
      'deselect_all' => 
      array (
        'label' => 'Poništitite izbor',
      ),
    ),
  ),
  'sorting' => 
  array (
    'fields' => 
    array (
      'column' => 
      array (
        'label' => 'Sortirajte po',
      ),
      'direction' => 
      array (
        'label' => 'Sortirajte po smjeru',
        'options' => 
        array (
          'asc' => 'Uzlazno',
          'desc' => 'Silazno',
        ),
      ),
    ),
  ),
  'column_manager' => 
  array (
    'heading' => 'Kolone',
    'position' => 'Pozicija :position od :count.',
    'position_in_group' => 'Pozicija :position od :count u grupi :group.',
    'reordered' => ':column: nova pozicija :position od :count.',
    'reordered_deferred' => ':column: nova pozicija :position od :count. Primenite kolone da biste sačuvali izmene.',
    'reordered_in_group' => ':column: nova pozicija :position od :count u grupi :group.',
    'reordered_in_group_deferred' => ':column: nova pozicija :position od :count u grupi :group. Primenite kolone da biste sačuvali izmene.',
    'actions' => 
    array (
      'apply' => 
      array (
        'label' => 'Primeni kolone',
      ),
      'move_up' => 
      array (
        'label' => 'Pomakni :column gore',
      ),
      'move_down' => 
      array (
        'label' => 'Pomakni :column dole',
      ),
      'reorder' => 
      array (
        'label' => 'Promeni redosled kolone',
      ),
      'reset' => 
      array (
        'label' => 'Poništi',
      ),
    ),
  ),
  'loading' => 'Učitavanje...',
  'reordering' => 
  array (
    'position' => ':label, pozicija :position od :count.',
    'moved' => ':label: nova pozicija :position od :count.',
  ),
  'result_count' => '{0} Nema rezultata|[1,*] Broj rezultata: :count',
  'default_model_label' => 'zapis',
);
