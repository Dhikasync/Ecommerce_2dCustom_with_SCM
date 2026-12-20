# USER-ANALYSIS — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/01-project-foundation/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** SRS v1.5 Bab 2 Tabel 5 Kategori Pengguna, Bab 4 UC-01–UC-57, dan `PROJECT-CONTEXT.md` di folder yang sama.

**Catatan penting — apa dokumen ini dan apa bukan:**
Dokumen ini adalah analisis aktor dari dokumen, bukan hasil wawancara atau survei. SRS v1.5 tidak berisi data wawancara, persona dengan umur / pekerjaan / demografi, atau hasil usability test. Karena itu dokumen ini **tidak mengarang persona**. Tidak ada nama, umur, jenis kelamin, pekerjaan, atau kebiasaan fiktif di sini.

Yang dianalisis hanya yang ada di SRS: siapa aktornya, apa yang bisa dan tidak bisa dilakukan, kebutuhan apa yang harus dipenuhi UI, dan risiko apa yang muncul dari aturan bisnisnya. Kalau nanti ada riset user nyata, hasilnya ditambahkan sebagai lampiran terpisah, bukan dengan mengubah analisis ini diam-diam.

---

## 1. Ringkasan aktor

Ada **4 aktor manusia** dan **4 aktor sistem**. Distributor **bukan** pengguna, karena tidak punya akses ke sistem.

| Aktor | Jenis | Peran inti |
|---|---|---|
| Guest | Manusia, Utama | Menjelajah katalog, detail, dan filter. Mendaftar dan login. |
| User | Manusia, Utama | Pelanggan terdaftar dan terverifikasi. Mendesain, membeli, membayar, melacak. |
| Admin Ecommerce | Manusia, Utama | Menjual: produk, template, validasi desain, pesanan, produksi, pengiriman. |
| Admin SCM | Manusia, Utama | Rantai pasok: stok, PO, distributor, laporan keuangan. |
| Midtrans | Sistem, Sekunder | Payment gateway. Memproses pembayaran dan mengirim konfirmasi hasil. |
| RajaOngkir | Sistem, Sekunder | Tarif ongkir, lokasi, data pelacakan. |
| Layanan Email (SMTP) | Sistem, Sekunder | Mengirim email verifikasi, reset, dan notifikasi. |
| Scheduler | Sistem, Sekunder | Proses berbasis waktu (FR-SYS-01). |

**Prioritas SRS:** Kategori yang paling penting untuk dipenuhi adalah **User dan Admin Ecommerce**, karena keduanya menggerakkan alur penjualan dari desain sampai pengiriman. Itu bukan berarti Admin SCM boleh diabaikan, tapi kalau harus memilih urutan, jalur User → Admin Ecommerce dulu, SCM mengikuti.

---

## 2. Guest — pengunjung belum login

### Definisi SRS
Pengunjung yang belum login. Bisa menjelajah katalog, detail, dan filter, mendaftar, login, dan reset password. Fitur lain memerlukan login (SRS Bab 2 Tabel 5).

### Use Case Guest
| UC | Nama | FR |
|---|---|---|
| UC-02 | Registrasi User | FR-AUTH-02 |
| UC-12 | Lihat Katalog | FR-KTLG-01 |
| UC-13 | Lihat Detail Produk | FR-KTLG-02 |
| UC-14 | Cari dan Filter Produk | FR-KTLG-03 |

Login User (UC-03) dan Verifikasi Email (UC-05) adalah transisi dari Guest menjadi User, jadi Guest harus bisa menemukannya dengan mudah dari header di semua halaman storefront.

### Tujuan utama
1. Menemukan produk yang cocok dengan cepat, tanpa harus login dulu.
2. Memahami beda produk jadi dan produk custom, termasuk harga mulai dari varian termurah, MOQ, dan stok.
3. Mendaftar dengan hambatan sekecil mungkin kalau akhirnya memutuskan membeli atau mendesain.

### Kebutuhan UI
- Katalog bisa dibuka tanpa login, dengan foto, nama, harga `Mulai Rp …`, badge `Custom` hanya untuk produk custom, dan status stok.
- Detail produk menampilkan varian (ukuran / warna / ketebalan), harga varian yang dipilih, stok tersedia, dan MOQ. Kalau stok 0 atau kurang, tombol tambah keranjang nonaktif dengan label `Stok Habis`.
- Filter berdasarkan kategori dan jenis produk, plus pencarian kata kunci. Kalau tidak ada hasil, tampilkan `Produk tidak ditemukan` dan tombol Reset Filter, bukan halaman kosong.
- Header selalu menampilkan search, kategori, keranjang, ikon notifikasi, dan menu akun, supaya Guest tahu di mana posisi login / daftar berada.
- Register: nama, email, password minimal 8 karakter, konfirmasi password. Error spesifik: email sudah digunakan, format email salah, konfirmasi tidak cocok, password kurang dari 8 karakter. Setelah sukses, tampilkan halaman `Cek email Anda`, karena login diblokir sampai verifikasi.

