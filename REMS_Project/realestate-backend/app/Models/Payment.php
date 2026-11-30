<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasUlids;

    protected $fillable = [
        'ulid',
        'invoice_id',
        'amount',
        'payment_method',
        'transaction_reference',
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
    public function invoice() { return $this->belongsTo(Invoice::class); }
}