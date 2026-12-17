<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * db.php
 * Koneksi PDO SQLite. File database, tabel, dan data contoh dibuat otomatis
 * saat aplikasi pertama kali dijalankan.
 */

/**
 * Mengembalikan koneksi PDO (satu koneksi per request).
 *
 * Lokasi file database bisa diubah lewat environment variable SKINCARE_DB,
 * misalnya saat deploy agar file database berada di luar folder publik.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $lokasi = getenv('SKINCARE_DB');

    if ($lokasi === false || $lokasi === '') {
        $folder = dirname(__DIR__) . '/database';

        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        $lokasi = $folder . '/skincare.sqlite';
    } else {
        $folder = dirname($lokasi);

        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
    }

    $pdo = new PDO('sqlite:' . $lokasi, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    $pdo->exec('PRAGMA foreign_keys = ON');

    buat_tabel($pdo);
    isi_data_contoh($pdo);

    return $pdo;
}

/**
 * Membuat tabel bila belum ada.
 */
function buat_tabel(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS steps (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            nama          TEXT    NOT NULL,
            kategori      TEXT    NOT NULL CHECK (kategori IN ('pagi','malam','mingguan')),
            urutan        INTEGER NOT NULL DEFAULT 0,
            hari_mingguan TEXT    NULL,
            is_sunscreen  INTEGER NOT NULL DEFAULT 0 CHECK (is_sunscreen IN (0,1))
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS logs (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            step_id       INTEGER NOT NULL REFERENCES steps(id) ON DELETE CASCADE,
            tanggal       TEXT    NOT NULL,
            waktu_selesai TEXT    NOT NULL,
            UNIQUE (step_id, tanggal)
        )"
    );

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_logs_tanggal ON logs (tanggal)');

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS settings (
            key   TEXT PRIMARY KEY,
            value TEXT NOT NULL
        )"
    );

    // Pengembangan Tugas 2: catatan produk & tanggal kedaluwarsa.
    // CREATE TABLE IF NOT EXISTS membuat database lama otomatis mendapat
    // tabel baru ini tanpa kehilangan data yang sudah tersimpan.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS products (
            id                  INTEGER PRIMARY KEY AUTOINCREMENT,
            nama                TEXT NOT NULL,
            kategori            TEXT NOT NULL,
            tanggal_kedaluwarsa TEXT NOT NULL,
            created_at          TEXT NOT NULL DEFAULT (datetime('now'))
        )"
    );

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_products_kedaluwarsa ON products (tanggal_kedaluwarsa)');
}

/**
 * Mengisi data awal: pengaturan default, daftar langkah, dan riwayat contoh.
 * Aman dipanggil berulang kali (tidak menduplikasi data).
 */
function isi_data_contoh(PDO $pdo): void
{
    // Pengaturan default: tidak menimpa jam yang sudah diubah pengguna.
    $simpanSetting = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');

    foreach ([
        'pagi_jam'           => '07:00',
        'malam_jam'          => '21:00',
        'sunscreen_jam'      => '07:30',
        'sunscreen_ulang'    => '1',
        'sunscreen_interval' => '3',
    ] as $key => $value) {
        $simpanSetting->execute([$key, $value]);
    }

    // Produk contoh (Tugas 2) diisi terpisah agar database lama yang
    // langkahnya sudah terisi tetap mendapat data contoh produk.
    isi_produk_contoh($pdo);

    // Daftar langkah hanya diisi sekali, saat tabel masih kosong.
    $jumlahStep = (int) $pdo->query('SELECT COUNT(*) FROM steps')->fetchColumn();

    if ($jumlahStep > 0) {
        return;
    }

    $daftarStep = [
        // nama, kategori, urutan, hari_mingguan, is_sunscreen
        ['Cleanser', 'pagi', 1, null, 0],
        ['Toner', 'pagi', 2, null, 0],
        ['Serum', 'pagi', 3, null, 0],
        ['Moisturizer', 'pagi', 4, null, 0],
        ['Sunscreen', 'pagi', 5, null, 1],
        ['Makeup remover / cleanser', 'malam', 1, null, 0],
        ['Toner', 'malam', 2, null, 0],
        ['Serum', 'malam', 3, null, 0],
        ['Moisturizer', 'malam', 4, null, 0],
        ['Masker', 'mingguan', 1, '2,6', 0],   // Selasa & Sabtu
        ['Eksfoliasi', 'mingguan', 2, '7', 0], // Minggu
    ];

    $insert = $pdo->prepare(
        'INSERT INTO steps (nama, kategori, urutan, hari_mingguan, is_sunscreen) VALUES (?, ?, ?, ?, ?)'
    );

    foreach ($daftarStep as $step) {
        $insert->execute($step);
    }

    isi_riwayat_contoh($pdo);
}

