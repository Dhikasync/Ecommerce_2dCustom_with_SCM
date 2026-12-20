# COMPONENT-SPECIFICATION — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/03-ui-design/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** `DESIGN-SYSTEM.md` v1.0 (§6 Komponen, §13 Ikon Lucide), `PROJECT-CONTEXT.md`, `USER-FLOW.md`, `TRACEABILITY-MATRIX.md`, SRS v1.5.

**Cara membaca dokumen ini:**
- Setiap komponen punya ID `CMP-…` supaya Figma dan Blade bisa merujuk komponen yang sama tanpa salah nama.
- Setiap komponen menulis token (warna, font, radius, shadow) dari `DESIGN-SYSTEM.md`, ikon Lucide dari §13, animasi Motion dari §8, dan layar tempat komponen itu dipakai (`S-…`).
- Nama ikon Lucide ditulis persis seperti di lucide.dev (kebab-case, nama kanonis saat ini). Jangan memakai nama lama Lucide.
- Ukuran ikon: 16 px di dalam tombol / chip / teks kecil, 20 px untuk navigasi dan aksi tabel, 24 px untuk empty state dan header section.
- **Blade:** nama komponen Blade di bawah ini (`<x-button>`, `<x-input>`, dan seterusnya) adalah **usulan**, berdasarkan struktur Blade di `PROJECT-CONTEXT.md` §6. Kalau repo sudah punya nama komponen lain, pakai nama repo dan perbarui dokumen ini.

---

## 0. Aturan umum semua komponen

1. **Satu komponen, satu sumber.** Komponen yang sama di Figma dan di Blade harus punya tampilan, ukuran, dan perilaku yang sama. Kalau Figma dan Blade berbeda, yang salah adalah yang tidak mengikuti dokumen ini.
2. **Target sentuh minimal 44 × 44 px** untuk semua tombol, link, chip, swatch, kontrol stepper, tab, dan tombol pagination, di mobile dan desktop.
3. **Focus ring Maroon 2 px + offset 2 px** di semua elemen interaktif. Jangan menghapus focus ring demi estetika.
4. **Label di semua input**, di atas field, bukan hanya placeholder. Pesan error Crimson dengan ikon `circle-alert` di bawah field, ditautkan ke field-nya.
5. **Status tidak pernah warna saja:** ikon Lucide + label tertulis, di mana-mana.
6. **Ikon Lucide saja.** Tidak ada emoji sebagai ikon, tidak ada ikon gambar sendiri, tidak ada library ikon lain. Ikon adalah outline, stroke 2 px, warna `currentColor`.
7. **Satu aksi utama per layar.** Komponen tombol utama hanya satu per layar; aksi lain adalah Secondary, Ghost, atau teks.
8. **Bahasa Indonesia** untuk semua label, pesan, dan `aria-label`. Mata uang `Rp 15.000`, tanggal `28 Oktober 2026, 15:52 WIB`.

---

## CMP-01 — Buttons

**Pakai di:** semua layar `S-…`
**Blade (usulan):** `<x-button variant="primary|secondary|ghost|destructive" />`
**Figma:** komponen Button dengan varian dan status.

| Varian | Tampilan | Pakai untuk |
|---|---|---|
| Primary | Maroon `#7B1C2E`, teks putih, pill 999 px | Satu aksi utama per layar: `Tambah ke Keranjang`, `Bayar Sekarang`, `Simpan`, `Setujui` |
| Secondary | Putih, border Maroon 1 px, teks Maroon, pill | Aksi kedua: `Edit Lagi`, `Batal`, `Lihat Detail` |
| Ghost | Transparan, teks Maroon, tanpa border | Aksi tersier: `Hapus filter`, `Lewati`, tautan aksi di tabel |
| Destructive | Crimson `#B42318`, teks putih, pill | Aksi berbahaya: `Hapus`, `Batalkan Pesanan`, `Tolak` |

**Anatomi:** label Plus Jakarta Sans 16 px semibold + ikon Lucide 16 px di kiri label (opsional, pendukung saja). Tinggi minimal 44 px, padding horizontal 24 px, padding vertikal 12 px. Radius pill 999 px.

**Status:**

| Status | Tampilan |
|---|---|
| Default | Seperti varian di atas |
| Hover (desktop) | Primary → Maroon Hover `#94283D`, naik 1 px, 200 ms Motion |
| Focus | Ring Maroon 2 px + offset 2 px |
| Active / Pressed | Skala 0.98, 200 ms Motion |
| Disabled | Latar Border `#EADFDB`, teks Muted `#8A7075`, tidak bisa diklik. Tombol nonaktif tidak pernah Maroon. |
| Loading | Nonaktif, label berubah jadi `Memproses…` dengan ikon `loader-circle` berputar, bukan diam tanpa label |

**Ikon Lucide per aksi (pendukung, di kiri label):**
- Tambah ke Keranjang: `shopping-cart`
- Bayar: `credit-card`
- Simpan / Simpan sebagai Draft: `save`
- Setujui: `circle-check`
- Minta Revisi: `message-circle`
- Hapus: `trash-2`
- Ubah: `pencil`
- Unduh: `download`
- Unggah: `upload`
- Kembali: `arrow-left`
- Lanjut: `arrow-right`

