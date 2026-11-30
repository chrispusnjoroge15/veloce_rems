<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // 1. Vendor Bills (AP)
        Schema::create('vendor_bills', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('bill_number');
            $table->decimal('amount', 15, 2);
            $table->date('due_date');
            $table->string('status')->default('unpaid'); // unpaid, paid
            $table->timestamps();
        });

        // 2. Credit Notes
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('note_number');
            $table->decimal('amount', 15, 2);
            $table->string('reason');
            $table->timestamps();
        });

        // 3. Budgets
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('category'); // Maintenance, Utilities
            $table->decimal('budgeted_amount', 15, 2);
            $table->string('period'); // e.g., 2026
            $table->timestamps();
        });

        // 4. Purchase Orders (Procurement)
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('vendor_id')->constrained();
            $table->foreignId('property_id')->constrained();
            $table->string('po_number');
            $table->decimal('total_amount', 15, 2);
            $table->string('status')->default('draft'); // draft, approved, received
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('vendor_bills');
    }
};
