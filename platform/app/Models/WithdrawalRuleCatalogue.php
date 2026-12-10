<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawalRuleCatalogue extends Model
{
    protected $table = 'withdrawal_rule_catalogues';

    protected $fillable = [
        'version',
        'status',
        'rules',
        'source_reference',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'rules' => 'array',
        'verified_at' => 'datetime',
    ];

    public function isUsable(): bool
    {
        return $this->status === 'active';
    }

    public function getRuleFor(string $productKey): ?array
    {
        return $this->rules[$productKey] ?? null;
    }
}
