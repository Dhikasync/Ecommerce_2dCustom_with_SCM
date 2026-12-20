# SCREEN-SPECIFICATION — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/03-ui-design/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** `TRACEABILITY-MATRIX.md` §2–§3 (18 Screen, 42 FR, 57 UC), `DESIGN-SYSTEM.md`, `COMPONENT-SPECIFICATION.md` (CMP-01–CMP-22), `USER-FLOW.md`, `INFORMATION-ARCHITECTURE.md`, SRS v1.5, prompt Figma Make A1–C4 yang sudah dikoreksi 8 Des 2026.

**Cara membaca dokumen ini:**
- Setiap layar punya ID `S-…` yang sama seperti di `TRACEABILITY-MATRIX.md`. Jangan mengganti ID layar di Figma atau Blade tanpa memperbarui matriks itu juga.
- Satu Screen bisa terdiri dari beberapa frame Figma (misal S-AUTH-01 terdiri dari Login, Register, Verifikasi, Reset). Pemetaan ke nomor HF Figma masih perlu diverifikasi langsung — lihat §2.
- Komponen ditulis dengan ID `CMP-…` dari `COMPONENT-SPECIFICATION.md`. Ikon ditulis dengan nama Lucide dari `DESIGN-SYSTEM.md` §13.
- URL Blade di bawah ini adalah **usulan**, berdasarkan `INFORMATION-ARCHITECTURE.md` §2–§4. URL final harus dicek ke `routes/web.php` di repo.
- **OPSIONAL ditandai OPSIONAL di judul layar.** Jangan membangun layar OPSIONAL sebelum layar WAJIB yang menjadi prasyaratnya selesai.

---

## 1. Aturan umum semua layar

1. Header storefront CMP-19 di semua layar pelanggan, sidebar admin CMP-21 di semua layar admin. Jangan menggambar header / sidebar yang berbeda per layar.
2. Satu aksi utama per layar (CMP-01 Primary). Aksi lain Secondary, Ghost, atau teks.
3. Loading memakai skeleton CMP-11, gambar hilang memakai placeholder CMP-18, status memakai chip CMP-07 (ikon Lucide + label, tidak pernah warna saja).
4. Animasi Motion 200–400 ms, ease-out, satu gerakan per aksi. Jangan menganimasikan harga, hitung mundur, atau error. Hormati `prefers-reduced-motion`.
5. Target sentuh minimal 44 × 44 px, focus ring Maroon 2 px, label di semua input, Bahasa Indonesia, mata uang `Rp 15.000`, tanggal WIB.
6. Aksi hanya muncul kalau sesuai status saat itu. Tombol yang tidak berlaku untuk status itu tidak boleh tampil.
7. Pesan error spesifik di bawah field yang gagal, pesan sukses lewat toast CMP-08.

---

## 2. Ringkasan layar

| ID | Nama layar | Prompt Figma Make | Figma HF | Prioritas |
|---|---|---|---|---|
| S-AUTH-01 | Autentikasi — Login, Register, Verifikasi, Reset | A1 | Belum dipetakan — perlu dicek di Figma | WAJIB |
| S-KTLG-01 | Katalog Produk | A2 | Belum dipetakan | WAJIB |
| S-KTLG-02 | Detail Produk | A3 | Belum dipetakan | WAJIB |
| S-CDSN-01 | Editor Desain 2D | A4 | Belum dipetakan | WAJIB |
| S-CDSN-02 | Preview Desain | A4 (companion) | Belum dipetakan | WAJIB |
| S-CDSN-03 | Daftar Draft Desain | — (belum ada) | HF13 — hilang | WAJIB |
| S-CART-01 | Keranjang Belanja Terpisah | A5 | Belum dipetakan | WAJIB |
| S-CKOT-01 | Checkout & Autocomplete Alamat | A6 | Belum dipetakan | WAJIB |
| S-ORDR-01 | Detail Pesanan & Riwayat Pesanan User | A7 | Belum dipetakan | WAJIB |
| S-PROF-01 | Profil User & Kelola Alamat | A8 | Belum dipetakan | WAJIB |
| S-ADM-E-01 | Dashboard Admin Ecommerce | B1 | Belum dipetakan | **OPSIONAL** |
| S-ADM-E-02 | Kelola Produk, Varian & Template Desain | B2 | Belum dipetakan | WAJIB |
| S-ADM-E-03 | Validasi Desain Custom | B3 | Belum dipetakan | WAJIB |
| S-ADM-E-04 | Antrian Pesanan, Produksi & Pengiriman | B4 | Belum dipetakan | WAJIB |
| S-ADM-E-05 | Pengaturan Kurir & Kelola Voucher | B5 | Belum dipetakan | Kurir WAJIB, Voucher **OPSIONAL** |
| S-ADM-S-01 | Dashboard Admin SCM | C1 | Belum dipetakan | **OPSIONAL** |
| S-ADM-S-02 | Stok Gudang, Stock Opname & Kartu Stok | C2 | Belum dipetakan | WAJIB |
| S-ADM-S-03 | Purchase Order (PO) & WhatsApp Distributor | C3 | Belum dipetakan | WAJIB, WhatsApp **OPSIONAL** |
| S-ADM-S-04 | Laporan Keuangan Sederhana | C4 | Belum dipetakan | **OPSIONAL** |

**Koreksi dari telaah Figma Make 8 Des 2026 yang sudah dimasukkan ke spesifikasi ini:**
- FR-AUTH-05 tidak ada, FR-PAYM-03 tidak ada — jangan dicari layarnya.
- Status PO `Diproses Distributor` tidak ada di SRS — tidak dipakai di S-ADM-S-03 sebelum ada keputusan tertulis.
- Voucher, ulasan, dashboard, laporan keuangan, riwayat pembayaran, dan pembatalan adalah OPSIONAL — ditandai di tiap layar.
- A7 (S-ORDR-01) tidak memakai filter `Perlu Revisi` sebagai tab status pesanan — itu status desain, bukan status pesanan.
- B4 (S-ADM-E-04) tidak memakai `Permohonan Pembatalan` sebagai tab status pesanan — itu daftar terpisah, OPSIONAL.
- `Mulai Cetak` hanya untuk produk custom, bukan produk jadi.
- A5 (S-CART-01) tidak memakai checkbox per item — keranjang memakai dua bagian terpisah, bukan checklist.
- A2 (S-KTLG-02) tidak melompati pemilihan varian — tombol `Kustomisasi Desain` hanya aktif setelah varian dipilih.
- A4 (S-CDSN-01) memakai panel kanan properti — editor tiga kolom, bukan dua.
- C4 (S-ADM-S-04) tidak memakai export Excel atau `Harga Beli Terakhir` — laporan hanya dihitung, ekspor PDF saja.

---

## 3. S-AUTH-01 — Autentikasi

**Prompt:** A1 · **Figma HF:** belum dipetakan · **Aktor:** Guest, User, Admin Ecommerce, Admin SCM
**FR:** FR-AUTH-01, FR-AUTH-02, FR-AUTH-03, FR-AUTH-04, FR-AUTH-06 · **UC:** UC-01–UC-05 · **Test:** T-AUTH-01–T-AUTH-06
**URL (usulan):** `/login`, `/register`, `/forgot-password`, `/reset-password`, `/email/verify`

**Tujuan:** satu form login untuk User dan Admin (redirect berdasarkan role), register User, verifikasi email, dan reset password. Login Admin polos, login User gaya storefront — jangan digabung jadi satu tampilan generik.

**Frame di dalam Screen ini:**
1. **Login User** — split hero: foto produk besar kiri, kartu form kanan. Field email + password, tombol lihat password (ikon `eye` / `eye-off`), tombol Primary `Masuk` (ikon `log-in`), tautan `Lupa password?` dan `Belum punya akun? Daftar`.
2. **Login Admin** — polos: topbar gelap, kartu di tengah, tanpa hero. Field dan tombol sama, tapi tanpa foto, tanpa benefit, tanpa trust strip.
3. **Register** — split hero seperti Login User. Field nama, email, password (minimal 8 karakter), konfirmasi password. Tombol Primary `Daftar`. Setelah sukses, tampilkan halaman `Cek email Anda` dengan tombol kirim ulang verifikasi.
4. **Verifikasi Email** — halaman `Cek email Anda`: ikon `mail` 24 px, judul, penjelasan, tombol kirim ulang, tautan kembali ke Login.
5. **Lupa / Reset Password** — form minta email (pesan generik setelah submit), lalu form password baru + konfirmasi.

