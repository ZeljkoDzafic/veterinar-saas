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
        'title' => 'Deleted :count of :total',
        'missing_authorization_failure_message' => 'You don\'t have permission to delete :count.',
        'missing_processing_failure_message' => ':count could not be deleted.',
      ),
      'deleted_none' => 
      array (
        'title' => 'Failed to delete',
        'missing_authorization_failure_message' => 'You don\'t have permission to delete :count.',
        'missing_processing_failure_message' => ':count could not be deleted.',
      ),
    ),
  ),
);
