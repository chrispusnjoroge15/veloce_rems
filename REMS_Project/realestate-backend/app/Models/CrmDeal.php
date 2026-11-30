<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmDeal extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'crm_deals';

    protected $fillable = [
        'ulid',
        'crm_contact_id',
        'property_id',
        'unit_id',
        'title',
        'deal_type',
        'stage',
        'stage_entered_at',
        'deal_value',
        'commission_rate',
        'commission_amount',
        'probability',
        'expected_close_date',
        'assigned_agent',
        'notes',
        'lost_reason',
    ];

    protected $casts = [
        'deal_value' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'probability' => 'integer',
        'expected_close_date' => 'date',
        'stage_entered_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'crm_contact_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'crm_deal_id');
    }
}