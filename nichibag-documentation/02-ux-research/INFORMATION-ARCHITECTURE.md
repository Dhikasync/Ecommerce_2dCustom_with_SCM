# INFORMATION-ARCHITECTURE — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/02-ux-research/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** SRS v1.5 Bab 2 Tabel 5, Bab 4, `PROJECT-CONTEXT.md`, `USER-ANALYSIS.md`, `UX-RESEARCH.md`, `USER-FLOW.md`, `TRACEABILITY-MATRIX.md`, `UI-UX-Wireframe-Plan-Nichibag.md`, `Design-System-Quiet-Surprise.md`.

**Catatan:** Dokumen ini adalah arsitektur informasi — struktur navigasi dan susunan halaman yang dilihat pengguna. **Bukan ERD.** ERD 28 tabel ada di system design yang terpisah. Jangan mencampur struktur navigasi dengan struktur database di sini.

**Catatan soal URL:** URL di bawah ini adalah **usulan** untuk Blade, berdasarkan struktur folder di `PROJECT-CONTEXT.md` §6 dan rute yang sudah ada di repo (`GET /products` untuk katalog, `POST /register` untuk registrasi). URL final harus dicek ke `routes/web.php` di repo sebelum dipakai, dan kalau berbeda, perbarui dokumen ini, jangan mengarang rute baru diam-diam.

---

## 1. Prinsip IA

1. **Satu pintu masuk per peran.** Guest / User masuk lewat storefront. Admin Ecommerce dan Admin SCM masuk lewat login yang sama, lalu diarahkan ke halaman utama sesuai role-nya. Tidak ada halaman gabungan untuk dua role admin.
2. **Header dan sidebar konsisten.** User selalu tahu di mana search, keranjang, notifikasi, dan akun berada. Admin selalu tahu di mana menu role-nya berada.
3. **Jangan sembunyikan, tapi jangan tampilkan yang tidak boleh.** Menu yang tidak sesuai role tidak ditampilkan, dan akses langsung lewat URL ditolak 403 di sisi server (NFR-SEC-03).
4. **Dalam 2 klik ke tugas utama.** Katalog ke Detail 1 klik. Detail ke Editor 1 klik. Antrean validasi ke Detail Validasi 1 klik. Stok menipis ke Input Stok Awal 1 klik.
5. **Nama menu Bahasa Indonesia, sesuai istilah SRS.** Jangan memakai istilah Inggris untuk menu utama. Istilah yang dipakai di sini sama dengan istilah di SRS Bab 1 Tabel 1.
6. **Breadcrumbs menunjukkan posisi, bukan sejarah klik.** Breadcrumb mengikuti hirarki halaman, bukan urutan klik pengguna.

---

## 2. Peta situs — storefront (Guest dan User)

```
Beranda (/)
├── Katalog (/products) — S-KTLG-01
│   ├── Detail Produk (/products/{slug}) — S-KTLG-02
│   │   ├── Editor Desain 2D (/products/{slug}/customize) — S-CDSN-01 [User, login wajib]
│   │   │   └── Preview Desain (/products/{slug}/customize/preview) — S-CDSN-02 [User]
│   │   └── (Produk jadi: Tambah ke Keranjang → S-CART-01)
│   ├── Cari (?q=…) — S-KTLG-01
│   └── Filter: Kategori / Jenis (Jadi / Custom) / Urutkan Harga — S-KTLG-01
├── Keranjang (/cart) — S-CART-01 [User, login wajib]
│   ├── Checkout Produk Jadi (/checkout/jadi) — S-CKOT-01 [User]
│   └── Checkout Produk Custom (/checkout/custom) — S-CKOT-01 [User]
├── Pesanan Saya (/orders) — S-ORDR-01 [User]
│   └── Detail Pesanan (/orders/{id}) — S-ORDR-01 [User]
│       ├── Bayar (Midtrans Snap, pop-up, bukan halaman) — S-ORDR-01
│       ├── Revisi Desain (/orders/{id}/revise → Editor) — S-CDSN-01 [User, kalau Perlu Revisi]
│       └── Lacak Resi (tautan / data dari API kurir) — S-ORDR-01
├── Profil & Alamat Saya (/profile) — S-PROF-01 [User]
│   ├── Profil Saya (/profile) — S-PROF-01
│   ├── Daftar Alamat (/profile/addresses) — S-PROF-01
│   ├── Pesanan Saya (/orders) — S-ORDR-01
│   └── Riwayat Pembayaran (/profile/payments) — S-ORDR-01 [OPSIONAL, FR-PAYM-04]
├── Kustom (tautan ke Katalog dengan filter Produk Custom) — S-KTLG-01
├── Tentang (halaman statis toko, kalau ada — bukan FR, jangan diutamakan)
├── Bantuan (halaman statis, kalau ada — bukan FR, jangan diutamakan)
└── Auth (/login, /register, /forgot-password, /reset-password, /email/verify) — S-AUTH-01
    ├── Login (/login) — S-AUTH-01
    ├── Daftar (/register) — S-AUTH-01
    ├── Cek Email Anda (/email/verify) — S-AUTH-01
    └── Lupa / Reset Password (/forgot-password, /reset-password) — S-AUTH-01
```

