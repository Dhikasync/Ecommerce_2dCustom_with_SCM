# USER-FLOW — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/02-ux-research/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** SRS v1.5 Bab 2 Tabel 4 (15 tahapan Alur Utama), Bab 4, Lampiran A, User Story v1.1.4, BPMN TO-BE, `UI-UX-Wireframe-Plan-Nichibag.md` Flow 1–3, `PROJECT-CONTEXT.md`, `USER-ANALYSIS.md`, `UX-RESEARCH.md`, `TRACEABILITY-MATRIX.md`.

**Cara membaca dokumen ini:**
- Flow di sini adalah **perjalanan pengguna**, bukan urutan bangun. Urutan bangun ada di `PROJECT-CONTEXT.md` §8.
- Setiap langkah menulis Screen ID (`S-…`) dari `TRACEABILITY-MATRIX.md` §2, supaya Figma dan Blade bisa melacak langkah itu ke layar yang tepat.
- Setiap langkah juga menulis FR dan UC yang dipenuhinya. Kalau satu langkah tidak punya FR, itu bukan langkah sistem — jangan dibuat.
- Waktu yang tertulis selalu WIB. Hitung mundur dan tanggal tenggat harus tampil di layar yang relevan, jangan disembunyikan.
- Interaksi di setiap langkah mengikuti `DESIGN-REFERENCE.md` §4.1: respons instan dengan Motion 200–400 ms, loading memakai skeleton, gambar hilang memakai placeholder abu-abu tanpa gambar.

---

## 0. Aturan umum semua flow

1. **Guest bisa menjelajah tanpa login.** Katalog, Detail, cari, dan filter tidak memerlukan login (UC-12–UC-14).
2. **Login diperlukan untuk keranjang, checkout, pesan, dan editor.** Guest yang menekan `Kustomisasi Desain` atau `Checkout` diarahkan ke Login dulu, dengan return URL yang membawa pilihan yang sudah dibuat (produk, varian, jumlah, template).
3. **Login diblokir sampai verifikasi.** Akun Belum Diverifikasi tidak bisa login. Setelah register, tampilkan halaman `Cek email Anda` dengan tombol kirim ulang.
4. **Satu aksi utama per layar.** Jangan menampilkan dua tombol utama yang bersaing di satu langkah.
5. **Aksi hanya muncul kalau sesuai status saat itu.** Lihat Status Matrix di Wireframe Plan. Tombol yang tidak berlaku untuk status itu tidak boleh tampil.
6. **Setiap aksi yang mengubah data menampilkan pesan sukses atau error yang jelas.** Field yang gagal menampilkan error spesifik di bawah field itu.

---

## Flow 1 — Membeli produk jadi

**Aktor:** Guest → User
**FR:** FR-KTLG-01, FR-KTLG-02, FR-KTLG-03, FR-CART-01, FR-CART-02, FR-CKOT-01, FR-PAYM-01, FR-ORDR-01, FR-ORDR-04
**UC:** UC-12, UC-13, UC-14, UC-24, UC-25, UC-26, UC-27, UC-31, UC-33, UC-35, UC-36
**Hasil akhir:** Pesanan `Selesai` setelah User mengonfirmasi diterima, atau otomatis 3 hari kalender setelah `Dikirim`.

```mermaid
flowchart LR
  A[S-KTLG-01 Katalog] --> B[S-KTLG-02 Detail Produk]
  B --> C[S-CART-01 Keranjang - Produk Jadi]
  C --> D[S-CKOT-01 Checkout]
  D --> E[S-ORDR-01 Menunggu Pembayaran - Midtrans]
  E --> F[S-ORDR-01 Diproses]
  F --> G[S-ORDR-01 Siap Kirim]
  G --> H[S-ORDR-01 Dikirim]
  H --> I[S-ORDR-01 Selesai]
```

