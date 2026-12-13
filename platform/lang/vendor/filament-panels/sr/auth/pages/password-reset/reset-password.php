<?php

return array (
  'title' => 'Resetujte lozinku',
  'heading' => 'Resetujte lozinku',
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'Adresa e-pošte',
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
      'reset' => 
      array (
        'label' => 'Resetujte lozinku',
      ),
    ),
  ),
  'notifications' => 
  array (
    'throttled' => 
    array (
      'title' => 'Previše pokušaja resetovanja',
      'body' => 'Pokušajte ponovo za :seconds s.',
    ),
  ),
);