**Komponen:** CMP-01 Buttons, CMP-02 Inputs, CMP-08 Toasts, CMP-09 Modals (tidak dipakai di sini — jangan memakai modal untuk login).

**Aturan:**
- Pesan error login generik untuk semua kegagalan (password salah, email tidak terdaftar, akun Nonaktif) — tidak membocorkan bagian mana yang salah.
- Akun Belum Diverifikasi tidak bisa login, dengan tombol kirim ulang verifikasi.
- Register selalu membuat role `user`. Tidak ada pilihan role di form.
- Tautan reset dan verifikasi berlaku 24 jam, sekali pakai. Masa berlaku verifikasi 24 jam adalah usulan awal (TBD-03) — perlu konfirmasi pemilik produk.
- Setelah login berhasil, kembali ke halaman yang diminta sebelum login (misal checkout, editor), dengan pilihan yang sudah dibuat tetap terjaga.
- Sesi Admin berakhir setelah 24 jam tanpa aktivitas, dengan pesan `Sesi Anda telah berakhir, silakan login kembali`.

**State:** loading tombol `Memproses…` dengan ikon `loader-circle`; error field spesifik di bawah field (kecuali error login yang generik); sukses register → halaman verifikasi.

**Mobile:** split hero jadi satu kolom, foto di atas (tinggi 200 px), form di bawah. Tombol lebar penuh.

---

## 4. S-KTLG-01 — Katalog Produk

**Prompt:** A2 · **Figma HF:** belum dipetakan · **Aktor:** Guest, User
**FR:** FR-KTLG-01, FR-KTLG-03 · **UC:** UC-12, UC-14 · **Test:** T-KTLG-01, T-KTLG-03
**URL (usulan):** `/products`, `/products?q=…`, `/products?kategori=…&jenis=custom`

**Tujuan:** daftar produk jadi dan custom yang aktif saja, dengan foto, nama, harga, dan badge `Custom`.

**Layout desktop:** sidebar filter kiri 280 px + grid produk kanan 3 kolom. Toolbar di atas grid: jumlah hasil (`Menampilkan 24 produk`), select urutkan, catatan tampilan.
**Layout mobile:** tanpa sidebar, satu pill `Filter` (ikon `funnel`) membuka bottom sheet dengan filter yang sama. Grid 2 kolom.

**Isi:**
- Header CMP-19, footer CMP-20.
- Sidebar filter: Kategori (checkbox), Jenis (Jadi / Custom, radio), Harga (range), Urutkan (select: Termurah, Termahal, Terbaru, Terlaris).
- Search: input pill CMP-02 dengan ikon `search`, debounce, saran saat mengetik.
- Grid: kartu CMP-05 (jadi) dan CMP-06 (custom). Foto image-first, badge di foto, nama Fraunces, rating (ikon `star` + angka, hanya kalau FR-ORDR-05 dibangun — kalau belum, rating tidak tampil), harga hang-tag.
- Pagination CMP-15 di bawah grid.

**State:**
- Loading: skeleton CMP-11 kartu produk, bukan spinner.
- Kosong (tidak ada produk aktif): empty state CMP-10 `Belum ada produk tersedia` + aksi `Hubungi Toko` (kalau ada) — bukan tabel kosong.
- Tidak ada hasil filter / search: empty state `Produk tidak ditemukan` + tombol `Reset Filter` (ikon `refresh-cw`).
- Gambar hilang: placeholder CMP-18.

**Interaksi:** hover kartu lid-lift 200 ms (CMP-05/06), filter berubah tanpa reload penuh, harga dan stok diperbarui dengan fade 200 ms.

---

## 5. S-KTLG-02 — Detail Produk

**Prompt:** A3 · **Figma HF:** belum dipetakan · **Aktor:** Guest, User
**FR:** FR-KTLG-02, FR-CDSN-06, FR-PROD-03 · **UC:** UC-13, UC-20, UC-11 · **Test:** T-KTLG-02, T-CDSN-06, T-PROD-03
**URL (usulan):** `/products/{slug}`

**Tujuan:** satu produk, dengan varian, harga, stok, MOQ, dan SLA untuk custom — dan satu aksi utama yang jelas.

**Layout desktop:** dua kolom, galeri kiri 60% (sticky, foto utama + thumbnail di bawah), info kanan 40% (sticky).
**Layout mobile:** galeri di atas, info di bawah, CTA bar sticky di bawah 64 px (harga + tombol utama).

**Isi (urutan info kanan, dari atas):**
1. Breadcrumb: `Beranda / Katalog / [Nama Produk]`
2. H2 nama produk (Fraunces 40 px)
3. Rating + jumlah ulasan (ikon `star`, hanya kalau FR-ORDR-05 dibangun)
4. Harga hang-tag + baris MOQ (`Mulai Rp 15.000 · MOQ 100 pcs`)
5. Swatch varian CMP-04 (warna / ukuran / material) — wajib dipilih sebelum CTA aktif
6. Quantity stepper CMP-03 dengan peringatan MOQ
7. Stok Tersedia (teks + chip CMP-07 kalau Menipis / Habis)
8. SLA custom (kalau produk custom): `Estimasi Waktu Produksi: N hari kerja setelah desain Disetujui DAN pembayaran Lunas` (ikon `clock`)
9. CTA utama:
   - Produk jadi: `Tambah ke Keranjang` (ikon `shopping-cart`, Primary)
   - Produk custom: `Kustomisasi Desain` (ikon `pencil`, Primary)
10. Deskripsi, Detail, dan tab Pengiriman di bawah fold (CMP-13 Tabs)
11. Ulasan (hanya kalau FR-ORDR-05 dibangun)

**Aturan:**
- Guest yang menekan `Kustomisasi Desain` diarahkan ke Login dulu dengan return URL yang membawa produk, varian, jumlah, dan template.
- Stok Tersedia 0 atau kurang: CTA nonaktif dengan label `Stok Habis`.
- Jumlah di bawah MOQ: tolak dan tampilkan `Minimal pemesanan untuk varian ini adalah X pcs`, jumlah disesuaikan menjadi MOQ.
- Mengubah varian memperbarui harga, stok, dan foto tanpa reload halaman.
- Produk tidak ditemukan: error `Produk tidak ditemukan` + aksi kembali ke Katalog.

**State:** loading skeleton detail (galeri kiri + info kanan), gambar hilang placeholder CMP-18, error produk tidak ditemukan.

---

## 6. S-CDSN-01 — Editor Desain 2D

**Prompt:** A4 · **Figma HF:** belum dipetakan · **Aktor:** User (login wajib)
**FR:** FR-CDSN-02, FR-CDSN-03, FR-CDSN-06 · **UC:** UC-17, UC-18, UC-20 · **Test:** T-CDSN-02, T-CDSN-03, T-CDSN-06
**URL (usulan):** `/products/{slug}/customize`, `/orders/{id}/revise` (saat revisi)

**Tujuan:** User mengedit desain di canvas dengan batas area cetak yang jelas, lalu menyimpan draft atau lanjut ke Preview.

**Layout desktop:** tiga kolom — panel tool kiri 280 px, canvas tengah di latar Blush Light, panel properti kanan 280 px. Lihat CMP-22.
**Layout tablet (frame Figma):** 1068 px = `Alat` 240 px + kanvas 528 px + `Properti Elemen` 300 px. Lebih lebar dari 926 px karena tiga kolom tidak muat di 926; kalau dipaksa, panel properti terpotong. Disetujui ANDHIKA 15 Des 2026 (opsi A) dan dicatat di §24.6.
**Layout mobile:** canvas di atas, tools di bottom sheet.

**Isi:**
- Header editor (hanya-baca): nama produk, varian, jumlah, MOQ, label SLA. Tombol Simpan sebagai Draft (ikon `save`, Ghost) + Preview Desain (ikon `eye`, Primary) di atas panel kanan.
- Panel tool kiri: Tambah Teks (ikon `type`), Unggah Gambar (ikon `upload`, JPG/PNG maks 5 MB), Template (ikon `layers`), Lapisan (ikon `layers`).
- Canvas tengah: frame putih radius 24 px, area cetak dengan garis batas yang jelas. Elemen yang dipilih menampilkan handle.
- Panel properti kanan: posisi, ukuran, warna, font (daftar font TBD-06 — jangan memakai font picker bebas), rotasi, lapisan naik / turun, hapus (ikon `trash-2`).
- Panel lapisan: daftar elemen dengan ikon per jenis (`type` teks, `image` gambar), tombol mata `eye` / `eye-off`.
- Kalau ini revisi: catatan revisi Admin tampil di atas canvas, dengan nomor putaran (misal `Revisi ke-2`).

