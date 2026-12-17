<?php
declare(strict_types=1);

/**
 * functions.php
 * Kumpulan fungsi bantu untuk aplikasi SkinCare Reminder.
 */

// Semua perhitungan tanggal memakai zona waktu Indonesia Barat.
date_default_timezone_set('Asia/Jakarta');

/** Label judul tiap kategori langkah. */
const LABEL_KATEGORI = [
    'pagi'     => 'Rutinitas Pagi',
    'malam'    => 'Rutinitas Malam',
    'mingguan' => 'Perawatan Mingguan',
];

const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

const NAMA_BULAN = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

/**
 * Mengamankan teks sebelum dicetak ke HTML.
 */
function e($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Nama hari dari tanggal 'YYYY-MM-DD' (contoh: "Selasa"). */
function label_hari(string $tanggal): string
{
    return NAMA_HARI[(int) date('w', strtotime($tanggal))];
}

/** Tanggal ringkas (contoh: "8 Desember"). */
function label_tanggal(string $tanggal): string
{
    $ts = strtotime($tanggal);

    return date('j', $ts) . ' ' . NAMA_BULAN[(int) date('n', $ts)];
}

/** Tanggal lengkap (contoh: "Selasa, 8 Desember 2026"). */
function label_tanggal_lengkap(string $tanggal): string
{
    return label_hari($tanggal) . ', ' . label_tanggal($tanggal) . ' ' . date('Y', strtotime($tanggal));
}

/**
 * Membaca input dari body JSON atau form-urlencoded.
 */
function baca_input(): array
{
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($tipe, 'application/json') !== false) {
        $mentah = file_get_contents('php://input');
        $data = json_decode((string) $mentah, true);

        return is_array($data) ? $data : [];
    }

    return $_POST;
}

/**
 * Mengirim respons JSON lalu menghentikan skrip.
 */
