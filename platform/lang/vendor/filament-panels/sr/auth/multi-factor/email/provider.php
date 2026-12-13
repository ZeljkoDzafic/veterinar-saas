<?php

return array (
  'management_schema' => 
  array (
    'actions' => 
    array (
      'label' => 'Kodovi za verifikaciju e-poštom',
      'below_content' => 'Primi privremeni kod na vašu adresu e-pošte da biste verifikovali identitet pri prijavi.',
      'messages' => 
      array (
        'enabled' => 'Uključeno',
        'disabled' => 'Isključeno',
      ),
    ),
  ),
  'login_form' => 
  array (
    'label' => 'Pošaljite kod na vašu adresu e-pošte',
    'code' => 
    array (
      'label' => 'Unesite kod od 6 cifara poslat na vašu adresu e-pošte',
      'validation_attribute' => 'kod',
      'actions' => 
      array (
        'resend' => 
        array (
          'label' => 'Pošaljite novi kod e-poštom',
          'notifications' => 
          array (
            'resent' => 
            array (
              'title' => 'Poslali smo vam novi kod e-poštom',
            ),
            'throttled' => 
            array (
              'title' => 'Previše pokušaja. Molim sačekajte pre nego ponovo zatražite kod.',
            ),
          ),
        ),
      ),
      'messages' => 
      array (
        'invalid' => 'Kod koji ste uneli nije ispravan.',
      ),
    ),
  ),
);
