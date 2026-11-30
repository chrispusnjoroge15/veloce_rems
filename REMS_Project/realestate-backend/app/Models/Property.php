<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    use HasUlids;

    protected $fillable = [
        'ulid',
        'name',
        'address',
        'city',
        'type',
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
    public function units() { return $this->hasMany(Unit::class); }
}