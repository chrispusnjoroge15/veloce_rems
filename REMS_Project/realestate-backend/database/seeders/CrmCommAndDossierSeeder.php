<?php

namespace Database\Seeders;

use App\Models\CrmCase;
use App\Models\CrmContact;
use App\Models\CrmMessageLog;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CrmCommAndDossierSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $contacts = CrmContact::all();

        foreach ($contacts as $idx => $c) {
            $leaseStart = $now->copy()->subMonths($idx + 2)->day(min(25, ($idx * 4) + 1));
            $c->lease_start_date = $leaseStart->toDateString();
            $c->billing_day = $leaseStart->day;
            $c->reminder_days_before = 3;
            $c->auto_whatsapp_enabled = true;
            $c->whatsapp_template = 'Hello {name}, automated rent reminder: your monthly lease cycle (started {lease_start}) is due on day {due_day}. Pay via M-Pesa Paybill 247247.';
            $c->next_whatsapp_reminder_at = $c->computeNextReminderAt();
            $c->payment_plan_summary = $idx % 2 === 0 ? '2-Installment Balance Plan (50% on 5th, 50% on 20th)' : null;
            $c->save();

            CrmCase::firstOrCreate(
                ['crm_contact_id' => $c->id, 'title' => $idx % 2 === 0 ? 'Split Deposit & Rent Payment Plan' : 'Backup Water Pressure & Service Charge Query'],
                [
                    'case_type' => $idx % 2 === 0 ? 'payment_plan' : 'complaint',
                    'description' => $idx % 2 === 0
                        ? 'Client requested 2-part monthly settlement schedule aligned with corporate payroll.'
                        : 'Reported low water pressure during evening peak; plumber assigned.',
                    'priority' => $idx === 0 ? 'high' : 'medium',
                    'status' => 'open',
                    'agreed_installment' => $idx % 2 === 0 ? 35000 : 0,
                    'next_installment_date' => $now->copy()->addDays(7)->toDateString(),
                ]
            );

            CrmMessageLog::firstOrCreate(
                ['crm_contact_id' => $c->id, 'subject' => 'Welcome & Lease Anniversary WhatsApp Setup'],
                [
                    'channel' => 'whatsapp',
                    'campaign_type' => 'auto_lease_reminder',
                    'recipient' => $c->phone ?: '+254700000000',
                    'body' => 'Automated WhatsApp rent reminder active based on lease start date ' . $leaseStart->format('d M Y') . '.',
                    'status' => 'simulated_sent',
                    'provider_ref' => 'WA-INIT-' . ($idx + 101),
                ]
            );
        }
    }
}