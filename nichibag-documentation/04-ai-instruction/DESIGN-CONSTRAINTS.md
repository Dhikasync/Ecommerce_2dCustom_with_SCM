# DESIGN-CONSTRAINTS — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/04-ai-instructions/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** SRS v1.5 (FR dan NFR), `PROJECT-CONTEXT.md`, `USER-ANALYSIS.md`, `TRACEABILITY-MATRIX.md`, `DESIGN-SYSTEM.md`, `AI-DESIGN-INSTRUCTIONS.md` §7.

**Cara membaca dokumen ini:**
- **Hard constraint** = tidak boleh dilanggar. Kalau satu desain atau code melanggar ini, desain / code itu salah, walaupun terlihat bagus.
- **Soft constraint** = jangan dilanggar tanpa keputusan tertulis ANDHIKA. Kalau dilanggar, tuliskan keputusannya di mana dan kapan.
- Setiap constraint menulis sumbernya (FR / NFR / dokumen). Kalau sumbernya tidak ada, constraint itu bukan constraint — itu opini, dan harus ditandai sebagai usulan.
- Kalau satu constraint ternyata salah, perbaiki SRS dulu, lalu perbarui dokumen ini. Jangan memperbaiki dokumen ini diam-diam tanpa revisi SRS.

---

## 1. Scope — apa yang ada, apa yang tidak ada

### Hard
| # | Constraint | Sumber |
|---|---|---|
| C-SCP-01 | Sistem ini adalah web marketplace Toko Nichibag dengan supply-chain dan 2D custom design. Bukan aplikasi mobile, bukan POS kasir, bukan marketplace multi-toko. | SRS Bab 1, PROJECT-CONTEXT.md §1 |
| C-SCP-02 | Payment hanya via payment gateway (Midtrans). Tidak ada pembayaran manual, tidak ada transfer manual, tidak ada status `Menunggu Verifikasi` untuk pembayaran. | SRS FR-PAYM-01/02, AGENTS.md |
| C-SCP-03 | Tidak ada Super Admin. Tidak ada Kelola Akun Admin di dalam aplikasi. Akun admin dibuat di setup sistem, di luar aplikasi. | SRS FR-AUTH-01, AGENTS.md |
| C-SCP-04 | Dashboard hanya untuk Admin Ecommerce dan Admin SCM, terpisah. User tidak pernah melihat dashboard. | SRS FR-DASH-01/02, FR-AUTH-01 #7 |
| C-SCP-05 | Distributor bukan pengguna sistem. Tidak ada login distributor, tidak ada akses sistem untuk distributor. Komunikasi distributor hanya via WhatsApp manual (OPSIONAL). | SRS FR-SCM-04, USER-ANALYSIS.md |
| C-SCP-06 | Laporan keuangan adalah laporan yang dihitung, bukan tabel di database. | SRS FR-SCM-05, AGENTS.md |
| C-SCP-07 | Tidak ada sinkronisasi marketplace eksternal (Shopee / Tokopedia / dan seterusnya). | PROJECT-CONTEXT.md §3 (out of scope) |
| C-SCP-08 | Tidak ada sequence diagram yang perlu dibuat untuk sistem ini (keputusan ANDHIKA 3 Des 2026). Class diagram hanya bermakna kalau menyertakan Controllers. | Alignment 3 Des 2026, PROJECT-CONTEXT.md |

### Soft
| # | Constraint | Sumber |
|---|---|---|
| C-SCP-09 | Voucher, ulasan, dashboard, laporan keuangan, riwayat pembayaran, dan pembatalan adalah OPSIONAL. Jangan membangunnya sebelum WAJIB selesai. | SRS, TRACEABILITY-MATRIX.md §1 |
| C-SCP-10 | Halaman statis Tentang dan Bantuan bukan FR. Kalau dibuat, prioritas paling rendah, dan isinya harus dari pemilik toko, bukan dikarang. | INFORMATION-ARCHITECTURE.md §6 |

