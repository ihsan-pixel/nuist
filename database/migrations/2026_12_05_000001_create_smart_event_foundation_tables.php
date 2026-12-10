<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('smart_events', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('slug')->unique();
            $table->text('description')->nullable(); $table->string('organizer')->nullable();
            $table->string('location_name')->nullable(); $table->text('location_address')->nullable();
            $table->string('timezone', 64)->default('Asia/Jakarta'); $table->dateTime('start_at')->nullable(); $table->dateTime('end_at')->nullable();
            $table->string('status', 20)->default('draft')->index(); $table->string('logo_path')->nullable(); $table->string('background_path')->nullable();
            $table->string('tagline')->nullable(); $table->json('settings')->nullable(); $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps(); $table->index(['status', 'start_at']);
        });
        Schema::create('smart_event_memberships', function (Blueprint $table) {
            $table->id(); $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete(); $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 32); $table->json('permissions'); $table->boolean('is_active')->default(true); $table->timestamps();
            $table->unique(['event_id', 'user_id', 'role']); $table->index(['event_id', 'role', 'is_active']);
        });
        Schema::create('smart_event_categories', function (Blueprint $table) {
            $table->id(); $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete(); $table->string('name'); $table->unsignedInteger('sort_order')->default(0); $table->boolean('is_active')->default(true); $table->timestamps();
            $table->unique(['event_id', 'name']); $table->index(['event_id', 'is_active']);
        });
        Schema::create('smart_event_participants', function (Blueprint $table) {
            $table->id(); $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete(); $table->string('participant_number', 32); $table->string('full_name'); $table->string('greeting_name')->nullable(); $table->string('organization')->nullable(); $table->string('position')->nullable(); $table->foreignId('category_id')->nullable()->constrained('smart_event_categories')->nullOnDelete(); $table->string('group_name')->nullable(); $table->boolean('is_vip')->default(false); $table->boolean('is_active')->default(true); $table->string('status', 24)->default('invited'); $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
            $table->unique(['event_id', 'participant_number'], 'smart_event_participant_number_unique'); $table->index(['event_id', 'full_name'], 'smart_event_participant_name_idx'); $table->index(['event_id', 'organization'], 'smart_event_participant_org_idx'); $table->index(['event_id', 'category_id', 'is_vip', 'is_active'], 'smart_event_participant_scope_idx');
        });
        Schema::create('smart_event_cards', function (Blueprint $table) {
            $table->id(); $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete(); $table->foreignId('participant_id')->constrained('smart_event_participants')->cascadeOnDelete(); $table->string('card_number', 40); $table->string('token_hash', 64)->unique(); $table->text('raw_token')->nullable(); $table->string('status', 20)->default('generated'); $table->dateTime('printed_at')->nullable(); $table->dateTime('distributed_at')->nullable(); $table->dateTime('revoked_at')->nullable(); $table->foreignId('replaced_by_id')->nullable()->constrained('smart_event_cards')->nullOnDelete(); $table->timestamps();
            $table->unique(['event_id', 'card_number']); $table->index(['participant_id', 'status'], 'smart_event_card_participant_status_idx'); $table->index(['event_id', 'status']);
        });
        Schema::create('smart_event_activity_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('event_id')->nullable()->constrained('smart_events')->nullOnDelete(); $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('action', 80); $table->string('subject_type')->nullable(); $table->unsignedBigInteger('subject_id')->nullable(); $table->string('reason')->nullable(); $table->json('metadata')->nullable(); $table->timestamps();
            $table->index(['event_id', 'created_at']); $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('smart_event_activity_logs'); Schema::dropIfExists('smart_event_cards'); Schema::dropIfExists('smart_event_participants'); Schema::dropIfExists('smart_event_categories'); Schema::dropIfExists('smart_event_memberships'); Schema::dropIfExists('smart_events');
    }
};
