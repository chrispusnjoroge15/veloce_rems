<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_contacts')) {
            Schema::create('crm_contacts', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->string('full_name');
                $table->string('company_name')->nullable();
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('secondary_phone')->nullable();
                $table->string('kra_pin')->nullable();
                $table->string('contact_role')->default('prospect');
                $table->string('lifecycle_stage')->default('lead');
                $table->unsignedTinyInteger('lead_score')->default(50);
                $table->string('temperature')->default('warm');
                $table->string('lead_source')->default('walk_in');
                $table->string('preferred_property_type')->nullable();
                $table->string('preferred_locations')->nullable();
                $table->string('occupancy_type')->default('rental'); // rental (90%) or lease (10%)
                $table->date('lease_start_date')->nullable();
                $table->unsignedTinyInteger('billing_day')->default(5);
                $table->unsignedTinyInteger('reminder_days_before')->default(3);
                $table->boolean('auto_whatsapp_enabled')->default(true);
                $table->timestamp('next_whatsapp_reminder_at')->nullable();
                $table->text('whatsapp_template')->nullable();
                $table->string('payment_plan_summary')->nullable();
                $table->decimal('budget_min', 14, 2)->default(0);
                $table->decimal('budget_max', 14, 2)->default(0);
                $table->string('assigned_agent')->nullable();
                $table->json('tags')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('last_contacted_at')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('crm_contacts', function (Blueprint $table) {
                if (!Schema::hasColumn('crm_contacts', 'occupancy_type')) {
                    $table->string('occupancy_type')->default('rental')->after('preferred_locations');
                }
                if (!Schema::hasColumn('crm_contacts', 'lease_start_date')) {
                    $table->date('lease_start_date')->nullable()->after('occupancy_type');
                }
                if (!Schema::hasColumn('crm_contacts', 'billing_day')) {
                    $table->unsignedTinyInteger('billing_day')->default(5)->after('lease_start_date');
                }
                if (!Schema::hasColumn('crm_contacts', 'reminder_days_before')) {
                    $table->unsignedTinyInteger('reminder_days_before')->default(3)->after('billing_day');
                }
                if (!Schema::hasColumn('crm_contacts', 'auto_whatsapp_enabled')) {
                    $table->boolean('auto_whatsapp_enabled')->default(true)->after('reminder_days_before');
                }
                if (!Schema::hasColumn('crm_contacts', 'next_whatsapp_reminder_at')) {
                    $table->timestamp('next_whatsapp_reminder_at')->nullable()->after('auto_whatsapp_enabled');
                }
                if (!Schema::hasColumn('crm_contacts', 'whatsapp_template')) {
                    $table->text('whatsapp_template')->nullable()->after('next_whatsapp_reminder_at');
                }
                if (!Schema::hasColumn('crm_contacts', 'payment_plan_summary')) {
                    $table->string('payment_plan_summary')->nullable()->after('whatsapp_template');
                }
            });
        }

        if (!Schema::hasTable('crm_deals')) {
            Schema::create('crm_deals', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->foreignId('crm_contact_id')->constrained('crm_contacts')->cascadeOnDelete();
                $table->unsignedBigInteger('property_id')->nullable();
                $table->unsignedBigInteger('unit_id')->nullable();
                $table->string('title');
                $table->string('deal_type')->default('rental');
                $table->string('stage')->default('inquiry');
                $table->timestamp('stage_entered_at')->nullable();
                $table->decimal('deal_value', 14, 2)->default(0);
                $table->decimal('commission_rate', 5, 2)->default(5.00);
                $table->decimal('commission_amount', 14, 2)->default(0);
                $table->unsignedTinyInteger('probability')->default(25);
                $table->date('expected_close_date')->nullable();
                $table->string('assigned_agent')->nullable();
                $table->text('notes')->nullable();
                $table->string('lost_reason')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_activities')) {
            Schema::create('crm_activities', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->foreignId('crm_contact_id')->constrained('crm_contacts')->cascadeOnDelete();
                $table->foreignId('crm_deal_id')->nullable()->constrained('crm_deals')->nullOnDelete();
                $table->unsignedBigInteger('property_id')->nullable();
                $table->string('activity_type')->default('call');
                $table->string('subject');
                $table->text('details')->nullable();
                $table->string('outcome')->nullable();
                $table->timestamp('due_at')->nullable();
                $table->boolean('is_completed')->default(false);
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_message_logs')) {
            Schema::create('crm_message_logs', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->foreignId('crm_contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
                $table->string('channel'); // email, sms, whatsapp
                $table->string('campaign_type')->default('direct');
                $table->string('recipient');
                $table->string('subject')->nullable();
                $table->text('body');
                $table->text('action_url')->nullable(); // free wa.me click-to-chat link when applicable
                $table->string('status')->default('queued');
                $table->string('provider_ref')->nullable();
                $table->timestamps();
            });
        } elseif (!Schema::hasColumn('crm_message_logs', 'action_url')) {
            Schema::table('crm_message_logs', function (Blueprint $table) {
                $table->text('action_url')->nullable()->after('body');
            });
        }

        if (!Schema::hasTable('crm_cases')) {
            Schema::create('crm_cases', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->foreignId('crm_contact_id')->constrained('crm_contacts')->cascadeOnDelete();
                $table->string('case_type')->default('complaint');
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('priority')->default('medium');
                $table->string('status')->default('open');
                $table->decimal('agreed_installment', 14, 2)->default(0);
                $table->date('next_installment_date')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Keep data safe
    }
};