**Aturan:**
- Varian dan jumlah tidak bisa diubah di editor — kembali ke Detail kalau mau mengubah.
- Elemen keluar area cetak saat drag / resize / rotate: kembali ke posisi valid terakhir dengan peringatan (toast, ikon `triangle-alert`).
- Gambar di bawah 200 × 200 px: peringatan `Resolusi gambar rendah, hasil cetak mungkin kurang tajam`, tapi tetap diizinkan.
- **Tidak ada tombol Tambah ke Keranjang di editor.** Satu-satunya jalan adalah Preview (S-CDSN-02).
- Canvas diperbarui dalam 500 ms (NFR-PRF-02, usulan awal).
- Simpan sebagai Draft kapan saja, dengan toast sukses `Desainmu sudah disimpan sebagai draft.`

**State:** loading skeleton canvas, error unggah (tipe / ukuran tidak valid, pesan spesifik), peringatan resolusi rendah.

---

## 7. S-CDSN-02 — Preview Desain

**Prompt:** A4 (companion) · **Figma HF:** belum dipetakan · **Aktor:** User
**FR:** FR-CDSN-04 · **UC:** UC-19 · **Test:** T-CDSN-04
**URL (usulan):** `/products/{slug}/customize/preview`

**Tujuan:** satu-satunya jalan Tambah ke Keranjang untuk produk custom. User melihat render sedekat mungkin dengan hasil cetak, lalu memutuskan.

**Layout:** render besar di tengah (frame putih radius 24 px), dengan detail produk / varian / jumlah / harga di samping atau di bawah. Dua tombol di bawah render: `Edit Lagi` (Secondary, ikon `arrow-left`, kembali ke editor dengan elemen utuh) dan `Tambahkan ke Keranjang` (Primary, ikon `shopping-cart`).

**Aturan:**
- Preview menampilkan template plus elemen sedekat mungkin dengan hasil cetak.
- Preview gagal: error jelas, minta User memeriksa elemen desainnya lagi.
- Preview dirender dalam 5 detik (NFR-PRF-03, usulan awal). Saat merender, tampilkan skeleton CMP-11 dengan frame yang sama, bukan spinner.
- Setelah `Tambahkan ke Keranjang`, toast sukses + tautan `Lihat Keranjang`.

**State:** loading skeleton preview, error preview gagal, sukses tambah keranjang.

---

## 8. S-CDSN-03 — Daftar Draft Desain

**Prompt:** — (belum ada) · **Figma HF:** HF13 — hilang · **Aktor:** User
**FR:** FR-CDSN-02 #9 (menyimpan draft) · FR-CDSN-02 #10 (membuka kembali draft) · **UC:** UC-17 · **Test:** T-CDSN-02 (bagian draft)
**URL:** `/profile/drafts`

**Status:** ID ini **disetujui ANDHIKA 14 Des 2026**, bersama tiga keputusan di bawah. Layar boleh dibangun.

**Tujuan:** daftar draft desain User yang bisa dibuka lagi kapan saja, tanpa harus lewat Detail Pesanan saat revisi atau lewat Editor yang sedang dibuka.

**Keputusan yang sudah dibuat (14 Des 2026):**

1. **Tempat daftar:** di Profil User, rute `/profile/drafts`. Alasan: draft adalah milik akun, bukan milik produk, dan Profil User sudah punya pola halaman yang sama untuk Kelola Alamat (S-PROF-01).
2. **Draft yang sudah masuk keranjang/checkout:** tetap tampil di daftar, tanpa penanda tambahan. Status draft tetap hanya `Draft` dan `Perlu Revisi` — tidak ada status, badge, atau label baru.
3. **Batas jumlah draft:** tidak ada. Daftar diurutkan dari yang terakhir diubah, tanpa paginasi buatan dan tanpa tanggal kedaluwarsa.

**Isi:**

- Daftar kartu draft: thumbnail preview, nama produk, varian, tanggal terakhir diubah, status draft (`Draft` / `Perlu Revisi`).
- Aksi per kartu: `Lanjutkan Desain` (Primary, ikon `pencil`, membuka S-CDSN-01 dengan elemen utuh), `Hapus Draft` (Ghost, ikon `trash-2`, dengan modal konfirmasi CMP-09).
- Empty state: `Belum ada draft desain` + aksi `Buat Desain Kustom` (ke Katalog dengan filter Custom).
- Loading skeleton kartu, gambar hilang placeholder CMP-18.
- Tidak ada kuota, counter `x/y`, atau peringatan mendekati batas — karena tidak ada batas.

**Catatan:** draft tetap bisa dibuka dari Editor (Simpan sebagai Draft, lanjutkan di sesi yang sama) dan dari Detail Pesanan saat revisi (S-ORDR-01). S-CDSN-03 melengkapinya dengan pintu masuk yang tidak bergantung pada dua jalur itu.

---

## 9. S-CART-01 — Keranjang Belanja Terpisah

**Prompt:** A5 · **Figma HF:** belum dipetakan · **Aktor:** User (login wajib)
**FR:** FR-CART-01, FR-CART-02, FR-PROD-03 · **UC:** UC-24, UC-25, UC-11 · **Test:** T-CART-01, T-CART-02, T-PROD-03
**URL (usulan):** `/cart`

**Tujuan:** dua bagian yang terpisah secara tegas — Produk Jadi dan Produk Custom — dengan checkout terpisah.

**Layout desktop:** dua kolom, konten kiri 65%, ringkasan kanan 35% (sticky, tepi scalloped / tiket, kartu putih). Stepper checkout di atas: `Keranjang → Data & Pengiriman` — 2 langkah, langkah `Keranjang` aktif (keputusan 15 Des 2026, lihat §10).
**Layout mobile:** ringkasan jadi kartu atas, konten di bawah, CTA sticky di bawah.

**Isi:**
- Bagian Produk Jadi: daftar item jadi, masing-masing dengan thumbnail, nama, varian, quantity stepper CMP-03, harga, tombol hapus (ikon `trash-2`).
- Bagian Produk Custom: daftar item custom, masing-masing dengan preview desain sebagai thumbnail, nama, varian, jumlah, harga, tombol hapus, dan tautan `Edit Desain` (kembali ke S-CDSN-01).
- Ringkasan per bagian: subtotal, ongkir (diisi setelah alamat / kurir dipilih di checkout — di keranjang tampilkan `Dihitung saat checkout` kalau belum ada), total.
- CTA per bagian: `Checkout Produk Jadi` dan `Checkout Produk Custom` — dua tombol Primary yang terpisah, satu per bagian. Jangan satu tombol checkout gabungan.
- Validasi sebelum checkout: stok, MOQ, dan harga. Kalau gagal, tampilkan pesan spesifik per item.

**Aturan (koreksi A5):** tidak memakai checkbox per item. Keranjang memakai dua bagian terpisah, bukan checklist.

**State:** keranjang kosong → empty state CMP-10 `Keranjang masih kosong` + tombol `Jelajahi Katalog` (bukan form checkout kosong). Loading skeleton, gambar hilang placeholder.

---

## 10. S-CKOT-01 — Checkout & Autocomplete Alamat

**Prompt:** A6 · **Figma HF:** belum dipetakan · **Aktor:** User
**FR:** FR-CKOT-01, FR-CKOT-02 (OPSIONAL), FR-CDSN-06 · **UC:** UC-26, UC-27, UC-29 (OPSIONAL), UC-20 · **Test:** T-CKOT-01, T-CKOT-02 (OPSIONAL), T-CDSN-06
**URL (usulan):** `/checkout/jadi`, `/checkout/custom`

**Tujuan:** User menyusun pesanan dari keranjang dengan memilih alamat, kurir, dan melihat rincian biaya termasuk ongkir.

**Layout desktop:** dua kolom, konten kiri 65%, ringkasan kanan 35% (sticky, tepi scalloped). Stepper: `Keranjang → Data & Pengiriman` (langkah 2 aktif) — **2 langkah sejak 15 Des 2026**, lihat aturan di bawah.
**Layout mobile:** ringkasan kartu atas, konten di bawah, CTA sticky di bawah.

