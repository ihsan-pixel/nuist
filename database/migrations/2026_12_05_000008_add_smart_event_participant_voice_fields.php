<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('smart_event_participants', function (Blueprint $table) {
            $table->string('name_audio_path')->nullable()->after('greeting_name');
        });
    }

    public function down(): void
    {
        Schema::table('smart_event_participants', fn (Blueprint $table) => $table->dropColumn('name_audio_path'));
    }
};
