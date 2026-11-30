<?php

namespace Database\Seeders;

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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ClientShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $tenants = collect([
            ['name' => 'Wanjiku Kamau', 'email' => 'wanjiku.showcase@acme.local', 'phone' => '+254712340001'],
            ['name' => 'Brian Ochieng', 'email' => 'brian.showcase@acme.local', 'phone' => '+254712340002'],
            ['name' => 'Fatuma Abdi', 'email' => 'fatuma.showcase@acme.local', 'phone' => '+254712340003'],
            ['name' => 'David Karanja', 'email' => 'david.showcase@acme.local', 'phone' => '+254712340004'],
            ['name' => 'Grace Muthoni', 'email' => 'grace.showcase@acme.local', 'phone' => '+254712340005'],
            ['name' => 'Samuel Kiprop', 'email' => 'samuel.showcase@acme.local', 'phone' => '+254712340006'],
            ['name' => 'Amina Mohamed', 'email' => 'amina.showcase@acme.local', 'phone' => '+254712340007'],
            ['name' => 'Kevin Njoroge', 'email' => 'kevin.showcase@acme.local', 'phone' => '+254712340008'],
            ['name' => 'Esther Wambui', 'email' => 'esther.showcase@acme.local', 'phone' => '+254712340009'],
            ['name' => 'Hassan Omar', 'email' => 'hassan.showcase@acme.local', 'phone' => '+254712340010'],
        ])->map(function (array $t) {
            $attrs = [
                'name' => $t['name'],
                'password' => Hash::make('password123'),
            ];
            if (Schema::hasColumn('users', 'ulid')) {
                $attrs['ulid'] = (string) Str::ulid();
            }
            if (Schema::hasColumn('users', 'phone')) {
                $attrs['phone'] = $t['phone'];
            }
            return User::firstOrCreate(['email' => $t['email']], $attrs);
        });

        $vendorSpecs = [
            ['name' => 'KPLC & Spark Electricals', 'trade' => 'Electrical', 'phone' => '+254722100201'],
            ['name' => 'Rift & Flow Plumbing Ltd', 'trade' => 'Plumbing', 'phone' => '+254722100202'],
            ['name' => 'Savanna Civil & Masonry', 'trade' => 'General Repairs', 'phone' => '+254722100203'],
            ['name' => 'Nairobi Fiber & Security', 'trade' => 'Security & IT', 'phone' => '+254722100204'],
        ];

        $vendors = collect();
        if (Schema::hasTable('vendors')) {
            $vendors = collect($vendorSpecs)->map(function (array $v) {
                $attrs = ['trade' => $v['trade']];
                if (Schema::hasColumn('vendors', 'ulid')) {
                    $attrs['ulid'] = (string) Str::ulid();
                }
                if (Schema::hasColumn('vendors', 'phone')) {
                    $attrs['phone'] = $v['phone'];
                }
                return Vendor::firstOrCreate(['name' => $v['name']], $attrs);
            });
        }

        $propertySpecs = [
            ['name' => 'Kilimani Heights Residences', 'address' => 'Argwings Kodhek Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'units' => 8, 'base_rent' => 65000],
            ['name' => 'Westlands Square Suites', 'address' => 'Waiyaki Way', 'city' => 'Nairobi', 'type' => 'commercial', 'status' => 'active', 'units' => 6, 'base_rent' => 120000],
            ['name' => 'Kileleshwa Grove Apartments', 'address' => 'Mandera Rd', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active', 'units' => 6, 'base_rent' => 48000],
            ['name' => 'Karen Ridge Villas & Plots', 'address' => 'Ngong View Ln', 'city' => 'Nairobi', 'type' => 'land', 'status' => 'active', 'units' => 4, 'base_rent' => 95000],
            ['name' => 'Ruaka Parkview Courts', 'address' => 'Limuru Rd', 'city' => 'Kiambu', 'type' => 'apartment', 'status' => 'under_maintenance', 'units' => 5, 'base_rent' => 28000],
        ];

        $createdUnits = collect();
        $createdProperties = collect();

        foreach ($propertySpecs as $pIdx => $spec) {
            $propAttrs = [
                'address' => $spec['address'],
                'city' => $spec['city'],
                'type' => $spec['type'],
                'status' => $spec['status'],
            ];
            if (Schema::hasColumn('properties', 'ulid')) {
                $propAttrs['ulid'] = (string) Str::ulid();
            }

            $property = Property::firstOrCreate(['name' => $spec['name']], $propAttrs);
            $createdProperties->push($property);

            for ($u = 1; $u <= $spec['units']; $u++) {
                $prefix = strtoupper(substr($spec['type'], 0, 1));
                $unitNumber = sprintf('%s%d-%02d', $prefix, $pIdx + 1, $u);
                $rent = $spec['base_rent'] + (($u - 1) * 2500);
                $status = ($u <= max(2, (int) floor($spec['units'] * 0.75))) ? 'occupied' : 'vacant';

                $unitAttrs = [
                    'property_id' => $property->id,
                    'rent_amount' => $rent,
                    'status' => $status,
                ];
                if (Schema::hasColumn('units', 'ulid')) {
                    $unitAttrs['ulid'] = (string) Str::ulid();
                }

                $unit = Unit::firstOrCreate(
                    ['property_id' => $property->id, 'unit_number' => $unitNumber],
                    $unitAttrs
                );
                $createdUnits->push($unit);
            }
        }

        $occupiedUnits = $createdUnits->where('status', 'occupied')->values();
        $leaseCount = min($occupiedUnits->count(), $tenants->count());

        for ($i = 0; $i < $leaseCount; $i++) {
            $unit = $occupiedUnits[$i];
            $tenant = $tenants[$i];
            $startDate = $now->copy()->subMonths(3 + ($i % 4))->startOfMonth();
            $endDate = $startDate->copy()->addYear();

            $leaseAttrs = [
                'tenant_id' => $tenant->id,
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

            $lease = Lease::firstOrCreate(['unit_id' => $unit->id], $leaseAttrs);

            // Generate 3 monthly billing cycles for analytics & receivables variety
            for ($m = 2; $m >= 0; $m--) {
                $cycleDate = $now->copy()->subMonths($m);
                $invNumber = sprintf('INV-%s-%02d', $cycleDate->format('Ym'), $i + 1);
                $amountDue = (float) $lease->rent_amount;
                $isOlder = $m > 0;
                $isPartial = ($m === 0 && $i % 3 === 1);
                $isUnpaid = ($m === 0 && $i % 4 === 2);

                $amountPaid = $isOlder ? $amountDue : ($isPartial ? round($amountDue * 0.6, 2) : ($isUnpaid ? 0.0 : $amountDue));
                $invStatus = $amountPaid >= $amountDue ? 'paid' : ($amountPaid > 0 ? 'partial' : 'pending');

                $invAttrs = [
                    'lease_id' => $lease->id,
                    'amount_due' => $amountDue,
                    'amount_paid' => $amountPaid,
                    'status' => $invStatus,
                ];
                if (Schema::hasColumn('invoices', 'ulid')) {
                    $invAttrs['ulid'] = (string) Str::ulid();
                }
                if (Schema::hasColumn('invoices', 'due_date')) {
                    $invAttrs['due_date'] = $cycleDate->copy()->day(5)->toDateString();
                }
                if (Schema::hasColumn('invoices', 'created_at')) {
                    $invAttrs['created_at'] = $cycleDate->copy()->day(1)->hour(9);
                }

                $invoice = Invoice::firstOrCreate(['invoice_number' => $invNumber], $invAttrs);

                if ($amountPaid > 0) {
                    $txnRef = sprintf('MPESA-%s-%02d', $cycleDate->format('Ym'), $i + 1);
                    $method = ($i + $m) % 3 === 0 ? 'Cash' : 'M-Pesa';
                    $paidAt = $cycleDate->copy()->day(min(26, 4 + ($i * 2)))->hour(14);

                    $payAttrs = [
                        'invoice_id' => $invoice->id,
                        'amount' => $amountPaid,
                        'payment_method' => $method,
                        'status' => 'completed',
                    ];
                    if (Schema::hasColumn('payments', 'ulid')) {
                        $payAttrs['ulid'] = (string) Str::ulid();
                    }
                    if (Schema::hasColumn('payments', 'created_at')) {
                        $payAttrs['created_at'] = $paidAt;
                    }

                    Payment::firstOrCreate(['transaction_reference' => $txnRef], $payAttrs);
                }
            }
        }

        if (Schema::hasTable('work_orders')) {
            $woTitles = [
                ['title' => 'Backup generator load test & oil service', 'desc' => 'Scheduled quarterly service ahead of peak season.', 'priority' => 'medium', 'status' => 'completed', 'cost' => 18500],
                ['title' => 'Booster pump pressure switch replacement', 'desc' => 'Upper floor water pressure dropping during evening peak.', 'priority' => 'high', 'status' => 'in_progress', 'cost' => 9200],
                ['title' => 'Perimeter CCTV & access gate calibration', 'desc' => 'Verify night-vision cameras and tenant tag readers.', 'priority' => 'medium', 'status' => 'pending', 'cost' => 6400],
                ['title' => 'Corridor LED lighting upgrade', 'desc' => 'Replace aging fixtures across east wing landings.', 'priority' => 'low', 'status' => 'completed', 'cost' => 11800],
                ['title' => 'Basement drainage & soak-pit desilting', 'desc' => 'Clear silt traps before heavy rains.', 'priority' => 'emergency', 'status' => 'in_progress', 'cost' => 24000],
                ['title' => 'Intercom handset replacement in commercial wing', 'desc' => 'Reception-to-suite voice link static.', 'priority' => 'low', 'status' => 'pending', 'cost' => 4500],
            ];

            foreach ($woTitles as $idx => $wo) {
                $vendor = $vendors->isNotEmpty() ? $vendors[$idx % $vendors->count()] : null;
                $prop = $createdProperties[$idx % max(1, $createdProperties->count())];
                $createdAt = $now->copy()->subDays($idx * 6 + 1);

                $woAttrs = [
                    'description' => $wo['desc'],
                    'priority' => $wo['priority'],
                    'status' => $wo['status'],
                    'cost' => $wo['cost'],
                ];
                if (Schema::hasColumn('work_orders', 'ulid')) {
                    $woAttrs['ulid'] = (string) Str::ulid();
                }
                if (Schema::hasColumn('work_orders', 'vendor_id') && $vendor) {
                    $woAttrs['vendor_id'] = $vendor->id;
                }
                if (Schema::hasColumn('work_orders', 'property_id') && $prop) {
                    $woAttrs['property_id'] = $prop->id;
                }
                if (Schema::hasColumn('work_orders', 'created_at')) {
                    $woAttrs['created_at'] = $createdAt;
                }

                WorkOrder::firstOrCreate(['title' => $wo['title']], $woAttrs);
            }
        }
    }
}