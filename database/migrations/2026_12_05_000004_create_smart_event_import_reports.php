<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::create('smart_event_import_reports', function (Blueprint $table) { $table->id(); $table->foreignId('event_id')->constrained('smart_events')->cascadeOnDelete(); $table->foreignId('user_id')->constrained('users')->restrictOnDelete(); $table->string('filename')->nullable(); $table->unsignedInteger('total_rows')->default(0); $table->unsignedInteger('created_rows')->default(0); $table->unsignedInteger('duplicate_rows')->default(0); $table->unsignedInteger('invalid_rows')->default(0); $table->json('errors')->nullable(); $table->timestamps(); $table->index(['event_id', 'created_at']); }); }
    public function down(): void { Schema::dropIfExists('smart_event_import_reports'); }
};