**Isi (urutan konten kiri):**
1. Alamat pengiriman: daftar alamat User (radio), tombol `Tambah Alamat Baru` (membuka form alamat dengan autocomplete lokasi CMP-02). Alamat yang dipilih bisa dijadikan alamat utama.
2. Kurir: daftar layanan kurir yang aktif, masing-masing dengan nama, estimasi, dan ongkir (dari berat total, lokasi asal, kode lokasi tujuan, layanan kurir — RajaOngkir).
3. Voucher (hanya kalau FR-CKOT-02 dibangun, OPSIONAL): input kode + tombol `Pakai` (CMP-16).
4. Catatan pesanan (opsional, teks bebas — kalau ada di SRS; kalau tidak, jangan dikarang sebagai field wajib).
5. Ringkasan kanan: daftar item, subtotal, ongkir, diskon voucher (kalau ada), total, badge SLA custom (kalau produk custom).
6. CTA: `Buat Pesanan` (Primary, ikon `arrow-right`). Setelah checkout, produk jadi ke `Menunggu Pembayaran`, produk custom ke `Menunggu Validasi`.

**Aturan:**
- **Stepper hanya 2 langkah:** `Keranjang → Data & Pengiriman`. `Pembayaran` tidak dijadikan langkah karena Midtrans Snap adalah pop-up (SI-01), bukan halaman; `Selesai` adalah status pesanan (Lampiran A SRS) dan ditampilkan di timeline S-ORDR-01, bukan di checkout. Stepper yang menampilkan langkah tanpa halaman melanggar aturan CMP-12. Keputusan ANDHIKA 15 Des 2026.
- Alamat dipilih dari hasil pencarian lokasi, bukan ketik bebas.
- Kalau API kurir tidak bisa dihubungi, pesanan tidak bisa dibuat sampai tarif tersedia — tampilkan sebagai pesan blokir, bukan ongkir nol.
- Minimal satu layanan kurir harus tetap aktif (FR-CKOT-04) — kalau tidak ada kurir aktif, checkout diblokir dengan pesan yang jelas.

**State:** loading skeleton checkout, error API kurir (blokir), error alamat belum ada (arahkan ke form alamat), sukses buat pesanan → ke S-ORDR-01.

---

## 11. S-ORDR-01 — Detail Pesanan & Riwayat Pesanan User

**Prompt:** A7 · **Figma HF:** belum dipetakan · **Aktor:** User
**FR:** FR-ORDR-01, FR-ORDR-02 (OPSIONAL), FR-ORDR-04, FR-ORDR-05 (OPSIONAL), FR-PAYM-01, FR-PAYM-02, FR-PAYM-04 (OPSIONAL) · **UC:** UC-35, UC-40, UC-41 (OPSIONAL), UC-36, UC-39, UC-43 (OPSIONAL), UC-31–UC-34 · **Test:** T-ORDR-01, T-ORDR-02 (OPSIONAL), T-ORDR-04, T-ORDR-05 (OPSIONAL), T-PAYM-01, T-PAYM-02, T-PAYM-04 (OPSIONAL)
**URL (usulan):** `/orders`, `/orders/{id}`

**Tujuan:** User melihat status dan riwayat seluruh pesanannya, dengan 3 status terpisah, timeline, aksi sesuai status, timer bayar, dan resi.

**Layout — Riwayat (`/orders`):** daftar kartu pesanan, masing-masing dengan nomor pesanan, tanggal, thumbnail, total, dan 3 chip status CMP-07. Filter di atas daftar: filter berdasarkan **status pesanan** saja (Menunggu Pembayaran, Diproses, Dikirim, Selesai, Dibatalkan, dan seterusnya). **Koreksi A7:** filter `Perlu Revisi` tidak dipakai sebagai tab status pesanan — itu status desain, bukan status pesanan. Desain yang perlu revisi ditampilkan sebagai badge di dalam kartu pesanan, dengan tautan `Revisi Desain`.
**Layout — Detail (`/orders/{id}`):** dua kolom desktop, konten kiri (timeline + item + alamat + kurir), ringkasan kanan (sticky, total + aksi).

**Isi Detail:**
1. Header: nomor pesanan, tanggal WIB, 3 badge status terpisah — Pesanan, Pembayaran, Desain (masing-masing ikon + label CMP-07).
2. Timeline status vertikal CMP-12: langkah + tanggal WIB di setiap langkah.
3. Timer batas bayar CMP-17 (kalau Menunggu Pembayaran): `Sisa waktu pembayaran: 23:12:45` + tanggal tenggat. Tombol `Bayar Sekarang` (Primary, ikon `credit-card`, membuka pop-up Midtrans Snap) dan `Cek Status Pembayaran` (Secondary, ikon `refresh-cw`).
4. Daftar item: thumbnail, nama, varian, jumlah, harga. Item custom menampilkan preview desain + status desain + tautan `Revisi Desain` (kalau Perlu Revisi, membuka S-CDSN-01 dengan catatan revisi).
5. Alamat pengiriman, kurir, nomor resi (kalau Dikirim) + tautan lacak (ikon `external-link`).
6. Ringkasan biaya: subtotal, ongkir, diskon, total.
7. Aksi sesuai status:
   - Menunggu Pembayaran: `Bayar Sekarang`, `Cek Status Pembayaran`.
   - Perlu Revisi: `Revisi Desain`.
   - Dikirim: `Konfirmasi Diterima` (Primary), `Lacak Paket`.
   - Selesai: `Beri Ulasan` (hanya kalau FR-ORDR-05 dibangun, OPSIONAL).
   - Batalkan / Ajukan Pembatalan (hanya kalau FR-ORDR-02 dibangun, OPSIONAL): `Batalkan Pesanan` sebelum Lunas, `Ajukan Pembatalan` setelah Lunas. Pesanan yang sudah Dikirim / Selesai tidak bisa dibatalkan.
8. Banner permohonan pembatalan (kalau ada, OPSIONAL): `Permohonan pembatalan menunggu persetujuan Admin`, mengunci aksi yang bertentangan sampai Admin memutuskan.
9. Riwayat Pembayaran (hanya kalau FR-PAYM-04 dibangun, OPSIONAL): daftar pembayaran + status refund.

**Aturan:**
- **Timeline Status Pesanan — satu aturan untuk semua frame (keputusan 15 Des 2026):**
  - **Pesanan custom: 6 slot** — `Pesanan Dibuat → Validasi Desain → Pembayaran → Produksi → Dikirim → Selesai`.
  - **Pesanan produk jadi: 5 slot** — `Pesanan Dibuat → Pembayaran → Produksi → Dikirim → Selesai`, tanpa `Validasi Desain` (status desain `Tidak Ada`, Lampiran A SRS).
  - Slot ke-4 selalu bernama **`Produksi`**, bukan `Diproses`. Satu slot mewakili rantai status SRS `Diproses → Sedang Dicetak (custom) → Siap Kirim`; jangan memakai nama salah satu status saja.
  - Chip status: hanya pada langkah yang sedang berjalan, dan hanya kalau teks status SRS berbeda dari nama langkah (mis. langkah `Pembayaran` + chip `Menunggu Pembayaran`; langkah `Validasi Desain` + chip `Menunggu Validasi` atau `Perlu Revisi`). Kalau teksnya sama dengan nama langkah (mis. langkah `Dikirim`), chip tidak ditampilkan.
  - Sub-teks per langkah: **sudah lewat** = tanggal + jam WIB peristiwanya; **sedang berjalan** = keterangan waktu langkah itu — tanggal mulai kalau sudah ada, `Batas bayar <tanggal, jam> WIB` untuk langkah `Pembayaran`, atau `Sedang berlangsung` kalau belum ada tanggal; **belum sampai** = `Belum berlangsung`. Langkah yang sedang berjalan tidak boleh ber-sub-teks `Belum berlangsung`.
  - Label langkah dan chip memakai ejaan SRS apa adanya (`Menunggu Pembayaran`, `Perlu Revisi`, `Dikirim`, `Selesai`), bukan huruf kecil.
  - Angka SLA pada slot `Produksi` (mis. `Produksi · SLA 5 hari kerja`) adalah nilai SLA produk custom (FR-CDSN-07), bukan angka tetap sistem — untuk produk jadi baris SLA tidak ditampilkan.
