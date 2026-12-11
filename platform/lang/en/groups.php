<?php

return [
    'errors' => [
        'needs_transaction' => 'Changing the type or parent organization must go through the group service.',
        'headquarters_has_units' => 'The headquarters has pharmacies or clinics; move or remove them first.',
        'headquarters_no_parent' => 'A headquarters cannot have a parent organization.',
        'unit_needs_headquarters' => 'A pharmacy or clinic must belong to a headquarters (organization of type headquarters).',
        'limit_reached' => 'The group has reached the limit of :limit (:type).',
        'not_current_tenant' => 'The group overview is only available for the current organization.',
        'user_limit_reached' => 'The group has reached its limit of :limit users.',
    ],
    'types' => [
        'standalone' => 'Standalone organization',
        'headquarters' => 'Headquarters',
        'pharmacy' => 'Pharmacy',
        'clinic' => 'Clinic',
    ],
    'fields' => [
        'type' => 'Organization type',
        'type_help' => 'Group: one headquarters, up to :pharmacies pharmacies and up to :clinics clinics.',
        'parent' => 'Parent organization (headquarters)',
    ],
    'overview' => [
        'nav' => 'Group overview',
        'title' => 'Group overview',
        'help' => 'Aggregated figures per pharmacy and clinic. Clinical records and owner data stay inside each unit.',
        'empty' => 'The headquarters has no pharmacies or clinics yet.',
        'unit' => 'Unit',
        'type' => 'Type',
        'appointments' => 'Appointments',
        'cancelled' => 'Cancelled (all kinds)',
        'practitioners' => 'Active veterinarians',
        'warehouses' => 'Warehouses',
        'expiring' => 'Batches expiring soon',
        'expired' => 'Expired batches in stock',
        'users' => 'Group users: :used of :limit.',
    ],
];
