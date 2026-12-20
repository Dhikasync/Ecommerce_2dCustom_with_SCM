# RESPONSIVE-GUIDELINES — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/03-ui-design/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** `DESIGN-SYSTEM.md` §4.2 (grid, breakpoint, spacing), `SCREEN-SPECIFICATION.md`, `COMPONENT-SPECIFICATION.md`, `INTERACTION-GUIDELINES.md` §8.

**Prinsip:** mobile bukan versi kecil dari desktop. Mobile adalah cara utama banyak pengguna membuka katalog dan checkout, jadi mobile harus bisa menyelesaikan tugas yang sama — bukan hanya melihat.

---

## 1. Breakpoint dan grid

| Breakpoint | Lebar | Grid | Gutter | Margin samping | Pakai untuk |
| --- | --- | --- | --- | --- | --- |
| Mobile | < 768 px | 4 kolom | 16 px | 16 px | HP portrait, HP landscape kecil |
| Tablet | 768–1023 px | 8 kolom | 20 px | 24 px | Tablet portrait / landscape, HP besar landscape |
| Desktop | ≥ 1024 px | 12 kolom | 24 px | 32 px, konten maks 1280 px di tengah | Laptop, desktop |

**Aturan:**

- Satu breakpoint saja yang berubah di satu waktu. Jangan memakai breakpoint lain (misal 480 px, 900 px, 1200 px) untuk satu layar tanpa ditulis di dokumen ini.
- Konten desktop maks 1280 px di tengah. Di layar yang lebih lebar, konten tidak melebar terus — whitespace di kiri kanan bertambah.
- Spacing memakai skala 4, 8, 12, 16, 24, 32, 48, 64, 96 px. Section ke section 64–96 px desktop, 48 px mobile. Kartu ke kartu 24 px desktop, 16 px mobile.
- Font tidak mengecil di mobile untuk menghemat tempat. Body tetap 16 px, Small 14 px, Caption 12 px. Heading boleh turun satu tingkat di mobile (H1 56 px → 40 px, H2 40 px → 32 px), tapi jangan lebih kecil dari itu.

---

## 2. Header, footer, dan navigasi

### Header storefront

|  | Desktop ≥ 1024 px | Tablet 768–1023 px | Mobile < 768 px |
| --- | --- | --- | --- |
| Tinggi | 72 px, sticky | 72 px, sticky | 64 px, sticky |
| Kiri | Wordmark Nichibag.id Fraunces 28 px | Wordmark 24 px | Wordmark 20 px |
| Tengah | Navigasi Beranda, Katalog, Kustom, Tentang, Bantuan | Navigasi dipersingkat (Beranda, Katalog, Kustom) atau drawer | Tidak ada — masuk drawer |
| Kanan | Search pill, akun, keranjang + badge, notifikasi + badge | Search ikon, akun, keranjang, notifikasi | Ikon `search`, `shopping-cart`, `menu` (20 px) |
| Announcement bar | Deep Maroon, 1 pesan, ikut scroll ke atas | Sama | Sama, teks 12 px, 1 baris |

**Drawer mobile:** latar Putih, navigasi vertikal, tombol tutup `x` di atas, dibuka dengan fade + geser 8 px, 200 ms. Drawer menutupi sebagian layar, bukan seluruh layar, supaya pengguna tahu masih di halaman yang sama.

### Footer storefront

- Desktop: 4 kolom (Brand, Belanja, Bantuan, Kontak).
- Tablet: **4 kolom tetap satu baris**, versi rapat — Brand 280 px, Belanja 150 px, Bantuan 170 px, Kontak 200 px, jarak antar kolom 24 px, total 872 px di dalam 926 px, ditengahkan. Tidak memakai 2×2 karena tinggi footer melonjak jadi 519 px (dua tingkat 159 px) dan memakan ruang konten; versi satu baris hanya 320–354 px. Keputusan ANDHIKA 15 Des 2026.
- Mobile: 1 kolom bertumpuk, dengan jarak 32 px antar kolom.