---

## 2. Peran dan akses — siapa boleh apa

### Hard
| # | Constraint | Sumber |
|---|---|---|
| C-ROL-01 | Guest bisa menjelajah katalog, detail, cari, dan filter tanpa login. Guest harus login untuk keranjang, checkout, pesanan, dan editor. | SRS FR-KTLG-01/02, FR-CDSN-02 |
| C-ROL-02 | User tidak bisa membuka `/admin/*`. Admin Ecommerce tidak bisa membuka `/admin/scm/*`. Admin SCM tidak bisa membuka `/admin/ecommerce/*`. Akses langsung lewat URL ditolak 403 di sisi server. | SRS NFR-SEC-03, INFORMATION-ARCHITECTURE.md §5 |
| C-ROL-03 | Hanya Admin SCM yang mengubah angka stok. Admin Ecommerce melihat stok sebagai hanya-baca. | SRS FR-SCM-01 |
| C-ROL-04 | Hanya Admin Ecommerce yang mengelola produk, varian, kategori, template, SLA, validasi desain, pesanan, produksi, kurir, dan voucher. Admin SCM tidak melihat layar itu. | SRS FR-PROD-01–03, FR-CDSN-01/05/07, FR-ORDR-03/04 |
| C-ROL-05 | Register selalu membuat role `user`. Tidak ada pilihan role di form register. | SRS FR-AUTH-02, AGENTS.md |
| C-ROL-06 | Akun Belum Diverifikasi tidak bisa login. | SRS FR-AUTH-03, FR-AUTH-06 |
| C-ROL-07 | Sesi Admin berakhir setelah 24 jam tanpa aktivitas. | SRS FR-AUTH-01 |

---

## 3. Produk, varian, stok, dan MOQ

### Hard
| # | Constraint | Sumber |
|---|---|---|
| C-PRD-01 | Stok adalah per varian / SKU, bukan per produk. Stok punya Fisik, Direservasi, dan Tersedia = Fisik − Direservasi (dihitung, tidak pernah disimpan). | SRS FR-SCM-01, AGENTS.md |
| C-PRD-02 | Satu varian hanya milik satu produk. Stok tidak dibagi antar produk. | MEMORY.md (keputusan 4 Nov 2026) |
| C-PRD-03 | MOQ ditetapkan per varian. Jumlah di bawah MOQ ditolak dengan pesan `Minimal pemesanan untuk varian ini adalah X pcs`, jumlah disesuaikan menjadi MOQ, tombol minus tertahan di MOQ. | SRS FR-PROD-03 |
| C-PRD-04 | Produk nonaktif tidak muncul di katalog. | SRS FR-KTLG-01 |
| C-PRD-05 | Produk custom tidak bisa diaktifkan tanpa SLA dan template. UI menunjukkan item mana yang kurang. | SRS FR-CDSN-07, FR-CDSN-01 |
| C-PRD-06 | Mengubah template tidak mengubah desain yang sudah dibuat dengan template lama. | SRS FR-CDSN-01 |
| C-PRD-07 | Kategori yang masih dipakai produk tidak bisa dihapus (restrict). Admin harus memindahkan produk dulu. | SRS FR-PROD-02 |
| C-PRD-08 | Checkout mereservasi stok (Tersedia turun, Fisik tetap). Lunas menurunkan Fisik permanen. Batal sebelum Lunas melepas reservasi. Reservasi tidak boleh membuat Tersedia negatif. | SRS FR-SCM-01, NFR-PRF-05 |
| C-PRD-09 | Varian baru mulai dari stok 0 dan muncul di daftar `Varian Menunggu Stok Awal` untuk Admin SCM. | SRS FR-SCM-01 |

---

## 4. Custom design, validasi, dan revisi

