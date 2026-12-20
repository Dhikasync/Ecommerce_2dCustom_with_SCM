# DESIGN-SYSTEM — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/03-ui-design/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** `Design-System-Quiet-Surprise.md` (28 Okt 2026) — migrasi penuh, bukan tulis ulang. `PROJECT-CONTEXT.md` §9, `DESIGN-REFERENCE.md` v1.2, `TRACEABILITY-MATRIX.md`.

**Yang berubah dari Quiet Surprise asli (keputusan 8 Des 2026):**
1. Font body **DM Sans diganti Plus Jakarta Sans**. Heading tetap Fraunces, aksen gift-tag tetap Caveat.
2. Palet Crimson `#B91C1C` dari draft Figma Make **tidak dipakai**. Palet yang dipakai tetap Quiet Surprise Maroon.
3. Ditambahkan: loading skeleton, placeholder abu-abu untuk gambar hilang, dan animasi Motion (motion.dev) dengan prinsip interaktif yang hidup — lihat §7 dan §8.
4. Ikon memakai **Lucide** (lucide.dev) — keputusan 8 Des 2026, lihat §13. Semua ikon di UI adalah ikon Lucide, bukan emoji, bukan ikon gambar sendiri, dan bukan ikon dari library lain.
5. Selain perubahan di atas, token, motif, komponen, dan pola halaman di bawah ini sama dengan Quiet Surprise asli. Kalau ada yang berbeda, dokumen ini yang menang untuk folder `nichibag-documentation/`, dan Quiet Surprise asli tetap disimpan sebagai sumber awal.

---

## 1. Mood dan prinsip

**Mood: Quiet Surprise** — butik hadiah yang elegan, hangat, dan romantis, tidak pernah kekanak-kanakan. Perasaan membuka hadiah: pita, segel lilin, hang tag, tissue paper.

**Prinsip, berurutan:**
1. **Produk adalah hero, bukan chrome.** Foto produk asli mengisi bagian atas setiap kartu dan hero. Jangan pernah memakai kotak abu-abu atau ilustrasi stok sebagai pengganti foto produk yang seharusnya ada. Pengecualian satu-satunya adalah gambar hilang / rusak — lihat §7.2.
2. **Hangat lewat menahan diri.** Maroon membawa aksi, blush membawa kelembutan, gold hanya garis tipis. Kalau gold atau pink mulai berteriak, itu sudah terlalu banyak.
3. **Butik, bukan tiruan marketplace.** Bukan grid padat ala Shopee / Tokopedia. Whitespace yang lega, tipografi besar, dan tempo yang tenang adalah bagian dari brand. Layar yang terasa penuh sudah gagal, walaupun menampilkan lebih banyak produk.
4. **Custom terasa spesial, bukan rumit.** Perjalanan custom mendapat wax seal, catatan gift-tag, dan progress pita, tapi langkahnya sendiri tetap sederhana dan berlabel jelas.
5. **Ramah, tidak pernah imut.** Ilustrasi untuk empty state lembut dan seperti hadiah, bukan kartun. Caveat adalah bisikan gift-tag, bukan headline.
6. **Interaktif dan hidup, tapi tetap tenang.** Setiap elemen interaktif langsung merespons — hover, tekan, fokus, perubahan status — dengan Motion 200–400 ms. Hidup berarti responsif, bukan ramai. Lihat §8.

**Aturan keseimbangan warna:** 60% ivory / putih, 30% maroon + blush, 10% gold / rose.

---

## 2. Token warna

Token di bawah ini adalah satu-satunya warna untuk UI. Jangan mengarang hex baru untuk satu layar. Kalau butuh warna baru, tambahkan dulu di sini.

| Token | HEX | Pakai untuk |
|---|---|---|
| Primary Maroon | `#7B1C2E` | Tombol utama, link, active state, aksen heading, focus ring |
| Maroon Hover | `#94283D` | Hover tombol utama dan link |
| Deep Maroon | `#3B0A16` | Sidebar admin, footer, announcement bar, permukaan gelap |
| Dusty Rose | `#C77D8A` | Aksen lembut, badge sekunder, dekorasi. Jangan untuk teks kecil. |
| Blush | `#F7E3E5` | Latar section, selected state, kartu lembut |
| Blush Light | `#FCF1F2` | Hover, header tabel, section sangat lembut, shimmer skeleton |
| Background Ivory | `#FFF9F5` | Latar halaman |
| Surface White | `#FFFFFF` | Kartu, modal, input, tabel |
| Border | `#EADFDB` | Border kartu, input, divider, placeholder abu-abu untuk gambar hilang |
| Accent Champagne Gold | `#C8A36A` | Dekorasi saja: ribbon, hairline, foil, seal. Jangan untuk teks. |
| Text | `#4A2F35` | Heading dan body |
| Muted Text | `#8A7075` | Teks sekunder, caption, placeholder (dengan label, bukan pengganti label) |
| Success Sage | `#5F8A6E` | Status sukses, selalu dengan ikon + label |
| Warning Amber | `#C98A1B` | Status peringatan, selalu dengan ikon + label |
| Danger Crimson | `#B42318` | Status bahaya / error, selalu dengan ikon + label |
| Info Dusty Blue | `#5B7FA3` | Status info, selalu dengan ikon + label |

**Aturan status, selalu:** status tidak pernah warna saja. Setiap chip status, toast, dan banner memasangkan warna semantik dengan ikon dan label tertulis, misal ikon cek sage + `Berhasil`, ikon jam amber + `Menunggu`, ikon peringatan crimson + `Gagal`.

**Aturan kontras, WCAG AA:** Maroon `#7B1C2E` di atas Ivory `#FFF9F5` dan Putih lolos AA untuk teks normal, jadi aman untuk tombol, link, dan heading. Dusty Rose `#C77D8A` dan Gold `#C8A36A` **tidak** lolos AA untuk teks kecil di atas putih, karena itu keduanya dekorasi saja, bukan teks. Muted Text `#8A7075` hanya untuk teks sekunder, bukan untuk label aksi utama atau harga.

