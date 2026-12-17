/* ==========================================================================
   SkinCare Reminder - app.js
   Checklist tanpa reload, pengingat berbasis jam, dan Notification API
   dengan fallback banner/toast di halaman.
   ========================================================================== */

(function () {
    'use strict';

    var dataEl = document.getElementById('app-data');
    if (!dataEl) {
        return;
    }

    var state;
    try {
        state = JSON.parse(dataEl.textContent);
    } catch (err) {
        return;
    }

    var tanggal = state.tanggal;

    // Daftar langkah hari ini: id -> { id, nama, kategori, sunscreen }
    var steps = new Map();
    (state.steps || []).forEach(function (step) {
        steps.set(Number(step.id), step);
    });

    // Langkah yang sudah dicentang dan waktu selesainya.
    var done = new Set((state.tercentang || []).map(Number));
    var waktu = {};
    Object.keys(state.waktu || {}).forEach(function (key) {
        waktu[Number(key)] = state.waktu[key];
    });

    var settings = Object.assign({}, state.settings || {});
    var sunscreen = null;
    steps.forEach(function (step) {
        if (step.sunscreen) {
            sunscreen = step;
        }
    });

    /* ------------------------------ Util ---------------------------------- */

    function keMenit(jam) {
        var bagian = String(jam || '0:0').split(':');
        return (Number(bagian[0]) || 0) * 60 + (Number(bagian[1]) || 0);
    }

    function potongDetik(nilai) {
        return String(nilai || '').slice(0, 5);
    }

    function sunscreenSelesai() {
        return sunscreen ? done.has(Number(sunscreen.id)) : false;
    }

    function kategoriSelesai(kategori) {
        var ada = false;
        steps.forEach(function (step) {
            if (step.kategori !== kategori) {
                return;
            }
            ada = true;
        });

        if (!ada) {
            return false;
        }

        var lengkap = true;
        steps.forEach(function (step) {
            if (step.kategori === kategori && !done.has(Number(step.id))) {
                lengkap = false;
            }
        });

        return lengkap;
    }

    /** Panggilan POST JSON dengan penanganan error yang seragam. */
    function kirimPost(url, payload) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        }).then(function (res) {
            return res.text().then(function (teks) {
                var data;
                try {
                    data = JSON.parse(teks);
                } catch (err) {
                    throw new Error('Respons server tidak valid.');
                }

                if (!res.ok || !data.ok) {
                    throw new Error(data.error || 'Permintaan gagal.');
                }

                return data;
            });
        });
    }

    /* --------------------------- Toast & notifikasi ----------------------- */

    var areaToast = document.getElementById('toast-area');

    /** Banner kecil di halaman; dipakai sebagai fallback notifikasi. */
    function tampilkanToast(judul, isi) {
        if (!areaToast) {
            return;
        }

        var kotak = document.createElement('div');
        kotak.className = 'toast';

        var judulEl = document.createElement('strong');
        judulEl.textContent = judul;

        var isiEl = document.createElement('span');
        isiEl.textContent = isi;

        var tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.textContent = 'Tutup';
        tombol.addEventListener('click', function () {
            kotak.remove();
        });

        kotak.appendChild(judulEl);
        kotak.appendChild(isiEl);
        kotak.appendChild(tombol);
        areaToast.appendChild(kotak);

        // Banner tetap muncul meskipun notifikasi browser diizinkan.
        window.setTimeout(function () {
            kotak.remove();
        }, 12000);
    }

    /**
     * Mengirim pengingat lewat Notification API bila diizinkan,
     * dan selalu menampilkan banner di halaman (fallback).
     */
    function kirimPengingat(judul, isi) {
        if ('Notification' in window && Notification.permission === 'granted') {
            try {
                new Notification(judul, {
                    body: isi,
                    tag: 'skincare-' + tanggal,
                    silent: false
                });
            } catch (err) {
                // Beberapa browser mewajibkan service worker; banner tetap tampil.
            }
        }

        tampilkanToast(judul, isi);
    }

    /* ------------------------------- Render ------------------------------- */

    function render() {
        var total = steps.size;
        var selesai = 0;

        steps.forEach(function (step, id) {
            if (done.has(Number(id))) {
                selesai++;
            }
        });

        var persen = total > 0 ? Math.round((selesai / total) * 100) : 0;

        document.querySelectorAll('[data-progress-persen]').forEach(function (el) {
            el.textContent = persen + '%';
        });

        document.querySelectorAll('[data-progress-text]').forEach(function (el) {
            el.textContent = selesai + ' dari ' + total + ' langkah selesai';
        });

        var bar = document.querySelector('[data-progress-bar]');
        if (bar) {
            bar.style.width = persen + '%';
            if (bar.parentElement) {
                bar.parentElement.setAttribute('aria-valuenow', String(persen));
            }
        }

        ['pagi', 'malam', 'mingguan'].forEach(function (kategori) {
            var jmlTotal = 0;
            var jmlSelesai = 0;

            steps.forEach(function (step, id) {
                if (step.kategori !== kategori) {
                    return;
                }
                jmlTotal++;
                if (done.has(Number(id))) {
                    jmlSelesai++;
                }
            });

            document.querySelectorAll('[data-count="' + kategori + '"]').forEach(function (el) {
                el.textContent = jmlSelesai + '/' + jmlTotal;
            });
        });

        document.querySelectorAll('[data-step-row]').forEach(function (row) {
            var id = Number(row.dataset.stepRow);
            var sudah = done.has(id);

            row.classList.toggle('is-done', sudah);

            var tombol = row.querySelector('.step-main');
            if (tombol) {
                tombol.setAttribute('aria-pressed', sudah ? 'true' : 'false');
            }

            var waktuEl = row.querySelector('[data-waktu]');
            if (waktuEl) {
                waktuEl.textContent = sudah ? potongDetik(waktu[id]) : '';
            }

            var batal = row.querySelector('.step-undo');
            if (batal) {
                batal.hidden = !sudah;
            }
        });
    }

    /* -------------------------- Centang / batalkan ------------------------ */

    function toggleLangkah(id) {
        var row = document.querySelector('[data-step-row="' + id + '"]');
        var tombolUtama = row ? row.querySelector('.step-main') : null;

        if (tombolUtama) {
            tombolUtama.disabled = true;
        }

        kirimPost('api/toggle.php', { step_id: id })
            .then(function (data) {
                if (data.checked) {
                    done.add(id);
                    waktu[id] = data.waktu_selesai;
                } else {
                    done.delete(id);
                    delete waktu[id];
                }
                render();
            })
            .catch(function (err) {
                tampilkanToast('Gagal menyimpan', err.message);
            })
            .finally(function () {
                if (tombolUtama) {
                    tombolUtama.disabled = false;
                }
            });
    }

    document.addEventListener('click', function (ev) {
        if (!(ev.target instanceof Element)) {
            return;
        }

        var tombol = ev.target.closest('[data-step]');
        if (!tombol) {
            return;
        }

        ev.preventDefault();
        var id = Number(tombol.dataset.step);

        if (steps.has(id)) {
            toggleLangkah(id);
        }
    });

    /* --------------------------- Simpan pengaturan ------------------------ */

    var form = document.getElementById('settings-form');
    var statusEl = document.querySelector('[data-settings-status]');

    function tampilkanStatus(pesan, error) {
        if (!statusEl) {
            return;
        }
        statusEl.textContent = pesan;
        statusEl.classList.toggle('is-error', Boolean(error));
    }

    if (form) {
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();

            var payload = {
                pagi_jam: document.getElementById('set-pagi').value,
                malam_jam: document.getElementById('set-malam').value,
                sunscreen_jam: document.getElementById('set-sunscreen').value,
                sunscreen_ulang: document.getElementById('set-ulang').checked ? 1 : 0,
                sunscreen_interval: Number(document.getElementById('set-interval').value)
            };

            var tombolSimpan = form.querySelector('button[type="submit"]');
            if (tombolSimpan) {
                tombolSimpan.disabled = true;
            }

            kirimPost('api/settings.php', payload)
                .then(function (data) {
                    settings = Object.assign({}, data.settings);

                    document.querySelectorAll('[data-jam="pagi"]').forEach(function (el) {
                        el.textContent = settings.pagi_jam;
                    });
                    document.querySelectorAll('[data-jam="malam"]').forEach(function (el) {
                        el.textContent = settings.malam_jam;
                    });

                    tampilkanStatus('Pengaturan tersimpan. Pengingat memakai jam baru.', false);

                    // Langsung cek, supaya pengingat yang diset ke jam sekarang bisa dicoba.
                    cekPengingat();
                })
                .catch(function (err) {
                    tampilkanStatus(err.message, true);
                })
                .finally(function () {
                    if (tombolSimpan) {
                        tombolSimpan.disabled = false;
                    }
                });
        });
    }

    /* ------------- Produk & kedaluwarsa (pengembangan Tugas 2) ------------ */

    var productForm = document.getElementById('product-form');
    var productList = document.getElementById('product-list');
    var productStatusEl = document.querySelector('[data-product-status]');

    function tampilkanStatusProduk(pesan, error) {
        if (!productStatusEl) {
            return;
        }
        productStatusEl.textContent = pesan;
        productStatusEl.classList.toggle('is-error', Boolean(error));
    }

    function renderProduk(products) {
        if (!productList) {
            return;
        }
        productList.textContent = '';

        var hitungEl = document.querySelector('[data-product-count]');
        if (hitungEl) {
            hitungEl.textContent = products.length + ' produk';
        }

        if (!products.length) {
            var kosong = document.createElement('p');
            kosong.className = 'muted small';
            kosong.textContent = 'Belum ada produk yang dicatat.';
            productList.appendChild(kosong);
            return;
        }

        products.forEach(function (produk) {
            var item = document.createElement('div');
            item.className = 'product-item';
            item.dataset.productRow = String(produk.id);

            var info = document.createElement('div');
            info.className = 'product-info';

            var nama = document.createElement('span');
            nama.className = 'product-name';
            nama.textContent = produk.nama;

            var detail = document.createElement('span');
            detail.className = 'muted small';
            detail.textContent = produk.kategori + ' · kedaluwarsa ' + produk.label_tanggal +
                ' · ' + produk.teks_sisa;

            info.appendChild(nama);
            info.appendChild(detail);

            var badge = document.createElement('span');
            badge.className = 'pill pill-' + produk.status;
            badge.textContent = produk.label_status;

            var hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.className = 'btn btn-ghost btn-delete';
            hapus.dataset.deleteProduct = String(produk.id);
            hapus.textContent = 'Hapus';

            item.appendChild(info);
            item.appendChild(badge);
            item.appendChild(hapus);
            productList.appendChild(item);
        });
    }

    if (productForm) {
        productForm.addEventListener('submit', function (ev) {
            ev.preventDefault();

            var payload = {
                action: 'tambah',
                nama: document.getElementById('prod-nama').value,
                kategori: document.getElementById('prod-kategori').value,
                tanggal_kedaluwarsa: document.getElementById('prod-tanggal').value
            };

            var tombol = productForm.querySelector('button[type="submit"]');
            if (tombol) {
                tombol.disabled = true;
            }

            kirimPost('api/products.php', payload)
                .then(function (data) {
                    renderProduk(data.products || []);
                    productForm.reset();
                    tampilkanStatusProduk('Produk ditambahkan.', false);
                })
                .catch(function (err) {
                    tampilkanStatusProduk(err.message, true);
                })
                .finally(function () {
                    if (tombol) {
                        tombol.disabled = false;
                    }
                });
        });
    }

    if (productList) {
        productList.addEventListener('click', function (ev) {
            if (!(ev.target instanceof Element)) {
                return;
            }
            var tombol = ev.target.closest('[data-delete-product]');
            if (!tombol) {
                return;
            }

            tombol.disabled = true;
            kirimPost('api/products.php', {
                action: 'hapus',
                id: Number(tombol.dataset.deleteProduct)
            }).then(function (data) {
                renderProduk(data.products || []);
                tampilkanStatusProduk('Produk dihapus.', false);
            }).catch(function (err) {
                tampilkanStatusProduk(err.message, true);
                tombol.disabled = false;
            });
        });
    }

    /* ------------------------ Izin notifikasi browser --------------------- */

    var btnNotif = document.getElementById('btn-notif');
    var statusNotif = document.querySelector('[data-notif-status]');

    function perbaruiStatusNotif() {
        if (!statusNotif) {
            return;
        }

        if (!('Notification' in window)) {
            statusNotif.textContent = 'Browser ini tidak mendukung Notification API. Pengingat tetap tampil sebagai banner di halaman.';
            if (btnNotif) {
                btnNotif.hidden = true;
            }
            return;
        }

        if (Notification.permission === 'granted') {
            statusNotif.textContent = 'Notifikasi browser aktif. Pengingat muncul sebagai notifikasi dan banner.';
            if (btnNotif) {
                btnNotif.textContent = 'Notifikasi aktif';
                btnNotif.disabled = true;
            }
        } else if (Notification.permission === 'denied') {
            statusNotif.textContent = 'Izin notifikasi diblokir browser. Pengingat tetap tampil sebagai banner di halaman.';
            if (btnNotif) {
                btnNotif.textContent = 'Izin diblokir';
                btnNotif.disabled = true;
            }
        } else {
            statusNotif.textContent = 'Notifikasi belum diaktifkan. Pengingat tetap tampil sebagai banner.';
            if (btnNotif) {
                btnNotif.textContent = 'Aktifkan notifikasi';
                btnNotif.disabled = false;
            }
        }
    }

    if (btnNotif) {
        btnNotif.addEventListener('click', function () {
            if (!('Notification' in window)) {
                tampilkanToast('Tidak didukung', 'Browser ini tidak mendukung notifikasi. Pengingat tampil sebagai banner.');
                return;
            }

            Notification.requestPermission().then(function (hasil) {
                perbaruiStatusNotif();

                if (hasil === 'granted') {
                    tampilkanToast('Notifikasi aktif', 'Pengingat akan muncul sebagai notifikasi browser.');
                    try {
                        new Notification('SkinCare Reminder', {
                            body: 'Notifikasi berhasil diaktifkan. Coba tombol "Tes Pengingat".'
                        });
                    } catch (err) {
                        // Banner sudah cukup sebagai konfirmasi.
                    }
                }
            }).catch(function () {
                perbaruiStatusNotif();
            });
        });
    }

    /* --------------------------- Tes pengingat ---------------------------- */

    var btnTes = document.getElementById('btn-test-reminder');
    if (btnTes) {
        btnTes.addEventListener('click', function () {
            kirimPengingat(
                'Tes pengingat',
                'Rutinitas pagi: cleanser, toner, serum, moisturizer, lalu sunscreen.'
            );
        });
    }

    /* ------------------------- Penjadwal pengingat ------------------------ */

    /**
     * Daftar pengingat hari ini berdasarkan pengaturan.
     * Sunscreen diingatkan sekali, lalu diulang tiap beberapa jam bila aktif.
     */
    function daftarPengingat() {
        var daftar = [
            {
                key: 'pagi',
                menit: keMenit(settings.pagi_jam),
                judul: 'Waktunya rutinitas pagi',
                isi: 'Cleanser, toner, serum, moisturizer, lalu sunscreen.'
            },
            {
                key: 'malam',
                menit: keMenit(settings.malam_jam),
                judul: 'Waktunya rutinitas malam',
                isi: 'Makeup remover, toner, serum, dan moisturizer sebelum tidur.'
            }
        ];

        var mulai = keMenit(settings.sunscreen_jam);
        var selesai = keMenit(settings.malam_jam);
        var interval = Math.max(1, Number(settings.sunscreen_interval) || 3) * 60;
        var ulangAktif = String(settings.sunscreen_ulang) === '1';

        daftar.push({
            key: 'sunscreen-0',
            menit: mulai,
            judul: 'Waktunya pakai sunscreen',
            isi: 'Sunscreen adalah langkah terakhir rutinitas pagi. Jangan sampai terlewat.'
        });

        if (ulangAktif) {
            var nomor = 1;
            for (var menit = mulai + interval; menit <= selesai; menit += interval) {
                daftar.push({
                    key: 'sunscreen-' + nomor,
                    menit: menit,
                    judul: 'Waktunya reapply sunscreen',
                    isi: 'Sudah beberapa jam sejak pemakaian terakhir. Ulangi sunscreen ya.'
                });
                nomor++;
            }
        }

        return daftar;
    }

    function sudahDiingatkan(key) {
        try {
            return localStorage.getItem('skincare-sent:' + tanggal + ':' + key) === '1';
        } catch (err) {
            return false;
        }
    }

    function tandaiDiingatkan(key) {
        try {
            localStorage.setItem('skincare-sent:' + tanggal + ':' + key, '1');
        } catch (err) {
            // localStorage bisa diblokir; pengingat tetap berjalan tanpa penanda.
        }
    }

    function cekPengingat() {
        var sekarang = new Date();
        var menitSekarang = sekarang.getHours() * 60 + sekarang.getMinutes();

        daftarPengingat().forEach(function (pengingat) {
            if (pengingat.menit !== menitSekarang) {
                return;
            }
            if (sudahDiingatkan(pengingat.key)) {
                return;
            }
            // Jangan ganggu kalau langkahnya sudah selesai.
            if (pengingat.key === 'pagi' && kategoriSelesai('pagi')) {
                return;
            }
            if (pengingat.key === 'malam' && kategoriSelesai('malam')) {
                return;
            }
            if (pengingat.key.indexOf('sunscreen') === 0 && sunscreenSelesai()) {
                return;
            }

            tandaiDiingatkan(pengingat.key);
            kirimPengingat(pengingat.judul, pengingat.isi);
        });
    }

    perbaruiStatusNotif();
    render();
    cekPengingat();
    window.setInterval(cekPengingat, 20000);
})();