### Hard
| # | Constraint | Sumber |
|---|---|---|
| C-CDS-01 | Tambah ke Keranjang untuk produk custom hanya bisa dari Preview (S-CDSN-02). Tidak ada tombol Tambah ke Keranjang di editor (S-CDSN-01). | SRS FR-CDSN-04 |
| C-CDS-02 | Desain belum `Disetujui` tidak bisa lanjut ke pembayaran atau produksi. | SRS FR-CDSN-05 |
| C-CDS-03 | Varian dan jumlah tidak bisa diubah di editor. Kembali ke Detail kalau mau mengubah. | USER-FLOW.md Flow 2 |
| C-CDS-04 | Elemen keluar area cetak saat drag / resize / rotate kembali ke posisi valid terakhir dengan peringatan. | SRS FR-CDSN-02 |
| C-CDS-05 | Gambar unggahan: JPG/PNG maks 5 MB, divalidasi di server. Gambar di bawah 200 × 200 px menampilkan peringatan resolusi rendah, tapi tetap diizinkan. | SRS FR-CDSN-03 |
| C-CDS-06 | Daftar font editor adalah TBD-06 — jangan memakai font picker bebas sebelum diputuskan. | SRS FR-CDSN-02, TRACEABILITY-MATRIX.md §4 |
| C-CDS-07 | Admin bisa edit desain User hanya sebelum `Sedang Dicetak`. Setiap edit membuat versi desain baru, dicatat di riwayat validasi, dan User diberi notifikasi. Setelah `Sedang Dicetak`, desain dikunci. | SRS FR-CDSN-05 |
| C-CDS-08 | Catatan revisi Admin wajib diisi saat Minta Revisi. | SRS FR-CDSN-05 |
| C-CDS-09 | Reservasi stok dipertahankan 3 hari kalender per putaran revisi. Lewat 3 hari tanpa pengiriman ulang, Scheduler membatalkan pesanan (UC-57), desain jadi `Kedaluwarsa`. Tidak ada batas jumlah putaran revisi di SRS — UI menampilkan nomor putaran, jangan mengarang batas. | SRS FR-CDSN-05, FR-SYS-01 |
| C-CDS-10 | Estimasi SLA tampil sebagai `Estimasi Waktu Produksi: N hari kerja setelah desain Disetujui DAN pembayaran Lunas`. | SRS FR-CDSN-06 |

---

## 5. Keranjang, checkout, pembayaran, dan pesanan

### Hard
| # | Constraint | Sumber |
|---|---|---|
| C-ORD-01 | Keranjang jadi dan keranjang custom terpisah secara tegas. Checkout terpisah. Tidak ada checkout gabungan, tidak ada checkbox per item sebagai pemisah. | SRS FR-CART-01, SCREEN-SPECIFICATION.md §9 |
| C-ORD-02 | Setelah checkout, produk jadi ke `Menunggu Pembayaran`, produk custom ke `Menunggu Validasi` (bukan langsung `Menunggu Pembayaran`). | SRS FR-CKOT-01 |
| C-ORD-03 | Batas bayar 24 jam, dengan timer WIB yang terlihat. Lewat 24 jam tanpa Lunas, Scheduler membatalkan pesanan (UC-56), reservasi dilepas, pemakaian voucher dikembalikan. | SRS FR-PAYM-01, FR-SYS-01 |
| C-ORD-04 | Tautan bayar custom berlaku 24 jam, hanya muncul setelah desain `Disetujui`. Sebelum Disetujui, tidak ada tombol bayar. | SRS FR-PAYM-02 |
| C-ORD-05 | Pop-up Midtrans ditutup bukan kegagalan. Pesanan tetap `Menunggu Pembayaran`, bisa dibuka lagi sampai kedaluwarsa. | SRS FR-PAYM-01 |
| C-ORD-06 | Alamat dipilih dari hasil pencarian lokasi, bukan ketik bebas. Alamat dipakai sebagai tujuan pengiriman dan dasar hitung ongkir. | SRS FR-PROF-01, FR-CKOT-01 |
| C-ORD-07 | Kalau API kurir tidak bisa dihubungi, pesanan tidak bisa dibuat sampai tarif tersedia — tampilkan sebagai pesan blokir, bukan ongkir nol. | SRS FR-CKOT-01 |
| C-ORD-08 | Minimal satu layanan kurir harus tetap aktif. | SRS FR-CKOT-04 |
| C-ORD-09 | Urutan produksi: produk jadi `Diproses` → `Siap Kirim` (tanpa `Sedang Dicetak`). Produk custom `Diproses` → `Sedang Dicetak` → `Siap Kirim`. `Mulai Cetak` hanya untuk custom. | SRS FR-ORDR-03 |
| C-ORD-10 | Pesanan terkonfirmasi otomatis 3 hari kalender setelah `Dikirim` kalau User tidak mengonfirmasi. | SRS FR-ORDR-04 |
| C-ORD-11 | Tiga status terpisah: Pesanan, Pembayaran, Desain. Jangan menggabungkan ketiganya jadi satu badge, dan jangan memakai filter `Perlu Revisi` sebagai tab status pesanan. | SRS FR-ORDR-01, SCREEN-SPECIFICATION.md §11 |
| C-ORD-12 | Pesanan yang sudah `Dikirim` atau `Selesai` tidak bisa dibatalkan dan tidak bisa diajukan pembatalan (kalau pembatalan dibangun, OPSIONAL). | SRS FR-ORDR-02 |

