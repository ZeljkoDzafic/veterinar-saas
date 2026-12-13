<?php

return array (
  'title' => 'Reset your password',
  'heading' => 'Reset your password',
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'Email address',
    ),
    'password' => 
    array (
      'label' => 'Password',
      'validation_attribute' => 'password',
    ),
    'password_confirmation' => 
    array (
      'label' => 'Confirm password',
    ),
    'actions' => 
    array (
      'reset' => 
      array (
        'label' => 'Reset password',
      ),
    ),
  ),
  'notifications' => 
  array (
    'throttled' => 
    array (
      'title' => 'Too many reset attempts',
      'body' => 'Please try again in :seconds seconds.',
    ),
  ),
);
