<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\Property;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CrmController extends Controller
{
    private const STAGE_PROBABILITIES = [
        'inquiry' => 15,
        'viewing_scheduled' => 35,
        'application_submitted' => 65,
        'lease_drafted' => 85,
        'won' => 100,
        'lost' => 0,
    ];

    public function overview(Request $request): JsonResponse
    {
        $search = strtolower(trim((string) $request->query('search', '')));
        $tempFilter = strtolower(trim((string) $request->query('temperature', '')));
        $stageFilter = strtolower(trim((string) $request->query('stage', '')));

        $contactsQuery = CrmContact::withCount(['deals', 'activities'])->orderByDesc('lead_score')->latest();
        if ($search !== '') {
            $contactsQuery->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(full_name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(COALESCE(company_name, \'\')) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(COALESCE(preferred_locations, \'\')) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(COALESCE(assigned_agent, \'\')) LIKE ?', ["%{$search}%"]);
            });
        }
        if ($tempFilter !== '' && $tempFilter !== 'all') {
            $contactsQuery->where('temperature', $tempFilter);
        }
        $contacts = $contactsQuery->get();

        $dealsQuery = CrmDeal::with('contact')->latest();
        if ($search !== '') {
            $dealsQuery->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(title) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(stage) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(COALESCE(assigned_agent, \'\')) LIKE ?', ["%{$search}%"])
                    ->orWhereHas('contact', function ($cq) use ($search) {
                        $cq->whereRaw('LOWER(full_name) LIKE ?', ["%{$search}%"]);
                    });
            });
        }
        if ($stageFilter !== '' && $stageFilter !== 'all') {
            $dealsQuery->where('stage', $stageFilter);
        }
        $deals = $dealsQuery->get();

        $activitiesQuery = CrmActivity::with(['contact', 'deal'])->orderBy('is_completed')->orderBy('due_at');
        if ($search !== '') {
            $activitiesQuery->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(subject) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(activity_type) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(COALESCE(details, \'\')) LIKE ?', ["%{$search}%"])
                    ->orWhereHas('contact', function ($cq) use ($search) {
                        $cq->whereRaw('LOWER(full_name) LIKE ?', ["%{$search}%"]);
                    });
            });
        }
        $activities = $activitiesQuery->get();

        $allDeals = CrmDeal::all();
        $openDeals = $allDeals->whereNotIn('stage', ['won', 'lost']);
        $wonDeals = $allDeals->where('stage', 'won');
        $closedTotal = $allDeals->whereIn('stage', ['won', 'lost'])->count();

        $funnel = collect(array_keys(self::STAGE_PROBABILITIES))->map(function ($stage) use ($allDeals) {
            $stageDeals = $allDeals->where('stage', $stage);
            return [
                'stage' => $stage,
                'count' => $stageDeals->count(),
                'value' => round((float) $stageDeals->sum('deal_value'), 2),
                'commission' => round((float) $stageDeals->sum('commission_amount'), 2),
            ];
        })->values();

        $agentLeaderboard = $allDeals->groupBy(fn($d) => $d->assigned_agent ?: 'Unassigned')
            ->map(function ($group, $agent) {
                return [
                    'agent' => $agent,
                    'total_deals' => $group->count(),
                    'won_deals' => $group->where('stage', 'won')->count(),
                    'pipeline_value' => round((float) $group->whereNotIn('stage', ['won', 'lost'])->sum('deal_value'), 2),
                    'projected_commission' => round((float) $group->where('stage', '!=', 'lost')->sum('commission_amount'), 2),
                ];
            })->values();

        return response()->json([
            'summary' => [
                'total_contacts' => CrmContact::count(),
                'hot_leads' => CrmContact::where('temperature', 'hot')->count(),
                'open_deals' => $openDeals->count(),
                'open_pipeline_value' => round((float) $openDeals->sum('deal_value'), 2),
                'weighted_pipeline_value' => round((float) $openDeals->sum(fn($d) => (float) $d->deal_value * ((int) $d->probability / 100)), 2),
                'projected_commission' => round((float) $allDeals->where('stage', '!=', 'lost')->sum('commission_amount'), 2),
                'won_deals_value' => round((float) $wonDeals->sum('deal_value'), 2),
                'win_rate' => $closedTotal > 0 ? round(($wonDeals->count() / $closedTotal) * 100, 1) : 0.0,
                'overdue_tasks' => CrmActivity::where('is_completed', false)->where('due_at', '<', now())->count(),
            ],
            'funnel' => $funnel,
            'agent_leaderboard' => $agentLeaderboard,
            'contacts' => $contacts,
            'deals' => $deals,
            'activities' => $activities,
        ]);
    }

    public function matchProperties(string $ulid): JsonResponse
    {
        $contact = CrmContact::where('ulid', $ulid)->firstOrFail();
        $min = (float) $contact->budget_min;
        $max = (float) $contact->budget_max;
        $prefType = strtolower(trim((string) $contact->preferred_property_type));
        $prefLoc = strtolower(trim((string) $contact->preferred_locations));

        $vacantUnits = Unit::with('property')->where('status', 'vacant')->get();

        $matches = $vacantUnits->map(function ($unit) use ($min, $max, $prefType, $prefLoc) {
            $prop = $unit->property;
            $rent = (float) $unit->rent_amount;
            $score = 40;
            $reasons = [];

            if ($max > 0) {
                if ($rent >= $min && $rent <= $max) {
                    $score += 35;
                    $reasons[] = 'Within budget range';
                } elseif ($rent <= $max * 1.15) {
                    $score += 15;
                    $reasons[] = 'Slightly above max budget (+15%)';
                }
            } else {
                $score += 20;
            }

            if ($prefType !== '' && $prop && strtolower((string) $prop->type) === $prefType) {
                $score += 15;
                $reasons[] = 'Matches preferred type (' . strtoupper($prop->type) . ')';
            }

            if ($prefLoc !== '' && $prop) {
                $haystack = strtolower(($prop->city ?? '') . ' ' . ($prop->address ?? '') . ' ' . ($prop->name ?? ''));
                if (str_contains($haystack, $prefLoc)) {
                    $score += 10;
                    $reasons[] = 'Matches preferred location';
                }
            }

            return [
                'unit_id' => $unit->id,
                'unit_ulid' => $unit->ulid,
                'unit_number' => $unit->unit_number,
                'rent_amount' => $rent,
                'property_id' => $prop?->id,
                'property_name' => $prop?->name ?? 'Property',
                'property_type' => $prop?->type ?? 'apartment',
                'location' => trim(($prop?->address ?? '') . ', ' . ($prop?->city ?? ''), ', '),
                'match_score' => min(100, $score),
                'reasons' => $reasons,
            ];
        })->sortByDesc('match_score')->values();

        return response()->json([
            'contact' => $contact,
            'matches' => $matches,
        ]);
    }

    public function storeContact(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:60',
            'secondary_phone' => 'nullable|string|max:60',
            'kra_pin' => 'nullable|string|max:40',
            'contact_role' => 'nullable|string|max:50',
            'lifecycle_stage' => 'nullable|string|max:50',
            'lead_source' => 'nullable|string|max:50',
            'preferred_property_type' => 'nullable|string|max:50',
            'preferred_locations' => 'nullable|string|max:255',
            'budget_min' => 'nullable|numeric|min:0',
            'budget_max' => 'nullable|numeric|min:0',
            'assigned_agent' => 'nullable|string|max:120',
            'tags' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);

        $contact = new CrmContact($data);
        $contact->contact_role = $data['contact_role'] ?? 'prospect';
        $contact->lifecycle_stage = $data['lifecycle_stage'] ?? 'lead';
        $contact->lead_source = $data['lead_source'] ?? 'walk_in';
        $contact->budget_min = $data['budget_min'] ?? 0;
        $contact->budget_max = $data['budget_max'] ?? 0;
        $contact->recalculateScore();
        $contact->save();

        return response()->json(['contact' => $contact], 201);
    }

    public function updateContact(Request $request, string $ulid): JsonResponse
    {
        $contact = CrmContact::where('ulid', $ulid)->firstOrFail();

        $data = $request->validate([
            'full_name' => 'sometimes|required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:60',
            'secondary_phone' => 'nullable|string|max:60',
            'kra_pin' => 'nullable|string|max:40',
            'contact_role' => 'nullable|string|max:50',
            'lifecycle_stage' => 'nullable|string|max:50',
            'lead_source' => 'nullable|string|max:50',
            'preferred_property_type' => 'nullable|string|max:50',
            'preferred_locations' => 'nullable|string|max:255',
            'budget_min' => 'nullable|numeric|min:0',
            'budget_max' => 'nullable|numeric|min:0',
            'assigned_agent' => 'nullable|string|max:120',
            'tags' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);

        $contact->fill($data);
        $contact->recalculateScore();
        $contact->save();

        return response()->json(['contact' => $contact->fresh()]);
    }

    public function destroyContact(string $ulid): JsonResponse
    {
        CrmContact::where('ulid', $ulid)->firstOrFail()->delete();
        return response()->json(['deleted' => true]);
    }

    public function storeDeal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contact_ulid' => 'nullable|string|exists:crm_contacts,ulid',
            'crm_contact_id' => 'nullable|integer|exists:crm_contacts,id',
            'property_id' => 'nullable|integer',
            'unit_id' => 'nullable|integer',
            'title' => 'required|string|max:255',
            'deal_type' => 'nullable|string|max:50',
            'stage' => 'nullable|string|max:50',
            'deal_value' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'probability' => 'nullable|integer|min:0|max:100',
            'expected_close_date' => 'nullable|date',
            'assigned_agent' => 'nullable|string|max:120',
            'notes' => 'nullable|string',
        ]);

        $contactId = $data['crm_contact_id'] ?? null;
        if (!$contactId && !empty($data['contact_ulid'])) {
            $contactId = CrmContact::where('ulid', $data['contact_ulid'])->value('id');
        }
        if (!$contactId) {
            $contactId = CrmContact::query()->value('id');
        }
        if (!$contactId) {
            return response()->json(['message' => 'Create at least one CRM contact first.'], 422);
        }

        $stage = $data['stage'] ?? 'inquiry';
        $value = (float) ($data['deal_value'] ?? 0);
        $rate = (float) ($data['commission_rate'] ?? 5.0);
        $prob = $data['probability'] ?? (self::STAGE_PROBABILITIES[$stage] ?? 25);

        $deal = CrmDeal::create([
            'crm_contact_id' => $contactId,
            'property_id' => $data['property_id'] ?? null,
            'unit_id' => $data['unit_id'] ?? null,
            'title' => $data['title'],
            'deal_type' => $data['deal_type'] ?? 'lease',
            'stage' => $stage,
            'stage_entered_at' => now(),
            'deal_value' => $value,
            'commission_rate' => $rate,
            'commission_amount' => round($value * ($rate / 100), 2),
            'probability' => $prob,
            'expected_close_date' => $data['expected_close_date'] ?? null,
            'assigned_agent' => $data['assigned_agent'] ?? CrmContact::where('id', $contactId)->value('assigned_agent'),
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json(['deal' => $deal->load('contact')], 201);
    }

    public function updateDeal(Request $request, string $ulid): JsonResponse
    {
        $deal = CrmDeal::where('ulid', $ulid)->firstOrFail();

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'deal_type' => 'nullable|string|max:50',
            'stage' => 'nullable|string|max:50',
            'deal_value' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'probability' => 'nullable|integer|min:0|max:100',
            'expected_close_date' => 'nullable|date',
            'assigned_agent' => 'nullable|string|max:120',
            'notes' => 'nullable|string',
            'lost_reason' => 'nullable|string|max:255',
        ]);

        if (isset($data['stage']) && $data['stage'] !== $deal->stage) {
            $data['stage_entered_at'] = now();
            if (!isset($data['probability'])) {
                $data['probability'] = self::STAGE_PROBABILITIES[$data['stage']] ?? $deal->probability;
            }
            if ($data['stage'] === 'won' && $deal->contact) {
                $deal->contact->update(['lifecycle_stage' => 'active_client', 'temperature' => 'hot', 'lead_score' => 98]);
            }
        }

        $value = isset($data['deal_value']) ? (float) $data['deal_value'] : (float) $deal->deal_value;
        $rate = isset($data['commission_rate']) ? (float) $data['commission_rate'] : (float) $deal->commission_rate;
        $data['commission_amount'] = round($value * ($rate / 100), 2);

        $deal->update($data);

        return response()->json(['deal' => $deal->fresh()->load('contact')]);
    }

    public function destroyDeal(string $ulid): JsonResponse
    {
        CrmDeal::where('ulid', $ulid)->firstOrFail()->delete();
        return response()->json(['deleted' => true]);
    }

    public function storeActivity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'contact_ulid' => 'nullable|string|exists:crm_contacts,ulid',
            'crm_contact_id' => 'nullable|integer|exists:crm_contacts,id',
            'deal_ulid' => 'nullable|string|exists:crm_deals,ulid',
            'crm_deal_id' => 'nullable|integer|exists:crm_deals,id',
            'activity_type' => 'nullable|string|max:50',
            'subject' => 'required|string|max:255',
            'details' => 'nullable|string',
            'outcome' => 'nullable|string|max:80',
            'due_at' => 'nullable|date',
            'is_completed' => 'nullable|boolean',
        ]);

        $contactId = $data['crm_contact_id'] ?? null;
        if (!$contactId && !empty($data['contact_ulid'])) {
            $contactId = CrmContact::where('ulid', $data['contact_ulid'])->value('id');
        }
        if (!$contactId) {
            $contactId = CrmContact::query()->value('id');
        }
        if (!$contactId) {
            return response()->json(['message' => 'Create at least one CRM contact first.'], 422);
        }

        $dealId = $data['crm_deal_id'] ?? null;
        if (!$dealId && !empty($data['deal_ulid'])) {
            $dealId = CrmDeal::where('ulid', $data['deal_ulid'])->value('id');
        }

        $isCompleted = (bool) ($data['is_completed'] ?? false);

        $activity = CrmActivity::create([
            'crm_contact_id' => $contactId,
            'crm_deal_id' => $dealId,
            'activity_type' => $data['activity_type'] ?? 'call',
            'subject' => $data['subject'],
            'details' => $data['details'] ?? null,
            'outcome' => $data['outcome'] ?? null,
            'due_at' => $data['due_at'] ?? now()->addDay(),
            'is_completed' => $isCompleted,
            'completed_at' => $isCompleted ? now() : null,
        ]);

        CrmContact::where('id', $contactId)->update(['last_contacted_at' => now()]);

        return response()->json(['activity' => $activity->load(['contact', 'deal'])], 201);
    }

    public function updateActivity(Request $request, string $ulid): JsonResponse
    {
        $activity = CrmActivity::where('ulid', $ulid)->firstOrFail();

        $data = $request->validate([
            'activity_type' => 'nullable|string|max:50',
            'subject' => 'sometimes|required|string|max:255',
            'details' => 'nullable|string',
            'outcome' => 'nullable|string|max:80',
            'due_at' => 'nullable|date',
            'is_completed' => 'nullable|boolean',
        ]);

        if (isset($data['is_completed'])) {
            $data['completed_at'] = $data['is_completed'] ? now() : null;
        }

        $activity->update($data);

        return response()->json(['activity' => $activity->fresh()->load(['contact', 'deal'])]);
    }
}