# INTERACTION-GUIDELINES — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/03-ui-design/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** `DESIGN-REFERENCE.md` v1.2 §4.1 (interaktif yang hidup), `DESIGN-SYSTEM.md` §8 (Motion), `COMPONENT-SPECIFICATION.md` (CMP-01–CMP-22), `SCREEN-SPECIFICATION.md`, `USER-FLOW.md`.

**Inti dokumen ini, keputusan ANDHIKA 8 Des 2026:** biar interaktif lebih hidup. Hidup berarti responsif, bukan ramai. Setiap elemen interaktif langsung merespons — hover, tekan, fokus, perubahan status — dalam 200 ms. Satu klik = satu perubahan yang jelas.

**Library animasi:** Motion (motion.dev), build vanilla JS untuk Blade, bukan Framer Motion React. Jangan memasang library animasi lain per halaman. Loading skeleton memakai CSS shimmer, bukan Motion — lihat `DESIGN-SYSTEM.md` §7.1.

---

## 1. Prinsip interaksi

1. **Respons instan dulu, animasi kedua.** Pengguna harus tahu kliknya diterima dalam 200 ms — lewat perubahan warna, skala, atau label `Memproses…`. Animasi yang cantik tapi lambat adalah kegagalan.
2. **Satu gerakan per aksi.** Jangan menumpuk hover + scale + shadow + warna sekaligus. Pilih satu perubahan yang paling jelas untuk aksi itu.
3. **Gerakan mengikuti makna.** Naik = terpilih / aktif, fade = muncul / hilang, pita terbuka = persetujuan, confetti sekali = sukses besar. Gerakan yang tidak punya makna adalah hiasan yang mengganggu.
4. **Tenang di admin, hidup di storefront.** Admin memakai fade dan hover lift yang halus saja. Tanpa confetti, tanpa pita terbuka. Admin sedang bekerja, bukan berbelanja.
5. **Jangan pernah menganimasikan harga, hitung mundur, atau error.** Angka harga berubah dengan fade kecil saja, hitung mundur hanya angkanya yang berubah, error muncul dengan fade tanpa goyangan.
6. **Semua yang bisa diklik harus terlihat bisa diklik.** Hover mengubah warna / bayangan, kursor pointer, dan focus ring Maroon yang terlihat. Elemen yang terlihat seperti tombol tapi tidak bisa diklik adalah bug.
7. **Jangan ada aksi tanpa umpan balik.** Setiap klik, kirim form, simpan, hapus, dan ubah status harus menghasilkan umpan balik yang terlihat: toast, perubahan status, atau perpindahan halaman. Aksi yang diam setelah diklik membuat pengguna mengklik dua kali.

---

## 2. Token Motion

| Token | Nilai | Pakai untuk |
|---|---|---|
| Durasi cepat | 200 ms | Hover, tekan, fade kecil, perubahan angka, skeleton → konten |
| Durasi standar | 300 ms | Pita terbuka, modal, toast, perpindahan tab, perubahan varian |
| Durasi lambat | 400 ms | Confetti sekali, transisi halaman, animasi sukses besar |
| Easing | ease-out | Semua animasi di dokumen ini |
| Jarak naik (lift) | 4 px kartu, 1 px tombol, 8 px modal / toast | Hover kartu, hover tombol, masuk modal / toast |
| Skala tekan | 0.98 | Tombol, kartu, swatch saat ditekan |
| Opacity | 0 → 1 | Fade masuk / keluar |

**Aturan durasi:** jangan memakai durasi di luar 200–400 ms untuk satu layar, kecuali ada alasan yang ditulis di dokumen ini. Animasi 100 ms terasa kasar, animasi 600 ms terasa lambat.

**Reduced motion:** kalau pengguna memilih reduced motion (`prefers-reduced-motion`), semua animasi Motion dimatikan. Semua di atas menjadi perubahan status instan atau fade sederhana, confetti mati, pita terbuka menjadi perubahan status instan. Lihat §9.

---

## 3. Micro-interactions — per elemen

Tabel ini adalah rujukan utama saat menggambar di Figma dan saat slicing ke Blade. Kalau satu elemen tidak ada di tabel ini, cari yang paling mirip, jangan mengarang gerakan baru.

