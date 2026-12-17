<?php
declare(strict_types=1);

/**
 * api/products.php
 * Catatan produk skincare dan tanggal kedaluwarsa (pengembangan Tugas 2).
 *
 * Request : POST JSON { action: "tambah", nama, kategori, tanggal_kedaluwarsa }
 *           POST JSON { action: "hapus", id }
 * Respons : { ok, products } atau { ok: false, error }
 */

require_once __DIR__ . '/../includes/db.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    kirim_json(['ok' => false, 'error' => 'Gunakan metode POST.'], 405);
}

try {
    $pdo    = db();
    $input  = baca_input();
    $action = (string) ($input['action'] ?? '');

    if ($action === 'tambah') {
        $products = tambah_produk($pdo, $input);
    } elseif ($action === 'hapus') {
        $products = hapus_produk($pdo, $input['id'] ?? null);
    } else {
        throw new InvalidArgumentException('Aksi tidak dikenal.');
    }

    kirim_json(['ok' => true, 'products' => $products]);
} catch (InvalidArgumentException $err) {
    kirim_json(['ok' => false, 'error' => $err->getMessage()], 422);
} catch (Throwable $err) {
    error_log('products.php: ' . $err->getMessage());
    kirim_json(['ok' => false, 'error' => 'Terjadi kesalahan pada server.'], 500);
}