**Jangan:** dua tombol Primary di satu layar, label `OK` saja untuk aksi utama, tombol ikon-saja tanpa `aria-label`, tombol nonaktif berwarna Maroon.

---

## CMP-02 — Inputs, Selects, dan Search

**Pakai di:** S-AUTH-01, S-PROF-01, S-CKOT-01, S-ADM-E-02, S-ADM-E-05, S-ADM-S-02, S-ADM-S-03, semua form admin
**Blade (usulan):** `<x-input />`, `<x-select />`, `<x-textarea />`, `<x-search />`
**Figma:** komponen Input / Select / Textarea / Search dengan status.

**Anatomi:** label Plus Jakarta Sans 14 px semibold di atas field, field tinggi 48 px, radius 12 px, Border `#EADFDB` 1 px, latar Putih, teks Body 16 px. Helper text 14 px Muted di bawah field. Error text 14 px Crimson dengan ikon `circle-alert` 16 px di bawah field.

**Status:**

| Status | Tampilan |
|---|---|
| Default | Border `#EADFDB` |
| Focus | Border Maroon + ring Maroon 2 px |
| Error | Border Crimson, error text + ikon `circle-alert` di bawah, field ditautkan ke pesan error |
| Disabled | Latar Blush Light `#FCF1F2`, teks Muted, tidak bisa diisi |
| Required | Label diakhiri tanda `*` Maroon, dengan catatan `* wajib diisi` di atas form |

**Search:** input pill 999 px, ikon `search` 20 px di kiri dalam field, tombol hapus `x` 16 px di kanan saat ada teks. Search katalog memakai debounce dan menampilkan saran saat mengetik; search tabel admin memfilter tabel yang sama tanpa pindah halaman.

**Select:** tinggi 48 px, radius 12 px, ikon `chevron-down` 20 px di kanan, opsi Plus Jakarta Sans 16 px. Select yang datanya kosong menampilkan `Tidak ada pilihan tersedia`, bukan select kosong tanpa pesan.

**Password:** input password dengan tombol lihat / sembunyikan memakai ikon `eye` / `eye-off` 20 px di kanan field, dengan `aria-label` `Lihat password` / `Sembunyikan password`.

**Jangan:** placeholder sebagai pengganti label, label di dalam field yang hilang saat mengetik, pesan error tanpa ikon dan tanpa penunjuk field, select tanpa opsi kosong yang jelas.

---

## CMP-03 — Quantity Stepper

**Pakai di:** S-KTLG-02, S-CART-01
**Blade (usulan):** `<x-quantity-stepper />`
**Figma:** komponen Quantity Stepper dengan status MOQ.

**Anatomi:** tombol minus (ikon `minus` 16 px) — angka jumlah (Plus Jakarta Sans 16 px semibold, lebar tetap supaya tidak bergeser) — tombol plus (ikon `plus` 16 px). Tinggi 44 px, radius 12 px, Border `#EADFDB`, latar Putih. Tombol minus / plus 44 × 44 px.

**Aturan MOQ:**
- Jumlah di bawah MOQ: tampilkan peringatan Amber dengan ikon `triangle-alert` 16 px + label, misal `Minimal pembelian 100 pcs untuk produk ini`, dan nonaktifkan CTA utama sampai MOQ terpenuhi.
- MOQ juga ditampilkan di baris harga, misal `Mulai Rp 15.000 · MOQ 100 pcs`.
- Tombol minus nonaktif saat jumlah sudah di MOQ (tidak bisa turun di bawah MOQ). Tombol plus nonaktif saat jumlah sudah di stok Tersedia.
- Mengubah jumlah memperbarui subtotal dengan fade Motion 200 ms. Harga tidak pernah dianimasikan dengan angka berjalan.

**Jangan:** stepper tanpa label MOQ, jumlah yang bisa di bawah MOQ lalu ditolak diam-diam di checkout, angka jumlah yang bergeser lebarnya saat berubah.

---

## CMP-04 — Variant Swatches

**Pakai di:** S-KTLG-02, S-CDSN-01
**Blade (usulan):** `<x-variant-swatches />`
**Figma:** komponen Variant Swatch (warna, ukuran, material).

**Anatomi:**
- Swatch warna: lingkaran 32 px, dengan border 1 px, target sentuh 44 × 44 px.
- Pill ukuran / material: pill 999 px, tinggi 44 px, padding horizontal 16 px, teks 14 px.
- Thumbnail varian: 44 × 44 px, radius 8 px.

**Status:**
- Dipilih: ring Maroon 2 px + ikon `check` 16 px (untuk swatch warna, ikon di tengah swatch; untuk pill, ikon di kiri label).
- Stok habis: dicoret, teks Muted, tidak bisa dipilih, dengan `aria-label` `Stok habis`.
- Hover: border Maroon.

**Perilaku:** mengubah varian memperbarui harga, stok, dan foto tanpa reload halaman, dengan fade Motion 200 ms. Kalau varian yang dipilih membuat stok 0, CTA utama berubah jadi `Stok Habis` dan nonaktif.

**Jangan:** swatch tanpa label (warna harus punya nama, misal `Maroon`, `Ivory`, di bawah atau di tooltip), varian stok habis yang masih bisa diklik, perubahan varian yang me-reload halaman penuh.

