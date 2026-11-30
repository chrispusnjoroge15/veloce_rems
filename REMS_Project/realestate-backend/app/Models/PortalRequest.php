<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortalRequest extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'portal_requests';

    protected $fillable = [
        'ulid',
        'portal_type',
        'requester_name',
        'category',
        'reference_code',
        'amount',
        'status',
        'details',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }
}