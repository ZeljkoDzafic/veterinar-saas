<?php

return array (
  'title' => 'Ponovno postavljanje šifre',
  'heading' => 'Zaboravili ste šifru?',
  'actions' => 
  array (
    'login' => 
    array (
      'label' => 'nazad na prijavu',
    ),
  ),
  'form' => 
  array (
    'email' => 
    array (
      'label' => 'Adresa e-pošte',
    ),
    'actions' => 
    array (
      'request' => 
      array (
        'label' => 'Pošalji poruku',
      ),
    ),
  ),
  'notifications' => 
  array (
    'sent' => 
    array (
      'body' => 'Ako nalog ne postoji, poruku nećete dobiti.',
    ),
    'throttled' => 
    array (
      'title' => 'Previše zahtjeva',
      'body' => 'Pokušajte ponovo za :seconds sekundi.',
    ),
  ),
);