| Langkah | Layar | Aktor | Yang terjadi | Kalau gagal / alternatif |
|---|---|---|---|---|
| 1.1 | S-KTLG-01 Katalog | Guest, User | Melihat daftar produk jadi dan custom yang aktif, dengan foto, nama, harga `Mulai Rp …`, badge `Custom`, dan status stok. Bisa filter kategori / jenis, cari kata kunci, dan urutkan harga. | Katalog kosong: `Belum ada produk tersedia`. Tidak ada hasil: `Produk tidak ditemukan` + Reset Filter. Loading: skeleton kartu, bukan spinner. Gambar hilang: placeholder abu-abu tanpa gambar. |
| 1.2 | S-KTLG-02 Detail Produk | Guest, User | Melihat galeri, nama, deskripsi, varian (ukuran / warna / ketebalan), harga varian yang dipilih, stok tersedia, dan MOQ. | Produk tidak ditemukan: error `Produk tidak ditemukan`. Stok tersedia 0 atau kurang: tombol `Tambah ke Keranjang` nonaktif dengan label `Stok Habis`. Jumlah di bawah MOQ: tolak dan tampilkan `Minimal pemesanan untuk varian ini adalah X pcs`, jumlah disesuaikan menjadi MOQ. |
| 1.3 | S-CART-01 Keranjang — Produk Jadi | User | Item jadi masuk ke bagian Produk Jadi. Bisa ubah jumlah (dengan penegakan MOQ), hapus item, dan lihat ringkasan (subtotal, ongkir, total). Validasi stok, MOQ, dan harga sebelum checkout. | Keranjang kosong: `Keranjang masih kosong` + tombol kembali ke Katalog. Stok berubah saat checkout: validasi gagal dengan pesan spesifik. |
| 1.4 | S-CKOT-01 Checkout | User | Memilih alamat (dari hasil pencarian lokasi, bisa jadikan alamat utama), memilih kurir, melihat rincian biaya termasuk ongkir dari berat total, lokasi asal, kode lokasi tujuan, dan layanan kurir. Voucher hanya kalau FR-CKOT-02 dibangun (OPSIONAL). | API kurir tidak tersedia: pesanan tidak bisa dibuat, tampilkan pesan blokir, bukan ongkir nol. Alamat belum ada: arahkan ke form alamat dengan autocomplete lokasi. |
| 1.5 | S-ORDR-01 Menunggu Pembayaran | User | Pesanan terbentuk dengan status `Menunggu Pembayaran`, batas bayar 24 jam dengan timer WIB. Membayar lewat pop-up Midtrans Snap. | Pop-up ditutup: bukan kegagalan. Pesanan tetap `Menunggu Pembayaran`, bisa dibuka lagi dengan `Bayar Sekarang` sampai kedaluwarsa. Pembayaran gagal: bisa coba lagi dalam 24 jam. Notifikasi Midtrans terlambat: pakai `Cek Status Pembayaran`. Lewat 24 jam tanpa Lunas: Scheduler membatalkan pesanan (UC-56), reservasi dilepas, pemakaian voucher dikembalikan. |
| 1.6 | S-ORDR-01 Diproses → Siap Kirim | Admin Ecommerce | Setelah Lunas, reservasi menjadi pengurangan Fisik permanen, SLA produksi mulai dihitung. Admin memindahkan status `Diproses` → `Siap Kirim` (produk jadi tidak lewat `Sedang Dicetak`), lalu input nomor resi. | — |
| 1.7 | S-ORDR-01 Dikirim → Selesai | User | User melacak paket lewat resi dan mengonfirmasi penerimaan. | Tidak ada konfirmasi: pesanan terkonfirmasi otomatis 3 hari kalender setelah `Dikirim`. |

**Catatan Flow 1:** Ini flow paling sederhana dan harus selesai dulu sebelum Flow 2. Kalau Flow 1 belum bisa dites ujung ke ujung, itu berarti seed data atau potongan admin minimal belum ada — lihat build order di `PROJECT-CONTEXT.md` §8.

---

## Flow 2 — Produk custom: desain, validasi, revisi, bayar

