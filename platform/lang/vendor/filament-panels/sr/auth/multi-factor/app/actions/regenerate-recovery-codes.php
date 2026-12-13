<?php

return array (
  'label' => 'Ponovo generišite kodove za oporavak',
  'modal' => 
  array (
    'heading' => 'Ponovo generišite kodove za oporavak aplikacije za autentifikaciju',
    'description' => 'Ako izgubite kodove za oporavak, može da ih ponovo generišite ovde. Nakon ove akcije vaši stari kodovi za oporavak biće nevažeći.',
    'form' => 
    array (
      'code' => 
      array (
        'label' => 'Unesite kod od 6 cifara iz aplikacije za autentifikaciju',
        'validation_attribute' => 'kod',
        'messages' => 
        array (
          'invalid' => 'Kod koji ste uneli nije ispravan.',
          'rate_limited' => 'Too many attempts. Please try again later.',
        ),
      ),
      'password' => 
      array (
        'label' => 'Unesite trenutnu lozinku',
        'validation_attribute' => 'lozinka',
      ),
    ),
    'actions' => 
    array (
      'submit' => 
      array (
        'label' => 'Ponovo generišite kodove za oporavak',
      ),
    ),
  ),
  'notifications' => 
  array (
    'regenerated' => 
    array (
      'title' => 'Novi kodovi za oporavak aplikacije za autentifikaciju su generisani',
    ),
  ),
  'show_new_recovery_codes' => 
  array (
    'modal' => 
    array (
      'heading' => 'Novi kodovi za oporavak',
      'description' => 'Čuvajte ove kodove za oporavak na bezbednom mestu. Oni će biti prikazani samo jednom, ali će biti neophodni ako izgubite pristup aplikaciji za autentifikaciju.',
      'actions' => 
      array (
        'submit' => 
        array (
          'label' => 'Zatvori',
        ),
      ),
    ),
  ),
);
