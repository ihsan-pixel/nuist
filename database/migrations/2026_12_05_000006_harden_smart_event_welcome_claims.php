<?php
use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::table('smart_event_welcome_jobs', function(Blueprint $t){$t->string('claimed_by_display',120)->nullable()->index();$t->string('claim_token_hash',64)->nullable()->index();}); } public function down(): void { Schema::table('smart_event_welcome_jobs', function(Blueprint $t){$t->dropColumn(['claimed_by_display','claim_token_hash']);}); } };
