<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ExternalTeachingPermissionService as Service;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExternalTeachingPastDateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::getDriverName(), 'Tes ini hanya boleh jalan di sqlite.');

        Schema::create('izins', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('type');
            $t->string('status');
            $t->date('tanggal');
            $t->date('tanggal_selesai')->nullable();
            $t->json('hari_tidak_presensi')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->timestamps();
        });

        Carbon::setTestNow('2026-12-21 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(bool $flag): User
    {
        $user = new User();
        $user->forceFill(['id' => 588, 'role' => 'tenaga_pendidik', 'pemenuhan_beban_kerja_lain' => $flag]);

        DB::table('izins')->insert([
            'user_id' => 588, 'type' => Service::TYPE, 'status' => 'approved',
            'tanggal' => '2026-07-17', 'tanggal_selesai' => '2026-12-31',
            'hari_tidak_presensi' => '[1,6]', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $user;
    }

    public function test_past_monday_stays_excused_when_flag_is_off(): void
    {
        $user = $this->user(false);

        $this->assertTrue(Service::hasApprovedNoPresenceDay($user, '2026-12-07')); // Senin lalu
        $this->assertFalse(Service::hasApprovedNoPresenceDay($user, '2026-12-08')); // Selasa
    }

    public function test_today_and_future_require_the_flag(): void
    {
        $off = $this->user(false);
        $this->assertFalse(Service::hasApprovedNoPresenceDay($off, '2026-12-21'));
        $this->assertFalse(Service::hasApprovedNoPresenceDay($off, '2026-12-28'));

        $on = $this->user(true);
        $this->assertTrue(Service::hasApprovedNoPresenceDay($on, '2026-12-28'));
    }
}