---

## 3. Tipografi

| Peran | Font | Bobot | Ukuran / Line height | Pakai untuk |
|---|---|---|---|---|
| H1 | Fraunces, SOFT axis 100 | 500–600 | 56 / 64 | Hero halaman, satu per layar |
| H2 | Fraunces, SOFT axis 100 | 500–600 | 40 / 48 | Heading section |
| H3 | Fraunces, SOFT axis 100 | 500–600 | 28 / 36 | Heading grup kartu, judul modal |
| Body | Plus Jakarta Sans | 400, 500 untuk penekanan | 16 / 26 | Paragraf, deskripsi produk, label form |
| Small | Plus Jakarta Sans | 400 | 14 / 20 | Teks sekunder, sel tabel, helper text |
| Caption | Plus Jakarta Sans | 400 | 12 / 16 | Caption, timestamp, catatan legal |
| Gift-tag accent | Caveat | 400 | 22–28 px | Catatan gaya gift-tag saja, maks 1–2 per layar |

**Aturan:**
- Heading selalu Fraunces SOFT, bukan sans geometris yang keras. Kelembutan itulah yang membuat butik terasa romantis, bukan korporat.
- Body dan semua UI (tombol, input, tabel, chip) adalah Plus Jakarta Sans, supaya terbaca di 14–16 px.
- Caveat hanya untuk catatan gift-tag, misal baris tulisan tangan di produk custom atau ucapan terima kasih. Jangan untuk heading, tombol, harga, atau pesan error. Maks 1–2 catatan Caveat per layar, atau layar berubah kekanak-kanakan.
- Harga adalah Plus Jakarta Sans semibold, bukan Caveat, bukan gold.

Font dimuat dari Google Fonts: Fraunces dengan SOFT axis 100, Plus Jakarta Sans, dan Caveat. Kalau font gagal dimuat, fallback ke serif untuk heading dan sans-serif untuk body, jangan ke font dekoratif lain.

---

## 4. Layout, spacing, dan responsivitas

### 4.1 Prinsip layout
- **Editorial, bukan padat.** Satu hero, satu aksi yang jelas, lalu grid yang tenang. Etalase butik menunjukkan sedikit hal yang indah dengan baik, bukan lima puluh hal sekaligus.
- **Image-first, di mana-mana.** Foto produk memimpin. Teks mendukung foto, bukan menggantikannya.
- **Satu aksi utama per layar.** Di kartu produk itu `Tambah ke Keranjang` atau `Kustomisasi Desain`. Di checkout itu `Bayar`. Aksi sekunder adalah ghost atau tombol teks, bukan tombol maroon kedua.
- **Header dan footer konsisten.** Header yang sama di semua halaman storefront, supaya User selalu tahu di mana search, akun, dan keranjang berada. Footer Deep Maroon, dengan info toko, bantuan, dan kebijakan, bukan dinding link.
- **Admin polos dan fungsional dengan sengaja.** Layar admin bukan gaya boutique. Tokennya sama, tapi sidebar gelap, kartu putih, dan tabel padat, karena admin sedang bekerja, bukan berbelanja.

### 4.2 Grid, breakpoint, dan spacing
- **Grid desktop:** 12 kolom, lebar konten maks 1280 px, di tengah, gutter 24 px, margin samping 32 px.
- **Tablet:** 8 kolom, gutter 20 px, margin samping 24 px.
- **Mobile:** 4 kolom, gutter 16 px, margin samping 16 px.
- **Breakpoint:** Mobile < 768 px, Tablet 768–1023 px, Desktop ≥ 1024 px.
- **Skala spacing (basis 8 pt, dengan 4 untuk detail rapat):** 4, 8, 12, 16, 24, 32, 48, 64, 96 px. Section ke section 64–96 px desktop, 48 px mobile. Kartu ke kartu 24 px desktop, 16 px mobile. Jangan mengarang jarak 10 px atau 18 px untuk satu layar; pilih langkah skala terdekat.
- **Ritme vertikal:** H1 ke body 16 px, H2 ke konten di bawahnya 24 px, field form ke field berikutnya 16 px, section form ke section berikutnya 32 px.

### 4.3 Header, footer, dan page chrome

**Header storefront (semua halaman pelanggan, sama di semua halaman):**
- Announcement bar atas, Deep Maroon `#3B0A16`, teks putih Plus Jakarta Sans 12–14 px, satu pesan singkat, misal `Gratis ongkir untuk pembelian pertama`. Tidak ada carousel pengumuman yang berputar.
- Header utama, tinggi 72 px, latar Ivory `#FFF9F5`, dengan hairline Champagne Gold 1 px di bawah. Kiri: wordmark Nichibag.id Fraunces 28 px, Maroon. Tengah: navigasi (Beranda, Katalog, Kustom, Tentang, Bantuan). Kanan: search, akun, keranjang dengan badge jumlah maroon. Search adalah input pill, bukan bar penuh, supaya header tetap tenang.
- Header mobile: 64 px, wordmark kiri, ikon search, keranjang, dan hamburger kanan. Navigasi masuk ke drawer, bukan baris tab kedua.
- Header sticky saat scroll untuk halaman storefront, supaya keranjang dan search tidak hilang di halaman katalog yang panjang. Announcement bar ikut scroll ke atas; hanya header utama yang sticky.

**Footer storefront:** Latar Deep Maroon, teks putih dan Blush, empat kolom desktop (brand + cerita singkat, Belanja, Bantuan, Kontak), satu kolom bertumpuk di mobile, dengan mark pembayaran dan pengiriman dalam satu baris yang tenang, bukan dinding logo.

**Chrome admin:** Sidebar 240 px gelap, Deep Maroon `#3B0A16`, dengan label role, item navigasi, highlight item aktif Maroon Hover, dan Keluar di bawah. Area konten latar Ivory, kartu putih, dan frame admin 1680 px dalam istilah Figma (1440 px konten + 240 px sidebar).

### 4.4 Shape system