### Batasan — yang tidak bisa dilakukan Guest
- Tidak bisa masuk keranjang, checkout, atau pesan.
- Tidak bisa membuka Editor Desain 2D. UC-17 Kustomisasi Desain aktornya hanya User. Kalau Guest menekan `Kustomisasi Desain` di Detail, sistem mengarahkan ke Login dulu, dengan return URL yang membawa produk, varian dasar, jumlah, dan template yang sudah dipilih, supaya pilihannya tidak hilang.
- Tidak bisa melihat riwayat pesanan, profil, atau alamat.

### Risiko yang harus diantisipasi UI
- Guest mengira bisa langsung beli tanpa daftar, lalu kaget diminta login di checkout. UI harus memberi sinyal lebih awal: tombol di Detail untuk produk jadi tetap terlihat, tapi aksi checkout menjelaskan bahwa login diperlukan.
- Guest memilih produk custom tanpa paham ada tahap validasi dan SLA. Detail produk custom harus menampilkan estimasi waktu produksi dan catatan bahwa desain harus disetujui Admin dulu sebelum bisa dibayar.

---

## 3. User — pelanggan terdaftar dan terverifikasi

### Definisi SRS
Pelanggan terdaftar dengan email terverifikasi. Bisa mendesain, keranjang, checkout, bayar, lacak dan batalkan pesanan, beri ulasan (OPSIONAL), dan kelola profil dan alamat.

### Use Case User
| UC | Nama | FR | Prioritas |
|---|---|---|---|
| UC-03 | Login User | FR-AUTH-03 | WAJIB |
| UC-05 | Verifikasi Email | FR-AUTH-06 | WAJIB |
| UC-06 | Kelola Profil | FR-PROF-01 | WAJIB |
| UC-07 | Kelola Alamat | FR-PROF-01 | WAJIB |
| UC-08 | Cari Lokasi | FR-PROF-01, FR-CKOT-04 | WAJIB |
| UC-17 | Kustomisasi Desain | FR-CDSN-02 | WAJIB |
| UC-18 | Unggah Gambar Desain | FR-CDSN-03 | WAJIB |
| UC-19 | Preview Desain | FR-CDSN-04 | WAJIB |
| UC-20 | Lihat Estimasi SLA | FR-CDSN-06 | WAJIB |
| UC-22 | Revisi Desain | FR-CDSN-05 | WAJIB |
| UC-24 | Kelola Keranjang | FR-CART-01 | WAJIB |
| UC-25 | Lihat Ringkasan Keranjang | FR-CART-02 | WAJIB |
| UC-26 | Checkout | FR-CKOT-01 | WAJIB |
| UC-27 | Hitung Ongkir | FR-CKOT-01, FR-CKOT-04 | WAJIB |
| UC-31 | Bayar Pesanan Produk Jadi | FR-PAYM-01 | WAJIB |
| UC-32 | Bayar Pesanan Custom | FR-PAYM-02 | WAJIB |
| UC-33 | Sinkronkan Status Pembayaran | FR-PAYM-01, FR-PAYM-02 | WAJIB |
| UC-35 | Lacak Pesanan | FR-ORDR-01 | WAJIB |
| UC-36 | Konfirmasi Pesanan Diterima | FR-ORDR-04 | WAJIB |
| UC-29 | Gunakan Voucher | FR-CKOT-02 | OPSIONAL |
| UC-34 | Lihat Riwayat Pembayaran | FR-PAYM-04 | OPSIONAL |
| UC-40 | Batalkan Pesanan | FR-ORDR-02 | OPSIONAL |
| UC-41 | Ajukan Pembatalan | FR-ORDR-02 | OPSIONAL |
| UC-43 | Beri Ulasan Produk | FR-ORDR-05 | OPSIONAL |

Reset Password (UC-04, FR-AUTH-04) juga bisa dilakukan User, bersama Admin.

### Tujuan utama
1. Membeli produk jadi dengan cepat dan tahu kapan barang dikirim.
2. Membuat desain custom yang hasilnya sesuai harapan, tanpa takut desainnya hilang atau ditolak tanpa penjelasan.
3. Selalu tahu posisi pesanannya: status pesanan, pembayaran, dan desain, masing-masing terpisah, plus tenggat yang jelas.

### Kebutuhan UI — per tugas
**Katalog dan Detail (UC-12–UC-14):** Sama seperti Guest, ditambah aksi yang sudah login: tambah ke keranjang untuk produk jadi, atau `Kustomisasi Desain` untuk produk custom setelah memilih varian dan jumlah.