---

## CMP-05 — Product Card, Ready-Made

**Pakai di:** S-KTLG-01
**Blade (usulan):** `<x-product-card type="ready" />`
**Figma:** komponen Product Card / Ready-Made.

**Anatomi (desktop 280 px lebar, mobile 260 px):**
- Foto atas, image-first, tinggi 190 px desktop / 150 px mobile, radius atas 20 px, foto mengisi penuh area.
- Badge di foto, kiri atas: `Baru` / `Terlaris` / diskon, pill, Dusty Rose atau Maroon, teks putih 12 px. Maks 1 badge per kartu.
- Nama produk, Fraunces 20 px, 2 baris maks, di bawah foto.
- Rating: ikon `star` 16 px Gold + angka + jumlah ulasan, 14 px Muted.
- Harga di hang-tag: kanan bawah foto, overlap maks 12 px, latar Putih, teks harga Maroon Plus Jakarta Sans semibold 16 px.
- CTA di bawah: tombol Primary `Tambah ke Keranjang` dengan ikon `shopping-cart` 16 px, lebar penuh kartu.

**Status:**
- Hover (desktop): kartu naik 4 px, shadow menebal, 200 ms Motion (lid-lift).
- Stok habis: foto tetap tampil, CTA berubah jadi `Stok Habis`, nonaktif, latar Border.
- Gambar hilang: placeholder abu-abu CMP-18, bukan foto pengganti.
- Loading: skeleton CMP-16, bukan kartu kosong.

**Jangan:** badge sale merah di mana-mana, harga di dalam foto yang menutupi produk, CTA yang bukan Primary, kartu tanpa foto.

---

## CMP-06 — Product Card, Custom

**Pakai di:** S-KTLG-01
**Blade (usulan):** `<x-product-card type="custom" />`
**Figma:** komponen Product Card / Custom.

**Anatomi:** sama seperti CMP-05, ditambah:
- Wax-seal badge `Custom` di kiri atas foto: lingkaran bergerigi Maroon dengan ikon `gift` 16 px Gold, atau teks `Custom` putih 12 px.
- Harga menampilkan `Mulai Rp …` karena harga final tergantung varian / desain.
- CTA: tombol Primary `Kustomisasi Desain` dengan ikon `pencil` 16 px, bukan `Tambah ke Keranjang`, karena produk custom harus lewat editor dan Preview dulu.
- Catatan Caveat opsional, maks 1 per kartu, misal `Buat hadiahmu sendiri`, 22 px Caveat, Muted.

**Jangan:** CTA `Tambah ke Keranjang` di kartu custom, wax seal di produk jadi, harga final yang dikarang sebelum desain dibuat.

---

## CMP-07 — Badges dan Status Chips

**Pakai di:** semua layar, terutama S-ORDR-01, S-ADM-E-03, S-ADM-E-04, S-ADM-S-02, S-ADM-S-03
**Blade (usulan):** `<x-status-chip status="..." />`, `<x-badge />`
**Figma:** komponen Status Chip dengan varian status.

**Anatomi:** pill 999 px, padding horizontal 12 px, tinggi 28 px, teks 12 px semibold, ikon Lucide 16 px di kiri label. Selalu ikon + label, tidak pernah warna saja.

**Pemetaan status → warna + ikon:**

| Domain | Status | Warna | Ikon Lucide |
|---|---|---|---|
| Pesanan | Menunggu Pembayaran | Amber `#C98A1B` | `clock` |
| Pesanan | Menunggu Validasi / Menunggu Revisi Desain | Info `#5B7FA3` | `clock` |
| Pesanan | Diproses / Sedang Dicetak | Info `#5B7FA3` | `package` |
| Pesanan | Siap Kirim | Info `#5B7FA3` | `package` |
| Pesanan | Dikirim | Info `#5B7FA3` | `truck` |
| Pesanan | Selesai | Sage `#5F8A6E` | `circle-check` |
| Pesanan | Dibatalkan | Muted `#8A7075` | `x` |
| Pembayaran | Lunas | Sage `#5F8A6E` | `circle-check` |
| Pembayaran | Menunggu Pembayaran | Amber `#C98A1B` | `clock` |
| Pembayaran | Gagal / Kedaluwarsa | Crimson `#B42318` | `circle-x` |
| Desain | Menunggu Validasi | Info `#5B7FA3` | `clock` |
| Desain | Disetujui | Sage `#5F8A6E` | `circle-check` |
| Desain | Perlu Revisi | Amber `#C98A1B` | `message-circle` |
| Desain | Kedaluwarsa | Crimson `#B42318` | `circle-x` |
| Stok | Aman | Sage `#5F8A6E` | `circle-check` |
| Stok | Menipis | Amber `#C98A1B` | `triangle-alert` |
| Stok | Habis | Crimson `#B42318` | `circle-x` |

**Badge produk (bukan status):** `Baru`, `Terlaris`, diskon — pill, Dusty Rose atau Maroon, teks putih 12 px, tanpa ikon, maks 1 per kartu.

**Jangan:** chip status tanpa ikon, chip status dengan warna yang tidak ada di tabel ini, status baru yang dikarang di satu layar tanpa ditambahkan ke SRS dan ke tabel ini.

