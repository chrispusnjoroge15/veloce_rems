<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_contacts')) {
            return;
        }

        Schema::table('crm_contacts', function (Blueprint $table) {
            if (!Schema::hasColumn('crm_contacts', 'company_name')) {
                $table->string('company_name')->nullable()->after('full_name');
            }
            if (!Schema::hasColumn('crm_contacts', 'secondary_phone')) {
                $table->string('secondary_phone')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('crm_contacts', 'kra_pin')) {
                $table->string('kra_pin')->nullable()->after('secondary_phone');
            }
            if (!Schema::hasColumn('crm_contacts', 'lead_score')) {
                $table->unsignedTinyInteger('lead_score')->default(50)->after('lifecycle_stage');
            }
            if (!Schema::hasColumn('crm_contacts', 'temperature')) {
                $table->string('temperature')->default('warm')->after('lead_score');
            }
            if (!Schema::hasColumn('crm_contacts', 'preferred_locations')) {
                $table->string('preferred_locations')->nullable()->after('preferred_property_type');
            }
            if (!Schema::hasColumn('crm_contacts', 'tags')) {
                $table->json('tags')->nullable()->after('assigned_agent');
            }
            if (!Schema::hasColumn('crm_contacts', 'last_contacted_at')) {
                $table->timestamp('last_contacted_at')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        // Safe no-op
    }
};