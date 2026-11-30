<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // 1. Chart of Accounts
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('code')->unique(); // e.g., 1000, 2000
            $table->string('name'); // e.g., Cash, Accounts Receivable, Rent Revenue
            $table->string('type'); // asset, liability, equity, revenue, expense
            $table->decimal('balance', 15, 2)->default(0);
            $table->timestamps();
        });

        // 2. Journal Entries (The Transaction Header)
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->date('date');
            $table->string('reference')->nullable(); // e.g., Invoice # or Receipt #
            $table->string('description');
            $table->string('status')->default('posted'); // draft, posted
            $table->timestamps();
        });

        // 3. Journal Entry Lines (The Debits and Credits)
        Schema::create('journal_entry_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('chart_of_accounts');
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->timestamps();
        });

        // 4. Fixed Assets
        Schema::create('fixed_assets', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name'); // e.g., Generator, Elevator
            $table->date('purchase_date');
            $table->decimal('cost', 15, 2);
            $table->decimal('salvage_value', 15, 2)->default(0);
            $table->integer('useful_life'); // in years
            $table->string('method')->default('straight_line');
            $table->decimal('current_value', 15, 2);
            $table->timestamps();
        });

        // 5. Tax Records (VAT, WHT)
        Schema::create('tax_records', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('period'); // e.g., 2026-11 (Nov 2026)
            $table->string('type'); // VAT, WHT, Corporate
            $table->decimal('amount', 15, 2);
            $table->string('status')->default('pending'); // pending, filed, paid
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('tax_records');
        Schema::dropIfExists('fixed_assets');
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('chart_of_accounts');
    }
};
