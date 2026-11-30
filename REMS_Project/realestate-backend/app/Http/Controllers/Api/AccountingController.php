<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountingController extends Controller
{
    public function getInvoices(Request $request): JsonResponse
    {
        $invoices = Invoice::with(['lease.unit.property', 'lease.tenant', 'payments'])
            ->orderByDesc('due_date')
            ->get();

        return response()->json([
            'invoices' => $invoices,
            'summary' => [
                'total_billed' => (float) $invoices->sum('amount_due'),
                'total_collected' => (float) $invoices->sum('amount_paid'),
                'outstanding' => (float) $invoices->sum(fn ($inv) => max(0, (float) $inv->amount_due - (float) $inv->amount_paid)),
            ],
        ]);
    }

    public function getPayments(Request $request): JsonResponse
    {
        $payments = Payment::with(['invoice.lease.unit.property', 'invoice.lease.tenant'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'payments' => $payments,
            'total_amount' => (float) $payments->sum('amount'),
            'mpesa_count' => $payments->where('payment_method', 'M-Pesa')->count(),
            'cash_count' => $payments->where('payment_method', 'Cash')->count(),
        ]);
    }

    public function statements(Request $request): JsonResponse
    {
        $invoices = Invoice::with(['lease.unit.property', 'lease.tenant'])
            ->orderByDesc('due_date')
            ->get()
            ->map(function ($inv) {
                $balance = max(0, (float) $inv->amount_due - (float) $inv->amount_paid);
                return [
                    'ulid' => $inv->ulid,
                    'invoice_number' => $inv->invoice_number,
                    'tenant_name' => $inv->lease?->tenant?->name ?? 'Tenant',
                    'property_name' => $inv->lease?->unit?->property?->name ?? 'Property',
                    'unit_number' => $inv->lease?->unit?->unit_number ?? '',
                    'due_date' => $inv->due_date,
                    'amount_due' => (float) $inv->amount_due,
                    'amount_paid' => (float) $inv->amount_paid,
                    'balance' => $balance,
                    'status' => $inv->status,
                ];
            });

        return response()->json(['statements' => $invoices]);
    }

    public function generateStatement(string $ulid): JsonResponse
    {
        $invoice = Invoice::with(['lease.unit.property', 'lease.tenant', 'payments'])
            ->where('ulid', $ulid)
            ->firstOrFail();

        return response()->json(['statement' => $invoice]);
    }
}