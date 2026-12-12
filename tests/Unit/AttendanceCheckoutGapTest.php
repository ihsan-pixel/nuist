<?php

namespace Tests\Unit;

use App\Models\Presensi;
use App\Services\AttendanceWorkflowService;
use Carbon\Carbon;
use Tests\TestCase;

class AttendanceCheckoutGapTest extends TestCase
{
    public function test_checkout_is_refused_until_thirty_minutes_after_check_in(): void
    {
        config(['attendance.min_checkout_minutes' => 30]);
        $workflow = app(AttendanceWorkflowService::class);
        $masuk = Carbon::parse('2026-12-14 06:45:00', config('app.timezone'));
        $presensi = (new Presensi)->forceFill(['waktu_masuk' => $masuk->format('Y-m-d H:i:s')]);

        $this->assertSame(
            'Anda sudah presensi masuk pukul 06.45. Presensi pulang baru bisa dilakukan mulai pukul 07.15.',
            $workflow->checkoutTooSoonMessage($presensi, $masuk->copy()->addSeconds(20)),
        );
        $this->assertNotNull($workflow->checkoutTooSoonMessage($presensi, $masuk->copy()->addMinutes(29)));
        $this->assertNull($workflow->checkoutTooSoonMessage($presensi, $masuk->copy()->addMinutes(30)));
        $this->assertNull($workflow->checkoutTooSoonMessage($presensi, $masuk->copy()->addHours(8)));
        $this->assertNull($workflow->checkoutTooSoonMessage(new Presensi, $masuk));
        $this->assertNull($workflow->checkoutTooSoonMessage(null, $masuk));
    }
}
