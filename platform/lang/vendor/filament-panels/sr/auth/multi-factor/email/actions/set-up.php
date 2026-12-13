<?php

return array (
  'label' => 'Postavka',
  'modal' => 
  array (
    'heading' => 'Postavka verifikacionih kodova e-pošte',
    'description' => 'Moraćete da unosite kod od 6 cifara poslat na vašu e-poštu svaki put kad se prijavljujete ili izvršavate osetljive akcije. Proverite vašu e-poštu za kod od 6 cifara da biste završili postavku.',
    'form' => 
    array (
      'code' => 
      array (
        'label' => 'Unesite kod od 6 cifara poslat na vašu e-poštu',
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
                'title' => 'Poslaćemo vam novi kod e-poštom',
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
          'rate_limited' => 'Too many attempts. Please try again later.',
        ),
      ),
    ),
    'actions' => 
    array (
      'submit' => 
      array (
        'label' => 'Omogućite kodove verifikacije e-poštom',
      ),
    ),
  ),
  'notifications' => 
  array (
    'enabled' => 
    array (
      'title' => 'Kodovi verifikacije e-poštom su omogućeni',
    ),
  ),
);