- Pop-up Midtrans ditutup bukan kegagalan — pesanan tetap `Menunggu Pembayaran`, bisa dibuka lagi sampai kedaluwarsa.
- Lewat 24 jam tanpa Lunas: Scheduler membatalkan pesanan (UC-56), reservasi dilepas.
- Tidak ada konfirmasi: pesanan terkonfirmasi otomatis 3 hari kalender setelah Dikirim.

**State:** riwayat kosong → empty state `Belum ada pesanan` + tombol `Jelajahi Katalog`. Loading skeleton detail, gambar hilang placeholder.

---

## 12. S-PROF-01 — Profil User & Kelola Alamat

**Prompt:** A8 · **Figma HF:** belum dipetakan · **Aktor:** User
**FR:** FR-PROF-01, FR-PAYM-04 (OPSIONAL) · **UC:** UC-06, UC-07, UC-08, UC-34 (OPSIONAL) · **Test:** T-PROF-01, T-PAYM-04 (OPSIONAL)
**URL (usulan):** `/profile`, `/profile/addresses`, `/profile/payments` (OPSIONAL)

**Tujuan:** User melihat dan mengubah profil, mengelola alamat, mengubah email / password.

**Layout:** sidebar profil kiri (Profil Saya, Daftar Alamat, Pesanan Saya, Riwayat Pembayaran — OPSIONAL) + konten kanan. Mobile: sidebar jadi tab di atas.

**Isi:**
- Profil Saya: nama, telepon (dengan validasi format), email. Ubah email → verifikasi ke email baru. Ubah password → cek password lama dulu.
- Daftar Alamat: kartu alamat, masing-masing dengan label (Rumah / Kantor), alamat lengkap, tombol `Jadikan Alamat Utama`, `Ubah` (ikon `pencil`), `Hapus` (ikon `trash-2`, dengan modal konfirmasi). Tombol `Tambah Alamat Baru` membuka form alamat dengan autocomplete lokasi (CMP-02).
- Pesanan Saya: tautan ke S-ORDR-01.
- Riwayat Pembayaran (hanya kalau FR-PAYM-04 dibangun, OPSIONAL): daftar pembayaran + status refund.

**Aturan:** alamat dipilih dari hasil pencarian lokasi, bukan ketik bebas. Alamat dipakai sebagai tujuan pengiriman dan dasar hitung ongkir.

**State:** loading skeleton, error validasi field spesifik, sukses ubah → toast.

---

## 13. S-ADM-E-01 — Dashboard Admin Ecommerce — OPSIONAL

**Prompt:** B1 · **Figma HF:** belum dipetakan · **Aktor:** Admin Ecommerce
**FR:** FR-DASH-01 (OPSIONAL) · **UC:** UC-54 · **Test:** T-DASH-01
**URL (usulan):** `/admin/ecommerce/dashboard`

**Tujuan:** ringkasan tugas yang perlu ditindaklanjuti, bukan laporan lengkap.

**Isi (kalau dibangun):**
- Kartu ringkasan tugas: validasi menunggu (dengan jumlah), validasi terlambat (flag setelah 2 hari kerja), permohonan pembatalan menunggu (OPSIONAL). Setiap kartu menautkan ke daftar terfilter.
- Ringkasan pesanan per status, ringkasan penjualan.
- Setiap kartu ringkasan adalah tautan ke daftar terfilter yang relevan — kartu yang tidak menaut ke mana-mana bukan dashboard yang lengkap.

**Aturan:** kalau dashboard tidak dibangun, login Admin tetap berhasil dan diarahkan ke halaman utama role-nya (S-ADM-E-03 atau S-ADM-E-04). Jangan memblokir login karena dashboard belum ada.

**State:** loading skeleton kartu ringkasan, kosong → kartu dengan angka 0 + tautan, bukan kartu yang hilang.

---

## 14. S-ADM-E-02 — Kelola Produk, Varian & Template Desain

**Prompt:** B2 · **Figma HF:** belum dipetakan · **Aktor:** Admin Ecommerce
**FR:** FR-PROD-01, FR-PROD-02, FR-PROD-03, FR-CDSN-01, FR-CDSN-07 · **UC:** UC-09, UC-10, UC-11, UC-15, UC-16 · **Test:** T-PROD-01, T-PROD-02, T-PROD-03, T-CDSN-01, T-CDSN-07
**URL (usulan):** `/admin/ecommerce/products`, `/admin/ecommerce/templates`

**Tujuan:** Admin mengelola produk, varian (SKU), kategori, template desain, dan SLA — tanpa input stok.

**Layout:** sidebar CMP-21 + konten. Tabel produk CMP-14 di atas, form tambah / ubah di bawah atau di halaman terpisah.

**Isi — Tabel Produk:** Nama, Kategori, Jenis (Jadi / Custom), Harga, Stok Tersedia (hanya-baca, dari Admin SCM — **tidak bisa diubah di sini**), Status (Aktif / Nonaktif), Aksi (Lihat `eye`, Ubah `pencil`, Hapus `trash-2` dengan konfirmasi).
**Isi — Form Produk:** nama, deskripsi, kategori (select), jenis, gambar (JPG/PNG maks 2 MB, unggah dengan ikon `upload`), varian (tabel varian di dalam form: ukuran / warna / ketebalan, harga, berat, MOQ per varian), template (kalau custom, select template), SLA (kalau custom, integer hari kerja minimal 1).
**Isi — Kelola Kategori:** modal CMP-09 di halaman produk. Nama kategori unik. Kategori yang masih dipakai produk tidak bisa dihapus (restrict — Admin harus memindahkan produk dulu).
**Isi — Kelola Template Desain:** tabel template + form: ukuran kanvas, batas area kustomisasi, kaitan template ke produk custom, format PNG/JPG/SVG maks 10 MB. Mengubah template tidak mengubah desain yang sudah dibuat dengan template lama.
**Isi — Kelola SLA:** input SLA per produk custom di form produk.

**Aturan:**
- Produk custom tidak bisa diaktifkan tanpa SLA dan template — UI menunjukkan item mana yang kurang, dengan pesan spesifik.
- Produk nonaktif tidak muncul di katalog.
- **Tidak ada input stok di layar ini.** Stok hanya di S-ADM-S-02.

**State:** loading skeleton tabel, error validasi field, sukses simpan → toast + kembali ke tabel.

---

## 15. S-ADM-E-03 — Validasi Desain Custom

**Prompt:** B3 · **Figma HF:** belum dipetakan · **Aktor:** Admin Ecommerce
**FR:** FR-CDSN-05 · **UC:** UC-21, UC-22, UC-23 · **Test:** T-CDSN-05
**URL (usulan):** `/admin/ecommerce/validations`, `/admin/ecommerce/validations/{id}`

**Tujuan:** Admin menyetujui atau meminta revisi desain custom, dengan riwayat yang lengkap.

**Layout — Antrean:** tabel CMP-14, diurutkan berdasarkan waktu tunggu, yang terlambat ditandai. Kolom: Preview (thumbnail), Produk, User, Waktu Submit, Hari Menunggu, Status, Aksi. Flag `Terlambat Divalidasi` setelah 2 hari kerja (ikon `triangle-alert` Amber + label).
**Layout — Detail Validasi:** dua kolom, viewer desain kiri (render besar), panel keputusan kanan.

**Isi Detail:**
- Viewer desain: render final, dengan zoom (ikon `zoom-in` / `zoom-out` — Lucide `zoom-in`, `zoom-out`).
- Info: produk, varian, jumlah, User, waktu submit, nomor putaran revisi.
- Panel keputusan: tombol `Setujui` (Primary, ikon `circle-check`) dan `Minta Revisi` (Secondary, ikon `message-circle`, dengan field catatan revisi yang **wajib** diisi).
- Riwayat validasi: tanggal, versi desain, status, catatan revisi — di bawah panel keputusan.
- Tombol `Buka & Edit di Editor` (ikon `pencil`, membuka S-CDSN-01) — hanya sebelum `Sedang Dicetak`. Setiap edit membuat versi desain baru, dicatat di riwayat, dan User diberi notifikasi.

**Aturan:**
- Desain belum `Disetujui` tidak bisa lanjut ke pembayaran atau produksi.
- Saat disetujui: desain jadi `Disetujui`, pesanan jadi `Menunggu Pembayaran`, User mendapat notifikasi dengan tautan bayar 24 jam.
- Saat minta revisi: desain jadi `Perlu Revisi`, pesanan jadi `Menunggu Revisi Desain`, reservasi stok dipertahankan 3 hari kalender per putaran.
- **Koreksi B3:** tombol Setujui di draft Figma Make tidak punya hex hijau — di sistem ini, Setujui memakai Primary Maroon CMP-01, bukan hijau. Warna Sage hanya untuk chip status sukses CMP-07, bukan untuk tombol.

