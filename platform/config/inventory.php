<?php

return [
    'low_stock_multiplier' => 2,
    'expiry_warning_days' => 30,
    'batch_tracking_required_types' => ['medication', 'vaccine', 'controlled_substance'],
    'dosage' => [
        'weight_based' => true,
        'default_unit' => 'mg',
        'concentration_format' => 'mg/ml',
    ],
    'controlled_substances' => [
        'schedules' => ['I', 'II', 'III', 'IV', 'V'],
        'require_double_verification' => true,
        'log_retention_years' => 10,
    ],
    'cri_calculator' => [
        'enabled' => true,
        'default_fluids' => ['NaCl 0.9%', 'Ringer lactat', 'Glukoz 5%'],
        'compatibility_check' => true,
    ],
    'suppliers' => [
        'default_payment_terms_days' => 30,
        'auto_reorder_enabled' => false,
    ],
    'movements' => [
        'require_batch_for_tracked' => true,
        'require_expiry_for_tracked' => true,
        'negative_stock_allowed' => false,
    ],
];