| Shape | Radius / Bentuk | Pakai untuk |
|---|---|---|
| Small | 8 px | Chip, badge kecil, thumbnail |
| Input | 12 px | Input, select, search, quantity stepper |
| Card | 20 px | Kartu produk, kartu ringkasan, modal, panel |
| Large section | 24 px | Frame gambar hero, banner besar, frame canvas editor |
| Pill | 999 px | Tombol utama dan sekunder, filter pill, chip status, search |
| Arch | 200 px atas, 20 px bawah | Frame gambar hero saja, maksimal satu per layar |
| Hang tag | Poligon tag, lubang + detail tali | Label harga di kartu produk |
| Scalloped / ticket edge | Tepi scalloped SVG | Kartu ringkasan, kartu voucher, ringkasan pesanan |
| Wax seal | Lingkaran bergerigi, Maroon dengan inisial atau ikon gold | Badge `Custom` di produk custom |

**Aturan:**
- **Tombol pill, kartu persegi lembut.** Kontras itu, aksi pill di atas kartu lembut, adalah ciri khas butik. Jangan memakai sudut tajam 0 px di sisi pelanggan, dan jangan memakai lingkaran penuh untuk gambar produk.
- **Frame arch dipakai sekali, di hero, dan tidak di tempat lain.** Arch di setiap gambar akan membuat romantis menjadi repetitif. Gambar hero berada dalam frame arch dengan hairline gold offset di belakangnya, seperti jendela butik yang dibingkai.
- **Label harga hang-tag:** di kartu produk, harga berada dalam bentuk hang-tag yang overlap kanan bawah foto, latar putih, teks harga Maroon, dengan detail lubang kecil. Tidak boleh menutupi produknya; overlap ke tepi foto maks 12 px.
- **Tepi scalloped / tiket:** hanya di kartu ringkasan dan kartu voucher, di mana metafora tiket masuk akal. Jangan di kartu produk atau kartu form.
- **Elevation:** shadow lembut dan hangat saja. Kartu: `0 4px 24px rgba(59, 10, 22, 0.06)`. Hover kartu: `0 8px 32px rgba(59, 10, 22, 0.10)`, naik 4 px. Jangan shadow hitam yang keras, jangan shadow di section ivory yang datar.
- **Border:** 1 px `#EADFDB` di kartu putih. Hairline gold 1 px `#C8A36A` hanya untuk divider dan border bawah header; untuk frame dekoratif offset, gold dengan opacity 40% sudah cukup.

### 4.5 Pola halaman

- **Home:** Hero split, 55% teks kiri (H1, satu baris pendukung, dua aksi: `Belanja Sekarang`, `Buat Desain Kustom`), 45% foto produk kanan dalam frame arch. Di bawah: divider pita gold, baris kategori (4 kategori, kartu gambar, radius 20 px), grid `Terlaris` (4 kolom desktop, 2 mobile, kartu image-first), banner custom Blush (teks kiri, badge wax-seal, aksi `Mulai Kustomisasi`), strip testimoni yang tenang (3 kartu, tanpa dinding bintang), lalu footer. Maksimal satu catatan Caveat, di banner custom.
- **Katalog:** Desktop: sidebar filter kiri 280 px (kategori, harga, jadi / custom, urutkan), grid produk kanan 3 kolom. Mobile: tanpa sidebar, satu pill `Filter` membuka bottom sheet dengan filter yang sama. Toolbar di atas grid: jumlah hasil (`Menampilkan 24 produk`), select urutkan, dan catatan tampilan. Kartu image-first, foto mengisi atas kartu, badge di foto, nama, rating, harga di hang-tag, dan CTA di bawah.
- **Detail Produk:** Dua kolom desktop, galeri kiri (60%, sticky, foto utama + thumbnail di bawah), info kanan (40%, sticky). Urutan info: breadcrumb, H2 nama produk, rating + jumlah ulasan, harga hang-tag + baris MOQ, swatch varian, quantity stepper dengan peringatan MOQ, CTA utama, `Kustomisasi` sekunder untuk produk custom, lalu deskripsi, detail, dan tab pengiriman di bawah fold. Mobile: galeri di atas, info di bawah, CTA bar sticky di bawah, tinggi 64 px, dengan harga + tombol utama.
- **Keranjang dan Checkout:** Dua kolom desktop, konten kiri (65%), ringkasan kanan (35%, sticky, tepi scalloped / tiket, kartu putih). Langkah ditampilkan dengan stepper **2 langkah** (`Keranjang → Data & Pengiriman`) dengan garis progress pita gold; pembayaran pop-up Midtrans dan status `Selesai` tidak dijadikan langkah. Mobile: ringkasan jadi kartu atas, konten di bawah, CTA sticky di bawah.
- **Status Pesanan dan Pembayaran:** Timeline status vertikal, dengan ikon + label + tanggal di setiap langkah, tidak pernah warna saja. Layar pembayaran menampilkan timer hitung mundur dengan jelas (batas bayar 24 jam), jumlah di kartu ringkasan, dan aksi gateway sebagai satu tombol utama. Tidak ada UI transfer manual di sistem ini.
- **Editor 2D:** Desktop: panel tool kiri 280 px (tools, teks, unggah gambar, template, lapisan), canvas tengah di latar Blush Light `#FCF1F2`, panel properti kanan untuk elemen yang dipilih (posisi, ukuran, warna, font), dengan Preview sebagai aksi utama di atas panel kanan. Tambah ke Keranjang hanya lewat Preview. Mobile: canvas di atas, tools di bottom sheet. Frame canvas radius 24 px, putih, dengan shadow lembut.
- **Auth:** Login / register User gaya storefront: split hero dengan foto produk besar, benefit, dan trust strip, dengan kartu form di kanan. Login Admin polos dan fungsional: topbar gelap, kartu di tengah, tanpa hero. Keduanya tidak pernah digabung jadi satu login generik.
- **Halaman Admin:** Sidebar + konten, tabel dengan header Blush Light `#FCF1F2` dan teks Maroon, baris putih, aksi utama maroon, dan chip status dengan ikon + label. Dashboard hanya untuk admin, tidak pernah untuk User.

