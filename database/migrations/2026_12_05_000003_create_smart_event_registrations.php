<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('smart_event_registrations', function (Blueprint $table) {
            $table->id(); $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete(); $table->foreignId('participant_id')->constrained('smart_event_participants')->cascadeOnDelete(); $table->foreignId('card_id')->nullable()->constrained('smart_event_cards')->nullOnDelete(); $table->dateTime('registered_at'); $table->dateTime('distributed_at')->nullable(); $table->foreignId('registered_by')->constrained('users')->restrictOnDelete(); $table->string('device_identifier')->nullable(); $table->string('method', 24)->default('qr'); $table->string('status', 24)->default('registered'); $table->string('idempotency_key', 80); $table->json('metadata')->nullable(); $table->timestamps();
            $table->unique(['event_id', 'participant_id']); $table->unique(['event_id', 'idempotency_key']); $table->index(['event_id', 'registered_at']); $table->index(['event_id', 'status']);
        });
    }
    public function down(): void { Schema::dropIfExists('smart_event_registrations'); }
};