### Soft
| # | Constraint | Sumber |
|---|---|---|
| C-ORD-13 | Refund sebesar nominal yang dibayar, tanpa potongan biaya produksi pada rilis ini (kalau refund dibangun, OPSIONAL). | SRS FR-PAYM-04 |

---

## 6. SCM — stok, PO, dan laporan

### Hard
| # | Constraint | Sumber |
|---|---|---|
| C-SCM-01 | Stok Fisik bertambah berdasarkan jumlah aktual yang diterima, bukan jumlah yang dipesan. Selisih dicatat kalau ada. | SRS FR-SCM-03 |
| C-SCM-02 | PO yang dibatalkan tidak menambah stok. | SRS FR-SCM-03 |
| C-SCM-03 | Stock opname: tampilkan stok sistem, input stok aktual fisik, hitung selisih otomatis, alasan penyesuaian wajib. Selisih dicatat untuk audit. | SRS FR-SCM-01 |
| C-SCM-04 | Status PO yang dipakai di UI harus sesuai SRS. Status `Diproses Distributor` dari draft Figma Make tidak ada di SRS dan tidak boleh dipakai sebelum ada keputusan tertulis. | TRACEABILITY-MATRIX.md §4, SCREEN-SPECIFICATION.md §20 |
| C-SCM-05 | Tidak ada WhatsApp API. Distributor tidak punya akses sistem. WhatsApp manual (OPSIONAL) hanya tautan dengan ringkasan PO yang sudah diisi. | SRS FR-SCM-04 |

### Soft
| # | Constraint | Sumber |
|---|---|---|
| C-SCM-06 | Laporan keuangan: filter tanggal dan unduh PDF saja. Format ekspor lain (misal Excel) adalah usulan, bukan SRS. `Harga Beli Terakhir` tidak dipakai di layar laporan. | SRS FR-SCM-05, SCREEN-SPECIFICATION.md §21 |

---

## 7. Desain visual — token dan motif

