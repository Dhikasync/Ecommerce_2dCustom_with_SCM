# DESIGN-REFERENCE — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/02-ux-research/`
**Versi:** 1.2 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Perubahan 1.1 (8 Des 2026, keputusan ANDHIKA):** Loading memakai skeleton, gambar yang tidak ada memakai placeholder abu-abu tanpa gambar, dan animasi memakai Motion (motion.dev). Lihat §4 untuk Motion dan §5 untuk skeleton / placeholder. Keputusan ini juga akan dibawa ke `03-ui-design/DESIGN-SYSTEM.md`, `COMPONENT-SPECIFICATION.md`, dan `INTERACTION-GUIDELINES.md`.
**Perubahan 1.2 (8 Des 2026, keputusan ANDHIKA):** Intinya biar interaktif lebih hidup. Lihat §1 prinsip 6 dan §4.1: setiap elemen interaktif harus langsung merespons — hover, tekan, fokus, dan perubahan status — dengan Motion, tapi tetap tenang dan tidak berisik.
**Sumber:** `Design-System-Quiet-Surprise.md` (28 Okt 2026) Bagian 1 Mood dan Prinsip, Bagian 4 Layout dan Shape, Bagian 4.6 Yang Sengaja Ditolak, Bagian 5 Motif dan Motion, `UX-RESEARCH.md`, dan `PROJECT-CONTEXT.md`.

**Catatan:** Dokumen ini bukan daftar link ke website lain. Tidak ada benchmark kompetitor formal di SRS, dan tidak ada URL referensi yang diverifikasi di dokumen thesis. Yang didokumentasikan di sini adalah **arah visual yang sudah diputuskan** — mood, pola layout, dan apa yang ditolak — supaya Figma Make dan OpenCode tidak mengarang arah baru setiap kali membuat layar.

Kalau nanti ada referensi visual spesifik (misal screenshot toko atau link website), tambahkan sebagai lampiran dengan tanggal dan sumbernya, jangan menimpa dokumen ini dengan klaim referensi yang tidak pernah dicek.

---

## 1. Arah visual yang sudah diputuskan: Quiet Surprise

**Mood:** Quiet Surprise — butik hadiah yang elegan, hangat, dan romantis, tidak pernah kekanak-kanakan. Perasaan membuka hadiah: pita, segel lilin, hang tag, tissue paper.

**Prinsip, berurutan:**
1. **Produk adalah hero, bukan chrome.** Foto produk asli mengisi bagian atas setiap kartu dan hero. Jangan pernah memakai kotak abu-abu atau ilustrasi stok sebagai pengganti foto produk yang seharusnya ada. Pengecualian satu-satunya adalah keadaan gambar hilang / rusak, lihat §5: saat itu tampilkan placeholder abu-abu tanpa gambar, bukan ilustrasi pengganti.
2. **Hangat lewat menahan diri.** Maroon membawa aksi, blush membawa kelembutan, gold hanya garis tipis. Kalau gold atau pink mulai berteriak, itu sudah terlalu banyak.
3. **Butik, bukan tiruan marketplace.** Bukan grid padat ala Shopee / Tokopedia. Whitespace yang lega, tipografi besar, dan tempo yang tenang adalah bagian dari brand. Layar yang terasa penuh sudah gagal, walaupun menampilkan lebih banyak produk.
4. **Custom terasa spesial, bukan rumit.** Perjalanan custom mendapat wax seal, catatan gift-tag, dan progress pita, tapi langkahnya sendiri tetap sederhana dan berlabel jelas.
5. **Ramah, tidak pernah imut.** Ilustrasi untuk empty state lembut dan seperti hadiah, bukan kartun. Tulisan tangan Caveat adalah bisikan gift-tag, bukan headline.
6. **Interaktif dan hidup, tapi tetap tenang.** Layar tidak boleh terasa mati. Setiap elemen yang bisa ditekan, dipilih, atau diubah harus langsung merespons: hover terasa, tekanan terasa, fokus terlihat, dan perubahan status terlihat. Hidup di sini artinya responsif, bukan ramai. Satu micro-interaction yang jelas lebih baik daripada lima animasi yang berteriak. Detailnya di §4.1.