**Editor Desain 2D (UC-17–UC-20):** Ini tugas paling rumit bagi User.
- Header editor hanya-baca: nama produk, varian dasar, jumlah, MOQ, dan label SLA, misal `Estimasi Waktu Produksi: N hari kerja setelah desain Disetujui DAN pembayaran Lunas`. Varian dan jumlah tidak bisa diubah di editor; mengubahnya berarti kembali ke Detail Produk.
- Canvas dengan batas area cetak yang terlihat jelas. Elemen yang keluar dari area cetak saat drag / resize / rotate harus kembali ke posisi valid terakhir, dengan peringatan singkat.
- Tambah teks, unggah gambar JPG/PNG maks 5 MB (peringatan kalau di bawah 200 × 200 px, tapi tetap diizinkan), atur lapisan (Bawa ke Depan / Kirim ke Belakang), hapus elemen.
- Simpan sebagai Draft kapan saja, termasuk saat tidak sengaja menutup halaman, dan muat lagi draft terakhir dengan elemen utuh.
- Kalau ini revisi, catatan revisi Admin tampil di atas canvas, supaya User tidak perlu mencarinya.
- Tidak ada tombol Tambah ke Keranjang di editor. Hanya dari Preview: `Edit Lagi` kembali dengan elemen utuh, atau `Tambahkan ke Keranjang`.

**Keranjang dan Checkout (UC-24–UC-27):**
- Dua bagian terpisah: Produk Jadi dan Produk Custom, masing-masing checkout sendiri.
- Setiap baris item: gambar atau preview desain, nama, varian, jumlah dengan penegakan MOQ (tombol minus tertahan di MOQ, angka yang diketik di bawah MOQ kembali ke MOQ dengan peringatan), harga, dan hapus.
- Ringkasan: subtotal, ongkir, voucher kalau dibangun (OPSIONAL), total. Validasi stok sebelum checkout.
- Form checkout: pemilih alamat dengan dukungan `Jadikan Alamat Utama`, pemilih kurir, ongkir dihitung dari berat total, lokasi asal, kode lokasi tujuan, dan layanan kurir.
- Kalau API kurir tidak tersedia, pesanan tidak bisa dibuat. Tampilkan sebagai pesan blokir, bukan ongkir nol.

**Pembayaran (UC-31–UC-33):**
- Produk jadi: setelah checkout langsung `Menunggu Pembayaran` dengan batas 24 jam.
- Produk custom: setelah checkout `Menunggu Validasi`. Tautan bayar baru muncul setelah desain `Disetujui`, berlaku 24 jam.
- Pembayaran adalah pop-up Midtrans Snap + status di Detail Pesanan, bukan layar terpisah. Status pop-up ditutup bukan kegagalan: User bisa membuka lagi pembayaran dari Detail Pesanan sampai kedaluwarsa.
- Tombol `Cek Status Pembayaran` untuk kasus notifikasi Midtrans terlambat.

**Lacak dan selesaikan pesanan (UC-35, UC-36, UC-40, UC-41, UC-43):**
- Daftar pesanan dengan filter status. Detail menampilkan 3 status terpisah, item, alamat, kurir, resi dan tautan lacak, serta timeline.
- Aksi hanya sesuai status saat itu (lihat Status Matrix di Wireframe Plan): Bayar, Revisi Desain, Batalkan (sebelum Lunas), Ajukan Pembatalan (setelah Lunas), Konfirmasi Diterima, Beri Ulasan (OPSIONAL, hanya kalau Selesai).
- Kalau ada permohonan pembatalan yang menunggu persetujuan, tampilkan banner `Permohonan pembatalan menunggu persetujuan Admin` dan kunci aksi yang bertentangan sampai Admin memutuskan.

**Profil dan alamat (UC-06–UC-08):**
- Nama, telepon dengan validasi format, ubah email dengan verifikasi ke email baru, ubah password dengan cek password lama.
- Alamat memakai pencarian lokasi, bukan ketik bebas. Bisa tambah, ubah, hapus dengan konfirmasi, dan jadikan alamat utama.

### Batasan — yang tidak bisa dilakukan User
- Tidak bisa melihat dashboard, halaman admin, stok gudang, atau PO.
- Tidak bisa membayar produk custom sebelum desain `Disetujui`.
- Tidak bisa membatalkan pesanan yang sudah `Dikirim` atau `Selesai`. Setelah Lunas, yang bisa dilakukan hanya mengajukan permohonan pembatalan.
- Tidak bisa memberi ulasan kecuali pesanan sudah `Selesai`, dan hanya kalau FR-ORDR-05 dibangun.
- Tidak bisa mengubah varian atau jumlah di dalam editor.

### Risiko yang harus diantisipasi UI
- **Menunggu tanpa kabar:** validasi desain bisa sampai 2 hari kerja, revisi dibatasi 3 hari kalender per putaran, bayar dibatasi 24 jam. UI harus selalu menampilkan hitung mundur dan tanggal / jam WIB yang jelas, plus pengingat revisi 1 hari sebelum tenggat. Jangan menyembunyikan tenggat di balik tooltip.
- **Desain ditolak tanpa tahu kenapa:** catatan revisi wajib tampil, dan riwayat validasi (tanggal, versi desain, status, catatan) harus bisa dilihat User.
- **Stok berubah saat checkout:** stok tersedia bisa berubah karena reservasi orang lain. Validasi stok sebelum checkout harus jelas, dan kalau gagal, pesannya spesifik, bukan `Terjadi kesalahan`.
- **Kehilangan desain:** draft harus tersimpan dan bisa dimuat lagi. Preview gagal harus menampilkan error yang jelas dan meminta User memeriksa elemen desainnya lagi.
- **Sesi berakhir:** sesi Admin 24 jam tanpa aktivitas sudah diatur SRS; untuk User, kalau sesi berakhir, arahkan ke Login dengan pesan `Sesi Anda telah berakhir, silakan login kembali` dan, kalau aman, return URL ke halaman sebelumnya.

