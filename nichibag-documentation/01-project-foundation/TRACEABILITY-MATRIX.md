# TRACEABILITY-MATRIX — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/01-project-foundation/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** SRS v1.5 Bab 4 dan Lampiran B Tabel B.1 (FR → UC), `PROJECT-CONTEXT.md`, `USER-ANALYSIS.md`, `UI-UX-Wireframe-Plan-Nichibag.md`, dan prompt Figma Make A1–C4 di `nichibag_ui_design_system_figma_make_prompts.md` (sudah dikoreksi 8 Des 2026).

**Tujuan:** Satu matriks yang menelusuri setiap kebutuhan dari dokumen sampai ke layar dan ke uji. Kalau satu FR tidak punya layar, atau satu layar tidak punya FR, matriks ini yang menunjukkan lubangnya. Jangan memakai matriks ini untuk mengarang FR baru. Kalau ada yang tidak terpetakan, catat sebagai gap di §6, jangan diisi diam-diam.

**Rantai yang dipakai:** FR → UC → Screen → Test.
- **FR** = Functional Requirement di SRS v1.5, 42 FR.
- **UC** = Use Case di SRS Bab 4 / Lampiran B, UC-01–UC-57.
- **Screen** = Layar di §2 di bawah ini, dengan ID `S-…`. ID ini buatan dokumentasi ini supaya Figma dan Blade punya rujukan yang sama.
- **Test** = Uji yang harus lolos supaya FR itu dianggap selesai. ID uji `T-…` di sini adalah rencana uji, bukan nomor test case yang sudah ada. Uji backend yang sudah ada (PHPUnit) dicatat terpisah kalau ada, uji UI di sini adalah cek acceptance + UAT manual, kecuali disebutkan lain.

---

## 1. Aturan membaca matriks

1. **Satu FR, minimal satu UC dan satu Screen.** Kalau FR WAJIB tidak punya Screen, itu gap, bukan selesai.
2. **OPSIONAL ditandai OPSIONAL di semua kolom.** Jangan membangun layar OPSIONAL sebelum layar WAJIB yang menjadi prasyaratnya selesai.
3. **FR-AUTH-05 tidak ada, FR-PAYM-03 tidak ada.** Keduanya sudah dihapus di SRS. Jangan mencari atau membuatkannya layar.
4. **Satu UC bisa dipakai beberapa FR, dan satu Screen bisa melayani beberapa FR.** Itu normal. Yang tidak boleh adalah satu Screen tanpa FR sama sekali.
5. **Screen bukan Figma frame.** Satu Screen bisa terdiri dari beberapa frame Figma (misal S-AUTH-01 terdiri dari Login, Register, Verifikasi, Reset). Pemetaan ke nomor HF Figma ada di §2, dan masih perlu diverifikasi ke Figma langsung.
6. **Test di sini bukan bukti sudah dites.** Kolom Test berisi apa yang harus dicek. Status `Belum dibuat` berarti memang belum ada test case-nya, bukan berarti sudah lolos.

---

## 2. Daftar Screen — ID yang dipakai di matriks

