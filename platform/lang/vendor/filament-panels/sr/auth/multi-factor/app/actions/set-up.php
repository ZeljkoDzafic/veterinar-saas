<?php

return array (
  'label' => 'Postavka',
  'modal' => 
  array (
    'heading' => 'Postavka aplikacije za autentifikaciju',
    'description' => 'Neophodna je aplikacija za autentifikaciju poput Google Authenticator (<x-filament::link href="https://itunes.apple.com/us/app/google-authenticator/id388497605" target="_blank">iOS</x-filament::link>, <x-filament::link href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank">Android</x-filament::link>) da biste nastavili.',
    'content' => 
    array (
      'qr_code' => 
      array (
        'instruction' => 'Skenirajte QR kod pomoću aplikacije za autentifikaciju:',
        'alt' => 'QR za autentifikaciju',
      ),
      'text_code' => 
      array (
        'instruction' => 'Ili ručno unesite ovaj kod:',
        'messages' => 
        array (
          'copied' => 'Kopirano',
        ),
      ),
      'recovery_codes' => 
      array (
        'instruction' => 'Čuvajte ove kodove za oporavak na bezbednom mestu. Oni će biti prikazani samo jednom, ali će biti neophodni ako izgubite pristup aplikaciji za autentifikaciju:',
      ),
    ),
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
        'below_content' => 'Potrebno je uneti kod od 6 cifara iz aplikacije za autentifikaciju svaki put kad se prijavljujete ili izvršavate osetljive akcije.',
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
        'label' => 'Omogući aplikaciju za autentifikaciju',
      ),
    ),
  ),
  'notifications' => 
  array (
    'enabled' => 
    array (
      'title' => 'Aplikacije za autentifikaciju je omogućena',
    ),
  ),
);