**Catatan peta storefront:**
- `Kustom` di navigasi bukan halaman terpisah. Itu tautan ke Katalog dengan filter `Produk Custom` yang sudah aktif.
- `Tentang` dan `Bantuan` bukan FR di SRS. Kalau dibuat, itu halaman statis dengan prioritas paling rendah, dan tidak boleh menunda layar WAJIB.
- Draft Desain (HF13) sekarang punya tempat: `/profile/drafts`, layar S-CDSN-03. Diputuskan 14 Des 2026 (lihat §6).
- Tidak ada `/dashboard` untuk User. User yang membuka URL dashboard diarahkan ke halaman utama storefront atau ditolak, sesuai FR-AUTH-01 #7.

### Header storefront — sama di semua halaman

**Desktop (72 px, sticky, latar Ivory `#FFF9F5`, garis bawah gold 1 px):**
- Kiri: wordmark Nichibag.id (Fraunces 28 px, Maroon).
- Tengah: navigasi Beranda, Katalog, Kustom, Tentang, Bantuan.
- Kanan: search (pill input, bukan bar penuh), akun, keranjang dengan badge jumlah item, notifikasi dengan badge jumlah belum dibaca.
- Di atas header: announcement bar Deep Maroon `#3B0A16`, satu pesan singkat, misal `Gratis ongkir untuk pembelian pertama`. Announcement bar ikut scroll ke atas, hanya header utama yang sticky.

**Mobile (64 px, sticky):**
- Kiri: wordmark. Kanan: ikon search, keranjang, hamburger.
- Navigasi masuk ke drawer, bukan baris tab kedua.
- CTA di Detail Produk menjadi sticky bar di bawah (64 px, harga + tombol utama).

**Footer storefront — Deep Maroon, 4 kolom desktop, 1 kolom mobile:**
- Brand + cerita singkat, Belanja, Bantuan, Kontak.
- Baris partner pembayaran dan pengiriman yang tenang, satu baris, bukan dinding logo.

### Breadcrumb storefront

- `Beranda / Katalog / [Nama Produk]` untuk Detail Produk.
- `Beranda / Keranjang / Checkout` untuk Checkout.
- `Beranda / Pesanan Saya / Detail Pesanan #NB-…` untuk Detail Pesanan.
- Breadcrumb tidak dipakai di Editor Desain 2D — di sana yang dipakai adalah top bar editor dengan tautan Kembali, judul produk dan varian, dan tombol Simpan sebagai Draft + Preview Desain.

---

## 3. Peta situs — Admin Ecommerce

```
Halaman Utama Admin Ecommerce (/admin/ecommerce) — S-ADM-E-01 kalau dashboard dibangun, kalau tidak halaman ini
├── Dashboard (/admin/ecommerce/dashboard) — S-ADM-E-01 [OPSIONAL, FR-DASH-01]
├── Produk & Kategori (/admin/ecommerce/products) — S-ADM-E-02
│   ├── Tambah / Ubah Produk (/admin/ecommerce/products/create, /edit) — S-ADM-E-02
│   ├── Kelola Kategori (modal di halaman produk) — S-ADM-E-02
│   └── Kelola Varian & MOQ (di dalam form produk) — S-ADM-E-02
├── Template Desain (/admin/ecommerce/templates) — S-ADM-E-02
│   └── Tambah / Ubah Template — S-ADM-E-02
├── Validasi Desain (/admin/ecommerce/validations) — S-ADM-E-03
│   └── Detail Validasi (/admin/ecommerce/validations/{id}) — S-ADM-E-03
│       └── Buka & Edit di Editor 2D — S-CDSN-01 [hanya sebelum Sedang Dicetak]
├── Antrian Pesanan & Produksi (/admin/ecommerce/orders) — S-ADM-E-04
│   └── Detail Pesanan Admin (/admin/ecommerce/orders/{id}) — S-ADM-E-04
│       ├── Unduh Work Order — S-ADM-E-04
│       ├── Ubah Status Produksi — S-ADM-E-04
│       └── Input Nomor Resi (modal) — S-ADM-E-04
├── Permohonan Pembatalan (/admin/ecommerce/cancellations) — S-ADM-E-04 [OPSIONAL, FR-ORDR-06]
│   └── Detail Permohonan (modal persetujuan) — S-ADM-E-04 [OPSIONAL]
├── Kurir & Ongkir (/admin/ecommerce/shipping) — S-ADM-E-05
└── Voucher (/admin/ecommerce/vouchers) — S-ADM-E-05 [OPSIONAL, FR-CKOT-03]
```