**Aturan keseimbangan warna:** 60% ivory / putih, 30% maroon + blush, 10% gold / rose. Di layar storefront pada umumnya itu berarti: latar halaman ivory dan kartu putih (60%), tombol maroon, aksen header, dan latar blush (30%), dan garis gold, garis pita, dan badge rose (10%). Kalau layar terbaca sebagian besar pink atau sebagian besar gold, seimbangkan lagi.

**Keputusan 8 Des 2026 yang mengikat dokumen ini:**
Palet Quiet Surprise Maroon yang dipakai. Heading Fraunces. Body Plus Jakarta Sans (menggantikan DM Sans). Caveat tetap hanya untuk aksen gift-tag. Palet Crimson `#B91C1C` dari draft Figma Make tidak dipakai.

---

## 2. Referensi pola — apa yang ditiru, dari mana

### 2.1 Butik hadiah dan stationery premium
**Yang ditiru:** Etalase yang tenang, satu hero, satu aksi yang jelas, lalu grid yang tenang. Foto produk memimpin, teks mendukung foto, bukan menggantikannya.

**Diterapkan di Nichibag sebagai:**
- Home: Hero split, 55% teks kiri (H1, satu baris pendukung, dua aksi: `Belanja Sekarang` dan `Buat Desain Kustom`), 45% foto produk kanan dalam frame arch.
- Di bawah hero: divider pita gold, baris kategori (4 kategori, kartu gambar), grid `Terlaris` (4 kolom desktop, 2 mobile, kartu image-first), banner custom Blush (teks kiri, badge wax-seal, aksi `Mulai Kustomisasi`), strip testimoni yang tenang (3 kartu, tanpa dinding bintang), lalu footer.
- Maksimal satu catatan Caveat per layar, di banner custom.

**Yang tidak ditiru dari butik pada umumnya:** Harga yang disembunyikan, navigasi yang terlalu artistik sampai sulit dipakai, dan foto yang terlalu di-styling sampai produknya tidak terlihat. Di sini produk harus tetap jelas: nama, harga, MOQ, dan stok selalu terlihat.

### 2.2 Editorial — majalah dan katalog cetak
**Yang ditiru:** Hirarki tipografi yang jelas (satu H1 per layar, lalu H2, lalu H3), whitespace antar section yang besar (64–96 px desktop, 48 px mobile), dan garis pemisah yang tenang.

**Diterapkan di Nichibag sebagai:**
- H1 Fraunces 56 / 64 hanya untuk hero halaman, satu per layar.
- Jarak H1 ke body 16 px, H2 ke konten di bawahnya 24 px, field form ke field berikutnya 16 px, section form ke section berikutnya 32 px.
- Divider gold 1 px, dengan simpul pita atau segel hanya di langkah aktif.

**Yang tidak ditiru:** Layout majalah yang terlalu bebas dan tidak konsisten antar halaman. Di sini header dan footer konsisten di semua halaman storefront, supaya User selalu tahu di mana search, akun, dan keranjang berada.

### 2.3 Alat desain 2D yang disederhanakan
**Yang ditiru:** Workspace dengan panel kiri, canvas tengah, dan panel kanan — pola yang sudah dikenal dari alat desain.

**Diterapkan di Nichibag sebagai:**
- Desktop: panel kiri 280 px (tools, teks, unggah gambar, template, lapisan), canvas tengah di latar Blush Light `#FCF1F2`, panel kanan properti untuk elemen yang dipilih (posisi, ukuran, warna, font), dengan Preview sebagai aksi utama di atas panel kanan.
- Mobile: canvas di atas, tools di bottom sheet, toolbar jadi bottom bar.
- Canvas frame radius 24 px, putih, dengan shadow lembut. Batas area cetak berupa garis putus-putus yang jelas dan berlabel `Area Cetak Desain`.

**Yang tidak ditiru:** Alat desain profesional yang penuh dengan puluhan tool, panel, dan shortcut. Editor ini sengaja dibuat tetap: Tambah Teks, Unggah Gambar, Undo, Preview, Simpan sebagai Draft. Tidak ada tool tambahan di luar SRS.

