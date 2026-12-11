<?php

return [
    'default_warehouse' => 'Main warehouse',
    'warehouse' => 'Warehouse',
    'warehouses' => 'Warehouses',
    'errors' => [
        'quantity_positive' => 'The quantity must be positive.',
        'same_warehouse' => 'The source and destination warehouses must differ.',
        'insufficient_at_source' => 'Not enough stock in the source warehouse. Missing :missing :unit.',
        'warehouse_unavailable' => 'The warehouse does not exist or is not active.',
    ],
    'fields' => [
        'name' => 'Name',
        'code' => 'Code',
        'kind' => 'Warehouse kind',
        'active' => 'Active',
        'address' => 'Address',
        'notes' => 'Notes',
        'default' => 'Default',
    ],
    'kinds' => [
        'central' => 'Central warehouse',
        'pharmacy' => 'Pharmacy',
        'unit' => 'Clinic warehouse',
    ],
    'transfer' => [
        'nav' => 'Stock transfer',
        'title' => 'Stock transfer between warehouses',
        'item' => 'Item',
        'from' => 'From warehouse',
        'to' => 'To warehouse',
        'batch' => 'Batch',
        'batch_help' => 'Leave empty to take stock by expiry date (first expiring, first out).',
        'quantity' => 'Quantity',
        'reason' => 'Reason',
        'done' => 'The transfer was recorded.',
        'submit' => 'Transfer',
    ],
    'movement_types' => [
        'receipt' => 'Receipt',
        'dispense' => 'Dispensing',
        'administration' => 'Administration',
        'waste' => 'Write-off',
        'adjustment' => 'Adjustment',
        'transfer' => 'Transfer',
        'return' => 'Return',
    ],
];