### 4.6 Yang sengaja ditolak

- Grid marketplace padat (Shopee-style, 5–6 kolom, kartu kecil, badge sale merah di mana-mana). Ditolak: terasa murah dan penuh, melawan mood Quiet Surprise.
- Logo di tengah dengan navigasi di bawah di semua halaman. Ditolak untuk header, dipertahankan hanya sebagai perasaan di hero.
- Sudut tajam, shadow hitam, dan warna sale neon. Ditolak: terasa teknologi atau diskon, bukan butik hadiah.
- Teks gold, tombol gold, atau blok latar gold. Ditolak: gold gagal kontras AA untuk teks dan sebagai blok terasa mencolok.
- Pink overload (semua halaman blush, tombol pink, header pink). Ditolak: romantis berubah kekanak-kanakan.
- Ilustrasi kartun di semua empty state. Ditolak: satu ilustrasi hadiah yang lembut per empty state sudah cukup.

---

## 5. Motif khas

Pakai dengan menahan diri. Satu motif per bagian layar, tidak pernah semua motif di satu layar.

| Motif | Di mana | Aturan menahan diri |
|---|---|---|
| Garis pita gold | Divider section, progress stepper | Garis gold 1 px, dengan simpul pita atau segel kecil hanya di langkah aktif. |
| Wax-seal badge | Produk `Custom`, banner custom, persetujuan desain | Segel Maroon, inisial atau ikon gold, satu per kartu, tidak pernah di produk jadi. |
| Hang-tag label harga | Kartu produk | Kanan bawah foto, overlap maks 12 px, putih, harga Maroon. |
| Tepi scalloped / tiket | Kartu ringkasan, kartu voucher | Hanya di mana metafora tiket / struk masuk akal. |
| Tekstur tissue paper | Latar hero, layar terima kasih | Pola blush sangat ringan dengan opacity rendah, tidak pernah di atas teks. |

---

## 6. Komponen

Semua komponen memakai Plus Jakarta Sans untuk teks UI, target sentuh minimal 44 px, focus ring Maroon yang terlihat, dan label di setiap input. Status selalu: Default, Hover, Focus, Active / Pressed, Disabled, Error (kalau berlaku). Tombol nonaktif tidak pernah maroon; latar Border `#EADFDB` dengan Muted Text.

| Komponen | Varian dan status | Aturan dan catatan |
|---|---|---|
| Buttons | Primary (Maroon, teks putih, pill), Secondary (putih, border Maroon, teks Maroon, pill), Ghost (transparan, teks Maroon), Destructive (Crimson, teks putih, pill). Hover: Primary → Maroon Hover. Focus: ring Maroon 2 px + offset 2 px. | Satu tombol utama per layar. Tinggi minimal 44 px, padding horizontal 24 px. Label adalah kata kerja Bahasa Indonesia, misal `Tambah ke Keranjang`, `Bayar Sekarang`, jangan `OK` saja untuk aksi utama. |
| Inputs, selects, search | Text input, textarea, select, search pill, dengan label di atas, helper text di bawah, error text Crimson dengan ikon di bawah. Search dengan autocomplete lokasi untuk alamat / kota. | Tinggi 48 px, radius 12 px, Border `#EADFDB`, focus border Maroon + ring Maroon. Placeholder tidak pernah menggantikan label. Autocomplete lokasi menampilkan saran saat mengetik, dengan status loading, dan status kosong `tidak ditemukan`. |
| Quantity stepper | Minus, angka, plus, dengan peringatan MOQ. | Tinggi stepper 44 px, radius 12 px. Kalau jumlah di bawah MOQ, tampilkan peringatan Amber dengan ikon + label, misal `Minimal pembelian 100 pcs untuk produk ini`, dan nonaktifkan CTA utama sampai MOQ terpenuhi. MOQ juga ditampilkan di baris harga, misal `Mulai Rp 15.000 · MOQ 100 pcs`. |
| Variant swatches | Swatch warna, pill ukuran / material, thumbnail gambar untuk varian. | Swatch minimal 44 px target sentuh, status dipilih adalah ring Maroon 2 px + ikon cek, varian stok habis dicoret dengan Muted Text dan tidak bisa dipilih. Mengubah varian memperbarui harga, stok, dan foto tanpa reload halaman. |
| Product card, ready-made | Foto atas (image-first), badge di foto, nama, rating, harga hang-tag, CTA di bawah. | Foto mengisi atas kartu, desktop 190 px dari kartu 280 px, mobile 150 px dari kartu 260 px. Badge di foto untuk `Baru`, `Terlaris`, atau diskon, Dusty Rose atau Maroon, tidak pernah teks gold. CTA `Tambah ke Keranjang`. |
| Product card, custom | Sama seperti ready-made, plus wax-seal badge `Custom`, dan opsi catatan Caveat. | CTA `Kustomisasi Desain`, bukan `Tambah ke Keranjang`, karena produk custom harus lewat editor dan Preview dulu. Wax seal kiri atas foto. Harga menampilkan `Mulai Rp …` karena harga final tergantung desain / varian. |
| Badges dan status chips | Badge produk, chip status pesanan, chip status pembayaran. | Pill, teks caption 12 px atau small 14 px, ikon + label selalu untuk status. Status pesanan memakai definisi sistem, status pembayaran memakai status gateway saja, tidak pernah `Menunggu Verifikasi` untuk pembayaran manual yang tidak ada. |
| Toasts | Success (Sage), Warning (Amber), Error (Crimson), Info (Dusty Blue). | Kanan atas desktop, atas tengah full-width dengan margin di mobile, hilang otomatis 4 detik, dengan tombol tutup, ikon + pesan Bahasa Indonesia, dan tautan aksi hanya kalau pengguna bisa undo atau melihat hasilnya. |
| Modals | Konfirmasi, form, preview, image viewer. | Di tengah, radius 20 px, putih, lebar maks 560 px untuk form, 720 px untuk preview, backdrop Deep Maroon 40% opacity. Fokus terjebak di dalam modal, Escape menutupnya, tombol tutup selalu terlihat. |
| Empty states | Keranjang kosong, pencarian tanpa hasil, daftar pesanan kosong. | Ilustrasi hadiah lembut dengan gaya garis maroon / rose / gold, H3 Fraunces, satu baris pendukung Plus Jakarta Sans, dan satu aksi utama, misal `Jelajahi Katalog`. Jangan tabel kosong tanpa pesan, jangan `Tidak ada data` saja. |
| Skeleton loaders | Skeleton kartu produk, skeleton tabel, skeleton detail. | Shimmer Blush Light `#FCF1F2` ke Border `#EADFDB`, bentuk sama seperti konten asli (blok gambar di atas untuk kartu, garis di bawah), bukan spinner generik untuk daftar produk. Lihat §7.1. |
| Stepper | Stepper checkout, stepper lacak pesanan, stepper validasi custom. | Garis progress pita gold, langkah selesai terisi Maroon, langkah saat ini outline Maroon, langkah berikutnya Border, dengan ikon + label di setiap langkah, tidak pernah warna saja. |
| Tabs | Tab detail produk, tab section admin, tab profil. | Gaya underline, underline Maroon untuk tab aktif, Muted Text untuk nonaktif, tinggi sentuh 44 px, konten di bawah tanpa reload halaman kalau memungkinkan. |
| Table | Tabel admin, riwayat pesanan, tabel stok, tabel laporan. | Header Blush Light `#FCF1F2` dengan teks Maroon, baris putih, divider baris Border `#EADFDB`, hover baris Blush Light, header yang bisa diurutkan dengan ikon sort yang terlihat, dan baris empty state kalau tidak ada data. |
| Pagination | Halaman bernomor, prev / next, pilih ukuran halaman di tabel admin. | Tombol pill, Maroon terisi untuk halaman saat ini, Border untuk lainnya, target 44 px, label `Sebelumnya` / `Selanjutnya` Bahasa Indonesia, bukan ikon saja. |
| Voucher card | Kartu daftar voucher, input voucher + pakai, chip voucher yang dipakai. | Tepi scalloped / tiket, latar Blush, kode Maroon Plus Jakarta Sans semibold, diskon dan kedaluwarsa terlihat jelas, aksi `Salin` dan `Pakai`, dan status dipakai dengan ikon cek Sage + label. Voucher adalah OPSIONAL, jadi kartu harus menangani status tanpa voucher dengan baik. |
| Countdown timer | Timer batas bayar, timer batas revisi. | Angka besar Plus Jakarta Sans semibold, teks Maroon, dengan ikon jam dan label, misal `Sisa waktu pembayaran: 23:12:45`. Di bawah 1 jam, timer berubah Amber dengan ikon peringatan; saat kedaluwarsa, menjadi status error Crimson dengan ikon + label, bukan nol diam-diam. |
| Missing image placeholder | Blok abu-abu untuk gambar yang tidak ada. | Latar Border `#EADFDB`, ukuran dan rasio aspek sama seperti area gambarnya, radius sama seperti gambar aslinya. Tidak ada elemen `<img>`, tidak ada ikon gambar rusak, tidak ada ilustrasi stok. Lihat §7.2. |

