# UX-RESEARCH — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/02-ux-research/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** SRS v1.5 Bab 2 (Alur Utama, Tabel 4, 15 tahapan), Bab 4, Lampiran A dan B, User Story v1.1.4, BPMN AS-IS vs TO-BE, `PROJECT-CONTEXT.md`, `USER-ANALYSIS.md`, `UI-UX-Wireframe-Plan-Nichibag.md`.

**Catatan kejujuran — baca dulu sebelum memakai dokumen ini:**
Dokumen ini **bukan** hasil wawancara, survei, atau usability test dengan pengguna nyata. Tidak ada data wawancara, tidak ada kuesioner, tidak ada observasi toko, dan tidak ada angka perilaku pengguna di sini.

Yang ada adalah riset berbasis dokumen: SRS, User Story, BPMN, Wireframe Plan, dan Figma HF1–HF12. Semua temuan di bawah ini diturunkan dari aturan bisnis dan alur yang sudah ditetapkan di dokumen itu, bukan dari pengamatan pengguna.

Kalau nanti ANDHIKA melakukan riset user nyata, hasilnya harus ditambahkan sebagai lampiran terpisah dengan tanggal, metode, dan jumlah responden yang jelas, dan temuan di dokumen ini yang bertentangan harus diperbarui dengan revisi, bukan ditimpa diam-diam.

---

## 1. Metode — apa yang dilakukan, apa yang tidak

**Yang dilakukan:**
1. Membaca Alur Utama Proses Bisnis SRS Bab 2 Tabel 4 — 15 tahapan dari registrasi sampai penerimaan barang.
2. Membandingkan BPMN AS-IS (jualan manual) dengan BPMN TO-BE (jualan lewat aplikasi).
3. Memetakan setiap tahapan ke FR dan UC di `TRACEABILITY-MATRIX.md`.
4. Menurunkan titik gesekan (friction) dari aturan bisnis yang sudah tertulis: tenggat waktu, MOQ, stok, validasi, dan pembayaran.
5. Memeriksa Figma HF1–HF12 dan Wireframe Plan untuk melihat layar mana yang sudah menjawab gesekan itu, dan mana yang belum.

**Yang tidak dilakukan:**
- Tidak ada wawancara dengan pemilik toko, pelanggan, atau admin.
- Tidak ada survei, card sorting, tree test, atau usability test.
- Tidak ada analisis kompetitor formal (Shopee / Tokopedia disebut di SRS hanya sebagai platform pihak ketiga yang digantikan, bukan sebagai benchmark yang diuji).
- Tidak ada persona fiktif. Lihat `USER-ANALYSIS.md` §1 soal ini.

**Implikasi:** Semua rekomendasi di §5 adalah hipotesis desain yang diturunkan dari dokumen, bukan temuan yang sudah divalidasi pengguna. Prioritasnya adalah mengurangi risiko yang sudah jelas dari aturan bisnis, bukan mengoptimalkan preferensi yang belum diukur.

---

## 2. Konteks bisnis — AS-IS vs TO-BE

### AS-IS (sebelum aplikasi, dari BPMN)
Penjualan manual, bergantung pada platform pihak ketiga (Shopee, Tokopedia, TikTok Shop, Lazada) dan komunikasi manual. Desain custom, stok, dan pesanan tidak terintegrasi dalam satu tempat. Ini yang digantikan sistem ini (SRS Bab 2).

### TO-BE (dengan aplikasi, dari SRS Bab 2 Tabel 4)
Satu platform milik toko yang menyatukan penjualan dan rantai pasok. 15 tahapan:

| No. | Tahapan | Aktor | Aktivitas utama |
|---|---|---|---|
| 1 | Registrasi | Guest | Mendaftar akun dan verifikasi email. |
| 2 | Penjelajahan Katalog | Guest, User | Melihat dan memilih produk yang tersedia. |
| 3 | Pemesanan Produk Jadi | User | Pilih varian, masuk keranjang, checkout, bayar. |
| 4 | Pemesanan Produk Custom | User | Buat desain lewat editor 2D, lanjut ke checkout. |
| 5 | Validasi Desain | Admin Ecommerce | Periksa desain, minta revisi kalau belum sesuai. |
| 6 | Persetujuan Desain | Admin Ecommerce | Setujui desain yang sudah memenuhi ketentuan. |
| 7 | Pembayaran | User | Bayar setelah checkout produk jadi, atau setelah desain custom disetujui. |
| 8 | Pembaruan Stok dan SLA | Sistem | Reservasi jadi pengurangan Fisik setelah Lunas, SLA produksi mulai dihitung. |
| 9 | Pemrosesan Pesanan | Admin Ecommerce | Diproses, Sedang Dicetak (custom saja), Siap Kirim. |
| 10 | Pengiriman | Admin Ecommerce | Input nomor resi. |
| 11 | Penyelesaian Pesanan | User / Sistem | Konfirmasi diterima, atau otomatis 3 hari kalender setelah terkirim. |
| 12 | Pembatalan Pesanan | User / Admin Ecommerce | Batal langsung sebelum Lunas, atau lewat permohonan dan keputusan Admin setelah Lunas. |
| 13 | Notifikasi Persediaan | Sistem | Notifikasi ke Admin SCM saat stok mencapai batas minimum. |
| 14 | Pengadaan Barang | Admin SCM | Buat PO, kirim ringkasan ke distributor via WhatsApp manual. |
| 15 | Penerimaan Barang | Admin SCM | Catat barang masuk untuk memperbarui persediaan. |