---

## CMP-08 — Toasts

**Pakai di:** semua layar, setelah aksi yang mengubah data
**Blade (usulan):** `<x-toast />` (dirender dari session / JS)
**Figma:** komponen Toast dengan varian.

**Anatomi:** kartu putih, radius 20 px, shadow kartu, padding 16 px, ikon Lucide 20 px di kiri, pesan Plus Jakarta Sans 14 px, tombol tutup `x` 16 px di kanan. Lebar maks 360 px desktop. Posisi kanan atas desktop, atas tengah full-width dengan margin 16 px di mobile.

**Varian:**

| Varian | Ikon | Warna ikon |
|---|---|---|
| Success | `circle-check` | Sage `#5F8A6E` |
| Warning | `triangle-alert` | Amber `#C98A1B` |
| Error | `circle-alert` | Crimson `#B42318` |
| Info | `info` | Info `#5B7FA3` |

**Perilaku:** masuk dengan fade + naik 8 px, 200 ms Motion. Hilang otomatis 4 detik, dengan tombol tutup. Tautan aksi hanya kalau pengguna bisa undo atau melihat hasilnya, misal `Ditambahkan ke Keranjang` dengan tautan `Lihat Keranjang`. Pesan Bahasa Indonesia, ramah dan bisa ditindaklanjuti, misal `Desainmu sudah disimpan sebagai draft.` bukan kode saja.

**Jangan:** toast tanpa tombol tutup, toast yang menutupi tombol utama, toast error tanpa penjelasan apa yang harus dilakukan pengguna.

---

## CMP-09 — Modals

**Pakai di:** semua layar yang butuh konfirmasi, form singkat, preview, atau image viewer
**Blade (usulan):** `<x-modal />`
**Figma:** komponen Modal dengan varian ukuran.

**Anatomi:** di tengah layar, radius 20 px, latar Putih, lebar maks 560 px untuk form / konfirmasi, 720 px untuk preview, padding 24 px. Backdrop Deep Maroon 40% opacity. Header: judul Fraunces 28 px + tombol tutup `x` 20 px di kanan atas. Footer: tombol Secondary `Batal` di kiri, tombol Primary / Destructive di kanan.

**Perilaku:** dibuka dengan fade + naik 8 px, 200 ms Motion. Fokus terjebak di dalam modal, Escape menutupnya, klik backdrop menutupnya (kecuali modal yang datanya belum disimpan — tampilkan konfirmasi dulu). Setelah ditutup, fokus kembali ke elemen yang membukanya.

**Varian:**
- Konfirmasi: judul + 1 paragraf + 2 tombol. Contoh: `Batalkan pesanan ini?` dengan tombol `Ya, Batalkan` (Destructive) dan `Kembali`.
- Form singkat: misal Input Resi, Atur Min. Stok, Tambah Alamat — form di dalam modal mengikuti CMP-02.
- Preview: Preview Desain (S-CDSN-02) bisa sebagai modal besar atau halaman; kalau modal, lebar 720 px dan tombol `Tambahkan ke Keranjang` di footer.
- Image viewer: foto produk diperbesar, dengan tombol tutup dan navigasi galeri `chevron-left` / `chevron-right`.

**Jangan:** modal tanpa tombol tutup yang terlihat, modal yang menutupi seluruh layar di desktop, modal bertumpuk (modal di atas modal).

---

## CMP-10 — Empty States

**Pakai di:** S-KTLG-01, S-CART-01, S-ORDR-01, semua daftar admin yang kosong
**Blade (usulan):** `<x-empty-state />`
**Figma:** komponen Empty State dengan varian.

**Anatomi:** ilustrasi hadiah lembut gaya garis Maroon / Rose / Gold (bukan kartun, bukan foto stok), tinggi maks 160 px, di tengah. Judul Fraunces 28 px di bawah ilustrasi. Satu baris pendukung Plus Jakarta Sans 16 px Muted. Satu aksi utama Primary di bawahnya.

**Contoh:**
- Keranjang kosong: ilustrasi tas belanja kosong, judul `Keranjangmu masih kosong`, pendukung `Yuk, cari hadiah yang pas buat orang tersayang.`, aksi `Jelajahi Katalog` (ikon `shopping-bag`).
- Pencarian tanpa hasil: judul `Produk tidak ditemukan`, pendukung `Coba kata kunci lain atau reset filter.`, aksi `Reset Filter` (ikon `refresh-cw`).
- Pesanan kosong: judul `Belum ada pesanan`, pendukung `Pesananmu akan muncul di sini setelah checkout.`, aksi `Belanja Sekarang`.
- Tabel admin kosong: judul dan aksi yang sama, tanpa ilustrasi besar — tabel kosong menampilkan baris empty state dengan ikon `package` 24 px Muted + pesan + aksi.

**Jangan:** tabel kosong tanpa pesan, `Tidak ada data` saja tanpa aksi, ilustrasi kartun di semua empty state, empty state tanpa aksi yang jelas.

---

## CMP-11 — Skeleton Loaders

