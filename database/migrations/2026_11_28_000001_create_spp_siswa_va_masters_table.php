<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('spp_siswa_va_masters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('madrasah_id')->index();
            $table->unsignedBigInteger('siswa_id')->index();
            $table->string('kode_bni', 30)->nullable();
            $table->string('virtual_account', 30);
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
            $table->unique('virtual_account');
            $table->unique(['madrasah_id', 'siswa_id']);
        });
    }

    public function down(): void { Schema::dropIfExists('spp_siswa_va_masters'); }
};
