<?php

return array (
  'label' => 'Set up',
  'modal' => 
  array (
    'heading' => 'Set up authenticator app',
    'description' => 'You\'ll need an app like Google Authenticator (<x-filament::link href="https://itunes.apple.com/us/app/google-authenticator/id388497605" target="_blank">iOS</x-filament::link>, <x-filament::link href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank">Android</x-filament::link>) to complete this process.',
    'content' => 
    array (
      'qr_code' => 
      array (
        'instruction' => 'Scan this QR code with your authenticator app:',
        'alt' => 'QR code to scan with an authenticator app',
      ),
      'text_code' => 
      array (
        'instruction' => 'Or enter this code manually:',
        'messages' => 
        array (
          'copied' => 'Copied',
        ),
      ),
      'recovery_codes' => 
      array (
        'instruction' => 'Please save the following recovery codes in a safe place. They will only be shown once, but you\'ll need them if you lose access to your authenticator app:',
      ),
    ),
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
        'below_content' => 'You will need to enter the 6-digit code from your authenticator app each time you sign in or perform sensitive actions.',
        'messages' => 
        array (
          'invalid' => 'The code you entered is invalid.',
          'rate_limited' => 'Too many attempts. Please try again later.',
        ),
      ),
    ),
    'actions' => 
    array (
      'submit' => 
      array (
        'label' => 'Enable authenticator app',
      ),
    ),
  ),
  'notifications' => 
  array (
    'enabled' => 
    array (
      'title' => 'Authenticator app has been enabled',
    ),
  ),
);
