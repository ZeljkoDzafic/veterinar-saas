<?php

return array (
  'title' => 'Ponovno postavljanje šifre',
  'heading' => 'Postavite novu šifru',
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'Adresa e-pošte',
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
      'reset' => 
      array (
        'label' => 'Postavi šifru',
      ),
    ),
  ),
  'notifications' => 
  array (
    'throttled' => 
    array (
      'title' => 'Previše pokušaja',
      'body' => 'Pokušajte ponovo za :seconds sekundi.',
    ),
  ),
);