### Perangkat dan konteks
- Storefront responsif ponsel dan desktop, mobile-first. Katalog sampai checkout harus bisa dipakai di ponsel.
- Editor mendukung mouse dan sentuh (NFR-COM-01). Di ponsel, canvas selebar layar, properti dan lapisan pindah ke bottom sheet, toolbar jadi bottom bar. Target sentuh minimal 44 × 44 px, drag satu jari, pinch untuk skala, handle rotasi minimal 44 px.
- Bahasa Indonesia, Rupiah, WIB (NFR-LOC-01).

---

## 4. Admin Ecommerce — admin penjualan

### Definisi SRS
Admin yang mengelola aktivitas penjualan: produk, kategori, varian, MOQ, template, SLA, voucher, kurir dan alamat asal; validasi desain, produksi, pengiriman, dan keputusan pembatalan.

### Use Case Admin Ecommerce
| UC | Nama | FR | Prioritas |
|---|---|---|---|
| UC-01 | Login Admin | FR-AUTH-01 | WAJIB |
| UC-09 | Kelola Produk dan Varian | FR-PROD-01 | WAJIB |
| UC-10 | Kelola Kategori | FR-PROD-02 | WAJIB |
| UC-11 | Atur MOQ Varian | FR-PROD-03 | WAJIB |
| UC-15 | Kelola Template Desain | FR-CDSN-01 | WAJIB |
| UC-16 | Kelola SLA Produksi | FR-CDSN-07 | WAJIB |
| UC-21 | Validasi Desain Custom | FR-CDSN-05 | WAJIB |
| UC-23 | Edit Desain atas Permintaan User | FR-CDSN-05, FR-ORDR-03 | WAJIB |
| UC-28 | Kelola Kurir & Alamat Asal | FR-CKOT-04 | WAJIB |
| UC-37 | Kelola Antrian Pesanan | FR-ORDR-03 | WAJIB |
| UC-38 | Ubah Status Produksi | FR-ORDR-03 | WAJIB |
| UC-39 | Input Resi dan Pengiriman | FR-ORDR-04 | WAJIB |
| UC-30 | Kelola Voucher | FR-CKOT-03 | OPSIONAL |
| UC-42 | Kelola Permohonan Pembatalan | FR-ORDR-06 | OPSIONAL |
| UC-54 | Dashboard Admin Ecommerce | FR-DASH-01 | OPSIONAL |

Reset Password (UC-04, FR-AUTH-04) juga bisa dilakukan Admin Ecommerce.

### Tujuan utama
1. Memvalidasi desain custom dengan cepat dan adil, tanpa antrean yang menumpuk lewat 2 hari kerja.
2. Menjaga katalog tetap benar: produk, varian, harga, berat, MOQ, template, dan SLA selalu lengkap sebelum produk diaktifkan.
3. Menggerakkan pesanan dari Diproses sampai Dikirim tanpa langkah yang terlewat, dan memutuskan permohonan pembatalan dengan jelas.

### Kebutuhan UI — per tugas
**Kelola Produk dan Template (UC-09–UC-11, UC-15, UC-16):**
- Form produk: nama, deskripsi, kategori, jenis (Jadi / Custom), harga dasar, gambar JPG/PNG maks 2 MB, status aktif / nonaktif.
- Form varian per produk: ukuran, warna, ketebalan, kode SKU unik, harga, berat satuan (wajib untuk ongkir), MOQ. **Tidak ada input stok di sini.** Stok dikelola Admin SCM.
- Produk custom tidak bisa diaktifkan tanpa SLA (integer hari kerja, minimal 1) dan template desain yang terhubung. UI harus menunjukkan dengan tepat item mana yang kurang.
- Form template: unggah template PNG/JPG/SVG maks 10 MB, ukuran kanvas, batas area cetak, dan kaitan ke produk custom. Mengubah template tidak mengubah desain yang sudah dibuat dengan template lama.

**Validasi Desain (UC-21, UC-23):**
- Antrean validasi: preview desain, produk, User, waktu submit, hari menunggu, dan flag `Terlambat Divalidasi` setelah 2 hari kerja.
- Detail: viewer desain dengan render final, tombol Setujui, tombol Minta Revisi dengan field catatan revisi yang wajib diisi, dan riwayat validasi.
- Saat disetujui: desain menjadi `Disetujui`, pesanan menjadi `Menunggu Pembayaran`, User mendapat notifikasi dengan tautan bayar.
- Saat revisi: desain menjadi `Perlu Revisi`, pesanan menjadi `Menunggu Revisi Desain`, reservasi stok dipertahankan 3 hari kalender per putaran, User mendapat email dan notifikasi in-app dengan tautan revisi yang memuat ulang canvas plus catatan revisi.
- Admin boleh edit desain User di editor yang sama untuk penyesuaian kecil, hanya sebelum `Sedang Dicetak`. Setiap edit membuat versi desain baru, dicatat di riwayat validasi dengan tanggal, editor, dan catatan, dan User diberi notifikasi.

