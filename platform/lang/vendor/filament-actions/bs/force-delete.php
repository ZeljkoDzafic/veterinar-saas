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
