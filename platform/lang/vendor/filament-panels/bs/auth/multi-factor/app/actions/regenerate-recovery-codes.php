<?php

return array (
  'label' => 'Regenerate recovery codes',
  'modal' => 
  array (
    'heading' => 'Regenerate authenticator app recovery codes',
    'description' => 'If you lose your recovery codes, you can regenerate them here. Your old recovery codes will be invalidated immediately.',
    'form' => 
    array (
      'code' => 
      array (
        'label' => 'Enter the 6-digit code from the authenticator app',
        'validation_attribute' => 'code',
        'messages' => 
        array (
          'invalid' => 'The code you entered is invalid.',
          'rate_limited' => 'Too many attempts. Please try again later.',
        ),
      ),
      'password' => 
      array (
        'label' => 'Enter your current password',
        'validation_attribute' => 'password',
      ),
    ),
    'actions' => 
    array (
      'submit' => 
      array (
        'label' => 'Regenerate recovery codes',
      ),
    ),
  ),
  'notifications' => 
  array (
    'regenerated' => 
    array (
      'title' => 'New authenticator app recovery codes have been generated',
    ),
  ),
  'show_new_recovery_codes' => 
  array (
    'modal' => 
    array (
      'heading' => 'New recovery codes',
      'description' => 'Please save the following recovery codes in a safe place. They will only be shown once, but you\'ll need them if you lose access to your authenticator app:',
      'actions' => 
      array (
        'submit' => 
        array (
          'label' => 'Close',
        ),
      ),
    ),
  ),
);