### Sidebar admin

- Desktop: sidebar tetap 240 px kiri, konten di kanan.
- Tablet: sidebar menyempit jadi 72 px ikon-saja (ikon Lucide 20 px + tooltip), konten melebar. Label role disembunyikan, hanya ikon yang tampil.
- Mobile: sidebar hilang, diganti topbar + drawer (ikon `menu`). Drawer berisi item navigasi yang sama, dengan ikon + label. Jangan memakai bottom tab untuk admin — admin butuh menu yang lengkap, bukan 4 tab.

---

## 3. Pola halaman per breakpoint

### 3.1 Home

- Desktop: hero split 55% teks / 45% foto arch, kategori 4 kolom, Terlaris 4 kolom, banner custom split, testimoni 3 kolom.
- Tablet: hero split tetap, tapi foto 40%, kategori 2 kolom, Terlaris 3 kolom, testimoni 2 kolom.
- Mobile: hero satu kolom (foto di atas 200 px, teks di bawah), kategori 2 kolom, Terlaris 2 kolom, banner custom satu kolom, testimoni 1 kolom. Maks 1 catatan Caveat, di banner custom.

### 3.2 Katalog (S-KTLG-01)

- Desktop: sidebar filter kiri 280 px + grid 3 kolom.
- Tablet: sidebar filter kiri 240 px + grid 2 kolom.
- Mobile: tanpa sidebar, satu pill `Filter` (ikon `funnel`) membuka bottom sheet dengan filter yang sama. Grid 2 kolom. Toolbar di atas grid tetap tampil (jumlah hasil + urutkan).

### 3.3 Detail Produk (S-KTLG-02)

- Desktop: galeri kiri 60% (sticky) + info kanan 40% (sticky).
- Tablet: galeri kiri 50% + info kanan 50%, tidak sticky (supaya scroll tidak terjebak).
- Mobile: galeri di atas (foto utama + thumbnail horizontal yang bisa di-swipe), info di bawah, CTA bar sticky di bawah 64 px (harga + tombol utama). CTA bar tidak menutupi konten — beri padding bawah 80 px di konten.

### 3.4 Editor 2D (S-CDSN-01)

- Desktop: tiga kolom — panel tool kiri 280 px, canvas tengah, panel properti kanan 280 px.
- Tablet: dua kolom — panel tool kiri 240 px, canvas tengah; panel properti jadi panel yang bisa dibuka / ditutup di kanan (drawer kecil), bukan kolom tetap.
- Mobile: canvas di atas (tinggi 60% viewport), tools di bottom sheet. Panel properti dibuka lewat tombol `Properti` di bottom sheet, bukan kolom tetap. Tombol Simpan sebagai Draft + Preview Desain tetap terlihat di atas canvas, dengan ukuran yang cukup (44 px).
- **Aturan editor mobile:** jangan memaksa tiga kolom di layar kecil. Canvas harus cukup besar untuk drag yang akurat — minimal 320 px lebar. Kalau canvas terlalu kecil untuk diedit dengan jari, tampilkan pesan `Putar HP Anda atau buka di layar yang lebih besar untuk mengedit dengan nyaman` — tapi tetap izinkan mengedit, jangan memblokir.

### 3.5 Keranjang dan Checkout (S-CART-01, S-CKOT-01)

- Desktop: konten kiri 65% + ringkasan kanan 35% (sticky, tepi scalloped).
- Tablet: konten kiri 60% + ringkasan kanan 40%, tidak sticky.
- Mobile: ringkasan jadi kartu atas (bisa dilipat / dibuka dengan tombol `Lihat Ringkasan`), konten di bawah, CTA sticky di bawah 64 px. Stepper checkout di mobile menampilkan langkah saat ini saja + `Langkah 2 dari 2`, bukan dua langkah penuh yang sempit.

