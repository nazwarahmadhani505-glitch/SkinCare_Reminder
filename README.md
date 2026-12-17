# SkinCare Reminder

Aplikasi web PHP sederhana untuk mencatat rutinitas skincare harian: checklist pagi & malam,
jadwal perawatan mingguan, pengingat berbasis jam, progres hari ini, riwayat 7 hari
terakhir beserta streak, dan catatan produk beserta tanggal kedaluwarsanya.

Dibuat tanpa framework, tanpa login, dan tanpa cron. Database SQLite dibuat otomatis saat
aplikasi pertama kali dibuka.

---

## 0. Tampilan aplikasi

Dashboard penuh dari atas sampai bawah:

![Tangkapan layar dashboard SkinCare Reminder](docs/screenshot.png)

Tampilan awal — judul, progres hari ini, dan streak:

![Tampilan awal SkinCare Reminder](docs/tampilan-awal.png)

Checklist Rutinitas Pagi dan Rutinitas Malam:

![Checklist rutinitas SkinCare Reminder](docs/checklist-rutinitas.png)

Kartu Jam pengingat:

![Jam pengingat SkinCare Reminder](docs/jam-pengingat.png)

Riwayat 7 hari terakhir:

![Riwayat 7 hari terakhir SkinCare Reminder](docs/riwayat.png)

Kartu Produk & Kedaluwarsa (pengembangan Tugas 2):

![Produk dan kedaluwarsa SkinCare Reminder](docs/produk-kedaluwarsa.png)

---

## 1. Masalah yang diselesaikan

Banyak mahasiswa dan pekerja muda ingin rutin merawat kulit, tetapi sering lupa:

- urutan skincare pagi dan malam,
- memakai (dan mengulang) sunscreen,
- jadwal perawatan mingguan seperti masker dan eksfoliasi,
- apakah rutinitasnya sudah konsisten atau belum.

Akibatnya produk dipakai tidak teratur dan hasilnya tidak maksimal. Aplikasi ini membuat
satu hal menjadi mudah: **melihat apa yang harus dipakai hari ini, diingatkan pada waktunya,
lalu mencatat apa yang sudah dilakukan.**

**Pengguna:** remaja dan dewasa muda (17–30 tahun) yang baru atau sedang rutin memakai skincare.

---

## 2. Fitur utama

1. **Rutinitas pagi** – cleanser, toner, serum, moisturizer, sunscreen.
2. **Rutinitas malam** – makeup remover/cleanser, toner, serum, moisturizer.
3. **Jadwal mingguan** – masker (Selasa & Sabtu) dan eksfoliasi (Minggu); langkah ini hanya
   muncul di checklist pada hari yang sesuai.
4. **Checklist** – centang langkah, tersimpan ke database lewat AJAX (tanpa reload), dan bisa
   dibatalkan dengan tombol **Batalkan centang**.
5. **Pengingat**:
   - jam rutinitas pagi (default 07:00) dan malam (default 21:00) yang bisa diubah,
   - pengingat sunscreen (default 07:30) dengan pengingat ulang tiap 3 jam yang bisa dimatikan,
   - berjalan lewat JavaScript + Notification API browser, dengan **fallback banner/toast**
     di halaman bila izin notifikasi ditolak,
   - tombol **Tes Pengingat** untuk mencoba tanpa menunggu jam tertentu.
6. **Progres hari ini** – progress bar dan persentase ("4 dari 9 langkah selesai").
7. **Riwayat 7 hari terakhir** – tabel harian (pagi, malam, mingguan, status tuntas) dan streak
   hari berturut-turut.
8. **Data contoh otomatis** – daftar langkah dan riwayat 6 hari terakhir langsung terisi saat
   pertama dijalankan.