**Aktor:** User, Admin Ecommerce
**FR:** FR-KTLG-02, FR-CDSN-02, FR-CDSN-03, FR-CDSN-04, FR-CDSN-05, FR-CDSN-06, FR-CART-01, FR-CKOT-01, FR-PAYM-02, FR-ORDR-01, FR-ORDR-03, FR-ORDR-04
**UC:** UC-13, UC-17, UC-18, UC-19, UC-20, UC-21, UC-22, UC-23, UC-24, UC-26, UC-32, UC-33, UC-35, UC-36, UC-37, UC-38, UC-39
**Hasil akhir:** Sama seperti Flow 1, tapi dengan tahap validasi dan `Sedang Dicetak` di tengah.

```mermaid
flowchart LR
  A[S-KTLG-02 Detail Custom] --> B[S-CDSN-01 Editor 2D]
  B --> C[S-CDSN-02 Preview Desain]
  C --> D[S-CART-01 Keranjang - Produk Custom]
  D --> E[S-CKOT-01 Checkout]
  E --> F[S-ADM-E-03 Validasi Desain]
  F -->|Disetujui| G[S-ORDR-01 Menunggu Pembayaran]
  F -->|Perlu Revisi| B
  G --> H[S-ORDR-01 Diproses]
  H --> I[S-ORDR-01 Sedang Dicetak]
  I --> J[S-ORDR-01 Siap Kirim]
  J --> K[S-ORDR-01 Dikirim]
  K --> L[S-ORDR-01 Selesai]
```

| Langkah | Layar | Aktor | Yang terjadi | Kalau gagal / alternatif |
|---|---|---|---|---|
| 2.1 | S-KTLG-02 Detail Produk Custom | Guest, User | Memilih varian dasar dan jumlah, melihat harga, stok blanko, MOQ, dan estimasi SLA. Tombol utama `Kustomisasi Desain`. | Guest: diarahkan ke Login dulu dengan return URL yang membawa produk, varian, jumlah, dan template. Stok blanko habis: tombol nonaktif `Stok Habis`. |
| 2.2 | S-CDSN-01 Editor Desain 2D | User | Mengedit desain di canvas dengan batas area cetak yang jelas. Tambah teks, unggah gambar JPG/PNG maks 5 MB, atur lapisan, hapus elemen. Header editor hanya-baca: nama produk, varian, jumlah, MOQ, dan label SLA. Bisa Simpan sebagai Draft kapan saja. | Elemen keluar area cetak saat drag / resize / rotate: kembali ke posisi valid terakhir dengan peringatan. Gambar di bawah 200 × 200 px: peringatan resolusi rendah, tapi tetap diizinkan. Kalau ini revisi, catatan revisi Admin tampil di atas canvas. Varian dan jumlah tidak bisa diubah di editor — kembali ke Detail kalau mau mengubah. |
| 2.3 | S-CDSN-02 Preview Desain | User | Melihat render desain sedekat mungkin dengan hasil cetak. Hanya dari sini bisa `Tambahkan ke Keranjang`. Ada `Edit Lagi` yang kembali dengan elemen utuh. | Preview gagal: error jelas, minta User memeriksa elemen desainnya lagi. Tidak ada tombol Tambah ke Keranjang di editor. |
| 2.4 | S-CART-01 Keranjang — Produk Custom | User | Item custom masuk ke bagian Produk Custom, dengan preview desain sebagai thumbnail. Checkout terpisah dari Produk Jadi. | Sama seperti Flow 1 langkah 1.3, tapi untuk bagian custom. |
| 2.5 | S-CKOT-01 Checkout | User | Sama seperti Flow 1 langkah 1.4, ditambah badge estimasi SLA. Setelah checkout, pesanan ke `Menunggu Validasi`, bukan langsung `Menunggu Pembayaran`. | Sama seperti Flow 1 langkah 1.4. |
| 2.6 | S-ADM-E-03 Validasi Desain | Admin Ecommerce | Admin melihat antrean validasi (preview, produk, User, waktu submit, hari menunggu, flag `Terlambat Divalidasi` setelah 2 hari kerja). Di detail: viewer desain, tombol Setujui, tombol Minta Revisi dengan catatan revisi wajib, dan riwayat validasi. | — |
| 2.7a | Disetujui | Admin → User | Desain jadi `Disetujui`, pesanan jadi `Menunggu Pembayaran`. User mendapat notifikasi dengan tautan bayar yang berlaku 24 jam. Lanjut ke langkah 2.8. | — |
| 2.7b | Perlu Revisi | Admin → User | Desain jadi `Perlu Revisi`, pesanan jadi `Menunggu Revisi Desain`. Reservasi stok dipertahankan 3 hari kalender per putaran. User mendapat email dan notifikasi in-app dengan tautan revisi yang memuat ulang canvas plus catatan revisi. User kembali ke langkah 2.2 dan mengirim ulang. Tidak ada batas jumlah putaran revisi di SRS — UI harus menampilkan nomor putaran (misal `Revisi ke-2`), jangan mengarang batas putaran. | Lewat 3 hari kalender tanpa pengiriman ulang: Scheduler membatalkan pesanan (UC-57), desain jadi `Kedaluwarsa`. |
| 2.8 | S-ORDR-01 Menunggu Pembayaran | User | Sama seperti Flow 1 langkah 1.5, tapi tautan bayar baru muncul setelah disetujui. | Sama seperti Flow 1 langkah 1.5. |
| 2.9 | S-ORDR-01 Diproses → Sedang Dicetak → Siap Kirim | Admin Ecommerce | Setelah Lunas, Admin memindahkan status `Diproses` → `Sedang Dicetak` → `Siap Kirim`, lalu input nomor resi. Admin boleh edit desain User untuk penyesuaian kecil, hanya sebelum `Sedang Dicetak`. Setiap edit membuat versi desain baru, dicatat di riwayat validasi, dan User diberi notifikasi. | Setelah `Sedang Dicetak`, desain dikunci dan tidak bisa diedit Admin lagi. |
| 2.10 | S-ORDR-01 Dikirim → Selesai | User | Sama seperti Flow 1 langkah 1.7. | Sama seperti Flow 1 langkah 1.7. |

