<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MortgageRateSnapshot extends Model
{
    protected $fillable = [
        'source',
        'source_date',
        'captured_at',
        'rates',
    ];

    protected function casts(): array
    {
        return [
            'source_date' => 'date',
            'captured_at' => 'datetime',
            'rates' => 'array',
        ];
    }
}