**Pesanan, Produksi, Pengiriman (UC-37–UC-39):**
- Tabel pesanan dengan filter status, pencarian, dan detail.
- Aksi sesuai status: unduh Work Order (spesifikasi produk, render desain final, jumlah, tenggat SLA), pindah status produksi, input resi untuk `Siap Kirim`.
- Urutan produksi: `Diproses` → `Sedang Dicetak` (custom saja) → `Siap Kirim` → `Dikirim`. Produk jadi dari `Diproses` langsung ke `Siap Kirim`, tanpa `Sedang Dicetak`.
- Tidak ada aksi batal atau refund untuk pesanan yang sudah `Dikirim` atau `Selesai`.

**Kurir dan Voucher (UC-28, UC-30):**
- Alamat asal toko dari hasil pencarian lokasi, dan daftar layanan kurir yang ditawarkan. Minimal satu layanan kurir harus tetap aktif.
- Voucher (OPSIONAL): buat dan kelola kode, tipe potongan nominal / persentase, minimal belanja, periode berlaku, kuota total.

**Pembatalan (UC-42, OPSIONAL):**
- Putuskan permohonan pembatalan: Setujui dengan perlakuan stok yang dipilih (dikembalikan kalau barang masih utuh, tidak dikembalikan kalau sudah dicetak atau terpakai), dicatat di kartu stok, dan mulai proses refund. Atau Tolak dengan alasan wajib.

**Dashboard (UC-54, OPSIONAL):**
- Ringkasan tugas yang perlu ditindaklanjuti, ringkasan pesanan per status, ringkasan penjualan, dan navigasi dari kartu ringkasan ke daftar terfilter. Kalau dashboard tidak dibangun, login tetap berhasil dan Admin diarahkan ke halaman utama sesuai role-nya.

### Batasan — yang tidak bisa dilakukan Admin Ecommerce
- Tidak bisa melihat atau mengubah stok gudang, PO, atau data distributor.
- Tidak bisa mengelola akun Admin atau membuat Super Admin.
- Tidak bisa memverifikasi pembayaran manual, karena pembayaran hanya via Midtrans.
- Tidak bisa mengubah stok lewat form produk. Varian baru yang dibuat Admin Ecommerce mulai dari stok 0 dan memberi notifikasi ke Admin SCM.
- Tidak bisa mengedit desain User setelah `Sedang Dicetak`.

### Risiko yang harus diantisipasi UI
- **Antrean validasi menumpuk:** tanpa flag keterlambatan dan urutan berdasarkan waktu tunggu, desain yang sudah lewat 2 hari kerja bisa terlewat. UI harus menonjolkan yang terlambat dan menampilkan hari menunggu.
- **Produk custom aktif tapi belum lengkap:** tanpa cek kelengkapan SLA + template, produk bisa aktif dan dipesan padahal tidak bisa diproduksi. UI harus memblokir aktivasi dan menunjukkan kekurangannya.
- **Edit desain tanpa jejak:** setiap edit Admin harus tercatat sebagai versi baru dengan tanggal, editor, dan catatan, supaya User bisa melihat desain yang berubah sebelum bayar atau produksi lanjut.
- **Status produksi salah urutan:** tombol status harus hanya menampilkan langkah berikutnya yang sah untuk status saat itu, bukan semua tombol sekaligus.

### Perangkat dan konteks
- Panel admin dioptimalkan untuk desktop (1280 px ke atas), sidebar kiri tetap 240 px, konten padat dengan tabel. Ini sengaja dibuat polos dan fungsional, bukan gaya boutique seperti storefront.
- Bahasa admin polos dan fungsional, misal `Validasi desain`, `Input resi`, tanpa kehangatan boutique seperti di sisi pelanggan.
- Sesi berakhir setelah 24 jam tanpa aktivitas. Saat berakhir, arahkan ke Login dengan pesan `Sesi Anda telah berakhir, silakan login kembali`.

---

## 5. Admin SCM — admin rantai pasok

### Definisi SRS
Admin yang mengelola stok gudang (stok awal, penyesuaian, stok minimum), PO, data distributor, dan laporan keuangan.

### Use Case Admin SCM
| UC | Nama | FR | Prioritas |
|---|---|---|---|
| UC-01 | Login Admin | FR-AUTH-01 | WAJIB |
| UC-44 | Lihat Stok Gudang dan Histori | FR-SCM-01 | WAJIB |
| UC-45 | Input Stok Awal Varian | FR-SCM-01 | WAJIB |
| UC-46 | Penyesuaian Stok (Stock Opname) | FR-SCM-01 | WAJIB |
| UC-47 | Atur Batas Minimum Stok | FR-SCM-02 | WAJIB |
| UC-48 | Terima Notifikasi Stok Menipis | FR-SCM-02 | WAJIB |
| UC-49 | Buat dan Kirim Purchase Order | FR-SCM-03 | WAJIB |
| UC-50 | Catat Barang Masuk | FR-SCM-03 | WAJIB |
| UC-51 | Batalkan PO | FR-SCM-03 | WAJIB |
| UC-52 | Komunikasi Distributor via WhatsApp | FR-SCM-04 | OPSIONAL |
| UC-53 | Laporan Keuangan Sederhana | FR-SCM-05 | OPSIONAL |
| UC-55 | Dashboard Admin SCM | FR-DASH-02 | OPSIONAL |