function kirim_json(array $data, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Semua langkah, diurutkan: pagi -> malam -> mingguan.
 */
function semua_steps(PDO $pdo): array
{
    $sql = "SELECT * FROM steps
            ORDER BY CASE kategori WHEN 'pagi' THEN 1 WHEN 'malam' THEN 2 ELSE 3 END, urutan, id";

    return $pdo->query($sql)->fetchAll();
}

/**
 * Apakah langkah berlaku pada hari ISO tertentu (1 = Senin ... 7 = Minggu)?
 * Langkah pagi & malam selalu berlaku; langkah mingguan hanya di hari yang dijadwalkan.
 */
function step_berlaku(array $step, int $hariIso): bool
{
    if ($step['kategori'] !== 'mingguan') {
        return true;
    }

    $daftarHari = array_filter(
        array_map('intval', explode(',', (string) ($step['hari_mingguan'] ?? ''))),
        static fn(int $hari): bool => $hari >= 1 && $hari <= 7
    );

    return in_array($hariIso, $daftarHari, true);
}

/**
 * Langkah yang harus dikerjakan pada tanggal tertentu.
 */
function steps_untuk_tanggal(PDO $pdo, string $tanggal): array
{
    $hariIso = (int) date('N', strtotime($tanggal));

    return array_values(array_filter(
        semua_steps($pdo),
        static fn(array $step): bool => step_berlaku($step, $hariIso)
    ));
}

/**
 * Mengelompokkan langkah per kategori.
 */
function kelompokkan_steps(array $steps): array
{
    $hasil = ['pagi' => [], 'malam' => [], 'mingguan' => []];

    foreach ($steps as $step) {
        $hasil[$step['kategori']][] = $step;
    }

    return $hasil;
}

/**
 * Log centang pada satu tanggal: [step_id => 'HH:MM:SS'].
 */
function logs_tanggal(PDO $pdo, string $tanggal): array
{
    $stmt = $pdo->prepare('SELECT step_id, waktu_selesai FROM logs WHERE tanggal = ?');
    $stmt->execute([$tanggal]);

    $hasil = [];
    foreach ($stmt->fetchAll() as $baris) {
        $hasil[(int) $baris['step_id']] = $baris['waktu_selesai'];
    }

    return $hasil;
}

/**
 * Centang / batalkan centang sebuah langkah pada tanggal tertentu.
 * Mengembalikan status terbaru, waktu selesai, dan id langkah.
 *
 * @throws InvalidArgumentException bila langkah tidak ada atau tidak berlaku hari itu.
 */
function toggle_langkah(PDO $pdo, int $stepId, string $tanggal): array
{
    $stmt = $pdo->prepare('SELECT * FROM steps WHERE id = ?');
    $stmt->execute([$stepId]);
    $step = $stmt->fetch();

    if (!$step) {
        throw new InvalidArgumentException('Langkah tidak ditemukan.');
    }

    if (!step_berlaku($step, (int) date('N', strtotime($tanggal)))) {
        throw new InvalidArgumentException('Langkah ini tidak dijadwalkan pada hari tersebut.');
    }

    $cek = $pdo->prepare('SELECT id FROM logs WHERE step_id = ? AND tanggal = ?');
    $cek->execute([$stepId, $tanggal]);
    $sudahAda = $cek->fetchColumn();

    if ($sudahAda) {
        // Batalkan centang
        $hapus = $pdo->prepare('DELETE FROM logs WHERE step_id = ? AND tanggal = ?');
        $hapus->execute([$stepId, $tanggal]);

        return ['step_id' => $stepId, 'checked' => false, 'waktu_selesai' => null];
    }

    // Tandai selesai; UNIQUE(step_id, tanggal) mencegah data dobel.
    $waktu = date('H:i:s');
    $tambah = $pdo->prepare('INSERT OR IGNORE INTO logs (step_id, tanggal, waktu_selesai) VALUES (?, ?, ?)');
    $tambah->execute([$stepId, $tanggal, $waktu]);

    return ['step_id' => $stepId, 'checked' => true, 'waktu_selesai' => $waktu];
}

/**
 * Progres satu tanggal: jumlah selesai, total, dan persentase.
 */
function progress_tanggal(PDO $pdo, string $tanggal): array
{
    $steps = steps_untuk_tanggal($pdo, $tanggal);
    $logs  = logs_tanggal($pdo, $tanggal);

    $total   = count($steps);
    $selesai = 0;

    foreach ($steps as $step) {
        if (isset($logs[(int) $step['id']])) {
            $selesai++;
        }
    }

    return [
        'selesai' => $selesai,
        'total'   => $total,
        'persen'  => $total > 0 ? (int) round($selesai / $total * 100) : 0,
    ];
}

/**
 * Riwayat beberapa hari terakhir (lama -> baru).
 */
function riwayat_hari(PDO $pdo, int $jumlah = 7): array
{
    $hasil = [];

    for ($mundur = $jumlah - 1; $mundur >= 0; $mundur--) {
        $tanggal = date('Y-m-d', strtotime("-$mundur day"));
        $steps   = steps_untuk_tanggal($pdo, $tanggal);
        $logs    = logs_tanggal($pdo, $tanggal);

        $perKategori = [
            'pagi'     => ['selesai' => 0, 'total' => 0],
            'malam'    => ['selesai' => 0, 'total' => 0],
            'mingguan' => ['selesai' => 0, 'total' => 0],
        ];

        $tuntas = count($steps) > 0;

        foreach ($steps as $step) {
            $kategori = $step['kategori'];
            $perKategori[$kategori]['total']++;

            if (isset($logs[(int) $step['id']])) {
                $perKategori[$kategori]['selesai']++;
            } else {
                $tuntas = false;
            }
        }

        $hasil[] = [
            'tanggal'       => $tanggal,
            'label'         => label_hari($tanggal),
            'label_tanggal' => label_tanggal($tanggal),
            'pagi'          => $perKategori['pagi'],
            'malam'         => $perKategori['malam'],
            'mingguan'      => $perKategori['mingguan'],
            'tuntas'        => $tuntas,
        ];
    }

    return $hasil;
}

/**
 * Streak = hari berturut-turut yang semua langkahnya selesai.
 * Hari ini yang belum tuntas tidak memutus streak (dihitung dari kemarin).
 */
function hitung_streak(array $riwayat): int
{
    if (!$riwayat) {
        return 0;
    }

    $indeks = count($riwayat) - 1;

    if (!$riwayat[$indeks]['tuntas']) {
        $indeks--;
    }

    $streak = 0;
    for (; $indeks >= 0; $indeks--) {
        if (!$riwayat[$indeks]['tuntas']) {
            break;
        }
        $streak++;
    }

    return $streak;
}

/**
 * Pengaturan pengingat yang tersimpan (dengan nilai default).
 */
function get_settings(PDO $pdo): array
{
    $default = [
        'pagi_jam'           => '07:00',
        'malam_jam'          => '21:00',
        'sunscreen_jam'      => '07:30',
        'sunscreen_ulang'    => '1',
        'sunscreen_interval' => '3',
    ];

    foreach ($pdo->query('SELECT key, value FROM settings') as $baris) {
        if (array_key_exists($baris['key'], $default)) {
            $default[$baris['key']] = $baris['value'];
        }
    }

    return $default;
}

/** Memvalidasi format jam 24 jam "HH:MM". */
function validasi_jam($nilai): ?string
{
    $teks = trim((string) $nilai);

    return preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $teks) === 1 ? $teks : null;
}