/**
 * Riwayat contoh 6 hari ke belakang agar tabel riwayat dan streak langsung terlihat.
 * Hari ini sengaja dibiarkan kosong supaya bisa dicoba manual.
 */
function isi_riwayat_contoh(PDO $pdo): void
{
    // true = tuntas, angka = jumlah langkah malam yang dikerjakan.
    $pola = [
        6 => ['pagi' => true, 'malam' => 0],
        5 => ['pagi' => true, 'malam' => true],
        4 => ['pagi' => true, 'malam' => true],
        3 => ['pagi' => true, 'malam' => 2],
        2 => ['pagi' => true, 'malam' => true],
        1 => ['pagi' => true, 'malam' => true],
    ];

    $insert = $pdo->prepare(
        'INSERT OR IGNORE INTO logs (step_id, tanggal, waktu_selesai) VALUES (?, ?, ?)'
    );

    $semuaStep = semua_steps($pdo);

    foreach ($pola as $mundur => $target) {
        $tanggal = date('Y-m-d', strtotime("-$mundur day"));
        $hariIso = (int) date('N', strtotime($tanggal));

        $menitPagi  = 2;
        $menitMalam = 5;

        foreach ($semuaStep as $step) {
            if (!step_berlaku($step, $hariIso)) {
                continue;
            }

            $kategori = $step['kategori'];
            $tulis    = false;
            $waktu    = null;

            if ($kategori === 'pagi' && $target['pagi']) {
                $tulis = true;
                $waktu = sprintf('07:%02d:00', $menitPagi);
                $menitPagi += 3;
            }

            if ($kategori === 'malam') {
                $batas = $target['malam'] === true ? 99 : (int) $target['malam'];

                if ((int) $step['urutan'] <= $batas) {
                    $tulis = true;
                    $waktu = sprintf('21:%02d:00', $menitMalam);
                    $menitMalam += 3;
                }
            }

            if ($kategori === 'mingguan') {
                $tulis = true;
                $waktu = '20:15:00';
            }

            if ($tulis) {
                $insert->execute([(int) $step['id'], $tanggal, $waktu]);
            }
        }
    }
}

/**
 * Produk contoh untuk fitur catatan produk & tanggal kedaluwarsa (Tugas 2).
 * Hanya diisi bila tabel products masih kosong. Tanggal dibuat relatif
 * terhadap hari ini agar contoh statusnya selalu terlihat: satu sudah
 * kedaluwarsa, satu segera kedaluwarsa (<= 30 hari), dan satu masih aman.
 */
function isi_produk_contoh(PDO $pdo): void
{
    $jumlah = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

    if ($jumlah > 0) {
        return;
    }

    $contoh = [
        ['Toner contoh', 'Toner', date('Y-m-d', strtotime('-5 day'))],
        ['Sunscreen SPF 50 contoh', 'Sunscreen', date('Y-m-d', strtotime('+14 day'))],
        ['Moisturizer contoh', 'Moisturizer', date('Y-m-d', strtotime('+180 day'))],
    ];

    $insert = $pdo->prepare(
        'INSERT INTO products (nama, kategori, tanggal_kedaluwarsa) VALUES (?, ?, ?)'
    );

    foreach ($contoh as $produk) {
        $insert->execute($produk);
    }
}
