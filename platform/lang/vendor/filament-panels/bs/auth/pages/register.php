<?php

return array (
  'title' => 'Register',
  'heading' => 'Sign up',
  'actions' => 
  array (
    'login' => 
    array (
      'before' => 'or',
      'label' => 'sign in to your account',
    ),
  ),
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'Email address',
    ),
    'name' => 
    array (
      'label' => 'Name',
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
      'register' => 
      array (
        'label' => 'Sign up',
      ),
    ),
  ),
  'notifications' => 
  array (
    'throttled' => 
    array (
      'title' => 'Too many registration attempts',
      'body' => 'Please try again in :seconds seconds.',
    ),
  ),
);
