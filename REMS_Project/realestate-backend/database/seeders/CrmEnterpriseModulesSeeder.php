<?php

namespace Database\Seeders;

use App\Models\CrmContact;
use App\Models\CrmMessageLog;
use App\Models\CrmScreening;
use App\Models\LeaseRenewal;
use App\Models\LifecycleChecklist;
use App\Models\PortalRequest;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CrmEnterpriseModulesSeeder extends Seeder
{
    public function run(): void
    {
        $contacts = CrmContact::all();
        if ($contacts->isEmpty()) {
            return;
        }

        $primary = $contacts->first();
        $secondary = $contacts->count() > 1 ? $contacts->get(1) : $primary;

        if (CrmScreening::count() === 0) {
            CrmScreening::create([
                'crm_contact_id' => $primary->id,
                'background_status' => 'passed',
                'background_ref' => 'BG-ACME-101',
                'credit_score' => 725,
                'credit_status' => 'approved',
                'reference_status' => 'verified',
                'reference_contact' => 'Grace Wanjiku · +254711223344',
                'overall_decision' => 'approved',
                'notes' => 'Verified ID, CRB clearance, and prior landlord check.',
            ]);

            CrmScreening::create([
                'crm_contact_id' => $secondary->id,
                'background_status' => 'pending',
                'background_ref' => 'BG-ACME-102',
                'credit_score' => 595,
                'credit_status' => 'conditional',
                'reference_status' => 'pending',
                'reference_contact' => 'Peter Mwangi · +254722334455',
                'overall_decision' => 'review',
                'notes' => 'Awaiting employer confirmation letter.',
            ]);
        }

        if (PortalRequest::count() === 0) {
            PortalRequest::create([
                'portal_type' => 'tenant',
                'requester_name' => $primary->full_name,
                'category' => 'maintenance',
                'reference_code' => 'TNT-MNT-201',
                'amount' => 4500,
                'status' => 'submitted',
                'details' => 'Kitchen sink trap slow drainage inspection requested.',
            ]);

            PortalRequest::create([
                'portal_type' => 'owner',
                'requester_name' => 'Kilimani Holdings Ltd',
                'category' => 'payout',
                'reference_code' => 'OWN-PAY-301',
                'amount' => 185000,
                'status' => 'approved',
                'details' => 'Monthly net rent remittance batch ready for disbursement.',
            ]);

            PortalRequest::create([
                'portal_type' => 'vendor',
                'requester_name' => 'Savanna Electrical & Plumbing',
                'category' => 'vendor_invoice',
                'reference_code' => 'VND-INV-401',
                'amount' => 18500,
                'status' => 'in_review',
                'details' => 'Water pump pressure switch replacement invoice.',
            ]);
        }

        if (LifecycleChecklist::count() === 0) {
            LifecycleChecklist::create([
                'crm_contact_id' => $primary->id,
                'checklist_type' => 'move_in',
                'unit_label' => 'Kilimani Heights · Apt B2',
                'scheduled_date' => Carbon::now()->addDays(2)->toDateString(),
                'items' => [
                    ['label' => 'Keys & access fobs handed over', 'done' => true],
                    ['label' => 'Meter readings (water & power) recorded', 'done' => false],
                    ['label' => 'Wall, plumbing & appliance inspection signed', 'done' => false],
                ],
                'status' => 'in_progress',
            ]);
        }

        if (LeaseRenewal::count() === 0) {
            LeaseRenewal::create([
                'crm_contact_id' => $primary->id,
                'agreement_title' => 'Kilimani Heights · Apt B2 Monthly Rental',
                'agreement_type' => 'rental',
                'current_end_date' => Carbon::now()->addDays(28)->toDateString(),
                'notify_days_before' => 14,
                'proposed_rent' => 78000,
                'status' => 'upcoming',
            ]);
        }

        if (CrmMessageLog::where('channel', 'sms')->count() === 0) {
            CrmMessageLog::create([
                'crm_contact_id' => $primary->id,
                'channel' => 'sms',
                'campaign_type' => 'mass_sms',
                'recipient' => (string) ($primary->phone ?: '+254700000000'),
                'subject' => 'Bulk SMS Readiness Sample',
                'body' => 'Hello ' . $primary->full_name . ', your monthly rental reminder is queued for bulk SMS dispatch.',
                'status' => 'queued_bulk_sms',
                'provider_ref' => 'SMS-READY-001',
            ]);
        }
    }
}