<?php

return array (
  'label' => 'Profil',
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
      'label' => 'Nova lozinka',
      'validation_attribute' => 'lozinka',
    ),
    'password_confirmation' => 
    array (
      'label' => 'Potvrdite novu lozinku',
      'validation_attribute' => 'potvrda lozinke',
    ),
    'current_password' => 
    array (
      'label' => 'Trenutna lozinka',
      'below_content' => 'Zbog bezbednosti morate da potvrdite lozinku za nastavak.',
      'validation_attribute' => 'trenutna lozinka',
    ),
    'actions' => 
    array (
      'save' => 
      array (
        'label' => 'Sačuvaj izmene',
      ),
    ),
  ),
  'multi_factor_authentication' => 
  array (
    'label' => 'Dvostruka autentifikacija (2FA)',
  ),
  'notifications' => 
  array (
    'email_change_verification_sent' => 
    array (
      'title' => 'Zahtev za izmenu adrese e-pošte je poslat',
      'body' => 'Zahtev za izmenu adrese e-pošte je poslat na :email. Proverite svoju e-poštu kako bi verifikovali promenu.',
    ),
    'saved' => 
    array (
      'title' => 'Sačuvano',
    ),
    'throttled' => 
    array (
      'title' => 'Too many requests. Please try again in :seconds seconds.',
      'body' => 'Please try again in :seconds seconds.',
    ),
  ),
  'actions' => 
  array (
    'cancel' => 
    array (
      'label' => 'Odustani',
    ),
  ),
);
