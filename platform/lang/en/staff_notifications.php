<?php

return [
    'request' => [
        'subject' => 'New appointment request',
        'line' => 'A new appointment request arrived: :service, :when (source: :source).',
        'action' => 'Review and confirm it in the panel: :url',
    ],
    'source' => [
        'portal' => 'owner portal',
        'public' => 'public booking form',
    ],
    'nav_badge' => 'Appointment requests waiting',
];
