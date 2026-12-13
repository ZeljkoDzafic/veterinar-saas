<?php

return array (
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
  'notifications' => 
  array (
    'throttled' => 
    array (
      'body' => 'Pokušajte ponovo za :seconds sekundi.',
      'title' => 'Previše pokušaja prijave. Pokušajte ponovo za :seconds sekundi.',
    ),
  ),
  'title' => 'Login',
  'heading' => 'Prijavite se na svoj račun',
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
  'multi_factor' => 
  array (
    'heading' => 'Verify your identity',
    'subheading' => 'To continue signing in, you need to verify your identity.',
    'form' => 
    array (
      'provider' => 
      array (
        'label' => 'How would you like to verify?',
      ),
      'actions' => 
      array (
        'authenticate' => 
        array (
          'label' => 'Confirm sign in',
        ),
      ),
    ),
  ),
);
