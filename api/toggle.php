<?php
declare(strict_types=1);

/**
 * api/toggle.php
 * Mencentang atau membatalkan centang satu langkah untuk hari ini.
 *
 * Request : POST JSON { "step_id": 3 }
 * Respons : { ok, step_id, checked, waktu_selesai, progress }
 */

require_once __DIR__ . '/../includes/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    kirim_json(['ok' => false, 'error' => 'Gunakan metode POST.'], 405);
}

try {
    $pdo   = db();
    $input = baca_input();

    $stepId = filter_var(
        $input['step_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($stepId === false) {
        kirim_json(['ok' => false, 'error' => 'step_id tidak valid.'], 422);
    }

    $tanggal = date('Y-m-d');
    $hasil   = toggle_langkah($pdo, (int) $stepId, $tanggal);

    kirim_json([
        'ok'       => true,
        'step_id'  => $hasil['step_id'],
        'checked'  => $hasil['checked'],
        'waktu_selesai' => $hasil['waktu_selesai'],
        'progress' => progress_tanggal($pdo, $tanggal),
    ]);
} catch (InvalidArgumentException $err) {
    kirim_json(['ok' => false, 'error' => $err->getMessage()], 422);
} catch (Throwable $err) {
    // Detail error tidak dikirim ke browser, cukup dicatat di log server.
    error_log('toggle.php: ' . $err->getMessage());
    kirim_json(['ok' => false, 'error' => 'Terjadi kesalahan pada server.'], 500);
}