### 2.4 Pola e-commerce yang tetap dipakai — tapi dengan tenang
**Yang ditiru:** Pola yang sudah dikenal pengguna, supaya tidak perlu belajar ulang.
- Kartu produk image-first: foto di atas, badge di foto, nama, rating, harga di hang-tag, CTA di bawah.
- Keranjang dan checkout dua kolom desktop: konten kiri 65%, ringkasan kanan 35% sticky dengan tepi scalloped / tiket.
- Stepper checkout: Keranjang → Data & Pengiriman (2 langkah), dengan garis progress pita gold. Pembayaran pop-up dan status Selesai tidak dijadikan langkah.
- Timeline status vertikal untuk pesanan dan validasi, dengan ikon + label + tanggal di setiap langkah, tidak pernah warna saja.

**Yang diubah dari pola umum:** Kepadatan dikurangi, tombol utama hanya satu per layar, dan badge diskon merah yang berteriak tidak dipakai. Badge di sini adalah Dusty Rose atau Maroon, tidak pernah teks gold.

### 2.5 Admin — sengaja tidak boutique
**Referensi:** Panel kerja yang polos dan fungsional, bukan butik.

**Diterapkan di Nichibag sebagai:**
- Sidebar 240 px Deep Maroon `#3B0A16`, dengan label role, item navigasi, highlight item aktif Maroon Hover, dan Keluar di bawah.
- Area konten latar Ivory, kartu putih, tabel dengan header Blush Light `#FCF1F2` dan teks Maroon, baris putih, aksi utama maroon, dan chip status dengan ikon + label.
- Dashboard hanya untuk admin, tidak pernah untuk User. Admin yang bekerja, bukan berbelanja, jadi chrome admin yang mewah hanya akan memperlambat kerja.

---

## 3. Yang sengaja ditolak — jangan dibuat

Ini daftar dari `Design-System-Quiet-Surprise.md` Bagian 4.6. Kalau Figma Make atau OpenCode mengusulkan salah satu di bawah ini, tolak.

| Ditolak | Kenapa ditolak |
|---|---|
| Grid marketplace padat ala Shopee (5–6 kolom, kartu kecil, badge sale merah di mana-mana) | Terasa murah dan penuh, dan melawan mood Quiet Surprise. Butik menjual lebih sedikit produk dengan presentasi yang lebih baik. |
| Logo di tengah dengan navigasi di bawah di semua halaman | Membuang ruang vertikal di setiap halaman dan mendorong search dan keranjang menjauh dari tempat pembeli mengharapkannya. Perasaan butik datang dari tipografi, spacing, dan hero arch, bukan dari memindahkan logo ke tengah. |
| Sudut tajam, shadow hitam, dan warna sale neon | Terasa seperti teknologi atau diskon, bukan butik hadiah. |
| Teks gold, tombol gold, atau blok latar gold | Gold gagal kontras AA untuk teks, dan sebagai blok terasa mencolok. Gold hanya hairline dan pita, tidak lebih. |
| Pink overload (semua halaman blush, tombol pink, header pink) | Romantis berubah menjadi kekanak-kanakan. Blush adalah latar dan aksen lembut, maroon yang bekerja. |
| Ilustrasi kartun di semua empty state | Satu ilustrasi hadiah yang lembut per empty state, dengan gaya garis maroon / rose / gold, sudah cukup. Ilustrasi mendukung pesan, bukan pesannya. |
| Arch di semua gambar | Arch hanya dipakai sekali, di hero, dan tidak di tempat lain. Arch di setiap gambar akan membuat romantis menjadi repetitif. |
| Tombol utama lebih dari satu per layar | Satu aksi utama per layar. Aksi sekunder adalah ghost atau tombol teks, bukan tombol maroon kedua yang bersaing. |
| Shadow hitam yang keras | Shadow hanya lembut dan hangat: kartu `0 4px 24px rgba(59, 10, 22, 0.06)`, hover `0 8px 32px rgba(59, 10, 22, 0.10)` dengan naik 4 px. |

---

## 4. Motif khas — pakai dengan menahan diri

Satu motif per bagian layar, tidak pernah semua motif di satu layar.

