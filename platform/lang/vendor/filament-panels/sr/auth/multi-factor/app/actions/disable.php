<?php

return array (
  'label' => 'Isključi',
  'modal' => 
  array (
    'heading' => 'Isključivanje aplikacije za autentifikaciju',
    'description' => 'Da li ste sigurni da želite da isključite aplikaciju za autentifikaciju? Isključivanje će ukloniti dodatni nivo zaštite vašeg naloga.',
    'form' => 
    array (
      'password' => 
      array (
        'label' => 'Trenutna lozinka',
        'validation_attribute' => 'trenutna lozinka',
      ),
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
          'rate_limited' => 'Too many attempts. Please try again later.',
        ),
      ),
      'recovery_code' => 
      array (
        'label' => 'Ili unesite kod za oporavak',
        'validation_attribute' => 'kod za oporavak',
        'messages' => 
        array (
          'invalid' => 'Kod za oporavak koji ste uneli nije ispravan.',
          'rate_limited' => 'Too many attempts. Please try again later.',
        ),
      ),
    ),
    'actions' => 
    array (
      'submit' => 
      array (
        'label' => 'Isključi aplikaciju za autentifikaciju',
      ),
    ),
  ),
  'notifications' => 
  array (
    'disabled' => 
    array (
      'title' => 'Aplikacija za autentifikaciju je isključena',
    ),
  ),
);
