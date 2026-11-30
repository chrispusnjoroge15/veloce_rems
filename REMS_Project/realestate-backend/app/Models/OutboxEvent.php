<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutboxEvent extends Model
{
    // Tell Laravel we are not using an auto-incrementing integer
    public $incrementing = false;
    
    // Tell Laravel the primary key is a string (UUID)
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'event_type',
        'payload',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array', // Automatically cast JSON to PHP array
        'processed_at' => 'datetime',
    ];
}