**Keterlacakan komponen ke sistem:** quantity stepper dan MOQ terkait aturan produk / varian dan keranjang; autocomplete lokasi terkait aturan alamat dan pengiriman; countdown terkait batas bayar 24 jam dan putaran revisi 3 hari; voucher card terkait aturan voucher OPSIONAL; badge dan chip status terkait definisi status pesanan, pembayaran, dan desain. Tidak ada komponen di sini yang memperkenalkan aturan baru yang belum ada di SRS; komponen yang butuh aturan baru harus ditambahkan ke SRS dulu.

---

## 7. Loading dan gambar hilang

Keputusan ANDHIKA 8 Des 2026. Berlaku untuk semua layar storefront dan admin.

### 7.1 Loading memakai skeleton, bukan spinner generik

- Saat konten belum termuat, tampilkan skeleton loader yang bentuknya sama persis dengan konten aslinya, bukan spinner di tengah layar.
- Kartu produk: blok gambar di atas, lalu garis-garis untuk nama, harga, dan CTA di bawahnya, dengan radius dan ukuran yang sama seperti kartu aslinya.
- Detail produk: skeleton galeri di kiri dan skeleton info di kanan.
- Tabel admin: skeleton baris dengan kolom yang sama seperti tabel aslinya.
- Detail pesanan dan preview desain: skeleton dengan frame yang sama seperti konten aslinya.
- Shimmer skeleton: Blush Light `#FCF1F2` ke Border `#EADFDB`, memakai CSS, bukan Motion.
- Skeleton menempati ruang yang sama dengan konten aslinya, supaya tidak ada layout shift saat konten asli muncul. Setelah konten termuat, skeleton diganti konten asli dengan fade Motion 200 ms, tanpa animasi harga atau hitung mundur.
- Jangan memakai spinner generik untuk daftar produk, tabel, atau detail. Spinner hanya boleh untuk aksi singkat yang tidak punya bentuk konten, misal tombol yang sedang memproses, dan itu pun dengan label yang jelas.

### 7.2 Gambar tidak ada memakai placeholder abu-abu, tanpa gambar

- Kalau foto produk, thumbnail, atau gambar desain tidak ada / gagal dimuat / belum diunggah: tampilkan blok abu-abu polos dengan ukuran dan rasio aspek yang sama seperti area gambarnya, dan radius yang sama seperti gambar aslinya.
- Warna placeholder: Border `#EADFDB`.
- Tidak ada gambar di dalam placeholder: tidak ada elemen `<img>`, tidak ada ikon gambar rusak, tidak ada ilustrasi stok, dan tidak ada foto pengganti.
- Untuk aksesibilitas, beri `alt` / `aria-label` yang menjelaskan bahwa gambar tidak tersedia, misal `Gambar produk tidak tersedia`.
- Placeholder ini bukan pengganti foto produk. Kalau foto produk seharusnya ada tapi belum diunggah Admin, itu tetap masalah data yang harus diperbaiki di S-ADM-E-02, bukan ditutupi dengan ilustrasi.

