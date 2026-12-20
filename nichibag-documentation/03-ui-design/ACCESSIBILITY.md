# ACCESSIBILITY — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/03-ui-design/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma dan Blade. Menunggu cek ANDHIKA.
**Sumber:** `DESIGN-SYSTEM.md` §2 (kontras) dan §9, `COMPONENT-SPECIFICATION.md`, `INTERACTION-GUIDELINES.md` §9, `RESPONSIVE-GUIDELINES.md` §5, WCAG 2.1 AA sebagai target.

**Target:** WCAG 2.1 AA untuk semua layar WAJIB. Aksesibilitas bukan fitur tambahan di akhir — kalau satu layar tidak lolos cek di dokumen ini, layar itu belum selesai.

**Catatan:** dokumen ini bukan pengganti uji dengan pengguna disabilitas. Uji otomatis dan uji keyboard di §8 adalah minimum, bukan bukti sudah aksesibel untuk semua orang.

---

## 1. Kontras warna — WCAG AA

**Aturan:** teks normal (di bawah 18 px, atau di bawah 14 px bold) minimal kontras 4.5:1. Teks besar (18 px ke atas, atau 14 px bold ke atas) minimal 3:1. Elemen non-teks yang penting (border input, ikon status, focus ring) minimal 3:1.

| Pasangan | Kontras | Lolos AA? | Pakai untuk |
|---|---|---|---|
| Maroon `#7B1C2E` di atas Ivory `#FFF9F5` / Putih | Lolos AA teks normal | Ya | Tombol, link, heading |
| Teks `#4A2F35` di atas Ivory / Putih | Lolos AA teks normal | Ya | Body, heading |
| Muted `#8A7075` di atas Ivory / Putih | Lolos AA teks normal (cek ulang saat implementasi) | Ya, untuk teks sekunder | Teks sekunder, caption, placeholder (dengan label) |
| Putih di atas Deep Maroon `#3B0A16` | Lolos AA teks normal | Ya | Footer, sidebar, announcement bar |
| Putih di atas Maroon `#7B1C2E` | Lolos AA teks normal | Ya | Tombol Primary, badge jumlah |
| Dusty Rose `#C77D8A` di atas Putih | **Tidak lolos AA teks kecil** | **Tidak** | Dekorasi saja, bukan teks |
| Gold `#C8A36A` di atas Putih | **Tidak lolos AA teks kecil** | **Tidak** | Dekorasi saja (hairline, ribbon), bukan teks |
| Sage `#5F8A6E` / Amber `#C98A1B` / Crimson `#B42318` / Info `#5B7FA3` | Hanya untuk ikon + label status, bukan teks kecil sendirian | — | Chip status, dengan ikon + label |

**Aturan:**
- Gold dan Dusty Rose tidak pernah untuk teks kecil, tombol, atau label aksi.
- Muted Text hanya untuk teks sekunder, bukan untuk label aksi utama, harga, atau pesan error.
- Status tidak pernah warna saja — selalu ikon Lucide + label tertulis, supaya pengguna buta warna tetap bisa membedakan status.
- Jangan mengandalkan warna saja untuk membedakan field yang error, tab yang aktif, atau langkah yang selesai — harus ada ikon, underline, atau bobot font juga.
- **Cek ulang saat implementasi:** tabel di atas adalah berdasarkan token di `DESIGN-SYSTEM.md` §2. Saat Blade selesai, cek kontras aktual dengan alat cek kontras (misal WebAIM Contrast Checker) dan catat hasilnya — jangan mengklaim lolos AA tanpa cek.

---

## 2. Keyboard — semua bisa dipakai tanpa mouse

1. **Semua aksi bisa dicapai dengan keyboard.** Tombol, link, input, select, tab, swatch, stepper, pagination, dan menu harus bisa difokuskan dan diaktifkan dengan keyboard. Elemen yang hanya bisa diklik dengan mouse adalah bug.
2. **Urutan tab yang logis:** header → konten utama → footer. Di dalam form, urutan tab mengikuti urutan visual (atas ke bawah, kiri ke kanan). Jangan memakai `tabindex` positif yang mengacaukan urutan.
3. **Focus ring yang terlihat:** ring Maroon `#7B1C2E` 2 px + offset 2 px di semua elemen interaktif. Jangan menghapus focus ring demi estetika. Focus ring harus terlihat di atas latar Ivory, Putih, dan Deep Maroon.
4. **Skip link:** di semua halaman, ada tautan `Lewati ke konten utama` yang terlihat saat difokuskan dengan keyboard, supaya pengguna keyboard tidak harus menab semua menu dulu.
5. **Modal:** fokus terjebak di dalam modal, Escape menutupnya, fokus kembali ke elemen yang membukanya. Jangan membiarkan fokus keluar ke belakang modal.
6. **Drawer / bottom sheet:** Escape menutupnya, fokus kembali ke tombol yang membukanya.
7. **Shortcut yang dipakai:**
   - `Escape` — tutup modal / drawer / bottom sheet.
   - `Enter` — aktifkan tombol / tautan yang difokuskan.
   - `Space` — aktifkan tombol / checkbox yang difokuskan.
   - Panah — navigasi galeri, geser elemen di editor.
   - `Ctrl+Z` / `Ctrl+Shift+Z` — undo / redo di editor (kalau dibangun).
   - `Ctrl+S` — simpan draft di editor (kalau dibangun).
   - Jangan mengarang shortcut lain tanpa ditulis di dokumen ini.

