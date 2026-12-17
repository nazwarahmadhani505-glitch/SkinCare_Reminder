<?php
declare(strict_types=1);

/**
 * index.php
 * Dashboard SkinCare Reminder: checklist hari ini, progres, pengaturan pengingat,
 * dan riwayat 7 hari terakhir. Tanpa login (satu profil demo).
 */

require_once __DIR__ . '/includes/db.php';

$pdo     = db();
$tanggal = date('Y-m-d');

$stepsHariIni = steps_untuk_tanggal($pdo, $tanggal);
$grup         = kelompokkan_steps($stepsHariIni);
$logs         = logs_tanggal($pdo, $tanggal);
$progres      = progress_tanggal($pdo, $tanggal);
$riwayat      = riwayat_hari($pdo, 7);
$streak       = hitung_streak($riwayat);
$settings     = get_settings($pdo);
$products     = daftar_produk($pdo);

// Data yang dikirim ke JavaScript (pengingat & update checklist tanpa reload).
$appData = [
    'tanggal'    => $tanggal,
    'settings'   => $settings,
    'steps'      => array_map(static fn(array $step): array => [
        'id'        => (int) $step['id'],
        'nama'      => $step['nama'],
        'kategori'  => $step['kategori'],
        'sunscreen' => (int) $step['is_sunscreen'] === 1,
    ], $stepsHariIni),
    'waktu'      => $logs,
    'tercentang' => array_keys($logs),
];

/**
 * Mencetak satu baris langkah pada checklist.
 */
function render_langkah(array $step, array $logs): void
{
    $id      = (int) $step['id'];
    $selesai = isset($logs[$id]);
    $waktu   = $selesai ? substr((string) $logs[$id], 0, 5) : '';
    $sunscreen = (int) $step['is_sunscreen'] === 1;
    ?>
    <div class="step<?= $selesai ? ' is-done' : '' ?>" data-step-row="<?= $id ?>">
        <button type="button" class="step-main" data-step="<?= $id ?>" aria-pressed="<?= $selesai ? 'true' : 'false' ?>">
            <span class="step-check" aria-hidden="true">&#10003;</span>
            <span class="step-text">
                <span class="step-name"><?= e($step['nama']) ?></span>
                <?php if ($sunscreen): ?>
                    <span class="step-hint">Pengingat khusus &middot; ulangi tiap beberapa jam</span>
                <?php endif; ?>
            </span>
            <span class="step-time" data-waktu><?= e($waktu) ?></span>
        </button>
        <button type="button" class="step-undo" data-step="<?= $id ?>" <?= $selesai ? '' : 'hidden' ?>>
            Batalkan centang
        </button>
    </div>
    <?php
}