/**
 * Menyimpan pengaturan pengingat setelah divalidasi.
 *
 * @throws InvalidArgumentException bila ada input yang tidak valid.
 */
function simpan_settings(PDO $pdo, array $data): array
{
    $pagi      = validasi_jam($data['pagi_jam'] ?? null);
    $malam     = validasi_jam($data['malam_jam'] ?? null);
    $sunscreen = validasi_jam($data['sunscreen_jam'] ?? null);

    if ($pagi === null) {
        throw new InvalidArgumentException('Jam rutinitas pagi tidak valid (format HH:MM).');
    }
    if ($malam === null) {
        throw new InvalidArgumentException('Jam rutinitas malam tidak valid (format HH:MM).');
    }
    if ($sunscreen === null) {
        throw new InvalidArgumentException('Jam pengingat sunscreen tidak valid (format HH:MM).');
    }

    $ulang = in_array($data['sunscreen_ulang'] ?? 0, [1, '1', true, 'true', 'on'], true) ? '1' : '0';

    $interval = filter_var(
        $data['sunscreen_interval'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 12]]
    );

    if ($interval === false) {
        throw new InvalidArgumentException('Interval pengingat ulang harus angka 1 sampai 12 jam.');
    }

    $stmt = $pdo->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)');

    foreach ([
        'pagi_jam'           => $pagi,
        'malam_jam'          => $malam,
        'sunscreen_jam'      => $sunscreen,
        'sunscreen_ulang'    => $ulang,
        'sunscreen_interval' => (string) $interval,
    ] as $key => $value) {
        $stmt->execute([$key, $value]);
    }

    return get_settings($pdo);
}

/* ==========================================================================
   Pengembangan Tugas 2: catatan produk & tanggal kedaluwarsa
   ========================================================================== */

/** Kategori produk yang boleh dipilih. */
const KATEGORI_PRODUK = [
    'Cleanser', 'Toner', 'Serum', 'Moisturizer', 'Sunscreen', 'Masker', 'Lainnya',
];

/**
 * Status kedaluwarsa sebuah tanggal terhadap hari ini.
 * Mengembalikan status ('kedaluwarsa'|'segera'|'aman'), label tampil,
 * dan sisa hari (negatif bila sudah lewat).
 */