| Motif | Di mana | Aturan menahan diri |
|---|---|---|
| Garis pita gold | Divider section, progress stepper | Garis gold 1 px, dengan simpul pita atau segel kecil hanya di langkah aktif. |
| Wax-seal badge | Produk `Custom`, banner custom, persetujuan desain | Segel Maroon, inisial atau ikon gold, satu per kartu, tidak pernah di produk jadi. |
| Hang-tag label harga | Kartu produk | Kanan bawah foto, overlap maks 12 px, latar putih, harga Maroon. Tidak boleh menutupi produknya. |
| Tepi scalloped / tiket | Kartu ringkasan, kartu voucher | Hanya di mana metafora tiket / struk masuk akal (ringkasan pesanan, voucher, struk). Tidak pernah di kartu produk atau kartu form. |
| Tekstur tissue paper | Latar hero, layar terima kasih | Pola blush yang sangat ringan dengan opacity rendah, tidak pernah di atas teks. |

**Motion — memakai Motion (motion.dev), keputusan 8 Des 2026:**
Semua animasi di bawah ini diimplementasikan dengan Motion (motion.dev), bukan dengan CSS animation buatan sendiri per layar dan bukan Framer Motion React. Blade adalah server-rendered, jadi yang dipakai adalah build vanilla JS Motion (`animate`, `inView`, dan sejenisnya), bukan komponen React. Durasi tetap 200–400 ms, ease-out, seperti di bawah ini.
- Pita terbuka saat desain disetujui: garis pita beranimasi terbuka selama 300 ms, lalu konfirmasi persetujuan muncul.
- Confetti lembut saat pembayaran sukses: potongan kecil maroon, rose, dan gold, jatuh sekali, 400 ms, tidak pernah berulang, tidak pernah di layar error.
- Lid-lift hover di kartu produk: kartu naik 4 px dan shadow menebal selama 200 ms. Di perangkat sentuh tidak ada hover; status tekan adalah skala 0.98 selama 200 ms.
- Transisi halaman dan modal: fade + naik 8 px, 200 ms. Tanpa slide dari samping, tanpa bounce.
- **Reduced motion:** kalau pengguna memilih reduced motion (`prefers-reduced-motion`), semua animasi Motion dimatikan, semua di atas menjadi perubahan status instan atau fade sederhana, confetti mati, dan pita terbuka menjadi perubahan status instan. Jangan pernah menganimasikan harga, hitung mundur, atau error.
- **Admin:** animasi minimal saja, fade dan hover lift yang halus. Tanpa confetti, tanpa pita terbuka.
- **Skeleton shimmer (§5) bukan Motion:** shimmer skeleton memakai CSS, supaya ringan. Motion hanya untuk animasi masuk dan interaksi di atas. Transisi dari skeleton ke konten asli memakai fade Motion 200 ms, supaya pergantiannya terasa hidup, bukan muncul mendadak.

### 4.1 Interaktif yang hidup — intinya

Hidup bukan berarti banyak animasi. Hidup berarti setiap aksi pengguna dibalas langsung, supaya pengguna tahu sistem mendengarkan.

**Aturan dasar:**
- **Respons instan:** tidak ada elemen interaktif yang diam saat disentuh. Hover, fokus, dan tekan selalu punya perubahan yang terlihat dalam 200 ms.
- **Satu gerakan per aksi:** satu klik = satu perubahan yang jelas. Jangan menumpuk hover + scale + shadow + warna sekaligus.
- **Status selalu bergerak ke arah yang benar:** tombol yang sedang memproses menunjukkan sedang memproses, bukan diam. Item yang ditambah ke keranjang memberi umpan balik, bukan diam.
- **Jangan menganimasikan yang tidak boleh berubah:** harga, hitung mundur, dan error tidak pernah dianimasikan. Yang dianimasikan adalah transisi masuk, hover, tekan, dan perubahan status.

**Micro-interaction wajib — semua memakai Motion:**