/** Jumlah langkah selesai per kategori (untuk tampilan awal). */
function hitung_kategori(array $steps, array $logs): array
{
    $hasil = ['selesai' => 0, 'total' => count($steps)];

    foreach ($steps as $step) {
        if (isset($logs[(int) $step['id']])) {
            $hasil['selesai']++;
        }
    }

    return $hasil;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7c6d9">
    <title>SkinCare Reminder &middot; Checklist Rutinitas Harian</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="wrap">
        <header class="hero">
            <div class="hero-top">
                <p class="eyebrow">SkinCare Reminder</p>
                <span class="streak-badge" title="Hari berturut-turut dengan rutinitas lengkap">
                    &#128293; <?= (int) $streak ?> hari
                </span>
            </div>
            <h1>Rutinitas kulit hari ini</h1>
            <p class="hero-sub">
                <?= e(label_tanggal_lengkap($tanggal)) ?> &middot; centang langkah yang sudah kamu pakai,
                pengingat akan menemanimu sepanjang hari.
            </p>
        </header>

        <section class="card progress-card" aria-labelledby="judul-progres">
            <div class="progress-head">
                <div>
                    <h2 id="judul-progres" class="eyebrow">Progres hari ini</h2>
                    <p class="progress-persen" data-progress-persen><?= (int) $progres['persen'] ?>%</p>
                    <p class="muted" data-progress-text>
                        <?= (int) $progres['selesai'] ?> dari <?= (int) $progres['total'] ?> langkah selesai
                    </p>
                </div>
                <div class="streak-card">
                    <span class="streak-number"><?= (int) $streak ?></span>
                    <span class="streak-label">hari<br>berturut-turut</span>
                </div>
            </div>
            <div class="progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                 aria-valuenow="<?= (int) $progres['persen'] ?>" aria-label="Progres rutinitas hari ini">
                <div class="progress-fill" data-progress-bar style="width: <?= (int) $progres['persen'] ?>%"></div>
            </div>
        </section>

        <div class="layout">
            <main class="checklist-col">
                <?php foreach (['pagi', 'malam', 'mingguan'] as $kategori): ?>
                    <?php
                    $daftar = $grup[$kategori];
                    if (!$daftar) {
                        continue;
                    }
                    $hitung = hitung_kategori($daftar, $logs);
                    ?>
                    <section class="card checklist" aria-labelledby="judul-<?= $kategori ?>">
                        <div class="card-head">
                            <div>
                                <h2 id="judul-<?= $kategori ?>"><?= e(LABEL_KATEGORI[$kategori]) ?></h2>
                                <p class="card-sub" data-jadwal="<?= $kategori ?>">
                                    <?php if ($kategori === 'pagi'): ?>
                                        Pengingat pukul <span data-jam="pagi"><?= e($settings['pagi_jam']) ?></span>
                                    <?php elseif ($kategori === 'malam'): ?>
                                        Pengingat pukul <span data-jam="malam"><?= e($settings['malam_jam']) ?></span>
                                    <?php else: ?>
                                        Hanya muncul di hari yang dijadwalkan
                                    <?php endif; ?>
                                </p>
                            </div>
                            <span class="count" data-count="<?= $kategori ?>">
                                <?= (int) $hitung['selesai'] ?>/<?= (int) $hitung['total'] ?>
                            </span>
                        </div>

                        <div class="steps">
                            <?php foreach ($daftar as $step) {
                                render_langkah($step, $logs);
                            } ?>
                        </div>
                    </section>
                <?php endforeach; ?>

                <?php if (!$grup['mingguan']): ?>
                    <p class="info-note">
                        Hari ini tidak ada perawatan mingguan. Masker dijadwalkan Selasa &amp; Sabtu,
                        eksfoliasi hari Minggu.
                    </p>
                <?php endif; ?>
            </main>

            <aside class="side-col">
                <form id="settings-form" class="card settings" novalidate>
                    <div class="card-head">
                        <h2>Jam pengingat</h2>
                    </div>
                    <p class="card-sub">Ubah jam agar pengingat muncul sesuai waktumu.</p>

                    <div class="field-grid">
                        <label class="field">
                            <span>Rutinitas pagi</span>
                            <input type="time" id="set-pagi" value="<?= e($settings['pagi_jam']) ?>" required>
                        </label>
                        <label class="field">
                            <span>Rutinitas malam</span>
                            <input type="time" id="set-malam" value="<?= e($settings['malam_jam']) ?>" required>
                        </label>
                        <label class="field">
                            <span>Sunscreen</span>
                            <input type="time" id="set-sunscreen" value="<?= e($settings['sunscreen_jam']) ?>" required>
                        </label>
                        <label class="field">
                            <span>Ulang tiap (jam)</span>
                            <input type="number" id="set-interval" min="1" max="12" step="1"
                                   value="<?= e($settings['sunscreen_interval']) ?>" required>
                        </label>
                    </div>

                    <label class="switch">
                        <input type="checkbox" id="set-ulang" <?= $settings['sunscreen_ulang'] === '1' ? 'checked' : '' ?>>
                        <span>Pengingat ulang sunscreen</span>
                    </label>

                    <div class="btn-row">
                        <button type="submit" class="btn btn-primary">Simpan pengaturan</button>
                        <button type="button" class="btn btn-ghost" id="btn-test-reminder">Tes Pengingat</button>
                    </div>

                    <p class="status" data-settings-status role="status"></p>

                    <div class="notif-box">
                        <p class="muted small" data-notif-status>
                            Aktifkan notifikasi agar pengingat muncul sebagai notifikasi browser.
                        </p>
                        <button type="button" class="btn btn-mint" id="btn-notif">Aktifkan notifikasi</button>
                        <p class="muted small">
                            Tanpa notifikasi, pengingat tetap tampil sebagai banner di halaman ini.
                        </p>
                    </div>
                </form>
            </aside>
        </div>

        <section class="card history" aria-labelledby="judul-riwayat">
            <div class="card-head">
                <div>
                    <h2 id="judul-riwayat">Riwayat 7 hari terakhir</h2>
                    <p class="card-sub">Tuntas = semua langkah hari itu selesai.</p>
                </div>
                <span class="count">streak <?= (int) $streak ?> hari</span>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Hari</th>
                            <th scope="col">Pagi</th>
                            <th scope="col">Malam</th>
                            <th scope="col">Mingguan</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach (array_reverse($riwayat) as $baris): ?>
                        <tr class="<?= $baris['tanggal'] === $tanggal ? 'is-today' : '' ?>">
                            <td>
                                <strong><?= e($baris['label']) ?></strong>
                                <?php if ($baris['tanggal'] === $tanggal): ?>
                                    <span class="today-tag">hari ini</span>
                                <?php endif; ?>
                                <br>
                                <span class="muted small"><?= e($baris['label_tanggal']) ?></span>
                            </td>
                            <td><?= (int) $baris['pagi']['selesai'] ?>/<?= (int) $baris['pagi']['total'] ?></td>
                            <td><?= (int) $baris['malam']['selesai'] ?>/<?= (int) $baris['malam']['total'] ?></td>
                            <td>
                                <?php if ((int) $baris['mingguan']['total'] > 0): ?>
                                    <?= (int) $baris['mingguan']['selesai'] ?>/<?= (int) $baris['mingguan']['total'] ?>
                                <?php else: ?>
                                    <span class="muted">&ndash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($baris['tuntas']): ?>
                                    <span class="pill pill-ok">Tuntas</span>
                                <?php else: ?>
                                    <span class="pill pill-no">Belum</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card products" aria-labelledby="judul-produk">
            <div class="card-head">
                <div>
                    <h2 id="judul-produk">Produk &amp; Kedaluwarsa</h2>
                    <p class="card-sub">Catat produk skincare dan tanggal kedaluwarsanya agar tidak terpakai setelah lewat masa pakai.</p>
                </div>
                <span class="count" data-product-count><?= count($products) ?> produk</span>
            </div>

            <form id="product-form" class="product-form" novalidate>
                <label class="field">
                    <span>Nama produk</span>
                    <input type="text" id="prod-nama" maxlength="80" placeholder="Mis. Serum Vitamin C" required>
                </label>
                <label class="field">
                    <span>Kategori</span>
                    <select id="prod-kategori" required>
                        <?php foreach (KATEGORI_PRODUK as $kategoriProduk): ?>
                            <option value="<?= e($kategoriProduk) ?>"><?= e($kategoriProduk) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span>Tanggal kedaluwarsa</span>
                    <input type="date" id="prod-tanggal" required>
                </label>
                <button type="submit" class="btn btn-primary">Tambah produk</button>
            </form>

            <p class="status" data-product-status role="status"></p>

            <div class="product-list" id="product-list">
                <?php if (!$products): ?>
                    <p class="muted small" data-product-empty>Belum ada produk yang dicatat.</p>
                <?php endif; ?>
                <?php foreach ($products as $produk): ?>
                    <div class="product-item" data-product-row="<?= (int) $produk['id'] ?>">
                        <div class="product-info">
                            <span class="product-name"><?= e($produk['nama']) ?></span>
                            <span class="muted small">
                                <?= e($produk['kategori']) ?> &middot; kedaluwarsa <?= e($produk['label_tanggal']) ?>
                                &middot; <?= e($produk['teks_sisa']) ?>
                            </span>
                        </div>
                        <span class="pill pill-<?= e($produk['status']) ?>"><?= e($produk['label_status']) ?></span>
                        <button type="button" class="btn btn-ghost btn-delete" data-delete-product="<?= (int) $produk['id'] ?>">
                            Hapus
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <footer class="foot">
            SkinCare Reminder &middot; profil demo tanpa login &middot; data tersimpan di SQLite
        </footer>
    </div>

    <div id="toast-area" class="toast-area" aria-live="polite" aria-atomic="false"></div>

    <script type="application/json" id="app-data"><?=
        json_encode($appData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
    ?></script>
    <script src="assets/js/app.js" defer></script>
</body>
</html>