**Catatan Flow 2:** Ini pembeda utama sistem. Jangan menyederhanakan flow ini dengan menghilangkan Preview, Validasi, atau Revisi. Kalau salah satu langkah itu dihilangkan di Figma atau Blade, flow ini tidak lagi memenuhi SRS.

---

## Flow 3 — Admin Ecommerce: validasi, produksi, pengiriman

**Aktor:** Admin Ecommerce
**FR:** FR-CDSN-05, FR-ORDR-03, FR-ORDR-04, FR-PROD-01, FR-PROD-02, FR-PROD-03, FR-CDSN-01, FR-CDSN-07, FR-CKOT-04
**UC:** UC-09, UC-10, UC-11, UC-15, UC-16, UC-21, UC-23, UC-28, UC-37, UC-38, UC-39
**Hasil akhir:** Pesanan bergerak dari antrean sampai `Dikirim`, dengan work order yang bisa diunduh.

```mermaid
flowchart LR
  A[S-ADM-E-01 Dashboard - OPSIONAL] --> B[S-ADM-E-03 Validasi Desain]
  B --> C[S-ADM-E-04 Antrian Pesanan]
  C --> D[S-ADM-E-04 Produksi - Work Order]
  D --> E[S-ADM-E-04 Input Resi]
  E --> F[S-ORDR-01 Dikirim - terlihat User]
```

