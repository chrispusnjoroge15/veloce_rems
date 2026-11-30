<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\OutboxEvent;
use App\Models\Payment;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    public function receiveMpesa(Request $request): JsonResponse
    {
        $normalized = $this->normalizePayload($request);

        if ($normalized === null) {
            Log::warning('Unrecognized or non-success M-Pesa webhook payload', [
                'tenant_id' => tenant()?->getTenantKey(),
                'payload' => $request->all(),
            ]);

            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Accepted',
                'message' => 'Ignored payload',
            ], 200);
        }

        [
            'trans_id' => $transId,
            'amount' => $amount,
            'bill_ref' => $billRef,
            'checkout_request_id' => $checkoutRequestId,
            'raw_payload' => $rawPayload,
        ] = $normalized;

        if ($amount <= 0 || $transId === '') {
            Log::warning('M-Pesa callback missing valid amount or transaction reference', [
                'tenant_id' => tenant()?->getTenantKey(),
                'trans_id' => $transId,
                'amount' => $amount,
            ]);

            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Ignored',
                'message' => 'Invalid payment fields',
            ], 200);
        }

        // Fast idempotency check before acquiring DB locks
        if (Payment::where('transaction_reference', $transId)->exists()) {
            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Duplicate ignored',
                'message' => 'Already processed',
            ], 200);
        }

        try {
            DB::transaction(function () use ($transId, $amount, $billRef, $checkoutRequestId, $rawPayload) {
                // Double-check inside transaction for concurrency safety
                if (Payment::where('transaction_reference', $transId)->exists()) {
                    return;
                }

                $invoice = $this->resolveInvoiceForLock($billRef, $checkoutRequestId);

                if (! $invoice) {
                    throw new \RuntimeException("Invoice not found for BillRefNumber [{$billRef}] or CheckoutRequestID [{$checkoutRequestId}]");
                }

                $payment = Payment::create([
                    'invoice_id' => $invoice->id,
                    'amount' => $amount,
                    'payment_method' => 'M-Pesa',
                    'transaction_reference' => $transId,
                ]);

                $invoice->increment('amount_paid', $amount);
                $invoice->refresh();

                $newStatus = $invoice->amount_paid >= $invoice->amount_due ? 'paid' : 'partial';

                $invoice->update([
                    'status' => $newStatus,
                ]);

                OutboxEvent::create([
                    'id' => (string) Str::uuid(),
                    'event_type' => 'PaymentReceived',
                    'payload' => [
                        'payment_id' => $payment->id,
                        'invoice_id' => $invoice->id,
                        'amount' => (float) $payment->amount,
                        'trans_id' => $payment->transaction_reference,
                        'invoice_status' => $newStatus,
                        'raw_payload' => $rawPayload,
                    ],
                ]);
            });

            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Confirmation received successfully',
                'message' => 'Payment recorded successfully',
            ], 200);
        } catch (QueryException $e) {
            // Unique index violation (MySQL 23000 / Postgres 23505) indicates a concurrent duplicate retry
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                Log::info('Duplicate M-Pesa callback caught by unique constraint', [
                    'tenant_id' => tenant()?->getTenantKey(),
                    'transaction_reference' => $transId,
                ]);

                return response()->json([
                    'ResultCode' => 0,
                    'ResultDesc' => 'Duplicate ignored',
                    'message' => 'Already processed',
                ], 200);
            }

            Log::error('Database error processing M-Pesa webhook', [
                'tenant_id' => tenant()?->getTenantKey(),
                'transaction_reference' => $transId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error processing payment',
            ], 500);
        } catch (\Throwable $e) {
            Log::error('Failed processing M-Pesa webhook', [
                'tenant_id' => tenant()?->getTenantKey(),
                'transaction_reference' => $transId,
                'bill_ref' => $billRef,
                'checkout_request_id' => $checkoutRequestId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Error processing payment',
            ], 500);
        }
    }

    /**
     * Normalize C2B and STK Push callback formats into a uniform structure.
     * Returns null when a callback is non-success or unrecognized.
     */
    private function normalizePayload(Request $request): ?array
    {
        $payload = $request->all();

        // 1. C2B format: TransID, TransAmount, BillRefNumber
        if ($request->filled('TransID') && $request->filled('TransAmount')) {
            return [
                'trans_id' => trim((string) $request->input('TransID')),
                'amount' => (float) $request->input('TransAmount'),
                'bill_ref' => trim((string) $request->input('BillRefNumber', '')),
                'checkout_request_id' => '',
                'raw_payload' => $payload,
            ];
        }

        // 2. STK Push format: Body.stkCallback
        $stkCallback = data_get($payload, 'Body.stkCallback');
        if (is_array($stkCallback)) {
            $resultCode = (int) data_get($stkCallback, 'ResultCode', 1);
            if ($resultCode !== 0) {
                return null;
            }

            $items = collect(data_get($stkCallback, 'CallbackMetadata.Item', []))
                ->pluck('Value', 'Name');

            $receiptNumber = trim((string) ($items->get('MpesaReceiptNumber') ?? ''));
            $amount = (float) ($items->get('Amount') ?? 0);
            $checkoutRequestId = trim((string) data_get($stkCallback, 'CheckoutRequestID', ''));
            $billRef = trim((string) ($items->get('AccountReference') ?? ''));

            return [
                'trans_id' => $receiptNumber,
                'amount' => $amount,
                'bill_ref' => $billRef,
                'checkout_request_id' => $checkoutRequestId,
                'raw_payload' => $payload,
            ];
        }

        return null;
    }

    /**
     * Locate and lock the target invoice row inside a transaction.
     */
    private function resolveInvoiceForLock(string $billRef, string $checkoutRequestId): ?Invoice
    {
        if ($billRef !== '') {
            $byNumber = Invoice::where('invoice_number', $billRef)
                ->lockForUpdate()
                ->first();

            if ($byNumber) {
                return $byNumber;
            }
        }

        if ($checkoutRequestId !== '') {
            return Invoice::where('mpesa_checkout_request_id', $checkoutRequestId)
                ->lockForUpdate()
                ->first();
        }

        return null;
    }
}