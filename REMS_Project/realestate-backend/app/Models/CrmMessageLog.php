<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmMessageLog extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'crm_message_logs';

    protected $fillable = [
        'ulid',
        'crm_contact_id',
        'channel',
        'campaign_type',
        'recipient',
        'subject',
        'body',
        'status',
        'provider_ref',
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