### Hard
| # | Constraint | Sumber |
|---|---|---|
| C-DSN-01 | Palet yang dipakai adalah Quiet Surprise Maroon. Crimson `#B91C1C` dari draft Figma Make tidak dipakai. Jangan memakai hex baru tanpa menambahkannya ke `DESIGN-SYSTEM.md` dulu. | DESIGN-SYSTEM.md §2, keputusan 8 Des 2026 |
| C-DSN-02 | Heading Fraunces SOFT 100, body Plus Jakarta Sans, gift-tag Caveat saja (maks 1–2 per layar). DM Sans tidak dipakai untuk body. | DESIGN-SYSTEM.md §3, keputusan 8 Des 2026 |
| C-DSN-03 | Gold `#C8A36A` dan Dusty Rose `#C77D8A` adalah dekorasi saja, bukan teks. Jangan memakai keduanya untuk teks kecil, tombol, atau label aksi. | DESIGN-SYSTEM.md §2 |
| C-DSN-04 | Status tidak pernah warna saja — selalu ikon Lucide + label tertulis. | DESIGN-SYSTEM.md §2 |
| C-DSN-05 | Produk adalah hero. Jangan mengganti foto produk asli dengan kotak abu-abu atau ilustrasi stok. Placeholder abu-abu hanya untuk gambar yang hilang / rusak. | DESIGN-SYSTEM.md §1, §7.2 |
| C-DSN-06 | Ikon memakai Lucide saja (nama kanonis). Tidak ada emoji sebagai ikon, tidak ada ikon gambar sendiri, tidak ada library ikon lain. | DESIGN-SYSTEM.md §13 |
| C-DSN-07 | Animasi memakai Motion (motion.dev) vanilla JS saja, 200–400 ms, ease-out. Tidak ada library animasi lain. Jangan menganimasikan harga, hitung mundur, atau error. Hormati `prefers-reduced-motion`. | DESIGN-SYSTEM.md §8, INTERACTION-GUIDELINES.md |
| C-DSN-08 | Loading memakai skeleton, bukan spinner generik untuk daftar / tabel / detail. Gambar hilang memakai placeholder abu-abu tanpa gambar. | DESIGN-SYSTEM.md §7 |
| C-DSN-09 | Satu aksi utama per layar. Jangan menampilkan dua tombol Primary yang bersaing. | DESIGN-SYSTEM.md §4.1 |
| C-DSN-10 | Semua copy UI Bahasa Indonesia. Mata uang `Rp 15.000`, tanggal WIB. | DESIGN-SYSTEM.md §10 |

### Soft
| # | Constraint | Sumber |
|---|---|---|
| C-DSN-11 | Aturan keseimbangan warna 60% ivory / putih, 30% maroon + blush, 10% gold / rose. Kalau satu layar terasa terlalu pink atau terlalu gold, kurangi, jangan tambah. | DESIGN-SYSTEM.md §1 |
| C-DSN-12 | Frame arch dipakai sekali, di hero, dan tidak di tempat lain. Tepi scalloped / tiket hanya di kartu ringkasan dan voucher. | DESIGN-SYSTEM.md §4.4 |

---

## 8. Teknis — stack dan implementasi

### Hard
| # | Constraint | Sumber |
|---|---|---|
| C-TEC-01 | Stack: monolith Laravel 13 / PHP 8.5, Blade + Konva.js di browser, PostgreSQL 18, Laravel Filesystem, Midtrans / RajaOngkir / SMTP dari server, Scheduler via Laravel Task Scheduling. | Diagram Arsitektur, PROJECT-CONTEXT.md §5 |
| C-TEC-02 | Auth manual — tanpa Breeze / Fortify / Jetstream. Register / login ditulis tangan. Role register selalu `user`, password dilewatkan plain supaya cast `hashed` yang meng-hash (jangan `Hash::make` ganda), regenerate session setelah login, throttle auth routes. | AGENTS.md |
| C-TEC-03 | Jangan hardcode hex di Blade view — pakai CSS variables dari `DESIGN-SYSTEM.md` §11. | DESIGN-SYSTEM.md §11 |
| C-TEC-04 | Motion dan Lucide dipasang sekali di layout utama, bukan per halaman. Jangan memasang library animasi / ikon lain per halaman. | DESIGN-SYSTEM.md §8, §13 |
| C-TEC-05 | Git workflow: branch + PR (satu branch aktif `<type>/<short-summary>`, PR ke main, tidak pernah push langsung ke main, merge hanya kalau CI hijau via `Create a merge commit`, lalu hapus branch). | AGENTS.md |
| C-TEC-06 | Satu langkah belum selesai sampai CI hijau. | AGENTS.md |