---

## 8. Motion dan interaktif yang hidup — Motion (motion.dev)

Keputusan ANDHIKA 8 Des 2026: intinya biar interaktif lebih hidup. Semua animasi di bawah ini diimplementasikan dengan Motion (motion.dev), bukan CSS animation buatan sendiri per layar dan bukan Framer Motion React. Blade adalah server-rendered, jadi yang dipakai adalah build vanilla JS Motion (`animate`, `inView`, dan sejenisnya), bukan komponen React.

**Prinsip hidup:** Hidup berarti responsif, bukan ramai. Setiap elemen interaktif langsung merespons dalam 200 ms. Satu klik = satu perubahan yang jelas. Jangan menumpuk hover + scale + shadow + warna sekaligus.

**Durasi dan easing:** 200–400 ms, ease-out, untuk semua animasi di bawah ini.

| Animasi | Kapan | Detail |
|---|---|---|
| Pita terbuka | Desain disetujui | Garis pita beranimasi terbuka 300 ms, lalu konfirmasi persetujuan muncul. |
| Confetti lembut | Pembayaran sukses | Potongan kecil maroon, rose, dan gold, jatuh sekali, 400 ms, tidak pernah berulang, tidak pernah di layar error. |
| Lid-lift hover | Kartu produk di-hover (desktop) | Kartu naik 4 px dan shadow menebal 200 ms. Di sentuh, tekan skala 0.98 selama 200 ms. |
| Transisi halaman dan modal | Halaman / modal dibuka / ditutup | Fade + naik 8 px, 200 ms. Tanpa slide dari samping, tanpa bounce. |
| Skeleton → konten | Konten termuat | Fade 200 ms dari skeleton ke konten asli. |
| Tombol utama | Hover / tekan / diproses | Hover: warna ke Maroon Hover, naik 1 px. Tekan: skala 0.98. Diproses: tombol nonaktif dengan label `Memproses…`, bukan diam. |
| Filter pill / tab | Dipilih | Pill aktif berubah ke Maroon dengan teks putih, perpindahan dengan fade / layout animation Motion, bukan lompat mendadak. |
| Variant swatch | Dipilih | Ring Maroon 2 px + ikon cek muncul, harga dan stok diperbarui dengan fade 200 ms. |
| Quantity stepper | Tekan + / − | Angka berubah dengan fade kecil, dan kalau mencapai MOQ, tampilkan peringatan Amber dengan ikon. |
| Input / select | Fokus / error | Border Maroon + focus ring Maroon 2 px. Error muncul di bawah field dengan fade. |
| Toast | Aksi berhasil / gagal | Masuk dengan fade + naik 8 px, hilang otomatis 4 detik. |
| Notifikasi baru | Ada notifikasi baru | Ikon berdenyut sekali dengan halus dan jumlah belum dibaca diperbarui, bukan berkedip terus. |
| Keranjang ditambah | Item ditambah ke keranjang | Ikon keranjang di header memberi umpan balik skala kecil 200 ms dan jumlah diperbarui, plus toast `Ditambahkan ke Keranjang` dengan tautan `Lihat Keranjang`. |
| Editor 2D | Elemen dipilih / dipindah / dirotasi | Elemen yang dipilih menampilkan handle yang jelas, canvas diperbarui dalam 500 ms (NFR-PRF-02, usulan awal). |
| Stepper checkout | Pindah langkah | Garis pita gold bergerak ke langkah berikutnya, langkah selesai terisi Maroon. |
| Timeline pesanan | Status berubah | Langkah baru terisi dengan fade, tanggal dan jam WIB muncul. |

**Yang dilarang, walaupun tujuannya biar hidup:**
- Animasi berulang / looping (confetti berulang, badge berkedip terus, banner bergerak terus).
- Bounce, slide dari samping, dan gerakan yang berlebihan.
- Animasi di admin yang sama ramainya dengan storefront. Admin tetap minimal: fade dan hover lift yang halus saja. Tanpa confetti, tanpa pita terbuka.
- Jangan pernah menganimasikan harga, hitung mundur, atau error.
- **Reduced motion:** kalau pengguna memilih reduced motion (`prefers-reduced-motion`), semua animasi Motion dimatikan. Semua di atas menjadi perubahan status instan atau fade sederhana, confetti mati, dan pita terbuka menjadi perubahan status instan.

---

## 9. Aksesibilitas

- **Kontras WCAG AA** untuk semua teks, seperti di §2. Gold dan Dusty Rose tidak pernah untuk teks kecil.
- **Focus ring yang terlihat:** ring Maroon `#7B1C2E` 2 px, dengan offset 2 px, di semua elemen interaktif: tombol, link, input, tab, pagination, swatch, tombol stepper. Jangan menghapus focus ring demi estetika.
- **Target sentuh minimal:** 44 × 44 px untuk semua tombol, link, chip, swatch, kontrol stepper, tab, dan tombol pagination, di mobile dan desktop.
- **Label di semua input:** setiap input, select, textarea, dan search punya label yang terlihat di atasnya, bukan hanya placeholder. Pesan error berwarna Crimson, dengan ikon, dan ditautkan ke field-nya.
- **Status tidak pernah warna saja:** ikon + label, di mana-mana.
- **Motion:** hormati reduced motion, seperti di §8.
- **Bahasa dan urutan baca:** copy UI Bahasa Indonesia, urutan tab yang logis (header → konten utama → footer), heading berurutan (satu H1, lalu H2, lalu H3), dan alt text di setiap foto produk yang mendeskripsikan produknya, bukan `image` atau nama file.

---

## 10. Bahasa dan nada

