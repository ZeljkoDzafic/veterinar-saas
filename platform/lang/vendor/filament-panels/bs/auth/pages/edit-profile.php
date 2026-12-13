<?php

return array (
  'label' => 'Profile',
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
      'label' => 'New password',
      'validation_attribute' => 'password',
    ),
    'password_confirmation' => 
    array (
      'label' => 'Confirm new password',
      'validation_attribute' => 'password confirmation',
    ),
    'current_password' => 
    array (
      'label' => 'Current password',
      'below_content' => 'For security, please confirm your password to continue.',
      'validation_attribute' => 'current password',
    ),
    'actions' => 
    array (
      'save' => 
      array (
        'label' => 'Save changes',
      ),
    ),
  ),
  'multi_factor_authentication' => 
  array (
    'label' => 'Two-factor authentication (2FA)',
  ),
  'notifications' => 
  array (
    'email_change_verification_sent' => 
    array (
      'title' => 'Email address change request sent',
      'body' => 'A request to change your email address has been sent to :email. Please check your email to verify the change.',
    ),
    'saved' => 
    array (
      'title' => 'Saved',
    ),
    'throttled' => 
    array (
      'title' => 'Too many requests. Please try again in :seconds seconds.',
      'body' => 'Please try again in :seconds seconds.',
    ),
  ),
  'actions' => 
  array (
    'cancel' => 
    array (
      'label' => 'Cancel',
    ),
  ),
);
