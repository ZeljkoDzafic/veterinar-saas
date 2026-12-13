<?php

return array (
  'label' => 'Eksportujte :label',
  'modal' => 
  array (
    'heading' => 'Exportujte :label',
    'form' => 
    array (
      'columns' => 
      array (
        'label' => 'Kolone',
        'form' => 
        array (
          'is_enabled' => 
          array (
            'label' => ':column kolona aktivna',
          ),
          'label' => 
          array (
            'label' => ':column oznaka',
          ),
        ),
        'actions' => 
        array (
          'select_all' => 
          array (
            'label' => 'Izaberi sve',
          ),
          'deselect_all' => 
          array (
            'label' => 'Poništi izbor svih',
          ),
        ),
      ),
    ),
    'actions' => 
    array (
      'export' => 
      array (
        'label' => 'Eksportujte',
      ),
    ),
  ),
  'notifications' => 
  array (
    'completed' => 
    array (
      'title' => 'Eksport završen',
      'actions' => 
      array (
        'download_csv' => 
        array (
          'label' => 'Preuzmite .csv',
        ),
        'download_xlsx' => 
        array (
          'label' => 'Preuzmite .xlsx',
        ),
      ),
    ),
    'max_rows' => 
    array (
      'title' => 'Eksport je prevelik.',
      'body' => 'Ne možete eksportovati više od 1 reda odjednom.|Ne možete eksportovati više od :count redova odjednom',
    ),
    'started' => 
    array (
      'title' => 'Eksport započet',
      'body' => 'Vaš eksport je započeo i 1 red će se obrađivati u pozadini. Dobit ćete obavijest s linkom za preuzimanje kada bude dovršeno. | Vaš eksport je započeo i :count redova će se obrađivati u pozadini. Dobit ćete obavijest s linkom za preuzimanje kada bude dovršeno.',
    ),
    'no_columns' => 
    array (
      'title' => 'Nijedna kolona nije izabrana',
      'body' => 'Izaberite bar jednu kolonu za izvoz.',
    ),
  ),
  'file_name' => 'eksport-:export_id-:model',
);