- **Semua copy UI Bahasa Indonesia.** Mata uang Rupiah, format `Rp 15.000`, dengan titik sebagai pemisah ribuan, tanpa desimal untuk harga produk, dan `Mulai Rp …` untuk produk custom yang harganya tergantung varian / desain.
- **Nada: ramah dan hangat, seperti asisten butik, bukan notifikasi marketplace.** Contoh: `Hadiah spesialmu hampir siap!`, `Desainmu sudah disetujui, yuk lanjut ke pembayaran.`, `Yay, pesananmu berhasil dibuat!` Tetap hangat, tapi instruksi tetap jelas dan singkat. Pesan error ramah dan bisa ditindaklanjuti, misal `Ups, jumlahnya belum mencapai MOQ. Tambah jadi 100 pcs yuk.` bukan kode saja.
- **Formal vs ramah:** pakai nada `kamu` yang ramah untuk copy pelanggan, seperti contoh di atas, dan bahasa fungsional yang polos untuk copy admin, misal `Validasi desain`, `Input resi`, tanpa kehangatan boutique, karena admin sedang bekerja.
- **Tanggal dan waktu:** format Indonesia, WIB, misal `28 Oktober 2026, 15:52 WIB`. Tenggat selalu ditampilkan dengan hitung mundur dan tanggal / jam biasa, supaya pengguna yang melewatkan hitung mundur tetap tahu tenggatnya.

---

## 11. Token implementasi — CSS variables

Framework-agnostic. Framework CSS di Blade (Tailwind, Bootstrap, atau custom CSS) masih terbuka, tapi token di bawah ini bekerja dengan semuanya, karena token adalah CSS variables dulu. Jangan hardcode hex di Blade view; pakai variabel.

```css
:root {
  --color-maroon: #7B1C2E;
  --color-maroon-hover: #94283D;
  --color-maroon-deep: #3B0A16;
  --color-rose: #C77D8A;
  --color-blush: #F7E3E5;
  --color-blush-light: #FCF1F2;
  --color-ivory: #FFF9F5;
  --color-white: #FFFFFF;
  --color-border: #EADFDB;
  --color-gold: #C8A36A;
  --color-text: #4A2F35;
  --color-text-muted: #8A7075;
  --color-success: #5F8A6E;
  --color-warning: #C98A1B;
  --color-danger: #B42318;
  --color-info: #5B7FA3;

  --font-heading: "Fraunces", serif; /* SOFT axis 100 */
  --font-body: "Plus Jakarta Sans", sans-serif;
  --font-accent: "Caveat", cursive;

  --radius-sm: 8px;
  --radius-input: 12px;
  --radius-card: 20px;
  --radius-lg: 24px;
  --radius-pill: 999px;

  --shadow-card: 0 4px 24px rgba(59, 10, 22, 0.06);
  --shadow-card-hover: 0 8px 32px rgba(59, 10, 22, 0.10);
}
```

---

## 12. Cara memakai sistem ini, dan apa selanjutnya

1. **Figma:** terapkan token ini ke frame yang sudah ada (HF1–HF12), mulai dari storefront (katalog, detail, keranjang / checkout, editor), lalu admin. Jangan menggambar ulang frame dari awal; warnai ulang dan ubah bentuknya ke sistem ini, dengan konten dan urutan yang sama.
2. **Blade:** implementasikan token di atas sebagai CSS variables dulu, lalu komponen header, kartu produk, dan tombol, lalu pola halaman di §4.5, sesuai urutan bangun di `PROJECT-CONTEXT.md` §8.
3. **Saat brand final diputuskan:** ganti `[NamaBrand]` dengan nama final, dan ganti wordmark dengan logo final, di Figma dan Blade, dalam satu pass. Jangan mengubah token warna di saat itu kecuali keputusan logo secara eksplisit mengubahnya; logo dan token warna adalah keputusan yang terpisah.
4. **Kalau butuh komponen atau warna baru:** tambahkan dulu ke dokumen ini, dengan token, varian, dan aturannya, lalu pakai di Figma dan Blade. Komponen yang hanya ada di Figma atau hanya di code, dan tidak ada di sini, adalah drift yang akan sulit diperbaiki nanti.
5. **Motion:** pasang Motion (motion.dev) vanilla JS sekali di layout utama, lalu pakai untuk animasi di §8. Jangan memasang library animasi lain per halaman.
6. **Lucide:** pasang Lucide sekali di layout utama, lalu pakai nama ikon dari §13 di semua komponen. Jangan memasang library ikon lain per halaman.

---

## 13. Ikon — Lucide

Keputusan ANDHIKA 8 Des 2026: ikon dicari di Lucide.

