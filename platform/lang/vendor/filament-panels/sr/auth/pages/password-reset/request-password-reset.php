<?php

return array (
  'title' => 'Resetujte lozinku',
  'heading' => 'Zaboravili ste lozinku?',
  'actions' => 
  array (
    'login' => 
    array (
      'label' => 'nazad na prijavu',
    ),
  ),
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'Adresa e-pošte',
    ),
    'actions' => 
    array (
      'request' => 
      array (
        'label' => 'Pošalji poruku',
      ),
    ),
  ),
  'notifications' => 
  array (
    'sent' => 
    array (
      'body' => 'Ako vaš nalog ne postoji nećete dobiti poruku e-poštom.',
    ),
    'throttled' => 
    array (
      'title' => 'Previše slanja',
      'body' => 'Pokušajte ponovo za :seconds s.',
    ),
  ),
);
