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
        'title' => 'Restored :count of :total',
        'missing_authorization_failure_message' => 'You don\'t have permission to restore :count.',
        'missing_processing_failure_message' => ':count could not be restored.',
      ),
      'restored_none' => 
      array (
        'title' => 'Failed to restore',
        'missing_authorization_failure_message' => 'You don\'t have permission to restore :count.',
        'missing_processing_failure_message' => ':count could not be restored.',
      ),
    ),
  ),
);