### Soft
| # | Constraint | Sumber |
|---|---|---|
| C-TEC-07 | Framework CSS di Blade (Tailwind, Bootstrap, atau custom CSS) masih terbuka — tapi token harus CSS variables dulu, supaya bekerja dengan semuanya. | DESIGN-SYSTEM.md §11 |
| C-TEC-08 | Nama komponen Blade di `COMPONENT-SPECIFICATION.md` adalah usulan. Kalau repo sudah punya nama lain, pakai nama repo dan perbarui dokumen. | COMPONENT-SPECIFICATION.md |

---

## 9. Kinerja dan keamanan — NFR yang mengikat desain

| # | Constraint | Sumber |
|---|---|---|
| C-NFR-01 | PRF-01: load lengkap 3 detik di 4G ≥10 Mbps / ≤100 ms latency, 95% — usulan awal, perlu konfirmasi pemilik produk. Desain tidak boleh membuat halaman berat tanpa alasan (gambar besar tanpa `srcset`, animasi scroll berat). | SRS Bab 6 NFR-PRF-01, TBD-03 |
| C-NFR-02 | PRF-02: canvas diperbarui dalam 500 ms — usulan awal. | SRS NFR-PRF-02 |
| C-NFR-03 | PRF-03: preview dirender dalam 5 detik — usulan awal. | SRS NFR-PRF-03 |
| C-NFR-04 | PRF-04: 100 pengguna bersamaan, 95% dalam 3 detik, kegagalan <1% — usulan awal. | SRS NFR-PRF-04 |
| C-NFR-05 | SEC-02: login diblokir / dikunci setelah 5 kali gagal dalam 15 menit (OPSIONAL, tapi pesan error tetap generik). | SRS NFR-SEC-02 |
| C-NFR-06 | SEC-04: tautan reset 24 jam, tautan bayar custom 24 jam, tautan verifikasi 24 jam usulan awal — perlu konfirmasi pemilik produk. | SRS NFR-SEC-04, TBD-03 |
| C-NFR-07 | Kontras WCAG AA untuk semua teks (lihat `ACCESSIBILITY.md` §1). | ACCESSIBILITY.md |

**Catatan:** threshold NFR di atas adalah usulan awal per AS-12 / TBD-03, pending konfirmasi pemilik produk. Jangan memakai threshold itu sebagai kriteria uji formal sebelum dikonfirmasi — tapi jangan juga mendesain halaman yang jelas-jelas melanggarnya (misal gambar hero 5 MB tanpa kompresi).

---

## 10. Kalau constraint dilanggar — apa yang terjadi

1. **Hard constraint dilanggar:** hasil (frame Figma atau code Blade) ditolak, dan harus diperbaiki sebelum lanjut ke Screen berikutnya. Jangan melanjutkan dengan alasan `nanti diperbaiki`.
2. **Soft constraint dilanggar:** tuliskan keputusan yang melanggarnya, siapa yang memutuskan, dan kapan — di dokumen yang relevan, bukan hanya di chat. Kalau tidak ada keputusan tertulis, pelanggaran itu dianggap belum disetujui.
3. **Constraint ternyata salah:** perbaiki SRS dulu, lalu perbarui dokumen ini dengan versi baru dan riwayat perubahan. Jangan memperbaiki dokumen ini diam-diam tanpa revisi SRS.
4. **Dua constraint bertentangan:** SRS menang. Laporkan pertentangannya ke ANDHIKA, jangan memilih diam-diam.

---

## 11. Riwayat perubahan

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 8 Des 2026 | Daftar pertama. Dikumpulkan dari SRS v1.5, PROJECT-CONTEXT.md, TRACEABILITY-MATRIX.md, dan koreksi Figma Make 8 Des 2026. |
