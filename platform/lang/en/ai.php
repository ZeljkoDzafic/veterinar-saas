<?php

return [
    'draft' => [
        'title' => 'AI note draft (experimental)',
        'warning' => 'The AI only tidies text you dictated yourself. It does not diagnose and does not recommend treatment or doses. The draft is not part of the record until you review, edit if needed and confirm it. Do not enter names or contact details.',
        'dictation' => 'Dictation or text',
        'dictation_help' => 'Personal data (phone, e-mail, long ID numbers) is removed before sending, but please do not enter it.',
        'target' => 'Insert into field',
        'target_subjective' => 'Subjective (S)',
        'target_objective' => 'Objective (O)',
        'target_plan' => 'Plan (P)',
        'generate' => 'Generate draft',
        'draft' => 'Draft (not part of the record)',
        'draft_help' => 'Review and edit. Anything not in your dictation must not be in the draft; "[nejasno]" marks a place you must complete.',
        'accept' => 'Confirm and insert into record',
        'accept_confirm' => 'The text enters the form only after your confirmation. You still have to save and sign the record yourself.',
        'discard' => 'Discard draft',
        'disabled' => 'AI draft is not enabled.',
        'failed' => 'The draft could not be created or was rejected because it contained content you did not dictate. Write the note manually.',
        'invalid_input' => 'The text is empty or too long.',
        'rate_limited_minute' => 'Too many requests in a short time. Try again in a minute or write the note by hand.',
        'rate_limited_daily' => 'The daily AI draft limit for this practice has been used up. Write the note by hand or try tomorrow.',
    ],
];
