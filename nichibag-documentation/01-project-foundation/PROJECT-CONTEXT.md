# PROJECT-CONTEXT — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/01-project-foundation/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Tujuan folder ini:** Dokumentasi UI/UX untuk coding Blade / OpenCode dan gambar Figma. Bukan naskah thesis, bukan system design.

**Sumber kebenaran (berurutan, yang atas menang kalau ada konflik):**
1. SRS v1.5 — `nichibag-docs-v15/references/srs.md` (42 FR, UC-01–UC-57)
2. User Story v1.1.4 — acceptance criteria dan alur bisnis
3. Dokumen ini dan file lain di `nichibag-documentation/` — turunan dari SRS, bukan sumber baru
4. `UI-UX-Wireframe-Plan-Nichibag.md` dan `Design-System-Quiet-Surprise.md` (28 Okt 2026) — rencana layar dan token awal
5. `nichibag_ui_design_system_figma_make_prompts.md` — draft prompt Figma Make, sudah ditelaah 8 Des 2026, **bukan** sumber token. Lihat §9 soal konflik yang sudah diputuskan.

**Aturan utama:** Jangan mengarang tabel, field, status, atau aturan dari contoh atau proyek lain. Kalau aturannya tidak ada di SRS / User Story, tanya dulu. Jangan menyajikan set parsial sebagai lengkap.

---

## 1. Proyek ini apa

**Nama:** Rancang Bangun Sistem Marketplace Berbasis Web dengan Integrasi Manajemen Rantai Pasok dan Kustomisasi Produk 2D — Studi Kasus Toko Nichibag.

**Toko:** Toko Nichibag (Nichibag.id), pemilik usaha Filipo Exel Deagi.
Alamat: Jl. Gadel Sari Madya II No. 45, Gadel, Kec. Tandes, Surabaya, Jawa Timur 60216.

**Jenis sistem:** Marketplace satu penjual (single-seller), bukan marketplace multi-seller. Toko menjual:
- **Produk jadi** — paper bag, pouch, box kemasan, dan kemasan hadiah lain yang dibeli langsung.
- **Produk custom** — produk yang sama jenisnya, tapi User mendesain sendiri di editor 2D sebelum dibayar dan dicetak.

**Pembeda utama:** Kustomisasi desain 2D (Konva.js) + validasi desain oleh Admin Ecommerce sebelum pembayaran, terintegrasi dengan stok gudang dan Purchase Order (SCM) dalam satu sistem.

**Bahasa dokumen dan UI:** Bahasa Indonesia. Nama field bisnis tetap Bahasa Indonesia. Foreign key ikut konvensi Laravel: model singular Bahasa Inggris + `_id` (misal `category_id`, `product_id`, `variant_id`, `user_id`).

---

## 2. Aktor

| Aktor | Siapa | Yang dilakukan di UI |
|---|---|---|
| Guest | Pengunjung belum login | Jelajah katalog, lihat detail produk, cari dan filter. Tidak bisa keranjang, checkout, atau pesan. |
| User | Pelanggan terdaftar, email terverifikasi | Desain custom, keranjang, checkout, bayar, lacak pesanan, kelola profil dan alamat, ajukan pembatalan, beri ulasan (OPSIONAL). |
| Admin Ecommerce | Admin penjualan | Kelola produk, kategori, varian, MOQ, template desain, SLA, voucher (OPSIONAL), kurir dan alamat asal, validasi desain, antrian pesanan, produksi, work order, nomor resi, keputusan pembatalan. |
| Admin SCM | Admin rantai pasok | Kelola stok gudang, stok minimum, Purchase Order, barang masuk, data distributor, laporan keuangan sederhana (OPSIONAL). |
| Midtrans | Sistem eksternal | Payment gateway. Satu-satunya cara bayar. |
| RajaOngkir | Sistem eksternal | Lokasi dan tarif ongkir, pelacakan. |
| Layanan Email (SMTP) | Sistem eksternal | Verifikasi email, reset password, notifikasi. |
| Scheduler | Sistem internal | Pembatalan pembayaran kedaluwarsa, masa revisi berakhir, eskalasi validasi, konfirmasi otomatis, pengingat stok. |

