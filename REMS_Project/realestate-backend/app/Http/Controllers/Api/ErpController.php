<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WorkOrder;
use App\Models\Vendor;
use App\Models\Property;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Hash;

class ErpController extends Controller 
{
    public function getWorkOrders() {
        $orders = WorkOrder::with(['property', 'unit', 'vendor'])->orderBy('created_at', 'desc')->get();
        return response()->json(['work_orders' => $orders]);
    }

    public function createWorkOrder(Request $request) {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'property_id' => 'nullable|integer',
            'unit_id' => 'nullable|integer',
            'priority' => 'required|string|in:low,medium,high,emergency',
        ]);
        $order = WorkOrder::create($validated);
        return response()->json(['message' => 'Work order created', 'work_order' => $order]);
    }

    public function updateWorkOrder(Request $request, $ulid) {
        $order = WorkOrder::where('ulid', $ulid)->firstOrFail();
        $validated = $request->validate([
            'vendor_id' => 'nullable|integer',
            'status' => 'required|string|in:pending,in_progress,completed',
            'cost' => 'nullable|numeric'
        ]);
        $order->update($validated);
        return response()->json(['message' => 'Work order updated', 'work_order' => $order]);
    }

    public function generateInvoice($ulid) {
        $order = WorkOrder::with(['vendor', 'property'])->where('ulid', $ulid)->firstOrFail();
        
        if ($order->status !== 'completed' || !$order->vendor_id) {
            return response()->json(['message' => 'Work order must be completed and assigned to a vendor to generate an invoice.'], 400);
        }

        $subtotal = (float) $order->cost;
        $vat = $subtotal * 0.16; // 16% Kenya VAT
        $total = $subtotal + $vat;
        
        // Generate a sequential invoice number (Format: INV-MAINT-YYYY-XXXX)
        $invoiceNumber = 'INV-MAINT-' . date('Y') . '-' . str_pad($order->id, 4, '0', STR_PAD_LEFT);
        
        // Convert amount to words (Simple implementation for Kenyan Shillings)
        $amountInWords = $this->numberToWords($total);
        
        // Immutable Ledger Hash (Acts as a digital fingerprint for the transaction)
        $ledgerHash = hash('sha256', $order->ulid . $subtotal . date('Y-m-d H:i:s'));

        $data = [
            'agencyName' => 'ACME AGENCY LTD',
            'agencyPin' => 'P051234567X',
            'agencyAddress' => '123 Waiyaki Way, Nairobi',
            'agencyEmail' => 'billing@acme.co.ke',
            'agencyPhone' => '+254 700 000 000',
            'invoiceNumber' => $invoiceNumber,
            'date' => now()->format('d/m/Y'),
            'ownerName' => $order->property->owner_name ?? 'Property Owner',
            'ownerPin' => 'A009876543Z',
            'propertyName' => $order->property->name ?? 'Property',
            'workOrderTitle' => $order->title,
            'description' => $order->description,
            'vendorName' => $order->vendor->name,
            'vendorTrade' => $order->vendor->trade,
            'subtotal' => $subtotal,
            'vat' => $vat,
            'total' => $total,
            'amountInWords' => $amountInWords,
            'ledgerHash' => $ledgerHash
        ];

        $pdf = Pdf::loadView('reports.maintenance-invoice', $data)->setPaper('a4', 'portrait');
        return $pdf->download($invoiceNumber . '.pdf');
    }

    public function getVendors() {
        return response()->json(['vendors' => Vendor::all()]);
    }

    public function createVendor(Request $request) {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trade' => 'required|string|max:255',
            'phone' => 'nullable|string',
            'email' => 'nullable|email'
        ]);
        $validated['ulid'] = (string) Str::ulid();
        $vendor = Vendor::create($validated);
        return response()->json(['message' => 'Vendor created', 'vendor' => $vendor], 201);
    }

    // Helper function to convert numbers to words
    private function numberToWords($number) {
        $formatter = new \NumberFormatter("en", \NumberFormatter::SPELLOUT);
        return ucwords($formatter->format($number));
    }
}
