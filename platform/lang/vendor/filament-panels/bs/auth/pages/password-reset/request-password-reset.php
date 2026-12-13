<?php

return array (
  'title' => 'Reset your password',
  'heading' => 'Forgot password?',
  'actions' => 
  array (
    'login' => 
    array (
      'label' => 'back to login',
    ),
  ),
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'Email address',
    ),
    'actions' => 
    array (
      'request' => 
      array (
        'label' => 'Send email',
      ),
    ),
  ),
  'notifications' => 
  array (
    'sent' => 
    array (
      'body' => 'If your account doesn\'t exist, you will not receive the email.',
    ),
    'throttled' => 
    array (
      'title' => 'Too many requests',
      'body' => 'Please try again in :seconds seconds.',
    ),
  ),
);