| Elemen | Trigger | Respons | Durasi | Catatan |
|---|---|---|---|---|
| Tombol Primary | Hover (desktop) | Warna ke Maroon Hover `#94283D`, naik 1 px | 200 ms | Kursor pointer |
| Tombol Primary | Tekan | Skala 0.98 | 200 ms | — |
| Tombol Primary | Diproses | Nonaktif, label `Memproses…` + ikon `loader-circle` berputar | — | Bukan diam tanpa label |
| Tombol Secondary / Ghost | Hover | Border / teks Maroon menebal, latar Blush Light | 200 ms | — |
| Tombol Destructive | Hover | Warna Crimson menebal sedikit | 200 ms | Jangan memakai animasi yang berbeda dari Primary |
| Kartu produk | Hover (desktop) | Naik 4 px, shadow menebal (lid-lift) | 200 ms | Di sentuh, tekan skala 0.98 |
| Kartu produk | Tambah ke keranjang | Ikon keranjang di header memberi umpan balik skala kecil + jumlah diperbarui + toast `Ditambahkan ke Keranjang` dengan tautan `Lihat Keranjang` | 200 ms | Jangan memakai confetti untuk tambah keranjang |
| Filter pill / tab | Dipilih | Pill aktif berubah ke Maroon dengan teks putih, perpindahan dengan fade / layout animation Motion | 200 ms | Bukan lompat mendadak |
| Variant swatch | Dipilih | Ring Maroon 2 px + ikon `check` muncul, harga dan stok diperbarui dengan fade | 200 ms | — |
| Quantity stepper | Tekan + / − | Angka berubah dengan fade kecil; kalau mencapai MOQ, tampilkan peringatan Amber dengan ikon `triangle-alert` | 200 ms | Tombol minus nonaktif di MOQ, plus nonaktif di stok Tersedia |
| Input / select | Fokus | Border Maroon + focus ring Maroon 2 px | 200 ms | — |
| Input / select | Error | Border Crimson, pesan error muncul di bawah field dengan fade | 200 ms | Tanpa goyangan (shake) |
| Search | Mengetik | Saran muncul dengan fade, hasil difilter tanpa reload | 200 ms | Debounce, jangan mencari di setiap ketik tanpa jeda |
| Modal | Dibuka | Fade + naik 8 px | 200 ms | Backdrop fade |
| Modal | Ditutup | Fade + turun 8 px | 200 ms | Fokus kembali ke elemen yang membukanya |
| Toast | Muncul | Fade + naik 8 px | 200 ms | Hilang otomatis 4 detik |
| Toast | Ditutup manual | Fade keluar | 200 ms | Tombol tutup `x` selalu terlihat |
| Notifikasi baru | Ada notifikasi baru | Ikon `bell` berdenyut sekali dengan halus, jumlah belum dibaca diperbarui | 200 ms | Bukan berkedip terus |
| Stepper checkout | Pindah langkah | Garis pita gold bergerak ke langkah berikutnya, langkah selesai terisi Maroon | 300 ms | — |
| Timeline pesanan | Status berubah | Langkah baru terisi dengan fade, tanggal dan jam WIB muncul | 200 ms | — |
| Skeleton → konten | Konten termuat | Fade dari skeleton ke konten asli | 200 ms | Skeleton memakai CSS shimmer, bukan Motion |
| Editor — elemen dipilih | Klik elemen | Handle yang jelas muncul, panel properti kanan diperbarui | 200 ms | — |
| Editor — drag / resize / rotate | Drag | Elemen mengikuti pointer, canvas diperbarui dalam 500 ms (NFR-PRF-02, usulan awal) | — | Elemen keluar area cetak kembali ke posisi valid terakhir + peringatan |
| Editor — simpan draft | Simpan | Toast sukses `Desainmu sudah disimpan sebagai draft.` | 200 ms | — |
| Desain disetujui | Admin menyetujui | Garis pita beranimasi terbuka, lalu konfirmasi persetujuan muncul | 300 ms | Hanya di storefront / layar validasi, bukan di admin yang lain |
| Pembayaran sukses | Lunas | Confetti lembut sekali (maroon, rose, gold, jatuh sekali), lalu halaman sukses muncul | 400 ms | Tidak pernah berulang, tidak pernah di layar error |
| Pagination | Pindah halaman | Konten lama fade keluar, skeleton sebentar, konten baru fade masuk | 200 ms | — |
| Tabel — urutkan | Klik header | Ikon sort berubah (`arrow-down-up` → `chevron-up` / `chevron-down`), baris diperbarui dengan fade | 200 ms | — |
| Accordion / detail | Dibuka | Konten mengembang dengan fade + tinggi yang halus | 200 ms | Jangan memakai slide dari samping |
| Drawer mobile | Dibuka | Drawer masuk dari kiri / kanan dengan fade + geser 8 px | 200 ms | Bukan slide penuh dari samping layar |
| Bottom sheet mobile | Dibuka | Naik dari bawah dengan fade | 200 ms | — |