function status_produk(string $tanggalKedaluwarsa): array
{
    $hariIni = new DateTimeImmutable(date('Y-m-d'));
    $target  = new DateTimeImmutable($tanggalKedaluwarsa);
    $sisa    = (int) $hariIni->diff($target)->format('%r%a');

    if ($sisa < 0) {
        return ['status' => 'kedaluwarsa', 'label' => 'Kedaluwarsa', 'sisa_hari' => $sisa];
    }

    if ($sisa <= 30) {
        return ['status' => 'segera', 'label' => 'Segera kedaluwarsa', 'sisa_hari' => $sisa];
    }

    return ['status' => 'aman', 'label' => 'Aman', 'sisa_hari' => $sisa];
}

/** Teks sisa hari yang ramah dibaca, misalnya "14 hari lagi" atau "lewat 5 hari". */
function teks_sisa_hari(int $sisaHari): string
{
    if ($sisaHari < 0) {
        return 'lewat ' . abs($sisaHari) . ' hari';
    }

    if ($sisaHari === 0) {
        return 'kedaluwarsa hari ini';
    }

    return $sisaHari . ' hari lagi';
}

/**
 * Semua produk terurut tanggal kedaluwarsa terdekat, dilengkapi status,
 * sisa hari, dan label tanggal berbahasa Indonesia.
 */
function daftar_produk(PDO $pdo): array
{
    $baris = $pdo->query(
        'SELECT id, nama, kategori, tanggal_kedaluwarsa, created_at
         FROM products
         ORDER BY tanggal_kedaluwarsa ASC, id ASC'
    )->fetchAll();

    return array_map(static function (array $produk): array {
        $status = status_produk((string) $produk['tanggal_kedaluwarsa']);

        return [
            'id'                  => (int) $produk['id'],
            'nama'                => $produk['nama'],
            'kategori'            => $produk['kategori'],
            'tanggal_kedaluwarsa' => $produk['tanggal_kedaluwarsa'],
            'label_tanggal'       => label_tanggal_lengkap((string) $produk['tanggal_kedaluwarsa']),
            'status'              => $status['status'],
            'label_status'        => $status['label'],
            'sisa_hari'           => $status['sisa_hari'],
            'teks_sisa'           => teks_sisa_hari($status['sisa_hari']),
            'created_at'          => $produk['created_at'],
        ];
    }, $baris);
}

/**
 * Menambah produk setelah divalidasi. Mengembalikan daftar produk terbaru.
 *
 * @throws InvalidArgumentException bila input tidak valid.
 */
function tambah_produk(PDO $pdo, array $data): array
{
    $nama     = trim((string) ($data['nama'] ?? ''));
    $kategori = trim((string) ($data['kategori'] ?? ''));
    $tanggal  = trim((string) ($data['tanggal_kedaluwarsa'] ?? ''));

    if ($nama === '') {
        throw new InvalidArgumentException('Nama produk wajib diisi.');
    }

    $panjang = function_exists('mb_strlen') ? mb_strlen($nama) : strlen($nama);
    if ($panjang > 80) {
        throw new InvalidArgumentException('Nama produk maksimal 80 karakter.');
    }

    if (!in_array($kategori, KATEGORI_PRODUK, true)) {
        throw new InvalidArgumentException('Kategori produk tidak valid.');
    }

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    if ($parsed === false || $parsed->format('Y-m-d') !== $tanggal) {
        throw new InvalidArgumentException('Tanggal kedaluwarsa wajib diisi dengan tanggal yang valid.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO products (nama, kategori, tanggal_kedaluwarsa) VALUES (?, ?, ?)'
    );
    $stmt->execute([$nama, $kategori, $tanggal]);

    return daftar_produk($pdo);
}

/**
 * Menghapus produk berdasarkan id. Mengembalikan daftar produk terbaru.
 *
 * @throws InvalidArgumentException bila produk tidak ditemukan.
 */
function hapus_produk(PDO $pdo, $id): array
{
    $idValid = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($idValid === false) {
        throw new InvalidArgumentException('Produk tidak ditemukan.');
    }

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$idValid]);

    if ($stmt->rowCount() === 0) {
        throw new InvalidArgumentException('Produk tidak ditemukan.');
    }

    return daftar_produk($pdo);
}
