<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class RemsDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['agency', 'agent', 'property_owner', 'tenant'] as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        $userSpecs = [
            ['name' => 'Apex Realty Agency', 'email' => 'agency1@rems.test', 'phone' => '+254710000001', 'role' => 'agency'],
            ['name' => 'Savanna Estates Group', 'email' => 'agency2@rems.test', 'phone' => '+254710000002', 'role' => 'agency'],
            ['name' => 'Brian Kamau', 'email' => 'agent1@rems.test', 'phone' => '+254710000003', 'role' => 'agent'],
            ['name' => 'Faith Njeri', 'email' => 'agent2@rems.test', 'phone' => '+254710000004', 'role' => 'agent'],
            ['name' => 'David Ochieng', 'email' => 'owner1@rems.test', 'phone' => '+254710000005', 'role' => 'property_owner'],
            ['name' => 'Grace Wanjiku', 'email' => 'owner2@rems.test', 'phone' => '+254710000006', 'role' => 'property_owner'],
            ['name' => 'John Doe', 'email' => 'john@acme.com', 'phone' => '+254710000007', 'role' => 'tenant'],
            ['name' => 'Amina Hassan', 'email' => 'tenant2@rems.test', 'phone' => '+254710000008', 'role' => 'tenant'],
            ['name' => 'Peter Mwangi', 'email' => 'tenant3@rems.test', 'phone' => '+254710000009', 'role' => 'tenant'],
            ['name' => 'Lucy Atieno', 'email' => 'tenant4@rems.test', 'phone' => '+254710000010', 'role' => 'tenant'],
        ];

        $tenants = [];
        foreach ($userSpecs as $spec) {
            $user = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'ulid' => (string) Str::ulid(),
                    'name' => $spec['name'],
                    'phone' => $spec['phone'],
                    'password' => 'password123',
                    'email_verified_at' => now(),
                ]
            );
            if (empty($user->ulid)) {
                $user->update(['ulid' => (string) Str::ulid()]);
            }
            $user->syncRoles([$spec['role']]);
            if ($spec['role'] === 'tenant') {
                $tenants[] = $user;
            }
        }

        $propertySpecs = [
            ['name' => 'Westlands Heights', 'address' => 'Waiyaki Way 14', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active'],
            ['name' => 'Kilimani Crest', 'address' => 'Argwings Kodhek 88', 'city' => 'Nairobi', 'type' => 'apartment', 'status' => 'active'],
            ['name' => 'Karen Oak Plaza', 'address' => 'Ngong Road 210', 'city' => 'Nairobi', 'type' => 'commercial', 'status' => 'active'],
        ];

        $units = [];
        foreach ($propertySpecs as $pIndex => $pSpec) {
            $prop = Property::firstOrCreate(
                ['name' => $pSpec['name']],
                [
                    'ulid' => (string) Str::ulid(),
                    'address' => $pSpec['address'],
                    'city' => $pSpec['city'],
                    'type' => $pSpec['type'],
                    'status' => $pSpec['status'],
                ]
            );
            for ($u = 1; $u <= 2; $u++) {
                $unitNumber = chr(65 + $pIndex) . $u;
                $rent = (float) (($pIndex + 1) * 25000 + ($u * 5000));
                $unit = Unit::firstOrCreate(
                    ['property_id' => $prop->id, 'unit_number' => $unitNumber],
                    [
                        'ulid' => (string) Str::ulid(),
                        'rent_amount' => $rent,
                        'status' => 'occupied',
                    ]
                );
                $units[] = $unit;
            }
        }

        $invoices = [];
        foreach ($units as $idx => $unit) {
            $tenant = $tenants[$idx % count($tenants)];
            $lease = Lease::firstOrCreate(
                ['unit_id' => $unit->id, 'tenant_id' => $tenant->id],
                [
                    'ulid' => (string) Str::ulid(),
                    'start_date' => Carbon::now()->subMonths(3)->toDateString(),
                    'end_date' => Carbon::now()->addMonths(9)->toDateString(),
                    'rent_amount' => $unit->rent_amount,
                    'status' => 'active',
                ]
            );

            for ($m = 0; $m < 2; $m++) {
                $invNumber = sprintf('INV-2026-%02d%02d', $idx + 1, $m + 1);
                $dueAmount = (float) ($lease->rent_amount + ($m === 1 ? 2500 : 0));
                $invoice = Invoice::firstOrCreate(
                    ['invoice_number' => $invNumber],
                    [
                        'ulid' => (string) Str::ulid(),
                        'lease_id' => $lease->id,
                        'amount_due' => $dueAmount,
                        'amount_paid' => 0,
                        'due_date' => Carbon::now()->subDays(25 - ($idx * 3 + $m * 7))->toDateString(),
                        'status' => 'unpaid',
                    ]
                );
                $invoices[] = $invoice;
            }
        }

        for ($t = 1; $t <= 30; $t++) {
            $invoice = $invoices[($t - 1) % count($invoices)];
            $isMpesa = ($t % 2) === 1;
            $method = $isMpesa ? 'M-Pesa' : 'Cash';
            $ref = $isMpesa
                ? sprintf('QKL%07dMP', $t)
                : sprintf('CSH-2026-%04d', $t);
            $amount = (float) (2500 + (($t * 1350) % 17500));

            if (! Payment::where('transaction_reference', $ref)->exists()) {
                Payment::create([
                    'ulid' => (string) Str::ulid(),
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                    'payment_method' => $method,
                    'transaction_reference' => $ref,
                    'status' => 'completed',
                ]);

                $invoice->increment('amount_paid', $amount);
                $invoice->refresh();
                $newStatus = $invoice->amount_paid >= $invoice->amount_due
                    ? 'paid'
                    : ($invoice->amount_paid > 0 ? 'partial' : 'unpaid');
                $invoice->update(['status' => $newStatus]);
            }
        }
    }
}
