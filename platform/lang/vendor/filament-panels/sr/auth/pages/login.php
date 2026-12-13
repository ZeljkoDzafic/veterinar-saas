<?php

return array (
  'title' => 'Prijava',
  'heading' => 'Prijava',
  'actions' => 
  array (
    'register' => 
    array (
      'before' => 'ili',
      'label' => 'se registruj',
    ),
    'request_password_reset' => 
    array (
      'label' => 'Zaboravili ste lozinku?',
    ),
  ),
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'Adresa e-pošte',
    ),
    'password' => 
    array (
      'label' => 'Lozinka',
    ),
    'remember' => 
    array (
      'label' => 'Zapamti me',
    ),
    'actions' => 
    array (
      'authenticate' => 
      array (
        'label' => 'Prijavi se',
      ),
    ),
  ),
  'multi_factor' => 
  array (
    'heading' => 'Potvrdi svoj identitet',
    'subheading' => 'Kako bi nastavili sa prijavom potrebno je da potvrdite svoj identitet.',
    'form' => 
    array (
      'provider' => 
      array (
        'label' => 'Kako želite da potvrdite svoj identitet?',
      ),
      'actions' => 
      array (
        'authenticate' => 
        array (
          'label' => 'Potvrdi prijavu',
        ),
      ),
    ),
  ),
  'messages' => 
  array (
    'failed' => 'Dati akreditivi ne odgovaraju našim zapisima.',
  ),
  'notifications' => 
  array (
    'throttled' => 
    array (
      'title' => 'Previše pokušaja prijave',
      'body' => 'Pokušajte ponovo za :seconds s.',
    ),
  ),
);
