<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Модуль «Совещания» (AI-протокол) — заготовка для этапа пилота, см. раздел 3.1 ТЗ. */
class Meeting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'participants' => 'array'];
    }
}