**Pakai di:** S-KTLG-01, S-KTLG-02, S-ORDR-01, semua tabel admin, S-CDSN-02
**Blade (usulan):** `<x-skeleton type="card|table|detail" />`
**Figma:** komponen Skeleton dengan varian bentuk.

**Anatomi:** bentuk sama persis seperti konten aslinya (blok gambar di atas untuk kartu, garis-garis untuk nama / harga / CTA di bawahnya, baris tabel dengan kolom yang sama). Shimmer Blush Light `#FCF1F2` ke Border `#EADFDB`, memakai CSS, bukan Motion. Radius sama seperti konten aslinya.

**Perilaku:** skeleton menempati ruang yang sama dengan konten aslinya, supaya tidak ada layout shift. Setelah konten termuat, skeleton diganti konten asli dengan fade Motion 200 ms.

**Jangan:** spinner generik untuk daftar produk, tabel, atau detail. Spinner hanya boleh untuk aksi singkat yang tidak punya bentuk konten, misal tombol yang sedang memproses, dan itu pun dengan label `Memproses…`.

---

## CMP-12 — Stepper

**Pakai di:** S-CKOT-01, S-ORDR-01, S-ADM-E-03
**Blade (usulan):** `<x-stepper />`
**Figma:** komponen Stepper dengan varian.

**Anatomi:** garis progress pita gold 1 px, langkah selesai terisi Maroon dengan ikon `check` 16 px putih, langkah saat ini outline Maroon dengan angka / ikon, langkah berikutnya Border dengan angka Muted. Label di bawah setiap langkah, Plus Jakarta Sans 14 px, langkah saat ini semibold Maroon.

**Varian:**
- Checkout: `Keranjang → Data & Pengiriman` — **2 langkah**. `Pembayaran` tidak dijadikan langkah karena Midtrans Snap berupa pop-up (SI-01), dan `Selesai` adalah status pesanan, bukan langkah checkout. Lihat `SCREEN-SPECIFICATION.md` §10.
- Lacak pesanan: timeline vertikal, ikon + label + tanggal WIB di setiap langkah, tidak pernah warna saja. Langkah yang sudah lewat terisi Maroon, langkah saat ini outline Maroon, langkah berikutnya Muted. 6 slot untuk pesanan custom (`Pesanan Dibuat → Validasi Desain → Pembayaran → Produksi → Dikirim → Selesai`), 5 slot untuk produk jadi (tanpa `Validasi Desain`); aturan sub-teks di `SCREEN-SPECIFICATION.md` §11.
- Validasi custom: `Desain Dikirim → Validasi → Disetujui → Pembayaran`

**Perilaku:** pindah langkah dengan garis pita gold bergerak ke langkah berikutnya, 200 ms Motion. Langkah selesai tidak bisa diklik kembali kecuali memang bisa diulang (misal kembali ke Keranjang dari Checkout).

**Jangan:** stepper tanpa label, stepper yang hanya warna tanpa ikon / angka, stepper yang menunjukkan langkah yang tidak bisa dicapai pengguna.

---

## CMP-13 — Tabs

**Pakai di:** S-KTLG-02 (Deskripsi / Detail / Pengiriman), S-PROF-01, semua section admin
**Blade (usulan):** `<x-tabs />`
**Figma:** komponen Tabs.

**Anatomi:** gaya underline, underline Maroon 2 px untuk tab aktif, teks Maroon semibold 16 px. Tab nonaktif Muted 16 px. Tinggi sentuh 44 px, padding horizontal 16 px. Konten di bawah tanpa reload halaman kalau memungkinkan.

**Perilaku:** pindah tab dengan fade Motion 200 ms. Tab yang isinya kosong menampilkan empty state CMP-10 di dalam konten tab, bukan tab yang hilang.

**Jangan:** tab tanpa konten, tab yang me-reload halaman penuh tanpa alasan, tab aktif yang tidak bisa dibedakan dari nonaktif kecuali dengan warna saja (harus ada underline + bobot font).

---

## CMP-14 — Table

**Pakai di:** S-ADM-E-02, S-ADM-E-03, S-ADM-E-04, S-ADM-S-02, S-ADM-S-03, S-ORDR-01 (riwayat)
**Blade (usulan):** `<x-table />`
**Figma:** komponen Table dengan varian.

**Anatomi:** header Blush Light `#FCF1F2` dengan teks Maroon 14 px semibold, baris Putih, divider baris Border `#EADFDB` 1 px, teks sel 14 px. Hover baris Blush Light. Header yang bisa diurutkan menampilkan ikon `arrow-down-up` 16 px, dan saat diurutkan menampilkan `chevron-up` / `chevron-down` sesuai arah.

**Fitur:** filter di atas tabel (CMP-02 Search + Select), pagination CMP-15 di bawah tabel, baris empty state CMP-10 kalau tidak ada data, skeleton CMP-11 saat memuat. Aksi per baris di kolom kanan: tombol Ghost dengan ikon (`eye` Lihat, `pencil` Ubah, `trash-2` Hapus) + `aria-label` Bahasa Indonesia, atau menu `ellipsis-vertical` 20 px untuk aksi yang banyak.

