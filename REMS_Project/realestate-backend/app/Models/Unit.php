<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use HasUlids;

    protected $fillable = [
        'ulid',
        'property_id',
        'unit_number',
        'rent_amount',
        'status',
    ];

    protected $hidden = ['id'];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName()
    {
        return 'ulid';
    }
    public function property() { return $this->belongsTo(Property::class); }

    public function leases() { return $this->hasMany(Lease::class); }
}