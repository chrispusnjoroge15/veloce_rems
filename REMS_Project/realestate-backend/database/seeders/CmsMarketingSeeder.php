<?php

namespace Database\Seeders;

use App\Models\CmsBlogPost;
use App\Models\CmsCustomDomain;
use App\Models\CmsListingMediaSyndication;
use App\Models\CmsOnlineApplication;
use App\Models\CmsSiteConfig;
use App\Models\CrmContact;
use Illuminate\Database\Seeder;

class CmsMarketingSeeder extends Seeder
{
    public function run(): void
    {
        CmsSiteConfig::firstOrCreate(
            ['site_name' => 'Acme Homes & Commercial Portfolio'],
            [
                'template_key' => 'modern_editorial',
                'primary_color' => '#0F766E',
                'accent_color' => '#D97706',
                'default_locale' => 'en',
                'supported_locales' => ['en', 'sw', 'fr'],
                'hero_headline' => 'Verified Rentals, Commercial Leases & 360 Virtual Tours',
                'hero_subheadline' => 'Explore curated apartments, offices, and investment properties with instant online applications.',
                'seo_meta_title' => 'Acme Property Management · Rentals, Leases & 360 Tours',
                'seo_meta_description' => 'Browse apartments, commercial suites, and investment properties in Nairobi with 360 virtual tours.',
                'seo_keywords' => 'Kilimani apartments, Westlands commercial space, virtual property tour, property management',
                'email_provider' => 'brevo',
                'email_list_id' => 'acme-subscribers-main',
                'email_marketing_active' => false,
                'is_published' => true,
            ]
        );

        CmsCustomDomain::firstOrCreate(
            ['domain' => 'homes.acme-properties.co.ke'],
            [
                'domain_type' => 'custom',
                'locale_default' => 'en',
                'dns_target' => 'cname.rems-cloud.example.com',
                'ssl_status' => 'provisioned',
                'is_verified' => true,
                'is_primary' => true,
                'verified_at' => now(),
            ]
        );

        CmsCustomDomain::firstOrCreate(
            ['domain' => 'sw.acme-properties.co.ke'],
            [
                'domain_type' => 'subdomain',
                'locale_default' => 'sw',
                'dns_target' => 'cname.rems-cloud.example.com',
                'ssl_status' => 'provisioned',
                'is_verified' => true,
                'is_primary' => false,
                'verified_at' => now(),
            ]
        );

        CmsListingMediaSyndication::firstOrCreate(
            ['slug' => 'kilimani-skyline-apt-b4'],
            [
                'property_name' => 'Kilimani Skyline Residences',
                'unit_label' => 'Apt B4 (2BR + DSQ)',
                'price_amount' => 78000,
                'tour_360_url' => 'https://kuula.co/post/example-kilimani-b4-360',
                'video_tour_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'seo_title' => 'Kilimani Skyline Apt B4 · 2BR + DSQ with 360 Tour',
                'seo_description' => 'Spacious 2-bedroom apartment in Kilimani with 360 panorama tour and video walkthrough.',
                'translations' => [
                    'sw' => [
                        'headline' => 'Kilimani Skyline · Nyumba B4 ya Vyumba 2',
                        'summary' => 'Nyumba ya kisasa Kilimani yenye ziara ya 360 na mazingira salama.',
                    ],
                    'fr' => [
                        'headline' => 'Kilimani Skyline · Appartement B4 (2 Chambres)',
                        'summary' => 'Appartement moderne a Kilimani avec visite virtuelle a 360 degres.',
                    ],
                ],
                'syndication_channels' => ['buyrentkenya', 'property24', 'rems_portal'],
                'syndication_status' => 'synced',
                'last_synced_at' => now(),
            ]
        );

        CmsListingMediaSyndication::firstOrCreate(
            ['slug' => 'upper-hill-apex-suite-2c'],
            [
                'property_name' => 'Upper Hill Apex Plaza',
                'unit_label' => 'Suite 2C (1,450 sq ft)',
                'price_amount' => 145000,
                'tour_360_url' => 'https://kuula.co/post/example-upper-hill-2c-360',
                'video_tour_url' => 'https://vimeo.com/76979871',
                'seo_title' => 'Upper Hill Apex Plaza Suite 2C · Commercial Office Lease',
                'seo_description' => 'Prime commercial office suite in Upper Hill with fiber backbone, backup power, and virtual tour.',
                'translations' => [
                    'sw' => [
                        'headline' => 'Upper Hill Apex · Ofisi Suite 2C',
                        'summary' => 'Nafasi ya ofisi ya kisasa Upper Hill yenye intaneti ya kasi na umeme wa akiba.',
                    ],
                    'fr' => [
                        'headline' => 'Upper Hill Apex · Bureau Suite 2C',
                        'summary' => 'Espace de bureaux professionnel a Upper Hill avec visite video.',
                    ],
                ],
                'syndication_channels' => ['property24', 'zillow', 'rems_portal'],
                'syndication_status' => 'synced',
                'last_synced_at' => now(),
            ]
        );

        CmsBlogPost::firstOrCreate(
            ['slug' => 'nairobi-rental-demand-360-tours-2026'],
            [
                'locale' => 'en',
                'category' => 'Market Insights',
                'title' => 'How 360 Virtual Tours Speed Up Lease Conversions in Nairobi',
                'excerpt' => 'Prospects shortlist units faster when full room panos and video walkthroughs are available before site visits.',
                'body' => 'Publishing 360-degree virtual tours and structured video walkthroughs reduces wasted viewing trips and helps remote tenants and corporate clients sign leases faster.',
                'translations' => [
                    'sw' => [
                        'title' => 'Jinsi Ziara za 360 Zinavyoharakisha Upangishaji Nairobi',
                        'excerpt' => 'Wateja hukagua vyumba kwa urahisi kabla ya kufika eneo la mradi.',
                    ],
                    'fr' => [
                        'title' => 'Comment les visites 360 accelerent la location a Nairobi',
                        'excerpt' => 'Les candidats valident les logements avant la visite physique.',
                    ],
                ],
                'seo_title' => '360 Virtual Tours & Nairobi Rental Demand',
                'seo_description' => 'Insights on using 360 virtual tours, SEO, and online applications to fill vacancies faster.',
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        $firstContact = CrmContact::orderBy('id')->first();
        if ($firstContact) {
            CmsOnlineApplication::firstOrCreate(
                ['applicant_name' => $firstContact->full_name, 'property_interest' => 'Kilimani Skyline Residences · Apt B4'],
                [
                    'crm_contact_id' => $firstContact->id,
                    'email' => $firstContact->email,
                    'phone' => $firstContact->phone,
                    'application_type' => 'rental',
                    'monthly_income' => 240000,
                    'offered_budget' => 78000,
                    'preferred_language' => 'en',
                    'status' => 'crm_synced',
                    'notes' => 'Seeded online application synced with CRM contact and pipeline.',
                ]
            );
        }
    }
}