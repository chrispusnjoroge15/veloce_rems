<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PropertyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $type = trim((string) $request->query('type', ''));
        $status = trim((string) $request->query('status', ''));

        $query = Property::with(['units' => fn ($q) => $q->orderBy('unit_number')])
            ->orderByDesc('created_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                  ->orWhere('address', 'like', "%$search%")
                  ->orWhere('city', 'like', "%$search%")
                  ->orWhere('ulid', 'like', "%$search%")
                  ->orWhereHas('units', fn ($u) => $u->where('unit_number', 'like', "%$search%"));
            });
        }

        if ($type !== '' && strtolower($type) !== 'all') {
            $query->where('type', strtolower($type));
        }

        if ($status !== '' && strtolower($status) !== 'all') {
            $query->where('status', strtolower($status));
        }

        $properties = $query->get()->map(function (Property $p) {
            $totalUnits = $p->units->count();
            $occupiedUnits = $p->units->where('status', 'occupied')->count();
            $vacantUnits = $p->units->where('status', 'vacant')->count();
            $monthlyRent = (float) $p->units->sum('rent_amount');
            $occupiedRent = (float) $p->units->where('status', 'occupied')->sum('rent_amount');
            $occupancyRate = $totalUnits > 0 ? round(($occupiedUnits / $totalUnits) * 100, 1) : 0.0;

            return [
                'id' => $p->id,
                'ulid' => $p->ulid,
                'name' => $p->name,
                'address' => $p->address,
                'city' => $p->city,
                'type' => $p->type,
                'status' => $p->status,
                'units_count' => $totalUnits,
                'occupied_units_count' => $occupiedUnits,
                'vacant_units_count' => $vacantUnits,
                'occupancy_rate' => $occupancyRate,
                'monthly_rent_roll' => $monthlyRent,
                'occupied_rent_roll' => $occupiedRent,
                'units' => $p->units->map(fn (Unit $u) => [
                    'id' => $u->id,
                    'ulid' => $u->ulid,
                    'property_id' => $u->property_id,
                    'unit_number' => $u->unit_number,
                    'rent_amount' => (float) $u->rent_amount,
                    'status' => $u->status,
                ])->values(),
            ];
        })->values();

        return response()->json([
            'properties' => $properties,
            'data' => $properties,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'in:apartment,commercial,land'],
            'status' => ['nullable', 'string', 'in:active,under_maintenance'],
            'initial_units' => ['nullable', 'integer', 'min:0', 'max:200'],
            'default_rent' => ['nullable', 'numeric', 'min:0'],
        ]);

        $property = Property::create([
            'ulid' => (string) Str::ulid(),
            'name' => $validated['name'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'type' => strtolower($validated['type'] ?? 'apartment'),
            'status' => strtolower($validated['status'] ?? 'active'),
        ]);

        $initialUnits = (int) ($validated['initial_units'] ?? 0);
        $defaultRent = (float) ($validated['default_rent'] ?? 25000);
        for ($i = 1; $i <= $initialUnits; $i++) {
            Unit::create([
                'ulid' => (string) Str::ulid(),
                'property_id' => $property->id,
                'unit_number' => 'U' . $i,
                'rent_amount' => $defaultRent,
                'status' => 'vacant',
            ]);
        }

        return response()->json([
            'message' => 'Property created successfully.',
            'property' => $property->load('units'),
        ], 201);
    }

    public function update(Request $request, string $ulid): JsonResponse
    {
        $property = Property::where('ulid', $ulid)->firstOrFail();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['sometimes', 'required', 'string', 'max:255'],
            'city' => ['sometimes', 'required', 'string', 'max:120'],
            'type' => ['sometimes', 'required', 'string', 'in:apartment,commercial,land'],
            'status' => ['sometimes', 'required', 'string', 'in:active,under_maintenance'],
        ]);

        if (isset($validated['type'])) $validated['type'] = strtolower($validated['type']);
        if (isset($validated['status'])) $validated['status'] = strtolower($validated['status']);

        $property->update($validated);

        return response()->json([
            'message' => 'Property updated successfully.',
            'property' => $property->fresh('units'),
        ]);
    }

    public function destroy(string $ulid): JsonResponse
    {
        $property = Property::where('ulid', $ulid)->firstOrFail();
        $property->delete();

        return response()->json([
            'message' => 'Property archived successfully.',
        ]);
    }

    public function storeUnit(Request $request, string $ulid): JsonResponse
    {
        $property = Property::where('ulid', $ulid)->firstOrFail();

        $validated = $request->validate([
            'unit_number' => ['required', 'string', 'max:60'],
            'rent_amount' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', 'in:vacant,occupied,maintenance'],
        ]);

        $unit = Unit::create([
            'ulid' => (string) Str::ulid(),
            'property_id' => $property->id,
            'unit_number' => strtoupper(trim($validated['unit_number'])),
            'rent_amount' => (float) $validated['rent_amount'],
            'status' => strtolower($validated['status'] ?? 'vacant'),
        ]);

        return response()->json([
            'message' => 'Unit added successfully.',
            'unit' => $unit,
        ], 201);
    }

    public function updateUnit(Request $request, string $unitUlid): JsonResponse
    {
        $unit = Unit::where('ulid', $unitUlid)->firstOrFail();

        $validated = $request->validate([
            'unit_number' => ['sometimes', 'required', 'string', 'max:60'],
            'rent_amount' => ['sometimes', 'required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', 'string', 'in:vacant,occupied,maintenance'],
        ]);

        if (isset($validated['unit_number'])) $validated['unit_number'] = strtoupper(trim($validated['unit_number']));
        if (isset($validated['status'])) $validated['status'] = strtolower($validated['status']);

        $unit->update($validated);

        return response()->json([
            'message' => 'Unit updated successfully.',
            'unit' => $unit->fresh(),
        ]);
    }
}