---

## 4. Transisi halaman

- **Storefront:** halaman baru masuk dengan fade + naik 8 px, 200 ms. Tanpa slide dari samping, tanpa bounce.
- **Admin:** halaman baru masuk dengan fade saja, 200 ms. Tanpa naik, tanpa confetti.
- **Kembali:** transisi yang sama seperti maju, bukan arah yang berlawanan. Jangan membuat transisi maju dan mundur yang berbeda-beda per halaman.
- **Scroll:** setelah pindah halaman, scroll ke atas halaman baru, kecuali kembali ke halaman sebelumnya (misal kembali dari Detail ke Katalog — kembali ke posisi scroll sebelumnya kalau memungkinkan).
- **Skeleton saat pindah halaman:** saat konten halaman baru belum termuat, tampilkan skeleton dengan bentuk yang sama seperti kontennya, bukan halaman kosong atau spinner.

---

## 5. Loading, skeleton, dan umpan balik proses

1. **Skeleton dulu, spinner terakhir.** Daftar produk, tabel, detail, dan preview memakai skeleton CMP-11. Spinner hanya untuk aksi singkat yang tidak punya bentuk konten (misal tombol yang sedang memproses), dan itu pun dengan label `Memproses…`.
2. **Skeleton menempati ruang yang sama** dengan konten aslinya, supaya tidak ada layout shift. Setelah konten termuat, skeleton diganti konten asli dengan fade Motion 200 ms.
3. **Tombol yang sedang memproses** nonaktif dengan label `Memproses…` + ikon `loader-circle`. Jangan membiarkan tombol tetap bisa diklik dua kali saat memproses — itu membuat pesanan / PO ganda.
4. **Pencarian dan filter** menampilkan skeleton baris / kartu saat memuat hasil baru, bukan hasil lama yang diam tanpa penjelasan.
5. **Unggah gambar** menampilkan progress yang jelas (persentase atau bar), bukan spinner tanpa penjelasan. Setelah selesai, tampilkan thumbnail + toast sukses.
6. **Preview desain** menampilkan skeleton dengan frame yang sama saat merender (target 5 detik, NFR-PRF-03 usulan awal). Kalau gagal, error jelas, bukan skeleton yang diam selamanya.

---

## 6. Umpan balik sukses, peringatan, dan error

| Jenis | Tampilan | Ikon Lucide | Contoh pesan |
|---|---|---|---|
| Sukses | Toast Sage + ikon + pesan | `circle-check` | `Desainmu sudah disimpan sebagai draft.`, `Pesananmu berhasil dibuat!` |
| Peringatan | Toast / banner Amber + ikon + pesan | `triangle-alert` | `Minimal pembelian 100 pcs untuk produk ini.`, `Sisa waktu pembayaran kurang dari 1 jam.` |
| Error field | Border Crimson + pesan di bawah field | `circle-alert` | `Email sudah digunakan.`, `Jumlah di bawah MOQ.` |
| Error halaman | Banner Crimson + ikon + pesan + aksi | `circle-alert` | `Produk tidak ditemukan.` + tombol `Kembali ke Katalog` |
| Info | Toast / helper Info + ikon | `info` | `Desainmu sedang divalidasi Admin, estimasi 2 hari kerja.` |

**Aturan:**
- Pesan error ramah dan bisa ditindaklanjuti, bukan kode saja. Contoh yang benar: `Ups, jumlahnya belum mencapai MOQ. Tambah jadi 100 pcs yuk.` Contoh yang salah: `Error 400`.
- Pesan sukses tidak boleh menutupi tombol utama. Toast di kanan atas desktop, atas tengah mobile.
- Error tidak pernah dianimasikan dengan goyangan (shake), bounce, atau warna berkedip.
- Setelah error diperbaiki, pesan error hilang dengan fade 200 ms, field kembali ke status normal.

---

## 7. Interaksi editor 2D — detail

Editor adalah interaksi yang paling kompleks di sistem ini. Aturan di bawah ini melengkapi CMP-22 dan S-CDSN-01.

