<?php

return array (
  'management_schema' => 
  array (
    'actions' => 
    array (
      'label' => 'Aplikacija za autentifikaciju',
      'below_content' => 'Koristite sigurnosnu aplikaciju za generisanje privremenog koda za verifikaciju prijave.',
      'messages' => 
      array (
        'enabled' => 'Uključeno',
        'disabled' => 'Isključeno',
      ),
    ),
  ),
  'login_form' => 
  array (
    'label' => 'Unesite kod iz aplikacije za autentifikaciju',
    'code' => 
    array (
      'label' => 'Unesite kod od 6 cifara iz aplikacije za autentifikaciju',
      'validation_attribute' => 'kod',
      'actions' => 
      array (
        'use_recovery_code' => 
        array (
          'label' => 'Koristite kod za oporavak',
        ),
      ),
      'messages' => 
      array (
        'invalid' => 'Kod koji ste uneli nije ispravan.',
      ),
    ),
    'recovery_code' => 
    array (
      'label' => 'Ili unesite kod za oporavak',
      'validation_attribute' => 'kod za oporavak',
      'messages' => 
      array (
        'invalid' => 'Kod za oporavak koji ste uneli nije ispravan.',
      ),
    ),
  ),
);
