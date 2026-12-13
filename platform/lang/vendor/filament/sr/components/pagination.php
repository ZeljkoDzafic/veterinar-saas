<?php

return array (
  'label' => 'Navigacija po stranicama',
  'overview' => '{1} Prikazuje 1 rezultat|[2,*]Prikazivanje :first od :last od ukupno :total rezultata',
  'fields' => 
  array (
    'records_per_page' => 
    array (
      'label' => 'po stranici',
      'options' => 
      array (
        'all' => 'Svi',
      ),
    ),
  ),
  'actions' => 
  array (
    'first' => 
    array (
      'label' => 'Prva',
    ),
    'go_to_page' => 
    array (
      'label' => 'Idite na stranicu :page',
    ),
    'last' => 
    array (
      'label' => 'Zadnja',
    ),
    'next' => 
    array (
      'label' => 'Dalje',
    ),
    'previous' => 
    array (
      'label' => 'Nazad',
    ),
  ),
);