---

## 3. Screen reader — semua bisa dibaca

1. **Satu H1 per halaman**, lalu H2, lalu H3, berurutan. Jangan melompati tingkat heading (misal H1 langsung H3), dan jangan memakai heading untuk styling saja.
2. **Landmark yang jelas:** `header`, `nav`, `main`, `footer`, `aside` (sidebar admin) dipakai dengan benar, supaya screen reader bisa melompat antar bagian.
3. **Label di semua input:** setiap input, select, textarea, dan search punya `<label>` yang terlihat di atasnya, bukan hanya placeholder. Placeholder tidak pernah menggantikan label.
4. **Pesan error ditautkan ke field-nya** (`aria-describedby`), supaya screen reader membacakan error saat pengguna berada di field itu.
5. **Tombol ikon-saja punya `aria-label`** Bahasa Indonesia, misal `Tutup`, `Hapus item`, `Buka menu`, `Lihat password`.
6. **Gambar:**
   - Foto produk: `alt` mendeskripsikan produknya, misal `Tas tote kanvas maroon dengan tali panjang`, bukan `image` atau nama file.
   - Gambar dekoratif (tekstur tissue, hairline gold): `alt=""` (kosong), supaya screen reader melewatinya.
   - Placeholder gambar hilang: `alt` / `aria-label` `Gambar produk tidak tersedia`.
   - Ikon Lucide yang dekoratif: `aria-hidden="true"`. Ikon yang membawa makna (misal ikon status): disertai label teks, bukan hanya ikon.
7. **Status dan perubahan dinamis:**
   - Toast: `role="status"` (sukses / info) atau `role="alert"` (error), supaya screen reader membacakannya.
   - Hitung mundur: jangan membacakan setiap detik. Beri `aria-live="off"` untuk angka yang berubah tiap detik, dan sediakan teks tenggat biasa yang bisa dibaca (`Berakhir 9 Desember 2026, 15:52 WIB`).
   - Perubahan status pesanan / desain: umumkan dengan `aria-live="polite"` di area status, bukan dengan alert yang mengganggu.
   - Loading skeleton: `aria-busy="true"` saat memuat, `aria-busy="false"` setelah konten termuat. Jangan membacakan skeleton sebagai konten.
8. **Tabel:** header tabel memakai `<th>` dengan `scope`, supaya screen reader bisa membacakan kolomnya. Tabel admin yang jadi kartu di mobile (lihat `RESPONSIVE-GUIDELINES.md` §3.8) tetap memakai label field yang jelas di setiap kartu.

---

## 4. Formulir — jelas, bisa diperbaiki, tidak menjebak

1. **Label di atas, helper di bawah, error di bawah field.** Jangan memakai label di dalam field yang hilang saat mengetik.
2. **Field wajib ditandai `*` Maroon** di label, dengan catatan `* wajib diisi` di atas form.
3. **Error spesifik, bukan generik.** Contoh yang benar: `Email sudah digunakan.`, `Minimal pemesanan untuk varian ini adalah 100 pcs.`, `Alasan penyesuaian wajib diisi.` Contoh yang salah: `Error`, `Input tidak valid` tanpa penjelasan field mana.
4. **Error tidak menghapus isian yang sudah benar.** Saat satu field gagal, field lain yang sudah diisi tetap terisi. Jangan mengosongkan seluruh form karena satu error.
5. **Tipe input yang benar di mobile:** `email` untuk email, `tel` untuk telepon, `number` untuk jumlah, `date` untuk tanggal. Keyboard mobile yang muncul harus sesuai dengan fieldnya.
6. **Autocomplete lokasi** menampilkan saran saat mengetik, dengan status loading dan status kosong `tidak ditemukan`. Saran bisa dipilih dengan keyboard (panah + Enter).
7. **Konfirmasi untuk aksi destruktif:** hapus, batalkan pesanan, batalkan PO — selalu lewat modal konfirmasi CMP-09, bukan langsung hapus saat diklik.
8. **Jangan ada timeout yang menjebak di form.** Kalau sesi berakhir saat mengisi form yang panjang (misal form produk admin), simpan draft formnya kalau memungkinkan, atau beri peringatan sebelum sesi berakhir. Jangan menghapus isian tanpa peringatan.

---

## 5. Gerakan, animasi, dan reduced motion

1. **Hormati `prefers-reduced-motion`.** Kalau pengguna memilih reduced motion, semua animasi Motion dimatikan. Semua menjadi perubahan status instan atau fade sederhana, confetti mati, pita terbuka menjadi perubahan status instan, skeleton shimmer dimatikan (skeleton tetap tampil sebagai blok statis).
2. **Jangan ada animasi berulang / looping** (badge berkedip, banner bergerak, confetti berulang). Animasi yang berulang bisa memicu pusing atau kejang pada sebagian pengguna.
3. **Jangan menganimasikan harga, hitung mundur, atau error** dengan goyangan, bounce, atau angka berjalan.
4. **Parallax dan animasi scroll yang berat dilarang** — lihat `INTERACTION-GUIDELINES.md` §10.
5. **Transisi halaman** memakai fade + naik 8 px, 200 ms — cukup halus, tidak berlebihan.

