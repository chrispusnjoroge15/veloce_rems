<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LifecycleChecklist extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'lifecycle_checklists';

    protected $fillable = [
        'ulid',
        'crm_contact_id',
        'checklist_type',
        'unit_label',
        'scheduled_date',
        'items',
        'status',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'items' => 'array',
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