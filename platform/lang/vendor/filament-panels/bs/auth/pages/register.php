<?php

return array (
  'title' => 'Registracija',
  'heading' => 'Registrujte se',
  'actions' => 
  array (
    'login' => 
    array (
      'before' => 'ili',
      'label' => 'prijavite se na svoj nalog',
    ),
  ),
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'Adresa e-pošte',
    ),
    'name' => 
    array (
      'label' => 'Ime',
    ),
    'password' => 
    array (
      'label' => 'Šifra',
      'validation_attribute' => 'šifra',
    ),
    'password_confirmation' => 
    array (
      'label' => 'Potvrdite šifru',
    ),
    'actions' => 
    array (
      'register' => 
      array (
        'label' => 'Registrujte se',
      ),
    ),
  ),
  'notifications' => 
  array (
    'throttled' => 
    array (
      'title' => 'Previše pokušaja registracije',
      'body' => 'Pokušajte ponovo za :seconds sekundi.',
    ),
  ),
);