---

## 6. Sentuh, ukuran, dan keterbacaan

1. **Target sentuh minimal 44 × 44 px** untuk semua tombol, link, chip, swatch, kontrol stepper, tab, dan pagination, di mobile dan desktop.
2. **Jarak antar target yang berdekatan** minimal 8 px, supaya tidak salah tekan di mobile.
3. **Teks bisa diperbesar 200% tanpa pecah.** Layout harus tetap bisa dipakai saat pengguna memperbesar teks di browser — jangan memakai tinggi tetap yang memotong teks yang diperbesar.
4. **Jangan memakai teks di dalam gambar** sebagai satu-satunya cara menyampaikan informasi. Teks di dalam foto produk (misal teks di kemasan) harus ada versi teksnya di deskripsi produk, supaya screen reader bisa membacanya.
5. **Font:** Body 16 px, Small 14 px, Caption 12 px — jangan lebih kecil dari 12 px untuk teks apa pun, termasuk timestamp dan catatan legal.

---

## 7. Warna, status, dan buta warna

1. **Status tidak pernah warna saja.** Selalu ikon Lucide + label tertulis. Contoh: sukses = ikon `circle-check` Sage + `Berhasil`, peringatan = ikon `triangle-alert` Amber + `Menunggu`, error = ikon `circle-alert` Crimson + `Gagal`.
2. **Jangan memakai merah / hijau saja untuk membedakan sukses dan gagal** tanpa ikon dan label — pengguna buta warna merah-hijau tidak bisa membedakannya.
3. **Link dibedakan dari teks biasa** bukan hanya dengan warna, tapi juga dengan underline saat hover / fokus, atau dengan bobot font yang berbeda.
4. **Grafik dan chart (laporan keuangan):** jangan memakai warna saja untuk membedakan seri data. Pakai label, pola, atau bentuk yang berbeda juga.

---

## 8. Cek aksesibilitas — sebelum menyebut selesai

### Cek otomatis (minimum, bukan bukti lengkap)
- [ ] Jalankan axe DevTools / Lighthouse Accessibility di setiap Screen WAJIB, dan perbaiki semua issue `critical` dan `serious`.
- [ ] Cek kontras aktual dengan WebAIM Contrast Checker untuk semua pasangan teks di §1.
- [ ] Cek tidak ada `alt` yang kosong untuk gambar yang bermakna, dan tidak ada `alt` yang berisi nama file.

### Cek keyboard (wajib, manual)
- [ ] Semua aksi bisa dicapai dan diaktifkan hanya dengan keyboard (Tab, Enter, Space, Escape, panah).
- [ ] Focus ring terlihat di semua elemen interaktif.
- [ ] Skip link `Lewati ke konten utama` ada dan berfungsi.
- [ ] Modal menjebak fokus, Escape menutupnya, fokus kembali ke elemen yang membukanya.
- [ ] Tidak ada jebakan keyboard (fokus yang tidak bisa keluar dari satu elemen).

### Cek screen reader (wajib, manual dengan satu screen reader)
- [ ] Satu H1 per halaman, heading berurutan.
- [ ] Semua input punya label yang dibacakan.
- [ ] Tombol ikon-saja punya `aria-label` yang dibacakan.
- [ ] Toast dan perubahan status dibacakan dengan benar (tidak terlalu sering, tidak diam).
- [ ] Tabel dibacakan dengan header kolom yang jelas.
- [ ] Gambar dekoratif dilewati, gambar produk dideskripsikan.

### Cek gerakan dan teks
- [ ] Reduced motion dimatikan dengan benar (cek dengan pengaturan reduced motion di browser / OS).
- [ ] Teks diperbesar 200% tanpa pecah atau terpotong.
- [ ] Target sentuh minimal 44 px di semua tombol / link / chip (cek di mobile).

### Cek per layar
| Screen | Cek khusus |
|---|---|
| S-AUTH-01 | Error login generik tidak membocorkan info, field password bisa dilihat / disembunyikan dengan keyboard |
| S-KTLG-01, S-KTLG-02 | Foto produk punya `alt` yang mendeskripsikan produk, filter bisa dipakai dengan keyboard |
| S-CDSN-01 | Editor bisa dipakai dengan keyboard (panah, Delete, Ctrl+Z), area cetak dijelaskan dengan teks, bukan hanya garis |
| S-CKOT-01 | Autocomplete lokasi bisa dipilih dengan keyboard, error alamat spesifik |
| S-ORDR-01 | Timer tidak dibacakan tiap detik, status diumumkan dengan `aria-live="polite"` |
| S-ADM-E-03, S-ADM-E-04, S-ADM-S-02, S-ADM-S-03 | Tabel bisa dibaca screen reader, aksi per baris punya `aria-label` |