**State:** antrean kosong → empty state `Tidak ada desain menunggu validasi`. Loading skeleton tabel / viewer.

---

## 16. S-ADM-E-04 — Antrian Pesanan, Produksi & Pengiriman

**Prompt:** B4 · **Figma HF:** belum dipetakan · **Aktor:** Admin Ecommerce
**FR:** FR-ORDR-03, FR-ORDR-04, FR-ORDR-06 (OPSIONAL) · **UC:** UC-37, UC-38, UC-39, UC-42 (OPSIONAL) · **Test:** T-ORDR-03, T-ORDR-04, T-ORDR-06 (OPSIONAL)
**URL (usulan):** `/admin/ecommerce/orders`, `/admin/ecommerce/orders/{id}`, `/admin/ecommerce/cancellations` (OPSIONAL)

**Tujuan:** Admin melihat pesanan masuk, mengelola antrean produksi dan work order, mengubah status produksi, dan menginput resi.

**Layout — Tabel Pesanan:** tabel CMP-14 dengan filter status pesanan, pencarian (nomor pesanan, nama User), dan detail. Kolom: Nomor Pesanan, User, Total, Status, Tanggal, Aksi.
**Layout — Detail Pesanan Admin:** dua kolom, info pesanan kiri (item, desain, alamat, kurir), panel aksi kanan.

**Isi Detail:**
- Work Order: tombol `Unduh Work Order` (ikon `download`, Primary atau Secondary) — spesifikasi produk, render desain final, jumlah, tenggat SLA.
- Ubah Status Produksi: tombol maju satu langkah. Produk jadi: `Diproses` → `Siap Kirim`. Produk custom: `Diproses` → `Sedang Dicetak` → `Siap Kirim`. **Koreksi B4:** `Mulai Cetak` hanya untuk produk custom, bukan produk jadi.
- Input Resi: untuk `Siap Kirim`, modal CMP-09 dengan field nomor resi, lalu status menjadi `Dikirim`.
- Modal Persetujuan Pembatalan (hanya kalau FR-ORDR-06 dibangun, OPSIONAL): alasan User, pilihan perlakuan stok (dikembalikan / tidak dikembalikan), tombol `Setujui` / `Tolak` (penolakan wajib disertai alasan).

**Aturan (koreksi B4):** `Permohonan Pembatalan` bukan tab status pesanan. Itu daftar terpisah (`/admin/ecommerce/cancellations`, OPSIONAL) dengan badge jumlah menunggu di sidebar CMP-21.

**State:** tabel kosong → empty state, loading skeleton, error input resi (field wajib).

---

## 17. S-ADM-E-05 — Pengaturan Kurir & Kelola Voucher

**Prompt:** B5 · **Figma HF:** belum dipetakan · **Aktor:** Admin Ecommerce
**FR:** FR-CKOT-04 (WAJIB), FR-CKOT-03 (OPSIONAL) · **UC:** UC-08, UC-27, UC-28, UC-30 (OPSIONAL) · **Test:** T-CKOT-04, T-CKOT-03 (OPSIONAL)
**URL (usulan):** `/admin/ecommerce/shipping`, `/admin/ecommerce/vouchers` (OPSIONAL)

**Tujuan:** Admin mengatur layanan kurir yang ditawarkan dan alamat asal pengiriman, plus voucher kalau dibangun.

**Isi — Kurir & Ongkir (WAJIB):**
- Daftar layanan kurir: nama, layanan, status Aktif / Nonaktif (toggle dengan konfirmasi kalau menonaktifkan yang terakhir).
- Alamat asal pengiriman: form dengan autocomplete lokasi CMP-02.
- Aturan: minimal satu layanan kurir harus tetap aktif. Menonaktifkan yang terakhir ditolak dengan pesan spesifik.

**Isi — Voucher (OPSIONAL, FR-CKOT-03):**
- Tabel voucher CMP-14: Kode, Tipe (Nominal / Persentase), Syarat, Periode, Kuota, Status, Aksi.
- Form tambah / ubah voucher: kode, tipe potongan, syarat, periode, kuota.
- Kartu voucher CMP-16 untuk preview.

**State:** tidak ada kurir aktif → banner blokir Amber (ikon `triangle-alert`) + aksi aktifkan kurir. Voucher kosong → empty state.

---

## 18. S-ADM-S-01 — Dashboard Admin SCM — OPSIONAL

**Prompt:** C1 · **Figma HF:** belum dipetakan · **Aktor:** Admin SCM
**FR:** FR-DASH-02 (OPSIONAL) · **UC:** UC-55 · **Test:** T-DASH-02
**URL (usulan):** `/admin/scm/dashboard`

**Tujuan:** ringkasan kondisi stok, PO, dan keuangan.

**Isi (kalau dibangun):**
- Ringkasan stok: Aman / Menipis / Habis (chip CMP-07 + jumlah), dengan tautan ke S-ADM-S-02.
- Daftar varian Menunggu Stok Awal dengan tautan ke Input Stok Awal.
- Ringkasan PO, ringkasan keuangan.
- Setiap kartu adalah tautan ke halaman terkait.

**Aturan:** kalau tidak dibangun, login tetap berhasil ke halaman utama role-nya (S-ADM-S-02). Jangan memblokir login karena dashboard belum ada.

---

## 19. S-ADM-S-02 — Stok Gudang, Stock Opname & Kartu Stok

**Prompt:** C2 · **Figma HF:** belum dipetakan · **Aktor:** Admin SCM
**FR:** FR-SCM-01, FR-SCM-02 · **UC:** UC-44, UC-45, UC-46, UC-47, UC-48 · **Test:** T-SCM-01, T-SCM-02
**URL (usulan):** `/admin/scm/stock`, `/admin/scm/stock/{sku}`, `/admin/scm/stock/{sku}/card`

**Tujuan:** Admin SCM mengelola stok terpadu per varian, dengan kartu stok sebagai histori lengkap.

**Layout — Tabel Stok:** tabel CMP-14. Kolom: Varian / SKU, Fisik, Reservasi, Tersedia (dihitung, bukan input), Minimum, Status (Aman / Menipis / Habis, chip CMP-07), Aksi.
**Layout — Kartu Stok:** halaman detail per varian, tabel histori: Tanggal WIB, Tipe, Masuk / Keluar, Fisik, Reservasi, Tersedia, Catatan.

**Isi:**
- Varian baru dari Admin Ecommerce mulai dari 0 dan muncul di daftar `Varian Menunggu Stok Awal` dengan tombol `Input Stok Awal` (ikon `plus`).
- Input Stok Awal: form dengan jumlah awal, alasan (opsional untuk stok awal — cek SRS; untuk opname alasan wajib, lihat bawah).
- Stock Opname: modal CMP-09 — tampilkan stok sistem, input stok aktual fisik, hitung selisih otomatis, isi alasan penyesuaian yang **wajib**. Selisih dicatat untuk audit.
- Atur Stok Minimum: input reorder point per varian di dalam tabel / modal. Saat stok menyentuh minimum, sistem memberi notifikasi stok menipis, dengan pengingat berkala selama belum ada PO aktif untuk varian itu.

**Aturan:**
- Hanya Admin SCM yang mengubah angka stok. Admin Ecommerce melihat stok sebagai hanya-baca di S-ADM-E-02.
- Tersedia = Fisik − Direservasi, dihitung, tidak pernah disimpan dan tidak pernah diinput manual.
- Checkout mereservasi stok (Tersedia turun, Fisik tetap), Lunas menurunkan Fisik permanen, batal sebelum Lunas melepas reservasi.

**State:** stok kosong → empty state, loading skeleton tabel, error opname tanpa alasan.

---

## 20. S-ADM-S-03 — Purchase Order (PO) & WhatsApp Distributor

**Prompt:** C3 · **Figma HF:** belum dipetakan · **Aktor:** Admin SCM
**FR:** FR-SCM-03, FR-SCM-04 (OPSIONAL) · **UC:** UC-49, UC-50, UC-51, UC-52 (OPSIONAL) · **Test:** T-SCM-03, T-SCM-04 (OPSIONAL)
**URL (usulan):** `/admin/scm/purchase-orders`, `/admin/scm/purchase-orders/{id}`, `/admin/scm/distributors`

