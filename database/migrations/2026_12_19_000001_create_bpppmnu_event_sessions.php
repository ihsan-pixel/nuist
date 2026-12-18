<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bpppmnu_event_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('bpppmnu_events')->restrictOnDelete();
            $table->string('title', 255);
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->dateTime('attendance_open_at');
            $table->dateTime('attendance_close_at');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['event_id', 'attendance_open_at']);
        });

        // Event tanpa sesi tetap memakai satu jendela presensi (session_id NULL).
        Schema::table('bpppmnu_event_attendances', function (Blueprint $table) {
            $table->foreignId('session_id')->nullable()->after('user_id')
                ->constrained('bpppmnu_event_sessions')->restrictOnDelete();
            $table->unique(['event_id', 'user_id', 'session_id'], 'bpppmnu_attendance_session_unique');
        });
        Schema::table('bpppmnu_event_attendances', function (Blueprint $table) {
            $table->dropUnique('bpppmnu_attendance_unique');
        });

        Schema::table('bpppmnu_event_guest_attendances', function (Blueprint $table) {
            $table->foreignId('session_id')->nullable()->after('guest_invitation_id')
                ->constrained('bpppmnu_event_sessions')->restrictOnDelete();
            $table->unique(['event_id', 'guest_invitation_id', 'session_id'], 'bpppmnu_guest_session_unique');
        });
        Schema::table('bpppmnu_event_guest_attendances', function (Blueprint $table) {
            $table->dropUnique('bpppmnu_guest_invitation_attendance_unique');
        });
    }

    public function down(): void
    {
        Schema::table('bpppmnu_event_guest_attendances', function (Blueprint $table) {
            $table->unique(['event_id', 'guest_invitation_id'], 'bpppmnu_guest_invitation_attendance_unique');
        });
        Schema::table('bpppmnu_event_guest_attendances', function (Blueprint $table) {
            $table->dropUnique('bpppmnu_guest_session_unique');
            $table->dropConstrainedForeignId('session_id');
        });
        Schema::table('bpppmnu_event_attendances', function (Blueprint $table) {
            $table->unique(['event_id', 'user_id'], 'bpppmnu_attendance_unique');
        });
        Schema::table('bpppmnu_event_attendances', function (Blueprint $table) {
            $table->dropUnique('bpppmnu_attendance_session_unique');
            $table->dropConstrainedForeignId('session_id');
        });
        Schema::dropIfExists('bpppmnu_event_sessions');
    }
};