### 3.6 Detail Pesanan (S-ORDR-01)

- Desktop: konten kiri (timeline + item + alamat) + ringkasan kanan (sticky).
- Tablet: satu kolom, ringkasan di atas timeline.
- Mobile: satu kolom, 3 chip status dibungkus jadi 2 baris (jangan dipaksa satu baris yang terpotong), timeline vertikal tetap, tombol aksi lebar penuh dan bertumpuk (Primary di atas, Secondary di bawah).

### 3.7 Profil (S-PROF-01)

- Desktop: sidebar profil kiri 240 px + konten kanan.
- Tablet: sidebar 200 px + konten kanan.
- Mobile: sidebar jadi tab horizontal di atas (bisa di-scroll horizontal), konten di bawah.

### 3.8 Tabel admin (S-ADM-E-02, S-ADM-E-03, S-ADM-E-04, S-ADM-S-02, S-ADM-S-03)

- Desktop: tabel penuh dengan semua kolom, header Blush Light, aksi di kanan.
- Tablet: tabel dengan scroll horizontal, header tetap terlihat saat scroll, kolom pertama (nama / nomor) tetap terlihat (sticky kiri) kalau memungkinkan.
- Mobile: **pilih satu dan konsisten di semua tabel admin:**
    - Opsi A (yang dipakai di dokumen ini): tabel jadi kartu — setiap baris jadi kartu dengan label field di kiri dan nilai di kanan, aksi di bawah kartu.
    - Opsi B: tabel dengan scroll horizontal.
    - Dokumen ini memakai **Opsi A (kartu)** untuk tabel admin di mobile, karena aksi per baris (Lihat, Ubah, Hapus) butuh target 44 px yang tidak muat di tabel sempit. Jangan memakai Opsi B di satu tabel dan Opsi A di tabel lain.
- Filter tabel di mobile: satu pill `Filter` membuka bottom sheet, sama seperti katalog.
- Pagination di mobile: tombol `Sebelumnya` / `Selanjutnya` lebar penuh, nomor halaman disembunyikan kecuali halaman saat ini (`Halaman 2 dari 5`).

### 3.9 Dashboard admin (S-ADM-E-01, S-ADM-S-01 — OPSIONAL)

- Desktop: kartu ringkasan 3–4 kolom.
- Tablet: kartu ringkasan 2 kolom.
- Mobile: kartu ringkasan 1 kolom, bertumpuk.

### 3.10 Modal dan toast

- Desktop: modal di tengah, lebar maks 560 px (form) / 720 px (preview), toast kanan atas 360 px.
- Tablet: modal lebar 90% viewport, toast kanan atas.
- Mobile: modal full-width dengan margin 16 px, tinggi maks 90% viewport, bisa di-scroll di dalam. Toast atas tengah full-width dengan margin 16 px. Bottom sheet untuk filter dan tools, bukan modal tengah.

---

## 4. Gambar dan media

1. **Foto produk:** memakai `srcset` / ukuran yang sesuai breakpoint — jangan memuat foto desktop 1200 px di HP. Foto di kartu: 190 px desktop, 150 px mobile (tinggi, lihat CMP-05). Foto hero: arch desktop, persegi lembut mobile (radius 20 px, bukan arch — arch di mobile terlalu sempit).
2. **Galeri Detail:** desktop thumbnail di bawah foto utama, mobile thumbnail horizontal yang bisa di-swipe. Foto utama bisa di-zoom dengan tap (membuka image viewer CMP-09).
3. **Gambar hilang:** placeholder CMP-18 dengan ukuran dan rasio yang sama di semua breakpoint. Jangan mengganti placeholder dengan ilustrasi di mobile.
4. **Video (kalau ada):** jangan autoplay dengan suara. Video di mobile harus bisa diputar dengan tap, dengan kontrol yang terlihat.
5. **Performance:** gambar di bawah fold memakai lazy loading. Gambar di atas fold (hero, foto utama Detail) dimuat duluan. Target load lengkap 3 detik di 4G (NFR-PRF-01, usulan awal) berlaku di semua breakpoint — cek di HP, bukan hanya di desktop.