9. **Catatan produk & tanggal kedaluwarsa** *(pengembangan Tugas 2)* – mencatat nama produk,
   kategori (Cleanser, Toner, Serum, Moisturizer, Sunscreen, Masker, Lainnya), dan tanggal
   kedaluwarsa. Daftar terurut dari yang paling dekat kedaluwarsa, dengan status **Kedaluwarsa**
   (sudah lewat), **Segera kedaluwarsa** (≤ 30 hari lagi), atau **Aman** (> 30 hari), lengkap
   dengan sisa hari. Produk bisa ditambah dan dihapus lewat AJAX tanpa reload; tiga produk
   contoh terisi otomatis bila tabel masih kosong.

Tidak ada fitur di luar itu: tanpa artikel, rekomendasi produk, analisis kulit, atau login.

---

## 3. Struktur proyek

```
skincare-reminder/
├── index.php              # dashboard utama
├── api/
│   ├── toggle.php         # centang/batal centang langkah
│   ├── settings.php       # simpan jam pengingat
│   ├── products.php       # tambah/hapus catatan produk & kedaluwarsa (Tugas 2)
│   └── history.php        # data riwayat 7 hari (JSON)
├── includes/
│   ├── db.php             # koneksi PDO + pembuatan tabel + seeding
│   └── functions.php      # fungsi bantu (tanggal, progres, riwayat, validasi)
├── assets/
│   ├── css/style.css
│   └── js/app.js          # checklist, pengingat, notifikasi, produk
├── database/
│   ├── .htaccess          # menolak akses langsung ke file database
│   └── skincare.sqlite    # dibuat otomatis (tidak di-commit)
├── docs/                  # tangkapan layar tampilan aplikasi
├── Dockerfile             # opsional, untuk deploy Docker/Railway
├── README.md
└── .gitignore
```

---

## 4. Persyaratan

- PHP **8.0+** (diuji pada PHP 8.3).
- Ekstensi **`pdo_sqlite`** (biasanya sudah aktif secara default).
- Browser modern (Chrome, Edge, Firefox, Safari) untuk fitur notifikasi.

Cek ekstensi:

```bash
php -m | grep -i sqlite
# harus muncul: pdo_sqlite dan sqlite3
```

---

## 5. Cara menjalankan lokal

### A. PHP built-in server (paling cepat)

Dari folder induk proyek:

```bash
php -S localhost:8000 -t skincare-reminder
```

Atau dari dalam folder `skincare-reminder`:

```bash
php -S localhost:8000
```

Buka **http://localhost:8000**. Database `database/skincare.sqlite` beserta tabel dan data
contoh dibuat otomatis pada request pertama.

### B. XAMPP

1. Salin folder `skincare-reminder` ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dari XAMPP Control Panel (MySQL tidak diperlukan).
3. Buka **http://localhost/skincare-reminder/**.
4. Jika muncul error "could not find driver", aktifkan `pdo_sqlite` di `php.ini`
   (hapus `;` pada `extension=pdo_sqlite`), lalu restart Apache.
5. Di Linux/macOS, pastikan folder `database/` bisa ditulis: `chmod -R 775 database`.

### Mengulang data contoh dari awal

Hapus file database, lalu buka halaman sekali lagi:

```bash
rm skincare-reminder/database/skincare.sqlite
```

Semua langkah, pengaturan default, dan riwayat contoh 6 hari akan dibuat ulang.

---

## 6. Cara mencoba fitur langkah demi langkah

1. **Buka dashboard.** Kamu langsung melihat rutinitas pagi (5 langkah), malam (4 langkah),
   progres, riwayat 6 hari terakhir, dan streak **2 hari**.
2. **Centang satu langkah**, misalnya *Cleanser*. Lingkaran berubah menjadi centang hijau,
   jam selesai muncul, progress bar dan persentase ikut berubah tanpa reload.
3. **Batalkan centang** lewat tombol kecil *Batalkan centang* di bawah langkah tersebut.
4. **Reload halaman.** Status centang tetap tersimpan (data ada di SQLite, bukan di browser).
5. **Cek jadwal mingguan.** Buka halaman pada hari Selasa/Sabtu: akan muncul *Masker*.
   Pada hari Minggu: *Eksfoliasi*. Di hari lain bagian "Perawatan Mingguan" tidak tampil,
   hanya ada catatan jadwalnya.
