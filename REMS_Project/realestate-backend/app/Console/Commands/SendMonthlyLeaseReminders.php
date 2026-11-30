<?php

namespace App\Console\Commands;

use App\Models\CrmContact;
use App\Models\CrmMessageLog;
use App\Services\SmsGatewayService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Stancl\Tenancy\Tenancy;

class SendMonthlyLeaseReminders extends Command
{
    protected $signature = 'crm:send-monthly-lease-reminders {--tenant= : Run for a single tenant ID} {--force : Dispatch even if next_whatsapp_reminder_at is in the future}';

    protected $description = 'Monthly automated WhatsApp reminders (zero-charge wa.me links) for both rentals (90%) and leases (10%)';

    public function handle(Tenancy $tenancy, SmsGatewayService $sms): int
    {
        $force = (bool) $this->option('force');
        $tenantId = $this->option('tenant');

        $tenantsQuery = \App\Models\Tenant::query();
        if (!empty($tenantId)) {
            $tenantsQuery->where('id', $tenantId);
        }

        $tenants = $tenantsQuery->get();
        if ($tenants->isEmpty()) {
            $this->runForCurrentContext($force, $sms);
            return self::SUCCESS;
        }

        foreach ($tenants as $tenant) {
            $tenancy->initialize($tenant);
            try {
                $this->runForCurrentContext($force, $sms);
            } finally {
                $tenancy->end();
            }
        }

        return self::SUCCESS;
    }

    private function runForCurrentContext(bool $force, SmsGatewayService $sms): void
    {
        $now = Carbon::now();

        $contacts = CrmContact::query()
            ->where('auto_whatsapp_enabled', true)
            ->whereNotNull('lease_start_date')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->get();

        foreach ($contacts as $contact) {
            $nextDue = $contact->next_whatsapp_reminder_at
                ? Carbon::parse($contact->next_whatsapp_reminder_at)
                : $contact->computeNextReminderAt();

            $isDueThisMonth = $nextDue && $nextDue->lte($now);
            if (!$force && !$isDueThisMonth) {
                continue;
            }

            $occType = strtolower((string) ($contact->occupancy_type ?: 'rental'));
            $occLabel = $occType === 'lease' ? 'lease' : 'rental';
            $startFormatted = Carbon::parse($contact->lease_start_date)->format('d M Y');
            $billingDay = (string) ($contact->billing_day ?: Carbon::parse($contact->lease_start_date)->day);
            $rentFormatted = (float) $contact->budget_max > 0
                ? number_format((float) $contact->budget_max, 2)
                : 'as per agreement';

            $template = trim((string) $contact->whatsapp_template);
            if ($template === '') {
                $template = 'Hello {name}, monthly {occupancy_type} reminder: your agreement (started {lease_start}) is due on day {due_day}. Amount: KES {rent}. Thank you.';
            }

            $message = str_replace(
                ['{name}', '{company}', '{rent}', '{lease_start}', '{due_day}', '{occupancy_type}'],
                [
                    $contact->full_name,
                    $contact->company_name ?? '',
                    $rentFormatted,
                    $startFormatted,
                    $billingDay,
                    $occLabel,
                ],
                $template
            );

            $waLink = $sms->buildFreeWhatsappLink((string) $contact->phone, $message);

            CrmMessageLog::create([
                'crm_contact_id' => $contact->id,
                'channel' => 'whatsapp',
                'campaign_type' => 'monthly_' . $occLabel . '_reminder',
                'recipient' => (string) $contact->phone,
                'subject' => 'Monthly ' . ucfirst($occLabel) . ' Reminder',
                'body' => $message,
                'action_url' => $waLink,
                'status' => 'free_wa_link_ready',
                'provider_ref' => 'WA-FREE-' . strtoupper(Str::random(8)),
            ]);

            $nextMonthReminder = ($nextDue ?? $now)->copy()->addMonthNoOverflow();
            $contact->update([
                'last_contacted_at' => $now,
                'next_whatsapp_reminder_at' => $nextMonthReminder,
            ]);

            $this->info("Prepared monthly {$occLabel} WhatsApp reminder link for {$contact->full_name}");
        }
    }
}