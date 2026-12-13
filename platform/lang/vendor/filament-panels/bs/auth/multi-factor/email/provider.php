<?php

return array (
  'management_schema' => 
  array (
    'actions' => 
    array (
      'label' => 'Email verification codes',
      'below_content' => 'Receive a temporary code at your email address to verify your identity during login.',
      'messages' => 
      array (
        'enabled' => 'Enabled',
        'disabled' => 'Disabled',
      ),
    ),
  ),
  'login_form' => 
  array (
    'label' => 'Send a code to your email',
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
      ),
    ),
  ),
);