**Pemisahan role itu keras, bukan cuma sembunyikan menu:**
- Admin Ecommerce tidak melihat menu stok gudang / PO. Admin SCM tidak melihat menu produk / validasi desain / pesanan.
- Akses langsung lewat URL ke halaman role lain ditolak (FR-AUTH-01 #7), tampilkan halaman 403 dengan tombol kembali ke halaman utama role-nya.
- User tidak pernah melihat dashboard. Dashboard hanya untuk Admin Ecommerce dan Admin SCM, terpisah.
- Tidak ada Super Admin. Tidak ada Kelola Akun Admin di dalam aplikasi. Akun Admin ditetapkan saat penyiapan sistem, di luar aplikasi (FR-AUTH-05 sudah dihapus di SRS).

---

## 3. Ruang lingkup — 42 FR

Total 42 kebutuhan fungsional di SRS v1.5: **31 WAJIB, 10 OPSIONAL, dan FR-SYS-01 yang dipecah per skenario (3 WAJIB, 5 OPSIONAL).**

| Modul | FR | Prioritas |
|---|---|---|
| AUTH | FR-AUTH-01 Login Admin, FR-AUTH-02 Registrasi User, FR-AUTH-03 Login User, FR-AUTH-04 Lupa/Reset Password, FR-AUTH-06 Verifikasi Email | 5 WAJIB. **Tidak ada FR-AUTH-05** — sudah dihapus. |
| PROF | FR-PROF-01 Kelola Profil | 1 WAJIB |
| PROD | FR-PROD-01 Kelola Produk, FR-PROD-02 Kelola Kategori, FR-PROD-03 MOQ per Varian | 3 WAJIB |
| KTLG | FR-KTLG-01 Lihat Katalog, FR-KTLG-02 Lihat Detail Produk, FR-KTLG-03 Filter Produk | 3 WAJIB |
| CDSN | FR-CDSN-01 Kelola Template Desain, FR-CDSN-02 Kustomisasi Desain, FR-CDSN-03 Upload Desain, FR-CDSN-04 Preview Desain, FR-CDSN-05 Validasi Desain Custom, FR-CDSN-06 Estimasi SLA, FR-CDSN-07 Kelola SLA | 7 WAJIB |
| CART / CKOT | FR-CART-01 Kelola Keranjang, FR-CART-02 Ringkasan dan Validasi Keranjang, FR-CKOT-01 Proses Checkout, FR-CKOT-04 Kelola Kurir dan Pengaturan Ongkir | 4 WAJIB |
| CART / CKOT (OPSIONAL) | FR-CKOT-02 Kupon/Voucher Diskon, FR-CKOT-03 Kelola Voucher | 2 OPSIONAL |
| PAYM | FR-PAYM-01 Pembayaran Pesanan Produk Jadi, FR-PAYM-02 Pembayaran Pesanan Custom Setelah Validasi | 2 WAJIB. **Tidak ada FR-PAYM-03** — transfer manual sudah dihapus. |
| PAYM (OPSIONAL) | FR-PAYM-04 Riwayat dan Refund Pembayaran | 1 OPSIONAL |
| ORDR | FR-ORDR-01 Lacak Status Pesanan (User), FR-ORDR-03 Pesanan Masuk dan Produksi (Admin), FR-ORDR-04 Pengiriman Pesanan | 3 WAJIB |
| ORDR (OPSIONAL) | FR-ORDR-02 Pembatalan Pesanan, FR-ORDR-05 Ulasan Produk, FR-ORDR-06 Persetujuan Pembatalan Pesanan | 3 OPSIONAL |
| SCM | FR-SCM-01 Stok Gudang Terintegrasi Etalase, FR-SCM-02 Notifikasi Stok Menipis, FR-SCM-03 Restock Barang (Purchase Order) | 3 WAJIB |
| SCM (OPSIONAL) | FR-SCM-04 Komunikasi Distributor via WhatsApp, FR-SCM-05 Laporan Keuangan Sederhana | 2 OPSIONAL |
| DASH (OPSIONAL) | FR-DASH-01 Dashboard Admin Ecommerce, FR-DASH-02 Dashboard Admin SCM | 2 OPSIONAL |
| SYS | FR-SYS-01 Proses Otomatis Berbasis Waktu | 1 FR, 3 skenario WAJIB / 5 OPSIONAL |

**Urutan bangun:** WAJIB dulu, OPSIONAL belakangan. Voucher, ulasan, pembatalan, refund, dashboard, dan laporan keuangan tidak boleh menunda jalur inti. Kalau dashboard tidak dibangun, login Admin tetap berhasil dan Admin diarahkan ke halaman utama sesuai role-nya, tanpa kartu ringkasan.

---

## 4. Di luar ruang lingkup

Jangan dibuat di Figma maupun Blade, walaupun terlihat umum di marketplace lain:

- Pembayaran transfer manual, upload bukti transfer, verifikasi pembayaran manual, status `Menunggu Verifikasi`.
- Super Admin, Kelola Akun Admin di dalam aplikasi.
- Dashboard untuk User.
- Sinkronisasi stok dan pesanan dengan Shopee, Tokopedia, TikTok Shop, Lazada.
- Akuntansi penuh / ERP, pelacakan pengiriman buatan sendiri, WhatsApp otomatis, akses sistem bagi distributor, pengembalian barang setelah Dikirim.
- Wishlist. Tidak ada di SRS.

---

## 5. Aturan bisnis yang tidak boleh dilanggar di UI

Ini guardrail untuk Figma Make dan OpenCode. Detail lengkap ada di SRS Bab 4 dan Lampiran A.

### 5.1 Status — tiga domain terpisah

Detail pesanan wajib menampilkan **3 badge terpisah**, jangan pernah digabung jadi 1 badge:

- **Status Pesanan:** `Menunggu Validasi` | `Menunggu Revisi Desain` | `Menunggu Pembayaran` | `Diproses` | `Sedang Dicetak` | `Siap Kirim` | `Dikirim` | `Selesai` | `Dibatalkan`
- **Status Pembayaran:** `Belum Dibayar` | `Lunas` | `Gagal` | `Kedaluwarsa` | `Dikembalikan`
- **Status Desain:** `Tidak Ada` | `Menunggu Validasi` | `Perlu Revisi` | `Disetujui` | `Kedaluwarsa`
- **Status Permohonan Pembatalan (kalau ada):** `Menunggu Persetujuan` | `Disetujui` | `Ditolak`

Status tidak pernah ditunjukkan dengan warna saja. Selalu ikon + label tertulis. Matriks aksi per status ada di `UI-UX-Wireframe-Plan-Nichibag.md` bagian Status Matrix, dan akan dipindah ke `SCREEN-SPECIFICATION.md`.

### 5.2 Keranjang dan checkout terpisah

- Keranjang dibagi dua bagian yang jelas: **Produk Jadi** dan **Produk Custom**. Masing-masing checkout sendiri. Jangan digabung dalam satu checkout.
- Stok direservasi saat checkout, bukan saat produk dimasukkan ke keranjang.

### 5.3 Custom — alur wajib

- Di Detail Produk Custom, tombol utama adalah **“Kustomisasi Desain”**, bukan tambah keranjang. Varian dan jumlah dipilih dulu di Detail.
- Di Editor 2D, **tidak boleh** ada tombol “Tambah ke Keranjang”. Satu-satunya jalan adalah: **Preview Desain → “Tambahkan ke Keranjang”** dari layar Preview.
- Desain yang belum `Disetujui` tidak bisa lanjut ke pembayaran atau produksi.
- Admin boleh edit desain User untuk penyesuaian kecil, hanya sebelum `Sedang Dicetak`. Setiap edit membuat versi desain baru, dicatat di riwayat validasi, dan User diberi notifikasi.

### 5.4 Stok — per varian / SKU

- Satuan stok adalah varian (SKU), bukan produk. Produk custom memakai varian dasar (blanko) sebagai satuan stok, seperti varian lain.
- Tiga angka per varian: **Stok Fisik**, **Stok Direservasi**, **Stok Tersedia = Fisik − Direservasi** (dihitung, tidak pernah disimpan).
- Checkout mereservasi stok (Tersedia turun, Fisik tetap). Lunas menurunkan Fisik secara permanen. Batal sebelum Lunas melepas reservasi.
- Hanya Admin SCM yang menginput atau mengubah angka stok: stok awal, stock opname, stok minimum. Varian baru dari Admin Ecommerce mulai dari 0 dan memberi notifikasi ke Admin SCM.
- Reservasi dan pengurangan stok bersifat atomik, tidak boleh menghasilkan stok negatif (NFR-PRF-05, WAJIB).

### 5.5 Pembayaran, alamat, dan kurir

- Pembayaran 100% via Midtrans (Snap). Tidak ada transfer manual.
- Produk jadi dibayar langsung setelah checkout. Produk custom dibayar hanya setelah desain `Disetujui`, lewat tautan pembayaran yang berlaku 24 jam.
- Alamat tidak pernah diketik bebas. Lokasi (kecamatan / kelurahan) dipilih dari hasil pencarian autocomplete dengan label lengkap, misal `AIRLANGGA, GUBENG, SURABAYA, JAWA TIMUR, 60286`, karena kode lokasi dipakai menghitung ongkir.
- Kalau API kurir tidak bisa dihubungi saat checkout, pesanan tidak bisa dibuat sampai tarif tersedia. Tampilkan sebagai pesan blokir, bukan ongkir nol diam-diam.
- Minimal satu layanan kurir harus tetap aktif (FR-CKOT-04).

### 5.6 Batas waktu — semua dalam WIB

- Batas bayar: **24 jam**.
- Revisi desain: **3 hari kalender per putaran**. Lewat batas, pesanan dibatalkan otomatis. Tidak ada batas jumlah putaran revisi di SRS, jadi UI harus menampilkan nomor putaran (misal `Revisi ke-2`), jangan mengarang batas putaran.
- Eskalasi validasi: Admin terlambat divalidasi setelah **2 hari kerja**.
- Konfirmasi otomatis: **3 hari kalender setelah Dikirim**.
- Sesi Admin berakhir setelah **24 jam tanpa aktivitas**.
- Tautan reset password: 24 jam, sekali pakai. Tautan pembayaran custom: 24 jam. Tautan verifikasi email: 24 jam adalah **usulan awal** (FR-AUTH-06 belum menetapkan masa berlaku, perlu konfirmasi pemilik produk).

### 5.7 MOQ dan SLA

- MOQ ditetapkan per varian. Kalau jumlah di bawah MOQ, sistem menolak dan menampilkan `Minimal pemesanan untuk varian ini adalah X pcs`, serta menyesuaikan jumlah menjadi MOQ.
- SLA produksi (hari kerja, minimal 1) ditetapkan Admin Ecommerce per produk custom. User melihat estimasi waktu produksi saat memesan produk custom.

### 5.8 Purchase Order dan distributor

- Admin SCM membuat PO saat stok menipis, mencatat barang masuk berdasarkan **jumlah aktual yang diterima**, bukan jumlah yang dipesan, dan bisa membatalkan PO yang tidak jadi diproses.
- Komunikasi distributor hanya lewat tombol tautan WhatsApp manual dengan ringkasan PO yang sudah diisi. Status PO menjadi `Dikirim` setelah Admin SCM mengkonfirmasi pesan sudah dikirim. Tidak ada WhatsApp API, tidak ada akses sistem bagi distributor.
- Laporan keuangan (OPSIONAL, FR-SCM-05) hanya laporan yang dihitung dari pesanan Lunas dan PO yang sudah selesai dengan jumlah aktual. Bukan tabel, bukan akuntansi penuh.

---

## 6. Stack teknis

| Lapisan | Keputusan |
|---|---|
| Framework | Laravel 13, PHP 8.5 |
| View | Laravel Blade + Tailwind CSS |
| Editor 2D | Konva.js di browser |
| Database | PostgreSQL 18, database `nichibag_db` |
| Pembayaran | Midtrans (Sandbox saat pengembangan) |
| Ongkir dan lokasi | RajaOngkir |
| Email | SMTP |
| Scheduler | Laravel Task Scheduling |
| Auth | Manual, tanpa Breeze / Fortify / Jetstream. Register / login ditulis tangan. Role saat register selalu `user`. Password dilewatkan plain supaya model `hashed` cast yang meng-hash. |
| Figma | Figma Make untuk generate frame, Figma Design untuk kanvas. Figma MCP Server lokal `http://127.0.0.1:3845/mcp` (Dev Mode). |
| Pengujian | PHPUnit, GitHub Actions (Pint + PHPUnit di PostgreSQL). Merge ke `main` hanya saat CI hijau. |

### Struktur Blade yang dipakai OpenCode

```
resources/views/layouts/storefront.blade.php        # Guest & User
resources/views/layouts/admin-ecommerce.blade.php   # Admin Ecommerce
resources/views/layouts/admin-scm.blade.php         # Admin SCM
resources/views/storefront/...                      # Katalog, Detail, Editor Konva.js, Split Cart, Checkout, Pesanan
resources/views/admin/ecommerce/...                # Produk, Template, Validasi, Pesanan, Kurir, Voucher (OPSIONAL)
resources/views/admin/scm/...                       # Stok, PO, Distributor, Laporan Keuangan (OPSIONAL)
```

---

## 7. Layar — ringkasan

12 layar utama + auth dan profil. Rincian per layar ada di `UI-UX-Wireframe-Plan-Nichibag.md` dan akan dipindah ke `03-ui-design/SCREEN-SPECIFICATION.md`. Figma saat ini HF1–HF12, HF13 Draft Desain masih hilang.

**Storefront (Guest / User):** Katalog, Detail Produk, Editor Desain 2D, Keranjang dan Checkout, Status dan Riwayat Pesanan.
**Admin Ecommerce:** Kelola Produk dan Template, Validasi Desain dan Work Order, Manajemen Pesanan Admin.
**Admin SCM:** Manajemen Persediaan, Purchase Order dan Distributor.
**Kedua Admin (OPSIONAL):** Dashboard dan Laporan.
**Auth dan profil:** Login, Register, Forgot / Reset Password, Profil dan Alamat.

Pembayaran bukan layar terpisah. Pembayaran adalah pop-up Midtrans Snap + status di dalam Detail Pesanan.

---

## 8. Urutan bangun (bukan urutan alur)

Alur di atas adalah perjalanan User. Urutan bangun beda, karena Flow 1 tidak bisa dites ujung ke ujung tanpa produk, varian, stok, dan admin yang bisa menginput resi.

0. Seed data dan potongan admin minimal untuk testing: seeder kategori, produk, varian, stok; Kelola Produk minimal (buat produk dan varian); Persediaan minimal (input stok awal); Manajemen Pesanan minimal (pindah status produksi dan input resi).
1. Storefront: Katalog, Detail, Keranjang, Checkout, status pembayaran Midtrans, Status Pesanan.
2. Custom: Editor Desain 2D, Preview dengan satu jalan Add to Cart, Validasi Desain, Work Order.
3. Admin penuh: Kelola Produk dan Template, Manajemen Pesanan, Manajemen Persediaan, Purchase Order.
4. Terakhir: voucher, ulasan, pembatalan dan refund, dashboard, laporan keuangan.

Setiap layar selesai kalau acceptance criteria User Story-nya lolos, bukan kalau tampilannya terlihat selesai.

---

## 9. Identitas visual — keputusan yang sudah dikunci 8 Des 2026

**Keputusan:** Quiet Surprise Maroon + Fraunces, dengan Plus Jakarta Sans sebagai font body.

Artinya: palet dan mood dari `Design-System-Quiet-Surprise.md` (28 Okt 2026) yang dipakai. Font body DM Sans diganti Plus Jakarta Sans. Font heading tetap Fraunces. Caveat tetap hanya untuk aksen gift-tag, maksimal 1–2 per layar.

**Yang TIDAK dipakai:** palet Crimson `#B91C1C`, Ivory `#FAF3E8`, dan font Inter dari draft `nichibag_ui_design_system_figma_make_prompts.md`. File itu tetap berguna untuk prompt per layar dan guardrails-nya, tapi token warnanya sudah diganti dengan token di bawah ini. Jangan mencampur kedua palet.

### Token warna — satu nilai pasti per token

| Token | HEX | Pakai untuk |
|---|---|---|
| Primary Maroon | `#7B1C2E` | Tombol utama, link, active state, aksen heading, focus ring |
| Maroon Hover | `#94283D` | Hover tombol utama dan link |
| Deep Maroon | `#3B0A16` | Sidebar admin, footer, announcement bar, permukaan gelap |
| Dusty Rose | `#C77D8A` | Aksen lembut, badge sekunder, dekorasi. Jangan untuk teks kecil. |
| Blush | `#F7E3E5` | Latar section, selected state, kartu lembut |
| Blush Light | `#FCF1F2` | Hover, header tabel, section sangat lembut |
| Background Ivory | `#FFF9F5` | Latar halaman |
| Surface White | `#FFFFFF` | Kartu, modal, input, tabel |
| Border | `#EADFDB` | Border kartu, input, divider |
| Accent Champagne Gold | `#C8A36A` | Dekorasi saja: ribbon, hairline, foil, seal. Jangan untuk teks. |
| Text | `#4A2F35` | Heading dan body |
| Muted Text | `#8A7075` | Teks sekunder, caption, placeholder (dengan label, bukan pengganti label) |
| Success Sage | `#5F8A6E` | Status sukses, selalu dengan ikon + label |
| Warning Amber | `#C98A1B` | Status peringatan, selalu dengan ikon + label |
| Danger Crimson | `#B42318` | Status bahaya / error, selalu dengan ikon + label |
| Info Dusty Blue | `#5B7FA3` | Status info, selalu dengan ikon + label |

**Aturan warna:** Status tidak pernah warna saja. Gold dan Dusty Rose tidak pernah untuk teks kecil karena gagal WCAG AA. Perbandingan warna 60% ivory / putih, 30% maroon + blush, 10% gold / rose.

### Tipografi — keputusan 8 Des 2026

| Peran | Font | Ukuran / bobot |
|---|---|---|
| H1 | Fraunces, SOFT axis 100 | 56 / 64, 500–600 |
| H2 | Fraunces, SOFT axis 100 | 40 / 48, 500–600 |
| H3 | Fraunces, SOFT axis 100 | 28 / 36, 500–600 |
| Body | Plus Jakarta Sans | 16 / 26, 400, 500 untuk penekanan |
| Small | Plus Jakarta Sans | 14 / 20, 400 |
| Caption | Plus Jakarta Sans | 12 / 16, 400 |
| Gift-tag accent | Caveat | 22–28 px, hanya untuk catatan gift-tag, maks 1–2 per layar |

Harga memakai Plus Jakarta Sans semibold, bukan Caveat, bukan gold.

### Layout dan responsivitas

- Storefront responsif ponsel dan desktop, mobile-first. Admin dioptimalkan untuk desktop.
- Breakpoint: Mobile < 768 px, Tablet 768–1023 px, Desktop ≥ 1024 px.
- Grid desktop 12 kolom, lebar konten maks 1280 px, gutter 24 px. Spacing kelipatan 8 px (4, 8, 12, 16, 24, 32, 48, 64, 96).
- Radius: kartu 20 px, input 12 px, tombol pill 999 px, chip 8 px.
- Sidebar admin 240 px, Deep Maroon. Header storefront 72 px desktop / 64 px mobile, sticky.
- Editor mendukung mouse dan sentuh (NFR-COM-01). Target sentuh minimal 44 × 44 px. Focus ring Maroon 2 px yang terlihat di semua elemen interaktif.
- Semua copy UI Bahasa Indonesia, harga Rupiah `Rp 15.000` dengan titik sebagai pemisah ribuan, waktu WIB (NFR-LOC-01).

Detail token, motif, komponen, dan pola halaman lengkap ada di `Design-System-Quiet-Surprise.md` dan akan dipindah ke `03-ui-design/DESIGN-SYSTEM.md` dengan font body yang sudah diganti ini.

---

## 10. Cara membaca folder ini

```
nichibag-documentation/
  01-project-foundation/
    PROJECT-CONTEXT.md            # file ini — konteks, ruang lingkup, guardrail
    USER-ANALYSIS.md              # [rencana] Guest / User / Admin, dari SRS saja, tanpa persona karangan
    TRACEABILITY-MATRIX.md        # [rencana] FR → UC → Screen → Test, full chain
  02-ux-research/
    UX-RESEARCH.md                # [rencana] hanya dari dokumen SRS / User Story, belum ada wawancara / survei
    DESIGN-REFERENCE.md           # [rencana]
    USER-FLOW.md                  # [rencana] Flow 1–3 dari Wireframe Plan + BPMN TO-BE
    INFORMATION-ARCHITECTURE.md   # [rencana] navigasi, bukan ERD
  03-ui-design/
    DESIGN-SYSTEM.md              # [rencana] migrasi Quiet Surprise + Plus Jakarta Sans
    COMPONENT-SPECIFICATION.md    # [rencana]
    SCREEN-SPECIFICATION.md       # [rencana] 12 layar + auth, dari Wireframe Plan + prompt Figma Make yang sudah dikoreksi
    INTERACTION-GUIDELINES.md     # [rencana]
    RESPONSIVE-GUIDELINES.md      # [rencana]
    ACCESSIBILITY.md              # [rencana]
  04-ai-instructions/
    AI-DESIGN-INSTRUCTIONS.md     # [rencana] instruksi slicing ke Blade via OpenCode + Figma MCP
    DESIGN-CONSTRAINTS.md         # [rencana] guardrail §5 di atas, dalam bentuk larangan untuk AI
    MASTER-PROMPT.md              # [rencana] master prompt Figma Make yang sudah memuat guardrail, bukan cuma warna
```

**Catatan soal system design:** Folder ini khusus UI/UX untuk Figma dan Blade. System design (arsitektur, ERD 28 tabel, diagram) ada di `.md` lain yang terpisah. Jangan mencampur arsitektur ke folder ini, dan jangan menduplikasi ERD di sini.

**Kalau ada konflik:**
1. SRS v1.5 menang atas file ini.
2. File ini menang atas prompt Figma Make.
3. Prompt Figma Make yang sudah dikoreksi menang atas draft aslinya.
4. Jangan memperbaiki konflik dengan mengarang aturan baru. Catat sebagai TBD dan tanya pemilik produk / ANDHIKA.

**TBD yang masih terbuka (dari SRS):**
- TBD-06 — daftar font editor. Jangan pakai font picker bebas sebelum diputuskan.
- TBD-03 / AS-12 — angka NFR kinerja (3 detik, 500 ms, 5 detik, 100 pengguna) dan masa berlaku tautan verifikasi 24 jam adalah usulan awal, perlu konfirmasi pemilik produk sebelum dipakai sebagai kriteria uji formal.
- Daftar font di atas, logo final Nichibag, dan pilihan framework CSS di Blade (Tailwind / Bootstrap / custom CSS) — token di §9 sudah framework-agnostic sebagai CSS variables, jadi bisa dipetakan nanti.

---

## 11. Referensi

- SRS v1.5 — `nichibag-docs-v15/references/srs.md`
- User Story v1.1.4
- `UI-UX-Wireframe-Plan-Nichibag.md` — 12 layar, 3 flow, Status Matrix, build order
- `Design-System-Quiet-Surprise.md` — 28 Okt 2026, token dan komponen awal
- `nichibag_ui_design_system_figma_make_prompts.md` — draft prompt Figma Make, ditelaah 8 Des 2026 (token Crimson tidak dipakai, lihat §9; koreksi lain: FR-AUTH-05 sudah dihapus, status PO `Diproses Distributor` tidak ada di SRS, voucher / ulasan / dashboard / laporan keuangan adalah OPSIONAL)
- Proposal TA — Bab I–IV, untuk konteks thesis, bukan acuan implementasi UI