| Elemen | Saat pengguna melakukan ini | Yang terjadi |
|---|---|---|
| Tombol utama | Hover | Warna ke Maroon Hover, naik 1 px, 200 ms. |
| Tombol utama | Tekan | Skala 0.98, 200 ms. |
| Tombol utama | Diproses (misal `Buat Pesanan`) | Tombol nonaktif, tampilkan skeleton kecil / spinner di dalam tombol dengan label `Memproses…`, bukan diam. |
| Kartu produk | Hover (desktop) | Naik 4 px, shadow menebal, 200 ms. Di sentuh, tekan skala 0.98. |
| Kartu produk | Ditekan | Skala 0.98, lalu pindah ke Detail. |
| Filter pill / tab | Dipilih | Pill aktif berubah ke Maroon dengan teks putih, perpindahan dengan fade / layout animation Motion, bukan lompat mendadak. |
| Variant swatch | Dipilih | Ring Maroon 2 px + ikon cek muncul, harga dan stok diperbarui dengan fade 200 ms. |
| Quantity stepper | Tekan + / − | Angka berubah dengan fade kecil, dan kalau mencapai MOQ, tampilkan peringatan Amber dengan ikon. |
| Input / select | Fokus | Border Maroon + focus ring Maroon 2 px yang terlihat. Error muncul di bawah field dengan fade, bukan muncul mendadak. |
| Modal | Dibuka / ditutup | Fade + naik 8 px, 200 ms, backdrop Deep Maroon 40%. Fokus masuk ke dalam modal. |
| Toast | Aksi berhasil / gagal | Masuk dari atas (desktop) atau atas tengah (mobile) dengan fade + naik 8 px, hilang otomatis 4 detik, dengan tombol tutup. |
| Notifikasi | Ada notifikasi baru | Ikon berdenyut sekali dengan halus dan jumlah belum dibaca diperbarui, bukan berkedip terus. |
| Keranjang | Item ditambah | Ikon keranjang di header memberi umpan balik (skala kecil 200 ms) dan jumlah item diperbarui, plus toast `Ditambahkan ke Keranjang` dengan tautan `Lihat Keranjang`. |
| Editor 2D | Elemen dipilih / dipindah / dirotasi | Elemen yang dipilih menampilkan handle yang jelas, perpindahan canvas diperbarui dalam 500 ms (NFR-PRF-02, usulan awal), dan perubahan lapisan langsung terlihat. |
| Stepper checkout | Pindah langkah | Garis pita gold bergerak ke langkah berikutnya, langkah selesai terisi Maroon, langkah saat ini outline Maroon. |
| Timeline pesanan | Status berubah | Langkah baru terisi dengan fade, tanggal dan jam WIB muncul, bukan hanya warna berubah. |
| Skeleton → konten | Konten termuat | Fade 200 ms dari skeleton ke konten asli, tanpa layout shift. |

**Yang tetap dilarang, walaupun tujuannya biar hidup:**
- Animasi berulang / looping (confetti berulang, badge berkedip terus, banner bergerak terus).
- Bounce, slide dari samping, dan gerakan yang berlebihan.
- Animasi di admin yang sama ramainya dengan storefront. Admin tetap minimal: fade dan hover lift yang halus saja.
- Mengorbankan kecepatan demi animasi. Kalau animasi membuat aksi terasa lambat, animasinya yang dipotong, bukan aksinya yang ditunda.

---

## 5. Loading dan gambar hilang — skeleton dan placeholder abu-abu

Keputusan ANDHIKA 8 Des 2026. Berlaku untuk semua layar storefront dan admin.

### 5.1 Loading memakai skeleton, bukan spinner generik

- Saat konten belum termuat, tampilkan **skeleton loader** yang bentuknya sama persis dengan konten aslinya, bukan spinner di tengah layar.
- Kartu produk: blok gambar di atas, lalu garis-garis untuk nama, harga, dan CTA di bawahnya, dengan radius dan ukuran yang sama seperti kartu aslinya.
- Detail produk: skeleton galeri di kiri dan skeleton info di kanan.
- Tabel admin: skeleton baris dengan kolom yang sama seperti tabel aslinya.
- Detail pesanan dan preview desain: skeleton dengan frame yang sama seperti konten aslinya.
- Shimmer skeleton: Blush Light `#FCF1F2` ke Border `#EADFDB`, memakai CSS, bukan Motion.
- Skeleton menempati ruang yang sama dengan konten aslinya, supaya tidak ada layout shift saat konten asli muncul. Setelah konten termuat, skeleton diganti konten asli, tanpa animasi harga atau hitung mundur.
- Jangan memakai spinner generik untuk daftar produk, tabel, atau detail. Spinner hanya boleh untuk aksi singkat yang tidak punya bentuk konten, misal tombol yang sedang memproses, dan itu pun dengan label yang jelas.

### 5.2 Gambar tidak ada memakai placeholder abu-abu, tanpa gambar

