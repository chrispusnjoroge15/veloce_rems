<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmMessageLog;
use App\Models\CrmScreening;
use App\Models\LeaseRenewal;
use App\Models\LifecycleChecklist;
use App\Models\PortalRequest;
use App\Models\Unit;
use App\Services\SmsGatewayService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CrmLifecycleAndScreeningController extends Controller
{
    public function __construct(private readonly SmsGatewayService $smsGateway)
    {
    }

    /**
     * Lead capture (web, portals, walk-ins) with automated territory/role routing.
     */
    public function captureLead(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:60',
            'contact_role' => 'nullable|string|max:50',
            'lead_source' => 'nullable|string|max:50',
            'preferred_property_type' => 'nullable|string|max:50',
            'preferred_locations' => 'nullable|string|max:255',
            'budget_min' => 'nullable|numeric|min:0',
            'budget_max' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $loc = strtolower((string) ($data['preferred_locations'] ?? ''));
        $routedAgent = match (true) {
            str_contains($loc, 'westlands') || str_contains($loc, 'karen') => 'John Kamau',
            str_contains($loc, 'kilimani') || str_contains($loc, 'kileleshwa') => 'Sarah Njeri',
            default => 'David Otieno',
        };

        $contact = new CrmContact($data);
        $contact->contact_role = $data['contact_role'] ?? 'prospect';
        $contact->lifecycle_stage = 'lead';
        $contact->lead_source = $data['lead_source'] ?? 'website';
        $contact->assigned_agent = $routedAgent;
        $contact->drip_active = true;
        $contact->drip_step = 1;
        $contact->next_drip_at = Carbon::now()->addDays(2);
        $contact->recalculateScore();
        $contact->save();

        CrmActivity::create([
            'crm_contact_id' => $contact->id,
            'activity_type' => 'task',
            'subject' => 'Auto-Routed Lead (' . strtoupper($contact->lead_source) . ') -> ' . $routedAgent,
            'details' => 'Enrolled in automated drip sequence Step 1.',
            'outcome' => 'follow_up_needed',
            'due_at' => Carbon::now()->addHours(4),
            'is_completed' => false,
        ]);

        return response()->json(['contact' => $contact, 'routed_agent' => $routedAgent], 201);
    }

    /**
     * Run automated drip follow-ups for enrolled leads/prospects.
     */
    public function runDripCampaigns(): JsonResponse
    {
        $targets = CrmContact::query()
            ->where('drip_active', true)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->get();

        $steps = [
            1 => 'Hello {name}, thanks for your inquiry with Acme Property Management. Want us to share top available units matching your budget?',
            2 => 'Hi {name}, quick follow-up: we have active viewings this week and flexible payment options. Ready to book a tour?',
            3 => 'Hello {name}, final check-in on your property search in {location}. Reply if you would like a tailored shortlist.',
        ];

        $sent = 0;
        foreach ($targets as $c) {
            $stepNum = min(3, max(1, (int) ($c->drip_step ?: 1)));
            $msg = str_replace(
                ['{name}', '{location}'],
                [$c->full_name, $c->preferred_locations ?: 'Nairobi'],
                $steps[$stepNum] ?? $steps[1]
            );
            $waLink = $this->smsGateway->buildFreeWhatsappLink((string) $c->phone, $msg);

            CrmMessageLog::create([
                'crm_contact_id' => $c->id,
                'channel' => 'whatsapp',
                'campaign_type' => 'drip_step_' . $stepNum,
                'recipient' => (string) $c->phone,
                'subject' => 'Automated Drip Follow-Up #' . $stepNum,
                'body' => $msg,
                'action_url' => $waLink,
                'status' => 'free_wa_link_ready',
                'provider_ref' => 'DRIP-' . strtoupper(Str::random(7)),
            ]);

            $c->update([
                'drip_step' => $stepNum < 3 ? $stepNum + 1 : 3,
                'drip_active' => $stepNum < 3,
                'next_drip_at' => $stepNum < 3 ? Carbon::now()->addDays(3) : null,
                'last_contacted_at' => Carbon::now(),
            ]);
            $sent++;
        }

        return response()->json(['dispatched_drip_count' => $sent]);
    }

    public function screeningsIndex(): JsonResponse
    {
        return response()->json([
            'screenings' => CrmScreening::with(['contact', 'deal'])->latest()->get(),
        ]);
    }

    public function storeScreening(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contact_ulid' => 'required|string|exists:crm_contacts,ulid',
            'deal_ulid' => 'nullable|string|exists:crm_deals,ulid',
            'background_status' => 'required|in:pending,passed,flagged,failed',
            'background_ref' => 'nullable|string|max:120',
            'credit_score' => 'required|integer|min:300|max:900',
            'credit_status' => 'required|in:pending,approved,conditional,declined',
            'reference_status' => 'required|in:pending,verified,issue_found',
            'reference_contact' => 'nullable|string|max:180',
            'notes' => 'nullable|string',
        ]);

        $contact = CrmContact::where('ulid', $data['contact_ulid'])->firstOrFail();
        $dealId = !empty($data['deal_ulid']) ? CrmDeal::where('ulid', $data['deal_ulid'])->value('id') : null;

        $decision = 'review';
        if ($data['background_status'] === 'failed' || $data['credit_status'] === 'declined' || $data['credit_score'] < 520) {
            $decision = 'rejected';
        } elseif ($data['background_status'] === 'passed' && $data['credit_status'] === 'approved' && $data['reference_status'] === 'verified' && $data['credit_score'] >= 620) {
            $decision = 'approved';
        }

        $screening = CrmScreening::create([
            'crm_contact_id' => $contact->id,
            'crm_deal_id' => $dealId,
            'background_status' => $data['background_status'],
            'background_ref' => $data['background_ref'] ?? ('BG-' . strtoupper(Str::random(6))),
            'credit_score' => $data['credit_score'],
            'credit_status' => $data['credit_status'],
            'reference_status' => $data['reference_status'],
            'reference_contact' => $data['reference_contact'] ?? null,
            'overall_decision' => $decision,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json(['screening' => $screening->load(['contact', 'deal'])], 201);
    }

    public function portalHub(): JsonResponse
    {
        return response()->json([
            'requests' => PortalRequest::latest()->get(),
            'summary' => [
                'tenant_requests' => PortalRequest::where('portal_type', 'tenant')->count(),
                'owner_requests' => PortalRequest::where('portal_type', 'owner')->count(),
                'vendor_requests' => PortalRequest::where('portal_type', 'vendor')->count(),
                'open_items' => PortalRequest::whereIn('status', ['submitted', 'in_review'])->count(),
            ],
        ]);
    }

    public function storePortalRequest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'portal_type' => 'required|in:tenant,owner,vendor',
            'requester_name' => 'required|string|max:255',
            'category' => 'required|string|max:80',
            'reference_code' => 'nullable|string|max:100',
            'amount' => 'nullable|numeric|min:0',
            'details' => 'nullable|string',
        ]);

        $item = PortalRequest::create([
            'portal_type' => $data['portal_type'],
            'requester_name' => $data['requester_name'],
            'category' => $data['category'],
            'reference_code' => $data['reference_code'] ?? (strtoupper($data['portal_type']) . '-' . rand(1000, 9999)),
            'amount' => $data['amount'] ?? 0,
            'status' => 'submitted',
            'details' => $data['details'] ?? null,
        ]);

        return response()->json(['request' => $item], 201);
    }

    public function updatePortalRequestStatus(Request $request, string $ulid): JsonResponse
    {
        $item = PortalRequest::where('ulid', $ulid)->firstOrFail();
        $data = $request->validate(['status' => 'required|in:submitted,in_review,approved,paid,completed']);
        $item->update(['status' => $data['status']]);
        return response()->json(['request' => $item->fresh()]);
    }

    public function lifecycleOverview(): JsonResponse
    {
        return response()->json([
            'checklists' => LifecycleChecklist::with('contact')->latest()->get(),
            'renewals' => LeaseRenewal::with('contact')->orderBy('current_end_date')->get(),
            'vacant_units' => Unit::with('property')->where('status', 'vacant')->get(),
            'message_logs' => CrmMessageLog::with('contact')->latest()->limit(50)->get(),
        ]);
    }

    public function storeChecklist(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contact_ulid' => 'required|string|exists:crm_contacts,ulid',
            'checklist_type' => 'required|in:move_in,move_out',
            'unit_label' => 'required|string|max:120',
            'scheduled_date' => 'nullable|date',
            'items' => 'nullable|array',
        ]);

        $contact = CrmContact::where('ulid', $data['contact_ulid'])->firstOrFail();
        $defaultItems = $data['checklist_type'] === 'move_in'
            ? [
                ['label' => 'Keys & access fobs handed over', 'done' => false],
                ['label' => 'Meter readings (water & power) recorded', 'done' => false],
                ['label' => 'Wall, plumbing & appliance inspection signed', 'done' => false],
            ]
            : [
                ['label' => 'Final unit walk-through & condition report', 'done' => false],
                ['label' => 'Final utility & service charge settlement', 'done' => false],
                ['label' => 'Keys returned & deposit reconciliation queued', 'done' => false],
            ];

        $checklist = LifecycleChecklist::create([
            'crm_contact_id' => $contact->id,
            'checklist_type' => $data['checklist_type'],
            'unit_label' => $data['unit_label'],
            'scheduled_date' => $data['scheduled_date'] ?? Carbon::now()->addDays(3)->toDateString(),
            'items' => !empty($data['items']) ? $data['items'] : $defaultItems,
            'status' => 'in_progress',
        ]);

        return response()->json(['checklist' => $checklist->load('contact')], 201);
    }

    public function toggleChecklistItem(Request $request, string $ulid): JsonResponse
    {
        $checklist = LifecycleChecklist::where('ulid', $ulid)->firstOrFail();
        $data = $request->validate(['index' => 'required|integer|min:0']);
        $items = $checklist->items ?? [];

        if (isset($items[$data['index']])) {
            $items[$data['index']]['done'] = !($items[$data['index']]['done'] ?? false);
        }

        $allDone = count($items) > 0 && collect($items)->every(fn($row) => !empty($row['done']));
        $checklist->update([
            'items' => $items,
            'status' => $allDone ? 'completed' : 'in_progress',
        ]);

        return response()->json(['checklist' => $checklist->fresh()->load('contact')]);
    }

    public function storeRenewal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contact_ulid' => 'required|string|exists:crm_contacts,ulid',
            'agreement_title' => 'required|string|max:255',
            'agreement_type' => 'nullable|in:rental,lease',
            'current_end_date' => 'required|date',
            'notify_days_before' => 'nullable|integer|min:1|max:180',
            'proposed_rent' => 'nullable|numeric|min:0',
        ]);

        $contact = CrmContact::where('ulid', $data['contact_ulid'])->firstOrFail();
        $renewal = LeaseRenewal::create([
            'crm_contact_id' => $contact->id,
            'agreement_title' => $data['agreement_title'],
            'agreement_type' => $data['agreement_type'] ?? ($contact->occupancy_type ?: 'rental'),
            'current_end_date' => $data['current_end_date'],
            'notify_days_before' => $data['notify_days_before'] ?? 30,
            'proposed_rent' => $data['proposed_rent'] ?? $contact->budget_max,
            'status' => 'upcoming',
        ]);

        return response()->json(['renewal' => $renewal->load('contact')], 201);
    }

    public function sendRenewalReminder(string $ulid): JsonResponse
    {
        $renewal = LeaseRenewal::with('contact')->where('ulid', $ulid)->firstOrFail();
        $c = $renewal->contact;
        $msg = "Hello {$c->full_name}, renewal notice for {$renewal->agreement_title} ending on " . $renewal->current_end_date->format('d M Y') . ". Proposed monthly rate: KES " . number_format((float) $renewal->proposed_rent, 2) . ".";
        $waLink = $this->smsGateway->buildFreeWhatsappLink((string) ($c->phone ?? ''), $msg);

        CrmMessageLog::create([
            'crm_contact_id' => $c->id,
            'channel' => 'whatsapp',
            'campaign_type' => 'renewal_reminder',
            'recipient' => (string) ($c->phone ?? 'N/A'),
            'subject' => 'Renewal Reminder: ' . $renewal->agreement_title,
            'body' => $msg,
            'action_url' => $waLink,
            'status' => 'free_wa_link_ready',
            'provider_ref' => 'REN-' . strtoupper(Str::random(7)),
        ]);

        $renewal->update([
            'status' => 'reminder_sent',
            'last_notified_at' => Carbon::now(),
        ]);

        return response()->json(['renewal' => $renewal->fresh()->load('contact')]);
    }

    public function promoteVacancy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'unit_label' => 'required|string|max:160',
            'rent_amount' => 'required|numeric|min:0',
            'role_target' => 'nullable|string|max:50',
        ]);

        $role = $data['role_target'] ?? 'prospect';
        $contacts = CrmContact::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->when($role !== 'all', fn($q) => $q->where('contact_role', $role))
            ->get();

        $count = 0;
        foreach ($contacts as $c) {
            $body = "New vacancy available: {$data['unit_label']} at KES " . number_format((float) $data['rent_amount'], 2) . "/mo. Reply to book a viewing!";
            $waLink = $this->smsGateway->buildFreeWhatsappLink((string) $c->phone, $body);
            CrmMessageLog::create([
                'crm_contact_id' => $c->id,
                'channel' => 'whatsapp',
                'campaign_type' => 'vacancy_marketing',
                'recipient' => (string) $c->phone,
                'subject' => 'Vacancy Alert: ' . $data['unit_label'],
                'body' => $body,
                'action_url' => $waLink,
                'status' => 'free_wa_link_ready',
                'provider_ref' => 'VAC-' . strtoupper(Str::random(7)),
            ]);
            $count++;
        }

        return response()->json(['promoted_to_count' => $count]);
    }
}