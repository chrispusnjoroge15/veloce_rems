<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('event_type'); // e.g., 'PaymentReceived'
            $table->json('payload'); // The data of the event
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            
            // Index for the background worker to quickly find unprocessed events
            $table->index(['processed_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_events');
    }
};