| Langkah | Layar | Yang terjadi |
|---|---|---|
| 3.1 | S-ADM-E-01 Dashboard (OPSIONAL) | Melihat ringkasan tugas: validasi menunggu, validasi terlambat, permohonan pembatalan, pesanan siap kirim, pesanan lewat SLA. Kartu ringkasan menautkan ke daftar terfilter. Kalau dashboard tidak dibangun, Admin langsung ke halaman utama role-nya. |
| 3.2 | S-ADM-E-03 Validasi Desain | Sama seperti Flow 2 langkah 2.6–2.7. Antrean diurutkan berdasarkan waktu tunggu, yang terlambat ditandai. |
| 3.3 | S-ADM-E-04 Antrian Pesanan | Melihat tabel pesanan dengan filter status, pencarian, dan detail. Aksi hanya sesuai status saat itu. |
| 3.4 | S-ADM-E-04 Produksi & Work Order | Mengunduh Work Order (spesifikasi produk, render desain final, jumlah, tenggat SLA). Memindahkan status produksi maju satu langkah. Produk jadi: `Diproses` → `Siap Kirim`. Produk custom: `Diproses` → `Sedang Dicetak` → `Siap Kirim`. |
| 3.5 | S-ADM-E-04 Input Resi | Untuk `Siap Kirim`, menginput nomor resi dan memindahkan status ke `Dikirim`. User bisa melacak paket dari Detail Pesanan. |
| 3.6 | S-ADM-E-02 Kelola Produk & Template (di luar antrean harian) | Menambah / mengubah produk, varian, kategori, MOQ, template, dan SLA. Produk custom tidak bisa diaktifkan tanpa SLA dan template — UI menunjukkan item mana yang kurang. Mengubah template tidak mengubah desain yang sudah dibuat dengan template lama. |

**Catatan Flow 3:** Admin Ecommerce tidak melihat stok gudang atau PO di flow ini. Kalau Admin Ecommerce membuka URL stok lewat alamat langsung, tampilkan 403.

---

## Flow 4 — Admin SCM: stok, PO, barang masuk

**Aktor:** Admin SCM
**FR:** FR-SCM-01, FR-SCM-02, FR-SCM-03, FR-SCM-04 (OPSIONAL), FR-SCM-05 (OPSIONAL)
**UC:** UC-44, UC-45, UC-46, UC-47, UC-48, UC-49, UC-50, UC-51, UC-52 (OPSIONAL), UC-53 (OPSIONAL)
**Hasil akhir:** Stok fisik bertambah berdasarkan jumlah aktual yang diterima, dan laporan keuangan (OPSIONAL) terhitung dari data aktual.

```mermaid
flowchart LR
  A[S-ADM-S-01 Dashboard - OPSIONAL] --> B[S-ADM-S-02 Stok Gudang]
  B --> C[S-ADM-S-03 Buat PO]
  C --> D[S-ADM-S-03 WhatsApp Manual - OPSIONAL]
  D --> E[S-ADM-S-03 Catat Barang Masuk]
  E --> B
```

