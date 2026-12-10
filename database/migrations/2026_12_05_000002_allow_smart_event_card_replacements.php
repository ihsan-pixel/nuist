<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('smart_event_cards')) {
            Schema::table('smart_event_cards', function (Blueprint $table) {
                $indexes = collect(Schema::getIndexes('smart_event_cards'))->pluck('name');
                if (! $indexes->contains('smart_event_card_participant_status_idx')) $table->index(['participant_id', 'status'], 'smart_event_card_participant_status_idx');
            });
            $indexes = collect(Schema::getIndexes('smart_event_cards'))->pluck('name');
            if ($indexes->contains('smart_event_cards_participant_id_unique')) {
                Schema::table('smart_event_cards', function (Blueprint $table) { $table->dropUnique('smart_event_cards_participant_id_unique'); });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('smart_event_cards')) {
            Schema::table('smart_event_cards', function (Blueprint $table) {
                $table->dropIndex('smart_event_card_participant_status_idx');
                $table->unique('participant_id');
            });
        }
    }
};
