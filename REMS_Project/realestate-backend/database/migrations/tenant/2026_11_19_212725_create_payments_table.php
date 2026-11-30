<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('payment_method'); // M-Pesa, Bank
            $table->string('transaction_reference')->unique(); // M-Pesa Receipt No / Bank Ref (IDEMPOTENCY KEY)
            $table->string('status')->default('completed');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('payments'); }
};