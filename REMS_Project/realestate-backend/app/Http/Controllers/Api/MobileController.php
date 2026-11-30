<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Property;
use App\Models\Invoice;
use App\Models\Lease;

class MobileController extends Controller
{
    public function properties(Request $request)
    {
        $properties = Property::withCount('units')->get();
        return response()->json(['properties' => $properties]);
    }

    public function leases(Request $request)
    {
        $leases = Lease::with(['unit.property', 'tenant'])->get();
        return response()->json(['leases' => $leases]);
    }

    public function invoices(Request $request)
    {
        // If user is a tenant, only show their invoices. If admin, show all.
        $query = Invoice::with('lease.tenant')->orderBy('due_date', 'desc');
        
        if ($request->user()->hasRole('Tenant')) {
            $query->whereHas('lease', function($q) use ($request) {
                $q->where('tenant_id', $request->user()->id);
            });
        }

        return response()->json(['invoices' => $query->get()]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }
    public function storeProperty(Request $request) {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'type' => 'required|string|in:apartment,commercial,land,townhouse',
        ]);

        $property = Property::create([
            'name' => $validated['name'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'type' => $validated['type'],
            'status' => 'active',
        ]);

        return response()->json(['message' => 'Property created successfully', 'property' => $property], 201);
    }
}
