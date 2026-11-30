<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmContact extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'crm_contacts';

    protected $fillable = [
        'ulid',
        'full_name',
        'company_name',
        'email',
        'phone',
        'secondary_phone',
        'kra_pin',
        'contact_role',
        'lifecycle_stage',
        'lead_score',
        'temperature',
        'lead_source',
        'preferred_property_type',
        'preferred_locations',
        'lease_start_date',
        'billing_day',
        'reminder_days_before',
        'auto_whatsapp_enabled',
        'next_whatsapp_reminder_at',
        'whatsapp_template',
        'payment_plan_summary',
        'budget_min',
        'budget_max',
        'assigned_agent',
        'tags',
        'notes',
        'last_contacted_at',
    ];

    protected $casts = [
        'budget_min' => 'decimal:2',
        'budget_max' => 'decimal:2',
        'lead_score' => 'integer',
        'billing_day' => 'integer',
        'reminder_days_before' => 'integer',
        'auto_whatsapp_enabled' => 'boolean',
        'lease_start_date' => 'date',
        'next_whatsapp_reminder_at' => 'datetime',
        'tags' => 'array',
        'last_contacted_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function deals(): HasMany
    {
        return $this->hasMany(CrmDeal::class, 'crm_contact_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'crm_contact_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CrmMessageLog::class, 'crm_contact_id');
    }

    public function cases(): HasMany
    {
        return $this->hasMany(CrmCase::class, 'crm_contact_id');
    }

    public function recalculateScore(): int
    {
        $score = 20;
        if (!empty($this->email)) $score += 10;
        if (!empty($this->phone)) $score += 15;
        if ((float) $this->budget_max > 0) $score += 20;
        if (!empty($this->preferred_property_type)) $score += 10;
        if (!empty($this->preferred_locations)) $score += 10;
        if ($this->lifecycle_stage === 'prospect') $score += 10;
        if ($this->lifecycle_stage === 'active_client') $score = 95;

        $score = min(100, max(0, $score));
        $this->lead_score = $score;
        $this->temperature = $score >= 75 ? 'hot' : ($score >= 45 ? 'warm' : 'cold');
        return $score;
    }

    public function computeNextReminderAt(): ?Carbon
    {
        if (!$this->lease_start_date) {
            return null;
        }
        $start = Carbon::parse($this->lease_start_date);
        $anchorDay = $this->billing_day ?: $start->day;
        $daysBefore = max(0, (int) ($this->reminder_days_before ?? 3));

        $now = Carbon::now();
        $dueThisMonth = $now->copy()->day(min($anchorDay, $now->daysInMonth))->hour(9)->minute(0)->second(0);
        if ($dueThisMonth->lt($now)) {
            $nextMonth = $now->copy()->addMonthNoOverflow();
            $dueThisMonth = $nextMonth->day(min($anchorDay, $nextMonth->daysInMonth))->hour(9)->minute(0)->second(0);
        }

        return $dueThisMonth->copy()->subDays($daysBefore);
    }
}