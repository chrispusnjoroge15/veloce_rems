<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaseRenewal extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'lease_renewals';

    protected $fillable = [
        'ulid',
        'crm_contact_id',
        'agreement_title',
        'agreement_type',
        'current_end_date',
        'notify_days_before',
        'proposed_rent',
        'status',
        'last_notified_at',
    ];

    protected $casts = [
        'current_end_date' => 'date',
        'notify_days_before' => 'integer',
        'proposed_rent' => 'decimal:2',
        'last_notified_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'crm_contact_id');
    }
}