| ID Screen | Nama Screen | Prompt Figma Make | Figma HF | Catatan |
|---|---|---|---|---|
| S-AUTH-01 | Autentikasi — Login, Register, Verifikasi Email, Reset Password | A1 | HF? — perlu dipetakan | Login User dan Login Admin satu form, redirect berdasarkan role. Admin login polos, User login gaya storefront. |
| S-KTLG-01 | Katalog Produk | A2 | HF? — perlu dipetakan | Termasuk filter, sort, search, dan empty state. |
| S-KTLG-02 | Detail Produk | A3 | HF? — perlu dipetakan | Varian, stok, MOQ, SLA untuk custom, ulasan hanya kalau FR-ORDR-05 dibangun. |
| S-CDSN-01 | Editor Desain 2D | A4 | HF? — perlu dipetakan | Konva.js. Panel kiri, canvas tengah, panel kanan. Tidak ada tombol Tambah ke Keranjang di sini. |
| S-CDSN-02 | Preview Desain | A4 (companion) | HF? — perlu dipetakan | Satu-satunya jalan Tambah ke Keranjang. Ada `Edit Lagi` dan `Tambahkan ke Keranjang`. |
| S-CART-01 | Keranjang Belanja Terpisah | A5 | HF? — perlu dipetakan | Dua bagian: Produk Jadi dan Produk Custom, checkout terpisah. |
| S-CKOT-01 | Checkout & Autocomplete Alamat | A6 | HF? — perlu dipetakan | Alamat, kurir, ongkir RajaOngkir, ringkasan biaya. Voucher hanya kalau OPSIONAL dibangun. |
| S-ORDR-01 | Detail Pesanan & Riwayat Pesanan User | A7 | HF? — perlu dipetakan | 3 badge status terpisah, timeline, aksi sesuai status, timer bayar 24 jam, resi. |
| S-PROF-01 | Profil User & Kelola Alamat | A8 | HF? — perlu dipetakan | Profil, alamat, ubah email / password. Riwayat Pembayaran hanya kalau FR-PAYM-04 dibangun. |
| S-ADM-E-01 | Dashboard Admin Ecommerce | B1 | HF? — perlu dipetakan | **OPSIONAL (FR-DASH-01).** Kalau tidak dibangun, login tetap berhasil ke halaman utama role. |
| S-ADM-E-02 | Kelola Produk, Varian (SKU) & Template Desain | B2 | HF? — perlu dipetakan | Termasuk Kelola Kategori (modal) dan Kelola SLA. Tidak ada input stok di sini. |
| S-ADM-E-03 | Validasi Desain Custom | B3 | HF? — perlu dipetakan | Antrean, viewer, panel keputusan + riwayat, edit desain Admin. |
| S-ADM-E-04 | Antrian Pesanan, Produksi & Pengiriman | B4 | HF? — perlu dipetakan | Tabel pesanan, Work Order, ubah status produksi, input resi, modal persetujuan pembatalan (OPSIONAL). |
| S-ADM-E-05 | Pengaturan Kurir & Kelola Voucher | B5 | HF? — perlu dipetakan | Kurir WAJIB (FR-CKOT-04). Voucher OPSIONAL (FR-CKOT-03). |
| S-ADM-S-01 | Dashboard Admin SCM | C1 | HF? — perlu dipetakan | **OPSIONAL (FR-DASH-02).** |
| S-ADM-S-02 | Stok Gudang, Stock Opname & Kartu Stok | C2 | HF? — perlu dipetakan | Tabel stok per varian, opname, kartu stok, atur stok minimum. |
| S-ADM-S-03 | Purchase Order (PO) & WhatsApp Distributor | C3 | HF? — perlu dipetakan | Daftar PO, detail PO, modal WhatsApp manual, catat barang masuk, data distributor. |
| S-ADM-S-04 | Laporan Keuangan Sederhana | C4 | HF? — perlu dipetakan | **OPSIONAL (FR-SCM-05).** Laporan yang dihitung, bukan tabel. |

**Komponen lintas layar (bukan Screen sendiri, tapi harus ada di semua Screen yang relevan):**
- Header storefront (search, kategori, keranjang, notifikasi, akun) dan sidebar admin per role.
- Komponen notifikasi (ikon + jumlah belum dibaca + daftar + tautan ke layar detail).
- Halaman 403 untuk akses lintas role, halaman empty state, dan pesan sesi berakhir.
- Status badge (ikon + label, tidak pernah warna saja), countdown WIB, dan modal konfirmasi untuk aksi destruktif.

