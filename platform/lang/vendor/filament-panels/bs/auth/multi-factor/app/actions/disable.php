<?php

return array (
  'label' => 'Turn off',
  'modal' => 
  array (
    'heading' => 'Disable authenticator app',
    'description' => 'Are you sure you want to stop using the authenticator app? Disabling this will remove an extra layer of security from your account.',
    'form' => 
    array (
      'password' => 
      array (
        'label' => 'Current password',
        'validation_attribute' => 'current password',
      ),
      'code' => 
      array (
        'label' => 'Enter the 6-digit code from the authenticator app',
        'validation_attribute' => 'code',
        'actions' => 
        array (
          'use_recovery_code' => 
          array (
            'label' => 'Use a recovery code instead',
          ),
        ),
        'messages' => 
        array (
          'invalid' => 'The code you entered is invalid.',
          'rate_limited' => 'Too many attempts. Please try again later.',
        ),
      ),
      'recovery_code' => 
      array (
        'label' => 'Or, enter a recovery code',
        'validation_attribute' => 'recovery code',
        'messages' => 
        array (
          'invalid' => 'The recovery code you entered is invalid.',
          'rate_limited' => 'Too many attempts. Please try again later.',
        ),
      ),
    ),
    'actions' => 
    array (
      'submit' => 
      array (
        'label' => 'Disable authenticator app',
      ),
    ),
  ),
  'notifications' => 
  array (
    'disabled' => 
    array (
      'title' => 'Authenticator app has been disabled',
    ),
  ),
);
