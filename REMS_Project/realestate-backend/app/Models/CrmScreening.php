<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmScreening extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'crm_screenings';

    protected $fillable = [
        'ulid',
        'crm_contact_id',
        'crm_deal_id',
        'background_status',
        'background_ref',
        'credit_score',
        'credit_status',
        'reference_status',
        'reference_contact',
        'overall_decision',
        'notes',
    ];

    protected $casts = [
        'credit_score' => 'integer',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'crm_contact_id');
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(CrmDeal::class, 'crm_deal_id');
    }
}