**Sumber:** [Lucide](https://lucide.dev/icons/) — 1.500+ ikon, outline 24×24, stroke 2 px, lisensi ISC (open source). Nama ikon di dokumen ini memakai nama kanonis Lucide saat ini (kebab-case), dicek ke lucide.dev 8 Des 2026. Nama lama yang sudah diganti Lucide tidak dipakai: `house` bukan `home`, `circle-check` bukan `check-circle`, `triangle-alert` bukan `alert-triangle`, `circle-alert` bukan `alert-circle`, `circle-x` bukan `x-circle`, `pencil` bukan `edit`.

**Aturan pakai:**
- Satu library ikon saja: Lucide. Jangan campur dengan emoji, ikon gambar sendiri, atau library lain.
- Ikon adalah outline, stroke 2 px, warna mengikuti `currentColor` (token warna teks / aksi di sekitarnya). Jangan memakai ikon solid / filled, dan jangan mewarnai ikon dengan warna di luar token §2.
- Ukuran: 16 px untuk ikon di dalam tombol / chip / teks kecil, 20 px untuk ikon navigasi dan aksi di tabel, 24 px untuk ikon di empty state dan header section. Jangan memakai ukuran lain untuk satu layar; pilih langkah terdekat.
- Ikon tidak pernah berdiri sendiri tanpa makna yang jelas. Tombol ikon-saja (misal tutup, hapus, menu) wajib punya `aria-label` Bahasa Indonesia, misal `Tutup`, `Hapus item`, `Buka menu`.
- Status selalu ikon + label, bukan ikon saja — lihat §2.
- Jangan memakai ikon sebagai pengganti kata untuk aksi utama. Tombol utama selalu punya label teks; ikon di tombol utama sifatnya pendukung, di kiri label.
- Di Figma, pakai komponen ikon Lucide (plugin Lucide untuk Figma, atau SVG dari lucide.dev), bukan menggambar ulang ikon yang mirip.
- Di Blade, pakai Lucide vanilla JS sekali di layout utama (`lucide.createIcons()` dengan `<i data-lucide="nama-ikon">`), atau inline SVG dari Lucide. Jangan mengunduh SVG per halaman dengan nama yang berbeda-beda.

**Pemetaan ikon — satu makna, satu ikon.** Kalau butuh ikon yang belum ada di tabel ini, cari dulu di lucide.dev, lalu tambahkan ke tabel ini sebelum dipakai.

| Kebutuhan | Ikon Lucide | Pakai di |
|---|---|---|
| Beranda | `house` | Navigasi header, breadcrumb |
| Katalog / toko | `store` | Navigasi, kartu kategori |
| Cari | `search` | Search header, search tabel admin |
| Keranjang | `shopping-cart` | Header, tombol keranjang, empty state keranjang |
| Tas belanja / pesanan | `shopping-bag` | Pesanan Saya, detail pesanan |
| Akun / pengguna | `user` | Header akun, profil |
| Pengguna (jamak) | `users` | Admin, daftar pengguna (kalau ada) |
| Notifikasi | `bell` | Header, pusat notifikasi |
| Menu | `menu` | Hamburger mobile |
| Tutup | `x` | Tutup modal, tutup drawer, hapus filter |
| Berhasil | `circle-check` | Toast sukses, chip sukses, langkah selesai |
| Peringatan | `triangle-alert` | Toast peringatan, chip peringatan, MOQ, timer < 1 jam |
| Error | `circle-alert` | Toast error, chip error, field error |
| Info | `info` | Toast info, helper text, chip info |
| Tambah | `plus` | Tambah item, tambah alamat, tambah produk |
| Kurang | `minus` | Quantity stepper |
| Hapus | `trash-2` | Hapus item keranjang, hapus alamat |
| Ubah | `pencil` | Ubah produk, ubah alamat, ubah desain |
| Lihat | `eye` | Lihat detail, lihat password |
| Sembunyikan | `eye-off` | Sembunyikan password |
| Simpan | `save` | Simpan draft, simpan form |
| Unduh | `download` | Unduh Work Order, unduh PDF laporan |
| Unggah | `upload` | Unggah gambar desain, unggah foto produk |
| Cetak | `printer` | Cetak Work Order (kalau ada) |
| Filter | `funnel` | Filter katalog, filter tabel admin |
| Urutkan | `arrow-down-up` | Urutkan tabel / katalog |
| Chevron | `chevron-down`, `chevron-right`, `chevron-left`, `chevron-up` | Dropdown, accordion, pagination, breadcrumb |
| Panah | `arrow-right`, `arrow-left` | Lanjut, kembali, CTA sekunder |
| Jam / waktu | `clock` | Timer batas bayar, timer revisi, SLA |
| Kalender | `calendar` | Filter tanggal laporan, tenggat |
| Lokasi | `map-pin` | Alamat, lokasi toko, autocomplete lokasi |
| Telepon | `phone` | Kontak, nomor telepon |
| Email | `mail` | Kontak, verifikasi email |
| Kunci / keamanan | `lock` | Login, password, halaman terkunci |
| Keluar | `log-out` | Keluar (logout) |
| Masuk | `log-in` | Masuk (login) |
| Pengaturan | `settings` | Pengaturan (kalau ada) |
| Dashboard | `layout-dashboard` | Dashboard admin |
| Produk / paket | `package` | Produk, stok, PO |
| Kotak / gudang | `box`, `boxes` | Stok gudang, kartu stok |
| Truk / pengiriman | `truck` | Kurir, pengiriman, lacak resi |
| Kartu / pembayaran | `credit-card` | Pembayaran, riwayat pembayaran |
| Dompet | `wallet` | Pembayaran, saldo (kalau ada) |
| Uang | `banknote`, `circle-dollar-sign` | Laporan keuangan, harga |
| Tag / label | `tag` | Kategori, voucher, label harga |
| Diskon / voucher | `percent` | Voucher, diskon |
| Hadiah | `gift` | Produk custom, banner custom, empty state |
| Gambar | `image` | Galeri produk, unggah gambar, placeholder |
| File / dokumen | `file-text` | Work Order, laporan, dokumen |
| Salin | `copy` | Salin kode voucher, salin resi |
| Bagikan | `share-2` | Bagikan produk (kalau ada) |
| Tautan luar | `external-link` | Tautan WhatsApp manual, tautan lacak kurir |
| Kirim | `send` | Kirim pesan, kirim PO via WhatsApp |
| Pesan | `message-circle` | Catatan revisi, komunikasi distributor |
| Refresh | `refresh-cw` | Cek status pembayaran, muat ulang data |
| Riwayat | `history` | Riwayat pesanan, riwayat validasi, kartu stok |
| Printer / cetak | `printer` | Work Order |
| Checklist | `list-checks` | Checklist validasi, daftar tugas |
| Bintang | `star` | Rating produk |
| Hati | `heart` | Favorit (kalau ada — bukan FR, jangan diutamakan) |
| Lebih banyak | `ellipsis-vertical` | Menu aksi di tabel admin |
| Lapisan | `layers` | Lapisan di editor 2D |
| Teks | `type` | Tambah teks di editor 2D |
| Palet | `palette` | Warna di editor 2D |

**Yang dilarang:** emoji sebagai ikon (misal 🛒, ✅, ⚠️), ikon custom yang digambar sendiri untuk aksi yang sudah ada di Lucide, dan ikon dari library lain untuk satu layar yang sama.
