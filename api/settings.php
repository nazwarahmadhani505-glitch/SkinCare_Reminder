<?php
declare(strict_types=1);

/**
 * api/settings.php
 * Menyimpan jam pengingat dan pengaturan pengingat sunscreen.
 *
 * Request : POST JSON { pagi_jam, malam_jam, sunscreen_jam, sunscreen_ulang, sunscreen_interval }
 * Respons : { ok, settings }
 */

require_once __DIR__ . '/../includes/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    kirim_json(['ok' => false, 'error' => 'Gunakan metode POST.'], 405);
}

try {
    $pdo   = db();
    $input = baca_input();

    $settings = simpan_settings($pdo, $input);

    kirim_json(['ok' => true, 'settings' => $settings]);
} catch (InvalidArgumentException $err) {
    kirim_json(['ok' => false, 'error' => $err->getMessage()], 422);
} catch (Throwable $err) {
    error_log('settings.php: ' . $err->getMessage());
    kirim_json(['ok' => false, 'error' => 'Terjadi kesalahan pada server.'], 500);
}
