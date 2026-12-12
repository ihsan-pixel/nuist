<?php

return [
    // Presensi pulang ditolak bila belum sekian menit sejak presensi masuk, agar
    // pindai wajah dua kali berturut-turut tidak tercatat sebagai pulang.
    'min_checkout_minutes' => (int) env('PRESENSI_JEDA_PULANG_MENIT', 30),

    'office_wifi_allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('OFFICE_WIFI_ALLOWED_IPS', ''))
    ))),
];
