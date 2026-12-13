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
      'saving' => 'Saving change...',
      'saved' => 'Change saved.',
      'failure' => 'The save could not be confirmed. Refresh the page before trying again.',
      'unavailable' => 'This item can no longer be edited.',
    ),
    'icon' => 
    array (
      'boolean' => 
      array (
        'true' => 'Yes',
        'false' => 'No',
      ),
    ),
    'select' => 
    array (
      'loading_message' => 'Loading...',
      'no_options_message' => 'No options available.',
      'no_search_results_message' => 'No options match your search.',
      'placeholder' => 'Select an option',
      'searching_message' => 'Searching...',
      'search_prompt' => 'Start typing to search',
    ),
  ),
  'fields' => 
  array (
    'bulk_select_group' => 
    array (
      'label' => 'Izaberi ili ukloni izbor grupe :title za grupne radnje.',
    ),
    'search' => 
    array (
      'indicator' => 'Pretraga',
      'label' => 'Pretraga',
      'placeholder' => 'Tražite',
    ),
    'bulk_select_page' => 
    array (
      'label' => 'Odaberi/poništi odabir svih stavki za grupne radnje.',
    ),
    'bulk_select_record' => 
    array (
      'label' => 'Odaberi/poništi odabir stavke :key za grupne radnje.',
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
    'group' => 
    array (
      'label' => 'Grupa',
    ),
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
    'open_bulk_actions' => 
    array (
      'label' => 'Otvorene akcije',
    ),
    'column_manager' => 
    array (
      'label' => 'Preklopiti kolone',
    ),
    'reorder_record' => 
    array (
      'label' => 'Reorder item :key',
    ),
    'move_record_up' => 
    array (
      'label' => 'Move :label up',
    ),
    'move_record_down' => 
    array (
      'label' => 'Move :label down',
    ),
    'toggle_record_content' => 
    array (
      'label' => 'Expand/collapse item :key',
    ),
  ),
  'empty' => 
  array (
    'description' => 'Napravite zapis (:model) da biste počeli.',
    'heading' => 'Nije pronađen nijedan zapis',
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
        'empty_option_label' => 'None',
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
    'heading' => 'Columns',
    'position' => 'Position :position of :count.',
    'position_in_group' => 'Position :position of :count in :group.',
    'reordered' => ':column moved to position :position of :count.',
    'reordered_deferred' => ':column moved to position :position of :count. Apply columns to save your changes.',
    'reordered_in_group' => ':column moved to position :position of :count in :group.',
    'reordered_in_group_deferred' => ':column moved to position :position of :count in :group. Apply columns to save your changes.',
    'actions' => 
    array (
      'apply' => 
      array (
        'label' => 'Apply columns',
      ),
      'move_up' => 
      array (
        'label' => 'Move :column up',
      ),
      'move_down' => 
      array (
        'label' => 'Move :column down',
      ),
      'reorder' => 
      array (
        'label' => 'Reorder column',
      ),
      'reset' => 
      array (
        'label' => 'Reset',
      ),
    ),
  ),
  'loading' => 'Loading...',
  'reordering' => 
  array (
    'position' => ':label, position :position of :count.',
    'moved' => ':label moved to position :position of :count.',
  ),
  'result_count' => '{0} No results|{1} :count result|[2,*] :count results',
  'default_model_label' => 'record',
);
