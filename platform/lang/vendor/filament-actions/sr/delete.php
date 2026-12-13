<?php

return array (
  'single' => 
  array (
    'label' => 'Izbrišite',
    'modal' => 
    array (
      'heading' => 'Brisanje :label',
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
        'title' => 'Izbrisano',
      ),
    ),
  ),
  'multiple' => 
  array (
    'label' => 'Izbrišite izabrano',
    'modal' => 
    array (
      'heading' => 'Izbrišite izabrani :label ',
      'actions' => 
      array (
        'delete' => 
        array (
          'label' => 'Izbrišite izabrani',
        ),
      ),
    ),
    'notifications' => 
    array (
      'deleted' => 
      array (
        'title' => 'Izbrisano',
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
