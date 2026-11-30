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
            if (!Schema::hasColumn('crm_contacts', 'drip_step')) {
                $table->unsignedTinyInteger('drip_step')->default(0)->after('auto_whatsapp_enabled');
            }
            if (!Schema::hasColumn('crm_contacts', 'drip_active')) {
                $table->boolean('drip_active')->default(true)->after('drip_step');
            }
            if (!Schema::hasColumn('crm_contacts', 'next_drip_at')) {
                $table->timestamp('next_drip_at')->nullable()->after('drip_active');
            }
        });

        if (!Schema::hasTable('crm_screenings')) {
            Schema::create('crm_screenings', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->foreignId('crm_contact_id')->constrained('crm_contacts')->cascadeOnDelete();
                $table->foreignId('crm_deal_id')->nullable()->constrained('crm_deals')->nullOnDelete();
                $table->string('background_status')->default('pending'); // pending, passed, flagged, failed
                $table->string('background_ref')->nullable();
                $table->unsignedSmallInteger('credit_score')->default(650);
                $table->string('credit_status')->default('pending'); // pending, approved, conditional, declined
                $table->string('reference_status')->default('pending'); // pending, verified, issue_found
                $table->string('reference_contact')->nullable();
                $table->string('overall_decision')->default('review'); // approved, review, rejected
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('lifecycle_checklists')) {
            Schema::create('lifecycle_checklists', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->foreignId('crm_contact_id')->constrained('crm_contacts')->cascadeOnDelete();
                $table->string('checklist_type')->default('move_in'); // move_in, move_out
                $table->string('unit_label');
                $table->date('scheduled_date')->nullable();
                $table->json('items'); // array of {label, done}
                $table->string('status')->default('in_progress'); // in_progress, completed
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('lease_renewals')) {
            Schema::create('lease_renewals', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->foreignId('crm_contact_id')->constrained('crm_contacts')->cascadeOnDelete();
                $table->string('agreement_title');
                $table->string('agreement_type')->default('rental'); // rental, lease
                $table->date('current_end_date');
                $table->unsignedSmallInteger('notify_days_before')->default(30);
                $table->decimal('proposed_rent', 14, 2)->default(0);
                $table->string('status')->default('upcoming'); // upcoming, reminder_sent, renewed, churned
                $table->timestamp('last_notified_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('portal_requests')) {
            Schema::create('portal_requests', function (Blueprint $table) {
                $table->id();
                $table->ulid('ulid')->unique();
                $table->string('portal_type'); // tenant, owner, vendor
                $table->string('requester_name');
                $table->string('category'); // maintenance, payment, document, statement, payout, approval, vendor_invoice, work_order
                $table->string('reference_code')->nullable();
                $table->decimal('amount', 14, 2)->default(0);
                $table->string('status')->default('submitted'); // submitted, approved, paid, completed
                $table->text('details')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_requests');
        Schema::dropIfExists('lease_renewals');
        Schema::dropIfExists('lifecycle_checklists');
        Schema::dropIfExists('crm_screenings');
    }
};