<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardSetting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['tiers' => 'array', 'rupiah_per_point' => 'integer'];
    }
}