**Yang berubah paling besar dari AS-IS ke TO-BE:**
- Desain custom yang tadinya manual kini punya editor, preview, validasi, dan revisi yang tercatat.
- Stok yang tadinya terpisah dari etalase kini terintegrasi: stok di etalase dan di gudang berasal dari satu sumber (Fisik, Reservasi, Tersedia).
- Pembayaran yang tadinya bisa manual kini hanya via Midtrans, dengan batas 24 jam yang ditegakkan Scheduler.
- Komunikasi distributor tetap manual (WhatsApp), sengaja tidak diotomatisasi.

---

## 3. Temuan — titik gesekan yang sudah jelas dari dokumen

Temuan di bawah ini bukan opini. Setiap poin merujuk ke FR atau aturan yang sudah ada.

### 3.1 Menunggu tanpa kabar adalah gesekan terbesar

Alur custom punya tiga penantian yang berurutan:
1. User menunggu validasi Admin, sampai 2 hari kerja sebelum dianggap terlambat.
2. Kalau revisi, User hanya punya 3 hari kalender per putaran untuk mengirim ulang.
3. Setelah disetujui, User hanya punya 24 jam untuk bayar.

Tanpa UI yang menunjukkan posisi dan tenggat dengan jelas, User akan mengira pesanannya macet atau hilang. Ini bukan soal estetika, ini soal kepercayaan.

**Bukti dokumen:** FR-CDSN-05, FR-PAYM-02, FR-SYS-01, NFR-SEC-04.
**Yang harus ada di UI:** 3 badge status terpisah di Detail Pesanan, hitung mundur WIB, tanggal tenggat yang jelas, pengingat revisi 1 hari sebelum tenggat, dan notifikasi untuk setiap perubahan status. Detail ada di `USER-ANALYSIS.md` §3 dan `SCREEN-SPECIFICATION.md` (rencana).

### 3.2 Editor 2D adalah tugas tersulit, dan paling mudah kehilangan hasil

User harus: memilih varian dan jumlah di Detail, membuka editor, menambah teks / gambar, mengatur lapisan, menjaga elemen tetap di dalam area cetak, menyimpan draft, melihat preview, baru tambah ke keranjang.

Setiap langkah yang hilang berarti User harus mengulang dari awal. Risiko yang sudah tertulis di SRS:
- Elemen keluar area cetak saat drag / resize / rotate.
- Gambar di bawah 200 × 200 px hasilnya kurang tajam saat dicetak.
- Draft hilang kalau halaman tertutup tidak sengaja.
- Desain ditolak tanpa catatan revisi yang jelas.
- Admin mengedit desain tanpa jejak.

**Bukti dokumen:** FR-CDSN-02, FR-CDSN-03, FR-CDSN-04, FR-CDSN-05.
**Yang harus ada di UI:** Batas area cetak yang terlihat, aturan kembali ke posisi valid terakhir, peringatan resolusi rendah, Simpan sebagai Draft yang selalu tersedia, catatan revisi di atas canvas, dan riwayat validasi. Daftar font editor masih TBD-06 — jangan pakai font picker bebas.

### 3.3 MOQ dan stok adalah sumber kebingungan di katalog

Produk dijual per varian dengan MOQ dan stok sendiri. User bisa salah paham dalam tiga cara:
- Mengira harga `Mulai Rp …` adalah harga final, padahal harga tergantung varian.
- Mengira bisa beli 1 pcs, padahal MOQ varian itu misalnya 50 pcs.
- Mengira produk tersedia, padahal varian yang dipilih stoknya habis, sementara varian lain masih ada.

**Bukti dokumen:** FR-PROD-03, FR-KTLG-01, FR-KTLG-02, FR-SCM-01.
**Yang harus ada di UI:** Harga varian yang dipilih diperbarui tanpa reload, MOQ ditampilkan di baris harga dan di stepper, tombol tambah keranjang nonaktif dengan label `Stok Habis` kalau Tersedia 0 atau kurang, dan validasi stok sebelum checkout.