1. **Pilih elemen:** klik elemen di canvas → handle muncul, panel properti kanan diperbarui, panel lapisan menandai elemen yang dipilih. Klik area kosong → pilihan dibatalkan, panel properti kembali ke info canvas.
2. **Drag:** elemen mengikuti pointer dengan halus, tanpa jeda yang terasa. Canvas diperbarui dalam 500 ms (NFR-PRF-02, usulan awal).
3. **Resize / rotate:** handle di sudut dan di atas elemen. Saat resize / rotate, ukuran dan sudut tampil di panel properti secara langsung.
4. **Keluar area cetak:** elemen yang keluar area cetak saat drag / resize / rotate kembali ke posisi valid terakhir dengan peringatan (toast, ikon `triangle-alert`). Jangan membiarkan elemen tetap di luar area cetak.
5. **Lapisan:** drag di panel lapisan untuk mengubah urutan, dengan umpan balik visual (garis tempat elemen akan jatuh). Tombol mata `eye` / `eye-off` untuk sembunyikan / tampilkan elemen.
6. **Undo / redo (kalau ada):** tombol undo (`undo-2`) dan redo (`redo-2`) di toolbar, dengan shortcut keyboard Ctrl+Z / Ctrl+Shift+Z. Kalau undo / redo belum dibangun, jangan menampilkan tombol yang tidak berfungsi.
7. **Zoom:** tombol zoom in / out (ikon `zoom-in` / `zoom-out`) dan slider zoom, dengan persentase yang terlihat. Zoom tidak mengubah ukuran desain, hanya tampilan.
8. **Simpan draft:** tombol Simpan sebagai Draft kapan saja, dengan toast sukses. Draft tersimpan otomatis? SRS tidak menyebut autosave — jangan mengarang autosave tanpa keputusan. Simpan manual yang jelas adalah yang dipetakan.
9. **Keyboard di editor:** panah untuk geser elemen 1 px (Shift+panah 10 px), Delete untuk hapus elemen yang dipilih, Ctrl+Z undo, Ctrl+S simpan draft (dengan cegah perilaku default browser).

---

## 8. Interaksi sentuh (mobile) dan gestur

1. **Target sentuh minimal 44 × 44 px** untuk semua tombol, link, chip, swatch, kontrol stepper, tab, dan pagination.
2. **Tekan, bukan hover.** Di sentuh tidak ada hover — respons utama adalah tekan skala 0.98 selama 200 ms. Jangan menyembunyikan aksi penting di balik hover di mobile.
3. **Swipe:** swipe horizontal untuk galeri produk (geser foto), swipe untuk menutup bottom sheet (geser ke bawah). Jangan memakai swipe untuk aksi destruktif (hapus, batalkan) — aksi itu harus lewat tombol + konfirmasi.
4. **Pull-to-refresh:** jangan memakai pull-to-refresh di katalog atau tabel admin tanpa keputusan. Tombol refresh (`refresh-cw`) yang jelas lebih aman.
5. **CTA sticky di bawah** (Detail Produk, Keranjang, Checkout) tinggi 64 px, dengan harga + tombol utama, supaya pengguna tidak harus scroll ke atas untuk checkout.
6. **Bottom sheet:** filter katalog dan tools editor di mobile memakai bottom sheet, dibuka dengan naik dari bawah + fade 200 ms, ditutup dengan geser ke bawah atau tombol tutup.

---

## 9. Keyboard dan aksesibilitas interaksi

1. **Urutan tab yang logis:** header → konten utama → footer. Di modal, fokus terjebak di dalam modal, Escape menutupnya, fokus kembali ke elemen yang membukanya.
2. **Focus ring Maroon 2 px + offset 2 px** di semua elemen interaktif. Jangan menghapus focus ring demi estetika.
3. **Shortcut yang dipakai di sistem ini:**
   - `Escape` — tutup modal / drawer / bottom sheet.
   - `Enter` — aktifkan tombol / tautan yang difokuskan.
   - `Space` — aktifkan tombol / checkbox yang difokuskan.
   - `Ctrl+Z` / `Ctrl+Shift+Z` — undo / redo di editor (kalau dibangun).
   - `Ctrl+S` — simpan draft di editor (kalau dibangun, dengan cegah default browser).
   - Panah — geser elemen di editor, navigasi galeri.
   - Jangan mengarang shortcut lain tanpa ditulis di dokumen ini.
4. **Ikon-saja harus punya `aria-label`** Bahasa Indonesia, misal `Tutup`, `Hapus item`, `Buka menu`.
5. **Status tidak pernah warna saja:** ikon + label, di mana-mana, termasuk saat status berubah dengan animasi.
6. **Reduced motion (`prefers-reduced-motion`):** semua animasi Motion dimatikan. Semua di atas menjadi perubahan status instan atau fade sederhana, confetti mati, pita terbuka menjadi perubahan status instan, skeleton shimmer dimatikan (skeleton tetap tampil sebagai blok statis). Jangan mengabaikan preferensi ini — ini bagian dari aksesibilitas, bukan opsional.

---

