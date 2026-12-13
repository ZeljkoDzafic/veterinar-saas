<?php

return array (
  'label' => 'Turn off',
  'modal' => 
  array (
    'heading' => 'Disable email verification codes',
    'description' => 'Are you sure you want to stop receiving email verification codes? Disabling this will remove an extra layer of security from your account.',
    'form' => 
    array (
      'code' => 
      array (
        'label' => 'Enter the 6-digit code we sent you by email',
        'validation_attribute' => 'code',
        'actions' => 
        array (
          'resend' => 
          array (
            'label' => 'Send a new code by email',
            'notifications' => 
            array (
              'resent' => 
              array (
                'title' => 'We\'ve sent you a new code by email',
              ),
              'throttled' => 
              array (
                'title' => 'Too many resend attempts. Please wait before requesting another code.',
              ),
            ),
          ),
        ),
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
        'label' => 'Disable email verification codes',
      ),
    ),
  ),
  'notifications' => 
  array (
    'disabled' => 
    array (
      'title' => 'Email verification codes have been disabled',
    ),
  ),
);