| Langkah | Layar | Yang terjadi | Kalau gagal / alternatif |
|---|---|---|---|
| 4.1 | S-ADM-S-01 Dashboard (OPSIONAL) | Melihat ringkasan stok (Aman / Menipis / Habis), daftar varian Menunggu Stok Awal, ringkasan PO, dan ringkasan keuangan. | Kalau dashboard tidak dibangun, Admin langsung ke halaman utama role-nya. |
| 4.2 | S-ADM-S-02 Stok Gudang | Melihat tabel stok per varian: Fisik, Reservasi, Tersedia (dihitung), Minimum, Status. Bisa membuka Kartu Stok per varian untuk melihat histori lengkap. | Varian baru dari Admin Ecommerce mulai dari 0 dan muncul di daftar `Varian Menunggu Stok Awal` dengan tombol `Input Stok Awal`. |
| 4.3 | S-ADM-S-02 Input Stok Awal / Stock Opname | Menginput stok awal varian baru, atau menyesuaikan stok lewat opname: tampilkan stok sistem, input stok aktual fisik, hitung selisih otomatis, isi alasan penyesuaian yang wajib. Selisih dicatat untuk audit. | Alasan kosong: tolak simpan dengan error spesifik. |
| 4.4 | S-ADM-S-02 Atur Stok Minimum | Mengatur reorder point per varian. Saat stok menyentuh minimum, sistem memberi notifikasi stok menipis, dengan pengingat berkala selama belum ada PO aktif untuk varian itu. | — |
| 4.5 | S-ADM-S-03 Buat PO | Membuat PO: pilih distributor, isi item (varian, jumlah, harga), total biaya, catatan. | PO bisa dibatalkan kalau tidak jadi diproses. PO yang dibatalkan tidak menambah stok. |
| 4.6 | S-ADM-S-03 WhatsApp Manual (OPSIONAL, FR-SCM-04) | Membuka tautan WhatsApp manual dengan ringkasan PO yang sudah diisi (nomor PO, item, total, catatan). Setelah Admin mengkonfirmasi pesan sudah dikirim, status PO menjadi `Dikirim`. | Tidak ada WhatsApp API. Distributor tidak punya akses ke sistem. |
| 4.7 | S-ADM-S-03 Catat Barang Masuk | Menginput `Jumlah Aktual Diterima` per SKU. Stok Fisik bertambah berdasarkan jumlah aktual, bukan jumlah yang dipesan. Selisih dicatat kalau ada. | Barang yang datang beda jumlah dengan yang dipesan: tetap catat jumlah aktual, jangan diam-diam memakai jumlah pesanan. |
| 4.8 | S-ADM-S-04 Laporan Keuangan (OPSIONAL) | Melihat rekap pemasukan dari pesanan Lunas, pengeluaran dari PO yang sudah selesai dengan jumlah aktual, laba kotor, dan nilai persediaan per periode. Filter tanggal dan unduh PDF. | Laporan hanya dihitung, bukan tabel. Format ekspor lain adalah usulan, bukan SRS. |

**Catatan Flow 4:** Admin SCM tidak melihat produk, validasi desain, atau pesanan di flow ini. Kalau Admin SCM membuka URL Ecommerce lewat alamat langsung, tampilkan 403.

---

## Flow 5 — Pembatalan (OPSIONAL)

**Aktor:** User, Admin Ecommerce
**FR:** FR-ORDR-02 (OPSIONAL), FR-ORDR-06 (OPSIONAL), FR-PAYM-04 (OPSIONAL, untuk refund)
**UC:** UC-40, UC-41, UC-42, UC-34 (OPSIONAL)
**Hasil akhir:** Pesanan `Dibatalkan`, stok dilepas atau dikembalikan sesuai keputusan, refund diproses kalau disetujui setelah Lunas.

| Langkah | Layar | Yang terjadi |
|---|---|---|
| 5.1 | S-ORDR-01 Detail Pesanan | User menekan `Batalkan Pesanan` (sebelum Lunas) atau `Ajukan Pembatalan` (setelah Lunas). |
| 5.2a | Batal sebelum Lunas | Pesanan langsung jadi `Dibatalkan`, reservasi dilepas, pemakaian voucher dikembalikan. Tidak ada refund karena belum ada pembayaran Lunas. |
| 5.2b | Ajukan setelah Lunas | User mengisi alasan permohonan. Pesanan menampilkan banner `Permohonan pembatalan menunggu persetujuan Admin` dan mengunci aksi yang bertentangan (Bayar, Revisi, Batalkan) sampai Admin memutuskan. Pesanan tetap berjalan sementara itu. |
| 5.3 | S-ADM-E-04 Modal Persetujuan Pembatalan | Admin melihat alasan User, memilih perlakuan stok (dikembalikan kalau barang masih utuh, tidak dikembalikan kalau sudah dicetak atau terpakai), lalu Setujui atau Tolak. Penolakan wajib disertai alasan. |
| 5.4a | Disetujui | Pesanan jadi `Dibatalkan`, stok dicatat di kartu stok sesuai pilihan, refund sebesar nominal yang dibayar diproses (tanpa potongan biaya produksi pada rilis ini). |
| 5.4b | Ditolak | Banner permohonan hilang, alasan Admin ditampilkan, aksi normal untuk status saat itu dikembalikan. |
| 5.5 | Batas | Pesanan yang sudah `Dikirim` atau `Selesai` tidak bisa dibatalkan dan tidak bisa diajukan pembatalan. |