**Tujuan:** Admin SCM membuat PO, mencatat barang masuk berdasarkan jumlah aktual, dan (OPSIONAL) mengirim ringkasan PO via WhatsApp manual.

**Layout — Daftar PO:** tabel CMP-14. Kolom: Nomor PO, Distributor, Total, Status, Tanggal, Aksi.
**Layout — Detail PO:** info PO (distributor, item varian + jumlah + harga, total biaya, catatan), daftar barang masuk, aksi.
**Layout — Data Distributor:** tabel distributor (nama, kontak WhatsApp, alamat) + form tambah / ubah.

**Isi:**
- Buat PO: form — pilih distributor, isi item (varian, jumlah, harga), total biaya (dihitung otomatis), catatan.
- Catat Barang Masuk: form — `Jumlah Aktual Diterima` per SKU. Stok Fisik bertambah berdasarkan jumlah aktual, bukan jumlah yang dipesan. Selisih dicatat kalau ada.
- Batalkan PO: tombol Destructive dengan modal konfirmasi. PO yang dibatalkan tidak menambah stok.
- WhatsApp Manual (OPSIONAL, FR-SCM-04): modal CMP-09 dengan ringkasan PO yang sudah diisi (nomor PO, item, total, catatan) + tombol `Buka WhatsApp` (ikon `external-link`, membuka tautan WhatsApp dengan pesan terisi). Setelah Admin mengkonfirmasi pesan sudah dikirim, status PO menjadi `Dikirim`.

**Aturan — Status PO:**
- Status PO yang dipakai di UI harus sesuai SRS. Status `Diproses Distributor` dari draft Figma Make **tidak ada di SRS dan tidak boleh dipakai** sebelum ada keputusan tertulis.
- Tidak ada WhatsApp API. Distributor tidak punya akses ke sistem.
- Barang yang datang beda jumlah dengan yang dipesan: tetap catat jumlah aktual, jangan diam-diam memakai jumlah pesanan.

**State:** PO kosong → empty state, loading skeleton, error barang masuk tanpa jumlah aktual.

---

## 21. S-ADM-S-04 — Laporan Keuangan Sederhana — OPSIONAL

**Prompt:** C4 · **Figma HF:** belum dipetakan · **Aktor:** Admin SCM
**FR:** FR-SCM-05 (OPSIONAL) · **UC:** UC-53 · **Test:** T-SCM-05
**URL (usulan):** `/admin/scm/financial-report`

**Tujuan:** Admin SCM melihat rekap pemasukan, pengeluaran, laba kotor, dan nilai persediaan per periode — sebagai laporan yang dihitung, bukan tabel.

**Isi:**
- Filter tanggal (CMP-02 + ikon `calendar`).
- Kartu ringkasan: Pemasukan (dari pesanan Lunas), Pengeluaran (dari PO yang sudah selesai dengan jumlah aktual), Laba Kotor, Nilai Persediaan.
- Tabel rekap per periode (opsional, hanya kalau membantu membaca — laporan tetap dihitung, bukan tabel yang disimpan).
- Tombol `Unduh PDF` (ikon `download`, Primary atau Secondary).

**Aturan (koreksi C4):**
- Laporan hanya dihitung, bukan tabel di database.
- Format ekspor lain (misal Excel) adalah usulan, bukan SRS — jangan dibangun sebelum diputuskan.
- `Harga Beli Terakhir` tidak dipakai di layar ini — tidak ada di SRS sebagai field laporan.

**State:** periode kosong → empty state `Tidak ada transaksi pada periode ini`. Loading skeleton kartu ringkasan.

---

## 22. Layar lintas peran — 403, Sesi Berakhir, Notifikasi

Bukan Screen sendiri, tapi harus ada di semua Screen yang relevan. Lihat `INFORMATION-ARCHITECTURE.md` §5 dan `TRACEABILITY-MATRIX.md` §2.

| Layar | Isi |
|---|---|
| 403 Akses Ditolak | Ikon `lock` 24 px, judul `Akses Ditolak`, penjelasan singkat, tombol `Kembali ke Halaman Utama` sesuai role. Tampil saat User membuka `/admin/*`, atau Admin membuka URL role lain. |
| Sesi Berakhir | Toast / halaman login dengan pesan `Sesi Anda telah berakhir, silakan login kembali`, dengan return URL ke halaman sebelumnya kalau aman. |
| Notifikasi | Ikon `bell` + badge jumlah belum dibaca di header / sidebar. Daftar notifikasi dengan ikon per jenis (`circle-check` sukses, `triangle-alert` peringatan, `info` info), waktu WIB, dan tautan ke layar detail yang tepat. Notifikasi tanpa layar tujuan bukan navigasi yang lengkap. |
| Empty State umum | CMP-10, dengan ilustrasi hadiah lembut, judul Fraunces, satu baris pendukung, satu aksi utama. |

---

## 23. Keterlacakan — Screen → FR → Test

| Screen | FR | Test |
|---|---|---|
| S-AUTH-01 | FR-AUTH-01–04, FR-AUTH-06 | T-AUTH-01–T-AUTH-06 |
| S-KTLG-01 | FR-KTLG-01, FR-KTLG-03 | T-KTLG-01, T-KTLG-03 |
| S-KTLG-02 | FR-KTLG-02, FR-CDSN-06, FR-PROD-03 | T-KTLG-02, T-CDSN-06, T-PROD-03 |
| S-CDSN-01 | FR-CDSN-02, FR-CDSN-03, FR-CDSN-06 | T-CDSN-02, T-CDSN-03, T-CDSN-06 |
| S-CDSN-02 | FR-CDSN-04 | T-CDSN-04 |
| S-CDSN-03 | FR-CDSN-02 #9, #10 (draft) | T-CDSN-02 (bagian draft) |
| S-CART-01 | FR-CART-01, FR-CART-02, FR-PROD-03 | T-CART-01, T-CART-02, T-PROD-03 |
| S-CKOT-01 | FR-CKOT-01, FR-CKOT-02 (OPSIONAL), FR-CDSN-06 | T-CKOT-01, T-CKOT-02 (OPSIONAL), T-CDSN-06 |
| S-ORDR-01 | FR-ORDR-01, FR-ORDR-02 (OPSIONAL), FR-ORDR-04, FR-ORDR-05 (OPSIONAL), FR-PAYM-01, FR-PAYM-02, FR-PAYM-04 (OPSIONAL) | T-ORDR-01, T-ORDR-02, T-ORDR-04, T-ORDR-05, T-PAYM-01, T-PAYM-02, T-PAYM-04 |
| S-PROF-01 | FR-PROF-01, FR-PAYM-04 (OPSIONAL) | T-PROF-01, T-PAYM-04 |
| S-ADM-E-01 (OPSIONAL) | FR-DASH-01 (OPSIONAL) | T-DASH-01 |
| S-ADM-E-02 | FR-PROD-01–03, FR-CDSN-01, FR-CDSN-07 | T-PROD-01–03, T-CDSN-01, T-CDSN-07 |
| S-ADM-E-03 | FR-CDSN-05 | T-CDSN-05 |
| S-ADM-E-04 | FR-ORDR-03, FR-ORDR-04, FR-ORDR-06 (OPSIONAL) | T-ORDR-03, T-ORDR-04, T-ORDR-06 |
| S-ADM-E-05 | FR-CKOT-04, FR-CKOT-03 (OPSIONAL) | T-CKOT-04, T-CKOT-03 |
| S-ADM-S-01 (OPSIONAL) | FR-DASH-02 (OPSIONAL) | T-DASH-02 |
| S-ADM-S-02 | FR-SCM-01, FR-SCM-02 | T-SCM-01, T-SCM-02 |
| S-ADM-S-03 | FR-SCM-03, FR-SCM-04 (OPSIONAL) | T-SCM-03, T-SCM-04 |
| S-ADM-S-04 (OPSIONAL) | FR-SCM-05 (OPSIONAL) | T-SCM-05 |

Keterlacakan lengkap FR → UC → Screen → Test ada di `TRACEABILITY-MATRIX.md` §3.

---

## 24. Aturan pintu masuk — setiap layar wajib bisa dicapai

**Aturan:** tidak ada layar yang boleh berdiri sendiri. Setiap layar harus punya minimal satu kontrol di layar lain yang mengarah ke sana — tombol, tautan, tab, ikon, atau baris tabel. Layar yang hanya bisa dibuka dengan mengetik URL dianggap **belum jadi**.