Reset Password (UC-04, FR-AUTH-04) juga bisa dilakukan Admin SCM.

### Tujuan utama
1. Tahu persis stok per varian kapan saja: Fisik, Direservasi, Tersedia, dan mana yang menipis atau habis.
2. Mengisi stok awal varian baru dengan cepat, supaya produk tidak lama berstatus `Stok Habis` di etalase.
3. Membuat PO dan mencatat barang masuk berdasarkan jumlah aktual, supaya stok fisik dan laporan keuangan tidak mengarang.

### Kebutuhan UI — per tugas
**Stok Gudang (UC-44–UC-48):**
- Tabel stok terpadu per varian: Kode SKU, nama produk dan varian (termasuk blanko custom), Stok Fisik, Stok Direservasi, Stok Tersedia (dihitung, ditebalkan), Stok Minimum (reorder point), status Aman / Menipis / Habis / Menunggu Stok Awal, dan aksi Stock Opname, Kartu Stok, Atur Min. Stok.
- Input stok awal: untuk varian baru yang masih 0, dengan tombol langsung dari daftar `Varian Menunggu Stok Awal`.
- Stock opname: tampilkan stok fisik sistem saat ini, input `Stok Aktual Fisik`, hitung selisih otomatis, field `Alasan Penyesuaian` yang wajib diisi, dan tombol Simpan. Selisih dicatat untuk audit, bukan dengan mengedit riwayat lama.
- Kartu stok per varian: histori pergerakan lengkap dengan tanggal WIB, tipe pergerakan (Stok Awal, Penjualan, Restock PO, Pembatalan, Stock Opname), Masuk / Keluar (+/-), Stok Fisik, Stok Reservasi, Stok Tersedia, dan catatan.
- Notifikasi stok menipis saat varian menyentuh stok minimum, dengan pengingat berkala selama belum ada PO aktif untuk varian itu.

**Purchase Order (UC-49–UC-52):**
- Form PO: pemilih distributor, daftar item dengan varian, jumlah, dan harga, total biaya, dan catatan.
- Daftar PO dengan No. PO, tanggal, distributor, total item, total biaya, estimasi datang, status, dan aksi.
- Komunikasi distributor: tombol yang membuka tautan WhatsApp manual dengan ringkasan PO (nomor PO, item, total, catatan) yang sudah diisi. Setelah Admin mengkonfirmasi pesan sudah dikirim, status PO menjadi `Dikirim`. Tidak ada pengiriman WhatsApp otomatis.
- Catat barang masuk: tabel penerimaan dengan input `Jumlah Aktual Diterima` per SKU, yang memperbarui Stok Fisik berdasarkan jumlah aktual, bukan jumlah yang dipesan, dan mencatat selisih kalau ada. PO yang dibatalkan tidak menambah stok.
- Data distributor: nama, kontak, dan nomor WhatsApp, plus varian yang disuplai dan riwayat PO.

**Laporan dan Dashboard (UC-53, UC-55, OPSIONAL):**
- Laporan keuangan sederhana: total pemasukan dari pesanan Lunas, total pengeluaran dari PO yang sudah dicatat barang masuknya, laba kotor periode itu, dan nilai persediaan. Laporan hanya dihitung, bukan tabel. Filter tanggal dan unduh PDF (format ekspor lain adalah usulan, bukan SRS).
- Dashboard SCM: jumlah varian Aman / Menipis / Habis, daftar varian Menunggu Stok Awal dengan tautan ke input stok, jumlah PO per status dan PO yang melewati estimasi tanggal datang, serta ringkasan keuangan per periode.

### Batasan — yang tidak bisa dilakukan Admin SCM
- Tidak bisa melihat atau mengubah produk, template desain, validasi desain, atau pesanan.
- Tidak bisa mengelola akun Admin.
- Tidak bisa mengirim WhatsApp otomatis ke distributor, dan distributor tidak punya akses ke sistem.
- Tidak bisa mengubah stok lewat etalase atau lewat form produk. Satu-satunya jalan adalah input stok awal, stock opname, dan barang masuk PO.
- Tidak bisa mencatat pengeluaran PO sebagai beban sebelum barang diterima dan PO selesai, karena total biaya dihitung dari jumlah aktual yang diterima.

