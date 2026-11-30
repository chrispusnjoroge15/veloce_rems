<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // 1. Bank Accounts
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name'); // e.g., Equity Bank - Operations
            $table->string('account_number');
            $table->decimal('balance', 15, 2)->default(0);
            $table->timestamps();
        });

        // 2. Bank Transactions (For Reconciliation)
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('bank_account_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('description');
            $table->decimal('amount', 15, 2);
            $table->string('type'); // deposit, withdrawal
            $table->string('status')->default('unreconciled'); // unreconciled, reconciled
            $table->timestamps();
        });

        // 3. Owner Disbursements (Payouts)
        Schema::create('owner_disbursements', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->constrained('users'); // The Owner
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->date('payout_date');
            $table->decimal('amount', 15, 2);
            $table->string('status')->default('pending'); // pending, paid
            $table->string('reference')->nullable(); // Bank Ref
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('owner_disbursements');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_accounts');
    }
};