Tabel ini dipakai sebagai checklist saat menggambar dan saat meninjau Figma. Kontrol bertanda **(usulan)** belum tertulis di `INFORMATION-ARCHITECTURE.md`; itu diturunkan dari kebutuhan agar layarnya tercapai, dan harus disetujui ANDHIKA.

### 24.1 Storefront

| Layar tujuan | Pintu masuk dari | Kontrol |
|---|---|---|
| S-AUTH-01 Login/Daftar | Header storefront (guest) | Tombol `Masuk` **(usulan)** — IA §2 hanya menulis "akun" |
| S-AUTH-01 (keluar) | Header storefront (User) | Menu akun → `Keluar` **(usulan)** |
| S-KTLG-01 Katalog | Header | Tautan `Katalog`; `Kustom` = Katalog filter Custom; ikon cari |
| S-KTLG-01 Katalog | Footer | Tautan `Katalog`, `Kustom` |
| S-KTLG-02 Detail | S-KTLG-01 | Klik kartu produk |
| S-CDSN-01 Editor | S-KTLG-02 | Tombol `Kustomisasi Desain` (aktif setelah varian dipilih) |
| S-CDSN-01 Editor | S-ORDR-01 | Tombol `Revisi Desain` saat status desain `Perlu Revisi` |
| S-CDSN-01 Editor | S-CDSN-03 | Tombol `Lanjutkan Desain` pada kartu draft |
| S-CDSN-01 Editor | S-ADM-E-03 | Tombol `Buka & Edit di Editor 2D` |
| S-CDSN-02 Preview | S-CDSN-01 | Tombol `Preview Desain` di top bar editor |
| S-CDSN-03 Draft | Header (menu akun) | `Draft Desain` → `/profile/drafts` **(usulan)** |
| S-CDSN-03 Draft | S-PROF-01 | Tab `Draft` |
| S-CART-01 Keranjang | Header | Ikon keranjang + badge jumlah item |
| S-CART-01 Keranjang | S-KTLG-02 / S-CDSN-02 | `Tambah ke Keranjang` / `Tambahkan ke Keranjang` |
| S-CART-01 Keranjang | Footer | Tautan `Keranjang` |
| S-CKOT-01 Checkout | S-CART-01 | Tombol `Checkout` |
| S-ORDR-01 Pesanan | Header (menu akun) | `Pesanan Saya` **(usulan)** |
| S-ORDR-01 Pesanan | Footer | Tautan `Lacak Pesanan` |
| S-ORDR-01 Pesanan | S-CKOT-01 | Setelah pesanan dibuat → detail pesanan |
| S-PROF-01 Profil & Alamat | Header (menu akun) | `Profil Saya`, `Alamat Saya` **(usulan)** |
| S-PROF-01 Profil & Alamat | S-ORDR-01 / S-CDSN-03 | Breadcrumb kembali ke Profil |

### 24.2 Admin Ecommerce — rail 72 px berisi 8 ikon (keputusan 14 Des 2026)

Label tiap ikon muncul sebagai tooltip saat hover, dan diperlihatkan penuh di frame state **menu terbuka**.

| Ikon Lucide | Menu sidebar | Layar tujuan |
|---|---|---|
| `layout-dashboard` | Dashboard | S-ADM-E-01 |
| `package` | Produk & Kategori | S-ADM-E-02 |
| `layout-template` | Template Desain | S-ADM-E-02 |
| `file-check` | Validasi Desain (badge jumlah menunggu) | S-ADM-E-03 |
| `shopping-bag` | Antrian Pesanan & Produksi | S-ADM-E-04 |
| `file-x` | Permohonan Pembatalan (OPSIONAL, badge) | S-ADM-E-04 |
| `truck` | Kurir & Ongkir | S-ADM-E-05 |
| `ticket-percent` | Voucher (OPSIONAL) | S-ADM-E-05 |
| `log-out` | Keluar | S-AUTH-01 |

Tanpa rail ini, seluruh layar Admin Ecommerce hanya bisa dibuka lewat URL.

### 24.3 Admin SCM — rail 72 px berisi 5 ikon (keputusan 14 Des 2026)

| Ikon Lucide | Menu sidebar | Layar tujuan |
|---|---|---|
| `layout-dashboard` | Dashboard SCM | S-ADM-S-01 |
| `boxes` | Stok Gudang & Kartu Stok | S-ADM-S-02 |
| `clipboard-list` | Purchase Order (PO) | S-ADM-S-03 |
| `users` | Data Distributor | S-ADM-S-03 |
| `chart-column` | Laporan Keuangan (OPSIONAL) | S-ADM-S-04 |
| `log-out` | Keluar | S-AUTH-01 |

**Kenapa rail 72 px, bukan 240 px bernama:** frame admin TABLET 768 px dan tabel di dalamnya butuh 696 px. Kalau sidebar dilebarkan ke 240 px, tabel rusak atau frame harus naik ke 936 px dan 37 frame digambar ulang. Label dipindah ke tooltip + satu frame state "menu terbuka". Disetujui ANDHIKA 14 Des 2026; `INFORMATION-ARCHITECTURE.md` §3/§4 sudah direvisi mengikuti keputusan ini.

### 24.4 Lintas peran

| Layar tujuan | Pintu masuk dari | Kontrol |
|---|---|---|
| S-LINTAS-01 Notifikasi (User) | Header storefront | Ikon lonceng + badge jumlah belum dibaca |
| S-LINTAS-02 Notifikasi (Admin SCM) | Top bar Admin SCM | Ikon lonceng + badge jumlah belum dibaca |
| S-LINTAS-03 Notifikasi (Admin Ecommerce) | Top bar Admin Ecommerce | Ikon lonceng + badge jumlah belum dibaca |
| 403 Akses Ditolak | Semua halaman terlarang | Muncul otomatis; tombol `Kembali ke Halaman Utama` |
| Sesi Berakhir | Login | Muncul otomatis saat sesi habis |

### 24.5 Status audit (14 Des 2026)

- **Belum diaudit penuh.** File Figma tidak dapat diakses saat audit dijalankan, jadi pemeriksaan kontrol per frame belum tuntas.
- **Yang sudah pasti, dari tangkapan layar:** rail Admin Ecommerce berisi **3 ikon** (`package`, `file-check`, `shopping-bag`) dan rail Admin SCM berisi **3 ikon** (`layout-dashboard`, satu ikon kendaraan, `clipboard-list`). Keduanya tanpa label. Berarti 5 menu Ecommerce dan 2 menu SCM belum punya pintu masuk.
- **Yang sudah pasti di storefront:** header hanya memuat `Beranda · Katalog · Kustom`, kolom cari, ikon keranjang, ikon lonceng, dan ikon akun. Tidak ada `Masuk`, `Pesanan Saya`, `Profil`, atau `Draft`.
- **Keputusan 14 Des 2026:** rail 72 px dipertahankan, ikonnya dilengkapi sampai 8 dan 5, label dipindah ke tooltip + frame state "menu terbuka". Lihat §24.3 dan `INFORMATION-ARCHITECTURE.md` §3/§4.

### 24.6 Penyimpangan lebar frame (15 Des 2026)

Aturan umum: frame TABLET digambar 926 px. Dua kelompok layar sengaja menyimpang, dan penyimpangan ini disetujui, bukan kelalaian:

| Layar | Lebar frame | Alasan | Keputusan |
|---|---|---|---|
| S-ADM-E-02 … S-ADM-E-05, S-ADM-S-01 … S-ADM-S-04 (semua halaman admin) | 768 px | Tabel di halaman admin butuh ruang; rail 72 px + tabel 696 px. Lihat §24.3. | ANDHIKA, 14 Des 2026 |
| S-CDSN-01 Editor Desain 2D (5 frame) | 1068 px | Editor tiga kolom: `Alat` 240 + kanvas 528 + `Properti Elemen` 300. Di 926 px panel properti (300 px) terpotong; SRS mewajibkan panel properti kanan. | ANDHIKA, 15 Des 2026 (opsi A) |

Konsekuensi yang diterima: tangkapan layar editor tidak selebar frame storefront lain. Di Blade, editor tetap memakai layout tablet penuh (lebar 100% viewport, kolom kanan bisa dilipat di 768 px) — angka 1068 hanya ukuran panggung Figma supaya ketiga kolom terlihat utuh.