6. **Ubah jam pengingat.** Pada kartu *Jam pengingat*, isi jam rutinitas pagi dengan jam
   sekarang (mis. `14:05`), lalu **Simpan pengaturan**. Dalam ±20 detik banner pengingat
   muncul di pojok halaman. (Pengingat dicek tiap 20 detik.)
7. **Aktifkan notifikasi browser** lewat tombol *Aktifkan notifikasi*, izinkan saat browser
   bertanya. Klik **Tes Pengingat** untuk melihat notifikasi + banner muncul seketika.
8. **Uji fallback.** Blokir izin notifikasi untuk situs ini (ikon gembok di address bar →
   Notifications → Block), lalu klik *Tes Pengingat* lagi. Pengingat tetap tampil sebagai
   banner di halaman.
9. **Uji pengingat sunscreen.** Set jam sunscreen ke jam sekarang, simpan. Akan muncul
   pengingat "Waktunya pakai sunscreen". Jika "Pengingat ulang sunscreen" aktif, pengingat
   berikutnya muncul tiap 3 jam sampai jam rutinitas malam. Centang *Sunscreen* untuk
   menghentikan pengingat ulang hari itu.
10. **Lihat riwayat.** Setelah mencentang semua langkah hari ini, baris "hari ini" berubah
    menjadi **Tuntas** dan streak bertambah.

> Catatan: notifikasi browser hanya berjalan di `localhost` atau HTTPS. Saat diakses lewat
> `http://IP-lokal`, browser menolak Notification API, tetapi banner di halaman tetap bekerja.

---

## 7. Daftar pengujian manual

| No | Yang diuji | Langkah | Hasil yang diharapkan |
|----|------------|---------|-----------------------|
| 1 | Database otomatis | Hapus `database/skincare.sqlite`, buka halaman | File database, tabel, 11 langkah, dan riwayat 6 hari terbentuk; halaman tampil normal |
| 2 | Centang langkah | Klik *Cleanser* | Request `POST api/toggle.php` sukses, jam selesai muncul, progress naik, halaman tidak reload |
| 3 | Batal centang | Klik *Batalkan centang* | Langkah kembali kosong, progress turun |
| 4 | Persistensi | Reload setelah mencentang | Status centang tetap |
| 5 | Progres | Centang seluruh langkah | Progress bar 100%, teks "10 dari 10 langkah selesai" (jumlah tergantung hari) |
| 6 | Langkah mingguan | Buka pada Selasa/Sabtu, lalu hari lain | *Masker* hanya muncul pada Selasa/Sabtu; *Eksfoliasi* hanya hari Minggu |
| 7 | API menolak hari salah | `curl` toggle `step_id=11` (eksfoliasi) pada hari Sabtu | HTTP 422 `Langkah ini tidak dijadwalkan pada hari tersebut.` |
| 8 | Simpan pengaturan | Ubah jam pagi/malam/sunscreen lalu simpan | Muncul "Pengaturan tersimpan", jam baru tampil di kartu checklist, tetap tersimpan setelah reload |
| 9 | Validasi input | Kirim jam `25:99` ke `api/settings.php` | HTTP 422 dengan pesan format jam tidak valid |
| 10 | Tes Pengingat | Klik *Tes Pengingat* | Notifikasi browser (jika diizinkan) **dan** banner muncul |
| 11 | Fallback | Blokir notifikasi, klik *Tes Pengingat* | Hanya banner yang muncul, tidak ada error di console |
| 12 | Pengingat terjadwal | Set jam pengingat = jam sekarang, simpan | Banner muncul dalam ≤20 detik, tidak berulang setelah reload pada menit yang sama |
| 13 | Riwayat & streak | Buka bagian riwayat | 7 baris, status tuntas/belum sesuai, streak 2 hari pada data awal |
| 14 | Responsif | Buka di lebar 375 px | Satu kolom, tabel riwayat bisa digeser horizontal, tidak ada elemen terpotong |

