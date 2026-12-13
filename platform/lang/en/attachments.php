<?php

return [
    'title' => 'Attachments',
    'add' => 'Add attachment',
    'type' => 'Kind',
    'types' => [
        'report' => 'Report',
        'lab_result' => 'Lab result',
        'certificate' => 'Certificate',
        'consent_form' => 'Consent form',
        'prescription' => 'Prescription',
        'image' => 'Image',
        'other' => 'Other',
    ],
    'visibility' => 'Visibility',
    'visibilities' => [
        'private' => 'Staff only (private)',
        'owner' => 'Owner can see it',
        'organization' => 'Whole practice',
    ],
    'visibility_help' => 'The owner sees the attachment in the portal only if you pick "Owner can see it".',
    'file' => 'File',
    'file_help' => 'PDF, JPEG or PNG, up to 10 MB.',
    'size' => 'Size',
    'by' => 'Added by',
    'added' => 'Added',
    'download' => 'Download',
    'errors' => [
        'type' => 'Only PDF, JPEG and PNG are allowed.',
        'size' => 'The file is larger than 10 MB.',
        'empty' => 'The file is empty or was not received.',
        'kind' => 'Unknown attachment kind.',
        'visibility' => 'Unknown visibility.',
    ],
];