**Kolom yang wajib ada per tabel (jangan dikarang kolom baru tanpa SRS):**
- Produk: Nama, Kategori, Jenis, Harga, Stok Tersedia, Status, Aksi.
- Validasi: Preview, Produk, User, Waktu Submit, Hari Menunggu, Status, Aksi.
- Pesanan: Nomor Pesanan, User, Total, Status, Tanggal, Aksi.
- Stok: Varian / SKU, Fisik, Reservasi, Tersedia, Minimum, Status, Aksi.
- PO: Nomor PO, Distributor, Total, Status, Tanggal, Aksi.

**Jangan:** tabel tanpa header yang jelas, tabel yang melebar melebihi konten di mobile (pakai scroll horizontal dengan header yang tetap terlihat, atau kartu di mobile — pilih satu dan konsisten), aksi tanpa `aria-label`.

---

## CMP-15 — Pagination

**Pakai di:** S-KTLG-01, semua tabel admin
**Blade (usulan):** `<x-pagination />`
**Figma:** komponen Pagination.

**Anatomi:** tombol pill 999 px, tinggi 44 px, min lebar 44 px. Halaman saat ini terisi Maroon dengan teks putih. Halaman lain Border dengan teks Maroon. Tombol `Sebelumnya` dengan ikon `chevron-left` 16 px + label, tombol `Selanjutnya` dengan label + ikon `chevron-right` 16 px.

**Perilaku:** pindah halaman tanpa reload penuh kalau memungkinkan, dengan skeleton CMP-11 saat memuat. Label Bahasa Indonesia, bukan ikon saja. Jumlah hasil ditampilkan di atas pagination, misal `Menampilkan 1–10 dari 24 produk`.

**Jangan:** pagination tanpa label halaman saat ini, tombol prev / next yang hanya ikon tanpa `aria-label`, pagination yang hilang saat hanya ada 1 halaman (tampilkan tetap, dengan tombol nonaktif, supaya layout tidak bergeser — atau sembunyikan dengan catatan di dokumen ini; pilih satu dan konsisten di semua tabel).

---

## CMP-16 — Voucher Card

**Pakai di:** S-CKOT-01, S-ADM-E-05
**Blade (usulan):** `<x-voucher-card />`
**Figma:** komponen Voucher Card.

**Anatomi:** tepi scalloped / tiket, latar Blush `#F7E3E5`, radius 20 px. Kode voucher Maroon Plus Jakarta Sans semibold 16 px, diskon dan kedaluwarsa 14 px di bawahnya, aksi `Salin` (ikon `copy` 16 px) dan `Pakai` (tombol Secondary) di kanan. Status dipakai: ikon `circle-check` Sage + label `Dipakai`.

**Perilaku:** input voucher di checkout mengikuti CMP-02, dengan tombol `Pakai`. Voucher yang tidak valid menampilkan error CMP-02 dengan ikon `circle-alert`. Voucher yang dipakai menampilkan chip di ringkasan dengan tombol hapus `x`.

**Catatan:** voucher adalah OPSIONAL (FR-CKOT-03). Kartu harus menangani status tanpa voucher dengan baik: tampilkan `Tidak ada voucher tersedia` dengan empty state kecil, bukan kartu kosong.

**Jangan:** kartu voucher tanpa kedaluwarsa yang jelas, diskon yang tidak menampilkan syarat minimum belanja (kalau ada di SRS — kalau tidak ada, jangan dikarang).

---

## CMP-17 — Countdown Timer

**Pakai di:** S-ORDR-01 (batas bayar), S-CDSN-01 / S-ORDR-01 (batas revisi)
**Blade (usulan):** `<x-countdown />`
**Figma:** komponen Countdown Timer.

**Anatomi:** angka besar Plus Jakarta Sans semibold 20 px, teks Maroon, dengan ikon `clock` 20 px di kiri dan label di atasnya, misal `Sisa waktu pembayaran: 23:12:45`. Di bawah angka, tampilkan juga tanggal / jam tenggat biasa, misal `Berakhir 9 Desember 2026, 15:52 WIB`, supaya pengguna yang melewatkan hitung mundur tetap tahu tenggatnya.

**Status:**
- Normal (> 1 jam): Maroon, ikon `clock`.
- Mendesak (< 1 jam): Amber, ikon `triangle-alert` + label `Segera berakhir`.
- Kedaluwarsa: Crimson, ikon `circle-x` + label `Waktu habis`, bukan nol diam-diam.

**Perilaku:** hitung mundur diperbarui tiap detik di sisi klien, tapi tenggat sebenarnya ditentukan server (WIB). Harga dan hitung mundur tidak pernah dianimasikan dengan angka berjalan; hanya angka yang berubah.

**Jangan:** timer tanpa tanggal tenggat, timer yang hanya menampilkan jam tanpa hari kalau tenggat > 24 jam, timer yang berhenti di 00:00:00 tanpa status kedaluwarsa.

---

## CMP-18 — Missing Image Placeholder

**Pakai di:** semua area gambar (kartu produk, galeri, thumbnail, preview)
**Blade (usulan):** `<x-image-placeholder />`
**Figma:** komponen Missing Image Placeholder.

**Anatomi:** blok abu-abu polos, latar Border `#EADFDB`, ukuran dan rasio aspek sama seperti area gambarnya, radius sama seperti gambar aslinya. Tidak ada elemen `<img>`, tidak ada ikon gambar rusak, tidak ada ilustrasi stok, tidak ada foto pengganti.