### 3.4 Keranjang ganda mudah salah checkout

Keranjang jadi dan custom dipisah dan di-checkout terpisah. Kalau UI menggabungkannya, User bisa mengira pesanan custom langsung dibayar, padahal custom harus menunggu validasi dulu.

**Bukti dokumen:** FR-CART-01, FR-CART-02, FR-CKOT-01.
**Yang harus ada di UI:** Dua bagian yang jelas dengan header `Produk Jadi` dan `Produk Custom`, masing-masing dengan ringkasan dan tombol checkout sendiri, plus banner penjelasan bahwa keduanya di-checkout terpisah.

### 3.5 Pembayaran: pop-up ditutup bukan gagal

User bisa menutup pop-up Midtrans tanpa sengaja, atau notifikasi Midtrans terlambat. Kalau UI menganggap itu gagal, User akan membuat pesanan baru dan stok akan direservasi dua kali.

**Bukti dokumen:** FR-PAYM-01 #5, FR-PAYM-02.
**Yang harus ada di UI:** Status `Menunggu Pembayaran` tetap tampil dengan timer 24 jam dan tombol `Cek Status Pembayaran`, plus tombol `Bayar Sekarang` untuk membuka lagi pembayaran sampai kedaluwarsa. Pesanan hanya dibatalkan otomatis setelah 24 jam tanpa Lunas.

### 3.6 Admin Ecommerce: antrean validasi bisa menumpuk diam-diam

Tanpa penanda keterlambatan, desain yang sudah menunggu lebih dari 2 hari kerja tidak terlihat berbeda dari yang baru masuk. Tanpa urutan berdasarkan waktu tunggu, yang paling lama menunggu bisa terus tertunda.

**Bukti dokumen:** FR-CDSN-05, FR-DASH-01 (OPSIONAL).
**Yang harus ada di UI:** Antrean dengan waktu submit, hari menunggu, dan flag `Terlambat Divalidasi` setelah 2 hari kerja. Dashboard OPSIONAL boleh membantu, tapi bukan pengganti flag di antrean itu sendiri.

### 3.7 Admin SCM: varian baru lama kosong, selisih barang masuk tidak tercatat

Varian baru mulai dari stok 0 dan tampil `Stok Habis` di etalase. Kalau Admin SCM tidak segera tahu, produk bisa lama tidak bisa dibeli padahal produknya sudah dibuat. Di sisi lain, barang yang datang bisa beda jumlah dengan yang dipesan — kalau UI memakai jumlah pesanan diam-diam, stok fisik dan laporan keuangan akan salah.

**Bukti dokumen:** FR-SCM-01, FR-SCM-03, FR-SCM-05.
**Yang harus ada di UI:** Daftar `Varian Menunggu Stok Awal` yang menonjol dengan tombol langsung `Input Stok Awal`, dan form barang masuk yang meminta `Jumlah Aktual Diterima` per SKU dengan pencatatan selisih.

### 3.8 Alamat dan ongkir: satu kesalahan ketik, ongkir salah

Lokasi tujuan dipakai menghitung ongkir. Kalau User mengetik bebas, kode lokasi bisa salah dan ongkir jadi salah.

**Bukti dokumen:** FR-PROF-01 #4, FR-CKOT-01, FR-CKOT-04.
**Yang harus ada di UI:** Pencarian lokasi autocomplete dengan label lengkap, bukan input teks bebas, di form alamat User dan di alamat asal toko. Kalau API kurir tidak tersedia, pesanan tidak bisa dibuat — tampilkan sebagai pesan blokir, bukan ongkir nol.

---

## 4. Apa yang belum diketahui — pertanyaan riset yang masih terbuka

Ini bukan temuan, ini daftar yang harus dijawab sebelum atau selama implementasi. Jangan diisi dengan asumsi.