## 10. Yang dilarang — walaupun tujuannya biar hidup

- Animasi berulang / looping (confetti berulang, badge berkedip terus, banner bergerak terus).
- Bounce, slide dari samping, dan gerakan yang berlebihan.
- Animasi di admin yang sama ramainya dengan storefront. Admin tetap minimal: fade dan hover lift yang halus saja. Tanpa confetti, tanpa pita terbuka.
- Jangan pernah menganimasikan harga, hitung mundur, atau error (dengan goyangan / bounce / angka berjalan).
- Jangan memakai animasi untuk menyembunyikan loading yang lama. Kalau konten lama dimuat, tampilkan skeleton yang jujur, bukan animasi yang menutupi.
- Jangan memakai suara, getar, atau haptik tanpa keputusan tertulis — dokumen ini tidak memetakan suara / haptik.
- Jangan memakai parallax, animasi scroll yang berat, atau animasi yang dipicu scroll di setiap section — halaman katalog yang panjang harus tetap cepat (NFR-PRF-01, usulan awal: load lengkap 3 detik di 4G).

---

## 11. Implementasi Motion di Blade — catatan

**Pemasangan (sekali, di layout utama):**
- Pasang Motion (motion.dev) vanilla JS sekali di layout utama, bukan per halaman.
- Pasang Lucide sekali di layout utama, bukan per halaman.
- Jangan memasang library animasi atau ikon lain per halaman.

**Pola yang dipakai (vanilla JS Motion):**
- `animate()` untuk animasi satu elemen (misal tombol tekan, toast masuk).
- `inView()` untuk animasi saat elemen masuk viewport (misal kartu produk di katalog — fade + naik 8 px sekali, bukan setiap scroll).
- Layout animation Motion untuk perpindahan pill / tab yang aktif.
- Semua animasi memakai token di §2 (200–400 ms, ease-out). Jangan hardcode durasi lain di Blade view; pakai token.

**Contoh pola (bukan kode final — cek ke dokumentasi Motion saat implementasi):**
```js
// Toast masuk: fade + naik 8 px, 200 ms
animate(toastEl, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, ease: "easeOut" });

// Kartu produk masuk viewport: fade + naik 8 px sekali
inView(cardEl, () => {
  animate(cardEl, { opacity: [0, 1], y: [8, 0] }, { duration: 0.2, ease: "easeOut" });
}, { once: true });
```

**Cek sebelum menyebut selesai:**
1. Semua animasi di §3 ada di Blade dan memakai durasi / easing di §2.
2. Reduced motion dimatikan dengan benar — cek dengan pengaturan reduced motion di browser / OS.
3. Tidak ada animasi di harga, hitung mundur, atau error.
4. Tidak ada animasi looping yang tertinggal.
5. Tombol yang sedang memproses tidak bisa diklik dua kali.

---

## 12. Keterlacakan — interaksi → Komponen → Screen

| Interaksi | Komponen | Screen |
|---|---|---|
| Tombol hover / tekan / diproses | CMP-01 | Semua |
| Input fokus / error | CMP-02 | S-AUTH-01, S-PROF-01, S-CKOT-01, semua form admin |
| Stepper + MOQ | CMP-03 | S-KTLG-02, S-CART-01 |
| Swatch dipilih | CMP-04 | S-KTLG-02, S-CDSN-01 |
| Kartu lid-lift + tambah keranjang | CMP-05, CMP-06 | S-KTLG-01 |
| Chip status berubah | CMP-07 | S-ORDR-01, S-ADM-E-03, S-ADM-E-04, S-ADM-S-02, S-ADM-S-03 |
| Toast masuk / hilang | CMP-08 | Semua |
| Modal buka / tutup | CMP-09 | Semua |
| Skeleton → konten | CMP-11 | S-KTLG-01, S-KTLG-02, S-ORDR-01, semua tabel admin |
| Stepper checkout / timeline | CMP-12 | S-CKOT-01, S-ORDR-01, S-ADM-E-03 |
| Tab pindah | CMP-13 | S-KTLG-02, S-PROF-01 |
| Tabel urutkan / pagination | CMP-14, CMP-15 | Semua tabel admin, S-KTLG-01 |
| Countdown mendesak / kedaluwarsa | CMP-17 | S-ORDR-01, S-CDSN-01 |
| Editor drag / resize / rotate / lapisan | CMP-22 | S-CDSN-01, S-CDSN-02 |
| Pita terbuka (disetujui) | — | S-ADM-E-03, S-ORDR-01 |
| Confetti sekali (bayar sukses) | — | S-ORDR-01 |
