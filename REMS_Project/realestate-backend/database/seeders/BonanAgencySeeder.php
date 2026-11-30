<?php

namespace Database\Seeders;

use App\Models\CmsCustomDomain;
use App\Models\CmsListingMediaSyndication;
use App\Models\CmsSiteConfig;
use App\Models\CrmActivity;
use App\Models\CrmCase;
use App\Models\CrmContact;
use App\Models\CrmMessageLog;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BonanAgencySeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // 1. Agency Admin & 6 Agents with salted hashes (rounds=12)
        $agentsData = [
            ['name' => 'Bonan Agency Admin', 'email' => 'admin@bonanagency.co.ke', 'phone' => '+254700100000', 'role' => 'Agency Director', 'password' => 'BonanAdmin#2026!'],
            ['name' => 'Faith Wanjiru', 'email' => 'faith.agent@bonanagency.co.ke', 'phone' => '+254700100001', 'role' => 'Senior Leasing Agent', 'password' => 'BonanAgent#01!'],
            ['name' => 'Dennis Kipkoech', 'email' => 'dennis.agent@bonanagency.co.ke', 'phone' => '+254700100002', 'role' => 'Portfolio Agent', 'password' => 'BonanAgent#02!'],
            ['name' => 'Lilian Awino', 'email' => 'lilian.agent@bonanagency.co.ke', 'phone' => '+254700100003', 'role' => 'Residential Agent', 'password' => 'BonanAgent#03!'],
            ['name' => 'Kevin Mutua', 'email' => 'kevin.agent@bonanagency.co.ke', 'phone' => '+254700100004', 'role' => 'Field & Collections Agent', 'password' => 'BonanAgent#04!'],
            ['name' => 'Naomi Moraa', 'email' => 'naomi.agent@bonanagency.co.ke', 'phone' => '+254700100005', 'role' => 'Leasing & Onboarding Agent', 'password' => 'BonanAgent#05!'],
            ['name' => 'Patrick Otieno', 'email' => 'patrick.agent@bonanagency.co.ke', 'phone' => '+254700100006', 'role' => 'Maintenance & Property Agent', 'password' => 'BonanAgent#06!'],
        ];

        $agents = collect();
        foreach ($agentsData as $idx => $a) {
            $attrs = [
                'name' => $a['name'],
                'password' => Hash::make($a['password'], ['rounds' => 12]),
            ];
            if (Schema::hasColumn('users', 'ulid')) {
                $attrs['ulid'] = (string) Str::ulid();
            }
            if (Schema::hasColumn('users', 'phone')) {
                $attrs['phone'] = $a['phone'];
            }
            $user = User::updateOrCreate(['email' => $a['email']], $attrs);
            if ($idx > 0) {
                $agents->push(array_merge($a, ['user' => $user]));
            }
        }

        // 2. Property Owners (Landlords)
        $ownersData = [
            ['name' => 'Samuel Mwangi Githinji', 'email' => 'sm.githinji@bonanowners.co.ke', 'phone' => '+254711200101', 'kra' => 'A003112233L', 'password' => 'BonanOwner#101!'],
            ['name' => 'Halima Abdullahi', 'email' => 'halima.abdullahi@bonanowners.co.ke', 'phone' => '+254711200102', 'kra' => 'A003112244M', 'password' => 'BonanOwner#102!'],
            ['name' => 'George Omondi Onyango', 'email' => 'george.onyango@bonanowners.co.ke', 'phone' => '+254711200103', 'kra' => 'A003112255N', 'password' => 'BonanOwner#103!'],
            ['name' => 'Beatrice Wambui Ndungu', 'email' => 'beatrice.ndungu@bonanowners.co.ke', 'phone' => '+254711200104', 'kra' => 'A003112266P', 'password' => 'BonanOwner#104!'],
            ['name' => 'Joseph Kiplagat Bett', 'email' => 'joseph.bett@bonanowners.co.ke', 'phone' => '+254711200105', 'kra' => 'A003112277Q', 'password' => 'BonanOwner#105!'],
            ['name' => 'Grace Njeri Kamau', 'email' => 'grace.kamau@bonanowners.co.ke', 'phone' => '+254711200106', 'kra' => 'A003112288R', 'password' => 'BonanOwner#106!'],
        ];

        $owners = collect($ownersData)->map(function ($o) {
            $attrs = [
                'name' => $o['name'],
                'password' => Hash::make($o['password'], ['rounds' => 12]),
            ];
            if (Schema::hasColumn('users', 'ulid')) {
                $attrs['ulid'] = (string) Str::ulid();
            }
            if (Schema::hasColumn('users', 'phone')) {
                $attrs['phone'] = $o['phone'];
            }
            $user = User::updateOrCreate(['email' => $o['email']], $attrs);
            return array_merge($o, ['user' => $user]);
        });

        // 3. 15 Properties across 2-bedroom, 1-bedroom, bedsitter, and single rooms (100 total units: 95 occupied, 4 renovation, 1 court/vacant)
        $propertiesSpec = [
            // 2-Bedroom properties (4 properties, 24 units total)
            ['name' => 'Bonan Crest 2BR Courts', 'address' => 'Ngong Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => '2bed', 'units' => 6, 'rent' => 38000, 'owner_idx' => 0, 'agent_idx' => 0],
            ['name' => 'Bonan View 2BR Residency', 'address' => 'Kileleshwa Ring Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => '2bed', 'units' => 6, 'rent' => 42000, 'owner_idx' => 0, 'agent_idx' => 0],
            ['name' => 'Bonan Palms 2BR Apartments', 'address' => 'Ruaka Banana Rd', 'city' => 'Kiambu', 'type' => 'apartment', 'status' => 'active', 'build_type' => '2bed', 'units' => 6, 'rent' => 32000, 'owner_idx' => 1, 'agent_idx' => 1],
            ['name' => 'Bonan Ridge 2BR Homes', 'address' => 'Syokimau Katani Rd', 'city' => 'Machakos', 'type' => 'apartment', 'status' => 'active', 'build_type' => '2bed', 'units' => 6, 'rent' => 30000, 'owner_idx' => 1, 'agent_idx' => 1],

            // 1-Bedroom properties (4 properties, 28 units total)
            ['name' => 'Bonan Haven 1BR Suites', 'address' => 'Kilimani Denis Pritt Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => '1bed', 'units' => 7, 'rent' => 26000, 'owner_idx' => 2, 'agent_idx' => 2],
            ['name' => 'Bonan Metro 1BR Heights', 'address' => 'KasaranI Mwiki Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => '1bed', 'units' => 7, 'rent' => 19500, 'owner_idx' => 2, 'agent_idx' => 2],
            ['name' => 'Bonan Oasis 1BR Gardens', 'address' => 'Roysambu Lumumba Dr', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => '1bed', 'units' => 7, 'rent' => 21000, 'owner_idx' => 3, 'agent_idx' => 3],
            ['name' => 'Bonan Breeze 1BR Court', 'address' => 'Pipeline Embakasi Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => '1bed', 'units' => 7, 'rent' => 18500, 'owner_idx' => 3, 'agent_idx' => 3],

            // Bedsitter properties (4 properties, 28 units total)
            ['name' => 'Bonan Studios Bedsitters A', 'address' => 'Kahawa Sukari Station Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => 'bedsitter', 'units' => 7, 'rent' => 12500, 'owner_idx' => 4, 'agent_idx' => 4],
            ['name' => 'Bonan Studios Bedsitters B', 'address' => 'Umoja Innercore Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => 'bedsitter', 'units' => 7, 'rent' => 11500, 'owner_idx' => 4, 'agent_idx' => 4],
            ['name' => 'Bonan Loft Bedsitter Block', 'address' => 'Juja Kenyatta Hwy', 'city' => 'Kiambu', 'type' => 'apartment', 'status' => 'active', 'build_type' => 'bedsitter', 'units' => 7, 'rent' => 10500, 'owner_idx' => 5, 'agent_idx' => 5],
            ['name' => 'Bonan Nest Bedsitter Plaza', 'address' => 'Zimmerman Kamiti Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => 'bedsitter', 'units' => 7, 'rent' => 12000, 'owner_idx' => 5, 'agent_idx' => 5],

            // Single Rooms properties (3 properties, 20 units total -> total 100 units across 15 properties)
            ['name' => 'Bonan Corner Single Rooms 1', 'address' => 'Githurai 45 Market Ln', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => 'single_room', 'units' => 7, 'rent' => 5500, 'owner_idx' => 5, 'agent_idx' => 4],
            ['name' => 'Bonan Corner Single Rooms 2', 'address' => 'Kariobangi South Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => 'single_room', 'units' => 7, 'rent' => 5200, 'owner_idx' => 4, 'agent_idx' => 5],
            ['name' => 'Bonan Unity Single Rooms 3', 'address' => 'Kayole Spine Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'build_type' => 'single_room', 'units' => 6, 'rent' => 5000, 'owner_idx' => 2, 'agent_idx' => 3],
        ];

        // Exact unit status plan over 100 units: 95 occupied, 4 maintenance (renovation), 1 vacant (court case/empty)
        // Indices (0-based): 4 renovation units, 1 court-case vacant unit (unit index 99)
        $renovationIndices = [14, 39, 64, 89]; // 4 units (4%) under renovation
        $courtCaseIndex = 99;               // 1 unit (1%) court case / empty

        $allUnits = collect();
        $createdProperties = collect();
        $globalUnitIdx = 0;

        foreach ($propertiesSpec as $pIdx => $spec) {
            $propAttrs = [
                'address' => $spec['address'],
                'city' => $spec['city'],
                'type' => $spec['type'],
                'status' => $spec['status'],
            ];
            if (Schema::hasColumn('properties', 'ulid')) {
                $propAttrs['ulid'] = (string) Str::ulid();
            }
            $property = Property::updateOrCreate(['name' => $spec['name']], $propAttrs);
            $createdProperties->push(['property' => $property, 'spec' => $spec]);

            $prefix = match ($spec['build_type']) {
                '2bed' => '2B',
                '1bed' => '1B',
                'bedsitter' => 'BS',
                default => 'SR',
            };

            for ($u = 1; $u <= $spec['units']; $u++) {
                $unitNumber = sprintf('%s-%02d-%02d', $prefix, $pIdx + 1, $u);
                $status = 'occupied';
                if (in_array($globalUnitIdx, $renovationIndices, true)) {
                    $status = 'maintenance';
                } elseif ($globalUnitIdx === $courtCaseIndex) {
                    $status = 'vacant';
                }

                $unitAttrs = [
                    'property_id' => $property->id,
                    'rent_amount' => $spec['rent'],
                    'status' => $status,
                ];
                if (Schema::hasColumn('units', 'ulid')) {
                    $unitAttrs['ulid'] = (string) Str::ulid();
                }

                $unit = Unit::updateOrCreate(
                    ['property_id' => $property->id, 'unit_number' => $unitNumber],
                    $unitAttrs
                );

                $allUnits->push([
                    'unit' => $unit,
                    'property' => $property,
                    'spec' => $spec,
                    'global_idx' => $globalUnitIdx,
                ]);
                $globalUnitIdx++;
            }
        }

        // 4. Create 95 Tenants, Leases, Invoices, and Payment Transactions for occupied units
        $firstNames = ['Wanjiku', 'Brian', 'Fatuma', 'David', 'Grace', 'Samuel', 'Amina', 'Kevin', 'Esther', 'Hassan', 'Mary', 'Peter', 'Mercy', 'Daniel', 'Joyce', 'Joseph', 'Lucy', 'Stephen', 'Ann', 'Victor'];
        $lastNames = ['Kamau', 'Ochieng', 'Abdi', 'Karanja', 'Muthoni', 'Kiprop', 'Mohamed', 'Njoroge', 'Wambui', 'Omar', 'Njeri', 'Mwangi', 'Chepkoech', 'Otieno', 'Auma', 'Kimani', 'Akinyi', 'Kariuki', 'Nyambura', 'Odhiambo'];

        $occupiedEntries = $allUnits->filter(fn($item) => $item['unit']->status === 'occupied')->values();
        $tenantsList = collect();

        foreach ($occupiedEntries as $idx => $entry) {
            $unit = $entry['unit'];
            $fn = $firstNames[$idx % count($firstNames)];
            $ln = $lastNames[(int) floor($idx / count($firstNames)) % count($lastNames)];
            $fullName = "$fn $ln";
            $email = strtolower($fn . '.' . $ln . ($idx + 1) . '@bonantenants.co.ke');
            $phone = sprintf('+2547%08d', 10000000 + $idx + 1);

            $uAttrs = [
                'name' => $fullName,
                'password' => Hash::make('TenantPass#2026!', ['rounds' => 12]),
            ];
            if (Schema::hasColumn('users', 'ulid')) {
                $uAttrs['ulid'] = (string) Str::ulid();
            }
            if (Schema::hasColumn('users', 'phone')) {
                $uAttrs['phone'] = $phone;
            }
            $tenantUser = User::updateOrCreate(['email' => $email], $uAttrs);
            $tenantsList->push(['user' => $tenantUser, 'phone' => $phone, 'entry' => $entry, 'idx' => $idx]);

            $startDate = $now->copy()->subMonths(2 + ($idx % 6))->startOfMonth();
            $endDate = $startDate->copy()->addYear();
            $leaseAttrs = [
                'tenant_id' => $tenantUser->id,
                'rent_amount' => $unit->rent_amount,
                'status' => 'active',
            ];
            if (Schema::hasColumn('leases', 'ulid')) {
                $leaseAttrs['ulid'] = (string) Str::ulid();
            }
            if (Schema::hasColumn('leases', 'start_date')) {
                $leaseAttrs['start_date'] = $startDate->toDateString();
            }
            if (Schema::hasColumn('leases', 'end_date')) {
                $leaseAttrs['end_date'] = $endDate->toDateString();
            }
            $lease = Lease::updateOrCreate(['unit_id' => $unit->id], $leaseAttrs);

            // Generate 2 monthly invoices & payment transactions per active lease
            for ($m = 1; $m >= 0; $m--) {
                $cycle = $now->copy()->subMonths($m);
                $invNo = sprintf('BON-%s-%03d', $cycle->format('Ym'), $idx + 1);
                $due = (float) $unit->rent_amount;
                $paid = ($m === 1) ? $due : (($idx % 5 === 0) ? round($due * 0.5, 2) : (($idx % 9 === 0) ? 0.0 : $due));
                $status = $paid >= $due ? 'paid' : ($paid > 0 ? 'partial' : 'pending');

                $invAttrs = [
                    'lease_id' => $lease->id,
                    'amount_due' => $due,
                    'amount_paid' => $paid,
                    'status' => $status,
                ];
                if (Schema::hasColumn('invoices', 'ulid')) {
                    $invAttrs['ulid'] = (string) Str::ulid();
                }
                if (Schema::hasColumn('invoices', 'due_date')) {
                    $invAttrs['due_date'] = $cycle->copy()->day(5)->toDateString();
                }
                if (Schema::hasColumn('invoices', 'created_at')) {
                    $invAttrs['created_at'] = $cycle->copy()->day(1)->hour(8);
                }
                $invoice = Invoice::updateOrCreate(['invoice_number' => $invNo], $invAttrs);

                if ($paid > 0) {
                    $txnRef = sprintf('BNPAY-%s-%03d', $cycle->format('Ym'), $idx + 1);
                    $method = match (($idx + $m) % 3) {
                        0 => 'M-Pesa',
                        1 => 'Bank',
                        default => 'Cash',
                    };
                    $payAttrs = [
                        'invoice_id' => $invoice->id,
                        'amount' => $paid,
                        'payment_method' => $method,
                        'status' => 'completed',
                    ];
                    if (Schema::hasColumn('payments', 'ulid')) {
                        $payAttrs['ulid'] = (string) Str::ulid();
                    }
                    if (Schema::hasColumn('payments', 'created_at')) {
                        $payAttrs['created_at'] = $cycle->copy()->day(min(25, 3 + ($idx % 20)))->hour(11);
                    }
                    Payment::updateOrCreate(['transaction_reference' => $txnRef], $payAttrs);
                }
            }
        }

        // 5. Vendors & Renovation / Maintenance Work Orders (including the 4 renovation units & 1 court/empty unit)
        $vendors = collect();
        if (Schema::hasTable('vendors')) {
            $vSpecs = [
                ['name' => 'Bonan Renovations & Fitouts', 'trade' => 'Renovation', 'phone' => '+254722300101'],
                ['name' => 'Nairobi Legal & Conveyancing Chambers', 'trade' => 'Legal', 'phone' => '+254722300102'],
                ['name' => 'AquaFlow Plumbing & Tiling', 'trade' => 'Plumbing', 'phone' => '+254722300103'],
                ['name' => 'VoltEdge Electricals', 'trade' => 'Electrical', 'phone' => '+254722300104'],
            ];
            $vendors = collect($vSpecs)->map(function ($v) {
                $attrs = ['trade' => $v['trade']];
                if (Schema::hasColumn('vendors', 'ulid')) {
                    $attrs['ulid'] = (string) Str::ulid();
                }
                if (Schema::hasColumn('vendors', 'phone')) {
                    $attrs['phone'] = $v['phone'];
                }
                return Vendor::updateOrCreate(['name' => $v['name']], $attrs);
            });
        }

        if (Schema::hasTable('work_orders')) {
            foreach ($allUnits as $entry) {
                $unit = $entry['unit'];
                $prop = $entry['property'];
                if ($unit->status === 'maintenance') {
                    $title = "Renovation Refurbishment - {$prop->name} {$unit->unit_number}";
                    $woAttrs = [
                        'description' => 'Full interior repainting, floor tile replacement, and plumbing fixture upgrade (4% renovation vacancy bucket).',
                        'priority' => 'high',
                        'status' => 'in_progress',
                        'cost' => 45000,
                    ];
                    if (Schema::hasColumn('work_orders', 'ulid')) {
                        $woAttrs['ulid'] = (string) Str::ulid();
                    }
                    if (Schema::hasColumn('work_orders', 'vendor_id') && $vendors->isNotEmpty()) {
                        $woAttrs['vendor_id'] = $vendors->first()->id;
                    }
                    if (Schema::hasColumn('work_orders', 'property_id')) {
                        $woAttrs['property_id'] = $prop->id;
                    }
                    WorkOrder::updateOrCreate(['title' => $title], $woAttrs);
                } elseif ($entry['global_idx'] === $courtCaseIndex) {
                    $title = "Court Case & Possession Hold - {$prop->name} {$unit->unit_number}";
                    $woAttrs = [
                        'description' => 'Unit vacant pending court eviction/possession order resolution and empty handover inspection (1% court/empty bucket).',
                        'priority' => 'urgent',
                        'status' => 'pending',
                        'cost' => 15000,
                    ];
                    if (Schema::hasColumn('work_orders', 'ulid')) {
                        $woAttrs['ulid'] = (string) Str::ulid();
                    }
                    if (Schema::hasColumn('work_orders', 'vendor_id') && $vendors->count() > 1) {
                        $woAttrs['vendor_id'] = $vendors->get(1)->id;
                    }
                    if (Schema::hasColumn('work_orders', 'property_id')) {
                        $woAttrs['property_id'] = $prop->id;
                    }
                    WorkOrder::updateOrCreate(['title' => $title], $woAttrs);
                }
            }
        }

        // 6. CRM Contacts & Cases for ALL Individuals (6 agents, 6 owners, 95 tenants)
        if (Schema::hasTable('crm_contacts')) {
            foreach ($agents as $ag) {
                $c = CrmContact::updateOrCreate(
                    ['email' => $ag['email']],
                    [
                        'full_name' => $ag['name'],
                        'company_name' => 'Bonan Agency',
                        'phone' => $ag['phone'],
                        'contact_role' => 'agent',
                        'lifecycle_stage' => 'active_client',
                        'lead_source' => 'internal',
                        'assigned_agent' => $ag['name'],
                        'tags' => ['Bonan Agent', $ag['role']],
                        'notes' => "{$ag['role']} at Bonan Agency managing assigned properties, leases, and collections.",
                    ]
                );
                if (Schema::hasTable('crm_activities')) {
                    CrmActivity::firstOrCreate(
                        ['crm_contact_id' => $c->id, 'subject' => 'Monthly Portfolio & Occupancy Review'],
                        [
                            'activity_type' => 'note',
                            'outcome' => 'completed',
                            'notes' => 'Reviewed 95% portfolio occupancy, 4% renovation works, and 1% court-case unit.',
                            'occurred_at' => $now->copy()->subDays(2),
                        ]
                    );
                }
            }

            foreach ($owners as $idx => $own) {
                $agentName = $agents[$idx % $agents->count()]['name'];
                $c = CrmContact::updateOrCreate(
                    ['email' => $own['email']],
                    [
                        'full_name' => $own['name'],
                        'company_name' => 'Bonan Landlord Portfolio',
                        'phone' => $own['phone'],
                        'kra_pin' => $own['kra'],
                        'contact_role' => 'landlord',
                        'lifecycle_stage' => 'active_client',
                        'lead_source' => 'referral',
                        'assigned_agent' => $agentName,
                        'tags' => ['Property Owner', 'Bonan Agency'],
                        'notes' => 'Property owner under Bonan Agency management with monthly net rent statements.',
                    ]
                );
                if (Schema::hasTable('crm_cases')) {
                    CrmCase::firstOrCreate(
                        ['crm_contact_id' => $c->id, 'title' => 'Monthly Owner Statement & Remittance Schedule'],
                        [
                            'case_type' => 'owner_statement',
                            'description' => 'Automated monthly rent collection summary and agency management fee reconciliation.',
                            'priority' => 'medium',
                            'status' => 'open',
                        ]
                    );
                }
            }

            foreach ($tenantsList as $t) {
                $entry = $t['entry'];
                $prop = $entry['property'];
                $unit = $entry['unit'];
                $spec = $entry['spec'];
                $agentName = $agents[$spec['agent_idx'] % $agents->count()]['name'];

                $c = CrmContact::updateOrCreate(
                    ['email' => $t['user']->email],
                    [
                        'full_name' => $t['user']->name,
                        'company_name' => "{$prop->name} ({$unit->unit_number})",
                        'phone' => $t['phone'],
                        'contact_role' => 'tenant',
                        'lifecycle_stage' => 'active_client',
                        'lead_source' => 'website',
                        'preferred_property_type' => $spec['build_type'],
                        'preferred_locations' => $prop->city,
                        'budget_min' => $spec['rent'],
                        'budget_max' => $spec['rent'],
                        'assigned_agent' => $agentName,
                        'tags' => ['Tenant', strtoupper($spec['build_type']), $prop->city],
                        'notes' => "Active tenant in {$prop->name} unit {$unit->unit_number} ({$spec['build_type']}) at KES {$spec['rent']}/mo.",
                    ]
                );

                if (Schema::hasTable('crm_message_logs') && $t['idx'] < 12) {
                    CrmMessageLog::firstOrCreate(
                        ['crm_contact_id' => $c->id, 'subject' => 'Bonan Agency Rent & Lease Confirmation'],
                        [
                            'channel' => 'sms',
                            'campaign_type' => 'lease_welcome',
                            'recipient' => $t['phone'],
                            'body' => "Hello {$t['user']->name}, your lease for {$prop->name} {$unit->unit_number} is active with Bonan Agency.",
                            'status' => 'sent',
                            'provider_ref' => 'BON-SMS-' . ($t['idx'] + 1),
                        ]
                    );
                }
            }
        }

        // 7. CMS & Marketing Showcase for Bonan Agency
        if (Schema::hasTable('cms_site_configs')) {
            CmsSiteConfig::updateOrCreate(
                ['site_name' => 'Bonan Agency Property Portfolio'],
                [
                    'template_key' => 'modern_editorial',
                    'primary_color' => '#1E3A8A',
                    'accent_color' => '#059669',
                    'default_locale' => 'en',
                    'supported_locales' => ['en', 'sw'],
                    'hero_headline' => 'Bonan Agency · 15 Managed Properties & 95% Occupancy',
                    'hero_subheadline' => '2-Bedroom, 1-Bedroom, Bedsitters & Single Rooms managed by 6 dedicated agents.',
                    'seo_meta_title' => 'Bonan Agency · Rentals, Property Management & Listings',
                    'seo_meta_description' => '15 properties across 2-bedroom, 1-bedroom, bedsitter, and single room builds managed by Bonan Agency.',
                    'seo_keywords' => 'Bonan Agency, 2 bedroom, 1 bedroom, bedsitter, single rooms, Nairobi rentals',
                    'email_provider' => 'brevo',
                    'email_list_id' => 'bonan-agency-leads',
                    'email_marketing_active' => true,
                    'is_published' => true,
                ]
            );
        }

        if (Schema::hasTable('cms_custom_domains')) {
            CmsCustomDomain::updateOrCreate(
                ['domain' => 'portal.bonanagency.co.ke'],
                [
                    'domain_type' => 'custom',
                    'locale_default' => 'en',
                    'dns_target' => 'cname.bonanagency.co.ke',
                    'ssl_status' => 'provisioned',
                    'is_verified' => true,
                    'is_primary' => true,
                    'verified_at' => $now,
                ]
            );
        }

        if (Schema::hasTable('cms_listing_media_syndications')) {
            foreach ($createdProperties->take(4) as $idx => $pItem) {
                $prop = $pItem['property'];
                $spec = $pItem['spec'];
                CmsListingMediaSyndication::updateOrCreate(
                    ['slug' => Str::slug($prop->name) . '-' . ($idx + 1)],
                    [
                        'property_name' => $prop->name,
                        'unit_label' => strtoupper($spec['build_type']) . ' Standard Unit',
                        'price_amount' => $spec['rent'],
                        'tour_360_url' => 'https://kuula.co/post/bonan-' . ($idx + 1),
                        'video_tour_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                        'seo_title' => "{$prop->name} · {$spec['build_type']} in {$prop->city}",
                        'seo_description' => "Managed by Bonan Agency at {$prop->address}, {$prop->city}.",
                        'syndication_channels' => ['bonan_portal', 'buyrentkenya', 'property24'],
                        'syndication_status' => 'synced',
                        'last_synced_at' => $now,
                    ]
                );
            }
        }
    }
}
