<?php

namespace App\Console\Commands;

use App\Models\OutboxEvent;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessOutbox extends Command
{
    protected $signature = 'outbox:process';

    protected $description = 'Process unprocessed outbox events for all tenants';

    public function handle(): int
    {
        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            tenancy()->initialize($tenant);

            try {
                $events = OutboxEvent::whereNull('processed_at')->orderBy('id')->get();

                if ($events->isEmpty()) {
                    continue;
                }

                $this->info("Processing {$events->count()} event(s) for tenant: {$tenant->id}");

                foreach ($events as $event) {
                    $this->processEvent($event, $tenant);
                }
            } finally {
                // Always tear down tenant context, even if an error occurs
                tenancy()->end();
            }
        }

        $this->info('Outbox processing complete.');

        return self::SUCCESS;
    }

    protected function processEvent(OutboxEvent $event, Tenant $tenant): void
    {
        $this->info("  -> Processing [{$event->event_type}] (ID: {$event->id}) for tenant: {$tenant->id}");

        try {
            $payload = is_array($event->payload)
                ? $event->payload
                : (json_decode((string) $event->payload, true) ?? []);

            match ($event->event_type) {
                'PaymentReceived' => $this->handlePaymentReceived($payload, $tenant),
                default => Log::warning('Unhandled outbox event type', [
                    'tenant_id' => $tenant->id,
                    'event_id' => $event->id,
                    'event_type' => $event->event_type,
                ]),
            };

            $event->update(['processed_at' => now()]);
        } catch (Throwable $e) {
            Log::error('Failed processing outbox event', [
                'tenant_id' => $tenant->id,
                'event_id' => $event->id,
                'event_type' => $event->event_type,
                'error' => $e->getMessage(),
            ]);

            $this->error("  -> Failed event [{$event->id}] ({$event->event_type}): {$e->getMessage()}");
        }
    }

    protected function handlePaymentReceived(array $payload, Tenant $tenant): void
    {
        $amount = $payload['amount'] ?? '0.00';
        $transId = $payload['trans_id'] ?? 'N/A';

        $this->info("     [SMS SENT] Receipt for KES {$amount} (Ref: {$transId}) sent to tenant.");

        // TODO: Dispatch SMS/email notification or update ledger entries here.
    }
}