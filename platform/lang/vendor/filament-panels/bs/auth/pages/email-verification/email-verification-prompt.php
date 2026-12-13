<?php

return array (
  'title' => 'Verify your email address',
  'heading' => 'Verify your email address',
  'actions' => 
  array (
    'resend_notification' => 
    array (
      'label' => 'Resend it',
    ),
  ),
  'messages' => 
  array (
    'notification_not_received' => 'Not received the email we sent?',
    'notification_sent' => 'We\'ve sent an email to :email containing instructions on how to verify your email address.',
  ),
  'notifications' => 
  array (
    'notification_resent' => 
    array (
      'title' => 'We\'ve resent the email.',
    ),
    'notification_resend_throttled' => 
    array (
      'title' => 'Too many resend attempts',
      'body' => 'Please try again in :seconds seconds.',
    ),
  ),
);