**Aksesibilitas:** beri `alt` / `aria-label` yang menjelaskan bahwa gambar tidak tersedia, misal `Gambar produk tidak tersedia`.

**Catatan:** placeholder ini bukan pengganti foto produk. Kalau foto produk seharusnya ada tapi belum diunggah Admin, itu tetap masalah data yang harus diperbaiki di S-ADM-E-02, bukan ditutupi dengan ilustrasi.

---

## CMP-19 — Header Storefront

**Pakai di:** semua halaman storefront
**Blade (usulan):** layout `layouts/storefront.blade.php` + `<x-storefront-header />`
**Figma:** komponen Header / Storefront.

**Anatomi desktop (72 px, sticky, Ivory, hairline Gold 1 px di bawah):**
- Kiri: wordmark Nichibag.id, Fraunces 28 px, Maroon.
- Tengah: navigasi Beranda (`house`), Katalog (`store`), Kustom (`gift`), Tentang, Bantuan — teks 16 px, aktif Maroon semibold + underline Gold.
- Kanan: search pill (ikon `search` 20 px), akun (ikon `user` 20 px, dengan `aria-label` `Akun saya`), keranjang (ikon `shopping-cart` 20 px + badge jumlah Maroon), notifikasi (ikon `bell` 20 px + badge jumlah belum dibaca Maroon).
- Di atas header: announcement bar Deep Maroon, teks putih 12–14 px, satu pesan singkat. Announcement bar ikut scroll ke atas; hanya header utama yang sticky.

**Mobile (64 px, sticky):** wordmark kiri, ikon `search`, `shopping-cart`, dan `menu` 20 px kanan. Navigasi masuk ke drawer, bukan baris tab kedua. Drawer: latar Putih, navigasi vertikal, tombol tutup `x` di atas.

**Badge jumlah:** lingkaran Maroon 20 px, teks putih 12 px semibold, di kanan atas ikon. Jumlah 0: badge disembunyikan, bukan `0`.

**Jangan:** header yang berbeda-beda per halaman, search bar penuh yang membuat header padat, badge jumlah yang menampilkan `0`.

---

## CMP-20 — Footer Storefront

**Pakai di:** semua halaman storefront
**Blade (usulan):** `<x-storefront-footer />`
**Figma:** komponen Footer / Storefront.

**Anatomi:** latar Deep Maroon `#3B0A16`, teks Putih dan Blush. Desktop 4 kolom: Brand + cerita singkat, Belanja (Katalog, Kustom, Keranjang), Bantuan (Cara Belanja, Lacak Pesanan, Hubungi Kami), Kontak (alamat toko, ikon `phone` + nomor, ikon `mail` + email, ikon `map-pin` + alamat). Mobile 1 kolom bertumpuk. Baris bawah: mark pembayaran dan pengiriman dalam satu baris yang tenang, bukan dinding logo, + copyright.

**Jangan:** footer dengan dinding link yang padat, logo pembayaran yang besar dan berwarna-warni, footer yang berbeda per halaman.

---

## CMP-21 — Sidebar Admin

**Pakai di:** semua halaman admin
**Blade (usulan):** layout `layouts/admin.blade.php` + `<x-admin-sidebar />`
**Figma:** komponen Sidebar / Admin.

**Anatomi:** lebar tetap 240 px, latar Deep Maroon `#3B0A16`, tinggi penuh. Atas: wordmark + label role (`Admin Ecommerce` / `Admin SCM`), teks Putih 14 px. Tengah: item navigasi vertikal, ikon Lucide 20 px + label 16 px, item aktif latar Maroon Hover `#94283D` + teks putih semibold, item nonaktif teks Blush. Bawah: tombol Keluar (ikon `log-out` 20 px + label `Keluar`).

**Item navigasi — Admin Ecommerce:** Dashboard (`layout-dashboard`, OPSIONAL), Produk & Kategori (`package`), Template Desain (`layers`), Validasi Desain (`circle-check`, dengan badge jumlah menunggu), Antrian Pesanan & Produksi (`shopping-bag`), Permohonan Pembatalan (`undo-2`, OPSIONAL, dengan badge jumlah menunggu), Kurir & Ongkir (`truck`), Voucher (`percent`, OPSIONAL).

**Item navigasi — Admin SCM:** Dashboard SCM (`layout-dashboard`, OPSIONAL), Stok Gudang & Kartu Stok (`boxes`), Purchase Order (PO) (`file-text`), Data Distributor (`users`), Laporan Keuangan (`chart-line`, OPSIONAL).

**Jangan:** sidebar yang berbeda per halaman admin, menu role lain yang tampil di sidebar ini, item menu tanpa ikon, badge jumlah yang menampilkan `0`.

---

## CMP-22 — Editor 2D (Canvas, Toolbar, Layers, Properties)

**Pakai di:** S-CDSN-01, S-CDSN-02
**Blade (usulan):** `<x-editor-canvas />`, `<x-editor-toolbar />`, `<x-editor-layers />`, `<x-editor-properties />`
**Figma:** komponen Editor 2D dengan panel.