Contoh uji API dengan `curl` (server lokal):

```bash
curl -s http://localhost:8000/api/history.php
curl -s -X POST -H "Content-Type: application/json" -d '{"step_id":1}' http://localhost:8000/api/toggle.php
curl -s -X POST -H "Content-Type: application/json" \
  -d '{"pagi_jam":"07:00","malam_jam":"21:00","sunscreen_jam":"07:30","sunscreen_ulang":1,"sunscreen_interval":3}' \
  http://localhost:8000/api/settings.php
```

---

## 8. Deploy gratis agar punya tautan

### Opsi A — InfinityFree (hosting PHP gratis)

InfinityFree menyediakan PHP 8.x, `.htaccess`, dan driver PDO SQLite. Batasannya: satu file
maksimal 10 MB (database demo ini hanya puluhan KB) dan tidak ada cron — aplikasi ini memang
tidak butuh cron.

1. Daftar di <https://dash.infinityfree.com/register>, buat hosting account, lalu buat subdomain
   (mis. `skincare-reminder.infinityfreeapp.com`).
2. Buka **Control Panel → File Manager**, masuk ke folder `htdocs`.
3. Upload **isi** folder `skincare-reminder` (bukan foldernya) ke `htdocs`:
   `index.php`, `api/`, `includes/`, `assets/`, dan `database/` (berisi `.htaccess` saja).
   Jangan upload `database/skincare.sqlite` dari komputer — biarkan server membuatnya sendiri.
4. Buka `https://subdomain-kamu.infinityfreeapp.com`. Database dan data contoh dibuat otomatis.
5. Pastikan `https://subdomain-kamu.infinityfreeapp.com/database/skincare.sqlite` menghasilkan
   **403 Forbidden** (proteksi `.htaccess` bekerja).
6. Jika halaman error "could not find driver", hubungi support/cek pengaturan PHP di panel;
   driver SQLite tersedia di hosting ini, tetapi bisa dimatikan pada akun tertentu.

> Kelemahan hosting gratis: halaman pertama bisa lambat karena "security check" dari penyedia.

### Opsi B — Railway (Docker + volume)

Railway menjalankan `Dockerfile` yang sudah disertakan. Railway memberikan kredit percobaan
terbatas, jadi cocok untuk demo tugas, bukan produksi jangka panjang.

1. Push folder ini ke repository GitHub.
2. Di <https://railway.app>: **New Project → Deploy from GitHub repo**, pilih repo tersebut.
   Railway mendeteksi `Dockerfile` secara otomatis.
3. Tambahkan **Volume** dan mount ke `/data`.
4. Tambahkan variable **`SKINCARE_DB=/data/skincare.sqlite`** (agar database berada di luar
   folder publik dan tidak hilang saat redeploy).
5. Buka **Settings → Networking → Generate Domain**, lalu akses domain HTTPS tersebut.
6. Karena HTTPS, fitur notifikasi browser langsung bisa dipakai.

Alternatif lain: hosting PHP apa pun yang mendukung PHP 8 + `pdo_sqlite` (mis. shared hosting
kampus). Cukup upload seluruh folder ke `public_html`/`htdocs`.

---

## 9. Keamanan dasar yang diterapkan

- Semua query memakai **prepared statements PDO** (tidak ada string SQL yang disisipi input).
- Semua output di-escape dengan `htmlspecialchars` melalui helper `e()`.
- Input divalidasi: `step_id` harus integer dan langkah harus berlaku hari itu; jam harus
  format `HH:MM` 24 jam; interval 1–12 jam; status pengingat ulang hanya 0/1; nama produk wajib dan maksimal
  80 karakter, kategori produk dari daftar tetap, tanggal kedaluwarsa harus tanggal valid.
