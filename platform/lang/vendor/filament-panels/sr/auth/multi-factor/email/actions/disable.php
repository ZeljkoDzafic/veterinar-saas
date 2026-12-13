<?php

return array (
  'label' => 'Isključi',
  'modal' => 
  array (
    'heading' => 'Isključivanje kodove za verifikaciju e-poštom',
    'description' => 'Da li ste sigurni da želite da prestanete da dobijate verifikacione kodove e-poštom? Isključivanje će ukloniti dodatni nivo zaštite vašeg naloga.',
    'form' => 
    array (
      'code' => 
      array (
        'label' => 'Unesite kod od 6 cifara poslat na vašu e-poštu',
        'validation_attribute' => 'kod',
        'actions' => 
        array (
          'resend' => 
          array (
            'label' => 'Pošaljite novi kod e-poštom',
            'notifications' => 
            array (
              'resent' => 
              array (
                'title' => 'Poslali smo vam novi kod e-poštom',
              ),
              'throttled' => 
              array (
                'title' => 'Previše pokušaja. Molim sačekajte pre nego ponovo zatražite kod.',
              ),
            ),
          ),
        ),
        'messages' => 
        array (
          'invalid' => 'Kod koji ste uneli nije ispravan.',
          'rate_limited' => 'Too many attempts. Please try again later.',
        ),
      ),
    ),
    'actions' => 
    array (
      'submit' => 
      array (
        'label' => 'Isključivanje kodove verifikacije e-poštom',
      ),
    ),
  ),
  'notifications' => 
  array (
    'disabled' => 
    array (
      'title' => 'Slanje kodova verifikacije e-poštom je isključeno',
    ),
  ),
);