**Sidebar Admin Ecommerce — rail 72 px, Deep Maroon, kiri (keputusan 14 Des 2026):**
Dashboard, Produk & Kategori, Template Desain, Validasi Desain (badge jumlah menunggu), Antrian Pesanan & Produksi, Permohonan Pembatalan (badge jumlah menunggu, OPSIONAL), Kurir & Ongkir, Voucher (OPSIONAL) — **8 ikon Lucide**. Label tiap menu muncul sebagai tooltip saat ikon di-hover, dan diperlihatkan penuh di frame state "menu terbuka". Item aktif ditandai tile Maroon + bilah Gold. Avatar dan `Keluar` di bawah.

**Deviasi dari rencana awal:** semula sidebar ditulis 240 px berisi teks menu. Yang dibangun rail 72 px, karena frame admin TABLET hanya 768 px dan tabel di dalamnya butuh 696 px. Teks menu dipindah ke tooltip + satu frame state "menu terbuka", bukan dihapus. Disetujui ANDHIKA 14 Des 2026.

**Yang tidak ada di sidebar ini:**
Stok Gudang, Purchase Order, Data Distributor, Laporan Keuangan — itu menu Admin SCM, bukan Admin Ecommerce.
Kelola Akun Admin, Super Admin — tidak ada di sistem.

---

## 4. Peta situs — Admin SCM

```
Halaman Utama Admin SCM (/admin/scm) — S-ADM-S-01 kalau dashboard dibangun, kalau tidak halaman ini
├── Dashboard SCM (/admin/scm/dashboard) — S-ADM-S-01 [OPSIONAL, FR-DASH-02]
├── Stok Gudang & Kartu Stok (/admin/scm/stock) — S-ADM-S-02
│   ├── Input Stok Awal (/admin/scm/stock/{sku}/initial) — S-ADM-S-02
│   ├── Stock Opname (modal) — S-ADM-S-02
│   ├── Kartu Stok (/admin/scm/stock/{sku}/card) — S-ADM-S-02
│   └── Atur Min. Stok (di dalam tabel stok / modal) — S-ADM-S-02
├── Purchase Order (PO) (/admin/scm/purchase-orders) — S-ADM-S-03
│   ├── Buat PO (/admin/scm/purchase-orders/create) — S-ADM-S-03
│   ├── Detail PO (/admin/scm/purchase-orders/{id}) — S-ADM-S-03
│   │   ├── Kirim Ringkasan via WhatsApp (modal) — S-ADM-S-03 [OPSIONAL, FR-SCM-04]
│   │   └── Catat Barang Masuk — S-ADM-S-03
│   └── Batalkan PO — S-ADM-S-03
├── Data Distributor (/admin/scm/distributors) — S-ADM-S-03
└── Laporan Keuangan (/admin/scm/financial-report) — S-ADM-S-04 [OPSIONAL, FR-SCM-05]
```

**Sidebar Admin SCM — rail 72 px, Deep Maroon, kiri (keputusan 14 Des 2026):**
Dashboard SCM, Stok Gudang & Kartu Stok, Purchase Order (PO), Data Distributor, Laporan Keuangan (OPSIONAL) — **5 ikon Lucide**, label sebagai tooltip saat hover dan diperlihatkan penuh di frame state "menu terbuka". Item aktif ditandai tile Maroon + bilah Gold. Avatar dan `Keluar` di bawah.

**Deviasi yang sama** dengan Admin Ecommerce: rail 72 px, bukan 240 px bernama, karena frame TABLET 768 px dan tabel butuh 696 px. Disetujui ANDHIKA 14 Des 2026.

**Yang tidak ada di sidebar ini:**
Produk & Kategori, Template Desain, Validasi Desain, Antrian Pesanan, Kurir & Ongkir, Voucher — itu menu Admin Ecommerce, bukan Admin SCM.
Kelola Akun Admin, Super Admin — tidak ada di sistem.

