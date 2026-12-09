<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $table = 'countries';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name_bs',
        'name_sr',
        'name_sr_cyrl',
        'name_hr',
        'name_sl',
        'name_mk',
        'name_en',
        'currency_code',
        'phone_prefix',
        'emergency_number',
        'timezones',
        'regions',
        'is_eu',
        'is_active',
    ];

    protected $casts = [
        'timezones' => 'array',
        'regions' => 'array',
    ];

    public $incrementing = false;

    protected $keyType = 'string';

    public function getLocalizedName(string $locale = 'bs'): string
    {
        $field = "name_{$locale}";

        return $this->$field ?? $this->name_bs ?? $this->name_en ?? $this->code;
    }
}
