# Nichibag — Marketplace Toko Nichibag

Backend marketplace untuk **Toko Nichibag**: penjualan tas dengan **desain kustom 2D** dan **integrasi rantai pasok** (bahan baku, distributor, purchase order, penerimaan barang).

Proyek ini adalah bagian dari tugas akhir dan dibangun bertahap mengikuti **SRS v1.5** dan **User Story v1.1.4**. Saat ini fokusnya backend JSON; antarmuka belum dibangun.

<p>
  <img alt="PHP" src="https://img.shields.io/badge/PHP-%5E8.3-777BB4?logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="PostgreSQL" src="https://img.shields.io/badge/PostgreSQL-18-4169E1?logo=postgresql&logoColor=white">
  <img alt="CI" src="https://github.com/Dhikasync/Ecommerce_2dCustom_with_SCM/actions/workflows/tests.yml/badge.svg">
  <img alt="Versi" src="https://img.shields.io/badge/versi-v0.3.0-blue">
</p>

## Status

| Modul | Kode | Status |
| --- | --- | --- |
| Autentikasi | FR-AUTH | ✅ lengkap: login Admin/User, registrasi, verifikasi email, ganti email dari profil, lupa/reset password, logout, middleware role |
| Produk (admin) | FR-PROD | ✅ sisi admin: produk + gambar, varian (SKU/harga/berat/MOQ), kategori. Penegakan MOQ saat tambah ke keranjang sudah berjalan di FR-CART-01 |
| Katalog produk | FR-KTLG | ✅ semua skenario: daftar produk (FR-KTLG-01), detail produk (FR-KTLG-02), filter kategori/jenis + pencarian + urut harga + reset filter (FR-KTLG-03). Detail produk juga menampilkan rata-rata rating dan daftar ulasan beserta nama User (FR-ORDR-05 #1) |
| Keranjang & checkout | FR-CART, FR-CKOT | 🔄 berjalan: FR-CART-01 kelola keranjang, FR-CART-02 ringkasan (subtotal, label "Stok tidak mencukupi"/"Produk tidak tersedia", `bisa_checkout`), FR-CKOT-04 kurir + alamat asal toko, FR-CKOT-01 checkout (`GET /checkout`, `POST /checkout/ongkir`, `POST /checkout`: reservasi stok, pesanan Menunggu Pembayaran/Menunggu Validasi, salinan alamat). FR-CKOT-02 #1-#5 berjalan - `POST /checkout/voucher` memvalidasi kode dan menampilkan rincian potongan, `POST /checkout` menyimpan `voucher_id` + `diskon_voucher` + total setelah potongan, dan pemakaian kembali otomatis saat pesanan batal/kedaluwarsa sebelum Lunas. FR-CKOT-03 #1-#8 berjalan - Admin Ecommerce membuat, mengubah, menonaktifkan, menghapus (hanya yang belum dipakai), dan melihat sisa kuota + daftar pemakaian voucher. Sisi custom sudah mengikuti FR-CDSN-04: item custom hanya diterima bila desainnya punya `preview_gambar` (**hanya dari Preview Desain**) |
| Pesanan & pembayaran | FR-ORDR, FR-PAYM | 🔄 berjalan: pesanan sudah dibentuk lewat FR-CKOT-01 (status, salinan alamat, reservasi stok). FR-ORDR-01 #1 berjalan — `GET /pesanan` menampilkan daftar pesanan milik User dengan filter sembilan status Lampiran B, masing-masing membawa status pesanan, status pembayaran, dan status desain. FR-ORDR-01 #2 berjalan — `GET /pesanan/{nomor}` menampilkan detail terpisah: tiga domain status, item dengan salinan nama/harga saat pesanan dibentuk, alamat salinan checkout, kurir, dan riwayat status beserta pelakunya. FR-ORDR-01 #3 berjalan — setiap perubahan status pembayaran (`lunas`, `gagal`, `kedaluwarsa`) dikabarkan lewat notifikasi in-app + email; perubahan status desain sudah dikabarkan lewat FR-CDSN-05 #7 (notifikasi revisi beserta catatan dan tautan editor); perubahan oleh Admin menyusul bersama FR-ORDR-03. FR-PAYM-01 #1 berjalan — `POST /pesanan/{nomor}/pembayaran` membuat transaksi Snap Midtrans untuk pesanan produk jadi. FR-PAYM-01 #5 berjalan — `POST /pesanan/{nomor}/pembayaran/cek` menyamakan status pembayaran dan pesanan dengan jawaban gateway, termasuk konversi Stok Direservasi saat Lunas. FR-PAYM-01 #2/#3/#4 berjalan — `POST /pembayaran/notifikasi` memverifikasi tanda tangan Midtrans, memproses tiap notifikasi sekali, lalu mengabarkan Lunas/kedaluwarsa lewat notifikasi in-app + email. FR-PAYM-02 #1 berjalan — approval desain mengirim notifikasi + email berisi tautan halaman pembayaran. FR-PAYM-02 #2-#4 juga terverifikasi khusus pesanan custom (bayar lewat gateway, kedaluwarsa link, desain terkunci setelah Lunas). FR-ORDR-03 #5 berjalan — `POST /admin/pesanan/{nomor}/mulai-cetak` memindahkan pesanan custom `diproses` ke `sedang_dicetak`, menulis riwayat dengan pelaku Admin, dan mengabari User. FR-ORDR-03 #6 berjalan — `POST /admin/pesanan/{nomor}/siap-kirim`: custom dari `sedang_dicetak`, produk jadi dari `diproses`, keduanya menjadi `siap_kirim` dengan riwayat dan notifikasi. FR-ORDR-04 #1/#2 berjalan — `POST /admin/pesanan/{nomor}/kirim` mencatat nomor resi, memindahkan order ke `dikirim`, menulis `dikirim_pada`, dan mengabari User. FR-ORDR-04 #4 berjalan — `POST /pesanan/{nomor}/terima` memindahkan order `dikirim` ke `selesai`, menulis `selesai_pada` dan riwayat dengan pelaku User, lalu mengabari User. FR-ORDR-03 #2 berjalan — `GET /admin/pesanan/{nomor}/work-order` menghasilkan spesifikasi, URL render final, quantity, dan tenggat SLA untuk custom `diproses`. FR-ORDR-03 #8 berjalan — desain pesanan `sedang_dicetak` ditolak dengan pesan khusus proses cetak. FR-ORDR-03 #1 berjalan — `GET /admin/pesanan` menampilkan antrean `diproses`/`sedang_dicetak`/`siap_kirim` lengkap dengan item, preview, alamat, dan estimasi SLA. FR-ORDR-03 #3 berjalan — antrean diurutkan dari tenggat SLA terdekat dan yang lewat ditandai `lewat_sla: true`. FR-ORDR-04 #3 berjalan — detail Dikirim otomatis memanggil `POST track/waybill` untuk kurir yang didukung dan menampilkan `pesan_tracking` + `riwayat_tracking`; kurir tanpa dukungan AWB memakai homepage resmi terverifikasi (SiCepat, IDExpress, Rex), `sentral` bernilai `null`. FR-ORDR-03 #4 berjalan — `PUT /admin/pesanan/{nomor}/desain` memuat desain pesanan ke editor Admin, menyimpan perubahan, menaikkan `versi`, dan mencatat salinan versi lama di riwayat. Semua AC WAJIB FR-ORDR sudah terpenuhi. FR-ORDR-02 #1-#4 berjalan - `POST /pesanan/{nomor}/batalkan` melepas reservasi sebelum Lunas dan menutup tautan bayar, `POST /pesanan/{nomor}/permohonan-pembatalan` mencatat permohonan `menunggu_persetujuan` + memberi tahu Admin Ecommerce, dan detail pesanan membawa blok `pembatalan` (`bisa_batalkan`, `bisa_ajukan`, `permohonan`). Sesuai `srs.md:729`, selama permohonan menunggu, Siap Kirim dan input resi ditahan dengan pesan "Selesaikan permohonan pembatalan terlebih dahulu". FR-PAYM-04 #1/#3 berjalan - `GET /riwayat-pembayaran` menampilkan transaksi milik User (nomor pesanan, tanggal, metode, nominal, status, status refund) dan `GET /riwayat-pembayaran/{id}/bukti` mengunduh bukti bayar PDF untuk transaksi Lunas. FR-PAYM-04 #2 berjalan sebagai mesin `App\Services\Pembayaran\RefundPembayaran`: memanggil refund Midtrans, menandai pembayaran `dikembalikan` beserta nominal dan waktunya. FR-ORDR-06 #1-#4 berjalan - `GET /admin/permohonan-pembatalan` menampilkan antrean permohonan terlama lebih dulu, `POST /admin/permohonan-pembatalan/{id}/setujui` membatalkan pesanan + memperlakukan stok sesuai pilihan Admin + memanggil `RefundPembayaran`, dan `POST /admin/permohonan-pembatalan/{id}/tolak` menyimpan alasan wajib tanpa mengubah pesanan. FR-ORDR-06 #5 penahanan pengiriman dan #6 permohonan ganda sudah dibangun bersama FR-ORDR-02. FR-ORDR-05 #1-#3 berjalan - `POST /pesanan/{nomor}/ulasan` menyimpan rating 1-5 + teks untuk item pesanan Selesai dan menampilkannya di detail produk dengan nama User; `PUT /pesanan/{nomor}/ulasan/{id}` mengedit ulasan yang sama dengan tanda `is_edited`; ulasan kedua untuk item yang sama ditolak "Anda sudah mengulas produk ini" |
| Rantai pasok (SCM) | FR-SCM | 🔄 berjalan: FR-SCM-01 #1 - `GET /admin/stok` menampilkan seluruh varian (termasuk varian dasar untuk produk custom) dengan Stok Fisik, Stok Reservasi, Stok Tersedia, batas minimum, dan status aman/menipis/habis yang dihitung dari Stok Tersedia. FR-SCM-01 #6 - Admin SCM mengisi stok awal varian baru lewat `POST /admin/stok/varian/{id}/awal`. #2/#3 (potong & lepas reservasi) berjalan otomatis lewat pembayaran/scheduler dan kini tercatat sebagai `penjualan`/`pembatalan` di kartu stok. #4 - stock opname lewat `POST /admin/stok/varian/{id}/opname`. #5 - kartu stok lewat `GET /admin/stok/varian/{id}/kartu`. #7 sudah tercakup daftar #1. FR-SCM-02 #1 - `PUT /admin/stok/varian/{id}/minimum` menyimpan reorder point dan status daftar langsung berubah. FR-SCM-02 #2/#3 - `App\Services\Scm\KabarStok` mengirim notifikasi in-app ke seluruh Admin SCM aktif saat status memburuk: `stok_menipis` berisi `Stok [produk/varian] menipis (sisa X)`, ditahan bila ada PO aktif (`dibuat`/`dikirim`/`diproses_distributor`), dan `stok_habis` (prioritas tinggi) yang selalu dikirim. Pemeriksaan berjalan di reservasi checkout, opname, dan saat batas minimum dinaikkan. FR-SCM-03 #1 - `POST /admin/purchase-order` membuat PO berstatus `dibuat` beserta item, quantity, harga beli, dan total biaya; stok serta pengeluaran belum berubah. FR-SCM-04 #2 - `GET/POST/PUT /admin/distributor` mengelola nama toko, nomor WhatsApp, daftar varian yang disuplai, dan riwayat PO per distributor. FR-SCM-04 #3 - `POST /admin/purchase-order/{id}/catatan` menambahkan hasil komunikasi ke histori PO dengan awalan waktu WIB, tanpa menghapus catatan lama. FR-SCM-04 #4 - `GET /admin/purchase-order/{id}` menampilkan status dan histori PO (item, jumlah aktual diterima, catatan, pembatalan) untuk disampaikan manual ke distributor. FR-SCM-03 #2 + FR-SCM-04 #1 - `GET /admin/purchase-order/{id}/whatsapp` menyusun ringkasan PO dan tautan `wa.me`; `POST /admin/purchase-order/{id}/kirim` mengubah status `dibuat` → `dikirim` setelah Admin mengonfirmasi. FR-SCM-03 #3 - `POST /admin/purchase-order/{id}/konfirmasi-distributor` mengubah `dikirim` → `diproses_distributor` dan menyimpan `estimasi_tanggal_kirim`. FR-SCM-03 #4/#5 - `POST /admin/purchase-order/{id}/barang-masuk` menambah Stok Fisik sesuai jumlah aktual yang diterima, mencatat `goods_receipts` beserta catatan selisih, menulis gerakan `restock` di kartu stok, lalu status PO menjadi `selesai`. FR-SCM-03 #6 - `POST /admin/purchase-order/{id}/batal` membatalkan PO dengan alasan wajib; PO yang sudah dikirim butuh penanda persetujuan distributor; stok dan biaya tidak disentuh. FR-SCM-05 #1-#3 - `GET /admin/laporan-keuangan` menghitung pemasukan pesanan Lunas, pengeluaran PO `selesai` dari jumlah aktual diterima, dan laba kotor per periode. FR-SCM-05 #4 - `GET /admin/laporan-stok` menghitung estimasi nilai persediaan dari Stok Fisik x harga beli terakhir PO `selesai`; varian tanpa riwayat beli tetap tampil dengan nilai 0. FR-SCM-05 #5 - `GET /admin/laporan-keuangan/ekspor` mengunduh periode yang sama sebagai PDF atau CSV. FR-SCM-05 #6 - laporan menampilkan koreksi negatif pada periode refund tanpa menghapus pemasukan asli (pemicunya persetujuan FR-ORDR-06). Belum ada: FR-SCM-02 #4 pengingat berkala |
| Profil & alamat | FR-PROF | ✅ semua skenario FR-PROF-01: lihat/ubah profil, ganti email, ubah password, cari lokasi, kelola alamat + alamat utama. Reaksi sistem di Bab 4.2 juga berjalan: alamat yang dipakai pesanan berjalan (`status` selain `selesai`/`dibatalkan`) tidak boleh dihapus, dengan pesan "Alamat sedang dipakai pesanan berjalan, pilih alamat lain terlebih dahulu" |
| Dashboard admin | FR-DASH | ⏳ ditunda sampai UI dimulai |
| Proses otomatis berbasis waktu | FR-SYS-01 | 🔄 berjalan: #1 (pembayaran kedaluwarsa) lewat `php artisan orders:kedaluwarsa`, dijadwalkan tiap menit - pesanan yang lewat 24 jam dibatalkan dengan `alasan_pembatalan` tercatat, Stok Direservasi dilepas, pembayaran `belum_dibayar`/`gagal` menjadi `kedaluwarsa`, riwayat status ditulis, dan User diberi kabar email + in-app. #2 (masa revisi desain 3 hari kalender) lewat `php artisan orders:revisi-kedaluwarsa`, juga tiap menit — order `menunggu_revisi_desain` yang lewat batas dibatalkan dengan alasan "Masa revisi desain berakhir", desain jadi `kedaluwarsa`, reservasi dilepas tanpa menyentuh Stok Fisik, riwayat ditulis, dan User dikabari email + in-app. #5 (konfirmasi otomatis pesanan diterima) lewat `php artisan orders:selesai-otomatis`: order `dikirim` yang lewat 3 hari kalender sejak `dikirim_pada` menjadi `selesai`, `selesai_pada` diisi, riwayat ditulis dengan pelaku kosong, User dikabari email + in-app, dan pesanan langsung bisa diulas (FR-ORDR-05). #3 (pengingat masa revisi) lewat `php artisan desain:pengingat-revisi`: desain `perlu_revisi` yang tersisa ≤ 1 hari kalender dikirimi notifikasi + email berisi sisa jam dan tautan editor, sekali per putaran. #4 (validasi terlambat) lewat `php artisan desain:validasi-terlambat`: desain `menunggu_validasi` lebih dari 2 hari kerja (Senin-Jumat, tanpa libur nasional) mengirim pengingat ke Admin Ecommerce dan pemberitahuan ke User tanpa membatalkan pesanan; daftar validasi menandainya `terlambat_divalidasi` (FR-CDSN-05 #10). #6 (pengingat stok berulang) lewat `php artisan stok:pengingat-menipis`: pengingat tiap 24 jam selama stok menipis/habis dan belum ada PO aktif. #7 (proses tidak diterapkan ganda) dijaga dengan membaca ulang status di bawah kunci dan penanda `pengingat_*_pada`. #8 (kegagalan proses) mencatat kegagalan di log dan tidak menulis penanda, sehingga siklus berikutnya mengulang; command #1/#2/#5 juga mencatat kegagalan per item tanpa mengulang perubahan status. Semua skenario #1-#8 sudah berjalan |

Catatan jujur: login Admin sudah berjalan, tetapi **dashboard belum ada**; sementara Admin diarahkan ke halaman utama sesuai `FR-AUTH-01 #1`. Seluruh skenario dan reaksi sistem FR-PROF-01 (termasuk penolakan hapus alamat yang dipakai pesanan berjalan) sudah berjalan.

## Tumpukan teknologi

| Bagian | Teknologi |
| --- | --- |
| Bahasa | PHP ^8.3 (dikembangkan di PHP 8.5) |
| Framework | Laravel 13 |
| Basis data | PostgreSQL 18 |
| Pengujian | PHPUnit 12 |
| Frontend | Vite 7 + Tailwind 4 (belum dipakai; direncanakan untuk tahap UI) |

Tanpa Breeze/Fortify/Jetstream — autentikasi ditulis manual.

## Struktur penting

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── HomeController.php           # halaman utama (dulu closure, kini bisa route:cache)
│   │   ├── Auth/
│   │   │   └── AuthController.php       # registrasi, verifikasi, login, reset password, logout
│   │   └── Profil/
│   │       ├── ProfilController.php     # lihat/ubah profil, ganti email, ubah password
│   │       ├── AlamatController.php     # kelola alamat + alamat utama
│   │       └── LokasiController.php     # pencarian lokasi (RajaOngkir)
│   │   └── Checkout/
│   │       ├── CheckoutController.php   # FR-CKOT-01/02: ringkasan, ongkir, voucher, buat pesanan
│   │       ├── KurirController.php      # aktif/nonaktif layanan kurir (FR-CKOT-04)
│   │       ├── PengaturanPengirimanController.php  # alamat asal toko (FR-CKOT-04)
│   │       └── VoucherController.php    # FR-CKOT-03: kelola voucher diskon
│   │   └── Pembayaran/
│   │       ├── PembayaranController.php # FR-PAYM-01 #1/#5: transaksi Snap + cek status
│   │       └── NotifikasiController.php # FR-PAYM-01 #2/#3/#4: webhook Midtrans
│   └── Middleware/
│       └── Auth/
│           ├── EnsureUserHasRole.php    # pembatasan akses per role (FR-AUTH-01 #7)
│           └── EnsureUserIsActive.php   # akun Nonaktif ditolak (FR-AUTH-01 #6)
├── Exceptions/
│   ├── Checkout/
│   │   ├── KeranjangBerubah.php         # item bermasalah saat pesanan dibentuk (#7)
│   │   ├── OngkirTidakTersedia.php      # ongkir gagal dihitung (#8)
│   │   └── VoucherTidakValid.php        # kode voucher ditolak (FR-CKOT-02 #2/#3/#5)
│   └── Profil/RajaOngkirException.php   # kegagalan layanan pencarian lokasi dan tarif
│   └── Pembayaran/MidtransException.php # payment gateway gagal (SI-01)
├── Mail/
│   ├── Auth/
│       ├── VerifyEmailMail.php          # email verifikasi bertoken
│       ├── VerifyNewEmailMail.php       # tautan konfirmasi email baru (FR-AUTH-06 #7)
│       ├── EmailChangeNoticeMail.php    # pemberitahuan ke email lama
│       └── ResetPasswordMail.php        # email reset password bertoken
│   └── Pesanan/
│       └── PembayaranMail.php           # kabar Lunas/kedaluwarsa (FR-PAYM-01 #2/#4)
├── Console/Commands/
│   ├── SinkronLayananKurir.php          # isi layanan kurir dari RajaOngkir (FR-CKOT-04)
│   ├── BatalkanPesananKedaluwarsa.php   # sapu pesanan lewat batas bayar (FR-SYS-01 #1)
│   ├── BatalkanMasaRevisi.php            # sapu pesanan lewat batas revisi (FR-SYS-01 #2)
│   ├── SelesaikanPesananOtomatis.php      # selesaikan pesanan terkirim 3 hari (FR-SYS-01 #5)
│   ├── PengingatRevisiDesain.php          # pengingat masa revisi tersisa 1 hari (FR-SYS-01 #3)
│   ├── ValidasiTerlambat.php              # eskalasi validasi > 2 hari kerja (FR-SYS-01 #4)
│   └── PengingatStokMenipis.php           # pengingat stok berulang tiap 24 jam (FR-SYS-01 #6)
│   └── BackupHarian.php                   # cadangan database + berkas, retensi 7 hari (NFR-AVL-01)
├── Rules/NomorTelepon.php               # format nomor telepon +62 (dipakai auth + profil)
├── Support/
│   ├── BatasPermintaan.php              # balasan 429 Bahasa Indonesia (NFR-LOC-01)
│   ├── GambarPublik.php                 # URL gambar dari disk publik
│   ├── MasalahItemKeranjang.php         # label masalah item, dipakai keranjang + checkout
│   ├── ProksiTerpercaya.php             # alamat proxy TLS tepercaya (NFR-SEC-02)
│   ├── PemakaianVoucher.php             # hitung kuota/pemakaian voucher (FR-CKOT-02 #3-#5)
│   └── RingkasanPesanan.php             # status pesanan/pembayaran/desain, dipakai daftar + checkout (FR-ORDR-01)
├── Services/
│   ├── Checkout/
│   │   └── VoucherDiskon.php            # validasi kode + hitung potongan (FR-CKOT-02)
│   └── Profil/
│       ├── LokasiDitawarkan.php         # ingatan hasil pencarian lokasi (24 jam)
│       └── RajaOngkir.php               # client RajaOngkir: pencarian lokasi + tarif
│   └── Pembayaran/
│       ├── Midtrans.php                 # client Midtrans: Snap + cek status (SI-01)
│       ├── JumlahMidtrans.php           # baca `gross_amount` sebelum jadi rupiah
│       ├── KabarPembayaran.php          # kabar in-app + email saat Lunas/kedaluwarsa
│       └── SinkronPembayaran.php        # pemetaan status gateway → keadaan lokal (#2–#5)
└── Models/
    ├── Auth/
    │   └── User.php                     # model modul auth (27 model total sesuai skema SRS)
    ├── Produk/
    │   ├── Category.php                 # kategori produk (hapus = restrict)
    │   ├── Product.php                  # produk
    │   ├── ProductImage.php             # gambar produk (urut tampil)
    │   └── Variant.php                  # varian/SKU: stok_fisik + stok_direservasi
    └── Profil/
        └── Address.php                  # alamat pengiriman user

bootstrap/app.php                        # alias middleware + handler JSON untuk tautan kedaluwarsa
database/factories/Auth/UserFactory.php  # factory mengikuti subfolder modelnya
database/migrations/                     # 31 migrasi (tetap flat)
routes/auth.php                          # login, registrasi, verifikasi, reset password
routes/profil.php                        # profil, ganti email, pencarian lokasi
routes/produk.php                        # kelola kategori, produk, dan varian (FR-PROD-01/02/03)
routes/katalog.php                       # katalog, detail, filter (FR-KTLG-01/02/03)
routes/keranjang.php                     # keranjang belanja (FR-CART-01/02)
routes/checkout.php                      # ringkasan, ongkir, voucher, buat pesanan (FR-CKOT-01/02/03/04)
routes/pembayaran.php                    # transaksi Snap + cek status (FR-PAYM-01 #1/#5), riwayat + bukti bayar (FR-PAYM-04 #1/#3)
routes/notifikasi-pembayaran.php         # webhook gateway, di luar grup `web` (FR-PAYM-01 #2/#3/#4)
routes/pesanan.php                       # pesanan User (FR-ORDR-01/02/04/05), produksi + pengiriman Admin (FR-ORDR-03/04), permohonan pembatalan Admin (FR-ORDR-06)
routes/notifikasi.php                    # daftar notifikasi in-app, jumlah belum dibaca, tanda baca
routes/scm.php                           # stok, PO, distributor, laporan Admin SCM (FR-SCM-01 #1/#4/#5/#6, FR-SCM-02 #1-#3, FR-SCM-03 #1-#6, FR-SCM-04 #1-#4, FR-SCM-05 #1-#5)
routes/console.php                       # jadwal `orders:kedaluwarsa`, `orders:revisi-kedaluwarsa`, `orders:selesai-otomatis`, plus tiga pengingat (FR-SYS-01) tiap menit
routes/web.php                           # halaman utama
lang/id/validation.php                   # seluruh pesan validasi Bahasa Indonesia + pesan yang ditetapkan dokumen
resources/views/laporan/keuangan-pdf.blade.php  # template PDF laporan keuangan (FR-SCM-05 #5)
tests/Feature/                           # pengujian perilaku per kebutuhan
```

Aturan penataan: file dikelompokkan per modul SRS ke **subfolder di dalam folder Laravel yang sudah ada** (`Controllers/Auth`, `Models/Auth`, `Mail/Auth`, `Middleware/Auth`, `database/factories/Auth`, `lang/id`) - tidak ada folder top-level baru di luar folder standar Laravel. Migrasi sengaja **tetap flat** di `database/migrations/` dan nama filenya tidak pernah diubah, karena tabel `migrations` mencatat nama file yang sudah dijalankan; mengubah nama/timestamp membuat migrasi lama dianggap belum jalan.

## Menjalankan di lokal

Prasyarat: PHP 8.3+, Composer, PostgreSQL 15+, ekstensi `pdo_pgsql`.

Ekspor PDF memakai `barryvdh/laravel-dompdf` yang ikut terpasang lewat `composer install`; tidak ada ekstensi PHP tambahan di luar `dom` dan `mbstring`.

```bash
git clone https://github.com/Dhikasync/Ecommerce_2dCustom_with_SCM.git
cd Ecommerce_2dCustom_with_SCM
composer install
copy .env.example .env          # Windows; pakai cp di Linux/macOS
php artisan key:generate
```

Buat dua basis data:

```sql
CREATE DATABASE nichibag_db;
CREATE DATABASE nichibag_test;
```

Sesuaikan `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=nichibag_db
DB_USERNAME=postgres
DB_PASSWORD=...
RAJAONGKIR_API_KEY=...          # kosong membuat pencarian lokasi dan ongkir gagal
RAJAONGKIR_BASE_URL=https://rajaongkir.komerce.id/api/v1
```

Lalu:

```bash
php artisan migrate
php artisan storage:link   # agar gambar produk di storage/app/public bisa diakses lewat /storage
php artisan serve          # http://127.0.0.1:8000
```

Urutan penyiapan data awal: akun Admin dibuat di luar aplikasi, alamat asal toko diisi
lewat `PUT /admin/pengaturan-pengiriman`, lalu daftar layanan kurir diisi dari RajaOngkir:

```bash
# Rute contoh antar kota: layanan yang tersimpan adalah yang benar-benar dijual.
php artisan rajaongkir:sinkron-layanan --kurir=jne,pos,tiki --tujuan=17601

# Asal dari pengaturan pengiriman; --asal dipakai kalau ingin kode lain.
php artisan rajaongkir:sinkron-layanan --asal=4816 --tujuan=17601
```

Perintah ini memakai kuota RajaOngkir (satu permintaan per kurir) dan butuh jaringan.
Layanan yang didapat tersimpan sebagai **nonaktif**; Admin memilih mana yang ditawarkan.

Tanpa `--tujuan`, rute contohnya asal ke asal. Rute satu kecamatan hanya menawarkan
layanan dalam kota (`CTC`) dan truk (`JTR`), bukan `REG`/`YES` antar kota, sehingga
perintah memberi peringatan dan hasilnya tidak mewakili layanan yang dijual toko.

Kuota RajaOngkir dihitung **per panggilan HTTP**, bukan per endpoint: pencarian lokasi
(`GET /lokasi`) sama mahalnya dengan hitung tarif (`POST /checkout/ongkir`). Karena itu
batasi `--kurir` ke kurir yang dipakai, dan jangan jalankan sinkronisasi berulang tanpa
alasan — hasilnya idempoten di database, tetapi tetap memotong kuota.

### Scheduler pembatalan otomatis (FR-SYS-01 #1)

Pesanan berstatus **Menunggu Pembayaran** yang melewati `kadaluwarsa_pada` dibatalkan
oleh perintah terjadwal. Di server, jalankan cron Laravel sekali — `* * * * * cd /path/aplikasi && php artisan schedule:run` — karena jadwalnya didefinisikan di
`routes/console.php`, bukan di crontab.

```bash
# Menjalankan pemeriksaan sekali secara manual (juga dipakai test).
php artisan orders:kedaluwarsa
# 2 pesanan dibatalkan karena batas pembayaran lewat.

# Melihat jadwal yang terdaftar.
php artisan schedule:list
```

Efek satu pesanan: status pesanan `dibatalkan` disertai `alasan_pembatalan`
("Batas pembayaran 24 jam terlewat" dari scheduler, "Pembayaran kedaluwarsa di
payment gateway" dari jalur `expire`), baris `payments` yang masih `belum_dibayar`
atau `gagal` menjadi `kedaluwarsa`, Stok Direservasi dilepas (Stok Fisik tidak
disentuh), satu baris riwayat status dengan `diubah_oleh` kosong, dan notifikasi
email + in-app. Pesanan yang sudah Lunas dan pesanan custom yang masih
Menunggu Validasi tidak ikut tersapu.

### Konfirmasi otomatis pesanan diterima (FR-SYS-01 #5)

Pesanan **Dikirim** yang lewat tiga hari kalender sejak `dikirim_pada` dan belum
dikonfirmasi User diselesaikan oleh perintah terjadwal yang berjalan tiap menit.

```bash
php artisan orders:selesai-otomatis
# 2 pesanan diselesaikan otomatis setelah 3 hari kalender.
```

Efek satu pesanan: status menjadi `selesai`, `selesai_pada` diisi waktu proses,
satu baris riwayat `dikirim → selesai` dengan `diubah_oleh` kosong (pelakunya
Sistem) dan catatan `FR-SYS-01 #5`, lalu notifikasi email + in-app yang sama
dengan tombol "Pesanan Diterima". Setelah itu pesanan langsung memenuhi syarat
ulasan (FR-ORDR-05). Pesanan yang belum tiga hari, yang sudah `selesai`, dan yang
dibatalkan tidak ikut tersapu.

### Pengingat terjadwal (FR-SYS-01 #3/#4/#6)

Tiga perintah berjalan tiap menit dan masing-masing memakai penanda `pengingat_*_pada`
supaya satu kondisi hanya dikabarkan sekali (kecuali pengingat stok yang memang berulang).

```bash
# Masa revisi desain tersisa <= 1 hari kalender: pengingat ke User + tautan editor.
php artisan desain:pengingat-revisi

# Desain menunggu validasi lebih dari 2 hari kerja: Admin Ecommerce + User diberi tahu.
php artisan desain:validasi-terlambat

# Stok menipis/habis tanpa PO aktif: pengingat ke Admin SCM tiap 24 jam.
php artisan stok:pengingat-menipis
```

- **#3** memakai `designs.batas_revisi_pada`; pesannya memuat sisa jam dan
  `route('desain.editor')`, lalu `pengingat_revisi_pada` diisi. Penanda dikosongkan
  lagi saat Admin meminta revisi putaran berikutnya.
- **#4** menghitung 2 hari kerja dengan `addWeekdays()` (Sabtu/Minggu dilewati, libur
  nasional tidak dihitung sesuai definisi SRS Bab 2) dari `designs.diajukan_pada`.
  Pesanan **tidak** dibatalkan; daftar validasi menampilkan `terlambat_divalidasi`.