- Kalau foto produk, thumbnail, atau gambar desain tidak ada / gagal dimuat / belum diunggah: tampilkan **blok abu-abu polos** dengan ukuran dan rasio aspek yang sama seperti area gambarnya, dan radius yang sama seperti gambar aslinya.
- Warna placeholder: Border `#EADFDB` (abu-abu hangat sesuai token Quiet Surprise).
- **Tidak ada gambar di dalam placeholder:** tidak ada elemen `<img>`, tidak ada ikon gambar rusak, tidak ada ilustrasi stok, dan tidak ada foto pengganti.
- Untuk aksesibilitas, beri `alt` / `aria-label` yang menjelaskan bahwa gambar tidak tersedia, misal `Gambar produk tidak tersedia`, supaya pembaca layar tidak membacanya sebagai gambar kosong tanpa konteks.
- Placeholder ini bukan pengganti foto produk. Kalau foto produk seharusnya ada tapi belum diunggah Admin, itu tetap masalah data yang harus diperbaiki di S-ADM-E-02, bukan ditutupi dengan ilustrasi.

## 6. Referensi per layar — ringkasan

| Layar | Referensi utama | Yang paling penting dijaga |
|---|---|---|
| Katalog (S-KTLG-01) | Butik + editorial | Grid tenang 3 kolom desktop, filter kiri 280 px, kartu image-first, harga di hang-tag. |
| Detail Produk (S-KTLG-02) | Butik + e-commerce | Galeri kiri 60% sticky, info kanan 40% sticky, CTA utama satu saja. Mobile: galeri di atas, CTA bar sticky di bawah 64 px. |
| Editor Desain 2D (S-CDSN-01) | Alat desain yang disederhanakan | Layout tetap, batas cetak jelas, tidak ada tombol Tambah ke Keranjang. |
| Preview Desain (S-CDSN-02) | Butik + alat desain | Mockup composite resolusi tinggi, kotak peringatan revisi Blush kalau mode revisi, `Edit Lagi` dan `Tambahkan ke Keranjang`. |
| Keranjang & Checkout (S-CART-01, S-CKOT-01) | E-commerce tenang | Dua kolom, ringkasan sticky dengan tepi tiket, stepper pita gold. |
| Status Pesanan (S-ORDR-01) | Editorial + timeline | Timeline vertikal, ikon + label + tanggal, timer bayar 24 jam yang menonjol. |
| Auth (S-AUTH-01) | Butik untuk User, polos untuk Admin | Login / register User gaya storefront split hero dengan foto produk. Login Admin polos, kartu di tengah, tanpa hero. Keduanya tidak pernah digabung jadi satu login generik. |
| Admin (S-ADM-E-*, S-ADM-S-*) | Panel kerja polos | Sidebar gelap, tabel padat, header tabel Blush Light, aksi maroon. Tanpa dekorasi boutique. |

Detail token, tipografi, dan komponen lengkap ada di `03-ui-design/DESIGN-SYSTEM.md` (rencana) dan `Design-System-Quiet-Surprise.md`.

---

## 7. Cara memakai dokumen ini di Figma Make dan Blade

1. **Sebelum membuat frame baru,** baca §1 dan §3. Kalau prompt Figma Make mengusulkan grid padat, tombol gold, atau pink overload, itu bertentangan dengan dokumen ini — perbaiki promptnya, jangan ikuti hasilnya.
2. **Satu motif per section.** Kalau satu layar sudah memakai wax seal, jangan tambah arch, hang-tag, scalloped, dan pita sekaligus di layar yang sama.
3. **Foto produk adalah referensi, bukan ilustrasi.** Di mana ada foto produk di kartu atau hero, pakai foto produk asli. Jangan ganti dengan kotak abu-abu atau ilustrasi stok.
4. **Admin bukan storefront.** Jangan menerapkan arch, hang-tag, atau wax seal ke tabel admin. Admin memakai token yang sama, tapi polos dan fungsional.
5. **Kalau ada referensi baru,** tambahkan di bawah ini sebagai entri baru dengan tanggal dan sumber, dan catat apa yang ditiru dan apa yang tidak ditiru dari referensi itu. Jangan mengubah §1–§3 tanpa keputusan tertulis dari ANDHIKA.
