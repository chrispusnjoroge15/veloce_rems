<?php

namespace Database\Seeders;

use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CrmEnterpriseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $contacts = [
            [
                'full_name' => 'Dr. Mutua Musyoka',
                'company_name' => 'Nairobi Heart & Diagnostics Clinic',
                'email' => 'mmusyoka@nhdc.co.ke',
                'phone' => '+254722890111',
                'kra_pin' => 'A004928172K',
                'contact_role' => 'prospect',
                'lifecycle_stage' => 'prospect',
                'lead_source' => 'referral',
                'preferred_property_type' => 'commercial',
                'preferred_locations' => 'Westlands',
                'budget_min' => 110000,
                'budget_max' => 160000,
                'assigned_agent' => 'John Kamau',
                'tags' => ['Corporate', 'Medical Suite', 'Pre-Qualified'],
                'notes' => 'Looking for 2,200 sqft ground/first-floor commercial space with dedicated parking.',
            ],
            [
                'full_name' => 'Zainab Hassan',
                'company_name' => 'Zuri Interiors & Architecture',
                'email' => 'zainab@zuriinteriors.ke',
                'phone' => '+254733451209',
                'kra_pin' => 'A009182736P',
                'contact_role' => 'buyer',
                'lifecycle_stage' => 'prospect',
                'lead_source' => 'website',
                'preferred_property_type' => 'apartment',
                'preferred_locations' => 'Kilimani',
                'budget_min' => 60000,
                'budget_max' => 85000,
                'assigned_agent' => 'Sarah Njeri',
                'tags' => ['Executive 3BR', 'Immediate Move-In'],
                'notes' => 'Relocating from Mombasa; prefers high-floor unit with backup generator.',
            ],
            [
                'full_name' => 'Peter Mwangi',
                'company_name' => 'Savanna Logistics Ltd',
                'email' => 'pmwangi@savannalogistics.co.ke',
                'phone' => '+254711902334',
                'kra_pin' => 'P051293847M',
                'contact_role' => 'landlord',
                'lifecycle_stage' => 'active_client',
                'lead_source' => 'referral',
                'preferred_property_type' => 'land',
                'preferred_locations' => 'Karen',
                'budget_min' => 90000,
                'budget_max' => 140000,
                'assigned_agent' => 'John Kamau',
                'tags' => ['Portfolio Owner', 'VIP'],
                'notes' => 'Onboarding 4 Karen ridge plots & villas under full property management mandate.',
            ],
            [
                'full_name' => 'Mercy Chepkoech',
                'company_name' => 'Rift Valley Agro Exports',
                'email' => 'mchepkoech@rvagro.ke',
                'phone' => '+254700612889',
                'contact_role' => 'prospect',
                'lifecycle_stage' => 'lead',
                'lead_source' => 'portal',
                'preferred_property_type' => 'apartment',
                'preferred_locations' => 'Kileleshwa',
                'budget_min' => 45000,
                'budget_max' => 58000,
                'assigned_agent' => 'Sarah Njeri',
                'tags' => ['2BR Apartment', 'Corporate Lease'],
                'notes' => 'Requested virtual tour and service charge breakdown.',
            ],
            [
                'full_name' => 'Ibrahim Abdullahi',
                'company_name' => 'Horn Trade Holdings',
                'email' => 'ibrahim@horntrade.com',
                'phone' => '+254720554901',
                'contact_role' => 'buyer',
                'lifecycle_stage' => 'lead',
                'lead_source' => 'social',
                'preferred_property_type' => 'commercial',
                'preferred_locations' => 'Westlands',
                'budget_min' => 100000,
                'budget_max' => 135000,
                'assigned_agent' => 'David Otieno',
                'tags' => ['Showroom', 'Q4 Expansion'],
                'notes' => 'Needs highway frontage along Waiyaki Way.',
            ],
        ];

        $savedContacts = [];
        foreach ($contacts as $cData) {
            $contact = CrmContact::firstOrNew(['email' => $cData['email']]);
            $contact->fill($cData);
            $contact->last_contacted_at = $now->copy()->subHours(rand(4, 72));
            $contact->recalculateScore();
            $contact->save();
            $savedContacts[] = $contact;
        }

        $deals = [
            [
                'contact' => $savedContacts[0],
                'title' => 'Westlands Square Suite C1-02 · 3-Yr Clinic Lease',
                'deal_type' => 'lease',
                'stage' => 'lease_drafted',
                'deal_value' => 145000,
                'commission_rate' => 8.5,
                'probability' => 85,
                'expected_close_date' => $now->copy()->addDays(6)->toDateString(),
                'assigned_agent' => 'John Kamau',
                'notes' => 'Advocates reviewing fit-out grace period clause.',
            ],
            [
                'contact' => $savedContacts[1],
                'title' => 'Kilimani Heights A1-04 · Annual Executive Lease',
                'deal_type' => 'lease',
                'stage' => 'application_submitted',
                'deal_value' => 72500,
                'commission_rate' => 7.5,
                'probability' => 65,
                'expected_close_date' => $now->copy()->addDays(10)->toDateString(),
                'assigned_agent' => 'Sarah Njeri',
                'notes' => 'CRB & employer reference verified; deposit invoice pending.',
            ],
            [
                'contact' => $savedContacts[2],
                'title' => 'Karen Ridge 4-Unit Full Management Mandate',
                'deal_type' => 'management',
                'stage' => 'won',
                'deal_value' => 380000,
                'commission_rate' => 10.0,
                'probability' => 100,
                'expected_close_date' => $now->copy()->subDays(3)->toDateString(),
                'assigned_agent' => 'John Kamau',
                'notes' => 'Signed management agreement; handover inspection complete.',
            ],
            [
                'contact' => $savedContacts[3],
                'title' => 'Kileleshwa Grove A3-02 · 2BR Residential Lease',
                'deal_type' => 'lease',
                'stage' => 'viewing_scheduled',
                'deal_value' => 50500,
                'commission_rate' => 7.5,
                'probability' => 35,
                'expected_close_date' => $now->copy()->addDays(14)->toDateString(),
                'assigned_agent' => 'Sarah Njeri',
                'notes' => 'Site viewing booked for Saturday 10:30 AM.',
            ],
            [
                'contact' => $savedContacts[4],
                'title' => 'Westlands Square Showroom Wing Inquiry',
                'deal_type' => 'lease',
                'stage' => 'inquiry',
                'deal_value' => 125000,
                'commission_rate' => 8.0,
                'probability' => 15,
                'expected_close_date' => $now->copy()->addDays(21)->toDateString(),
                'assigned_agent' => 'David Otieno',
                'notes' => 'Sent brochure & floor plan via WhatsApp.',
            ],
        ];

        foreach ($deals as $dData) {
            $c = $dData['contact'];
            unset($dData['contact']);
            $val = (float) $dData['deal_value'];
            $rate = (float) $dData['commission_rate'];
            $dData['crm_contact_id'] = $c->id;
            $dData['stage_entered_at'] = $now->copy()->subDays(rand(1, 5));
            $dData['commission_amount'] = round($val * ($rate / 100), 2);

            $deal = CrmDeal::firstOrCreate(['title' => $dData['title']], $dData);

            CrmActivity::firstOrCreate(
                ['crm_contact_id' => $c->id, 'subject' => 'Follow-up: ' . $deal->title],
                [
                    'crm_deal_id' => $deal->id,
                    'activity_type' => $deal->stage === 'viewing_scheduled' ? 'viewing' : 'call',
                    'details' => 'Confirm terms, deposit schedule, and next milestone.',
                    'outcome' => 'follow_up_needed',
                    'due_at' => $now->copy()->addHours(rand(-12, 48)),
                    'is_completed' => false,
                ]
            );
        }
    }
}