- **#6** memakai aturan status dan daftar PO aktif yang sama dengan `KabarStok`,
  sehingga ambang "menipis" di daftar stok dan pengingat tidak pernah berbeda.
- **#8**: `App\Services\Sistem\KabarPengingat` menulis notifikasi in-app dan email
  dalam satu transaksi. Bila email gagal, baris notifikasi ikut batal, kegagalan
  dicatat `Log::error`, penanda tidak diisi, dan siklus berikutnya mengulang.

Di Windows, `php.ini` sering tidak punya CA bundle sehingga panggilan nyata gagal dengan
`cURL error 60: SSL certificate ... unable to get local issuer certificate`. Perbaikannya
di luar repo:

```ini
; php.ini
curl.cainfo = "D:\php\extras\ssl\cacert.pem"
openssl.cafile = "D:\php\extras\ssl\cacert.pem"
```

Berkas CA-nya diunduh dari `https://curl.se/ca/cacert.pem`. Tanpa itu `GET /lokasi` dan
`POST /checkout/ongkir` dijawab `422` walau `RAJAONGKIR_API_KEY` benar.

## Pengujian

```bash
php artisan test
```

Pengujian berjalan di basis data terpisah `nichibag_test` (diatur di `phpunit.xml`), memakai PostgreSQL — bukan SQLite — supaya constraint dan tipe kolom yang dipakai produksi ikut teruji.

Status terakhir: **873 test lulus, 3743 assertion** (dijalankan lokal dan otomatis di CI).

Setiap push dan pull request ke `main` menjalankan `.github/workflows/tests.yml` di GitHub Actions: PHP 8.5, PostgreSQL 18, pemeriksaan format Laravel Pint, lalu seluruh test. Pekerjaan dianggap selesai hanya kalau badge CI hijau.

Keamanan sesi: password yang berubah (lewat reset maupun dari halaman profil) langsung memutus sesi lain lewat `AuthenticateSession`, dan akun Nonaktif ditolak middleware `active` walaupun masih memegang cookie lama. Waktu respons login disamakan dengan hash palsu saat email tidak ditemukan, dan email reset/verifikasi dikirim setelah respons terkirim, supaya waktu respons tidak membocorkan email mana yang terdaftar.

Token verifikasi email disimpan sebagai hash SHA-256, bukan token asli, sehingga isi tabel `users` yang bocor tidak bisa dipakai memverifikasi email orang lain. Email selalu disimpan dalam huruf kecil, dan redirect setelah login hanya diterima kalau host tujuannya sama dengan `APP_URL`.

### Catatan untuk presentasi (simulasi)

