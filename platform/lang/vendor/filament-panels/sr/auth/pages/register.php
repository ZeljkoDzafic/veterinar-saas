<?php

return array (
  'title' => 'Registracija',
  'heading' => 'Registracija',
  'actions' => 
  array (
    'login' => 
    array (
      'before' => 'ili',
      'label' => 'se prijavite na postojeći nalog',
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
      'label' => 'Lozinka',
      'validation_attribute' => 'lozinka',
    ),
    'password_confirmation' => 
    array (
      'label' => 'Potvrdite lozinku',
    ),
    'actions' => 
    array (
      'register' => 
      array (
        'label' => 'Registruj se',
      ),
    ),
  ),
  'notifications' => 
  array (
    'throttled' => 
    array (
      'title' => 'Previše pokušaja registracije',
      'body' => 'Pokušajte ponovo za :seconds s.',
    ),
  ),
);
