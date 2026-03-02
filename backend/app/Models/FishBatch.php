<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FishBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_code',
        'species',
        'weight_kg',
        'start_time',
        'target_moisture',
        'current_moisture',
        'status',
        'notes',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'target_moisture' => 'decimal:2',
        'current_moisture' => 'decimal:2',
    ];
}