**Catatan Flow 5:** Flow ini OPSIONAL. Jangan membangun flow ini sebelum Flow 1–Flow 4 WAJIB selesai.

---

## Flow 6 — Auth dan profil (pendukung semua flow)

**Aktor:** Guest, User, Admin Ecommerce, Admin SCM
**FR:** FR-AUTH-01, FR-AUTH-02, FR-AUTH-03, FR-AUTH-04, FR-AUTH-06, FR-PROF-01
**UC:** UC-01, UC-02, UC-03, UC-04, UC-05, UC-06, UC-07, UC-08

| Langkah | Layar | Yang terjadi |
|---|---|---|
| 6.1 | S-AUTH-01 Register | Guest mendaftar (nama, email, password minimal 8 karakter, konfirmasi password). Setelah sukses, tampilkan `Cek email Anda` dan kirim email verifikasi. |
| 6.2 | S-AUTH-01 Verifikasi | User mengklik tautan verifikasi (sekali pakai, masa berlaku 24 jam usulan awal). Akun berubah dari Belum Diverifikasi menjadi terverifikasi dan bisa login. |
| 6.3 | S-AUTH-01 Login | User login dan diarahkan ke halaman utama atau kembali ke halaman yang diminta sebelum login. Admin login dan diarahkan ke dashboard sesuai role (atau halaman utama role kalau dashboard tidak dibangun). Pesan error generik untuk semua kegagalan login. |
| 6.4 | S-AUTH-01 Lupa / Reset Password | Meminta reset lewat email dengan pesan generik. Tautan reset berlaku 24 jam dan hanya sekali pakai. |
| 6.5 | S-PROF-01 Profil & Alamat | User mengubah nama, telepon, email (dengan verifikasi ke email baru), password (dengan cek password lama), dan mengelola alamat dengan pencarian lokasi. |

---

## Keterlacakan — flow → FR → Screen

| Flow | FR utama | Screen utama |
|---|---|---|
| Flow 1 — Produk jadi | FR-KTLG-01–03, FR-CART-01–02, FR-CKOT-01, FR-PAYM-01, FR-ORDR-01, FR-ORDR-04 | S-KTLG-01, S-KTLG-02, S-CART-01, S-CKOT-01, S-ORDR-01 |
| Flow 2 — Produk custom | FR-KTLG-02, FR-CDSN-02–06, FR-CART-01, FR-CKOT-01, FR-PAYM-02, FR-ORDR-01, FR-ORDR-03–04 | S-KTLG-02, S-CDSN-01, S-CDSN-02, S-CART-01, S-CKOT-01, S-ADM-E-03, S-ORDR-01 |
| Flow 3 — Admin Ecommerce | FR-CDSN-05, FR-ORDR-03–04, FR-PROD-01–03, FR-CDSN-01, FR-CDSN-07, FR-CKOT-04 | S-ADM-E-01 (OPSIONAL), S-ADM-E-02, S-ADM-E-03, S-ADM-E-04, S-ADM-E-05 |
| Flow 4 — Admin SCM | FR-SCM-01–03, FR-SCM-04–05 (OPSIONAL) | S-ADM-S-01 (OPSIONAL), S-ADM-S-02, S-ADM-S-03, S-ADM-S-04 (OPSIONAL) |
| Flow 5 — Pembatalan | FR-ORDR-02, FR-ORDR-06 (OPSIONAL), FR-PAYM-04 (OPSIONAL) | S-ORDR-01, S-ADM-E-04 |
| Flow 6 — Auth & Profil | FR-AUTH-01–04, FR-AUTH-06, FR-PROF-01 | S-AUTH-01, S-PROF-01 |

Keterlacakan lengkap FR → UC → Screen → Test ada di `TRACEABILITY-MATRIX.md`.
