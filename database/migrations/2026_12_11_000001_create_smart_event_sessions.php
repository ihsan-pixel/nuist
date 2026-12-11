<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smart_event_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete();
            $table->string('name');
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->timestamps();
            $table->index(['event_id', 'opens_at']);
        });

        // Satu peserta dicatat sekali per sesi. Kedatangan pertama tetap di smart_event_registrations.
        Schema::create('smart_event_session_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('smart_event_sessions')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('smart_event_participants')->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained('smart_event_registrations')->cascadeOnDelete();
            $table->dateTime('attended_at');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('device_identifier')->nullable();
            $table->timestamps();
            $table->unique(['session_id', 'participant_id'], 'se_attendance_session_participant_unique');
            $table->index(['event_id', 'participant_id'], 'se_attendance_event_participant_idx');
        });

        Schema::table('smart_event_welcome_jobs', function (Blueprint $table) {
            $table->foreignId('session_id')->nullable()->constrained('smart_event_sessions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('smart_event_welcome_jobs', fn (Blueprint $table) => $table->dropConstrainedForeignId('session_id'));
        Schema::dropIfExists('smart_event_session_attendances');
        Schema::dropIfExists('smart_event_sessions');
    }
};
