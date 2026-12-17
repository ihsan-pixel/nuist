<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'qr_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('qr_token', 24)->nullable()->unique()->after('nuist_id');
            });
        }

        DB::table('users')->whereNull('qr_token')->orderBy('id')->select('id')->chunkById(500, function ($users) {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update(['qr_token' => User::generateQrToken()]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'qr_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['qr_token']);
                $table->dropColumn('qr_token');
            });
        }
    }
};