**Gap Screen yang sudah diketahui (lihat §6):**
- ~~**HF13 Draft Desain hilang.**~~ **Tertutup 14 Des 2026:** daftar draft desain User jadi layar S-CDSN-03 di `/profile/drafts` (FR-CDSN-02 #9, #10).
- **Pemetaan HF1–HF12 belum diverifikasi.** Wireframe Plan menyebut 12 layar utama, Figma menyebut HF1–HF12, tapi pemetaan HF ke ID `S-…` di atas belum dicek ke Figma langsung. Jangan mengklaim satu HF sudah memetakan satu FR sebelum dicek.

---

## 3. Matriks utama — FR → UC → Screen → Test

### 3.1 AUTH dan PROF

| FR | Prioritas | UC | Screen | Test — apa yang harus lolos |
|---|---|---|---|---|
| FR-AUTH-01 Login Admin | WAJIB | UC-01 | S-AUTH-01 (Login), S-ADM-E-01 / S-ADM-S-01 sebagai landing kalau dashboard dibangun, kalau tidak halaman utama role | T-AUTH-01: Login Admin Ecommerce dan Admin SCM berhasil dengan email + password, redirect sesuai role. Pesan error generik untuk password salah, email tidak terdaftar, dan akun Nonaktif (tidak membocorkan bagian mana yang salah). Sesi berakhir setelah 24 jam tanpa aktivitas. Akses lintas role lewat URL ditolak 403. |
| FR-AUTH-02 Registrasi User | WAJIB | UC-02 | S-AUTH-01 (Register) | T-AUTH-02: Register dengan nama, email, password minimal 8 karakter berhasil. Email sudah digunakan ditolak `Email sudah digunakan`. Format email salah, konfirmasi password tidak cocok, dan password kurang dari 8 karakter masing-masing menampilkan error spesifik di bawah field. Role yang dibuat selalu `user`. |
| FR-AUTH-03 Login User | WAJIB | UC-03 | S-AUTH-01 (Login) | T-AUTH-03: Login User berhasil dan diarahkan ke halaman utama atau kembali ke halaman yang diminta sebelum login (misal checkout). Akun Belum Diverifikasi tidak bisa login, dengan tombol kirim ulang verifikasi. Pesan error generik seperti FR-AUTH-01. |
| FR-AUTH-04 Lupa / Reset Password | WAJIB | UC-04 | S-AUTH-01 (Forgot & Reset) | T-AUTH-04: Permintaan reset menampilkan pesan generik `Jika email terdaftar, link reset telah dikirim` (tidak membocorkan apakah email terdaftar). Tautan reset berlaku 24 jam dan hanya sekali pakai. Password baru harus memenuhi syarat minimum. Tautan kedaluwarsa harus diminta ulang. |
| FR-AUTH-06 Verifikasi Email | WAJIB | UC-05 | S-AUTH-01 (Verifikasi) | T-AUTH-06: Email verifikasi dikirim saat registrasi dan saat User mengubah email. Akun berstatus Belum Diverifikasi sampai tautan diklik. Tautan hanya sekali pakai. Masa berlaku 24 jam adalah usulan awal (NFR-SEC-04, TBD-03), perlu konfirmasi pemilik produk sebelum dipakai sebagai kriteria uji formal. |
| FR-PROF-01 Kelola Profil | WAJIB | UC-06, UC-07, UC-08 | S-PROF-01, S-CKOT-01 (pemilih alamat memakai pencarian lokasi yang sama) | T-PROF-01: User bisa lihat dan ubah nama, telepon dengan validasi format, ubah email dengan verifikasi ke email baru, ubah password dengan cek password lama. Alamat dikelola (tambah, ubah, hapus dengan konfirmasi, jadikan alamat utama) dengan lokasi dipilih dari hasil pencarian, bukan ketik bebas. Alamat dipakai sebagai tujuan pengiriman dan dasar hitung ongkir. |

### 3.2 PROD dan KTLG

| FR | Prioritas | UC | Screen | Test — apa yang harus lolos |
|---|---|---|---|---|
| FR-PROD-01 Kelola Produk | WAJIB | UC-09 | S-ADM-E-02 | T-PROD-01: Admin Ecommerce bisa tambah, ubah, dan hapus produk jadi dan custom beserta varian, harga, berat, dan gambar (JPG/PNG maks 2 MB). Produk custom dikaitkan dengan template desain. Produk nonaktif tidak muncul di katalog. |
| FR-PROD-02 Kelola Kategori | WAJIB | UC-10 | S-ADM-E-02 (Kelola Kategori, modal) | T-PROD-02: Admin bisa tambah, ubah, dan hapus kategori. Nama kategori unik. Kategori yang masih dipakai produk tidak bisa dihapus (restrict — Admin harus memindahkan produk dulu). |
| FR-PROD-03 MOQ per Varian | WAJIB | UC-11 | S-ADM-E-02 (field MOQ per varian), S-KTLG-02 (tampil MOQ), S-CART-01 (penegakan MOQ) | T-PROD-03: MOQ ditetapkan per varian. Kalau User memasukkan jumlah di bawah MOQ, sistem menolak dan menampilkan `Minimal pemesanan untuk varian ini adalah X pcs` serta menyesuaikan jumlah menjadi MOQ. Tombol minus tertahan di MOQ. |
| FR-KTLG-01 Lihat Katalog | WAJIB | UC-12 | S-KTLG-01 | T-KTLG-01: Guest dan User melihat daftar produk jadi dan custom yang aktif saja, dengan foto, nama, harga `Mulai Rp …` dari varian termurah, dan badge `Custom` hanya untuk produk custom. Produk nonaktif tidak muncul. Kalau tidak ada produk aktif, tampil `Belum ada produk tersedia`. |
| FR-KTLG-02 Lihat Detail Produk | WAJIB | UC-13 | S-KTLG-02 | T-KTLG-02: Detail menampilkan varian, harga varian yang dipilih, MOQ, stok tersedia, dan untuk produk custom tombol `Kustomisasi Desain` (bukan tambah keranjang). Produk jadi menampilkan `Tambah ke Keranjang`, nonaktif dengan label `Stok Habis` kalau stok tersedia 0 atau kurang. Produk tidak ditemukan menampilkan error `Produk tidak ditemukan`. Ulasan dan rating hanya tampil kalau FR-ORDR-05 dibangun. |
| FR-KTLG-03 Filter Produk | WAJIB | UC-14 | S-KTLG-01 (Filter & Sort Bar) | T-KTLG-03: User bisa memfilter berdasarkan kategori dan jenis produk (Jadi / Custom), mencari berdasarkan kata kunci, dan mengurutkan harga. Kalau tidak ada yang cocok, tampil `Produk tidak ditemukan` / `Tidak ada produk yang sesuai dengan filter ini` plus tombol Reset Filter. |

### 3.3 CDSN — kustomisasi desain 2D

| FR | Prioritas | UC | Screen | Test — apa yang harus lolos |
|---|---|---|---|---|
| FR-CDSN-01 Kelola Template Desain | WAJIB | UC-15 | S-ADM-E-02 (Kelola Template Desain) | T-CDSN-01: Admin Ecommerce mengelola template, ukuran kanvas, batas area kustomisasi, dan kaitan template ke produk custom. Format PNG/JPG/SVG maks 10 MB. Mengubah template tidak mengubah desain yang sudah dibuat dengan template lama. |
| FR-CDSN-02 Kustomisasi Desain Produk | WAJIB | UC-17 | S-CDSN-01 | T-CDSN-02: User (login wajib) mengedit desain di editor 2D berbasis template, dengan teks, gambar, lapisan, dan batas area cetak. Draft bisa disimpan dan dibuka lagi. Guest yang menekan `Kustomisasi Desain` diarahkan ke Login dulu dengan return URL yang membawa produk, varian, jumlah, dan template. Elemen yang keluar area cetak saat drag / resize / rotate kembali ke posisi valid terakhir dengan peringatan. Daftar font editor adalah TBD-06 — jangan pakai font picker bebas sebelum diputuskan. |
| FR-CDSN-03 Upload Desain | WAJIB | UC-18 | S-CDSN-01 (Unggah Gambar) | T-CDSN-03: User mengunggah gambar JPG/PNG maks 5 MB. Tipe dan ukuran divalidasi di server. Gambar di bawah 200 × 200 px menampilkan peringatan `Resolusi gambar rendah, hasil cetak mungkin kurang tajam`, tapi tetap diizinkan. |
| FR-CDSN-04 Preview Desain | WAJIB | UC-19 | S-CDSN-02 | T-CDSN-04: User melihat render preview sebelum checkout. Tambah ke keranjang **hanya** bisa dari Preview. Tidak ada tombol Tambah ke Keranjang di editor. Preview menampilkan template plus elemen sedekat mungkin dengan hasil cetak, dengan `Edit Lagi` (kembali dengan elemen utuh) dan `Tambahkan ke Keranjang`. Preview gagal menampilkan error jelas. Target render 5 detik adalah OPSIONAL (NFR-PRF-03, usulan awal). |
| FR-CDSN-05 Validasi Desain Custom | WAJIB | UC-21, UC-22, UC-23 | S-ADM-E-03 (validasi), S-CDSN-01 (revisi User dan edit Admin), S-ORDR-01 (tautan revisi dan riwayat) | T-CDSN-05: Admin menyetujui atau meminta revisi dengan catatan revisi wajib. Riwayat validasi menampilkan tanggal, versi desain, status, dan catatan revisi. Desain belum `Disetujui` tidak bisa lanjut ke pembayaran atau produksi. Saat revisi, desain jadi `Perlu Revisi`, pesanan jadi `Menunggu Revisi Desain`, reservasi stok dipertahankan 3 hari kalender per putaran. Saat disetujui, desain jadi `Disetujui`, pesanan jadi `Menunggu Pembayaran`, User mendapat notifikasi dengan tautan bayar. Admin bisa edit desain User hanya sebelum `Sedang Dicetak`, setiap edit membuat versi baru dan memberi notifikasi ke User. |
| FR-CDSN-06 Estimasi SLA | WAJIB | UC-20 | S-KTLG-02 (info SLA), S-CDSN-01 (header editor), S-CKOT-01 (badge SLA) | T-CDSN-06: User melihat estimasi waktu produksi saat memesan produk custom, misal `Estimasi Waktu Produksi: N hari kerja setelah desain Disetujui DAN pembayaran Lunas`. |
| FR-CDSN-07 Kelola SLA Produksi | WAJIB | UC-16 | S-ADM-E-02 (input SLA per produk custom) | T-CDSN-07: Admin menetapkan dan mengubah SLA per produk custom (integer hari kerja, minimal 1). Produk custom tidak bisa diaktifkan tanpa SLA dan template. SLA dipakai memantau keterlambatan antrean produksi. |

### 3.4 CART, CKOT, dan PAYM

| FR | Prioritas | UC | Screen | Test — apa yang harus lolos |
|---|---|---|---|---|
| FR-CART-01 Kelola Keranjang | WAJIB | UC-24 | S-CART-01 | T-CART-01: User menambah, mengubah jumlah, dan menghapus item keranjang. Keranjang jadi dan keranjang custom terpisah secara tegas. Item custom masuk ke keranjang custom, item jadi ke keranjang jadi. |
| FR-CART-02 Ringkasan dan Validasi Keranjang | WAJIB | UC-25 | S-CART-01 (ringkasan per bagian) | T-CART-02: User melihat ringkasan belanja (subtotal, ongkir, total). Sistem memvalidasi stok, MOQ, dan harga sebelum checkout. Keranjang kosong menampilkan `Keranjang masih kosong` dengan tombol kembali ke Katalog, bukan form checkout kosong. |
| FR-CKOT-01 Proses Checkout | WAJIB | UC-26, UC-27 | S-CKOT-01 | T-CKOT-01: User menyusun pesanan dari keranjang dengan memilih alamat, kurir, dan melihat rincian biaya termasuk ongkir (dari berat total, lokasi asal, kode lokasi tujuan, layanan kurir). Kalau API kurir tidak bisa dihubungi, pesanan tidak bisa dibuat sampai tarif tersedia, ditampilkan sebagai pesan blokir. Setelah checkout, produk jadi ke `Menunggu Pembayaran`, produk custom ke `Menunggu Validasi`. |
| FR-CKOT-02 Kupon / Voucher Diskon | OPSIONAL | UC-29 | S-CKOT-01 (input voucher) | T-CKOT-02: **OPSIONAL.** User memakai kode voucher saat checkout kalau voucher berlaku, potongan diterapkan pada total sesuai ketentuan. Voucher tidak berlaku ditolak dengan pesan penjelasan. Voucher yang dipakai pada pesanan yang dibatalkan dikembalikan pemakaiannya. |
| FR-CKOT-03 Kelola Voucher | OPSIONAL | UC-30 | S-ADM-E-05 (Tabel Voucher) | T-CKOT-03: **OPSIONAL.** Admin membuat dan mengelola voucher beserta kode, tipe potongan nominal / persentase, syarat, periode, dan kuota. |
| FR-CKOT-04 Kelola Kurir dan Pengaturan Ongkir | WAJIB | UC-08, UC-27, UC-28 | S-ADM-E-05 (Kurir & Alamat Asal), S-CKOT-01 (pilih kurir) | T-CKOT-04: Admin mengatur layanan kurir yang ditawarkan dan alamat asal pengiriman dari hasil pencarian lokasi. Minimal satu layanan kurir harus tetap aktif. |
| FR-PAYM-01 Pembayaran Pesanan Produk Jadi | WAJIB | UC-31, UC-33 | S-ORDR-01 (status bayar + pop-up Midtrans Snap) | T-PAYM-01: User membayar pesanan produk jadi lewat Midtrans, batas bayar 24 jam. Tombol `Cek Status Pembayaran` bisa dipakai kalau notifikasi Midtrans terlambat atau ganda. Pop-up ditutup bukan kegagalan — pesanan tetap `Menunggu Pembayaran` dan bisa dibuka lagi sampai kedaluwarsa. Setelah Lunas, reservasi menjadi pengurangan Fisik permanen. |
| FR-PAYM-02 Pembayaran Pesanan Custom Setelah Validasi | WAJIB | UC-32, UC-33 | S-ORDR-01 (tautan bayar setelah Disetujui) | T-PAYM-02: User membayar pesanan custom hanya setelah desain `Disetujui`, lewat tautan pembayaran yang berlaku 24 jam. Sebelum Disetujui, tidak ada tombol bayar. |
| FR-PAYM-04 Riwayat dan Refund Pembayaran | OPSIONAL | UC-34 | S-ORDR-01, S-PROF-01 (sidebar Riwayat Pembayaran) | T-PAYM-04: **OPSIONAL.** User melihat riwayat pembayaran dan status refund. Refund sebesar nominal yang dibayar diproses atas pembatalan yang disetujui, tanpa potongan biaya produksi pada rilis ini. |

### 3.5 ORDR — pesanan

| FR | Prioritas | UC | Screen | Test — apa yang harus lolos |
|---|---|---|---|---|
| FR-ORDR-01 Lacak Status Pesanan (User) | WAJIB | UC-35 | S-ORDR-01 | T-ORDR-01: User melihat status dan riwayat seluruh pesanannya, termasuk 3 status terpisah (pesanan, pembayaran, desain) serta nomor resi kalau sudah Dikirim. Daftar bisa difilter berdasarkan status pesanan. Riwayat kosong menampilkan `Belum ada pesanan` dengan tombol kembali ke Katalog. |
| FR-ORDR-02 Pembatalan Pesanan | OPSIONAL | UC-40, UC-41 | S-ORDR-01 (Batalkan / Ajukan Pembatalan) | T-ORDR-02: **OPSIONAL.** User membatalkan pesanan sebelum Lunas, atau mengajukan permohonan pembatalan untuk pesanan yang sudah Lunas. Pesanan yang sudah `Dikirim` atau `Selesai` tidak bisa dibatalkan. Permohonan yang menunggu menampilkan banner dan mengunci aksi yang bertentangan sampai Admin memutuskan. |
| FR-ORDR-03 Pesanan Masuk dan Produksi (Admin) | WAJIB | UC-37, UC-38, UC-23 | S-ADM-E-04, S-ADM-E-03 (edit desain) | T-ORDR-03: Admin melihat pesanan masuk, mengelola antrean produksi dan work order (spesifikasi produk, render desain final, jumlah, tenggat SLA), mengubah status produksi, dan menyesuaikan desain User bila perlu sebelum `Sedang Dicetak`. Urutan: `Diproses` → `Sedang Dicetak` (custom saja) → `Siap Kirim`. Produk jadi dari `Diproses` langsung ke `Siap Kirim`. |
| FR-ORDR-04 Pengiriman Pesanan | WAJIB | UC-36, UC-39 | S-ADM-E-04 (Input Resi), S-ORDR-01 (lacak & konfirmasi) | T-ORDR-04: Admin menginput nomor resi dan memperbarui status pengiriman. User melacak paket dan mengonfirmasi penerimaan, atau pesanan terkonfirmasi otomatis setelah 3 hari kalender setelah terkirim. |
| FR-ORDR-05 Ulasan Produk | OPSIONAL | UC-43 | S-KTLG-02 (daftar ulasan), S-ORDR-01 (Beri Ulasan) | T-ORDR-05: **OPSIONAL.** User memberi ulasan dan rating hanya untuk pesanan yang sudah `Selesai`. Ulasan tampil di detail produk dan dipakai sebagai rating produk di katalog. Rating di katalog hanya ada kalau FR ini dibangun. |
| FR-ORDR-06 Persetujuan Pembatalan Pesanan | OPSIONAL | UC-42 | S-ADM-E-04 (Modal Persetujuan Pembatalan) | T-ORDR-06: **OPSIONAL.** Admin menyetujui atau menolak permohonan pembatalan, dengan perlakuan stok yang dipilih (dikembalikan kalau barang masih utuh, tidak dikembalikan kalau sudah dicetak atau terpakai), pencatatan di kartu stok, dan proses refund kalau disetujui. Penolakan wajib disertai alasan, dan aksi normal untuk status saat itu dikembalikan. |

### 3.6 SCM dan DASH

| FR | Prioritas | UC | Screen | Test — apa yang harus lolos |
|---|---|---|---|---|
| FR-SCM-01 Stok Gudang Terintegrasi Etalase | WAJIB | UC-44, UC-45, UC-46 | S-ADM-S-02 | T-SCM-01: Admin SCM mengelola stok terpadu per varian: Stok Fisik, Stok Direservasi, Stok Tersedia (= Fisik − Direservasi, dihitung). Termasuk stok awal varian baru (mulai 0, notifikasi ke Admin SCM), penyesuaian stock opname (tampilkan stok sistem, input stok aktual fisik, hitung selisih, alasan wajib), dan kartu stok per varian (histori lengkap dengan tanggal WIB, tipe, Masuk/Keluar, Fisik, Reservasi, Tersedia, catatan). Hanya Admin SCM yang mengubah angka stok. |
| FR-SCM-02 Notifikasi Stok Menipis | WAJIB | UC-47, UC-48 | S-ADM-S-02, S-ADM-S-01 (daftar menipis, OPSIONAL) | T-SCM-02: Sistem memberi notifikasi saat stok varian menyentuh stok minimum (reorder point), dengan pengingat berkala selama belum ada PO aktif untuk varian itu. Admin bisa mengatur stok minimum per varian. |
| FR-SCM-03 Restock Barang (PO) | WAJIB | UC-49, UC-50, UC-51 | S-ADM-S-03 | T-SCM-03: Admin SCM membuat PO (distributor, item varian + jumlah + harga, total biaya, catatan), mencatat barang masuk berdasarkan jumlah aktual yang diterima (bukan jumlah yang dipesan, selisih dicatat), dan membatalkan PO yang tidak jadi diproses. PO yang dibatalkan tidak menambah stok. Status PO yang dipakai di UI harus sesuai SRS — status `Diproses Distributor` dari draft Figma Make **tidak ada di SRS** dan tidak boleh dipakai sebelum dikonfirmasi. |
| FR-SCM-04 Komunikasi Distributor via WhatsApp | OPSIONAL | UC-52 | S-ADM-S-03 (Modal WhatsApp) | T-SCM-04: **OPSIONAL.** Sistem menyiapkan ringkasan PO dalam tautan WhatsApp yang dikirim manual oleh Admin SCM. Status PO menjadi `Dikirim` setelah Admin mengkonfirmasi pesan sudah dikirim. Tidak ada WhatsApp API dan tidak ada akses sistem bagi distributor. |
| FR-SCM-05 Laporan Keuangan Sederhana | OPSIONAL | UC-53 | S-ADM-S-04 | T-SCM-05: **OPSIONAL.** Admin SCM melihat rekap pemasukan (dari pesanan Lunas), pengeluaran (dari PO yang sudah selesai dengan jumlah aktual), laba kotor, dan nilai persediaan per periode. Laporan hanya dihitung, bukan tabel. Filter tanggal dan unduh PDF. Format ekspor lain (misal Excel) adalah usulan, bukan SRS. |
| FR-DASH-01 Dashboard Admin Ecommerce | OPSIONAL | UC-54 | S-ADM-E-01 | T-DASH-01: **OPSIONAL.** Ringkasan tugas yang perlu ditindaklanjuti (validasi menunggu, validasi terlambat, permohonan pembatalan), ringkasan pesanan per status, ringkasan penjualan, dan navigasi dari kartu ringkasan ke daftar terfilter. Kalau tidak dibangun, login tetap berhasil ke halaman utama role. |
| FR-DASH-02 Dashboard Admin SCM | OPSIONAL | UC-55 | S-ADM-S-01 | T-DASH-02: **OPSIONAL.** Ringkasan kondisi stok (Aman / Menipis / Habis), daftar varian Menunggu Stok Awal dengan tautan ke input stok, ringkasan PO, ringkasan keuangan, dan navigasi ke halaman terkait. |

### 3.7 SYS — proses otomatis

| FR | Prioritas | UC | Screen | Test — apa yang harus lolos |
|---|---|---|---|---|
| FR-SYS-01 Proses Otomatis Berbasis Waktu | Per skenario: 3 WAJIB / 5 OPSIONAL | UC-56, UC-57 | Tidak ada Screen sendiri. Terlihat lewat perubahan status di S-ORDR-01, S-ADM-E-03, S-ADM-S-02. | T-SYS-01: Scheduler menegakkan batas waktu: (1) pembayaran 24 jam lewat → pesanan dibatalkan, reservasi dilepas, pemakaian voucher dikembalikan (UC-56, WAJIB); (2) masa revisi desain 3 hari kalender lewat → pesanan dibatalkan (UC-57, WAJIB); (3) eskalasi validasi setelah 2 hari kerja (flag, tanpa pembatalan); (4) konfirmasi otomatis 3 hari kalender setelah terkirim; (5) pengingat revisi dan pengingat stok menipis. Eksekusi ganda harus ditahan (idempotent) dan pengiriman ulang email yang gagal harus ditangani. Skenario SYS lain yang tidak punya UC khusus dicatat di SRS Bab 4 dan harus diuji lewat perubahan statusnya, bukan lewat layar baru. |

**Jumlah baris matriks:** 42 FR terpetakan semua. Tidak ada FR yang kosong.

---

## 4. Cakupan — apa yang sudah terpetakan, apa yang belum

### Hitungan
- **FR:** 42 / 42 terpetakan ke UC dan Screen (100%).
- **FR WAJIB:** 31 (+ 3 skenario SYS WAJIB) — semua punya Screen WAJIB.
- **FR OPSIONAL:** 10 (+ 5 skenario SYS OPSIONAL) — semua ditandai OPSIONAL di matriks, Screen-nya juga OPSIONAL.
- **UC:** 57 / 57 terpetakan ke FR dan Screen, kecuali UC-56 dan UC-57 yang tidak punya Screen sendiri karena proses Scheduler.
- **Screen:** 18 Screen terpetakan ke minimal satu FR. Tidak ada Screen tanpa FR.

### Yang sudah aman
- Jalur inti WAJIB sudah lengkap ujung ke ujung: Katalog → Detail → Editor → Preview → Keranjang → Checkout → Bayar → Lacak, plus Validasi → Produksi → Resi, plus Stok → PO → Barang Masuk.
- Pemisahan role sudah tercermin di Screen: tidak ada Screen admin yang dipakai lintas role.
- Aturan yang paling sering salah sudah dijaga di matriks: split cart, preview-only, 3 status, stok per varian, tanpa transfer manual, tanpa Super Admin.

### Yang belum aman — gap yang harus ditutup sebelum Figma dan Blade
1. ~~**HF13 Draft Desain hilang.**~~ **Tertutup 14 Des 2026:** daftar draft desain User menjadi layar S-CDSN-03 di `/profile/drafts`, dengan FR-CDSN-02 #9 (simpan draft) dan #10 (buka lagi draft).
2. **Pemetaan HF1–HF12 belum diverifikasi.** ID `S-…` di §2 belum dipasangkan satu-satu ke nomor HF di Figma. Sampai dicek langsung di Figma, jangan mengklaim satu HF sudah memenuhi satu FR.
3. **Test masih rencana.** Kolom Test di §3 adalah apa yang harus dicek, bukan bukti sudah dites. Test case formal (format Tabel 5 / Tabel 6 di Proposal Bab IV) belum dibuat untuk matriks ini. Uji backend PHPUnit yang sudah ada (634–699 passed di repo, per README main) adalah uji unit TDD, bukan uji UI di matriks ini — jangan mencampur keduanya.
4. **Status PO belum lengkap di SRS.** Matriks ini sengaja tidak mengarang daftar status PO lengkap. Daftar status PO di draft Figma Make (`Diproses Distributor`) tidak dipakai di sini. Perlu keputusan tertulis: pakai status apa saja untuk PO, dan dari mana sumbernya.
5. **Format ekspor laporan keuangan belum ditetapkan SRS.** Matriks ini hanya mencatat PDF sebagai yang disebut di dokumen thesis. Excel adalah usulan.
6. **Font editor (TBD-06) belum diputuskan.** S-CDSN-01 tidak boleh memakai font picker bebas sebelum daftar font diputuskan.

---

## 5. Cara memakai matriks ini

**Saat membuat frame Figma baru:**
1. Cari FR-nya di §3, catat UC dan Screen-nya.
2. Buka prompt Figma Make yang sesuai (A1–C4) dan periksa koreksinya di telaah 8 Des 2026 — terutama label OPSIONAL, status PO, dan token Crimson yang sudah tidak dipakai.
3. Setelah frame selesai, tulis di frame itu FR dan UC yang dipenuhinya, supaya bisa dicek balik ke matriks ini.

**Saat slicing ke Blade via OpenCode:**
1. Minta OpenCode membaca Screen yang sedang diseleksi di Figma lewat MCP, dan sebutkan FR-nya secara eksplisit di prompt slicing (contoh di `04-ai-instructions/AI-DESIGN-INSTRUCTIONS.md`, rencana).
2. Jangan meminta OpenCode membangun Screen OPSIONAL sebelum Screen WAJIB yang menjadi prasyaratnya selesai.
3. Kalau OpenCode mengusulkan field, status, atau tombol baru yang tidak ada di matriks ini, tolak dan minta sumber FR-nya.

**Saat menguji:**
1. Satu baris matriks = satu kelompok uji. Uji lolos kalau semua poin di kolom Test untuk FR itu lolos.
2. Uji WAJIB dulu, baru OPSIONAL. Jangan menandai satu modul selesai kalau ada FR WAJIB di modul itu yang Test-nya belum lolos.
3. Kalau Test gagal karena aturannya ternyata salah, perbaiki SRS dulu, lalu perbarui matriks ini dengan versi baru. Jangan memperbaiki matriks diam-diam tanpa revisi SRS.

---

## 6. Riwayat perubahan matriks

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 8 Des 2026 | Matriks pertama. 42 FR, 57 UC, 18 Screen. Sumber SRS v1.5 Tabel B.1. Koreksi dari telaah Figma Make 8 Des 2026 sudah dimasukkan: FR-AUTH-05 dan FR-PAYM-03 tidak ada, voucher / ulasan / dashboard / laporan keuangan ditandai OPSIONAL, status PO `Diproses Distributor` tidak dipakai, token Crimson tidak dipakai. Gap HF13 dan pemetaan HF dicatat di §4. |