### Risiko yang harus diantisipasi UI
- **Varian baru lama kosong:** varian baru mulai dari 0 dan tampil `Stok Habis`. Kalau daftar `Menunggu Stok Awal` tidak menonjol, produk bisa lama tidak bisa dibeli padahal produknya sudah dibuat.
- **Selisih barang masuk tidak tercatat:** kalau barang yang datang beda jumlah dengan yang dipesan, UI harus meminta jumlah aktual dan mencatat selisihnya, bukan diam-diam memakai jumlah pesanan.
- **Stok menipis tanpa PO:** pengingat berkala harus berhenti kalau sudah ada PO aktif untuk varian itu, supaya Admin tidak dibanjiri notifikasi yang sama.
- **Laporan keuangan mengarang:** pemasukan hanya dari pesanan Lunas, pengeluaran hanya dari PO yang sudah selesai dengan jumlah aktual. UI harus menunjukkan periode dan sumber hitungannya, bukan angka tanpa konteks.

### Perangkat dan konteks
- Sama seperti Admin Ecommerce: dioptimalkan untuk desktop, sidebar tetap, tabel padat, bahasa fungsional.
- Sesi berakhir setelah 24 jam tanpa aktivitas, sama seperti Admin Ecommerce.

---

## 6. Matriks hak akses — siapa bisa apa

| Kemampuan | Guest | User | Admin Ecommerce | Admin SCM |
|---|---|---|---|---|
| Lihat katalog, detail, cari / filter | Ya | Ya | — (bukan tugasnya) | — (bukan tugasnya) |
| Daftar, login, reset password, verifikasi email | Ya (daftar / login) | Ya | Ya (login / reset) | Ya (login / reset) |
| Kustomisasi desain di editor 2D | Tidak | Ya | Tidak | Tidak |
| Preview desain, simpan draft | Tidak | Ya | Tidak | Tidak |
| Kelola keranjang, checkout, bayar | Tidak | Ya | Tidak | Tidak |
| Lacak pesanan, konfirmasi diterima | Tidak | Ya | Tidak | Tidak |
| Kelola profil dan alamat | Tidak | Ya | Tidak | Tidak |
| Batalkan / ajukan pembatalan (OPSIONAL) | Tidak | Ya | Tidak | Tidak |
| Beri ulasan (OPSIONAL) | Tidak | Ya, hanya kalau Selesai | Tidak | Tidak |
| Kelola produk, kategori, varian, MOQ | Tidak | Tidak | Ya | Tidak |
| Kelola template desain dan SLA | Tidak | Tidak | Ya | Tidak |
| Validasi desain, edit desain User | Tidak | Tidak | Ya | Tidak |
| Kelola pesanan, produksi, work order, resi | Tidak | Tidak | Ya | Tidak |
| Kelola kurir dan alamat asal | Tidak | Tidak | Ya | Tidak |
| Kelola voucher (OPSIONAL) | Tidak | Tidak | Ya | Tidak |
| Putuskan permohonan pembatalan (OPSIONAL) | Tidak | Tidak | Ya | Tidak |
| Lihat stok, kartu stok, input stok awal, opname | Tidak | Tidak | Tidak | Ya |
| Atur stok minimum, terima notifikasi stok menipis | Tidak | Tidak | Tidak | Ya |
| Buat PO, catat barang masuk, batalkan PO | Tidak | Tidak | Tidak | Ya |
| Komunikasi distributor via WhatsApp (OPSIONAL) | Tidak | Tidak | Tidak | Ya |
| Laporan keuangan sederhana (OPSIONAL) | Tidak | Tidak | Tidak | Ya |
| Dashboard | Tidak | Tidak | Ya (OPSIONAL, FR-DASH-01) | Ya (OPSIONAL, FR-DASH-02) |
| Kelola akun Admin / Super Admin | Tidak | Tidak | Tidak | Tidak |

Pembatasan ini diterapkan di sisi server (NFR-SEC-03), bukan hanya dengan menyembunyikan menu. Akses langsung lewat URL ke halaman role lain harus ditolak dengan halaman 403.

---

## 7. Kebutuhan bersama semua aktor manusia

- **Bahasa, mata uang, waktu:** Semua UI Bahasa Indonesia, harga Rupiah, semua tenggat dan histori dalam WIB (NFR-LOC-01).
- **Notifikasi:** Ikon notifikasi di header dengan jumlah belum dibaca, membuka daftar notifikasi. Setiap notifikasi menautkan ke layar detail yang tepat: Detail Pesanan, Detail Validasi, Detail Stok, atau Detail PO. Notifikasi tanpa layar tujuan bukan desain yang lengkap.
  - User: desain disetujui dengan tautan bayar, revisi diminta dengan tautan revisi, pengingat revisi 1 hari sebelum tenggat, pembayaran sukses, pembayaran kedaluwarsa, pesanan dikirim dengan resi, pesanan terkonfirmasi otomatis, permohonan pembatalan disetujui / ditolak, desain diubah Admin.
  - Admin Ecommerce: desain baru menunggu validasi, validasi terlambat setelah 2 hari kerja, permohonan pembatalan baru.
  - Admin SCM: stok menipis, stok habis, varian menunggu stok awal, pengingat stok menipis kalau belum ada PO aktif.
