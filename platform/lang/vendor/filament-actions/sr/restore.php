<?php

return array (
  'single' => 
  array (
    'label' => 'Povrati',
    'modal' => 
    array (
      'heading' => 'Povrati :label',
      'actions' => 
      array (
        'restore' => 
        array (
          'label' => 'Povrati',
        ),
      ),
    ),
    'notifications' => 
    array (
      'restored' => 
      array (
        'title' => 'Zapis vraćen',
      ),
    ),
  ),
  'multiple' => 
  array (
    'label' => 'Izabrani vratiti',
    'modal' => 
    array (
      'heading' => 'Povrati :label',
      'actions' => 
      array (
        'restore' => 
        array (
          'label' => 'Povratiti',
        ),
      ),
    ),
    'notifications' => 
    array (
      'restored' => 
      array (
        'title' => 'Zapisi vraćen',
      ),
      'restored_partial' => 
      array (
        'title' => 'Povraćeno :count od :total',
        'missing_authorization_failure_message' => 'Nemate dozvolu da povratite :count.',
        'missing_processing_failure_message' => ':count ne može da se povrati.',
      ),
      'restored_none' => 
      array (
        'title' => 'Vraćanje nije uspelo',
        'missing_authorization_failure_message' => 'Nemate dozvolu da povratite :count.',
        'missing_processing_failure_message' => ':count ne može da se povrati.',
      ),
    ),
  ),
);
