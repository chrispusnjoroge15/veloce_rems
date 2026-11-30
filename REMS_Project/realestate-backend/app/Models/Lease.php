<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Lease extends Model
{
    use HasUlids;

    protected $fillable = [
        'ulid',
        'unit_id',
        'tenant_id',
        'start_date',
        'end_date',
        'rent_amount',
        'status',
        'document_path',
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
    public function unit() { return $this->belongsTo(Unit::class); }

    public function tenant() { return $this->belongsTo(User::class, 'tenant_id'); }

    public function invoices() { return $this->hasMany(Invoice::class); }
}