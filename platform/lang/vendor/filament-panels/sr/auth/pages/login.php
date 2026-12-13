<?php

return array (
  'title' => 'Login',
  'heading' => 'Prijavite se na svoj račun',
  'actions' => 
  array (
    'register' => 
    array (
      'before' => 'ili',
      'label' => 'napravite nalog',
    ),
    'request_password_reset' => 
    array (
      'label' => 'Zaboravili ste šifru?',
    ),
  ),
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'E-mail adresa',
    ),
    'password' => 
    array (
      'label' => 'Šifra',
    ),
    'remember' => 
    array (
      'label' => 'Zapamti me',
    ),
    'actions' => 
    array (
      'authenticate' => 
      array (
        'label' => 'Prijavite se',
      ),
    ),
  ),
  'messages' => 
  array (
    'failed' => 'Vaša kombinacija se ne poklapa sa našom evidencijom.',
  ),
  'notifications' => 
  array (
    'throttled' => 
    array (
      'title' => 'Previše pokušaja prijave. Pokušajte ponovo za :seconds sekundi.',
      'body' => 'Pokušajte ponovo za :seconds sekundi.',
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
);
