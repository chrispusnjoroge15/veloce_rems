<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasUlids;

    protected $fillable = [
        'ulid',
        'lease_id',
        'invoice_number',
        'amount_due',
        'amount_paid',
        'due_date',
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
    public function lease() { return $this->belongsTo(Lease::class); }

    public function payments() { return $this->hasMany(Payment::class); }
}