- Status **pesanan** diubah lewat aksi yang memang ada di dokumen: Admin menekan "Mulai Cetak" (#5), "Siap Kirim" (#6), menginput nomor resi (FR-ORDR-04 #1), dan User menekan "Pesanan Diterima" (#4). Tidak ada tombol untuk mengubah status **tracking**.
- Status **tracking** berasal dari ekspedisi dan dibaca otomatis lewat `POST track/waybill` saat detail pesanan `Dikirim` dibuka. Aplikasi hanya membaca `summary.status` + `manifest[]`, tidak menyimpannya ke database, dan tidak menentukan nilainya.
- Bukti logika untuk presentasi adalah tes otomatis yang memakai **TEST FIXTURE — BUKAN contoh asli RajaOngkir**. Fixture hanya memakai field terverifikasi (`awb`, `courier`, `last_phone_number`, `delivered`, `summary`, `manifest`) untuk membuktikan perakitan request dan tampilan respons.
- Tanpa AWB sungguhan dari kurir, aplikasi menampilkan pesan fallback `"Status pengiriman belum tersedia, silakan coba lagi"`. Itu hasil yang jujur untuk simulasi, bukan kegagalan fitur dan bukan alasan untuk mengarang status.
- Untuk kurir tanpa dukungan AWB, detail menampilkan `"tracking tidak tersedia untuk kurir ini"` beserta homepage resmi terverifikasi; `sentral` sengaja bernilai `null` karena situsnya tidak dapat diverifikasi.

## Lingkungan pengembangan (Windows)

Sebelum aplikasi bisa memanggil layanan HTTPS mana pun (Midtrans, RajaOngkir), PHP harus
tahu daftar otoritas sertifikat yang dipercaya. Di Windows, dua setelan `php.ini` ini sering
kosong secara bawaan:

```ini
curl.cainfo = "D:\php\extras\ssl\cacert.pem"
openssl.cafile = "D:\php\extras\ssl\cacert.pem"
```

- `curl.cainfo` dipakai `Illuminate\Support\Facades\Http` (Guzzle/cURL) — jalur semua
  panggilan Midtrans dan RajaOngkir.
- `openssl.cafile` dipakai pembungkus stream PHP, termasuk `file_get_contents()` dan
  pengiriman email lewat SMTP.

Gejala kalau keduanya kosong, dan pesannya menyesatkan karena **tidak menyebut sertifikat**:

| Tempat | Yang terlihat |
| --- | --- |
| `POST /pesanan/{nomor}/pembayaran` | gagal membuat transaksi Midtrans |
| `GET /lokasi`, `POST /checkout/ongkir` | `422` "Ongkir belum dapat dihitung, silakan coba lagi" |
| Log | `cURL error 60: SSL certificate ... unable to get local issuer certificate` |

Cara memperbaiki:

1. Unduh `cacert.pem` terbaru dari `https://curl.se/ca/cacert.pem`, taruh di folder yang
   tetap (contoh `D:\php\extras\ssl\cacert.pem`).
2. Isi dua baris di atas pada `php.ini` yang benar-benar dipakai — cek dengan
   `php --ini` pada baris **Loaded Configuration File**.
3. Pastikan terbaca: `php -i` harus menampilkan path itu pada `curl.cainfo` dan
   `openssl.cafile`.
4. Hentikan lalu jalankan ulang `php artisan serve` / `schedule:work`; proses yang sudah
   berjalan memakai setelan lama.

Yang **tidak** boleh dilakukan: mematikan verifikasi TLS (`verify => false`, `CURLOPT_SSL_VERIFYPEER`)
atau memakai CA bundle lama. Bundle bawaan Laragon bisa tertinggal bertahun-tahun; sertifikat
yang kedaluwarsa menghasilkan gejala yang sama. `php.ini` adalah berkas mesin, bukan berkas
proyek — jangan pernah dimasukkan ke repo.

Bukti bahwa perbaikan berhasil bukan dari `php -i`, melainkan dari aplikasi: hitung ongkir
mengembalikan tarif (bukan `422`) dan halaman pembayaran menghasilkan `snap_token`.

### Data demo

`php artisan db:seed --class=DemoSeeder` menyiapkan data minimum supaya alur checkout sampai
pembayaran bisa diuji tanpa mengisi manual:

| Yang dibuat | Isi |
| --- | --- |
| Akun Admin | `admin@nichibag.test` (Ecommerce) dan `scm@nichibag.test` (SCM), kata sandi `password`, email terverifikasi |
| Alamat toko | `shop_settings` baris tunggal berisi kode lokasi RajaOngkir + alamat demo |
| Katalog | 2 kategori, 2 produk jadi aktif, 3 varian berstok dengan baris `stock_movements` `stok_awal` |
| Layanan kurir | `jne REG`, `jne YES`, dan `pos Pos Reguler` diaktifkan **bila barisnya sudah ada** |

- Aman dijalankan berulang: baris yang sudah ada tidak ditimpa, jadi stok yang sudah berubah
  karena penjualan tidak dikembalikan ke angka demo.
- Kata sandi `password` hanya untuk demo lokal. Ganti sebelum aplikasi bisa diakses orang lain.
- Alamat toko pada seeder adalah **data contoh**; alamat sebenarnya diisi lewat pengaturan
  pengiriman.
- Seeder sengaja **tidak** memanggil RajaOngkir, karena setiap panggilan memotong kuota.
  Setelah alamat toko terisi, jalankan sinkronisasi layanan kurir satu kali (bagian 3 di bawah),
  lalu jalankan seeder lagi: layanan yang dipilih (`jne REG`, `jne YES`, `pos Pos Reguler`)
  akan aktif. Baris yang tidak dipilih tetap Nonaktif, sesuai FR-CKOT-04 #4.

## Sebelum dipasang di produksi

`.env.example` disetel untuk pengembangan lokal. Di server, tiga hal yang paling sering
terlewat adalah **URL notifikasi Midtrans**, **kunci RajaOngkir**, dan **cron scheduler** —
tanpa ketiganya aplikasi tetap menyala, tetapi pembayaran tidak pernah lunas, ongkir
gagal dihitung, dan pesanan tidak pernah kedaluwarsa.

### 1. Nilai `.env`

| Kunci | Nilai produksi | Alasan |
| --- | --- | --- |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | Pesan error dan stack trace tidak boleh tampil ke pengunjung |
| `APP_KEY` | hasil `php artisan key:generate` | Sesi dan data terenkripsi memakai kunci ini; jangan dibagi ke repo |
| `APP_URL` | `https://domain-anda` | Dipakai membandingkan host redirect setelah login dan menyusun tautan absolut di email (verifikasi, reset, pengingat revisi) |
| `DB_CONNECTION` dkk. | `pgsql` + host/port/database/user/password | Basis data produksi terpisah dari `nichibag_test` |
| `SESSION_DRIVER` | `database` | Sesi tidak hilang saat proses PHP restart |
| `SESSION_SECURE_COOKIE` | `true` | Cookie sesi hanya dikirim lewat HTTPS |
| `SESSION_ENCRYPT` | `true` | Isi cookie sesi dienkripsi |
| `CACHE_STORE` | `database` (atau redis) | Cache lokasi 24 jam dan kunci `withoutOverlapping()` butuh store bersama, bukan `array` |
| `MAIL_MAILER` | `smtp` + host/port/user/password, `MAIL_FROM_ADDRESS` domain sendiri | Dengan `log`, tautan verifikasi dan notifikasi hanya masuk ke `storage/logs/laravel.log` |
| `LOG_LEVEL` | `warning` atau `info` | `debug` membanjiri disk dan bisa memuat data pribadi |

`QUEUE_CONNECTION` boleh tetap `database`: saat ini **tidak ada Job** yang diantrekan —
semua email dikirim langsung dengan `Mail::to()->send()`. Jadi worker belum wajib
(lihat poin 5).

### 2. Midtrans (SI-01, FR-PAYM-01)

1. Isi `MIDTRANS_MERCHANT_ID`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan setel
   `MIDTRANS_IS_PRODUCTION=true` setelah memakai kunci produksi. Server key hanya hidup
   di server; client key dipakai Snap di browser.
2. Di dashboard Midtrans, buka **Settings → Configuration** dan isi **Payment Notification
   URL** dengan `https://domain-anda/pembayaran/notifikasi`. Alamat ini yang dipanggil
   Midtrans, bukan browser: route-nya sengaja dipasang di luar middleware `web`
   (`routes/notifikasi-pembayaran.php`), sehingga tidak ada sesi dan tidak ada CSRF —
   keasliannya dibuktikan `signature_key`.
3. Isi juga **Snap redirect/finish URL** ke halaman yang menampilkan hasil pembayaran.
   Aplikasi ini backend-only; `POST /pesanan/{nomor}/pembayaran` mengembalikan
   `snap_token` dan `redirect_url` yang dibuka frontend.
4. Uji dari dashboard (**Send test notification**) atau dengan transaksi sandbox, lalu
   pastikan baris `payments` menjadi `lunas` dan pesanan berpindah dari
   `menunggu_pembayaran` ke `diproses`. Endpoint ini tidak boleh dilindungi basic auth
   atau firewall yang memblokir Midtrans.
5. Kalau `signature_key` tidak cocok, server menjawab `403` dan tidak ada status yang
   berubah — itu tanda server key salah, bukan bug aplikasi.

Notifikasi yang datang berulang aman: status dibaca ulang di bawah kunci sebelum diubah,
jadi `lunas` tidak diproses dua kali.

### 3. RajaOngkir (FR-PROF-01 #4, FR-CKOT-01 #3)

- `RAJAONGKIR_API_KEY` **hanya** di `.env` server. Kunci tidak pernah dikirim ke browser;
  pencarian lokasi dan hitung ongkir selalu lewat backend.
- `RAJAONGKIR_BASE_URL` ditulis tanpa garis miring di akhir
  (`https://rajaongkir.komerce.id/api/v1`); client menormalkan kalau tetap ada.
- Setelah deploy, isi daftar layanan kurir sekali:

  ```bash
  php artisan rajaongkir:sinkron-layanan --kurir=jne,pos,tiki --tujuan=17601
  ```

  Tanpa baris di `courier_services`, halaman checkout tidak menampilkan kurir dan
  `POST /checkout/ongkir` menjawab `422`.
- Kuota dihitung per panggilan HTTP, jadi jangan menjalankan sinkronisasi berulang tanpa
  alasan.

### 4. Cron scheduler (FR-SYS-01)

Semua proses berbasis waktu didefinisikan di `routes/console.php`, jadi cukup **satu**
baris cron yang memanggil Laravel tiap menit:

```cron
* * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
```

Di Windows Server, buat Task Scheduler dengan aksi yang sama (`php artisan schedule:run`,
setiap 1 menit). Jangan menjalankan `php artisan schedule:work` di server bersama cron —
keduanya akan menjalankan tugas yang sama.

Tujuh command yang ikut berjalan:

| Command | Aturan |
| --- | --- |
| `orders:kedaluwarsa` | FR-SYS-01 #1 — batas bayar 24 jam |
| `orders:revisi-kedaluwarsa` | FR-SYS-01 #2 — masa revisi desain 3 hari |
| `orders:selesai-otomatis` | FR-SYS-01 #5 — konfirmasi otomatis 3 hari kalender |
| `desain:pengingat-revisi` | FR-SYS-01 #3 — sisa ≤ 1 hari kalender |
| `desain:validasi-terlambat` | FR-SYS-01 #4 — lebih dari 2 hari kerja |
| `stok:pengingat-menipis` | FR-SYS-01 #6 — pengingat berulang tiap 24 jam |
| `backup:harian` | NFR-AVL-01 — cadangan database + berkas, 01.00 |

Semua memakai `withoutOverlapping()`, yang butuh cache bersama. Bila aplikasi dijalankan
di lebih dari satu server, `CACHE_STORE` harus `database`/`redis` yang sama — kalau tidak,
kunci overlap tidak berlaku dan pengingat bisa dobel.

Zona waktu ditulis tetap `Asia/Jakarta` di `config/app.php` (NFR-LOC-01), sehingga
perhitungan "24 jam", "3 hari kalender", dan "2 hari kerja" tidak bergantung zona waktu
server. Pastikan jam server memakai NTP; jam yang meleset membuat scheduler terlalu cepat
atau terlambat.

Cek sekali setelah deploy:

```bash
php artisan schedule:list     # keenam command muncul, Next Due tiap menit
php artisan orders:kedaluwarsa   # boleh dijalankan manual; hasilnya idempoten
```

### 5. Cadangan harian (NFR-AVL-01, OPSIONAL)

`php artisan backup:harian` membuat dua berkas per hari di folder cadangan:

| Berkas | Isi | Sumber |
| --- | --- | --- |
| `database-YYYY-MM-DD.sql.gz` | dump SQL penuh, gzip | `pg_dump` pada koneksi `pgsql` |
| `berkas-YYYY-MM-DD.zip` | hasil desain, gambar produk, template | disk `public` (`storage/app/public`) |

```bash
php artisan backup:harian                 # retensi dari config (7 hari)
php artisan backup:harian --retensi=14    # sekali jalan dengan retensi lain
```

- Folder bawaan `storage/app/backup`, diubah lewat `BACKUP_FOLDER` (relatif terhadap
  `storage/`, atau jalur penuh). Arahkan ke disk lain bila cadangan tidak boleh berada
  di disk yang sama dengan aplikasi.
- Retensi 7 hari berarti hari ini dan 6 hari sebelumnya masih dapat dipulihkan; yang
  lebih tua dihapus. Hanya berkas berpola nama cadangan yang disentuh, berkas lain di
  folder itu tidak.
- `pg_dump` harus ada di `PATH` server; bila tidak, isi `BACKUP_PG_DUMP` dengan jalur
  penuh. Kata sandi dikirim lewat `PGPASSWORD` di lingkungan proses, bukan argumen,
  karena argumen perintah terlihat di daftar proses.
- Perintah **gagal** (exit 1) bila `pg_dump` menolak, dan tidak meninggalkan berkas
  setengah jadi: dump ditulis ke `.tmp` lalu dipindah setelah utuh.
- Memulihkan: `gunzip -c database-YYYY-MM-DD.sql.gz | psql -U <user> <db>`, lalu
  `unzip berkas-YYYY-MM-DD.zip -d storage/app/public`.

### 6. Worker queue (belum diperlukan)

Aplikasi belum memakai Job/`ShouldQueue`; email verifikasi, reset password, perubahan
status, dan pengingat dikirim langsung di proses web. Artinya `php artisan queue:work`
tidak perlu dijalankan dan `QUEUE_CONNECTION=database` tidak menumpuk apa pun. Kalau nanti
email dipindah ke antrean, jalankan worker lewat Supervisor:

```ini
[program:nichibag-worker]
command=php /path/ke/aplikasi/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
```

Tabel `jobs` dan `failed_jobs` sudah tersedia dari migrasi bawaan, jadi tidak perlu migrasi
baru.

### 7. Urutan perintah deploy

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force        # tanpa konfirmasi interaktif
php artisan storage:link           # /storage untuk foto produk, template, preview desain
php artisan config:cache           # setelah .env final
php artisan view:cache
php artisan route:cache            # aman: tidak ada route berisi closure
```

- `route:cache` dan `optimize` sekarang boleh dipakai: tidak ada lagi route berisi
  Closure. Penyebabnya dua — route `/` dipindah ke `HomeController`, dan disk `local`
  tidak lagi `serve` sehingga framework tidak mendaftarkan `GET/PUT storage/{path}`.
  Jangan menambahkan route berisi closure baru; itu akan menggagalkan cache di CI/deploy.
- Setiap kali `.env` berubah, jalankan `php artisan config:clear` lalu `config:cache` lagi;
  selama config ter-cache, perubahan `.env` tidak terbaca.
- Folder `storage/` dan `bootstrap/cache/` harus dapat ditulis proses PHP.
- Bila TLS diputus di reverse proxy (Nginx/Caddy/Cloudflare/tunnel), proxy itu harus
  dipercaya agar header `X-Forwarded-Proto` dipakai. Loopback (`127.0.0.1`, `::1`) sudah
  otomatis dipercaya, jadi ngrok/cloudflared di mesin yang sama langsung jalan. Proxy di
  mesin lain ditambahkan lewat `TRUSTED_PROXIES` (dipisah koma). Jangan diisi `*`: semua
  alamat jadi boleh memalsukan `X-Forwarded-*`.
- Health check tersedia di `GET /up` (tanpa login) untuk pemantauan uptime; jangan pakai
  halaman lain sebagai probe.
- Setelah deploy, jalankan `php artisan backup:harian` sekali dan periksa kedua berkas
  muncul di folder cadangan. Cadangan yang belum pernah dibuat sama dengan tidak punya
  cadangan, dan yang paling sering rusak justru yang baru dipasang.
- Migrasi membuat tabel; **akun Admin tidak dibuat aplikasi** — akun Admin Ecommerce dan
  Admin SCM disiapkan di luar aplikasi saat setup, sesuai aturan proyek.
- Untuk pemeliharaan singkat, pakai `php artisan down` sebelum migrasi dan `php artisan up`
  sesudahnya; jangan biarkan halaman error terbuka ke publik.

## Endpoint yang tersedia

Semua route dipisah per modul di `routes/*.php` dan memakai session guard. Respons berupa JSON (backend tanpa Blade).

| Metode | Path | Nama route | Middleware | Keterangan |
| --- | --- | --- | --- | --- |
| GET | `/` | `home` | — | Halaman utama (sementara JSON) |
| POST | `/register` | `register.store` | `guest`, throttle 6/menit | FR-AUTH-02 |
| GET | `/email/verify/{id}/{hash}` | `verification.verify` | `signed`, throttle 6/menit | FR-AUTH-06 |
| GET | `/email/verify` | `verification.notice` | — | Halaman "Cek email Anda" |
| POST | `/email/verification-notification` | `verification.send` | batas 5/15 menit per email+IP | Kirim ulang verifikasi |
| POST | `/login` | `login.store` | `guest` | FR-AUTH-01/03, batas 5 gagal/15 menit per akun, 20 per IP |
| GET | `/login` | `login` | `guest` | Halaman login |
| POST | `/logout` | `logout` | `auth` | Mengakhiri sesi |
| POST | `/forgot-password` | `password.email` | `guest`, throttle 6/menit | FR-AUTH-04 |
| GET | `/reset-password/{token}` | `password.reset` | `guest` | Halaman password baru |
| POST | `/reset-password` | `password.store` | `guest`, throttle 6/menit | Simpan password baru (sekali pakai, 24 jam) |
| GET | `/lokasi?search=` | `lokasi.cari` | `auth`, `active`, throttle 30/menit | FR-PROF-01 #4/#11/#12, UC-08 — cari kecamatan/kelurahan lewat RajaOngkir; hasilnya diingat 24 jam sebagai lokasi yang boleh dipilih |
| GET | `/profil` | `profil.tampil` | `auth`, `active` | FR-PROF-01 #1 — nama, email, nomor telepon, foto profil (jika ada) |
| PUT | `/profil` | `profil.ubah` | `auth`, `active` | FR-PROF-01 #2/#3/#10 — ubah nama dan nomor telepon |
| PUT | `/profil/password` | `profil.password.ubah` | `auth`, `active`, throttle 6/menit | FR-PROF-01 #9 — ubah password dengan verifikasi password lama |
| GET | `/profil/alamat` | `alamat.index` | `auth`, `active` | FR-PROF-01 #1 — daftar alamat milik sendiri (utama lebih dulu) |
| POST | `/profil/alamat` | `alamat.store` | `auth`, `active` | FR-PROF-01 #4 — tambah alamat; `kode_lokasi` wajib berasal dari hasil `/lokasi`, label diambil dari server |
| PUT | `/profil/alamat/{id}` | `alamat.update` | `auth`, `active` | FR-PROF-01 #5 — ubah alamat dengan aturan lokasi yang sama |
| DELETE | `/profil/alamat/{id}` | `alamat.destroy` | `auth`, `active` | FR-PROF-01 #6 + Bab 4.2 — hapus alamat hanya jika tersisa lebih dari satu dan tidak dipakai pesanan berjalan; `422` "Minimal satu alamat harus tetap tersimpan" / "Alamat sedang dipakai pesanan berjalan, pilih alamat lain terlebih dahulu" |
| PUT | `/profil/alamat/{id}/utama` | `alamat.utama` | `auth`, `active` | FR-PROF-01 #7 — tandai alamat utama |
| PUT | `/profil/email` | `profil.email.ajukan` | `auth`, `active`, throttle 6/menit | FR-PROF-01 #8 — ajukan email baru; email lama tetap berlaku |
| GET | `/profil/email/verify/{id}/{hash}` | `profil.email.verify` | `signed`, throttle 6/menit | FR-AUTH-06 #7 — konfirmasi email baru (tautan 24 jam, sekali pakai) |
| GET | `/katalog` | `katalog.index` | — | FR-KTLG-01, UC-12 — daftar produk aktif: foto, nama, badge Custom, `harga_mulai` dari varian termurah, MOQ terkecil, `status_stok`, rating, paginasi `per_page` (12, maks 50). FR-KTLG-03 — filter `kategori_id`, `jenis` (`jadi`/`custom`), cari `q`, urut `harga_asc` |
| GET | `/katalog/{id}` | `katalog.show` | — | FR-KTLG-02, UC-13 — detail produk: galeri, deskripsi, kategori, `harga_mulai`, dan `varian` (ukuran/warna/ketebalan, harga, berat, MOQ, `stok_tersedia`). `rating` (rata-rata, `null` bila belum ada), `jumlah_ulasan`, dan `ulasan[]` (`id`, `rating`, `komentar`, `is_edited`, `user` (`id`, `name`), `dibuat_pada`) melengkapi detail (FR-ORDR-05 #1). `404` "Produk tidak ditemukan" untuk produk terhapus, nonaktif, atau id non-angka |
| GET | `/kategori` | `katalog.kategori` | - | FR-KTLG-03 #1 - daftar kategori publik untuk pilihan filter: `id` dan `nama`, urut nama |
| GET | `/keranjang` | `keranjang.index` | `auth`, `active` | FR-CART-01 #1/#5 + FR-CART-02, UC-24/UC-25 - ringkasan dua bagian `jadi` dan `custom`; tiap bagian `items`, `total`, `bisa_checkout`. Tiap item membawa `label` (`null`, "Stok tidak mencukupi", "Produk tidak tersedia", atau pesan MOQ) dan `is_custom` untuk penanda "Custom". Pesan "Keranjang Anda kosong" hanya saat keduanya kosong |
| POST | `/keranjang/item` | `keranjang.item.store` | `auth`, `active` | FR-CART-01 #1/#2 - tambah item: `variant_id`, `quantity`, `design_id` (custom). Varian sama digabung. `422` "Minimal pemesanan untuk varian ini adalah {moq} pcs" / "Stok tidak mencukupi" / "Produk tidak tersedia" / "Produk custom harus ditambahkan dari preview desain" / "Buka preview desain terlebih dahulu sebelum menambahkan ke keranjang"; `404` "Desain tidak ditemukan" |
| PATCH | `/keranjang/item/{id}` | `keranjang.item.update` | `auth`, `active` | FR-CART-01 #3 - ubah `quantity` saja; MOQ dan Stok Tersedia diperiksa ulang, `harga_satuan` tidak berubah. `404` "Item keranjang tidak ditemukan" untuk item User lain |
| DELETE | `/keranjang/item/{id}` | `keranjang.item.destroy` | `auth`, `active` | FR-CART-01 #4 - hapus item; `404` "Item keranjang tidak ditemukan" untuk item User lain |
| GET | `/checkout?item_ids[]=` | `checkout.tampil` | `auth`, `active` | FR-CKOT-01 #2/#3/#6 + FR-CART-01 #4/#5 - ringkasan sebelum pesanan dibentuk: `items`, `subtotal_barang`, `berat_total`, `alamat.dipilih` (alamat utama **hanya** bila lokasinya terisi) + `alamat.daftar` (`bisa_dipakai`, `catatan` "Lengkapi lokasi"), `kurir` aktif saja, `sla_hari` + `estimasi_sla`. `422` "Pilih minimal satu item untuk di-checkout" / "Produk jadi dan produk custom di-checkout terpisah, selesaikan salah satunya terlebih dahulu"; `404` "Item keranjang tidak ditemukan" |
| POST | `/checkout/ongkir` | `checkout.ongkir` | `auth`, `active`, throttle 10/menit | FR-CKOT-01 #3/#8 - `item_ids[]`, `address_id`, `courier_id` → `subtotal_barang`, `berat_total`, `ongkir`, `total`. Gangguan RajaOngkir diulang sekali, lalu `422` "Alamat dan kurir wajib dipilih" (termasuk alamat tanpa lokasi, kurir nonaktif, atau alamat User lain) / "Ongkir belum dapat dihitung, silakan coba lagi". `Cache-Control: no-store` |
| POST | `/checkout` | `checkout.buat` | `auth`, `active`, throttle 6/menit | FR-CKOT-01 #1/#4/#5/#7 + FR-CKOT-02 #1 - buat pesanan: status `menunggu_pembayaran` (jadi, `kadaluwarsa_pada` +24 jam) atau `menunggu_validasi` (custom), `status_pembayaran` "belum_dibayar", `status_desain` "tidak_ada"/"menunggu_validasi", salinan alamat, Stok Direservasi naik, item terpilih keluar dari keranjang. `kode_voucher` opsional divalidasi ulang di bawah kunci, lalu `voucher_id`, `diskon_voucher`, dan `total` setelah potongan disimpan. `ongkir` dan `total` dari body diabaikan. `422` "Keranjang berubah, periksa kembali item Anda" + `data.items[].label`, atau pesan voucher FR-CKOT-02. `Cache-Control: no-store` |
| POST | `/checkout/voucher` | `checkout.voucher` | `auth`, `active`, throttle 20/menit | FR-CKOT-02 #1-#3/#5, UC-29 - `item_ids[]` + `kode_voucher`: mengembalikan `kode`, `jenis_potongan`, `nilai_potongan`, `batas_maksimal_potongan`, `minimal_belanja`, `subtotal_barang`, `diskon_voucher`, `total_belanja` (= subtotal - potongan). `422` "Kode voucher tidak valid atau sudah kedaluwarsa" (kode salah, nonaktif, di luar periode, atau minimal belanja belum terpenuhi) / "Voucher sudah pernah digunakan" (batas per User) / "Kuota voucher sudah habis". `Cache-Control: no-store` |
| GET | `/pesanan` | `pesanan.index` | `auth`, `active` | FR-ORDR-01 #1, NFR-SEC-03 - daftar "Pesanan Saya": `data[]` berisi `id`, `nomor_pesanan`, `status`, `status_pembayaran`, `status_desain`, `total`, `jumlah_item`, `nomor_resi`, `alasan_pembatalan`, `dibuat_pada`, `kadaluwarsa_pada`. Filter opsional `?status=` dari sembilan status Lampiran B; nilai lain dijawab `422` "status yang dipilih tidak valid". Hanya pesanan milik User yang login, urut terbaru. `401` tanpa login |
| GET | `/pesanan/{nomor}` | `pesanan.show` | `auth`, `active` | FR-ORDR-01 #2, NFR-SEC-03 - detail satu pesanan: seluruh isi baris daftar ditambah `subtotal_barang`, `ongkir`, `diskon_voucher`, `item[]` (`nama_produk`, `nama_varian`, `sku`, `quantity`, `harga_satuan`, `subtotal`, `is_custom`, `sla_hari`, `desain` berisi `id`/`status`/`versi`/`preview` atau `null`), `alamat` (salinan checkout), `kurir` (`kode`, `nama`, `layanan`), `dikirim_pada`, `selesai_pada`, dan `riwayat[]` (`status_lama`, `status_baru`, `oleh` = nama User/Admin atau "Sistem", `catatan`, `waktu`) urut kronologis. Nomor milik User lain dijawab `404` "Pesanan tidak ditemukan", sama seperti nomor yang tidak ada |
| POST | `/pesanan/{nomor}/terima` | `pesanan.terima` | `auth`, `active` | FR-ORDR-04 #4 - User mengonfirmasi pesanan `dikirim` menjadi `selesai`; `selesai_pada` diisi, riwayat ditulis dengan `diubah_oleh` = User, dan User dikabari in-app + email. `422` "Perubahan status tidak valid" untuk status lain; `404` "Pesanan tidak ditemukan" untuk nomor asing/milik User lain |
| POST | `/pesanan/{nomor}/batalkan` | `pesanan.batalkan` | `auth`, `active` | FR-ORDR-02 #1/#3 - pembatalan mandiri selama belum Lunas (`menunggu_pembayaran`, `menunggu_validasi`, `menunggu_revisi_desain`): `alasan` wajib, status jadi `dibatalkan`, `alasan_pembatalan` tersimpan, Stok Direservasi dilepas (Stok Fisik utuh) dan tercatat sebagai `pembatalan` di kartu stok, pembayaran yang belum selesai jadi `kedaluwarsa`, tautan gateway ditutup (best-effort), User dikabari in-app + email. `422` untuk status lain; `404` "Pesanan tidak ditemukan" untuk nomor asing/milik User lain |
| POST | `/pesanan/{nomor}/permohonan-pembatalan` | `pesanan.permohonan-pembatalan` | `auth`, `active` | FR-ORDR-02 #2/#4 - permohonan untuk pesanan sudah Lunas tetapi belum dikirim (`diproses`, `sedang_dicetak`, `siap_kirim`): `alasan` wajib, baris `cancellation_requests` berstatus `menunggu_persetujuan`, pesanan tidak berubah, seluruh Admin Ecommerce aktif menerima notifikasi in-app `permohonan_pembatalan`. `422` "Permohonan pembatalan Anda sedang diproses" untuk permohonan ganda, `422` "Pesanan yang sudah dikirim atau selesai tidak dapat dibatalkan" untuk `dikirim`/`selesai` |
| POST | `/pesanan/{nomor}/ulasan` | `pesanan.ulasan.store` | `auth`, `active` | FR-ORDR-05 #1-#3 - `order_item_id`, `rating` 1-5, `komentar` untuk pesanan `selesai`; ulasan tampil di `GET /katalog/{id}` dengan nama User. `422` "Rating wajib dipilih" / "Ulasan wajib diisi" / "Rating harus antara 1 sampai 5" / "Ulasan hanya dapat diberikan untuk pesanan yang sudah selesai" / "Anda sudah mengulas produk ini"; `404` "Pesanan tidak ditemukan" / "Item pesanan tidak ditemukan" |
| PUT | `/pesanan/{nomor}/ulasan/{id}` | `pesanan.ulasan.update` | `auth`, `active` | FR-ORDR-05 #3 - edit ulasan milik sendiri; `is_edited` menjadi `true`; `404` "Ulasan tidak ditemukan" untuk ulasan User lain |
| GET | `/admin/permohonan-pembatalan` | `admin.permohonan-pembatalan.index` | `auth`, `active`, `role:admin_ecommerce` | FR-ORDR-06 #1 - antrean permohonan `menunggu_persetujuan` urut tanggal pengajuan terlama: `id`, `nomor_pesanan`, `user` (`id`, `name`), `alasan`, `tahap_pesanan`, `diajukan_pada`. Permohonan yang sudah diputuskan tidak ikut ditampilkan |
| POST | `/admin/permohonan-pembatalan/{id}/setujui` | `admin.permohonan-pembatalan.setujui` | `auth`, `active`, `role:admin_ecommerce` | FR-ORDR-06 #2, FR-PAYM-04 #2, FR-SCM-01 #3 - `stok_dikembalikan` wajib (`true` = barang masih utuh, `false` = sudah dicetak/terpakai): permohonan jadi `disetujui`, pesanan `dibatalkan` + `alasan_pembatalan`, riwayat mencatat Admin, pembayaran direfund penuh lewat Midtrans lalu menjadi `dikembalikan`, Stok Fisik bertambah hanya bila `true`, dan keputusan apa pun tercatat di kartu stok. User dikabari in-app + email. `422` "Perlakuan stok wajib dipilih" / "Pesanan yang sudah dikirim atau selesai tidak dapat dibatalkan" / "Permohonan pembatalan sudah diputuskan"; `502` "Refund belum dapat diproses, silakan coba lagi" bila gateway menolak (tidak ada yang berubah); `404` "Permohonan pembatalan tidak ditemukan" |
| POST | `/admin/permohonan-pembatalan/{id}/tolak` | `admin.permohonan-pembatalan.tolak` | `auth`, `active`, `role:admin_ecommerce` | FR-ORDR-06 #3/#4 - `alasan_penolakan` wajib: permohonan jadi `ditolak`, pesanan tetap pada tahap sebelumnya, stok dan pembayaran tidak disentuh, User dikabari in-app + email berisi alasan. `422` "Alasan penolakan wajib diisi" / "Permohonan pembatalan sudah diputuskan"; `404` "Permohonan pembatalan tidak ditemukan" |
| POST | `/pesanan/{nomor}/pembayaran` | `pembayaran.buat` | `auth`, `active`, throttle 10/menit | FR-PAYM-01 #1, UC-31 - buat transaksi Snap untuk pesanan produk jadi berstatus `menunggu_pembayaran`: `data.nomor_pesanan`, `snap_token`, `redirect_url` (hanya saat transaksi baru), `jumlah`, `kadaluwarsa_pada`. Nominal diambil dari `orders.total`. Membuka ulang memakai token yang masih aktif (`200`), percobaan baru setelah `gagal` membuat baris baru (`201`). `422` "Pesanan ini sudah dibayar" / "Pesanan ini tidak dapat dibayar" / "Pembayaran hanya dapat dilakukan setelah desain disetujui" / "Batas pembayaran pesanan sudah lewat" / "Pembayaran belum dapat diproses, silakan coba lagi"; `404` "Pesanan tidak ditemukan". `Cache-Control: no-store` |
| POST | `/pembayaran/notifikasi` | `pembayaran.notifikasi` | **tanpa** `web` (tanpa sesi/CSRF), throttle 60/menit | FR-PAYM-01 #2/#3/#4, UC-31, KM-02 - webhook Midtrans: `order_id`, `status_code`, `gross_amount`, `signature_key`, `transaction_status`, `transaction_id`, `payment_type`, `fraud_status`. Tanda tangan `sha512(order_id+status_code+gross_amount+server_key)` diperiksa dengan `hash_equals` sebelum satu baris pun berubah → `403` "Tanda tangan notifikasi tidak sah". Efek status sama dengan `pembayaran.cek`; `transaction_status` yang tidak mengubah apa pun (`pending`) dijawab `200` tanpa efek. Notifikasi ganda diproses sekali dan tidak mengirim kabar dua kali. `422` "Nominal pembayaran tidak cocok dengan pesanan" / "Nominal pembayaran tidak dikenali" / "Pembayaran untuk pesanan ini belum dibuat"; `404` "Pesanan tidak ditemukan" |
| GET | `/riwayat-pembayaran` | `riwayat-pembayaran.index` | `auth`, `active` | FR-PAYM-04 #1, NFR-SEC-03 - daftar transaksi pembayaran milik User, terbaru dulu: `id`, `nomor_pesanan`, `tanggal` (`dibayar_pada` atau waktu pembuatan), `metode`, `nominal`, `status`, `refund` (`dikembalikan_pada`, `jumlah_dikembalikan`) atau `null`, dan `bisa_unduh_bukti` (hanya `lunas`) |
| GET | `/riwayat-pembayaran/{id}/bukti` | `riwayat-pembayaran.bukti` | `auth`, `active` | FR-PAYM-04 #3, NFR-SEC-03 - bukti bayar PDF untuk transaksi `lunas`: nomor pesanan, tanggal bayar, metode, nominal, penerima, dan rincian item. `422` "Bukti bayar hanya tersedia untuk pembayaran Lunas" untuk status lain; `404` "Pembayaran tidak ditemukan" untuk pembayaran milik User lain |
| POST | `/pesanan/{nomor}/pembayaran/cek` | `pembayaran.cek` | `auth`, `active`, throttle 6/menit | FR-PAYM-01 #5, UC-33 - tanya status langsung ke Midtrans lalu samakan keadaan lokal: `data.status_pembayaran`, `status_pesanan`, `dibayar_pada`. `settlement`/`capture`+`accept` → pembayaran `lunas`, pesanan `diproses`, Stok Fisik dan Stok Direservasi turun; `pending`/`capture`+`challenge` → tidak berubah; `deny`/`cancel`/`failure` → pembayaran `gagal`, pesanan tetap `menunggu_pembayaran`; `expire` → pembayaran `kedaluwarsa`, pesanan `dibatalkan`, reservasi dilepas. Pesanan yang sudah `lunas` dijawab dari keadaan lokal tanpa memanggil gateway. Pesanan yang sudah `dibatalkan` tetapi sudah punya baris `payments` tetap diperiksa, karena notifikasi gateway yang tertunda bisa datang setelah scheduler membatalkan pesanan - inilah jalur pemulihan untuk uang yang sudah masuk. `422` "Pembayaran untuk pesanan ini belum dibuat" / "Nominal pembayaran tidak cocok dengan pesanan" / "Pembayaran belum dapat diproses, silakan coba lagi"; `404` "Pesanan tidak ditemukan". `Cache-Control: no-store` |
| PUT | `/admin/pesanan/{nomor}/desain` | `admin.pesanan.desain.update` | `auth`, `active`, `role:admin_ecommerce` | FR-ORDR-03 #4/#8 - Admin menyunting desain pesanan sebelum `sedang_dicetak`; `data_desain` divalidasi seperti draft User, `versi` naik, dan versi lama + pelaku ditulis ke `design_revisions`. `422` "Desain tidak dapat diubah karena pesanan sedang dalam proses cetak" saat status produksi sudah berjalan |
| GET | `/admin/pesanan/{nomor}/work-order` | `admin.pesanan.work-order` | `auth`, `active`, `role:admin_ecommerce` | FR-ORDR-03 #2 - lembar kerja custom `diproses`: spesifikasi produk/varian/SKU, quantity, URL `preview_gambar`, `sla_hari`, dan `estimasi_selesai` dari tanggal Lunas + hari kerja. `422` "Work order hanya tersedia untuk pesanan custom yang Diproses"; `404` "Pesanan tidak ditemukan" |
| GET | `/admin/pesanan` | `admin.pesanan.index` | `auth`, `active`, `role:admin_ecommerce` | FR-ORDR-03 #1 - antrean pesanan `diproses`/`sedang_dicetak`/`siap_kirim`: nomor, status pembayaran/desain, salinan alamat, item (nama, SKU, qty, subtotal, preview desain), `sla_hari`, dan `estimasi_selesai`. Status lain tidak ikut |
| POST | `/admin/pesanan/{nomor}/mulai-cetak` | `admin.pesanan.mulai-cetak` | `auth`, `active`, `role:admin_ecommerce` | FR-ORDR-03 #5/#7 - pesanan custom `diproses` menjadi `sedang_dicetak`; riwayat status ditulis dengan `diubah_oleh` Admin dan User dikabari in-app + email. `422` "Perubahan status tidak valid" untuk status lain atau pesanan tanpa desain; `404` "Pesanan tidak ditemukan" |
| POST | `/admin/pesanan/{nomor}/siap-kirim` | `admin.pesanan.siap-kirim` | `auth`, `active`, `role:admin_ecommerce` | FR-ORDR-03 #6/#7 - pesanan custom `sedang_dicetak` atau produk jadi `diproses` menjadi `siap_kirim`; riwayat status ditulis dengan `diubah_oleh` Admin dan User dikabari in-app + email. `422` "Perubahan status tidak valid" untuk status lain; `404` "Pesanan tidak ditemukan" |
| POST | `/admin/pesanan/{nomor}/kirim` | `admin.pesanan.kirim` | `auth`, `active`, `role:admin_ecommerce` | FR-ORDR-04 #1/#2 - input `nomor_resi` untuk order `siap_kirim`; order jadi `dikirim`, `dikirim_pada` diisi, riwayat ditulis dengan `diubah_oleh` Admin, User dikabari in-app + email berisi resi dan tautan pesanan. `422` "Nomor resi wajib diisi" / "Perubahan status tidak valid"; `404` "Pesanan tidak ditemukan" |
| GET | `/admin/stok` | `admin.stok.index` | `auth`, `active`, `role:admin_scm` | FR-SCM-01 #1 (UC-44) - daftar seluruh varian dengan `sku`, `nama_produk`, `stok_fisik`, `stok_direservasi`, `stok_tersedia`, `stok_minimum`, dan `status`. Status dihitung dari Stok Tersedia: `habis` bila 0, `menipis` bila ≤ batas minimum, sisanya `aman` |
| GET | `/admin/purchase-order/{id}` | `admin.purchase-order.detail` | `auth`, `active`, `role:admin_scm` | FR-SCM-04 #4 (UC-52) - satu halaman PO untuk disampaikan manual ke distributor: `nomor_po`, `status`, `total_biaya`, `estimasi_tanggal_kirim`, `catatan`, `alasan_pembatalan`, `dibuat_pada`, `diperbarui_pada`, `distributor`, `items[]` (dengan `jumlah_diterima`), dan `barang_masuk[]` (tanggal, SKU, jumlah aktual, catatan selisih). `404` "Purchase Order tidak ditemukan" |
| POST | `/admin/purchase-order/{id}/catatan` | `admin.purchase-order.catatan` | `auth`, `active`, `role:admin_scm` | FR-SCM-04 #3 (UC-52) - `catatan` wajib (`max:1000`, spasi saja ditolak). Baris baru **ditambahkan** ke `purchase_orders.catatan` dengan awalan `[dd/mm/yyyy H.i WIB]`, jadi catatan lama tetap ada sebagai histori. `201` berisi `id`, `nomor_po`, `status`, `catatan`; `404` "Purchase Order tidak ditemukan" |
| GET | `/admin/purchase-order/{id}/whatsapp` | `admin.purchase-order.whatsapp` | `auth`, `active`, `role:admin_scm` | FR-SCM-04 #1 (UC-52) - menyusun `pesan` (nomor PO, nama toko, item, quantity x harga beli, total, catatan) dan `tautan` `https://wa.me/{nomor}?text=...`. Tidak mengubah status; `404` "Purchase Order tidak ditemukan" |
| POST | `/admin/purchase-order/{id}/kirim` | `admin.purchase-order.kirim` | `auth`, `active`, `role:admin_scm` | FR-SCM-03 #2 (UC-49) - konfirmasi Admin bahwa pesan sudah dikirim: status `dibuat` → `dikirim`; status lain `422` "Perubahan status tidak valid" |
| POST | `/admin/purchase-order/{id}/konfirmasi-distributor` | `admin.purchase-order.konfirmasi-distributor` | `auth`, `active`, `role:admin_scm` | FR-SCM-03 #3 (UC-49) - catat persetujuan distributor: status `dikirim` → `diproses_distributor` + `estimasi_tanggal_kirim` wajib bertipe tanggal. Status lain `422` "Perubahan status tidak valid" |
| POST | `/admin/purchase-order/{id}/barang-masuk` | `admin.purchase-order.barang-masuk` | `auth`, `active`, `role:admin_scm` | FR-SCM-03 #4/#5 (UC-50) - `tanggal_terima` + `items[]` (`purchase_order_item_id`, `jumlah_diterima >= 0`, `catatan_selisih` wajib bila beda dari PO). Semua item PO harus diisi; Stok Fisik bertambah dari jumlah aktual, gerakan `restock` tercatat, status PO menjadi `selesai`. Status selain `dikirim`/`diproses_distributor` ditolak `422` |
| POST | `/admin/purchase-order/{id}/batal` | `admin.purchase-order.batal` | `auth`, `active`, `role:admin_scm` | FR-SCM-03 #6 (UC-51) - `alasan_pembatalan` wajib. `dibuat` boleh langsung dibatalkan; `dikirim`/`diproses_distributor` wajib `persetujuan_distributor: true` (distributor tidak punya akun, persetujuan dinyatakan Admin). `selesai`/`dibatalkan` ditolak `422` "Perubahan status tidak valid". Stok dan biaya tidak disentuh |
| GET | `/admin/laporan-keuangan` | `admin.laporan-keuangan.index` | `auth`, `active`, `role:admin_scm` | FR-SCM-05 #1-#3 (UC-53) - parameter opsional `dari`/`sampai` (tanggal, default bulan berjalan). Mengembalikan `periode`, `pemasukan[]` (tanggal, nomor_pesanan, nominal) dari pembayaran `lunas`, `pengeluaran[]` (tanggal, nomor_po, distributor, nominal) dari PO `selesai` dengan jumlah aktual diterima, `total_pemasukan`, `total_pengeluaran`, `laba_kotor` |
| GET | `/admin/laporan-keuangan/ekspor` | `admin.laporan-keuangan.ekspor` | `auth`, `active`, `role:admin_scm` | FR-SCM-05 #5 (UC-53) - unduhan periode yang sama dengan halaman laporan: `format=pdf` atau `format=csv` (wajib, selain itu `422`), `dari`/`sampai` opsional seperti halaman laporan. Berkas bernama `laporan-keuangan-{dari}_sd_{sampai}.pdf` / `.csv` dengan `Content-Disposition: attachment`. CSV memakai pemisah `;`, BOM UTF-8, dan baris `Total Pemasukan`, `Total Pengeluaran`, `Laba Kotor` |
| GET | `/admin/laporan-stok` | `admin.laporan-stok.index` | `auth`, `active`, `role:admin_scm` | FR-SCM-05 #4 (UC-53) - estimasi nilai persediaan: `total_nilai` dan `items[]` (`variant_id`, `sku`, `nama_produk`, `stok_fisik`, `stok_direservasi`, `harga_beli_terakhir`, `nilai`). Stok Fisik dikalikan harga beli pada penerimaan terakhir PO `selesai`; varian tanpa riwayat beli menjawab `harga_beli_terakhir: null` dan `nilai: 0` |
| GET | `/admin/distributor` | `admin.distributor.index` | `auth`, `active`, `role:admin_scm` | FR-SCM-04 #2 (UC-52) - daftar distributor urut `nama_toko` dengan `nama_toko`, `no_hp`, `variants[]`, dan `jumlah_po` |
| POST | `/admin/distributor` | `admin.distributor.simpan` | `auth`, `active`, `role:admin_scm` | FR-SCM-04 #2 - tambah distributor: `nama_toko`, `no_hp`, `variant_ids[]` (opsional). `201` dengan data tersimpan |
| GET | `/admin/distributor/{id}` | `admin.distributor.detail` | `auth`, `active`, `role:admin_scm` | FR-SCM-04 #2 - detail distributor + `variants[]` + `riwayat_po[]` (`nomor_po`, `status`, `total_biaya`, `dibuat_pada`); `404` "Distributor tidak ditemukan" |
| PUT | `/admin/distributor/{id}` | `admin.distributor.ubah` | `auth`, `active`, `role:admin_scm` | FR-SCM-04 #2 - ubah `nama_toko`/`no_hp`; `variant_ids[]` hanya diganti bila dikirim, supaya mengubah nomor tidak menghapus daftar varian |
| POST | `/admin/purchase-order` | `admin.purchase-order.simpan` | `auth`, `active`, `role:admin_scm` | FR-SCM-03 #1 (UC-49) - buat PO `dibuat`: `distributor_id`, `catatan` (opsional), dan `items[]` berisi `variant_id`, `quantity` (>= 1), `harga_beli` (>= 0). `total_biaya` dihitung server; `nomor_po` dibuat sistem. Stok dan pengeluaran belum disentuh |
| GET | `/admin/stok/varian/{id}/kartu` | `admin.stok.kartu` | `auth`, `active`, `role:admin_scm` | FR-SCM-01 #5 (UC-44) - kartu stok satu varian, terbaru di atas: `tanggal`, `tipe`, `jumlah_masuk`, `jumlah_keluar`, `stok_fisik`, `stok_direservasi`, `stok_tersedia`, `alasan`, `referensi`. Varian tanpa pergerakan menjawab `200` dengan `data: []`; `404` "Varian tidak ditemukan" |
| POST | `/admin/stok/varian/{id}/opname` | `admin.stok.opname` | `auth`, `active`, `role:admin_scm` | FR-SCM-01 #4 (UC-46) - `stok_fisik` aktual (boleh `0`) + `alasan` wajib. Stok Fisik menjadi angka fisik, selisih dicatat di `stock_movements` tipe `penyesuaian` (`jumlah_masuk` bila naik, `jumlah_keluar` bila turun), `referensi` = `admin_scm:{id}`; bila status memburuk, notifikasi FR-SCM-02 #2/#3 ikut terkirim |
| PUT | `/admin/stok/varian/{id}/minimum` | `admin.stok.minimum` | `auth`, `active`, `role:admin_scm` | FR-SCM-02 #1 (UC-47) - simpan `stok_minimum` (reorder point, `>= 0`). Respons berisi `stok_fisik`, `stok_direservasi`, `stok_tersedia`, `stok_minimum`, dan `status` terbaru; batas yang naik di atas stok ikut memicu notifikasi FR-SCM-02 #2/#3; `404` "Varian tidak ditemukan" |
| POST | `/admin/stok/varian/{id}/awal` | `admin.stok.awal` | `auth`, `active`, `role:admin_scm` | FR-SCM-01 #6 - isi stok awal varian yang belum punya stok: `stok_fisik` ≥ 1 dan `alasan` wajib. Menulis satu `stock_movements` tipe `stok_awal`; `422` bila varian sudah berstok |
| GET | `/admin/kurir` | `kurir.index` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-04 #2/#3 - daftar **semua** layanan kurir (`kode`, `nama`, `layanan`, `is_aktif`), termasuk yang nonaktif. Tidak ada route tambah: barisnya hasil `php artisan rajaongkir:sinkron-layanan` |
| PUT | `/admin/kurir/{id}/aktif` | `kurir.aktif` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-04 #2 - aktifkan layanan; `404` "Kurir tidak ditemukan" |
| PUT | `/admin/kurir/{id}/nonaktif` | `kurir.nonaktif` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-04 #3/#4 - nonaktifkan layanan; `422` "Minimal satu layanan kurir harus aktif" bila itu yang terakhir |
| GET | `/admin/pengaturan-pengiriman` | `pengaturan-pengiriman.tampil` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-04 #1 - alamat asal toko (`alamat_jalan`, `kode_lokasi`, `label_lokasi`), `data` null bila belum diisi |
| PUT | `/admin/pengaturan-pengiriman` | `pengaturan-pengiriman.simpan` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-04 #1 - simpan alamat asal; `kode_lokasi` wajib berasal dari `/lokasi`, label dari klien diabaikan, `422` "Lokasi tidak ditemukan, coba kata kunci lain" |
| GET | `/admin/voucher` | `voucher.index` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-03 #1/#8 - daftar voucher terbaru lebih dulu: syarat, periode, `kuota_total`, `terpakai`, `sisa_kuota`, `is_aktif` |
| POST | `/admin/voucher` | `voucher.store` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-03 #1-#3 - buat voucher; selalu lahir `is_aktif: true`. `422` "Kode voucher sudah digunakan" / "Persentase potongan maksimal 100" / "Nilai potongan harus lebih dari 0" / "Tanggal berakhir tidak boleh sebelum tanggal mulai" / "Batas maksimal potongan wajib diisi" (persentase) |
| GET | `/admin/voucher/{id}` | `voucher.show` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-03 #8 - detail + `pemakaian[]` (`nomor_pesanan`, `user`, `tanggal`, `nominal_potongan`, `status`) dan `sisa_kuota`. Pesanan yang batal sebelum Lunas tetap terlihat di riwayat tetapi tidak mengurangi kuota. `404` "Voucher tidak ditemukan" |
| PUT | `/admin/voucher/{id}` | `voucher.update` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-03 #4/#5 - ubah syarat/periode/kuota, atau kirim `is_aktif` saja untuk menonaktifkan; pesanan lama menyimpan `diskon_voucher` sendiri sehingga tidak berubah. `404` "Voucher tidak ditemukan" |
| DELETE | `/admin/voucher/{id}` | `voucher.destroy` | `auth`, `active`, `role:admin_ecommerce` | FR-CKOT-03 #6/#7 - hapus hanya bila belum pernah dipakai; `422` "Voucher sudah pernah dipakai, nonaktifkan saja"; `404` "Voucher tidak ditemukan" |
| GET | `/admin/kategori` | `kategori.index` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-02 - daftar kategori urut nama |
| POST | `/admin/kategori` | `kategori.store` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-02 - tambah kategori (nama unik tanpa beda huruf) |
| PUT | `/admin/kategori/{id}` | `kategori.update` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-02 - ubah nama/deskripsi |
| DELETE | `/admin/kategori/{id}` | `kategori.destroy` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-02 - hapus; ditolak kalau masih dipakai produk |
| GET | `/admin/produk` | `produk.index` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-01 - daftar produk + harga mulai dari varian termurah |
| POST | `/admin/produk` | `produk.store` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-01 #1/#2 + FR-CDSN-07 #1/#2/#4 - tambah produk; produk custom wajib `sla_hari` ≥ 1 dan tidak bisa langsung aktif sebelum punya template aktif; multipart `gambar[]` JPG/PNG maks 2 MB per file |
| PUT | `/admin/produk/{id}` | `produk.update` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-01 #4/#6 + FR-CDSN-07 - ubah produk, ganti foto utama, ubah status Aktif/Nonaktif, ubah SLA produk custom; aktivasi custom yang belum lengkap dijawab `422` |
| DELETE | `/admin/produk/{id}` | `produk.destroy` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-01 #5 - hapus; ditolak kalau masih ada pesanan aktif atau variannya masih berstok |
| DELETE | `/admin/produk/{id}/gambar/{gambarId}` | `produk.gambar.destroy` | `auth`, `active`, `role:admin_ecommerce` | Hapus satu foto galeri (foto utama diganti lewat ubah produk) |
| GET | `/admin/produk/{id}/varian` | `varian.index` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-01 #3 — daftar varian + Stok Tersedia hasil hitung |
| POST | `/admin/produk/{id}/varian` | `varian.store` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-01 #3/#8 — tambah varian berstok 0; SKU duplikat ditolak |
| PUT | `/admin/produk/{id}/varian/{varianId}` | `varian.update` | `auth`, `active`, `role:admin_ecommerce` | FR-PROD-01 #3 + FR-PROD-03 #1 — ubah varian/MOQ; stok tidak ikut berubah |
| DELETE | `/admin/produk/{id}/varian/{varianId}` | `varian.destroy` | `auth`, `active`, `role:admin_ecommerce` | Hapus varian; ditolak kalau masih berstok atau punya pesanan aktif |
| GET | `/admin/template` | `template.index` | `auth`, `active`, `role:admin_ecommerce` | FR-CDSN-01 - daftar template + `file_url`; saring `product_id` dan `is_aktif` |
| POST | `/admin/template` | `template.store` | `auth`, `active`, `role:admin_ecommerce` | FR-CDSN-01 #1/#2/#5/#6 - tambah template; multipart `file` PNG/JPG/SVG maks 10 MB, `lebar_kanvas`/`tinggi_kanvas` > 0, `area_x`/`area_y`/`area_lebar`/`area_tinggi` lengkap atau kosong semua, dan produk harus bertipe custom |
| PUT | `/admin/template/{id}` | `template.update` | `auth`, `active`, `role:admin_ecommerce` | FR-CDSN-01 #2/#3/#4 - ubah nama/kanvas/area/file (file opsional); `is_aktif=false` menonaktifkan template; desain User tidak tersentuh |
| DELETE | `/admin/template/{id}` | `template.destroy` | `auth`, `active`, `role:admin_ecommerce` | FR-CDSN-01 #4 - hapus template + berkasnya; ditolak 422 selama masih ada desain yang memakainya |
| GET | `/admin/validasi-desain` | `validasi.index` | `auth`, `active`, `role:admin_ecommerce` | FR-CDSN-05 #1 + #10 - antrean desain `menunggu_validasi`, yang paling lama diajukan di atas, dengan `user`, `template`, `preview_gambar`, `diajukan_pada`, dan `terlambat_divalidasi` (true bila sudah lewat 2 hari kerja); Admin SCM dan User dijawab `403` |
| GET | `/admin/validasi-desain/{id}` | `validasi.show` | `auth`, `active`, `role:admin_ecommerce` | FR-CDSN-05 #5 - detail desain + `data_desain` (gambar diberi `url`) + `riwayat` validasi (tanggal, versi, status, catatan, Admin yang memutuskan) |
| POST | `/admin/validasi-desain/{id}/setujui` | `validasi.setujui` | `auth`, `active`, `role:admin_ecommerce` | FR-CDSN-05 #2 - status desain jadi `disetujui`, `catatan_revisi`/`batas_revisi_pada` dikosongkan, satu baris riwayat ditulis; pesanan yang masih `menunggu_validasi` dan terhubung lewat `order_items.design_id` menjadi `menunggu_pembayaran` dengan `kadaluwarsa_pada` +24 jam (`FR-PAYM-01`); `422` "Desain ini tidak sedang menunggu validasi" untuk status lain |
| POST | `/admin/validasi-desain/{id}/revisi` | `validasi.revisi` | `auth`, `active`, `role:admin_ecommerce` | FR-CDSN-05 #3 - `catatan_revisi` wajib (maks 2000), status jadi `perlu_revisi`, `batas_revisi_pada` = 3 hari kalender; order yang masih `menunggu_validasi` menjadi `menunggu_revisi_desain` tanpa batas bayar; `422` "Catatan revisi wajib diisi" / "Desain ini tidak sedang menunggu validasi" |
| GET | `/desain/unggahan` | `unggahan.index` | **tanpa** `auth` (Guest boleh mengustomisasi) | FR-CDSN-03 #5 - daftar unggahan sementara milik sesi ini: `berkas`, `url`, `lebar`, `tinggi`, `peringatan` |
| POST | `/desain/unggahan` | `unggahan.store` | **tanpa** `auth` (Guest boleh mengustomisasi), throttle 10/menit | FR-CDSN-03 #1-#4, NFR-FIL-03 - multipart `file` JPG/PNG maks 5 MB; `422` "Format file tidak didukung, gunakan JPG/PNG" / "Ukuran file melebihi batas maksimum" / "Pilih gambar yang akan diunggah"; resolusi < 200 x 200 px tetap diterima dengan `peringatan` "Resolusi gambar rendah, hasil cetak mungkin kurang tajam" |
| DELETE | `/desain/unggahan/{nama}` | `unggahan.destroy` | **tanpa** `auth` (Guest boleh mengustomisasi) | FR-CDSN-03 #5 - hapus berkas dari folder sesi; nama milik sesi lain dijawab `404` "Gambar tidak ditemukan" |
| GET | `/desain` | `desain.index` | `auth`, `active` | FR-CDSN-02 #10 - daftar desain milik User (`status`, `versi`, `catatan_revisi`, `template.nama`), terbaru dulu; `data_desain` tidak ikut agar ringan |
| POST | `/desain` | `desain.store` | `auth`, `active` | FR-CDSN-02 #1/#9 - simpan draft: `template_id` (wajib aktif), `variant_id` (harus milik produk template), `data_desain.elemen[]`; `422` "Template desain tidak tersedia" / "Varian tidak sesuai produk template" / "Elemen harus berada di dalam area kustomisasi" |
| GET | `/desain/{id}` | `desain.show` | `auth`, `active` | FR-CDSN-02 #10 - muat ulang elemen + `catatan_revisi` + `batas_revisi_pada` + template (kanvas dan area); desain milik User lain dijawab `404` "Desain tidak ditemukan" |
| PUT | `/desain/{id}` | `desain.update` | `auth`, `active` | FR-CDSN-02 #9/#10 + FR-CDSN-05 #4/#5 - perbarui elemen draft atau desain `perlu_revisi`; untuk desain `perlu_revisi`, kirim ulang mengembalikan desain dan order ke `menunggu_validasi` serta menaikkan `versi`; draft biasa tetap `draft`; `422` "Desain ini tidak dapat diubah lagi" untuk status lain; template tidak bisa diganti |
| GET | `/desain/editor/{product}` | `desain.editor` | **tanpa** `auth` (Guest boleh mengustomisasi) | FR-CDSN-02 #1/#10 - pembuka editor: `produk`, `template` (kanvas + `area_*` + `file_url`), dan `draft` terakhir milik User yang login (status `draft`/`perlu_revisi`) beserta `catatan_revisi`; `?template_id=` memilih template lain milik produk itu; `422` "Editor hanya tersedia untuk produk custom" / "Produk custom belum punya template desain aktif" / "Template desain tidak tersedia" |
| GET | `/desain/{id}/preview` | `desain.preview` | `auth`, `active` | FR-CDSN-04 #1/#4 - data render preview: `kanvas`, `template` (`file_url`), `elemen` terurut menurut `z` dengan `url` untuk gambar, dan `preview_gambar` bila sudah pernah disimpan; `422` "Preview gagal dimuat, periksa kembali elemen desain" bila berkas gambar elemen hilang/rusak; desain milik User lain `404` |
| POST | `/desain/{id}/preview` | `desain.preview.store` | `auth`, `active` | FR-CDSN-04 #3 - simpan PNG hasil render klien (multipart `file`, maks 10 MB) ke `desain/preview/{id}/` dan isi `designs.preview_gambar`; `422` "Pilih gambar preview yang akan disimpan" / "Format file tidak didukung, gunakan PNG" / "Ukuran file melebihi batas maksimum" / "Desain ini tidak dapat diubah lagi"; preview lama dilepas saat diganti |
| GET | `/notifikasi` | `notifikasi.index` | `auth`, `active` | Sisi terima notifikasi in-app: hanya milik sendiri, terbaru dulu, `?belum_dibaca=1`, `?tipe=`, `?per_page=` (1-100, bawaan 20). `data[]` berisi `id`, `judul`, `pesan`, `tipe`, `is_dibaca`, `dibuat_pada`; `jumlah_belum_dibaca` dihitung dari seluruh milik User, bukan hasil saringan |
| GET | `/notifikasi/jumlah` | `notifikasi.jumlah` | `auth`, `active` | Jumlah `belum_dibaca` milik User untuk badge |
| PUT | `/notifikasi/baca-semua` | `notifikasi.baca-semua` | `auth`, `active` | Tandai semua notifikasi milik sendiri sebagai dibaca; balasan `diubah` (jumlah baris) dan `belum_dibaca: 0` |
| PUT | `/notifikasi/{id}/baca` | `notifikasi.baca` | `auth`, `active` | Tandai satu notifikasi dibaca. Notifikasi milik orang lain dijawab `404` "Notifikasi tidak ditemukan", sama seperti yang tidak ada |

### Keputusan di luar dokumen

SRS dan User Story tidak mengatur hal-hal berikut; nilainya dipilih saat implementasi dan boleh berubah tanpa mengubah aturan bisnis:

- **Format nomor telepon**: wajib diawali `+62` lalu 9–12 angka. Nomor gaya `08...` **ditolak**, bukan dinormalkan. Pesan errornya tetap kutipan dokumen, `"Format nomor telepon tidak valid"` (FR-PROF-01 #3). Aturan yang sama dipakai saat registrasi supaya nomor yang tersimpan tidak ditolak ketika User menyimpan profilnya.
- **Foto profil**: hanya **ditampilkan** kalau kolomnya terisi (FR-PROF-01 #1). Tidak ada endpoint unggah karena dokumen tidak memuat skenario unggah; tidak ada upload untuk Admin juga.
- **Ganti email bertahap**: email baru disimpan di kolom `pending_email` + `pending_email_token` (hash SHA-256), bukan langsung menimpa `email`. Alasannya aturan dokumen itu sendiri: "email lama tetap berlaku sampai verifikasi selesai" (FR-AUTH-06 #7), dan kolom tambahan adalah satu-satunya cara menyimpan alamat baru tanpa membuatnya aktif lebih dulu.
- **Masa berlaku tautan konfirmasi email**: 24 jam, memakai `config('auth.verification.expire')` yang sama dengan tautan verifikasi registrasi — tidak ada angka baru.
- **Konfirmasi email tanpa login**: endpoint konfirmasi tidak memakai middleware `auth`, karena tautan dibuka dari aplikasi email yang belum tentu berada di browser dengan sesi aktif. Pengamanannya tanda tangan URL (24 jam) + token sekali pakai, sama seperti verifikasi registrasi.
- **Tidak ada konfirmasi password saat ganti email**: skenario FR-PROF-01 #8 hanya menyebut submit email baru. Pengaman yang dipakai adalah pemberitahuan ke email lama (FR-AUTH-06 #7).
- **Pesan ubah password**: dokumen hanya menetapkan alurnya (FR-PROF-01 #9), jadi pesan `"Password lama tidak sesuai"`, `"Password lama wajib diisi"`, dan `"Password berhasil diubah"` disetujui pemilik proyek. Pesan `"Password minimal 8 karakter"` dan `"Konfirmasi password tidak sesuai"` memakai kalimat yang sudah ada di dokumen (FR-AUTH-04 #5, FR-AUTH-02 #3).
- **Dampak ubah password ke sesi**: sesi di perangkat lain langsung ditolak, sesi yang sedang dipakai tetap berjalan, dan `remember_token` diganti. Dokumen tidak mengaturnya; ini menyamakan perilaku dengan reset password yang sudah memakai `AuthenticateSession`.
- **Alamat utama**: alamat pertama yang ditambahkan otomatis menjadi utama, dan menghapus alamat utama mempromosikan alamat lain yang paling lama. Tujuannya supaya selalu ada tepat satu alamat utama dan checkout selalu punya pilihan default. Penanda utama hanya bisa diubah lewat `PUT /profil/alamat/{id}/utama`, tidak lewat ubah alamat, agar unique index `addresses_utama_unique` tidak pernah dilanggar.
- **Hapus alamat terakhir ditolak** (`"Minimal satu alamat harus tetap tersimpan"`). Skenario #6 memang hanya berlaku saat User punya lebih dari satu alamat.
- **Alamat yang dipakai pesanan berjalan tidak boleh dihapus (FR-PROF-01 Bab 4.2)**: Lampiran A hanya menyebut `selesai` dan `dibatalkan` sebagai status akhir, jadi ketujuh status lain dianggap berjalan dan penghapusan dijawab `422` "Alamat sedang dipakai pesanan berjalan, pilih alamat lain terlebih dahulu". Dokumen memberi dua pilihan (menolak atau meminta memilih alamat lain), dan kalimat itu memilih yang kedua. Pesanan menyimpan salinan alamat sendiri, sehingga aturan ini melindungi data sebelum pesanan berjalan selesai, bukan hanya tampilan.
- **Pesan validasi Bahasa Indonesia**: `.env` sudah memakai `APP_LOCALE=id`, tetapi Laravel tidak menyediakan terjemahan Indonesia, jadi tanpa folder `lang/` pesan yang keluar tetap bahasa Inggris dari vendor. `lang/id/validation.php` memuat seluruh key bawaan Laravel 13, dan `validation.custom` menyimpan pesan yang **ditetapkan dokumen** (`"Format email tidak valid"`, `"Email sudah digunakan"`, `"Konfirmasi password tidak sesuai"`, `"Password minimal 8 karakter"`) supaya sama persis di semua endpoint. Pesan format/ukuran gambar produk (`"Format gambar harus JPG atau PNG"`, `"Ukuran gambar maksimal 2 MB"`) mengikuti NFR-FIL-01; User Story hanya meminta "pesan error format/ukuran file yang didukung". `tests/Feature/PesanValidasiTest.php` menjaga kelengkapan: setiap key bawaan Laravel harus punya terjemahan dan tidak boleh ada yang masih sama dengan teks Inggris.
- **Jebakan wildcard pesan ukuran**: Laravel menambahkan tipe nilai di belakang key pesan untuk aturan `max`/`min`/`size` (misalnya `gambar.0.max.file`), sehingga custom message `gambar.*.file` ikut menangkap pencarian itu dan pesan ukuran berubah menjadi pesan tipe berkas. Karena itu `gambar.*.file` sengaja tidak didefinisikan; pesan untuk aturan `file` sudah sama dari `validation.file` + `attributes`.
- **Pesan validasi alamat**: dokumen hanya menetapkan pesan format nomor telepon. Pesan `"Nama penerima wajib diisi"`, `"Nomor telepon wajib diisi"`, `"Alamat lengkap wajib diisi"`, dan `"Lokasi wajib dipilih"` mengikuti pola `"Nama wajib diisi"` (#10). `"Lokasi wajib dipilih"` kini hanya untuk `kode_lokasi` yang kosong; `label_lokasi` tidak lagi wajib dikirim karena nilainya selalu diambil dari hasil pencarian.
- **Lokasi alamat harus berasal dari hasil pencarian (#4, #5, FR-PROF-01)**: pencarian terjadi di `GET /lokasi` dan penyimpanan di `POST/PUT /profil/alamat`, dua permintaan berbeda, sehingga hasil pencarian dicatat oleh `App\Services\Profil\LokasiDitawarkan` ke cache (`lokasi-ditawarkan:{kode}`, 24 jam — dokumen tidak mengatur masanya). Endpoint alamat hanya menerima kode yang ada di catatan itu; cache dipakai, bukan tabel baru, karena SRS tidak memuat tabel lokasi. `label_lokasi` kiriman klien **tidak dipakai**: label selalu versi server, supaya alamat tidak bisa diisi tulisan bebas walau kodenya sah. Kode yang tidak dikenal dijawab `422` dengan pesan dokumen #11, `"Lokasi tidak ditemukan, coba kata kunci lain"`, karena User memang harus mencari ulang. Pengecualian: pasangan kode+label yang sudah tersimpan di alamat itu tetap diterima walau tawarannya kedaluwarsa, supaya mengubah alamat lama tidak memaksa memilih lokasi lagi (#5 hanya menyebut "bila perlu"). Konsekuensi yang diterima: menghapus cache memaksa User memilih ulang lokasi sebelum menyimpan alamat baru.
- **Alamat milik User lain dijawab `404`** (`"Alamat tidak ditemukan"`), bukan `403`, supaya keberadaan alamat orang lain tidak terbuka (NFR-SEC-03).
- **Produk custom lahir Nonaktif dan hanya aktif kalau lengkap (FR-PROD-01 #7, FR-CDSN-07 #4)**: dokumen meminta produk custom dikaitkan ke template desain, tetapi `templates.product_id` membuat template baru bisa ada **setelah** produknya — jadi template dikaitkan dari form template (`POST /admin/template`), bukan dari form produk. Form produk menerima `sla_hari` (FR-CDSN-07) dan `is_aktif`; permintaan aktivasi untuk produk custom diperiksa: `sla_hari` harus terisi dan minimal ada satu template **aktif** milik produk itu, kalau tidak dijawab `422` "Produk custom belum lengkap: SLA/template desain" dan produk tetap Nonaktif. Database ikut menjaga lewat `products_custom_aktif_check` (custom aktif wajib `sla_hari`).
- **Gerbang kelengkapan hanya pada permintaan aktivasi**: pemeriksaan di atas berjalan saat request membawa `is_aktif: true`, bukan pada setiap perubahan data. Alasannya, mengubah nama atau harga produk custom yang sudah aktif tidak boleh gagal hanya karena datanya dibuat sebelum FR-CDSN-07/01 ada; skenario #4 berbicara tentang Admin *mengaktifkan* produk. Custom baru yang tidak menyertakan `is_aktif` tetap disimpan Nonaktif.
- **Gambar produk tanpa batas jumlah**: dokumen hanya menetapkan JPG/PNG maks 2 MB per file (NFR-FIL-01) dan tidak menyebut jumlah. Berkas pertama menjadi `products.gambar` (foto kartu katalog), sisanya masuk `product_images` sebagai galeri dengan `urutan` 1..n. Batas teknis tetap ada di PHP (`upload_max_filesize`, `max_file_uploads`, `post_max_size`), bukan di aturan aplikasi.
- **Gambar tidak ditautkan ke varian**: tabel `product_images` hanya punya `product_id`, jadi "banyak foto per warna" belum bisa diwakili tanpa migrasi baru. FR-KTLG-02 tetap memakai galeri per produk karena dokumen tidak meminta foto per varian.
- **Template disimpan sebagai berkas + empat angka area**: dokumen menyebut "batas area kustomisasi" tanpa bentuk penyimpanan, sedangkan skema `templates` hanya punya `area_x`, `area_y`, `area_lebar`, `area_tinggi`. Keempatnya diisi lengkap atau kosong semua, dan tidak boleh melewati `lebar_kanvas`/`tinggi_kanvas`, karena editor memakai koordinat yang sama untuk menahan elemen. Daftar template admin menampilkan semua; penyaring `is_aktif` disediakan untuk pemilih template User (FR-CDSN-01 #4).
- **Ubah template tidak menyentuh desain, hapus ditolak selama desain memakainya**: FR-CDSN-01 #3 menetapkan desain lama tidak terpengaruh perubahan template, jadi berkas lama **tidak dihapus** selama `designs` masih menunjuk template itu, dan baris desain tidak pernah diperbarui. Karena `designs` belum punya kolom berkas template, kesinambungan gambar dasar untuk draft lama baru bisa dijamin saat FR-CDSN-02 menyimpan rujukan template ke `data_desain`; sampai itu, `preview_gambar` desain tetap utuh. Menghapus template yang punya desain ditolak (`422`) dan Admin diarahkan menonaktifkannya — kalau dihapus, `designs.template_id` menjadi `null` (`nullOnDelete`) dan riwayat desain kehilangan acuannya.
- **Unggahan gambar User disimpan per token sesi, tanpa tabel baru**: dokumen menyebut "daftar upload sementara" (FR-CDSN-03 #5) tetapi tidak punya tabel unggahan, dan `designs` baru lahir saat draft disimpan (FR-CDSN-02). Jadi berkas hidup di `storage/app/public/desain/unggahan/{token}` sementara rujukan permanennya baru masuk `data_desain` saat desain disimpan. Token dibuat sekali di sesi, bukan memakai `user_id`, karena editor boleh dibuka Guest (hanya FR-CART-01, FR-CKOT-01, dan FR-ORDR yang mensyaratkan login); token ikut bertahan saat sesi di-regenerate pada login. Nama dari URL dipotong `basename()` supaya tidak bisa keluar folder pemilik, dan pemilik lain mendapat `404`.
- **Peringatan resolusi rendah bukan penolakan**: FR-CDSN-03 #4 meminta gambar di bawah 200 x 200 px "tetap diizinkan", jadi unggahan dijawab `201` dengan `peringatan`, bukan `422`; editor yang menampilkannya. Dimensi dibaca `getimagesize()` dari header berkas, bukan dari nama berkas, karena GD tidak terpasang di server ini. Validasi format memakai aturan `mimes`, yang membaca isi berkas; ekstensi yang diubah-ubah tidak lolos.
- **Bentuk `data_desain` yang disimpan**: dokumen menyebut teks dengan "font, ukuran, warna" dan gambar unggahan tanpa menetapkan struktur JSON, jadi kontraknya ditulis di sini: `{"elemen": [{tipe, x, y, lebar, tinggi, rotasi, z, ...}]}`. Koordinat memakai piksel kanvas dengan titik nol di kiri atas, `rotasi` dalam derajat, dan `z` urutan lapisan (makin besar makin depan). `tipe=teks` wajib punya `isi` yang tidak kosong (spasi saja ditolak), `tipe=gambar` wajib punya `berkas`. Kunci lain di luar daftar itu dibuang oleh `validated()`, sehingga isi database tidak bisa diisi field liar dari klien.
- **Batas area dicek di server, bukan hanya di editor**: FR-CDSN-02 #7 mewajibkan elemen kembali ke posisi valid saat dilepas di luar area. Editor menahannya saat drag, tetapi penyimpanan juga menolak elemen yang kotaknya keluar dari `area_*` template (`422` "Elemen harus berada di dalam area kustomisasi"), karena draft yang tersimpan di luar area akan lolos ke validasi Admin. Kotak yang dipakai adalah kotak tanpa rotasi — rotasi tetap urusan tampilan editor, dan keputusan ini dicatat supaya tidak diklaim lebih ketat dari kenyataannya.
- **Gambar unggahan pindah ke folder desain saat draft disimpan (FR-CDSN-02 #10)**: kalau `data_desain` hanya menunjuk `desain/unggahan/{token}`, menghapus gambar dari daftar sementara (FR-CDSN-03 #5) akan memutus draft yang sudah tersimpan. Jadi setiap elemen gambar disalin ke `desain/gambar/{design_id}` dan berkas sementaranya dilepas; berkas desain yang tidak lagi dipakai elemen mana pun ikut dihapus. Gambar dari folder sesi lain ditolak (`422` "Gambar tidak ditemukan"), dan hanya template aktif yang bisa dipakai membuat draft.
- **Hanya `draft` dan `perlu_revisi` yang bisa disunting**: Lampiran B menetapkan desain `menunggu_validasi`, `disetujui`, dan `kedaluwarsa` sebagai keadaan yang tidak lagi boleh diubah User; penolakan disampaikan sebagai `422` "Desain ini tidak dapat diubah lagi". `template_id` tidak ikut divalidasi pada `PUT` karena mengganti template membuat koordinat elemen lama tidak bermakna; draft tetap terikat pada template saat ia lahir. Menyimpan desain `perlu_revisi` berarti mengirim ulang (FR-CDSN-05 #4), sedangkan menyimpan draft biasa tidak mengubah status.
- **Pembuka editor dipisah dari penyimpanan draft (FR-CDSN-02 #1)**: `GET /desain/editor/{produk}` sengaja publik meski `POST/PUT /desain` wajib login, karena #1 berlaku bagi Guest yang baru mengustomisasi dan belum punya akun (hanya FR-CART-01, FR-CKOT-01, dan FR-ORDR yang mensyaratkan login). Respons memuat template, kanvas, dan area cetak — tiga hal yang disebut #1 — sedangkan daftar varian tidak diduplikasi di sini karena halaman detail produk (FR-KTLG-02) sudah mengirimkannya; editor menerima varian yang User pilih di halaman itu. `?template_id=` hanya boleh menunjuk template **aktif** milik produk tersebut, kalau tidak dijawab `422` "Template desain tidak tersedia".
- **Draft yang dimuat editor hanya yang masih bisa disunting**: `draft` pada respons editor disaring ke status `draft` dan `perlu_revisi` — sama dengan daftar status pada `PUT /desain/{id}`. Desain `menunggu_validasi`, `disetujui`, dan `kedaluwarsa` tidak dikirim karena editor tidak akan bisa menyimpannya; menampilkannya hanya membuat User menyunting sesuatu yang ditolak saat disimpan.
- **Preview tidak merender PNG di server — GD dan Imagick tidak terpasang**: FR-CDSN-04 #1 meminta "hasil render desain final"; render terjadi di browser (Konva.js), sedangkan server menyiapkan bahannya lewat `GET /desain/{id}/preview` dan menyimpan hasil render klien pada langkah #3. `php -m` di mesin ini hanya memuat `fileinfo` — tidak ada `gd` maupun `imagick` — jadi rasterisasi di server memang tidak mungkin, dan gambar preview yang disimpan nanti berasal dari kanvas klien (PNG). Elemen dikirim terurut menurut `z` supaya klien menggambar dari belakang ke depan tanpa menebak urutan tumpukan.
- **Preview hanya membaca, jadi semua status boleh dibuka pemiliknya**: halaman preview tidak mengubah apa pun (beda dengan `PUT /desain/{id}` yang hanya menerima `draft`/`perlu_revisi`), sehingga desain yang sudah `disetujui` atau `kedaluwarsa` tetap bisa dilihat sebagai riwayat. Yang diperiksa `GET /desain/{id}/preview` adalah kepemilikan (`404` untuk User lain) dan kesiapan berkas: setiap elemen gambar harus ada dan `getimagesize()` harus bisa membaca headernya, kalau tidak dijawab `422` "Preview gagal dimuat, periksa kembali elemen desain" (#4). Berkas template tidak ikut diperiksa pada langkah ini karena template bisa saja memakai gambar contoh saat data uji dibuat.
- **Gambar preview datang dari klien, jadi PNG yang diterima, bukan gambar apa saja**: `POST /desain/{id}/preview` hanya menerima PNG karena hanya kanvas (Konva `toDataURL`/`toBlob`) yang membuatnya; menerima format lain berarti membuka jalur untuk berkas yang tidak pernah dihasilkan aplikasi ini. Batas 10 MB dipinjam dari NFR-FIL-02 (template), bukan angka baru: preview adalah gambar seukuran kanvas, dan template adalah pembanding terdekatnya di dokumen. Hanya desain `draft`/`perlu_revisi` yang boleh menyimpan preview, karena preview ikut desain yang masih bisa berubah (Lampiran B); status lain dijawab `422` "Desain ini tidak dapat diubah lagi". Berkas lama dilepas setelah berkas baru tersimpan, sehingga mengganti preview berkali-kali tidak menumpuk berkas di `desain/preview/{id}`.
- **FR-CDSN-05 #2/#3/#4 sudah menyentuh pesanan**: persetujuan memindahkan order ke `menunggu_pembayaran` dengan `kadaluwarsa_pada` +24 jam (`FR-PAYM-01`) dan mengirim notifikasi + email berisi tautan pembayaran (FR-PAYM-02 #1); permintaan revisi memindahkannya ke `menunggu_revisi_desain` tanpa batas bayar; kirim ulang desain oleh User mengembalikan keduanya ke `menunggu_validasi` dan menaikkan `versi` supaya riwayat #5 bisa membedakan putaran. Ketiganya mengabaikan order bila desain belum pernah checkout. #7 (notifikasi revisi) mengirim catatan Admin + tautan editor lewat in-app dan email; #8 (kedaluwarsa) dijalankan `orders:revisi-kedaluwarsa` (FR-SYS-01 #2). #10 (penandaan terlambat) masih menyusul karena bergantung FR-SYS-01 #4 yang OPSIONAL. Batas revisi memakai 3 hari **kalender** sesuai AC #3, bukan hari kerja.
- **Tautan kabar revisi mengarah ke editor (FR-CDSN-05 #7)**: dokumen meminta User mengklik "link revisi" lalu editor memuat elemen terakhir beserta catatan Admin, jadi pesan memakai `route('desain.editor', $product_id)` yang sudah ada. Email memakai `PembayaranMail` yang sama dengan kabar pembayaran; kalau desain belum pernah checkout, notifikasi in-app tetap dibuat tetapi email dilewati karena mailable itu butuh nomor pesanan.
- **Setiap keputusan Admin menyalin isi desain ke riwayat**: `design_revisions` sudah punya kolom `data_desain` dan `preview_gambar`, jadi baris riwayat menyimpan salinan apa yang dinilai Admin pada versi itu. Tanpa salinan, riwayat hanya menyebut "versi 1 perlu revisi" tanpa bukti apa yang dimaksud, dan desain yang sudah diperbaiki akan menimpa konteks keputusan lama. Saat disetujui, `designs.catatan_revisi` dan `batas_revisi_pada` dikosongkan karena fase revisinya berakhir — catatannya tetap terbaca di riwayat.
- **Hanya desain `menunggu_validasi` yang bisa diputuskan**: `setujui` dan `revisi` menolak status lain dengan `422` "Desain ini tidak sedang menunggu validasi". Tanpa penjagaan ini, Admin bisa menyetujui desain yang belum diajukan atau meminta revisi atas desain yang sudah disetujui, dan antrean kehilangan makna sebagai daftar tunggu.
- **Arti "pesanan aktif" pada hapus produk (FR-PROD-01 #5)**: semua status selain `selesai` dan `dibatalkan` (sesuai enum `orders.status`). Pesan `"Produk masih memiliki pesanan aktif dan tidak dapat dihapus"` tidak ditetapkan dokumen. Riwayat pesanan tetap utuh karena `order_items` menyimpan salinan nama produk/SKU/harga dan `variant_id` menjadi `null` saat varian ikut terhapus.
- **Simpan gambar**: disk `public` di `storage/app/public/produk`, sehingga `php artisan storage:link` wajib dijalankan sekali per mesin.
- **SKU unik tanpa beda huruf (FR-PROD-01 #8)**: `TAS-1` dan `tas-1` dianggap kode yang sama dan ditolak dengan `"Kode SKU sudah digunakan"`. Seperti nama kategori, aturan ini hidup di `VariantController` (`lower(sku)`), bukan lewat indeks tambahan; unique bawaan kolom `sku` tetap menolak kode yang persis sama. Konsekuensi yang diterima: jalur tulis di luar controller bisa menyisipkan SKU yang hanya beda huruf.
- **MOQ tidak diisi berarti 1**: dokumen hanya mewajibkan MOQ disimpan per varian (FR-PROD-03 #1). Nilai 1 adalah batas terkecil yang diizinkan `variants_moq_check`.
- **Angka stok diabaikan di endpoint varian**: `stok_fisik`, `stok_direservasi`, dan `stok_minimum` tidak dibaca dari request, bahkan kalau dikirim, karena hanya Admin SCM yang boleh mengubah stok (FR-SCM-01). `stok_tersedia` selalu dihitung dan tidak pernah disimpan.
- **Notifikasi varian baru**: satu baris `notifications` per Admin SCM aktif, `tipe = "stok_awal"`, dibuat saat varian baru disimpan (FR-SCM-01 #6). Judul dan isi pesan tidak ditetapkan dokumen. Kalau belum ada Admin SCM, varian tetap tersimpan tanpa notifikasi.
- **Penjagaan hapus produk dan varian**: varian ditolak `422` jika `stok_fisik` atau `stok_direservasi` masih lebih dari 0 (menghapusnya akan membuang riwayat `stock_movements` lewat cascade), atau jika varian dipakai pesanan berjalan. Produk ditolak dengan alasan yang sama bila salah satu variannya masih berstok, ditambah penjagaan pesanan aktif; tanpa itu, menghapus produk menjadi jalan pintas untuk melewati penjagaan varian. Pesan-pesannya tidak ditetapkan dokumen.
- **Batas waktu dan throttle RajaOngkir**: 8 detik (4 detik koneksi), 30 permintaan/menit untuk `/lokasi`.
- **Arti "nama kategori unik" (FR-PROD-02)**: dokumen tidak menyebut huruf besar/kecil, jadi `Tas` dan `tas` dianggap sama. Aturan ini ditegakkan **di `KategoriController`** (`lower(nama)` + `whereKeyNot`), bukan dengan indeks tambahan di database — database hanya menolak nama yang persis sama lewat unique bawaan kolom `nama`. Konsekuensi yang diterima: jalur tulis di luar controller (seeder, SQL manual, atau dua permintaan yang benar-benar bersamaan) masih bisa menyisipkan `Tas` dan `tas` berdampingan.
- **Prefiks rute admin**: endpoint kelola kategori memakai `/admin/...` supaya terpisah dari katalog publik yang nanti memakai `/katalog` (FR-KTLG). Dokumen tidak mengatur bentuk URL.
- **Zona waktu WIB ditulis tetap di `config/app.php` (NFR-LOC-01)**: nilai `Asia/Jakarta` tidak lewat `env()`, karena WIB adalah satu-satunya zona waktu yang dipakai. Nilai env akan membuka celah zona lain masuk tanpa ada kebutuhan. `tests/Feature/ZonaWaktuTest.php` menjaga tiga hal: config dan zona waktu PHP sama-sama `Asia/Jakarta`, waktu sekarang berselisih `+07:00` tanpa menggeser momennya, dan timestamp yang ditulis database lalu dibaca model kembali muncul dalam WIB.
- **Kartu katalog (FR-KTLG-01)**: dokumen menentukan isi kartu tetapi tidak bentuk respons, jadi `GET /katalog` mengirim `harga_mulai` (varian termurah, atau `harga_dasar` bila belum ada varian), `moq` (MOQ terkecil antar varian, `null` bila belum ada varian), dan `status_stok` `"tersedia"`/`"habis"` (ada varian dengan `stok_fisik - stok_direservasi > 0`; produk tanpa varian dianggap habis). Angka stok per varian tidak dikirim di kartu karena itu isi detail produk (FR-KTLG-02). Format "Mulai Rp 15.000" diserahkan ke lapisan tampilan; API mengirim angka.
- **Paginasi katalog**: 12 produk per halaman (grid 3x4 di ponsel) dan `per_page` dibatasi maksimum 50; dokumen hanya meminta paginasi (FR-KTLG-01 #3) tanpa angka. Urutan default `nama` menaik supaya halaman tidak berubah isinya saat berpindah halaman; urutan harga adalah FR-KTLG-03 #6.
- **Rating katalog**: SRS 4.4.2 meminta rating "jika ada, dari FR-ORDR-05", sehingga katalog menghitung `rating` (rata-rata, `null` bila kosong) dan `jumlah_ulasan` langsung dari tabel `reviews`. Ulasan baru ditulis lewat `POST /pesanan/{nomor}/ulasan`; selama belum ada ulasan, kartu mengirim `rating: null` dan `jumlah_ulasan: 0`.
- **Katalog tanpa login**: `GET /katalog` tidak memakai middleware `auth`/`active` karena SRS 4.4.1 menyatakan Guest boleh menjelajah katalog; keranjang dan checkout tetap butuh login.
- **Galeri detail produk (FR-KTLG-02 #1)**: `products.gambar` menjadi item pertama, lalu `product_images` urut kolom `urutan`; produk tanpa foto mengirim `galeri: []`. Galeri dikirim sebagai larik URL, bukan larik objek, karena tampilan hanya butuh urutan — foto utama adalah item pertama, tanpa penanda tambahan. Aturan ini tinggal di `Product::berkasGambar()` dan dipakai juga saat menghapus berkas produk, supaya urutan dan penyaringan berkas ganda tidak berbeda antar pemakai.
- **Produk nonaktif di halaman detail**: katalog menyembunyikan produk nonaktif (FR-PROD-01 #6), jadi detailnya dijawab `404` "Produk tidak ditemukan" — link lama mati, bukan halaman tanpa tombol beli. Id non-angka dijawab `404` yang sama sebelum menyentuh query PostgreSQL, supaya `/katalog/abc` tidak menjadi error 500.
- **Stok dan tombol di detail (FR-KTLG-02 #2/#3/#4)**: `varian` mengirim `stok_tersedia` berupa angka (`stok_fisik - stok_direservasi`), bukan `status_stok` seperti kartu, karena label "Stok Habis" butuh angka nol dan validasi MOQ butuh jumlah. Tombol "Kustomisasi Desain" ditentukan tampilan dari `is_custom`; alamat editor belum ada karena FR-CDSN-02 belum dibangun.
- **Utang KTLG — login saat Guest menekan Kustomisasi (SRS 4.4.2 baris 4)**: reaksi "sistem meminta login lalu mengembalikan User ke editor dengan produk, varian dasar, dan jumlah (return URL)" belum dibangun. Reaksi ini **tidak dimiliki FR mana pun** di 4.4.3, jadi dicatat di sini dan dikerjakan bersama FR-CDSN-02; sampai saat itu, Guest hanya menerima penanda `is_custom` dari `GET /katalog/{id}`.
- **Rating di detail produk**: FR-KTLG-02 sendiri tidak menyebutnya, tetapi FR-ORDR-05 #1 meminta ulasan tampil di detail produk, jadi `GET /katalog/{id}` ikut mengirim `rating`, `jumlah_ulasan`, dan `ulasan[]` (beserta nama User) supaya pembeli lain melihat penilaian sebelum membeli.
- **Filter katalog (FR-KTLG-03)**: parameter `kategori_id`, `jenis` (`jadi`/`custom`), `q` (nama produk), dan `urut=harga_asc`. Nilai filter yang tidak sah (`?jenis=apa-saja`, `?kategori_id=abc`, `?kategori_id=999`) diperlakukan sebagai filter yang tidak cocok: hasil kosong dengan pesan filter, bukan `422` — dokumen hanya mengenal dua keadaan, cocok dan tidak cocok, dan skenario #4 sudah menyediakan pesannya.
- **Pesan kosong berlapis**: dokumen punya tiga pesan kosong. Urutannya `q` ada → "Produk tidak ditemukan" (skenario #8 menang walau filter juga aktif), filter ada tanpa `q` → "Tidak ada produk yang sesuai dengan filter ini", tanpa parameter apa pun → "Belum ada produk tersedia". `q` yang hanya berisi spasi dianggap tidak ada.
- **Pencarian dan urutan harga**: kata kunci dicocokkan ke `nama` dengan `ilike` (tanpa beda huruf besar-kecil) karena skenario #7 menyebut "nama produk", dan `%`/`_` di-escape agar dicari sebagai teks biasa. `urut=harga_asc` memakai `coalesce(varian termurah, harga_dasar)` — angka yang sama dengan `harga_mulai` di kartu — lalu `nama` sebagai pengurut kedua agar halaman stabil; nilai `urut` lain kembali ke urutan nama.
- **Daftar kategori publik (`GET /kategori`)**: skenario #1 meminta User memilih kategori, tetapi `GET /admin/kategori` butuh login. Endpoint publik berisi `id` dan `nama` semua kategori, termasuk yang belum punya produk aktif — keadaan itu sudah diatur skenario #4 (filter tanpa hasil). Daftar ini tidak dititipkan ke `meta` katalog supaya tidak ikut terkirim di setiap halaman dan setiap scroll.
- **Serialisasi tanggal ke JSON masih UTC** (hutang, bukan keputusan): `toJson()` model mengirim `2026-11-12T05:57:47.000000Z`, bukan `+07:00`. Saat ini belum ada endpoint yang mengirim timestamp mentah — semua respons menulis kolom satu per satu — jadi belum melanggar NFR-LOC-01. Begitu modul Pesanan/Notifikasi mulai mengirim waktu, tanggal harus diformat WIB di lapisan respons (misalnya `->format('Y-m-d\TH:i:sP')`) atau lewat satu `serializeDate()` bersama, bukan dibiarkan `Z`.
- **Pesan `"Kategori tidak ditemukan"`**: dokumen hanya menetapkan pesan duplikat dan pesan kategori terpakai (`FR-PROD-02 #2/#5`); pesan untuk id yang tidak ada mengikuti pola `"Alamat tidak ditemukan"` dan dijawab `404`.
- **Keranjang memerlukan login (FR-CART-01)**: `GET/POST/PATCH/DELETE /keranjang` memakai `auth` + `active`; Guest yang mencoba mendapat `401`, karena keranjang hanya untuk User yang sudah masuk.
- **Satu baris per varian**: partial unique index `cart_items_produk_jadi_unique` dan `cart_items_produk_custom_unique` memaksa varian jadi yang sama menyatu dan item custom unik per `(cart_id, variant_id, design_id)`. Karena itu menambah varian yang sudah ada **menjumlahkan** `quantity` pada baris lama, bukan membuat baris baru. MOQ dan Stok Tersedia diperiksa terhadap jumlah **setelah digabung** — mengirim 1 pcs dengan MOQ 3 ditolak, tetapi menambah 1 pcs ke baris berisi 2 pcs diterima karena pesanannya menjadi 3.
- **Harga dikunci saat item masuk (FR-CART-01 #6)**: `cart_items.harga_satuan` diisi `variants.harga` ketika item ditambahkan dan tidak pernah dihitung ulang saat katalog naik atau saat jumlah diubah. Checkout (`FR-CKOT-01`) memakai angka ini, sehingga User membayar harga yang dilihatnya saat memasukkan barang.
- **Stok tidak dikunci di keranjang**: sesuai SRS 4.6.2, keranjang hanya **memeriksa** Stok Tersedia; `stok_direservasi` baru bertambah saat checkout. Konsekuensinya barang di keranjang bisa habis sebelum checkout, dan keadaan itu ditangani ringkasan (FR-CART-02).
- **Batas stok berlaku untuk jadi dan custom**: `FR-SCM-01` menyatakan keduanya memakai satuan stok yang sama, yaitu varian dasar (blanko) untuk produk custom, sehingga `stok_fisik` gudang juga membatasi jumlah item custom; MOQ tetap berlaku untuk keduanya. `design_id` yang dikirim untuk produk jadi diabaikan supaya baris jadi tidak pernah terikat desain.
- **Item custom hanya dari preview (FR-CART-01 #2 + `FR-CDSN-04 #1`)**: `POST /keranjang/item` dengan `design_id` tetap memeriksa kepemilikan dan kecocokan varian (`404` "Desain tidak ditemukan"), lalu menolak desain yang `preview_gambar`-nya masih kosong dengan `422` "Buka preview desain terlebih dahulu sebelum menambahkan ke keranjang". `preview_gambar` dipakai sebagai bukti karena baru terisi setelah User menyimpan hasil render di `POST /desain/{id}/preview` (FR-CDSN-04 #4), sehingga jalan satu-satunya menuju item custom adalah melewati halaman Preview Desain.
- **Pesan `"Desain tidak ditemukan"`** dipakai juga saat desain ada tetapi milik User lain atau variannya berbeda, dengan `404` mengikuti pola NFR-SEC-03: keberadaan data User lain tidak dibuka.
- **Bentuk ringkasan keranjang (FR-CART-02 #1)**: `GET /keranjang` mengirim `data.jadi` dan `data.custom` sebagai objek berisi `items`, `total` (jumlah subtotal seluruh item bagian itu, termasuk yang berlabel), dan `bisa_checkout` (ada item dan semua `label` null). Item membawa `label` persis teks dokumen dan `is_custom` untuk penanda "Custom"; bentuk ini dipilih supaya satu permintaan cukup untuk menggambar halaman sekaligus mengaktifkan/menonaktifkan tombol.
- **Urutan label validasi**: `"Produk tidak tersedia"` (produk dinonaktifkan) lebih dulu, lalu pesan MOQ, lalu `"Stok tidak mencukupi"`. Produk nonaktif membuat item tidak bisa dibeli sama sekali, sedangkan MOQ dan stok sama-sama bisa dibereskan dengan mengubah jumlah; satu label saja per item supaya tampilan tidak perlu memilih.
- **Label MOQ memakai pesan FR-PROD-03 #2** (`"Minimal pemesanan untuk varian ini adalah {moq} pcs"`) karena dokumen tidak menyediakan label khusus MOQ di keranjang, sementara FR-CART-02 tetap meminta MOQ divalidasi saat ringkasan dibuka. Keadaan ini muncul ketika Admin menaikkan MOQ setelah item masuk keranjang.
- **Validasi harga (FR-CART-02)**: yang diperiksa adalah perhitungan ulang `subtotal = quantity x harga_satuan`, memakai harga yang sudah dikunci saat item masuk (FR-CART-01 #6), bukan harga katalog terbaru. Tidak ada peringatan "harga berubah" karena perubahan harga katalog memang tidak boleh mengubah isi keranjang.
- **Bentuk pilihan checkout `item_ids[]`** (keputusan, kini dipakai): skenario FR-CART-01 #4/#5 menuntut keranjang mengirim "item yang dipilih", dan dokumen tidak menetapkan bentuknya. Dipilih daftar id per baris keranjang, bukan per bagian, karena satu bagian bisa berisi beberapa item dan User boleh memilih sebagian. Pilihan kosong dijawab `422` "Pilih minimal satu item untuk di-checkout"; id milik User lain dijawab `404` "Item keranjang tidak ditemukan" mengikuti NFR-SEC-03.
- **Ongkir dan total selalu dihitung ulang di server**: `POST /checkout` mengabaikan `ongkir`/`total` yang dikirim klien. Angka uang tidak boleh berasal dari browser, dan skenario #3 memang menetapkan sistem yang menghitung dari berat total + rute.
- **Alamat/kurir yang tidak bisa dipakai memakai kalimat #4 yang sama**: alamat tanpa lokasi (skenario #2), alamat milik User lain, dan kurir yang sudah dinonaktifkan semuanya dijawab `422` "Alamat dan kurir wajib dipilih". Satu kalimat dipakai supaya keberadaan data User lain tidak terbuka, dan supaya tidak ada pesan baru yang tidak ada di dokumen.
- **Alamat asal toko kosong atau layanan tidak dikembalikan API = ongkir tidak tersedia**: keduanya dijawab `422` "Ongkir belum dapat dihitung, silakan coba lagi" (skenario #8). Ongkir **tidak pernah** jatuh ke Rp 0, sesuai `FR-CKOT-01 #8`. Konsekuensinya checkout berhenti sampai Admin melengkapi alamat asal dan `rajaongkir:sinkron-layanan` dijalankan.
- **Reservasi stok memakai `lockForUpdate`, tanpa baris `stock_movements`**: NFR-PRF-05 menuntut reservasi atomik, jadi stok diperiksa ulang di dalam transaksi setelah baris varian dikunci (bukan dari bacaan sebelum transaksi). Kartu stok tidak dicatat di sini karena `stock_movements.tipe` hanya punya `stok_awal`, `penjualan`, `restock`, `pembatalan`, `penyesuaian` (`FR-SCM-01 #5`); reservasi bukan pergerakan stok fisik, dan `penjualan` baru dicatat saat Lunas.
- **`status_pembayaran` diturunkan, bukan baris `payments`**: Lampiran A menyebut "Belum Dibayar" = pesanan dibuat dan belum ada pembayaran, jadi checkout tidak membuat baris `payments`. Baris dan `snap_token` milik FR-PAYM-01 saat transaksi gateway dimulai; sebelum itu statusnya dihitung (`latestPayment?->status ?? 'belum_dibayar'`).
- **`status_desain` "Tidak Ada" bukan nilai kolom**: `designs.status` hanya punya `draft`, `menunggu_validasi`, `perlu_revisi`, `disetujui`, `kedaluwarsa`. "Tidak Ada" dari Lampiran A adalah keadaan "pesanan produk jadi", jadi dikirim sebagai `tidak_ada` di respons, bukan disimpan.
- **Nomor pesanan `INV-<ULID>`**: dokumen hanya mewajibkan `nomor_pesanan` unik. ULID dipilih karena tidak perlu membaca ulang baris setelah insert (kolomnya NOT NULL) dan urut waktu, sehingga mudah ditelusuri; formatnya boleh berubah tanpa mengubah aturan bisnis.
- **Pesan "Keranjang berubah, periksa kembali item Anda" adalah pilihan implementasi**: skenario #7 hanya menetapkan sistem membatalkan pembuatan pesanan dan menampilkan penjelasan item bermasalah, tanpa kalimat baku. Yang dipakai sebagai penjelasan adalah `label` item dari dokumen ("Produk tidak tersedia", "Stok tidak mencukupi", pesan MOQ). Pemeriksaan yang sama diulang di dalam transaksi; kalau stok habis di antara dua langkah, jawabannya tetap `422` dengan label yang sama.
- **"Mulai Cetak" hanya untuk custom yang Diproses (FR-ORDR-03 #5/#7)**: endpoint admin menolak pesanan tanpa `order_items.design_id` dan status selain `diproses`, karena #5 mensyaratkan desain Disetujui dan pembayaran Lunas. Status dibaca ulang di bawah kunci sebelum diubah, dan riwayat menyimpan `diubah_oleh` Admin supaya FR-ORDR-01 #2 tidak menampilkannya sebagai aksi Sistem.
- **Tidak ada URL lacak rekaan (FR-ORDR-04 #3)**: `TRACKING_BASE_URL` sudah dihapus total. Untuk kurir tanpa dukungan AWB, `pesan_tracking = "tracking tidak tersedia untuk kurir ini"` dan `tautan_lacak` memakai homepage resmi terverifikasi (SiCepat, IDExpress, Rex); `sentral` bernilai `null` karena situsnya tidak bisa diverifikasi. Tidak ada API call dan tidak ada tulisan DB untuk cabang ini. Untuk kurir yang didukung, `POST track/waybill` dipanggil memakai `awb`, `courier`, dan `last_phone_number` (5 digit terakhir `orders.no_hp` sebagai string); `pesan_tracking` diterjemahkan ke Indonesia dan `riwayat_tracking` memakai nama field asli `manifest_*`. Gagal API → pesan fallback, detail tetap `200`. Tes lama `https://tracker.test/` sudah dihapus.
- **Prioritas antrean memakai tenggat SLA (FR-ORDR-03 #3)**: daftar diurutkan setelah `estimasi_selesai` dihitung, bukan berdasarkan `id`. Pesanan tanpa SLA diletakkan terakhir; penanda `lewat_sla` adalah boolean karena dokumen hanya meminta "ditandai khusus" tanpa menetapkan format. Kunci pengurut internal dibuang sebelum respons supaya kontrak #1 tidak berubah.
- **Antrean Admin hanya tiga status (FR-ORDR-03 #1)**: `GET /admin/pesanan` sengaja tidak menampilkan sembilan status Lampiran B — #1 menyebut hanya `diproses`, `sedang_dicetak`, dan `siap_kirim`. `estimasi_selesai` memakai SLA maksimum antar item dan tanggal Lunas, konsisten dengan work order #2.
- **Edit Admin menulis riwayat sebelum update (FR-ORDR-03 #4)**: `design_revisions` dibuat dari `data_desain` dan `versi` lama lebih dulu, baru desain diperbarui. Kalau urutannya dibalik, histari akan menyimpan desain baru dan kehilangan bukti apa yang diubah. Status desain tetap `disetujui` karena ini penyesuaian minor, bukan pengajuan revisi User.
- **Desain dikunci saat produksi (FR-ORDR-03 #8 + FR-PAYM-02 #4)**: pengecekan status `sedang_dicetak` didahulukan sebelum penjagaan status desain supaya alasannya spesifik, bukan sekadar "Desain ini tidak dapat diubah lagi". Penyesuaian oleh Admin lewat editor 2D (#4) masih belum dibangun.
- **Tenggat work order memakai hari kerja (FR-ORDR-03 #2 + FR-CDSN-06)**: `estimasi_selesai` dihitung dari `payments.dibayar_pada` ditambah `order_items.sla_hari` hari kerja; Sabtu/Minggu dilewati dan libur nasional tidak diperhitungkan. Keluaran berupa JSON agar bisa dipakai tampilan cetak/unduh tanpa mengubah aturan produksi.
- **"Siap Kirim" punya dua titik awal (FR-ORDR-03 #6)**: custom wajib lewat `sedang_dicetak` dari #5, sedangkan produk jadi langsung dari `diproses` karena tidak melewati mesin cetak. Status awal tidak di-hardcode — controller menyimpulkan dari ada/tidaknya `order_items.design_id` — supaya satu endpoint melayani kedua jenis tanpa cabang route.
- **Konfirmasi penerimaan milik User, bukan Sistem (FR-ORDR-04 #4)**: endpoint mencari pesanan dengan `nomor_pesanan` **dan** `user_id`, sehingga NFR-SEC-03 terpenuhi tanpa pengecekan terpisah. Riwayat mencatat User sebagai pelaku; konfirmasi otomatis 3 hari (FR-SYS-01 #5) tetap OPSIONAL dan belum dibangun, sedangkan ulasan (FR-ORDR-05) sudah berjalan.
- **Ulasan memakai id ulasan dari detail pesanan (FR-ORDR-05 #3)**: `GET /pesanan/{nomor}` mengirim `item[].ulasan` berisi `id`, sehingga form edit membuka ulasan yang sama, bukan membuat baru. `PUT` hanya menyentuh baris yang item-nya milik pesanan itu, jadi ulasan User lain dijawab `404` "Ulasan tidak ditemukan", bukan `403` yang membocorkan keberadaannya. Setiap edit mengubah `is_edited` menjadi `true` supaya pembeli lain tahu ulasan pernah diubah.
- **Status stok dihitung dari Stok Tersedia (FR-SCM-01 #1)**: dokumen menyebut tiga label (aman/menipis/habis) tanpa menulis basisnya. Dipilih Stok Tersedia karena barang yang masih direservasi belum bisa dijual; varian fisik 10 dengan reservasi 6 dan batas minimum 5 berstatus `menipis`, bukan `aman`. `habis` diperiksa sebelum `menipis` supaya stok 0 dengan batas minimum 0 tidak salah label.
- **Opname memakai angka fisik apa adanya (FR-SCM-01 #4)**: dokumen memerintahkan stok diubah "menjadi angka fisik" tanpa syarat lain, jadi Admin SCM tidak dihalangi ketika hitungan fisik lebih kecil dari Stok Direservasi; `stok_tersedia` tetap mengikuti rumus Fisik - Reservasi. Akibatnya angka tersedia bisa negatif dan produk otomatis hilang dari etalase, sesuai kenyataan gudang. Opname tanpa selisih tetap ditulis sebagai `penyesuaian` 0/0 supaya jejak audit lengkap.
- **Kartu stok mencatat penjualan dan pembatalan (FR-SCM-01 #5)**: baris `penjualan` ditulis saat pembayaran Lunas (jumlah keluar = quantity, Stok Fisik turun). Baris `pembatalan` ditulis saat reservasi dilepas (jumlah masuk/keluar 0 karena tidak ada barang fisik bergerak; yang berubah Stok Direservasi). Tanpa keduanya kartu stok hanya berisi stok awal dan opname. `restock` menyusul bersama FR-SCM-03.
- **Kartu stok diurutkan terbaru di atas (FR-SCM-01 #5)**: dokumen tidak menetapkan urutan; dipilih `created_at` lalu `id` menurun supaya pergerakan terakhir langsung terlihat.
- **Laporan keuangan dihitung, bukan tabel (FR-SCM-05 #1-#3)**: tidak ada tabel `laporan_keuangan`. Pemasukan diambil dari `payments` berstatus `lunas` pada `dibayar_pada`; pengeluaran dari `goods_receipts` milik PO `selesai`, dihitung `jumlah_diterima × harga_beli` sehingga angka aktual yang dipakai, bukan nilai pesanan. Laba kotor = total pemasukan − total pengeluaran.
- **Periode default bulan berjalan (FR-SCM-05 #3)**: bila `dari`/`sampai` tidak dikirim, laporan memakai awal bulan sampai hari ini. `sampai` divalidasi tidak boleh lebih awal dari `dari`.
- **Persetujuan distributor pada pembatalan berupa penanda, bukan kolom baru (FR-SCM-03 #6)**: distributor tidak punya akun (AS-06), jadi `persetujuan_distributor: true` divalidasi sebelum PO berstatus `dikirim`/`diproses_distributor` dibatalkan, dan `alasan_pembatalan` menjadi catatan permanen di sistem. Tabel `purchase_orders` tidak punya kolom persetujuan, jadi tidak ada field yang ditambahkan di luar dokumen.
- **Pembatalan tidak menyentuh stok maupun biaya (FR-SCM-03 #6)**: PO yang dibatalkan belum pernah menambah Stok Fisik (itu terjadi di #4), dan `total_biaya` hanya menjadi pengeluaran bila ada `goods_receipts` (FR-SCM-05). Karena itu pembatalan tidak menulis `stock_movements` dan tidak mengubah total.
- **Barang masuk memakai jumlah aktual, bukan jumlah PO (FR-SCM-03 #4/#5)**: `goods_receipts` menyimpan `jumlah_diterima` per item PO, Stok Fisik bertambah sebesar nilai itu, dan PO langsung `selesai` — termasuk bila diterima sebagian. Selisih tetap terlihat karena `quantity` PO tidak diubah, sedangkan `catatan_selisih` diwajibkan saat angkanya berbeda. Semua item PO harus diisi (0 berarti tidak datang) supaya tidak ada item yang lupa dicatat, dan minimal satu item harus diterima agar PO kosong tidak berstatus selesai.
- **Barang masuk hanya untuk PO yang sudah dikirim (FR-SCM-03 #4)**: status yang diterima `dikirim` atau `diproses_distributor`. `dibuat` berarti PO belum keluar dari Admin, sedangkan `selesai`/`dibatalkan` sudah final; selain itu `422` "Perubahan status tidak valid".
- **Total biaya PO tidak diubah oleh barang masuk (FR-SCM-03 #5)**: pengeluaran aktual dihitung dari penerimaan di laporan keuangan (FR-SCM-05), jadi `total_biaya` tetap menyimpan nilai pesanan sebagai pembanding selisih.
- **Estimasi tanggal kirim wajib saat konfirmasi distributor (FR-SCM-03 #3)**: AC meminta status "beserta estimasi tanggal kirim", jadi tanggal tidak boleh kosong. Tanggal lampau tidak ditolak karena dokumen tidak mengaturnya; yang penting nilainya bertipe tanggal.
- **Tautan WhatsApp memakai `wa.me` tanpa WhatsApp API (FR-SCM-04 #1 + FR-SCM-03 #2)**: dokumen hanya meminta tautan yang dibuka manual Admin, jadi pesan disusun server dan dikirim lewat aplikasi WhatsApp Admin. Nomor distributor dinormalkan ke digit saja (`0...`/`8...` menjadi `62...`) karena `wa.me` menuntut kode negara tanpa spasi atau tanda plus. Membuat tautan tidak mengubah status; status `dikirim` hanya lewat konfirmasi Admin.
- **Distributor tidak punya endpoint hapus (FR-SCM-04 #2)**: AC #2 hanya menyebut "menambah/mengubah", jadi tidak ada `DELETE`. Menghapus kontak juga akan bentrok dengan `purchase_orders.distributor_id` yang `restrictOnDelete`, karena riwayat PO harus tetap ada.
- **`variant_ids` tidak wajib saat ubah distributor (FR-SCM-04 #2)**: field hanya menyentuh `distributor_variants` bila benar-benar dikirim, sehingga Admin bisa memperbaiki nomor WhatsApp tanpa risiko mengosongkan daftar varian.
- **Nomor PO memakai tanggal + potongan ULID (FR-SCM-03 #1)**: dokumen tidak mengatur format nomor PO; dipilih `PO-{Ymd}-{8 karakter ULID}` supaya unik tanpa tabel urutan dan aman saat dua Admin membuat PO bersamaan.
- **PO belum mengubah stok atau pengeluaran (FR-SCM-03 #1)**: Stok Fisik baru bertambah di #4 "Barang Masuk" sesuai jumlah aktual, dan biaya baru masuk laporan keuangan (FR-SCM-05) setelah PO selesai. Ini menjaga AC #1 apa adanya.
- **Distributor dibuat lewat API (FR-SCM-03 #1 + FR-SCM-04 #2)**: `distributor_id` pada PO wajib menunjuk baris `distributors` yang sudah ada. Baris itu dibuat dan diubah lewat `GET/POST/PUT /admin/distributor` (FR-SCM-04 #2), jadi tidak ada lagi data distributor yang harus diisi di luar API.
- **Notifikasi stok memakai Stok Tersedia (FR-SCM-02 #2/#3)**: satu aturan status (`aman`/`menipis`/`habis`) dipakai bersama oleh daftar stok dan notifikasi, jadi varian yang bertanda "Menipis" di daftar persis yang dikabarkan. Notifikasi hanya dikirim saat status memburuk dibanding sebelum perubahan (reservasi checkout, opname, batas minimum naik), sehingga satu kondisi tidak dikirim berulang; pengingat berkala tetap menunggu FR-SYS-01 #6 (OPSIONAL). `stok_menipis` ditahan bila ada PO aktif (`dibuat`/`dikirim`/`diproses_distributor`), sedangkan `stok_habis` selalu dikirim karena AC #3 tidak memberi pengecualian. Prioritas tinggi diwakili `tipe = "stok_habis"`, tanpa menambah kolom prioritas di `notifications`.
- **Catatan komunikasi PO ditambahkan, bukan ditimpa (FR-SCM-04 #3)**: dokumen meminta catatan menjadi "bagian dari histori PO", jadi tiap kiriman masuk sebagai baris `[dd/mm/yyyy H.i WIB] isi` pada `purchase_orders.catatan` yang sudah ada. Tidak dibuat tabel catatan baru karena Lampiran B tidak memuat entitas itu; pelaku tidak dicatat karena NFR-SEC-07 masih OPSIONAL.
- **Histori PO disusun dari data yang ada (FR-SCM-04 #4)**: dokumen tidak menetapkan tabel riwayat status PO, jadi `GET /admin/purchase-order/{id}` menampilkan status terkini, `dibuat_pada`/`diperbarui_pada`, item beserta jumlah aktual diterima, `goods_receipts` sebagai histori penerimaan, catatan komunikasi, dan alasan pembatalan - tanpa tabel riwayat baru.
- **Nilai persediaan memakai Stok Fisik dan PO selesai (FR-SCM-05 #4)**: AC hanya menyebut "jumlah stok x harga beli terakhir". Dipakai Stok Fisik karena barang yang sudah direservasi tetap milik toko sampai dikirim, dan harga beli diambil dari penerimaan terakhir PO `selesai` (`tanggal_terima` terbaru) karena hanya PO selesai yang harganya benar-benar dibayar - konsisten dengan FR-SCM-05 #2. Varian tanpa riwayat beli tetap tampil dengan `harga_beli_terakhir: null` dan `nilai: 0` supaya Admin melihat varian yang belum punya acuan harga. Endpoint terpisah `GET /admin/laporan-stok` dipakai karena AC #4 meminta "laporan stok", bukan periode keuangan.
- **Ekspor memakai perhitungan yang sama dengan halaman laporan (FR-SCM-05 #5)**: `GET /admin/laporan-keuangan/ekspor` memanggil `rekap()` yang sama, jadi angka di PDF/CSV tidak mungkin berbeda dari halaman laporan. PDF dibuat `barryvdh/laravel-dompdf`; CSV ditulis manual dengan pemisah `;` dan BOM UTF-8 supaya langsung terbaca Excel setelan Indonesia, tanpa menambah dependency spreadsheet. Nama berkas memuat periode agar unduhan tidak saling menimpa. Dokumen tidak menetapkan nama berkas, susunan kolom, maupun pemisah CSV - semua itu dipilih agar mudah dibaca, bukan dikarang sebagai aturan bisnis.
- **Sisi terima notifikasi in-app ditambahkan (bukan FR baru)**: banyak AC WAJIB berbunyi "User/Admin menerima notifikasi". Pengirimannya sudah ada dan teruji, tetapi selama tidak ada jalur baca, notifikasi tidak pernah sampai ke penerima. Empat route memakai tabel `notifications` yang sudah ada (`is_dibaca`, `tipe`) tanpa kolom atau migrasi baru. Notifikasi milik orang lain dijawab `404` yang sama dengan yang tidak ada supaya keberadaannya tidak bisa ditebak. Tidak ada hapus/arsip karena tidak ada AC yang memintanya.
- **Stok awal ditolak kalau varian sudah berstok (FR-SCM-01 #6)**: endpoint Admin SCM hanya untuk varian baru dengan `stok_fisik = 0`. Pengecekan dilakukan sebelum dan di dalam transaksi bertunda `lockForUpdate` agar dua permintaan bersamaan tidak mengisi dua kali. `stock_movements` menjadi satu-satunya bukti alasan dan jumlah awal; `stok_tersedia` tetap dihitung, bukan disimpan.
- **Nomor resi divalidasi dengan `trim()` (FR-ORDR-04 #2)**: aturan `required` menganggap spasi sebagai nilai terisi, jadi pengecekan manual diperlukan supaya `"   "` tetap dijawab "Nomor resi wajib diisi". `dikirim_pada` dicatat saat ini karena FR-SYS-01 #5 (OPSIONAL) akan menghitung 3 hari kalender dari titik pengiriman.
- **SLA pesanan memakai yang terpanjang**: FR-CDSN-06 menetapkan estimasi per produk custom, sedangkan checkout bisa berisi beberapa produk. Produksi baru selesai setelah item paling lama ikut selesai, jadi respons memakai `max(sla_hari)` dan `order_items.sla_hari` menyimpan salinan per item (FR-CDSN-07 #3: pesanan berjalan tidak ikut berubah saat SLA produk diubah).
- **Pesanan custom tanpa `kadaluwarsa_pada`**: batas 24 jam hanya berlaku pada "Menunggu Pembayaran" (Lampiran A, `FR-PAYM-01`), sedangkan pesanan custom lahir "Menunggu Validasi" dan baru masuk batas bayar setelah desain disetujui (FR-PAYM-02).
- **Batas 50 item per checkout**: bukan aturan dokumen, melainkan batas teknis. PostgreSQL menolak lebih dari 65.535 parameter; tanpa batas, 66.000 id menghasilkan kira-kira 2,6 detik kerja query lalu `500`. Id yang bentuknya bukan bilangan bulat (`1e3`, `1.5`, `true`, larik bersarang) dijawab `404` "Item keranjang tidak ditemukan", **bukan** `422` "Pilih minimal satu item untuk di-checkout": pilihan kosong dan id yang tidak dikenali adalah dua keadaan berbeda, dan `is_numeric` meloloskan bentuk yang kemudian ditolak PostgreSQL sebagai bigint.
- **Throttle 10/menit untuk `POST /checkout/ongkir` dan 6/menit untuk `POST /checkout`**: bukan aturan dokumen. Satu panggilan ongkir memotong satu kuota RajaOngkir (terukur: 4 panggilan = 4/100), sehingga satu akun bisa menghentikan seluruh penjualan; dan tiap pesanan mengunci stok, sehingga pembuatan pesanan tanpa batas mengunci stok untuk semua User. Keduanya memakai awalan `checkout-ongkir` dan `checkout-buat` supaya hitungannya terpisah — tanpa awalan, Laravel memakai satu kunci per User untuk semua route, sehingga batas 6 akan menimpa batas 10.
- **Gangguan RajaOngkir diulang satu kali**: hanya gangguan koneksi dan balasan `5xx`, dengan jeda 200 ms. `4xx` tidak diulang karena kunci salah atau permintaan cacat tidak akan sembuh dengan pengulangan. Pengulangan ini tidak mengubah kontrak: kalau tetap gagal, jawabannya `422` "Ongkir belum dapat dihitung, silakan coba lagi" seperti skenario #8, dan pesanan tetap tidak dibuat (`FR-CKOT-01 #8`).
- **`cost` dari RajaOngkir diperiksa sebelum menjadi uang**: harus bilangan bulat positif. Nilai `0` atau negatif ditolak dan alurnya jatuh ke pesan #8, karena `FR-CKOT-01 #8` melarang ongkir "diam-diam menjadi Rp 0" — dan nilai negatif akan menurunkan total pesanan.
- **Balasan 429 berbahasa Indonesia (NFR-LOC-01)**: middleware `throttle` bawaan Laravel melempar pesan Inggris `Too Many Attempts.` tanpa sisa waktu tunggu. `bootstrap/app.php` menerjemahkannya menjadi `429` `{"message":"Terlalu banyak permintaan, coba lagi beberapa saat lagi","retry_after":N}` dan tetap mengirim header `Retry-After` serta `X-RateLimit-*`. Kalimatnya satu tempat (`App\Support\BatasPermintaan`), dipakai juga oleh pembatas manual di `AuthController` (login 5 kegagalan, kirim ulang verifikasi) supaya tidak ada dua kalimat berbeda untuk keadaan yang sama.
- **`POST /reset-password` dibatasi 6/menit**: menyamakan dengan `forgot-password`, `register`, dan verifikasi email. Tanpa batas, endpoint ini menjadi tempat menebak token reset; angka 6 bukan aturan dokumen, hanya pilihan yang konsisten dengan endpoint sejenis.
- **Unggah gambar Guest dibatasi 10/menit per IP (NFR-SEC-05)**: endpoint ini sengaja terbuka tanpa login, jadi tanpa batas siapa pun bisa memenuhi disk dengan berkas 5 MB. Sepuluh unggahan per menit (maksimum 50 MB) cukup untuk pemakaian editor normal; nama limiter `unggahan-desain` membuat hitungannya terpisah dari route lain.
- **`email_verification_token` masuk `$hidden` (NFR-SEC-04)**: hash token tidak boleh ikut saat model diserialisasi. Masa berlaku 24 jam sudah ditegakkan `temporarySignedRoute` di `VerifyEmailMail`, jadi tidak perlu kolom baru. `.env.example` juga memakai `APP_DEBUG=false` supaya contoh konfigurasi tidak menampilkan stack trace.
- **`Cache-Control: no-store` pada tiga respons checkout**: bukan aturan dokumen. Respons memuat alamat lengkap dan nomor telepon, jadi tidak boleh tinggal di cache browser atau proksi bersama.
- **Reservasi yang kedaluwarsa kini dirilis otomatis (FR-SYS-01 #1)**: `orders.kadaluwarsa_pada` sebelumnya hanya ditulis tanpa ada yang menegakkan, sehingga `stok_direservasi` menggantung dan hanya bisa dikembalikan lewat Admin. Sekarang `php artisan orders:kedaluwarsa` (dijadwalkan tiap menit) membatalkan pesanan dengan `alasan_pembatalan` tercatat, melepas reservasi, menandai `payments` yang masih `belum_dibayar` atau `gagal` menjadi `kedaluwarsa`, menulis riwayat status, dan mengirim kabar. Pesanan `menunggu_validasi` tidak ikut tersapu karena batasnya adalah masa revisi desain; itu ditangani command terpisah (FR-SYS-01 #2).
- **Masa revisi punya penegak sendiri (FR-SYS-01 #2 + FR-CDSN-05 #8)**: `php artisan orders:revisi-kedaluwarsa` (dijadwalkan tiap menit) mencari order `menunggu_revisi_desain` yang `designs.batas_revisi_pada`-nya sudah lewat, membatalkannya dengan `alasan_pembatalan = "Masa revisi desain berakhir"`, menandai desain `kedaluwarsa`, melepas `stok_direservasi` tanpa menyentuh Stok Fisik, menulis riwayat dengan catatan `FR-SYS-01 #2`, lalu mengirim notifikasi + email. Order yang sudah dikirim ulang ke `menunggu_validasi` dilewati, dan menjalankan command dua kali tidak mengirim kabar dua kali.
- **Tiga hari kalender dihitung 72 jam dari `dikirim_pada` (FR-SYS-01 #5)**: dokumen membedakan "hari kalender" (#5) dari "hari kerja" (#4), jadi yang dimaksud adalah rentang tiga hari penuh tanpa melewati akhir pekan — bukan tiga hari kerja. Pembandingnya `dikirim_pada <= now()->subDays(3)`; pesanan yang baru terkirim 2 hari 23 jam belum disentuh. Konfirmasi manual User tetap menang: bila tombol "Pesanan Diterima" ditekan lebih dulu, status sudah `selesai` sehingga scheduler melewatinya tanpa riwayat atau kabar kedua (FR-SYS-01 #7). Riwayat dari scheduler memakai `diubah_oleh` kosong karena pelakunya bukan User, dan pesan yang dikirim sama dengan konfirmasi manual supaya User tidak menerima dua kalimat berbeda untuk keadaan yang sama.
- **`designs.diajukan_pada` dipakai, bukan `updated_at` (FR-CDSN-05 #10)**: aturan "lebih dari 2 hari kerja sejak diajukan" tidak boleh memakai `updated_at` karena kolom itu ikut berubah setiap Admin menyentuh baris atau scheduler menulis penanda pengingat, sehingga desain yang sudah terlambat bisa terlihat baru. `diajukan_pada` diisi saat checkout menetapkan `menunggu_validasi` dan saat User mengirim ulang setelah revisi.
- **"2 hari kerja" memakai `addWeekdays(2)` (FR-SYS-01 #4)**: SRS Bab 2 mendefinisikan hari kerja Senin-Jumat tanpa libur nasional, jadi `addWeekdays` sudah tepat dan tidak perlu tabel hari libur. Keterlambatan Admin tidak membatalkan pesanan sesuai AS-03; yang berubah hanya penanda `terlambat_divalidasi` dan pengingatnya.
- **Pengingat stok berulang tiap 24 jam (FR-SYS-01 #6)**: dokumen hanya menulis "durasi tertentu", jadi 24 jam dipilih supaya Admin SCM melihat kondisi yang masih menipis sekali sehari tanpa dibanjiri notifikasi tiap menit. Durasi itu disimpan sebagai `variants.pengingat_stok_pada`; PO berstatus `dibuat`/`dikirim`/`diproses_distributor` menahan pengingat, sama dengan aturan notifikasi awal.
- **Penanda pengingat adalah kolom teknis, bukan status bisnis (FR-SYS-01 #3/#4/#6)**: `pengingat_revisi_pada`, `pengingat_terlambat_pada`, dan `pengingat_stok_pada` tidak muncul di Lampiran A dan tidak pernah dibaca sebagai status transaksi; fungsinya hanya bookkeeping scheduler agar idempoten dan bisa diulang setelah gagal.
- **Kegagalan pengingat dicatat, bukan ditelan (FR-SYS-01 #8)**: `KabarPengingat` membungkus pembuatan notifikasi in-app dan pengiriman email dalam satu transaksi; bila email gagal, transaksi batal sehingga tidak ada notifikasi setengah jadi. Command mencatat `Log::error` per item dan melanjutkan item lain. Command lama (#1/#2/#5) juga mencatat kegagalan per item, tetapi email yang gagal setelah status berubah tidak diulang — statusnya memang sudah final dan pengulangan justru akan menghasilkan perubahan ganda.
- **Rute contoh sinkronisasi ditentukan `--tujuan`, bukan asal = tujuan**: `service` hanya keluar per rute, dan rute dalam satu kecamatan hanya memberi `CTC`/`JTR*`, bukan `REG`/`YES`. Tanpa `--tujuan` perintah tetap berjalan (perilaku lama) tetapi memberi peringatan, supaya alasan hasilnya tidak mewakili layanan antar kota terlihat langsung, bukan baru ketahuan setelah tabel terisi.
- **`filter=lowest` tidak dikirim ke RajaOngkir**: parameter itu sudah dicoba pada rute nyata dan diabaikan — tujuh layanan tetap dikembalikan. Membiarkannya di kode membuat pembaca mengira daftar tarif sudah disaring, padahal penyaringan yang benar dilakukan dengan `firstWhere('layanan', ...)` di `biayaOngkir()`. Yang disimpan tetap apa adanya dari API, sesuai `FR-CKOT-04 #2/#3`.
- **Daftar kurir dan layanan berasal dari RajaOngkir, bukan daftar tulisan tangan (FR-CKOT-04 #2)**: `FR-CKOT-04 #2` menyatakan layanan kurir yang didukung datang dari API Kurir, dan `FR-CKOT-04 #2/#3` melarang membangun komponen tarif sendiri. Karena RajaOngkir tidak punya endpoint "daftar layanan" — `service` seperti `REG`/`YES`/`OKE` hanya keluar dari `POST /calculate/domestic-cost` untuk satu rute tertentu — daftar diisi perintah `php artisan rajaongkir:sinkron-layanan`, bukan seeder. Yang tetap statis hanya **kode** kurir (17 kode dari dokumentasi RajaOngkir) karena itu memang kontrak, bukan hasil panggilan. Dokumen tetap tidak punya skenario menambah layanan dari aplikasi, jadi tidak ada route tambah; baris baru lahir `is_aktif = false` dan `is_aktif` baris lama tidak disentuh supaya sinkronisasi ulang tidak menghidupkan layanan yang sudah dimatikan Admin.
- **Keterbatasan sinkronisasi layanan**: perintah memakai satu rute contoh (berat 1000 g), jadi layanan yang hanya tersedia di rute lain bisa tidak ikut tersimpan. Berat tidak mengubah daftar layanan, hanya tarifnya. Rute contoh dipilih sekali dan tidak disimpan sebagai aturan bisnis.
- **Aktif dan nonaktif sebagai dua endpoint, bukan satu `PUT {is_aktif}`**: penolakan FR-CKOT-04 #4 hanya berlaku pada aksi mematikan layanan terakhir. Memisahkan URL membuat niat User terbaca dari route, bukan dari isi body yang bisa salah bentuk, dan pesan penolakan tidak pernah muncul saat Admin justru sedang mengaktifkan.
- **Penjagaan "minimal satu layanan aktif" hidup di controller**: aturan ini menghitung baris **lain**, sedangkan `CHECK` constraint PostgreSQL tidak bisa melakukannya. Konsekuensi yang diterima: dua permintaan nonaktif yang benar-benar bersamaan masih bisa menurunkan jumlah layanan aktif menjadi nol — hutang yang sama dengan keunikan nama kategori (lihat butir di atas), dan tidak ditutup dengan `lockForUpdate` karena menambah kunci tabel untuk keadaan yang belum pernah terjadi.
- **Alamat asal toko memakai `LokasiDitawarkan` yang sama dengan alamat User**: FR-CKOT-04 #1 secara eksplisit merujuk FR-PROF-01 #11/#12, jadi kode lokasi wajib berasal dari hasil `GET /lokasi` dan `label_lokasi` kiriman klien diabaikan. Tabelnya `shop_settings` dengan `CHECK (id = 1)`; karena `id` tidak ada di `$fillable`, baris pertama dibuat dengan `id = 1` ditulis eksplisit — `updateOrCreate(['id' => 1], ...)` akan membuang `id` saat insert dan gagal begitu urutan id sudah lewat dari 1.
- **Urutan daftar kurir**: `kode` lalu `layanan`, supaya layanan satu kurir berdekatan. Dokumen tidak mengatur urutan, jadi test memeriksa keanggotaan (`assertJsonFragment`), bukan indeks larik.

- **Transaksi Midtrans dipanggil langsung, tanpa mode simulasi**: `App\Services\Pembayaran\Midtrans` mengirim HTTP ke `app.sandbox.midtrans.com` (atau `app.midtrans.com` bila `MIDTRANS_IS_PRODUCTION=true`) memakai Basic auth `server_key:`. Tidak ada jalur "pura-pura lunas" dan tidak ada tarif/status yang dikarang saat gateway tidak tersedia — kalau gagal, pemanggil menerima `MidtransException` dan pesan ke User. Terbukti dari mesin ini: kunci palsu dijawab `401` oleh Midtrans sendiri, bukan oleh stub lokal.
- **Membuat transaksi Snap tidak diulang otomatis**: berbeda dari RajaOngkir, `POST /snap/v1/transactions` tidak idempoten — pengulangan setelah gangguan koneksi bisa membuat dua transaksi untuk satu pesanan. Jadi hanya `GET /v2/{order_id}/status` (FR-PAYM-01 #5) yang diulang sekali pada gangguan koneksi dan `5xx`.
- **`expiry` Midtrans mengikuti `orders.kadaluwarsa_pada`**: `start_time` dikirim dalam WIB (`+0700`, NFR-LOC-01) dan `duration` adalah sisa menit sampai batas bayar, sehingga gateway dan scheduler (FR-SYS-01 #1) kedaluwarsa pada saat yang sama. Bila batas itu sudah lewat, transaksi tidak dibuat sama sekali — tidak ada gunanya membuat transaksi yang lahir dalam keadaan kedaluwarsa.
- **`item_details` tidak dikirim ke Snap**: Midtrans menolak transaksi bila jumlah `item_details` tidak sama dengan `gross_amount`, sedangkan pesanan sudah punya `diskon_voucher` dan `ongkir` yang tidak dipecah per item. Yang dikirim hanya `transaction_details` (nomor pesanan + total) dan `customer_details`; totalnya tetap diambil dari `orders.total`, bukan dari browser.
- **`gross_amount` dari Midtrans diperiksa sebelum menjadi uang**: bentuk `"48000.00"` diterima, selain bilangan bulat rupiah ditolak (`MidtransException`). Angka dari pihak ketiga tidak boleh langsung masuk ke perbandingan nominal pesanan.
- **Baris `payments` lahir setelah Midtrans menjawab**: checkout tidak membuat baris (lihat butir `status_pembayaran`), dan controller pembayaran juga tidak membuatnya sebelum token diterima. Kalau Snap gagal, jawabannya `422` tanpa baris setengah jadi. Notifikasi nanti mencocokkan pesanan lewat `nomor_pesanan`, satu-satunya kunci yang dikirim ke Midtrans.
- **Membuka halaman pembayaran dua kali memakai token yang sama**: baris `belum_dibayar` yang masih punya `snap_token` dipakai ulang (`200`), sehingga Midtrans tidak menerima dua transaksi untuk satu pesanan. `redirect_url` hanya dikirim saat baris baru dibuat karena kolomnya tidak disimpan; pemanggilan ulang cukup memakai `snap_token` lewat Snap.js. Percobaan setelah `gagal` membuat baris baru, sesuai skenario #3 ("mencoba ulang metode lain").
- **Pesan penolakan pembayaran adalah pilihan implementasi**: skenario #1 hanya menetapkan keadaan ("pesanan produk jadi berstatus Menunggu Pembayaran") tanpa kalimat baku, jadi lima pesan di tabel endpoint dipilih sendiri dan tidak menambah keadaan yang tidak ada di dokumen.
- **Status order bukan bukti desain Disetujui (FR-CDSN-05 #6)**: tes penembus membuktikan order `menunggu_pembayaran` dengan desain `menunggu_validasi` masih sempat memanggil Snap, dan order `diproses` dengan desain `perlu_revisi` masih bisa `mulai-cetak`. Sekarang pembayaran, `mulai-cetak`, dan `siap-kirim` membaca `designs.status` langsung sebelum bertindak; penolakan terjadi sebelum HTTP/transaksi supaya tidak ada efek samping dengan alasan yang salah. Semua desain pada pesanan wajib `disetujui`, bukan hanya salah satu.
- **Tautan pembayaran custom mengarah ke detail pesanan (FR-PAYM-02 #1)**: dokumen hanya meminta "link pembayaran" tanpa menetapkan URL; halaman `GET /pesanan/{nomor}` sudah memuat tombol bayar dan diamankan `auth` + `active`, jadi tidak dibuat route baru. Notifikasi dikirim setelah transaksi approval commit dan hanya bila order benar berstatus `menunggu_pembayaran`.
- **Alur bayar custom memakai jalur gateway yang sama (FR-PAYM-02 #2/#3)**: setelah approval order berstatus `menunggu_pembayaran`, endpoint Snap, webhook, dan `orders:kedaluwarsa` berlaku seperti produk jadi. Yang membedakan hanyalah asal status itu — desain harus `disetujui` dulu — dan SLA per item sudah disalin di checkout (`order_items.sla_hari`). Tes `PembayaranCustomAlurTest` mengunci ketiga keadaan ini tanpa menambah endpoint baru.
- **Batas 24 jam diperiksa di controller, bukan hanya di Midtrans**: pesanan yang `kadaluwarsa_pada`-nya sudah lewat dijawab `422` sebelum HTTP dikirim, bukan hanya menunggu scheduler membatalkannya. Tanpa ini, User bisa membayar pesanan yang seharusnya sudah dibatalkan.
- **Pesanan custom ditolak sampai desain disetujui (FR-PAYM-02)**: status `menunggu_validasi` dan `menunggu_revisi_desain` dijawab `422` dengan pesan yang menunjuk persetujuan desain. Sejak FR-CDSN-05 #2 menyentuh pesanan, approval memindahkan order ke `menunggu_pembayaran` sehingga endpoint ini dapat dipakai; notifikasi link pembayaran otomatis (FR-PAYM-02 #1) sudah dikirim saat approval dan mengarah ke halaman detail pesanan tempat tombol bayar berada.
- **`POST /pesanan/{nomor}/pembayaran` dibatasi 10/menit**: tiap permintaan baru bisa membuat transaksi di Midtrans (membuka ulang tidak, karena token dipakai ulang), sehingga percobaan yang terus gagal tidak boleh membanjiri gateway.
- **Pemetaan status Midtrans hanya ada di satu tempat**: `App\Services\Pembayaran\SinkronPembayaran` menerjemahkan `transaction_status` menjadi keadaan lokal, dan tombol "Cek Status Pembayaran" (FR-PAYM-01 #5) serta webhook (#2/#3/#4) memakai kelas yang sama, supaya status pesanan tidak mungkin berbeda tergantung jalur mana yang lebih dulu sampai.
- **`capture` dengan `fraud_status = challenge` belum dianggap lunas**: Midtrans belum menyatakan uangnya sah, jadi pembayaran tetap `belum_dibayar` dan stok belum turun. Hanya `settlement` atau `capture`+`accept` yang mengubah pesanan menjadi Diproses.
- **`expire` dari gateway langsung membatalkan pesanan**: skenario #4 menetapkan efek itu untuk scheduler, tetapi tombol cek status adalah tempat pertama di mana kedaluwarsa benar-benar terdeteksi. Sejak FR-SYS-01 #1 ada, `orders:kedaluwarsa` memakai efek pembatalan yang sama persis: pembayaran `kedaluwarsa`, pesanan `dibatalkan`, Stok Direservasi dilepas, Stok Fisik tidak disentuh.
- **Pesanan yang sudah dibatalkan tidak dihidupkan lagi oleh notifikasi terlambat**: uang yang tetap masuk setelah pembatalan tidak mengubah status pesanan menjadi Diproses; pengembaliannya hanya lewat jalur refund (FR-PAYM-04) atas keputusan Admin, karena menghidupkan pesanan batal akan membuat stok dan status tidak lagi bisa dipercaya.
- **Pembatalan User dan pembatalan scheduler memakai satu pintu stok yang sama (FR-ORDR-02 #1/#3)**: `SinkronPembayaran::lepasReservasi()` semula privat dan kini dipakai juga oleh `App\Services\Pesanan\PembatalanPesanan`, supaya efek stok pembatalan tidak mungkin berbeda antara tombol User dan `orders:kedaluwarsa`. Yang dilepas hanya Stok Direservasi; Stok Fisik baru bertambah lewat keputusan Admin di FR-ORDR-06 #2.
- **Riwayat pembayaran memakai baris `payments`, bukan tabel baru (FR-PAYM-04 #1)**: skema awal sudah menyimpan setiap percobaan bayar (`belum_dibayar`, `gagal`, `lunas`, `kedaluwarsa`, `dikembalikan`), jadi riwayat cukup menampilkannya. Status refund dibaca dari `dikembalikan_pada`/`jumlah_dikembalikan`; tidak ada kolom status refund terpisah karena Lampiran A menaruh "Dikembalikan" sebagai status pembayaran.
- **Bukti bayar hanya untuk `lunas` (FR-PAYM-04 #3)**: AC menyebut "Transaksi berstatus Lunas", jadi percobaan yang gagal atau belum selesai dijawab `422` alih-alih menghasilkan PDF tanpa dasar. PDF memakai dompdf yang sudah dipasang untuk FR-SCM-05 #5; tidak ada dependensi baru.
- **Refund memanggil gateway sebelum menandai lokal (FR-PAYM-04 #2)**: kalau Midtrans menolak, pembayaran tetap `lunas` dan Admin dapat mencoba lagi. Kebalikannya (menandai `dikembalikan` lebih dulu) akan membuat laporan keuangan mengaku uang sudah kembali padahal belum. `refund_key = refund-{nomor_pesanan}` mencegah pengembalian ganda di gateway.
- **Refund hanya mengurus uang, status pesanan diurus FR-ORDR-06**: memisahkan keduanya mencegah `dibatalkan` terpasang tanpa riwayat dan tanpa pilihan perlakuan stok. Karena itu kelas refund tidak menyentuh `orders.status`.
- **Koreksi refund dicatat di periode refund, bukan menghapus pemasukan lama (FR-SCM-05 #6)**: pembayaran berstatus `dikembalikan` tetap muncul sebagai pemasukan pada `dibayar_pada`, lalu muncul lagi sebagai baris negatif pada `dikembalikan_pada`. Total dan laba kotor memakai pemasukan + koreksi - pengeluaran, sehingga laporan periode lama tidak berubah surut.
- **Tautan Midtrans ditutup best-effort (FR-ORDR-02 #1)**: dokumen meminta tautan yang masih terbuka tidak dapat dibayar lagi. `POST /v2/{order_id}/expire` dipanggil hanya bila pesanan punya `snap_token`; bila gateway tidak dapat dihubungi, pembatalan tetap sah karena baris pembayaran lokal sudah `kedaluwarsa` dan `SinkronPembayaran` menolak menghidupkan pesanan `dibatalkan`. Uang yang tetap masuk setelah itu menjadi urusan refund (FR-PAYM-04).
- **Permohonan pembatalan menyimpan alasan di tabel yang sudah ada (FR-ORDR-02 #2)**: `cancellation_requests` beserta tiga constraint-nya sudah dibuat sejak skema awal, jadi tidak ada migrasi baru. Index parsial `cancellation_requests_pending_unique` yang menahan permohonan ganda dipakai apa adanya, dan pemeriksaan di dalam transaksi memberi pesan "Permohonan pembatalan Anda sedang diproses" (FR-ORDR-06 #6) alih-alih membocorkan `QueryException`.
- **Penahanan pengiriman ikut dibangun bersama permohonan (`srs.md:729`)**: selama ada permohonan `menunggu_persetujuan`, `siap-kirim` dan `kirim` dijawab `422` dengan pesan "Selesaikan permohonan pembatalan terlebih dahulu". Tanpa penahan ini, permohonan tidak punya akibat apa pun pada alur yang sudah berjalan.
- **Persetujuan Admin dan refund berada dalam satu transaksi (FR-ORDR-06 #2)**: `KeputusanPembatalan` memanggil `RefundPembayaran` di dalam transaksi yang sama, setelah baris permohonan dan pesanan dikunci. Bila gateway menolak, tidak ada satu pun yang berubah: permohonan tetap `menunggu_persetujuan`, pesanan tetap berjalan, stok dan pembayaran utuh, dan Admin dapat mencoba lagi. Ini mencegah dua keadaan buruk sekaligus: pesanan batal tanpa uang kembali, atau uang kembali tanpa catatan pembatalan.
- **Perlakuan stok dicatat untuk kedua pilihan (FR-ORDR-06 #2, FR-SCM-01 #5)**: `SinkronPembayaran::perlakukanStokSetelahPembatalan()` menambah Stok Fisik hanya saat Admin memilih `stok_dikembalikan: true`. Saat `false`, kartu stok tetap mendapat baris `pembatalan` dengan jumlah masuk 0, supaya keputusan "sudah dicetak/terpakai" dapat diaudit dan tidak terlihat seperti data yang hilang.
- **Menolak tidak menyentuh pesanan maupun uang (FR-ORDR-06 #3)**: hanya baris `cancellation_requests` yang berubah menjadi `ditolak` beserta `alasan_penolakan` dan `diputuskan_oleh`. Stok, pembayaran, dan tahap produksi tetap seperti sebelum permohonan, sesuai "pesanan tetap pada tahap sebelumnya".
- **Cek status memeriksa `order_id` dan `gross_amount` sebelum mengubah apa pun**: jawaban gateway yang menyebut pesanan atau nominal lain dijawab `422` tanpa perubahan. Sama seperti butir `gross_amount` di atas, angka dari pihak ketiga tidak boleh langsung menjadi status pesanan.
- **Pesanan tanpa baris `payments` dijawab `422`**: pesan "Pembayaran untuk pesanan ini belum dibuat" adalah pilihan implementasi, karena FR-PAYM-01 #5 tidak mengatur keadaan ini. Yang tidak dilakukan adalah membuat tagihan baru diam-diam saat User menekan "Cek Status Pembayaran".
- **Setelah `lunas`, cek status tidak memanggil gateway lagi**: keadaan lokal sudah yang terbaru, sehingga menekan tombol berulang tidak memotong kuota dan tidak membuka peluang efek ganda. Sama halnya, `SinkronPembayaran` membaca ulang pesanan dan pembayaran di bawah `lockForUpdate` supaya tombol cek dan webhook yang datang bersamaan tidak memproses dua kali.
- **Webhook berada di luar grup `web`**: `routes/notifikasi-pembayaran.php` didaftarkan tanpa middleware `web`, jadi tidak ada sesi dan tidak ada token CSRF — Midtrans tidak punya keduanya. Keaslian diganti `signature_key = sha512(order_id + status_code + gross_amount + server_key)` yang dibandingkan dengan `hash_equals` (bukan `==`, agar waktu banding tidak membocorkan isi tanda tangan). Tanpa `server_key` terpasang, semua notifikasi ditolak.
- **Notifikasi ganda dijawab `200` tanpa efek**: `SinkronPembayaran::terapkan()` mengembalikan `diterapkan` selain status, sehingga pengiriman ulang dari Midtrans tidak menurunkan stok dua kali dan tidak mengirim email dua kali. Midtrans hanya berhenti mengulang bila menerima `2xx`, jadi permintaan ganda harus dijawab sukses, bukan `409`.
- **Kabar setiap perubahan status pembayaran lewat dua kanal**: `App\Services\Pembayaran\KabarPembayaran` menulis baris `notifications` (in-app) dan mengirim `PembayaranMail` (email) untuk tiga keadaan: `lunas` (FR-PAYM-01 #2), `gagal` (#3), dan `kedaluwarsa` (#4) — FR-ORDR-01 #3 mewajibkan kabar untuk setiap perubahan status pembayaran. `pending` tidak dikabarkan karena tidak mengubah apa pun. Kabar `gagal` menyebut batas pembayaran dalam WIB (NFR-LOC-01) dan menegaskan pesanan masih bisa dibayar dengan metode lain, bukan dibatalkan. Kabar untuk **perubahan status desain** sudah berjalan lewat `App\Services\Desain\KabarValidasiDesain` (FR-CDSN-05 #7: revisi berisi catatan + tautan editor), sedangkan kabar untuk **perubahan status pesanan oleh Admin** masih menunggu FR-ORDR-03/04.
- **Kabar Lunas mengikuti status pesanan**: FR-PAYM-01 #2 menetapkan efek Lunas adalah status Diproses. Bila notifikasi gateway baru sampai setelah scheduler membatalkan pesanan, pesanan tetap Dibatalkan (Lampiran B menyebutnya status akhir), jadi pesannya menyatakan pembayaran sudah diterima tetapi pesanan sudah dibatalkan — bukan klaim "sedang diproses" untuk pesanan yang tidak akan diproduksi. Pengembalian uangnya lewat refund FR-PAYM-04 setelah Admin memutuskan, bukan otomatis dari webhook.
- **Kegagalan SMTP tidak membatalkan status pembayaran**: pengiriman email dibungkus `try/catch` + `report()`. Status `lunas` dan pengurangan stok sudah sah dari gateway; menggagalkannya karena server email mati akan membuat Midtrans mengulang notifikasi yang sebenarnya sudah diproses.
- **`transaction_id` dipakai mencocokkan baris `payments`, dengan cadangan baris terbaru**: satu pesanan boleh punya beberapa percobaan bayar (#3), dan notifikasi Midtrans menyebut `transaction_id`. Bila belum ada yang cocok (notifikasi pertama untuk percobaan terbaru), baris terbaru yang dipakai; kolomnya unik sehingga percobaan lain tidak bisa saling menimpa.
- **Webhook dibatasi 60/menit**: cukup untuk percobaan bayar berulang dalam satu pesanan, tetapi tetap menahan kiriman bertubi-tubi ke URL yang terbuka tanpa login.
- **Scheduler memakai efek kedaluwarsa yang sama dengan `expire` gateway**: `SinkronPembayaran::kedaluwarsakan()` dan cabang `expire` sama-sama memanggil satu metode pembatalan, jadi tidak mungkin scheduler melepas reservasi sementara webhook tidak (atau sebaliknya). Bedanya hanya pemicu dan catatan riwayatnya.
- **Jadwal tiap menit, bukan tiap jam**: `kadaluwarsa_pada` berpresisi detik dan kolomnya berindeks, jadi pemeriksaan murah; menunda sampai satu jam berarti pesanan bisa dibayar beberapa saat setelah seharusnya batal. `withoutOverlapping()` mencegah dua eksekusi berjalan bersamaan.
- **Pemakaian voucher dihitung dari `orders`, bukan tabel pemakaian terpisah (FR-CKOT-02 #3-#5)**: satu-satunya jejak pemakaian adalah `orders.voucher_id`, sehingga kuota dan batas per User dibaca lewat `PemakaianVoucher`. Pesanan yang dibatalkan sebelum Lunas tidak dihitung lagi (voucher otomatis "kembali"), sedangkan pembatalan setelah Lunas tetap dihitung karena AC #4 hanya mengembalikan voucher untuk pembatalan sebelum pembayaran — keputusan yang sama dengan FR-ORDR-06.
- **Kabar pembatalan dikirim setelah transaksi commit**: bila email dikirim di dalam transaksi lalu transaksi gagal, User sudah menerima kabar untuk pembatalan yang tidak pernah terjadi. `KabarPembayaran` juga menangkap kegagalan SMTP, sehingga pesanan tetap batal meski server email mati.
- **Checkout belum membuat baris `payments`**: scheduler menandai `kedaluwarsa` pada baris yang ada, dan tetap membatalkan pesanan bila barisnya belum lahir. Karena itu pesanan yang belum pernah dibuka halaman pembayarannya tidak mungkin lolos dari pembatalan hanya karena tidak punya tagihan.
- **Berkas template dan berkas desain ikut dilepas saat barisnya hilang (FR-CDSN-01/#3/#4)**: `templates.product_id` dan `users` memakai CASCADE, sehingga baris bisa hilang tanpa melewati controller. `ProductController::hapus()` mengumpulkan `templates.file` sebelum produk dihapus, dan `Design::booted()` menghapus `preview_gambar` serta folder `desain/gambar/{id}` dan `desain/preview/{id}` pada event `deleting`. Tanpa itu, disk menyimpan berkas yang tidak lagi bisa diakses dari aplikasi.
- **Hapus varian tetap meng-cascade kartu stoknya (FR-PROD-01 #5)**: SRS hanya mensyaratkan "tidak memiliki pesanan aktif" dan kode juga menolak varian yang masih berstok, jadi hapus varian berstok 0 tetap diizinkan walaupun `stock_movements` lamanya ikut hilang. Konsekuensinya dicatat di sini, bukan ditutupi: kartu stok varian yang sudah dihapus tidak dapat ditampilkan lagi. Jejak pelaku aksi sensitif (penyesuaian stok, perubahan harga, persetujuan pembatalan) adalah urusan NFR-SEC-07 lewat `audit_logs`, bukan kolom baru di `stock_movements` — daftar kolom kartu stok di SRS tidak memuat pelaku.
- **Jejak audit ditulis satu pintu (NFR-SEC-07)**: `App\Services\Audit\JejakAudit` menulis `audit_logs` dengan bentuk `data_lama`/`data_baru` yang sama untuk semua aksi, sehingga riwayat tidak berbeda-beda bentuk per modul. Tiga aksi dicatat: `penyesuaian_stok` (opname) menyimpan stok fisik dan reservasi sebelum/sesudah; `perubahan_harga` (`products` dan `variants`) hanya ditulis bila angka harga benar-benar berubah, bukan setiap penyimpanan ulang; `persetujuan_pembatalan` dan `penolakan_pembatalan` menyimpan status permohonan, status pesanan, dan pilihan `stok_dikembalikan`. Penolakan ikut dicatat karena keputusan itu juga mengubah nasib pesanan User, walau NFR-SEC-07 hanya menyebut "persetujuan". Semua penulisan berada di dalam transaksi yang sama dengan perubahannya, jadi aksi yang gagal (mis. refund ditolak gateway) tidak meninggalkan jejak setengah jadi. `created_at` menjadi waktunya dan `user_id` pelakunya; tidak ada endpoint baca karena dokumen tidak memintanya - jejak dibaca langsung dari basis data saat audit.
- **Cadangan harian berupa dua berkas, bukan snapshot disk (NFR-AVL-01)**: dokumen hanya menyebut "dicadangkan setiap hari dengan retensi minimal 7 hari". Database dan berkas dipisah karena memulihkan salah satunya adalah keadaan yang sah — kode bisa di-deploy ulang, data pesanan tidak. Nama berkas memuat tanggal (`database-YYYY-MM-DD.sql.gz`, `berkas-YYYY-MM-DD.zip`) sehingga umurnya terbaca tanpa `mtime`, dan retensi menghapus hanya yang berpola nama itu.
- **Retensi 7 hari berarti hari ini + 6 hari sebelumnya**: "minimal 7 hari" dibaca sebagai tujuh titik pemulihan harian, bukan tujuh hari setelah hari terakhir. `--retensi` dan `BACKUP_RETENSI_HARI` mengubahnya tanpa mengubah kode.
- **Kata sandi database untuk `pg_dump` lewat `PGPASSWORD`, bukan argumen**: argumen perintah terlihat oleh pengguna lain di server yang sama lewat daftar proses; `pg_dump` membaca kata sandi dari variabel lingkungan.
- **Cadangan tidak memakai Job/queue**: `backup:harian` berjalan langsung di scheduler dengan `withoutOverlapping()`, karena queue belum dipakai dan cadangan yang menunggu worker sama saja dengan tidak terjadwal.
- **Route `/` jadi `HomeController` dan disk `local` tidak lagi `serve`**: `route:cache` menolak route berisi Closure, dan selama ini ada tiga — `/` milik kita, plus `GET/PUT storage/{path}` yang didaftarkan framework karena `filesystems.disks.local.serve = true`. Menyalakan `serve` lagi berarti `route:cache` mati dan `storage/app/private` punya pintu URL yang tidak dipakai aplikasi ini (unggahan ada di disk `public` + `storage:link`).
- **Proxy tepercaya: loopback otomatis, sisanya lewat `TRUSTED_PROXIES`, tidak pernah `*`**: ngrok/cloudflared/Nginx lokal menghubungi aplikasi dari `127.0.0.1`/`::1`, jadi tunnel langsung jalan tanpa konfigurasi. Percaya pada semua alamat akan membuat siapa pun yang bisa menghubungi server memalsukan `X-Forwarded-Proto`/`X-Forwarded-For` — termasuk membuat tautan verifikasi berisi `https://` palsu.

## Aturan proyek yang tidak boleh dilanggar

- Pembayaran **hanya lewat gateway**; tidak ada pembayaran manual maupun status "Menunggu Verifikasi".
- Tidak ada Super Admin dan tidak ada pengelolaan akun Admin di dalam aplikasi. Akun Admin dibuat saat penyiapan sistem.
- Dashboard hanya untuk Admin (Ecommerce/SCM); User tidak pernah melihat dashboard.
- Stok hanya per varian/SKU: `stok_fisik`, `stok_direservasi`, dan `Tersedia = Fisik − Direservasi` dihitung, bukan disimpan.
- Kategori memakai `restrict`; produk harus dipindahkan dulu sebelum kategori dihapus.
- Laporan keuangan adalah laporan, bukan tabel.
- Setiap tabel memiliki timestamp; nama kolom bisnis memakai Bahasa Indonesia.

## Alur kerja Git

- `main` selalu hijau dan **hanya menerima perubahan lewat pull request**. Tidak ada push langsung ke `main`.
- Setiap pekerjaan dikerjakan di **satu branch aktif** bernama `<tipe>/<ringkasan>`, lalu di-push dan diajukan sebagai PR ke `main`.
- `<tipe>` mengikuti tipe Conventional Commits: `feat`, `fix`, `refactor`, `perf`, `docs`, `chore`, `test`. Contoh: `feat/kelola-produk`, `fix/relasi-order-alamat`, `refactor/struktur-produk`, `docs/alur-git`, `test/pesan-validasi`. Ringkasan ditulis huruf kecil dengan tanda hubung.
- Nama branch tidak memakai awalan modul (`produk/...`, `profil/...`). Tipe pekerjaan lebih informatif dan konsisten dengan pesan commit; modulnya sudah terlihat dari scope commit, misalnya `feat(produk): ...`.
- PR hanya di-merge setelah CI (`Pint + PHPUnit`) hijau, memakai **Create a merge commit** supaya batas pekerjaan tetap terlihat.
- Branch **langsung dihapus setelah PR di-merge**: klik *Delete branch* di GitHub, lalu di lokal `git branch -d <branch>` dan `git fetch --prune`. Riwayat tetap utuh di `main` lewat merge commit.
- Jangan membuka branch baru untuk setiap langkah kecil di dalam satu pekerjaan yang sama; satu pekerjaan = satu branch sampai PR-nya di-merge.
- Commit memakai Conventional Commits dan menyebut kode FR, misalnya `feat(auth): login ... (FR-AUTH-01, FR-AUTH-03)`.
- Rilis ditandai tag annotated: `v0.1.0` (skema), `v0.2.0` (auth inti), `v0.3.0` (reset password + role).
- `.env` dan `vendor/` tidak pernah di-commit.
- Setiap push dijalankan Pint + PHPUnit lewat GitHub Actions; `main` tidak boleh merah.

## Dokumen acuan

SRS v1.5 dan User Story v1.1.4 adalah satu-satunya sumber kebenaran untuk tabel, kolom, status, dan aturan bisnis. Dokumen tersebut tidak disertakan di repositori ini (folder `.opencode` diabaikan Git). Salinan Markdown untuk agen tersimpan di `.opencode/skills/nichibag-docs/references/`; salinan `srs.md` sudah dibangun ulang dari SRS v1.5 (03 Desember 2026) dan memuat Bab 5 Skenario Use Case, Tabel 4 Alur Utama, serta tabel NFR-SAF-01–08.
