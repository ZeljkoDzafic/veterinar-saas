<?php

return [
    'staff' => [
        'title' => 'Livestock: withdrawal periods and samples',
        'description' => 'Withdrawal periods that end soon and samples that need attention.',
        'withdrawals' => 'Withdrawal periods ending (7 days)',
        'waiting' => 'Samples waiting too long',
        'unreleased' => 'Finished reports not released to the owner',
        'kind' => ['meat' => 'meat', 'milk' => 'milk', 'eggs' => 'eggs'],
        'days_left' => ':n d left',
        'days_waiting' => ':n d',
        'none' => 'None.',
        'disclaimer' => 'A helper for staff: the veterinarian enters and confirms the withdrawal period; this is not legal advice or a confirmation of the deadline.',
    ],
];
