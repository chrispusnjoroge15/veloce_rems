<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cms_site_configs')) {
            Schema::create('cms_site_configs', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->string('site_name');
                $table->string('template_key')->default('modern_editorial');
                $table->string('primary_color', 20)->default('#0F766E');
                $table->string('accent_color', 20)->default('#D97706');
                $table->string('default_locale', 10)->default('en');
                $table->json('supported_locales')->nullable();
                $table->string('hero_headline')->nullable();
                $table->text('hero_subheadline')->nullable();
                $table->string('seo_meta_title')->nullable();
                $table->text('seo_meta_description')->nullable();
                $table->string('seo_keywords')->nullable();
                $table->string('email_provider')->default('smtp');
                $table->string('email_list_id')->nullable();
                $table->boolean('email_marketing_active')->default(false);
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cms_custom_domains')) {
            Schema::create('cms_custom_domains', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->string('domain')->unique();
                $table->string('domain_type')->default('custom');
                $table->string('locale_default', 10)->default('en');
                $table->string('dns_target')->default('cname.rems-cloud.example.com');
                $table->string('ssl_status')->default('pending');
                $table->boolean('is_verified')->default(false);
                $table->boolean('is_primary')->default(false);
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cms_blog_posts')) {
            Schema::create('cms_blog_posts', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->string('slug')->unique();
                $table->string('locale', 10)->default('en');
                $table->string('category')->default('Market Insights');
                $table->string('title');
                $table->text('excerpt')->nullable();
                $table->longText('body');
                $table->json('translations')->nullable();
                $table->string('seo_title')->nullable();
                $table->text('seo_description')->nullable();
                $table->string('status')->default('published');
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cms_listing_media_syndications')) {
            Schema::create('cms_listing_media_syndications', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->string('property_name');
                $table->string('unit_label')->nullable();
                $table->string('slug')->nullable();
                $table->decimal('price_amount', 15, 2)->default(0);
                $table->string('tour_360_url')->nullable();
                $table->string('video_tour_url')->nullable();
                $table->string('seo_title')->nullable();
                $table->text('seo_description')->nullable();
                $table->json('translations')->nullable();
                $table->json('syndication_channels')->nullable();
                $table->string('syndication_status')->default('synced');
                $table->timestamp('last_synced_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cms_online_applications')) {
            Schema::create('cms_online_applications', function (Blueprint $table) {
                $table->id();
                $table->string('ulid', 26)->unique();
                $table->unsignedBigInteger('crm_contact_id')->nullable();
                $table->unsignedBigInteger('crm_deal_id')->nullable();
                $table->string('applicant_name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('application_type')->default('rental');
                $table->string('property_interest');
                $table->decimal('monthly_income', 15, 2)->default(0);
                $table->decimal('offered_budget', 15, 2)->default(0);
                $table->string('preferred_language', 10)->default('en');
                $table->string('status')->default('crm_synced');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_online_applications');
        Schema::dropIfExists('cms_listing_media_syndications');
        Schema::dropIfExists('cms_blog_posts');
        Schema::dropIfExists('cms_custom_domains');
        Schema::dropIfExists('cms_site_configs');
    }
};