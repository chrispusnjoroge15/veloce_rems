<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmCase extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'crm_cases';

    protected $fillable = [
        'ulid',
        'crm_contact_id',
        'case_type',
        'title',
        'description',
        'priority',
        'status',
        'agreed_installment',
        'next_installment_date',
    ];

    protected $casts = [
        'agreed_installment' => 'decimal:2',
        'next_installment_date' => 'date',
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