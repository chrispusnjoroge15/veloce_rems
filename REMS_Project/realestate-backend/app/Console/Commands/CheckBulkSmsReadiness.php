<?php

namespace App\Console\Commands;

use App\Models\CrmMessageLog;
use Illuminate\Console\Command;

class CheckBulkSmsReadiness extends Command
{
    protected $signature = 'crm:sms-readiness {--tenant=acme_agency}';
    protected $description = 'Inspect Bulk SMS gateway configuration and preview queued/logged SMS messages';

    public function handle(): int
    {
        $tenantId = (string) $this->option('tenant');
        $tenant = \App\Models\Tenant::find($tenantId);

        $run = function () {
            $enabled = (bool) config('services.bulk_sms.enabled', env('BULK_SMS_ENABLED', false));
            $provider = (string) (config('services.bulk_sms.provider', env('BULK_SMS_PROVIDER', 'unconfigured')));
            $smsLogs = CrmMessageLog::where('channel', 'sms')->latest()->limit(10)->get();

            $this->info('Bulk SMS Enabled: ' . ($enabled ? 'YES' : 'NO (ready to activate later)'));
            $this->info('Provider: ' . $provider);
            $this->info('Tracked SMS Log Count: ' . CrmMessageLog::where('channel', 'sms')->count());

            foreach ($smsLogs as $log) {
                $this->line("- [{$log->status}] {$log->recipient}: {$log->body}");
            }
        };

        if ($tenant && function_exists('tenancy')) {
            tenancy()->initialize($tenant);
            try {
                $run();
            } finally {
                tenancy()->end();
            }
        } else {
            $run();
        }

        return self::SUCCESS;
    }
}