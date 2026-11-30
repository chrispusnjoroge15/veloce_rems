<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CmsBlogPost;
use App\Models\CmsCustomDomain;
use App\Models\CmsListingMediaSyndication;
use App\Models\CmsOnlineApplication;
use App\Models\CmsSiteConfig;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmMessageLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class CmsMarketingController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $locale = (string) $request->query('locale', 'en');
        $config = $this->ensureSiteConfig();

        $listings = CmsListingMediaSyndication::orderByDesc('id')->get()->map(function ($item) use ($locale) {
            $arr = $item->toArray();
            $tr = is_array($item->translations) ? ($item->translations[$locale] ?? []) : [];
            $arr['localized_headline'] = $tr['headline'] ?? $item->property_name;
            $arr['localized_summary'] = $tr['summary'] ?? ($item->seo_description ?? '');
            $arr['active_locale'] = $locale;
            return $arr;
        });

        $posts = CmsBlogPost::orderByDesc('id')->get()->map(function ($post) use ($locale) {
            $arr = $post->toArray();
            $tr = is_array($post->translations) ? ($post->translations[$locale] ?? []) : [];
            $arr['localized_title'] = $tr['title'] ?? $post->title;
            $arr['localized_excerpt'] = $tr['excerpt'] ?? ($post->excerpt ?? '');
            $arr['active_locale'] = $locale;
            return $arr;
        });

        $domains = CmsCustomDomain::orderByDesc('is_primary')->orderByDesc('id')->get();
        $applications = CmsOnlineApplication::with(['contact', 'deal'])->orderByDesc('id')->get();

        $channels = ['buyrentkenya', 'property24', 'zillow', 'jiji', 'rems_portal'];
        $syndicationStats = [];
        foreach ($channels as $ch) {
            $count = CmsListingMediaSyndication::whereJsonContains('syndication_channels', $ch)->count();
            $syndicationStats[] = [
                'channel' => $ch,
                'label' => $this->channelLabel($ch),
                'listings_count' => $count,
                'feed_url' => '/api/cms/syndication/feed?channel=' . $ch,
            ];
        }

        return response()->json([
            'site_config' => $config,
            'listings' => $listings,
            'blog_posts' => $posts,
            'domains' => $domains,
            'applications' => $applications,
            'syndication_channels' => $syndicationStats,
            'summary' => [
                'listings_count' => $listings->count(),
                'virtual_tours_count' => $listings->filter(fn($l) => !empty($l['tour_360_url']) || !empty($l['video_tour_url']))->count(),
                'published_posts_count' => $posts->where('status', 'published')->count(),
                'verified_domains_count' => $domains->where('is_verified', true)->count(),
                'applications_count' => $applications->count(),
            ],
        ]);
    }

    public function updateSiteConfig(Request $request): JsonResponse
    {
        $config = $this->ensureSiteConfig();
        $data = $request->validate([
            'site_name' => 'nullable|string|max:160',
            'template_key' => 'nullable|string|max:60',
            'primary_color' => 'nullable|string|max:20',
            'accent_color' => 'nullable|string|max:20',
            'default_locale' => 'nullable|string|max:10',
            'supported_locales' => 'nullable|array',
            'hero_headline' => 'nullable|string|max:255',
            'hero_subheadline' => 'nullable|string',
            'seo_meta_title' => 'nullable|string|max:180',
            'seo_meta_description' => 'nullable|string|max:400',
            'seo_keywords' => 'nullable|string|max:255',
            'email_provider' => 'nullable|string|max:60',
            'email_list_id' => 'nullable|string|max:120',
            'email_marketing_active' => 'nullable|boolean',
            'is_published' => 'nullable|boolean',
        ]);

        $config->update($data);

        return response()->json(['site_config' => $config->fresh()]);
    }

    public function storeListingMedia(Request $request): JsonResponse
    {
        $data = $request->validate([
            'property_name' => 'required|string|max:180',
            'unit_label' => 'nullable|string|max:120',
            'slug' => 'nullable|string|max:180',
            'price_amount' => 'nullable|numeric|min:0',
            'tour_360_url' => 'nullable|string|max:500',
            'video_tour_url' => 'nullable|string|max:500',
            'seo_title' => 'nullable|string|max:180',
            'seo_description' => 'nullable|string|max:400',
            'translations' => 'nullable|array',
            'syndication_channels' => 'nullable|array',
            'syndication_status' => 'nullable|string|max:40',
        ]);

        $slug = !empty($data['slug'])
            ? Str::slug($data['slug'])
            : Str::slug($data['property_name'] . '-' . ($data['unit_label'] ?? Str::random(4)));

        $listing = CmsListingMediaSyndication::create([
            'property_name' => $data['property_name'],
            'unit_label' => $data['unit_label'] ?? null,
            'slug' => $slug,
            'price_amount' => $data['price_amount'] ?? 0,
            'tour_360_url' => $data['tour_360_url'] ?? null,
            'video_tour_url' => $data['video_tour_url'] ?? null,
            'seo_title' => $data['seo_title'] ?? ($data['property_name'] . ' · Virtual Tour & Listing'),
            'seo_description' => $data['seo_description'] ?? ('Explore ' . $data['property_name'] . ' with 360 tour and video walkthrough.'),
            'translations' => $data['translations'] ?? [
                'sw' => [
                    'headline' => $data['property_name'] . ' (Toleo la Kiswahili)',
                    'summary' => 'Tazama nyumba na ziara ya mtandaoni ya 360.',
                ],
                'fr' => [
                    'headline' => $data['property_name'] . ' (Version FR)',
                    'summary' => 'Visite virtuelle 360 et fiche bien disponible.',
                ],
            ],
            'syndication_channels' => $data['syndication_channels'] ?? ['buyrentkenya', 'property24'],
            'syndication_status' => $data['syndication_status'] ?? 'synced',
            'last_synced_at' => now(),
        ]);

        return response()->json(['listing' => $listing], 201);
    }

    public function syncSyndication(Request $request): JsonResponse
    {
        $channel = (string) $request->input('channel', 'all');
        $query = CmsListingMediaSyndication::query();
        if ($channel !== '' && $channel !== 'all') {
            $query->whereJsonContains('syndication_channels', $channel);
        }

        $items = $query->get();
        foreach ($items as $item) {
            $item->update([
                'syndication_status' => 'synced',
                'last_synced_at' => now(),
            ]);
        }

        return response()->json([
            'channel' => $channel,
            'synced_count' => $items->count(),
            'synced_at' => now()->toIso8601String(),
        ]);
    }

    public function syndicationFeed(Request $request): JsonResponse
    {
        $channel = (string) $request->query('channel', 'all');
        $listings = CmsListingMediaSyndication::when(
            $channel !== '' && $channel !== 'all',
            fn($q) => $q->whereJsonContains('syndication_channels', $channel)
        )->get();

        return response()->json([
            'channel' => $channel,
            'generated_at' => now()->toIso8601String(),
            'total_listings' => $listings->count(),
            'items' => $listings,
        ]);
    }

    public function sitemap(): Response
    {
        $baseUrl = rtrim((string) config('app.url', 'https://portal.rems.example.com'), '/');
        $listings = CmsListingMediaSyndication::orderByDesc('id')->get();
        $posts = CmsBlogPost::where('status', 'published')->orderByDesc('id')->get();

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        $xml[] = "  <url><loc>{$baseUrl}/</loc><changefreq>daily</changefreq><priority>1.0</priority></url>";

        foreach ($listings as $l) {
            $loc = $baseUrl . '/listings/' . ($l->slug ?: $l->ulid);
            $xml[] = "  <url><loc>{$loc}</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>";
        }

        foreach ($posts as $p) {
            $loc = $baseUrl . '/blog/' . ($p->slug ?: $p->ulid);
            $xml[] = "  <url><loc>{$loc}</loc><changefreq>weekly</changefreq><priority>0.7</priority></url>";
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function storeBlogPost(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'category' => 'nullable|string|max:80',
            'locale' => 'nullable|string|max:10',
            'excerpt' => 'nullable|string|max:400',
            'body' => 'required|string',
            'seo_title' => 'nullable|string|max:180',
            'seo_description' => 'nullable|string|max:400',
            'translations' => 'nullable|array',
            'status' => 'nullable|string|max:30',
        ]);

        $baseSlug = Str::slug($data['title']);
        $slug = CmsBlogPost::where('slug', $baseSlug)->exists()
            ? $baseSlug . '-' . strtolower(Str::random(4))
            : $baseSlug;

        $status = $data['status'] ?? 'published';
        $post = CmsBlogPost::create([
            'slug' => $slug,
            'locale' => $data['locale'] ?? 'en',
            'category' => $data['category'] ?? 'Market Insights',
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? Str::limit(strip_tags($data['body']), 150),
            'body' => $data['body'],
            'translations' => $data['translations'] ?? [
                'sw' => [
                    'title' => $data['title'] . ' (Kiswahili)',
                    'excerpt' => $data['excerpt'] ?? 'Muhtasari wa makala ya soko la mali.',
                ],
                'fr' => [
                    'title' => $data['title'] . ' (FR)',
                    'excerpt' => $data['excerpt'] ?? 'Resume immobilier et actualites.',
                ],
            ],
            'seo_title' => $data['seo_title'] ?? $data['title'],
            'seo_description' => $data['seo_description'] ?? ($data['excerpt'] ?? Str::limit(strip_tags($data['body']), 155)),
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);

        return response()->json(['post' => $post], 201);
    }

    public function storeDomain(Request $request): JsonResponse
    {
        $data = $request->validate([
            'domain' => 'required|string|max:180',
            'domain_type' => 'nullable|string|max:30',
            'locale_default' => 'nullable|string|max:10',
            'is_primary' => 'nullable|boolean',
        ]);

        $cleanDomain = strtolower(trim($data['domain']));
        $isPrimary = (bool) ($data['is_primary'] ?? false);

        if ($isPrimary) {
            CmsCustomDomain::query()->update(['is_primary' => false]);
        }

        $domain = CmsCustomDomain::updateOrCreate(
            ['domain' => $cleanDomain],
            [
                'domain_type' => $data['domain_type'] ?? 'custom',
                'locale_default' => $data['locale_default'] ?? 'en',
                'dns_target' => 'cname.rems-cloud.example.com',
                'ssl_status' => 'provisioned',
                'is_verified' => true,
                'is_primary' => $isPrimary,
                'verified_at' => now(),
            ]
        );

        return response()->json(['domain' => $domain], 201);
    }

    public function triggerEmailCampaign(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject' => 'required|string|max:200',
            'message' => 'required|string',
            'audience_role' => 'nullable|string|max:40',
        ]);

        $config = $this->ensureSiteConfig();
        $role = $data['audience_role'] ?? 'all';

        $contacts = CrmContact::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->when($role !== 'all', fn($q) => $q->where('contact_role', $role))
            ->get();

        $queued = 0;
        foreach ($contacts as $c) {
            CrmMessageLog::create([
                'crm_contact_id' => $c->id,
                'channel' => 'email',
                'campaign_type' => 'cms_email_marketing',
                'recipient' => (string) $c->email,
                'subject' => $data['subject'],
                'body' => str_replace('{name}', (string) $c->full_name, $data['message']),
                'status' => $config->email_marketing_active ? 'queued_provider' : 'logged_campaign',
                'provider_ref' => strtoupper($config->email_provider ?: 'SMTP') . '-' . strtoupper(Str::random(8)),
            ]);
            $queued++;
        }

        return response()->json([
            'provider' => $config->email_provider,
            'list_id' => $config->email_list_id,
            'dispatched_count' => $queued,
        ]);
    }

    public function submitOnlineApplication(Request $request): JsonResponse
    {
        $data = $request->validate([
            'applicant_name' => 'required|string|max:160',
            'email' => 'nullable|email|max:160',
            'phone' => 'nullable|string|max:50',
            'application_type' => 'nullable|string|max:30',
            'property_interest' => 'required|string|max:200',
            'monthly_income' => 'nullable|numeric|min:0',
            'offered_budget' => 'nullable|numeric|min:0',
            'preferred_language' => 'nullable|string|max:10',
            'notes' => 'nullable|string',
        ]);

        $contact = CrmContact::where(function ($q) use ($data) {
            if (!empty($data['email'])) {
                $q->where('email', $data['email']);
            }
            if (!empty($data['phone'])) {
                $q->orWhere('phone', $data['phone']);
            }
        })->first();

        $budget = (float) ($data['offered_budget'] ?? 0);

        if (!$contact) {
            $contact = CrmContact::create([
                'full_name' => $data['applicant_name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'contact_role' => ($data['application_type'] ?? 'rental') === 'purchase' ? 'buyer' : 'prospect',
                'lifecycle_stage' => 'lead',
                'lead_source' => 'online_application_form',
                'preferred_locations' => $data['property_interest'],
                'budget_min' => $budget > 0 ? $budget * 0.8 : 0,
                'budget_max' => $budget,
                'lead_score' => 80,
                'temperature' => 'hot',
                'notes' => $data['notes'] ?? ('Submitted online application for ' . $data['property_interest']),
            ]);
        } else {
            $contact->update([
                'budget_max' => max((float) $contact->budget_max, $budget),
                'lead_score' => min(100, (int) $contact->lead_score + 15),
                'temperature' => 'hot',
            ]);
        }

        $deal = CrmDeal::create([
            'crm_contact_id' => $contact->id,
            'title' => $data['property_interest'] . ' · Online Application',
            'deal_type' => ($data['application_type'] ?? 'rental') === 'purchase' ? 'sale' : 'rental',
            'stage' => 'application_submitted',
            'deal_value' => $budget,
            'probability' => 65,
            'commission_rate' => 7.5,
            'commission_amount' => round($budget * 0.075, 2),
            'assigned_agent' => $contact->assigned_agent ?: 'Sarah Njeri',
            'notes' => 'Created automatically from CMS Online Application Form.',
        ]);

        $application = CmsOnlineApplication::create([
            'crm_contact_id' => $contact->id,
            'crm_deal_id' => $deal->id,
            'applicant_name' => $data['applicant_name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'application_type' => $data['application_type'] ?? 'rental',
            'property_interest' => $data['property_interest'],
            'monthly_income' => $data['monthly_income'] ?? 0,
            'offered_budget' => $budget,
            'preferred_language' => $data['preferred_language'] ?? 'en',
            'status' => 'crm_synced',
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json([
            'application' => $application->load(['contact', 'deal']),
            'crm_contact' => $contact,
            'crm_deal' => $deal,
        ], 201);
    }

    private function ensureSiteConfig(): CmsSiteConfig
    {
        return CmsSiteConfig::first() ?? CmsSiteConfig::create([
            'site_name' => 'Acme Homes & Commercial Portfolio',
            'template_key' => 'modern_editorial',
            'primary_color' => '#0F766E',
            'accent_color' => '#D97706',
            'default_locale' => 'en',
            'supported_locales' => ['en', 'sw', 'fr'],
            'hero_headline' => 'Modern Homes, Commercial Spaces & 360 Virtual Tours',
            'hero_subheadline' => 'Browse verified listings across Nairobi with interactive 360 walkthroughs and instant online applications.',
            'seo_meta_title' => 'Acme Property Management · Homes, Leases & Virtual Tours',
            'seo_meta_description' => 'Discover residential rentals, commercial leases, and property investments with 360 virtual tours.',
            'seo_keywords' => 'Nairobi real estate, apartments to rent, commercial lease, 360 virtual tour',
            'email_provider' => 'brevo',
            'email_list_id' => 'acme-property-leads-01',
            'email_marketing_active' => false,
            'is_published' => true,
        ]);
    }

    private function channelLabel(string $channel): string
    {
        return match ($channel) {
            'buyrentkenya' => 'BuyRentKenya',
            'property24' => 'Property24',
            'zillow' => 'Zillow Feed',
            'jiji' => 'Jiji Real Estate',
            'rems_portal' => 'REMS Public Portal',
            default => strtoupper($channel),
        };
    }
}