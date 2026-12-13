<?php

return array (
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
  'notifications' => 
  array (
    'throttled' => 
    array (
      'title' => 'Previše pokušaja prijave. Pokušajte ponovo za :seconds sekundi.',
      'body' => 'Please try again in :seconds seconds.',
    ),
  ),
  'actions' => 
  array (
    'register' => 
    array (
      'before' => 'or',
      'label' => 'sign up for an account',
    ),
    'request_password_reset' => 
    array (
      'label' => 'Forgot password?',
    ),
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