---

## 5. Sentuh, hover, dan focus per breakpoint

|  | Desktop | Tablet | Mobile |
| --- | --- | --- | --- |
| Hover | Ada — warna, lift, shadow | Ada (dengan stylus / mouse) — tapi jangan menyembunyikan aksi di balik hover | Tidak ada — aksi utama adalah tekan |
| Tekan | Skala 0.98 | Skala 0.98 | Skala 0.98 |
| Target sentuh | Minimal 44 px (tetap) | Minimal 44 px | Minimal 44 px — jangan mengecilkan tombol di mobile untuk menghemat tempat |
| Focus ring | Maroon 2 px, terlihat | Sama | Sama (untuk keyboard eksternal / switch) |
| Tooltip | Ada saat hover | Ada saat hover / tekan lama | Tidak ada — pakai label yang terlihat, bukan tooltip |

**Aturan:** jangan menyembunyikan aksi penting di balik hover di tablet / mobile. Kalau satu aksi hanya muncul saat hover di desktop, di mobile aksi itu harus selalu terlihat (atau ada tombol `…` dengan menu aksi).

---

## 6. Teks dan konten per breakpoint

1. **Judul:** H1 56 px desktop → 40 px mobile, H2 40 px → 32 px mobile, H3 28 px → 24 px mobile. Body tetap 16 px di semua breakpoint.
2. **Teks panjang:** deskripsi produk, catatan revisi, dan alamat memakai lebar baris yang nyaman — maks 65 karakter per baris di desktop, jangan memaksa teks selebar layar di mobile (margin 16 px sudah cukup).
3. **Tabel / angka:** harga, total, dan stok tidak dipotong dengan `…` di mobile. Kalau tidak muat, bungkus ke baris berikutnya atau pakai kartu (lihat §3.8), jangan memotong angka.
4. **Breadcrumb:** desktop tampil penuh, mobile tampilkan 2 tingkat terakhir saja (`… / Katalog / [Nama Produk]`), dengan tautan kembali yang jelas.
5. **Stepper:** desktop 2 langkah penuh (`Keranjang → Data & Pengiriman`), mobile langkah saat ini + `Langkah 2 dari 2` (lihat §3.5).

---

## 7. Cek responsivitas — sebelum menyebut selesai

Cek setiap layar di tiga ukuran ini, bukan hanya di satu:

| Ukuran cek | Lebar | Contoh perangkat |
| --- | --- | --- |
| Mobile kecil | 360 px | HP Android kecil |
| Mobile besar | 390 px | iPhone |
| Tablet | 768 px | iPad portrait |
| Desktop kecil | 1024 px | Laptop kecil |
| Desktop | 1280 px | Laptop / desktop |

**Checklist per layar:**

- [ ] Tidak ada scroll horizontal yang tidak disengaja (kecuali tabel yang memang memakai scroll — dan itu sudah diputuskan di §3.8).
- [ ] Tidak ada teks / tombol yang terpotong atau bertumpuk.
- [ ] CTA utama terlihat tanpa scroll yang berlebihan (di mobile, CTA sticky di bawah sudah cukup).
- [ ] Header, footer, dan sidebar tidak menutupi konten.
- [ ] Gambar tidak pecah / tidak terpotong dengan aneh.
- [ ] Form bisa diisi dengan keyboard mobile (tipe input yang benar: email, tel, number).
- [ ] Modal dan toast tidak menutupi tombol utama.
- [ ] Target sentuh minimal 44 px di semua tombol / link / chip.

**Catatan:** Figma harus punya frame untuk Mobile, Tablet, dan Desktop untuk setiap Screen WAJIB — bukan hanya Desktop. Kalau satu Screen hanya punya frame Desktop, Screen itu belum selesai.