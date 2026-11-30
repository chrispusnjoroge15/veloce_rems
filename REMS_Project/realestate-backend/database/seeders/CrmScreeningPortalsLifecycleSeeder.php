<?php

namespace Database\Seeders;

use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmScreening;
use App\Models\LeaseRenewal;
use App\Models\LifecycleChecklist;
use App\Models\PortalRequest;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CrmScreeningPortalsLifecycleSeeder extends Seeder
{
    public function run(): void
    {
        $contacts = CrmContact::orderBy('id')->get();
        if ($contacts->isEmpty()) {
            return;
        }

        $primary = $contacts->first();
        $secondary = $contacts->count() > 1 ? $contacts->get(1) : $primary;
        $tertiary = $contacts->count() > 2 ? $contacts->last() : $primary;
        $deal = CrmDeal::orderBy('id')->first();

        // 1. Applicant Screenings (idempotent by background_ref)
        $screeningsData = [
            [
                'contact' => $primary,
                'deal_id' => $deal?->id,
                'background_status' => 'passed',
                'background_ref' => 'BG-ACME-1001',
                'credit_score' => 728,
                'credit_status' => 'approved',
                'reference_status' => 'verified',
                'reference_contact' => 'Westlands Heights Management · +254711223344',
                'overall_decision' => 'approved',
                'notes' => 'Verified ID, KRA PIN, employer confirmation, and prior landlord reference.',
            ],
            [
                'contact' => $secondary,
                'deal_id' => $deal?->id,
                'background_status' => 'pending',
                'background_ref' => 'BG-ACME-1002',
                'credit_score' => 612,
                'credit_status' => 'conditional',
                'reference_status' => 'verified',
                'reference_contact' => 'Kilimani Commercial Center · +254722889900',
                'overall_decision' => 'review',
                'notes' => 'Awaiting final bank statement check before lease execution.',
            ],
        ];

        foreach ($screeningsData as $row) {
            CrmScreening::firstOrCreate(
                ['background_ref' => $row['background_ref']],
                [
                    'crm_contact_id' => $row['contact']->id,
                    'crm_deal_id' => $row['deal_id'],
                    'background_status' => $row['background_status'],
                    'credit_score' => $row['credit_score'],
                    'credit_status' => $row['credit_status'],
                    'reference_status' => $row['reference_status'],
                    'reference_contact' => $row['reference_contact'],
                    'overall_decision' => $row['overall_decision'],
                    'notes' => $row['notes'],
                ]
            );
        }

        // 2. Tenant, Owner & Vendor Portal Requests (idempotent by reference_code)
        $portalRows = [
            [
                'portal_type' => 'tenant',
                'requester_name' => $primary->full_name,
                'category' => 'maintenance',
                'reference_code' => 'TNT-PORTAL-201',
                'amount' => 4500,
                'status' => 'in_review',
                'details' => 'Kitchen sink mixer tap replacement and balcony drainage check.',
            ],
            [
                'portal_type' => 'tenant',
                'requester_name' => $primary->full_name,
                'category' => 'document',
                'reference_code' => 'TNT-PORTAL-202',
                'amount' => 0,
                'status' => 'approved',
                'details' => 'Requested stamped copy of signed tenancy agreement and rent receipt.',
            ],
            [
                'portal_type' => 'owner',
                'requester_name' => $tertiary->full_name,
                'category' => 'statement',
                'reference_code' => 'OWN-PORTAL-301',
                'amount' => 385000,
                'status' => 'approved',
                'details' => 'Monthly landlord net statement, occupancy summary, and payout schedule.',
            ],
            [
                'portal_type' => 'vendor',
                'requester_name' => 'Savanna Electro-Plumb Ltd',
                'category' => 'vendor_invoice',
                'reference_code' => 'VND-PORTAL-401',
                'amount' => 18500,
                'status' => 'submitted',
                'details' => 'Invoice #INV-884 for water pump servicing and preventive electrical check.',
            ],
        ];

        foreach ($portalRows as $p) {
            PortalRequest::firstOrCreate(
                ['reference_code' => $p['reference_code']],
                [
                    'portal_type' => $p['portal_type'],
                    'requester_name' => $p['requester_name'],
                    'category' => $p['category'],
                    'amount' => $p['amount'],
                    'status' => $p['status'],
                    'details' => $p['details'],
                ]
            );
        }

        // 3. Move-In / Move-Out Checklists (idempotent by unit_label + checklist_type)
        $checklistSpecs = [
            [
                'contact' => $primary,
                'checklist_type' => 'move_in',
                'unit_label' => 'Kilimani Residences · Apt B4',
                'scheduled_date' => Carbon::now()->addDays(5)->toDateString(),
                'status' => 'in_progress',
                'items' => [
                    ['label' => 'Main door & balcony keys + gate fob handed over', 'done' => true],
                    ['label' => 'Water & KPLC token meter readings photographed', 'done' => true],
                    ['label' => 'Paint, fittings & plumbing handover signed', 'done' => false],
                ],
            ],
            [
                'contact' => $secondary,
                'checklist_type' => 'move_out',
                'unit_label' => 'Upper Hill Suites · Suite 2C',
                'scheduled_date' => Carbon::now()->addDays(12)->toDateString(),
                'status' => 'in_progress',
                'items' => [
                    ['label' => 'Joint move-out inspection & snag list completed', 'done' => false],
                    ['label' => 'Final utility & service charge reconciliation', 'done' => false],
                    ['label' => 'Deposit refund / adjustment sign-off', 'done' => false],
                ],
            ],
        ];

        foreach ($checklistSpecs as $cSpec) {
            LifecycleChecklist::firstOrCreate(
                [
                    'unit_label' => $cSpec['unit_label'],
                    'checklist_type' => $cSpec['checklist_type'],
                ],
                [
                    'crm_contact_id' => $cSpec['contact']->id,
                    'scheduled_date' => $cSpec['scheduled_date'],
                    'items' => $cSpec['items'],
                    'status' => $cSpec['status'],
                ]
            );
        }

        // 4. Lease & Rental Renewals (idempotent by agreement_title)
        $renewalsData = [
            [
                'contact' => $primary,
                'agreement_title' => 'Kilimani Residences · Apt B4 Annual Rental',
                'agreement_type' => 'rental',
                'current_end_date' => Carbon::now()->addDays(25)->toDateString(),
                'notify_days_before' => 30,
                'proposed_rent' => 78000,
                'status' => 'upcoming',
            ],
            [
                'contact' => $secondary,
                'agreement_title' => 'Upper Hill Commercial Lease · Suite 2C',
                'agreement_type' => 'lease',
                'current_end_date' => Carbon::now()->addDays(45)->toDateString(),
                'notify_days_before' => 45,
                'proposed_rent' => 145000,
                'status' => 'upcoming',
            ],
        ];

        foreach ($renewalsData as $r) {
            LeaseRenewal::firstOrCreate(
                ['agreement_title' => $r['agreement_title']],
                [
                    'crm_contact_id' => $r['contact']->id,
                    'agreement_type' => $r['agreement_type'],
                    'current_end_date' => $r['current_end_date'],
                    'notify_days_before' => $r['notify_days_before'],
                    'proposed_rent' => $r['proposed_rent'],
                    'status' => $r['status'],
                ]
            );
        }
    }
}