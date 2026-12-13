<?php

return array (
  'label' => 'Set up',
  'modal' => 
  array (
    'heading' => 'Set up email verification codes',
    'description' => 'You\'ll need to enter the 6-digit code we send you by email each time you sign in or perform sensitive actions. Check your email for a 6-digit code to complete the setup.',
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
        'label' => 'Enable email verification codes',
      ),
    ),
  ),
  'notifications' => 
  array (
    'enabled' => 
    array (
      'title' => 'Email verification codes have been enabled',
    ),
  ),
);