| No. | Pertanyaan | Kenapa penting | Sumber / TBD |
|---|---|---|---|
| RQ-01 | Berapa lama sebenarnya User mau menunggu validasi desain sebelum menganggap toko tidak responsif? | Menentukan apakah flag 2 hari kerja cukup, atau perlu pengingat lebih awal. | SRS menetapkan 2 hari kerja sebagai eskalasi, tapi bukan hasil riset pengguna. |
| RQ-02 | Apakah User lebih sering memakai ponsel atau desktop untuk editor 2D? | Menentukan apakah editor mobile (bottom sheet) harus sama lengkapnya dengan desktop, atau hanya untuk edit ringan. | NFR-COM-01 mewajibkan mouse dan sentuh, tapi tidak ada data perangkat pengguna. |
| RQ-03 | Daftar font apa yang diharapkan pemilik toko untuk editor? | Menentukan daftar font di editor, supaya hasil cetak konsisten. | TBD-06. Jangan pakai font picker bebas. |
| RQ-04 | Apakah pelanggan Nichibag sudah terbiasa dengan MOQ (misal 50 / 100 pcs), atau MOQ akan terasa sebagai hambatan? | Menentukan seberapa menonjol penjelasan MOQ di katalog dan detail. | FR-PROD-03 menetapkan MOQ per varian, tapi tidak ada data perilaku pembeli. |
| RQ-05 | Apakah Admin Ecommerce dan Admin SCM adalah orang yang sama atau berbeda di toko? | Menentukan seberapa penting pemisahan role di UI sehari-hari, dan apakah notifikasi lintas role perlu ditonjolkan. | SRS memisahkan role secara tegas, tapi tidak ada data organisasi toko. |
| RQ-06 | Berapa angka NFR kinerja yang realistis untuk toko ini (3 detik load, 500 ms canvas, 5 detik preview, 100 pengguna)? | Angka di SRS adalah usulan awal yang harus dikonfirmasi pemilik produk sebelum dipakai sebagai kriteria uji formal. | TBD-03 / AS-12. |
| RQ-07 | Apakah verifikasi email 24 jam cukup, atau terlalu singkat untuk pelanggan toko? | Menentukan apakah tautan verifikasi perlu diperpanjang atau tombol kirim ulang perlu ditonjolkan. | NFR-SEC-04, usulan awal. |

---

## 5. Rekomendasi desain — dari temuan di §3

Rekomendasi ini adalah turunan langsung dari temuan, bukan preferensi gaya. Detail implementasi ada di `03-ui-design/` (rencana).

1. **Tampilkan waktu di mana-mana.** Hitung mundur dan tanggal WIB untuk bayar (24 jam), revisi (3 hari), validasi (2 hari kerja), dan konfirmasi otomatis (3 hari). Jangan sembunyikan tenggat.
2. **Satu aksi utama per layar.** Di kartu produk: `Tambah ke Keranjang` atau `Kustomisasi Desain`. Di checkout: `Buat Pesanan`. Di editor: `Preview Desain`. Jangan menaruh dua tombol utama yang bersaing.
3. **Jangan biarkan layar kosong.** Setiap empty state (keranjang kosong, pesanan kosong, katalog kosong, antrean kosong, stok kosong) harus punya pesan dan aksi berikutnya.
4. **Buat editor memaafkan kesalahan.** Draft tersimpan, elemen kembali ke posisi valid, preview bisa diulang, dan `Edit Lagi` selalu tersedia dari Preview.
5. **Buat status tidak bisa disalahartikan.** 3 badge terpisah, ikon + label, bukan warna saja. Aksi hanya muncul kalau sesuai status saat itu (lihat Status Matrix di Wireframe Plan).
6. **Buat admin bisa melihat yang terlambat.** Flag keterlambatan, hari menunggu, dan daftar `Menunggu Stok Awal` harus menonjol, bukan tersembunyi di dalam tabel.
7. **WAJIB dulu.** Jangan mengoptimalkan voucher, ulasan, dashboard, atau laporan keuangan sebelum jalur inti WAJIB selesai dan teruji.

---

## 6. Keterlacakan — temuan → FR → Screen

| Temuan | FR | Screen |
|---|---|---|
| 3.1 Menunggu tanpa kabar | FR-CDSN-05, FR-PAYM-02, FR-SYS-01 | S-ORDR-01, S-ADM-E-03 |
| 3.2 Editor tersulit | FR-CDSN-02, FR-CDSN-03, FR-CDSN-04, FR-CDSN-05 | S-CDSN-01, S-CDSN-02 |
| 3.3 MOQ dan stok | FR-PROD-03, FR-KTLG-01, FR-KTLG-02, FR-SCM-01 | S-KTLG-01, S-KTLG-02, S-CART-01 |
| 3.4 Keranjang ganda | FR-CART-01, FR-CART-02, FR-CKOT-01 | S-CART-01, S-CKOT-01 |
| 3.5 Pop-up ditutup bukan gagal | FR-PAYM-01, FR-PAYM-02 | S-ORDR-01 |
| 3.6 Antrean validasi menumpuk | FR-CDSN-05, FR-DASH-01 (OPSIONAL) | S-ADM-E-03, S-ADM-E-01 (OPSIONAL) |
| 3.7 Varian baru kosong, selisih PO | FR-SCM-01, FR-SCM-03, FR-SCM-05 (OPSIONAL) | S-ADM-S-02, S-ADM-S-03, S-ADM-S-04 (OPSIONAL) |
| 3.8 Alamat dan ongkir | FR-PROF-01, FR-CKOT-01, FR-CKOT-04 | S-PROF-01, S-CKOT-01, S-ADM-E-05 |

Keterlacakan lengkap ada di `TRACEABILITY-MATRIX.md`.
