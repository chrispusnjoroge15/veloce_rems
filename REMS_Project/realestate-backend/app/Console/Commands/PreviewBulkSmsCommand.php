<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\CrmCommunicationsController;
use App\Models\CrmContact;
use App\Models\CrmMessageLog;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class PreviewBulkSmsCommand extends Command
{
    protected $signature = 'crm:sms-preview
                            {--tenant= : Optional tenant id when running in multi-tenant context}
                            {--role=all : Filter contacts by role (all, tenant, prospect, landlord, buyer)}
                            {--limit=10 : Max sample recipient previews to display}';

    protected $description = 'Inspect Bulk SMS gateway readiness and preview formatted SMS messages without spending live credits';

    public function handle(): int
    {
        $tenantArg = (string) $this->option('tenant');
        if ($tenantArg !== '' && class_exists(Tenant::class)) {
            $tenant = Tenant::find($tenantArg);
            if ($tenant && function_exists('tenancy')) {
                tenancy()->initialize($tenant);
            }
        }

        $smsEnabled = filter_var(env('BULK_SMS_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
        $provider = (string) (config('services.sms.provider') ?? env('SMS_PROVIDER', 'unconfigured'));
        $senderId = (string) (config('services.sms.sender_id') ?? env('SMS_SENDER_ID', 'REMS-CRM'));

        $this->info('=== Bulk SMS Gateway Readiness Check ===');
        $this->line('BULK_SMS_ENABLED : ' . ($smsEnabled ? 'TRUE (Live provider active)' : 'FALSE (Dry-run / queued preview mode)'));
        $this->line('SMS Provider     : ' . ($provider !== '' ? $provider : 'not set'));
        $this->line('Sender ID        : ' . ($senderId !== '' ? $senderId : 'not set'));

        $loggedSmsCount = CrmMessageLog::where('channel', 'sms')->count();
        $readyWaLinksCount = CrmMessageLog::where('channel', 'whatsapp')->whereNotNull('action_url')->count();
        $this->line('SMS Logs in DB   : ' . $loggedSmsCount);
        $this->line('Free WA Links    : ' . $readyWaLinksCount);

        $role = (string) $this->option('role');
        $limit = max(1, (int) $this->option('limit'));

        $contacts = CrmContact::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->when($role !== 'all', fn($q) => $q->where('contact_role', $role))
            ->orderBy('full_name')
            ->limit($limit)
            ->get();

        $this->newLine();
        $this->info('=== Sample Formatted SMS Recipients (' . $contacts->count() . ') ===');

        if ($contacts->isEmpty()) {
            $this->warn('No CRM contacts with phone numbers found for role: ' . $role);
            return self::SUCCESS;
        }

        $rows = [];
        foreach ($contacts as $c) {
            $normPhone = CrmCommunicationsController::normalizePhone((string) $c->phone) ?? (string) $c->phone;
            $dueDay = (string) ($c->billing_day ?? 5);
            $occ = strtolower((string) ($c->occupancy_type ?: 'rental'));
            $sampleBody = Str::limit(
                "Hello {$c->full_name}, monthly {$occ} reminder: billing day is {$dueDay}. Reply for assistance.",
                85
            );
            $rows[] = [
                $c->full_name,
                $c->contact_role,
                $normPhone,
                $sampleBody,
            ];
        }

        $this->table(['Contact', 'Role', 'Normalized Phone', 'Sample SMS Payload'], $rows);
        $this->comment('Tip: Set BULK_SMS_ENABLED=true and SMS gateway credentials in .env when ready to send live bulk SMS.');

        return self::SUCCESS;
    }
}