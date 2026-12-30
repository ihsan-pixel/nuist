<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smart_event_prizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('smart_event_draws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete();
            $table->foreignId('prize_id')->nullable()->constrained('smart_event_prizes')->nullOnDelete();
            $table->foreignId('participant_id')->constrained('smart_event_participants')->cascadeOnDelete();
            $table->foreignId('drawn_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_absent')->default(false);
            $table->timestamps();
            // Satu peserta hanya bisa keluar sekali dalam satu event.
            $table->unique(['event_id', 'participant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('smart_event_draws');
        Schema::dropIfExists('smart_event_prizes');
    }
};
