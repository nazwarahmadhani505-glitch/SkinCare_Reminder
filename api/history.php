<?php
declare(strict_types=1);

/**
 * api/history.php
 * Data riwayat 7 hari terakhir beserta streak.
 *
 * Request : GET
 * Respons : { ok, streak, hari: [ ...terbaru dulu ] }
 */

require_once __DIR__ . '/../includes/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    kirim_json(['ok' => false, 'error' => 'Gunakan metode GET.'], 405);
}

try {
    $pdo     = db();
    $riwayat = riwayat_hari($pdo, 7);

    kirim_json([
        'ok'     => true,
        'streak' => hitung_streak($riwayat),
        'hari'   => array_reverse($riwayat), // hari terbaru lebih dulu
    ]);
} catch (Throwable $err) {
    error_log('history.php: ' . $err->getMessage());
    kirim_json(['ok' => false, 'error' => 'Terjadi kesalahan pada server.'], 500);
}
