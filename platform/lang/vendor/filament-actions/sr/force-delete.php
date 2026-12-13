<?php

return array (
  'single' => 
  array (
    'label' => 'Izbrišite zauvijek',
    'modal' => 
    array (
      'heading' => 'Izbrišite :label zauvijek',
      'actions' => 
      array (
        'delete' => 
        array (
          'label' => 'Izbrišite',
        ),
      ),
    ),
    'notifications' => 
    array (
      'deleted' => 
      array (
        'title' => 'Zapis izbrisan',
      ),
    ),
  ),
  'multiple' => 
  array (
    'label' => 'Izabrano izbrišite zauvijek',
    'modal' => 
    array (
      'heading' => 'Zauvijek izbrišite :label ',
      'actions' => 
      array (
        'delete' => 
        array (
          'label' => 'Izbrisati',
        ),
      ),
    ),
    'notifications' => 
    array (
      'deleted' => 
      array (
        'title' => 'Zapisi izbrisani',
      ),
      'deleted_partial' => 
      array (
        'title' => 'Izbrisano :count od :total',
        'missing_authorization_failure_message' => 'Nemate dozvolu da izbrišite :count.',
        'missing_processing_failure_message' => ':count ne može da se izbriše.',
      ),
      'deleted_none' => 
      array (
        'title' => 'Brisanje nije uspelo',
        'missing_authorization_failure_message' => 'Nemate dozvolu da izbrišite :count.',
        'missing_processing_failure_message' => ':count ne može da se izbriše.',
      ),
    ),
  ),
);