**Anatomi desktop:** panel tool kiri 280 px, canvas tengah di latar Blush Light `#FCF1F2`, panel properti kanan 280 px untuk elemen yang dipilih. Frame canvas radius 24 px, Putih, shadow lembut. Mobile: canvas di atas, tools di bottom sheet.

**Toolbar kiri:** Tambah Teks (ikon `type`), Unggah Gambar (ikon `upload`), Template (ikon `layers`), Lapisan (ikon `layers`). Setiap tool 44 × 44 px, dengan label di bawah ikon (12 px) atau tooltip.

**Canvas:** area cetak yang jelas dengan garis batas. Elemen yang dipilih menampilkan handle yang jelas. Elemen di luar area cetak saat drag / resize / rotate kembali ke posisi valid terakhir dengan peringatan (toast CMP-08, ikon `triangle-alert`).

**Panel properti kanan:** posisi, ukuran, warna, font (daftar font dari TBD-06 — jangan memakai font picker bebas), rotasi, lapisan (naik / turun, ikon `arrow-up` / `arrow-down`), hapus (ikon `trash-2`).

**Panel lapisan:** daftar elemen dengan ikon per jenis (teks `type`, gambar `image`), nama elemen, tombol mata `eye` / `eye-off` untuk sembunyikan, dan drag untuk urutan.

**Header editor (hanya-baca):** nama produk, varian, jumlah, MOQ, label SLA, tombol Simpan sebagai Draft (ikon `save`, Ghost) + Preview Desain (ikon `eye`, Primary) di atas panel kanan. Tambah ke Keranjang hanya lewat Preview (S-CDSN-02), tidak ada di editor.

**Perilaku:** canvas diperbarui dalam 500 ms (NFR-PRF-02, usulan awal). Preview dirender dalam 5 detik (NFR-PRF-03, usulan awal). Simpan sebagai Draft kapan saja, dengan toast sukses.

**Jangan:** varian dan jumlah yang bisa diubah di editor, tombol Tambah ke Keranjang di editor, font picker bebas, area cetak yang tidak jelas batasnya.

---

## Keterlacakan — komponen → Screen → FR

| Komponen | Screen utama | FR utama |
|---|---|---|
| CMP-01 Buttons | Semua | Semua |
| CMP-02 Inputs / Selects / Search | S-AUTH-01, S-PROF-01, S-CKOT-01, semua form admin | FR-AUTH-01–04, FR-PROF-01, FR-CKOT-01 |
| CMP-03 Quantity Stepper | S-KTLG-02, S-CART-01 | FR-KTLG-02, FR-CART-01 |
| CMP-04 Variant Swatches | S-KTLG-02, S-CDSN-01 | FR-KTLG-02, FR-CDSN-02 |
| CMP-05 Product Card Ready | S-KTLG-01 | FR-KTLG-01 |
| CMP-06 Product Card Custom | S-KTLG-01 | FR-KTLG-01, FR-KTLG-02 |
| CMP-07 Badges / Status Chips | S-ORDR-01, S-ADM-E-03, S-ADM-E-04, S-ADM-S-02, S-ADM-S-03 | FR-ORDR-01, FR-CDSN-05, FR-SCM-01 |
| CMP-08 Toasts | Semua | Semua |
| CMP-09 Modals | Semua | Semua |
| CMP-10 Empty States | S-KTLG-01, S-CART-01, S-ORDR-01, semua daftar admin | FR-KTLG-01, FR-CART-01, FR-ORDR-01 |
| CMP-11 Skeleton Loaders | S-KTLG-01, S-KTLG-02, S-ORDR-01, semua tabel admin | FR-KTLG-01, FR-KTLG-02, FR-ORDR-01 |
| CMP-12 Stepper | S-CKOT-01, S-ORDR-01, S-ADM-E-03 | FR-CKOT-01, FR-ORDR-01, FR-CDSN-05 |
| CMP-13 Tabs | S-KTLG-02, S-PROF-01, section admin | FR-KTLG-02, FR-PROF-01 |
| CMP-14 Table | Semua tabel admin, S-ORDR-01 | FR-PROD-01, FR-ORDR-03, FR-SCM-01–03 |
| CMP-15 Pagination | S-KTLG-01, semua tabel admin | FR-KTLG-01, FR-PROD-01, FR-SCM-01 |
| CMP-16 Voucher Card | S-CKOT-01, S-ADM-E-05 | FR-CKOT-02, FR-CKOT-03 (OPSIONAL) |
| CMP-17 Countdown Timer | S-ORDR-01, S-CDSN-01 | FR-PAYM-01, FR-CDSN-05 |
| CMP-18 Missing Image Placeholder | Semua area gambar | FR-KTLG-01, FR-KTLG-02 |
| CMP-19 Header Storefront | Semua storefront | FR-KTLG-01, FR-CART-01 |
| CMP-20 Footer Storefront | Semua storefront | — (bukan FR, chrome) |
| CMP-21 Sidebar Admin | Semua admin | FR-DASH-01–02 (OPSIONAL, untuk dashboard) |
| CMP-22 Editor 2D | S-CDSN-01, S-CDSN-02 | FR-CDSN-02–04 |

Keterlacakan lengkap FR → UC → Screen → Test ada di `TRACEABILITY-MATRIX.md`.
