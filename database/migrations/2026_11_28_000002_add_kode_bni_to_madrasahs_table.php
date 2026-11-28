<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('madrasahs', fn (Blueprint $table) => $table->string('kode_bni', 6)->nullable()->after('scod')); }
    public function down(): void { Schema::table('madrasahs', fn (Blueprint $table) => $table->dropColumn('kode_bni')); }
};
