<?php

use App\Models\Siswa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->unsignedTinyInteger('tingkat')->nullable()->after('kelas');
        });

        Siswa::whereNotNull('kelas')->orderBy('id')->chunkById(500, function ($students) {
            foreach ($students as $student) {
                $student->save();
            }
        });
    }

    public function down(): void
    {
        Schema::table('siswa', function (Blueprint $table) {
            $table->dropColumn('tingkat');
        });
    }
};
