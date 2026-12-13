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
      'label' => 'Nova šifra',
      'validation_attribute' => 'password',
    ),
    'password_confirmation' => 
    array (
      'label' => 'Potvrdite novu šifru',
      'validation_attribute' => 'password confirmation',
    ),
    'actions' => 
    array (
      'save' => 
      array (
        'label' => 'Sačuvaj izmjene',
      ),
    ),
    'current_password' => 
    array (
      'label' => 'Current password',
      'below_content' => 'For security, please confirm your password to continue.',
      'validation_attribute' => 'current password',
    ),
  ),
  'notifications' => 
  array (
    'saved' => 
    array (
      'title' => 'Sačuvano',
    ),
    'email_change_verification_sent' => 
    array (
      'title' => 'Email address change request sent',
      'body' => 'A request to change your email address has been sent to :email. Please check your email to verify the change.',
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
      'label' => 'Otkaži',
    ),
  ),
  'multi_factor_authentication' => 
  array (
    'label' => 'Two-factor authentication (2FA)',
  ),
);
