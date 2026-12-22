<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MlPrediction extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'prediction' => 'array',
            'confirmed_value' => 'array',
            'confidence' => 'float',
            'is_correct' => 'boolean',
            'confirmed_at' => 'datetime',
        ];
    }
}