- **Pesan error yang spesifik:** Setiap aksi yang mengubah data menampilkan pesan sukses atau error yang jelas. Field form menampilkan tanda wajib (*) dan pesan error spesifik di bawah field yang gagal.
- **Empty state:** Keranjang kosong, riwayat pesanan kosong, katalog kosong, antrean validasi kosong, daftar stok kosong — selalu tampilkan pesan plus aksi berikutnya, jangan pernah tabel kosong tanpa pesan.
- **Aksesibilitas:** Target sentuh minimal 44 × 44 px, focus ring Maroon 2 px yang terlihat, label di semua input, status tidak pernah warna saja. Detail ada di `03-ui-design/ACCESSIBILITY.md` (rencana).

---

## 8. Perjalanan utama per aktor — ringkasan

Detail alur lengkap ada di `02-ux-research/USER-FLOW.md` (rencana) dan BPMN TO-BE. Ringkasannya:

**Guest → User (beli produk jadi):**
Katalog → Detail Produk → Keranjang (Produk Jadi) → Checkout → Midtrans → Status Pesanan.

**User (produk custom):**
Detail Produk → Editor Desain 2D → Preview → Keranjang (Produk Custom) → Checkout → Menunggu Validasi → Revisi kalau perlu → Menunggu Pembayaran → Midtrans → Status Pesanan.

**Admin Ecommerce (validasi dan produksi):**
Antrean Validasi → Setujui / Minta Revisi → Pesanan Menunggu Pembayaran → Lunas → Diproses → Sedang Dicetak (custom saja) / Siap Kirim → Input Resi → Dikirim → Selesai.

**Admin SCM (stok dan PO):**
Stok Menipis / Varian Baru Stok 0 → Input Stok Awal / Stock Opname → Buat PO → Kirim Ringkasan via WhatsApp Manual → Catat Barang Masuk (jumlah aktual) → Stok Fisik bertambah → Laporan Keuangan (OPSIONAL).

---

## 9. Implikasi desain dari analisis ini

1. **Storefront dan admin adalah dua dunia yang berbeda.** Storefront spacious, mobile-friendly, gaya boutique Quiet Surprise. Admin padat, desktop, polos dan fungsional, dengan sidebar gelap yang sama tokennya tapi tanpa dekorasi boutique.
2. **Editor adalah layar tersulit.** Jangan menambah tool di luar SRS. Layout tetap: panel kiri template, canvas tengah, panel kanan lapisan + properti, toolbar atas. Di ponsel, properti pindah ke bottom sheet.
3. **Jangan menyembunyikan waktu.** Semua tenggat (24 jam bayar, 3 hari revisi, 2 hari kerja validasi, 3 hari konfirmasi otomatis) harus terlihat di layar yang relevan, dengan hitung mundur dan tanggal WIB.
4. **WAJIB dulu.** Voucher, ulasan, pembatalan, dashboard, dan laporan keuangan adalah OPSIONAL. UI untuk yang OPSIONAL harus ditandai OPSIONAL di `SCREEN-SPECIFICATION.md` dan `TRACEABILITY-MATRIX.md`, supaya tidak dibangun mendahului jalur inti.
5. **Tidak ada persona fiktif.** Kalau nanti ada riset user nyata, tambahkan sebagai dokumen terpisah dan perbarui bagian ini dengan sumbernya, jangan menimpa analisis berbasis SRS ini dengan asumsi.

---

## 10. Keterlacakan singkat — aktor → FR → UC

| Aktor | FR utama | UC utama |
|---|---|---|
| Guest | FR-AUTH-02, FR-KTLG-01–03 | UC-02, UC-12–UC-14 |
| User | FR-AUTH-03, FR-AUTH-06, FR-PROF-01, FR-KTLG-01–03, FR-CDSN-02–04, FR-CDSN-06, FR-CART-01–02, FR-CKOT-01, FR-PAYM-01–02, FR-ORDR-01, FR-ORDR-04 | UC-03, UC-05–UC-08, UC-12–UC-14, UC-17–UC-20, UC-22, UC-24–UC-27, UC-31–UC-33, UC-35–UC-36 |
| User (OPSIONAL) | FR-CKOT-02, FR-PAYM-04, FR-ORDR-02, FR-ORDR-05 | UC-29, UC-34, UC-40–UC-41, UC-43 |
| Admin Ecommerce | FR-AUTH-01, FR-PROD-01–03, FR-CDSN-01, FR-CDSN-05, FR-CDSN-07, FR-CKOT-04, FR-ORDR-03–04 | UC-01, UC-09–UC-11, UC-15–UC-16, UC-21, UC-23, UC-28, UC-37–UC-39 |
| Admin Ecommerce (OPSIONAL) | FR-CKOT-03, FR-ORDR-06, FR-DASH-01 | UC-30, UC-42, UC-54 |
| Admin SCM | FR-AUTH-01, FR-SCM-01–03 | UC-01, UC-44–UC-51 |
| Admin SCM (OPSIONAL) | FR-SCM-04–05, FR-DASH-02 | UC-52–UC-53, UC-55 |
| Scheduler | FR-SYS-01 | UC-56–UC-57 |

Keterlacakan lengkap FR → UC → Screen → Test ada di `TRACEABILITY-MATRIX.md` (rencana, berikutnya).