---

## 5. Aturan navigasi lintas peran

| Situasi | Yang terjadi |
|---|---|
| Guest membuka `/cart`, `/checkout`, `/orders`, `/profile`, atau Editor | Diarahkan ke `/login` dengan return URL ke halaman yang diminta. Setelah login berhasil, kembali ke halaman itu dengan pilihan yang sudah dibuat (produk, varian, jumlah, template) tetap terjaga. |
| User membuka `/admin/*` | Ditolak 403, dengan tombol kembali ke halaman utama storefront. |
| Admin Ecommerce membuka `/admin/scm/*` | Ditolak 403, dengan tombol kembali ke halaman utama Admin Ecommerce. |
| Admin SCM membuka `/admin/ecommerce/*` | Ditolak 403, dengan tombol kembali ke halaman utama Admin SCM. |
| Admin membuka URL dashboard tapi dashboard tidak dibangun | Login tetap berhasil, diarahkan ke halaman utama sesuai role-nya, tanpa kartu ringkasan. |
| Sesi berakhir (Admin 24 jam tanpa aktivitas) | Diarahkan ke Login dengan pesan `Sesi Anda telah berakhir, silakan login kembali` dan, kalau aman, return URL ke halaman sebelumnya. |
| Notifikasi diklik | Membuka layar detail yang tepat: Detail Pesanan, Detail Validasi, Detail Stok, atau Detail PO. Notifikasi tanpa layar tujuan bukan navigasi yang lengkap. |

---

## 6. Gap IA yang masih terbuka

1. ~~**Daftar Draft Desain (HF13) belum punya tempat.**~~ **Tertutup 14 Des 2026:** daftar draft desain jadi layar S-CDSN-03 di Profil User, rute `/profile/drafts`. Draft milik akun, bukan milik produk.
2. **Pemetaan HF1–HF12 ke URL belum diverifikasi.** Peta di §2–§4 memakai ID `S-…` dari `TRACEABILITY-MATRIX.md`. Pemetaan ke nomor HF Figma dan ke rute `routes/web.php` yang sebenarnya di repo belum dicek langsung.
3. **Halaman statis Tentang dan Bantuan belum diputuskan.** Keduanya bukan FR. Kalau tetap dibuat, isinya harus ditulis pemilik toko, bukan dikarang.
4. **Pencarian di admin belum diputuskan detailnya.** Tabel admin di SRS menyebut filter dan pencarian, tapi field pencarian mana yang bisa dicari (nama produk, nomor pesanan, kode SKU, nama distributor) perlu dipastikan per tabel di `SCREEN-SPECIFICATION.md` (rencana).

---

## 7. Keterlacakan — IA → Screen → FR

| Area IA | Screen | FR utama |
|---|---|---|
| Storefront — Beranda, Katalog, Detail | S-KTLG-01, S-KTLG-02 | FR-KTLG-01–03 |
| Storefront — Editor, Preview | S-CDSN-01, S-CDSN-02 | FR-CDSN-02–04 |
| Storefront — Keranjang, Checkout | S-CART-01, S-CKOT-01 | FR-CART-01–02, FR-CKOT-01, FR-CKOT-02 (OPSIONAL) |
| Storefront — Pesanan, Profil | S-ORDR-01, S-PROF-01 | FR-ORDR-01, FR-PROF-01, FR-PAYM-01–02, FR-PAYM-04 (OPSIONAL) |
| Storefront — Auth | S-AUTH-01 | FR-AUTH-01–04, FR-AUTH-06 |
| Admin Ecommerce — Produk, Template, Validasi, Pesanan, Kurir | S-ADM-E-02, S-ADM-E-03, S-ADM-E-04, S-ADM-E-05 | FR-PROD-01–03, FR-CDSN-01, FR-CDSN-05, FR-CDSN-07, FR-ORDR-03–04, FR-CKOT-04 |
| Admin Ecommerce — Dashboard, Voucher, Pembatalan | S-ADM-E-01, S-ADM-E-05, S-ADM-E-04 | FR-DASH-01, FR-CKOT-03, FR-ORDR-06 (semua OPSIONAL) |
| Admin SCM — Stok, PO, Distributor, Laporan | S-ADM-S-02, S-ADM-S-03, S-ADM-S-04 | FR-SCM-01–03, FR-SCM-04–05 (OPSIONAL) |
| Admin SCM — Dashboard | S-ADM-S-01 | FR-DASH-02 (OPSIONAL) |

Keterlacakan lengkap ada di `TRACEABILITY-MATRIX.md`.
