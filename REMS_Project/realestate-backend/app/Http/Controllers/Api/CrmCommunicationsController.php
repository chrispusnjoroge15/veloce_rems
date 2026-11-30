<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmActivity;
use App\Models\CrmCase;
use App\Models\CrmContact;
use App\Models\CrmMessageLog;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\SimplePdfGenerator;
use App\Services\SmsGatewayService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CrmCommunicationsController extends Controller
{
    public function __construct(private readonly SmsGatewayService $smsGateway)
    {
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', trim($phone)) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '254' . substr($digits, 1);
        }
        return '+' . $digits;
    }

    public static function computeContactArrears(CrmContact $contact): array
    {
        $matchedUser = null;
        if (!empty($contact->email)) {
            $matchedUser = User::whereRaw('LOWER(email) = ?', [strtolower((string) $contact->email)])->first();
        }
        if (!$matchedUser && !empty($contact->full_name)) {
            $matchedUser = User::whereRaw('LOWER(name) = ?', [strtolower((string) $contact->full_name)])->first();
        }

        $totalBilled = 0.0;
        $totalPaid = 0.0;

        if ($matchedUser && Schema::hasTable('leases') && Schema::hasTable('invoices')) {
            $leaseIds = Lease::where('tenant_id', $matchedUser->id)->pluck('id');
            if ($leaseIds->isNotEmpty()) {
                $invoices = Invoice::whereIn('lease_id', $leaseIds)->get();
                $totalBilled = (float) $invoices->sum('amount_due');
                $totalPaid = (float) $invoices->sum('amount_paid');
            }
        }

        $arrears = max(0.0, round($totalBilled - $totalPaid, 2));

        return [
            'total_billed' => round($totalBilled, 2),
            'total_paid' => round($totalPaid, 2),
            'arrears' => $arrears,
            'has_arrears' => $arrears > 0.0,
        ];
    }

    public function sendDirectEmail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contact_ulid' => 'nullable|string|exists:crm_contacts,ulid',
            'to_email' => 'required|email',
            'recipient_name' => 'nullable|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        $contact = !empty($data['contact_ulid'])
            ? CrmContact::where('ulid', $data['contact_ulid'])->first()
            : CrmContact::whereRaw('LOWER(email) = ?', [strtolower($data['to_email'])])->first();

        $body = $this->renderTemplate($data['body'], $contact, $data['recipient_name'] ?? null);
        $status = 'sent';

        try {
            if (config('mail.default') && config('mail.default') !== 'log') {
                Mail::raw($body, function ($message) use ($data) {
                    $message->to($data['to_email'])->subject($data['subject']);
                });
            } else {
                $status = 'queued_local';
            }
        } catch (\Throwable $e) {
            $status = 'queued_local';
        }

        $log = CrmMessageLog::create([
            'crm_contact_id' => $contact?->id,
            'channel' => 'email',
            'campaign_type' => 'direct',
            'recipient' => strtolower(trim($data['to_email'])),
            'subject' => $data['subject'],
            'body' => $body,
            'status' => $status,
            'provider_ref' => 'EML-' . strtoupper(Str::random(8)),
        ]);

        if ($contact) {
            $contact->update(['last_contacted_at' => now()]);
            CrmActivity::create([
                'crm_contact_id' => $contact->id,
                'activity_type' => 'email',
                'subject' => 'Email: ' . $data['subject'],
                'details' => Str::limit($body, 180),
                'outcome' => 'offer_made',
                'is_completed' => true,
                'completed_at' => now(),
            ]);
        }

        return response()->json(['log' => $log, 'status' => $status], 201);
    }

    public function sendMassCampaign(Request $request): JsonResponse
    {
        $data = $request->validate([
            'channel' => 'required|in:sms,whatsapp',
            'role_filter' => 'nullable|string|max:50',
            'contact_ulids' => 'nullable|array',
            'extra_phones' => 'nullable|string',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string',
        ]);

        $query = CrmContact::query()->whereNotNull('phone')->where('phone', '!=', '');
        if (!empty($data['contact_ulids'])) {
            $query->whereIn('ulid', $data['contact_ulids']);
        } elseif (!empty($data['role_filter']) && $data['role_filter'] !== 'all') {
            $query->where('contact_role', $data['role_filter']);
        }

        $recipients = $query->get();
        $logs = [];

        foreach ($recipients as $contact) {
            $phone = self::normalizePhone((string) $contact->phone) ?: (string) $contact->phone;
            $rendered = $this->renderTemplate($data['message'], $contact);

            if ($data['channel'] === 'sms') {
                $dispatch = $this->smsGateway->sendSms($phone, $rendered);
                $status = $dispatch['status'];
                $ref = $dispatch['ref'];
                $actionUrl = null;
            } else {
                $status = 'free_wa_link_ready';
                $ref = 'WA-FREE-' . strtoupper(Str::random(8));
                $actionUrl = $this->smsGateway->buildFreeWhatsappLink($phone, $rendered);
            }

            $logs[] = CrmMessageLog::create([
                'crm_contact_id' => $contact->id,
                'channel' => $data['channel'],
                'campaign_type' => $data['channel'] === 'sms' ? 'mass_sms' : 'mass_whatsapp',
                'recipient' => $phone,
                'subject' => $data['subject'] ?? strtoupper($data['channel']) . ' Broadcast',
                'body' => $rendered,
                'action_url' => $actionUrl,
                'status' => $status,
                'provider_ref' => $ref,
            ]);

            $contact->update(['last_contacted_at' => now()]);
        }

        if (!empty($data['extra_phones'])) {
            $rawPhones = preg_split('/[\s,;]+/', trim($data['extra_phones'])) ?: [];
            foreach (array_unique(array_filter($rawPhones)) as $rawPhone) {
                $phone = self::normalizePhone($rawPhone) ?: $rawPhone;
                $rendered = $this->renderTemplate($data['message'], null);

                if ($data['channel'] === 'sms') {
                    $dispatch = $this->smsGateway->sendSms($phone, $rendered);
                    $status = $dispatch['status'];
                    $ref = $dispatch['ref'];
                    $actionUrl = null;
                } else {
                    $status = 'free_wa_link_ready';
                    $ref = 'WA-FREE-' . strtoupper(Str::random(8));
                    $actionUrl = $this->smsGateway->buildFreeWhatsappLink($phone, $rendered);
                }

                $logs[] = CrmMessageLog::create([
                    'crm_contact_id' => null,
                    'channel' => $data['channel'],
                    'campaign_type' => $data['channel'] === 'sms' ? 'mass_sms' : 'mass_whatsapp',
                    'recipient' => $phone,
                    'subject' => $data['subject'] ?? strtoupper($data['channel']) . ' Broadcast',
                    'body' => $rendered,
                    'action_url' => $actionUrl,
                    'status' => $status,
                    'provider_ref' => $ref,
                ]);
            }
        }

        return response()->json([
            'dispatched_count' => count($logs),
            'channel' => $data['channel'],
            'logs' => $logs,
        ], 201);
    }

    public function batchSearch(Request $request): JsonResponse
    {
        $rawQuery = (string) $request->query('q', '');
        $tokens = collect(preg_split('/[\r\n,;]+/', $rawQuery) ?: [])
            ->map(fn($t) => strtolower(trim($t)))
            ->filter()
            ->unique()
            ->values();

        $query = CrmContact::withCount(['deals', 'activities', 'cases', 'messages']);

        if ($tokens->isNotEmpty()) {
            $query->where(function ($outer) use ($tokens) {
                foreach ($tokens as $token) {
                    $outer->orWhere(function ($q) use ($token) {
                        $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$token}%"])
                            ->orWhereRaw('LOWER(COALESCE(company_name, \'\')) LIKE ?', ["%{$token}%"])
                            ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', ["%{$token}%"])
                            ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', ["%{$token}%"])
                            ->orWhereRaw('LOWER(COALESCE(kra_pin, \'\')) LIKE ?', ["%{$token}%"])
                            ->orWhereRaw('LOWER(COALESCE(preferred_locations, \'\')) LIKE ?', ["%{$token}%"])
                            ->orWhereRaw('LOWER(COALESCE(assigned_agent, \'\')) LIKE ?', ["%{$token}%"])
                            ->orWhereRaw('LOWER(contact_role) LIKE ?', ["%{$token}%"]);
                    });
                }
            });
        }

        $contacts = $query->orderBy('full_name')->get()->map(function (CrmContact $c) {
            $arr = self::computeContactArrears($c);
            $c->setAttribute('arrears_amount', $arr['arrears']);
            $c->setAttribute('has_arrears', $arr['has_arrears']);
            return $c;
        });

        return response()->json([
            'tokens' => $tokens,
            'count' => $contacts->count(),
            'results' => $contacts,
        ]);
    }

    public function clientDossier(string $ulid): JsonResponse
    {
        $contact = CrmContact::with(['deals', 'activities', 'cases', 'messages'])->where('ulid', $ulid)->firstOrFail();

        $matchedUser = null;
        if (!empty($contact->email)) {
            $matchedUser = User::whereRaw('LOWER(email) = ?', [strtolower((string) $contact->email)])->first();
        }
        if (!$matchedUser && !empty($contact->full_name)) {
            $matchedUser = User::whereRaw('LOWER(name) = ?', [strtolower((string) $contact->full_name)])->first();
        }

        $leases = collect();
        $invoices = collect();
        $payments = collect();
        $complaints = collect();

        if ($matchedUser && Schema::hasTable('leases')) {
            $leases = Lease::with('unit.property')->where('tenant_id', $matchedUser->id)->get();
            $leaseIds = $leases->pluck('id');
            if ($leaseIds->isNotEmpty() && Schema::hasTable('invoices')) {
                $invoices = Invoice::whereIn('lease_id', $leaseIds)->latest()->get();
                $invoiceIds = $invoices->pluck('id');
                if ($invoiceIds->isNotEmpty() && Schema::hasTable('payments')) {
                    $payments = Payment::whereIn('invoice_id', $invoiceIds)->latest()->get();
                }
            }
        }

        if (Schema::hasTable('work_orders')) {
            $needle = strtolower((string) $contact->full_name);
            $complaints = WorkOrder::whereRaw('LOWER(title) LIKE ? OR LOWER(COALESCE(description, \'\')) LIKE ?', ["%{$needle}%", "%{$needle}%"])
                ->latest()
                ->get();
        }

        $totalBilled = (float) $invoices->sum('amount_due');
        $totalPaid = (float) $invoices->sum('amount_paid');
        $arrears = max(0.0, round($totalBilled - $totalPaid, 2));
        $onTimeScore = $totalBilled > 0 ? round(($totalPaid / $totalBilled) * 100, 1) : 100.0;

        $crmCases = $contact->cases;
        $payPlans = $crmCases->where('case_type', 'payment_plan')->values();

        return response()->json([
            'contact' => $contact,
            'analytics' => [
                'total_billed' => round($totalBilled, 2),
                'total_paid' => round($totalPaid, 2),
                'arrears' => $arrears,
                'has_arrears' => $arrears > 0.0,
                'collection_rate' => $onTimeScore,
                'leases_count' => $leases->count(),
                'payments_count' => $payments->count(),
                'open_cases_count' => $crmCases->whereIn('status', ['open', 'in_review'])->count(),
                'complaints_count' => $crmCases->where('case_type', 'complaint')->count() + $complaints->count(),
                'active_pay_plans' => $payPlans->count(),
                'messages_sent' => $contact->messages->count(),
            ],
            'leases' => $leases,
            'invoices' => $invoices,
            'payments' => $payments,
            'cases' => $crmCases,
            'payment_plans' => $payPlans,
            'work_orders' => $complaints,
            'messages' => $contact->messages()->latest()->limit(30)->get(),
        ]);
    }

    public function downloadClientHistoryPdf(string $ulid): Response
    {
        $contact = CrmContact::with(['deals', 'activities', 'cases', 'messages'])->where('ulid', $ulid)->firstOrFail();
        $arr = self::computeContactArrears($contact);

        $lines = [
            'Generated: ' . Carbon::now()->format('Y-m-d H:i') . ' | Client ULID: ' . $contact->ulid,
            'Name: ' . $contact->full_name . ($contact->company_name ? ' (' . $contact->company_name . ')' : ''),
            'Role: ' . strtoupper((string) $contact->contact_role) . ' | Stage: ' . strtoupper((string) $contact->lifecycle_stage) . ' | Score: ' . $contact->lead_score . '/100',
            'Phone: ' . ($contact->phone ?: 'N/A') . ' | Email: ' . ($contact->email ?: 'N/A') . ' | KRA PIN: ' . ($contact->kra_pin ?: 'N/A'),
            'Agreement Type: ' . strtoupper((string) ($contact->occupancy_type ?: 'rental')) . ' | Start Date: ' . ($contact->lease_start_date ? $contact->lease_start_date->format('Y-m-d') : 'N/A') . ' | Billing Day: ' . ($contact->billing_day ?: 5),
            '--------------------------------------------------------------------------------',
            'FINANCIAL & ARREARS SUMMARY',
            'Total Billed: KES ' . number_format($arr['total_billed'], 2) . ' | Total Paid: KES ' . number_format($arr['total_paid'], 2),
            'Arrears Balance: KES ' . number_format($arr['arrears'], 2) . ($arr['has_arrears'] ? ' [WARNING: IN ARREARS]' : ' [CLEAR]'),
            'Payment Plan Summary: ' . ($contact->payment_plan_summary ?: 'None active'),
            '--------------------------------------------------------------------------------',
            'CASES, COMPLAINTS & PAYMENT PLANS (' . $contact->cases->count() . ')',
        ];

        foreach ($contact->cases->take(10) as $cs) {
            $lines[] = '[' . strtoupper($cs->case_type) . ' - ' . strtoupper($cs->status) . '] ' . $cs->title . ($cs->agreed_installment > 0 ? ' (KES ' . number_format((float) $cs->agreed_installment, 2) . ')' : '');
        }

        $lines[] = '--------------------------------------------------------------------------------';
        $lines[] = 'RECENT ACTIVITIES (' . $contact->activities->count() . ') & MESSAGES (' . $contact->messages->count() . ')';

        foreach ($contact->activities->take(8) as $act) {
            $lines[] = 'Activity [' . strtoupper($act->activity_type) . ']: ' . $act->subject . ($act->outcome ? ' -> ' . $act->outcome : '');
        }

        foreach ($contact->messages->take(8) as $msg) {
            $lines[] = 'Message [' . strtoupper($msg->channel) . ' / ' . $msg->status . ']: ' . ($msg->subject ?: 'Notice') . ' -> ' . Str::limit((string) $msg->body, 75);
        }

        $pdfBytes = SimplePdfGenerator::fromLines('Client History Summary - ' . $contact->full_name, $lines);
        $safeSlug = Str::slug((string) $contact->full_name) ?: 'client';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $safeSlug . '-history-summary.pdf"',
            'Content-Length' => (string) strlen($pdfBytes),
        ]);
    }

    public function storeCase(Request $request, string $ulid): JsonResponse
    {
        $contact = CrmContact::where('ulid', $ulid)->firstOrFail();
        $data = $request->validate([
            'case_type' => 'required|in:complaint,payment_plan,dispute,billing_query',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'status' => 'nullable|in:open,in_review,resolved,closed',
            'agreed_installment' => 'nullable|numeric|min:0',
            'next_installment_date' => 'nullable|date',
        ]);

        $case = CrmCase::create([
            'crm_contact_id' => $contact->id,
            'case_type' => $data['case_type'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
            'status' => $data['status'] ?? 'open',
            'agreed_installment' => $data['agreed_installment'] ?? 0,
            'next_installment_date' => $data['next_installment_date'] ?? null,
        ]);

        if ($data['case_type'] === 'payment_plan') {
            $contact->update([
                'payment_plan_summary' => $data['title'] . ' (' . number_format((float) ($data['agreed_installment'] ?? 0), 2) . ' KES)',
            ]);
        }

        return response()->json(['case' => $case], 201);
    }

    public function updateLeaseReminderConfig(Request $request, string $ulid): JsonResponse
    {
        $contact = CrmContact::where('ulid', $ulid)->firstOrFail();

        $data = $request->validate([
            'occupancy_type' => 'nullable|in:rental,lease',
            'lease_start_date' => 'nullable|date',
            'billing_day' => 'nullable|integer|min:1|max:31',
            'reminder_days_before' => 'nullable|integer|min:0|max:30',
            'auto_whatsapp_enabled' => 'nullable|boolean',
            'whatsapp_template' => 'nullable|string',
        ]);

        $contact->fill($data);
        if (!empty($data['lease_start_date']) && empty($data['billing_day'])) {
            $contact->billing_day = Carbon::parse($data['lease_start_date'])->day;
        }
        $contact->next_whatsapp_reminder_at = $contact->auto_whatsapp_enabled ? $contact->computeNextReminderAt() : null;
        $contact->save();

        return response()->json([
            'contact' => $contact->fresh(),
            'preview_message' => $this->buildLeaseReminderText($contact),
        ]);
    }

    public function runLeaseReminders(Request $request): JsonResponse
    {
        $forceAll = $request->boolean('force_all', false);
        $targetUlid = $request->input('contact_ulid');
        $occFilter = strtolower((string) $request->input('occupancy_type', 'all'));

        $query = CrmContact::query()
            ->where('auto_whatsapp_enabled', true)
            ->whereNotNull('lease_start_date')
            ->whereNotNull('phone')
            ->where('phone', '!=', '');

        if (!empty($targetUlid)) {
            $query->where('ulid', $targetUlid);
        } elseif (in_array($occFilter, ['rental', 'lease'], true)) {
            $query->where('occupancy_type', $occFilter);
        }

        if (!$forceAll) {
            $query->where(function ($q) {
                $q->whereNull('next_whatsapp_reminder_at')
                    ->orWhere('next_whatsapp_reminder_at', '<=', now());
            });
        }

        $contacts = $query->get();
        $sentLogs = [];

        foreach ($contacts as $contact) {
            $msg = $this->buildLeaseReminderText($contact);
            $occLabel = strtolower((string) ($contact->occupancy_type ?: 'rental')) === 'lease' ? 'lease' : 'rental';
            $waLink = $this->smsGateway->buildFreeWhatsappLink((string) $contact->phone, $msg);

            $sentLogs[] = CrmMessageLog::create([
                'crm_contact_id' => $contact->id,
                'channel' => 'whatsapp',
                'campaign_type' => 'monthly_' . $occLabel . '_reminder',
                'recipient' => (string) $contact->phone,
                'subject' => 'Monthly ' . ucfirst($occLabel) . ' Reminder',
                'body' => $msg,
                'action_url' => $waLink,
                'status' => 'free_wa_link_ready',
                'provider_ref' => 'WA-FREE-' . strtoupper(Str::random(8)),
            ]);

            $nextDate = $contact->computeNextReminderAt();
            if ($nextDate && $nextDate->lte(now())) {
                $nextDate = $nextDate->addMonthNoOverflow();
            }
            $contact->update([
                'last_contacted_at' => now(),
                'next_whatsapp_reminder_at' => $nextDate,
            ]);
        }

        return response()->json([
            'triggered_count' => count($sentLogs),
            'logs' => $sentLogs,
        ]);
    }

    private function buildLeaseReminderText(CrmContact $contact): string
    {
        $template = trim((string) $contact->whatsapp_template);
        if ($template === '') {
            $template = 'Hello {name}, monthly {occupancy_type} reminder: your agreement (started {lease_start}) is due on day {due_day}. Amount: KES {rent}. Thank you.';
        }
        return $this->renderTemplate($template, $contact);
    }

    private function renderTemplate(string $template, ?CrmContact $contact, ?string $fallbackName = null): string
    {
        $name = $contact?->full_name ?? $fallbackName ?? 'Valued Client';
        $company = $contact?->company_name ?? '';
        $rent = $contact && (float) $contact->budget_max > 0 ? number_format((float) $contact->budget_max, 2) : 'as per agreement';
        $leaseStart = $contact?->lease_start_date ? $contact->lease_start_date->format('d M Y') : 'N/A';
        $dueDay = (string) ($contact?->billing_day ?? 5);
        $occType = $contact && strtolower((string) ($contact->occupancy_type ?: 'rental')) === 'lease' ? 'lease' : 'rental';

        return str_replace(
            ['{name}', '{company}', '{rent}', '{lease_start}', '{due_day}', '{occupancy_type}'],
            [$name, $company, $rent, $leaseStart, $dueDay, $occType],
            $template
        );
    }

    private function buildFreeWhatsappUrl(string $phone, string $message): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (!$digits) {
            return null;
        }
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }
}
