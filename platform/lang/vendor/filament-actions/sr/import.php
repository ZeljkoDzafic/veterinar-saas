<?php

return array (
  'label' => 'Importujte :label',
  'modal' => 
  array (
    'heading' => 'Importujte :label',
    'form' => 
    array (
      'file' => 
      array (
        'label' => 'Fajl',
        'placeholder' => 'Priložite CSV fajl',
        'rules' => 
        array (
          'duplicate_columns' => '{0} Fajl ne smije sadržavati više od jednog praznog zaglavlja kolone.|{1,*} Fajl ne smije sadržavati duplicirana zaglavlja kolona: :columns.',
        ),
      ),
      'columns' => 
      array (
        'label' => 'Kolone',
        'placeholder' => 'Odaberite kolonu',
      ),
    ),
    'actions' => 
    array (
      'download_example' => 
      array (
        'label' => 'Preuzmite primjer CSV fajla',
      ),
      'import' => 
      array (
        'label' => 'Importujte',
      ),
    ),
  ),
  'notifications' => 
  array (
    'completed' => 
    array (
      'title' => 'Import završen',
      'actions' => 
      array (
        'download_failed_rows_csv' => 
        array (
          'label' => 'Preuzmite informacije o neuspješnom redu|Preuzmite informacije o neuspješnim redovima',
        ),
      ),
    ),
    'max_rows' => 
    array (
      'title' => 'Učitani CSV fajl je prevelik',
      'body' => 'Ne možete importovati više od 1 reda odjednom.|Ne možete uvesti više od :count redova odjednom.',
    ),
    'started' => 
    array (
      'title' => 'Import započet',
      'body' => 'Vaš uvoz je započeo i 1 red će se obrađivati u pozadini.|Vaš uvoz je započeo i :count redova će se obrađivati u pozadini.',
    ),
  ),
  'example_csv' => 
  array (
    'file_name' => ':importer-primjer',
  ),
  'failure_csv' => 
  array (
    'file_name' => 'import-:import_id-:csv_name-neuspješni-redovi',
    'error_header' => 'greška',
    'system_error' => 'Sistemska greška, molimo kontaktirajte podršku.',
    'column_mapping_required_for_new_record' => ':attribute kolona nije povezana s kolonom u fajlu, a potrebna je za kreiranje novih zapisa.',
  ),
);
