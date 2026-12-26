<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Setiap layar punya antrean sendiri. Null = antrean lama, atau dibuat saat belum ada layar.
        Schema::table('smart_event_welcome_jobs', function (Blueprint $table) {
            $table->foreignId('display_id')->nullable()->constrained('smart_event_displays')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('smart_event_welcome_jobs', fn (Blueprint $table) => $table->dropConstrainedForeignId('display_id'));
    }
};
