<?php

return array (
  'management_schema' => 
  array (
    'actions' => 
    array (
      'label' => 'Authenticator app',
      'below_content' => 'Use a secure app to generate a temporary code for login verification.',
      'messages' => 
      array (
        'enabled' => 'Enabled',
        'disabled' => 'Disabled',
      ),
    ),
  ),
  'login_form' => 
  array (
    'label' => 'Use a code from your authenticator app',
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
      ),
    ),
    'recovery_code' => 
    array (
      'label' => 'Or, enter a recovery code',
      'validation_attribute' => 'recovery code',
      'messages' => 
      array (
        'invalid' => 'The recovery code you entered is invalid.',
      ),
    ),
  ),
);