- Endpoint hanya menerima metode yang sesuai (POST untuk tulis, GET untuk riwayat).
- Pesan error internal tidak dikirim ke browser (dicatat ke log server).
- `database/.htaccess` menolak akses langsung ke file SQLite pada Apache.
- Sesuai ketentuan tugas, **tidak ada login**: semua pengunjung memakai satu profil demo,
  sehingga siapa pun yang membuka tautan dapat mengubah data. Jangan gunakan data pribadi.

---

## 10. Catatan penggunaan LLM

Salinan sesi chat LLM untuk Tugas 2/UTS tersedia di [SESI_CHAT_LLM.md](SESI_CHAT_LLM.md).

- Kode dan README ini disusun dengan bantuan LLM (asisten coding), lalu **diperiksa dan
  dijalankan secara manual** oleh penulis.
- Verifikasi yang sudah dilakukan: `php -l` untuk semua file PHP, menjalankan
  `php -S`, membuka dashboard, mencentang/membatalkan langkah, memanggil
  `api/toggle.php`, `api/settings.php`, `api/history.php`, menguji input tidak valid
  (HTTP 422/405), serta memastikan seeding berjalan ulang setelah database dihapus.
- Yang **belum** diverifikasi otomatis dan perlu dicek langsung di browser: izin notifikasi
  asli, perilaku banner saat izin diblokir, tampilan di perangkat mobile, dan hasil deploy
  ke hosting.
- Prompt yang dipakai meminta: PHP native + SQLite/PDO, satu profil demo tanpa login,
  checklist dengan pengingat JavaScript dan fallback banner, riwayat 7 hari + streak,
  seeding otomatis, keamanan dasar, komentar berbahasa Indonesia, serta larangan menambah
  fitur di luar daftar.
- Keterbatasan: pengingat hanya berjalan **selama halaman dashboard terbuka** (sesuai
  ketentuan tanpa cron/service worker). Jika tab ditutup, pengingat berhenti sampai halaman
  dibuka kembali.

---

## 11. Pemecahan masalah singkat

| Gejala | Penyebab & solusi |
|--------|-------------------|
| `could not find driver` | Ekstensi `pdo_sqlite` belum aktif. Aktifkan di `php.ini`, restart Apache/PHP. |
| Database tidak bisa ditulis | Folder `database/` tidak writable. Jalankan `chmod -R 775 database` (Linux/macOS). |
| Notifikasi tidak muncul | Izin diblokir atau halaman bukan `localhost`/HTTPS. Banner tetap bekerja. |
| Pengingat tidak berbunyi tepat waktu | Halaman harus terbuka dan jam pengingat harus sama dengan jam perangkat. Pengingat dicek tiap 20 detik. |
| Data ingin direset | Hapus `database/skincare.sqlite`, lalu muat ulang halaman. |

---

## 12. Pengembangan Tugas 2

Pada Tugas 2 (UTS), aplikasi dilanjutkan dengan satu fitur baru: **catatan produk skincare
dan tanggal kedaluwarsa** (kartu *Produk & Kedaluwarsa* di bawah Riwayat). Fitur ini memakai
tabel baru `products` yang dibuat dengan `CREATE TABLE IF NOT EXISTS`, sehingga database lama
di server otomatis mendapat tabel baru tanpa kehilangan data checklist, pengaturan, dan
riwayat yang sudah tersimpan. Endpoint `api/products.php` menerima POST JSON
`{action: "tambah", nama, kategori, tanggal_kedaluwarsa}` dan `{action: "hapus", id}`,
mengembalikan daftar produk terbaru beserta status kedaluwarsanya, dan menolak input tidak
valid dengan HTTP 422. Selain fitur baru ini, Tugas 2 juga menguji aturan interval pengingat
ulang sunscreen (1–12 jam) dengan Boundary Value Analysis pada batas atas 12 jam.
