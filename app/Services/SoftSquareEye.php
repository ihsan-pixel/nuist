<?php

namespace App\Services;

use BaconQrCode\Renderer\Eye\EyeInterface;
use BaconQrCode\Renderer\Eye\ModuleEye;
use BaconQrCode\Renderer\Module\RoundnessModule;
use BaconQrCode\Renderer\Path\Path;

/**
 * Mata QR bersudut membulat. Titik tengahnya sengaja tidak bulat penuh:
 * pembaca jsQR di meja registrasi/kiosk sering gagal pada titik lingkaran.
 */
class SoftSquareEye implements EyeInterface
{
    private const HALF = 1.5;
    private const RADIUS = 0.6;

    public function getExternalPath(): Path
    {
        return (new ModuleEye(new RoundnessModule(RoundnessModule::MEDIUM)))->getExternalPath();
    }

    public function getInternalPath(): Path
    {
        $a = self::HALF;
        $r = self::RADIUS;

        return (new Path())
            ->move(-$a + $r, -$a)
            ->line($a - $r, -$a)->ellipticArc($r, $r, 0, false, true, $a, -$a + $r)
            ->line($a, $a - $r)->ellipticArc($r, $r, 0, false, true, $a - $r, $a)
            ->line(-$a + $r, $a)->ellipticArc($r, $r, 0, false, true, -$a, $a - $r)
            ->line(-$a, -$a + $r)->ellipticArc($r, $r, 0, false, true, -$a + $r, -$a)
            ->close();
    }
}
