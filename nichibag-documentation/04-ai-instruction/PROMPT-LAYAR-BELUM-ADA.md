# PROMPT — Layar yang Belum Ada di File Figma

Dokumen kerja untuk **ANDHIKA sendiri**. Isinya prompt siap tempel: ke Figma AI /
Figma Make, atau dipakai sebagai checklist kalau kamu menggambar manual.

Bukan pengganti `MASTER-PROMPT.md` §3 (itu prompt per layar untuk 21 layar, sudah
lengkap). Dokumen ini hanya berisi **yang belum ada gambarnya** plus satu tugas
pelabelan.

---

## 0. Status file saat ini

Diperiksa ulang 15 Des 2026 dari file `UI - Nichibag Ecommerce + SCM`
(`SsiRBChaoFZsTNw9brkMgl`): 3 halaman, **103 frame**, **0 variable, 0 text style,
0 component**. Seluruh 103 frame sekarang **sudah berkode layar** di namanya
(pola `S-XXX-NN · Nama · TABLET · State`), jadi tidak ada lagi frame bernama
generik `Storefront (User - Guest)`.

| Layar | Frame | Keterangan |
|---|---|---|
| S-AUTH-01 (5 sub-frame) | 17 | ada |
| S-KTLG-01 Katalog | 9 | ada |
| **S-KTLG-02 Detail Produk** | **0** | **harus digambar** → §2 |
| **S-CDSN-01 Editor 2D** | 5 | **sudah ada** → §3 dipakai sebagai checklist, bukan gambar ulang |
| **S-CDSN-02 Preview** | 3 | **sudah ada** → §4 dipakai sebagai checklist |
| **S-CDSN-03 Draft Desain** | **0** | **harus digambar** — 3 keputusan sudah diambil 14 Des 2026 → §5 |
| S-CART-01 | 9 | ada |
| S-CKOT-01 | 6 | ada |
| S-ORDR-01 | 10 | ada |
| S-PROF-01 | 8 | ada |
| S-ADM-E-01 Dashboard | **0** | OPSIONAL — tidak membangun dashboard tidak memblokir login |
| S-ADM-E-02 Kelola Produk & Varian | 7 | ada, sudah berkode |
| S-ADM-E-03 Validasi Desain | 7 | ada, sudah berkode |
| S-ADM-E-04 Antrian Pesanan | 7 | ada, sudah berkode |
| **S-ADM-E-05 Pengaturan Kurir** | **0** | **FR-CKOT-04 bertanda WAJIB** → §8.3 |
| **S-ADM-S-01 Dashboard SCM** | **0** | OPSIONAL, digambar → §6 |
| S-ADM-S-02 Stok Gudang | 6 | ada, sudah berkode |
| S-ADM-S-03 Purchase Order | 9 | ada, sudah berkode |
| **S-ADM-S-04 Laporan Keuangan** | **0** | OPSIONAL, digambar → §7 |
| **Lintas peran §22** | **0** | 403 / Sesi Berakhir / Notifikasi → §9 |

Keputusan yang sudah diambil: **breakpoint tablet 926 px saja**, mengikuti 95
frame yang ada. Mobile dan desktop ≥1024 ditunda — dan itu **deviasi resmi**
terhadap `DESIGN-SYSTEM.md` §4.2 (Tablet 768–1023, Desktop ≥1024), jadi setiap
frame baru harus menyebut "TABLET" di namanya. Dua pengecualian yang sudah
disetujui: halaman admin 768 px dan S-CDSN-01 Editor 1068 px (lihat
`SCREEN-SPECIFICATION.md` §24.6).

---

## 1. Tempel di atas setiap prompt tugas

```text
KONTRAK WAJIB — semua layar, tanpa kecuali

TOKEN (setiap warna WAJIB terikat Variable, tidak ada hex lepas)
Maroon #7B1C2E (primer) · Maroon Hover #94283D · Deep Maroon #3B0A16
Dusty Rose #C77D8A · Blush #F7E3E5 · Blush Light #FCF1F2
Ivory #FFF9F5 (latar) · Border #EADFDB · Gold #C8A36A
Text #4A2F35 · Muted #8A7075 · Success / Warning / Danger / Info sesuai §2

BENTUK
Radius: kartu 20 · tombol & input 12 · pill & chip 999 · canvas 24
Spacing hanya dari skala 4 · 8 · 12 · 16 · 24 · 32 · 48 · 64 · 96

HURUF
Heading Fraunces SemiBold · body Plus Jakarta Sans Reguler/Medium/SemiBold ·
Caveat maksimal 1–2 label hadiah per layar.
DILARANG: Inter, DM Sans, Cousine, emoji sebagai ikon.
Catatan: sumbu SOFT 100 tidak tersedia di akun ini, jadi Fraunces SemiBold
dipakai sebagai pengganti visual. Tulis deviasi ini di frame.

IKON
Hanya Lucide, ukuran 16 / 20 / 24, stroke 1.5. Aksi utama selalu ikon + teks.

BAHASA
Seluruh teks Indonesia, memakai istilah yang sudah ada di dokumen.
DILARANG mengarang field, tombol, status, angka, atau nama menu baru.

NAMA FRAME
"S-XXX-NN · <Nama Layar> · TABLET · <State>"
Di dalam frame tulis satu label: "S-XXX-NN <Nama> · FR-… · UC-… · T-…"

LARANGAN KERAS
• Jangan menggambar ulang bentuk yang sudah ada sebagai komponen baru.
• Jangan memakai status "Diproses Distributor" — tidak ada di SRS.
• Jangan mengklaim layar selesai sebelum semua state yang diminta ada.

SELESAI KALAU
Semua state diminta ada, nama frame benar, label FR/UC/T tertulis di frame,
setiap warna terikat Variable.
```

---

## 2. S-KTLG-02 — Detail Produk

Dasar: `SCREEN-SPECIFICATION.md` §5 · prompt asli A3.

```text
TUGAS DESAIN — S-KTLG-02 Detail Produk
FR: FR-KTLG-02, FR-CDSN-06, FR-PROD-03
UC: UC-13, UC-20, UC-11
Test: T-KTLG-02, T-CDSN-06, T-PROD-03
Aktor: Guest, User (guest boleh melihat; aksi custom mengarah ke Login)
Breakpoint: TABLET 926 px. Jangan gambar mobile atau desktop.
Halaman: 01 - Storefront (Guest & User)

TATA LETAK
Dua kolom. Galeri kiri 60% (sticky: foto utama + deretan thumbnail di bawah).
Info kanan 40% (sticky). Latar Ivory.

URUTAN ISI KOLOM KANAN (jangan diubah, jangan ditambah)
1. Breadcrumb "Beranda / Katalog / [Nama Produk]" — Muted 14 px
2. H2 nama produk — Fraunces SemiBold 40 px
3. Rating + jumlah ulasan (ikon star) — HANYA kalau FR-ORDR-05 dibangun.
   Kalau belum: JANGAN digambar, jangan diberi placeholder.
4. Harga model hang-tag + satu baris MOQ: "Mulai Rp 15.000 · MOQ 100 pcs"
5. Swatch varian CMP-04 (warna/ukuran/material). Wajib dipilih sebelum CTA
   aktif — gambar dua kondisi: belum dipilih (CTA disabled) dan sudah dipilih.
6. Quantity stepper CMP-03 + peringatan MOQ
7. Stok Tersedia: "Tersedia 240 pcs" + chip CMP-07 hanya kalau Menipis/Habis.
   Angka Tersedia = Fisik − Direservasi, tampil sebagai hasil hitung. Jangan
   tampilkan kolom Fisik atau Direservasi di halaman user.
8. SLA custom (hanya produk custom), ikon clock:
   "Estimasi Waktu Produksi: N hari kerja setelah desain Disetujui DAN
   pembayaran Lunas"
9. CTA utama:
   produk jadi → "Tambah ke Keranjang" (Primary, ikon shopping-cart)
   produk custom → "Kustomisasi Desain" (Primary, ikon pencil)
10. Tab Deskripsi / Detail / Pengiriman (CMP-13) di bawah fold
11. Ulasan — hanya kalau FR-ORDR-05 dibangun (sama seperti poin 3)

TEKS WAJIB (persis, jangan diparafrase)
• "Minimal pemesanan untuk varian ini adalah X pcs"
• CTA saat stok 0: nonaktif berlabel "Stok Habis"
• Produk hilang: "Produk tidak ditemukan" + aksi kembali ke Katalog

ATURAN PERILAKU (tulis sebagai anotasi, bukan field baru)
• Mengubah varian memperbarui harga, stok, dan foto tanpa reload.
• Guest menekan "Kustomisasi Desain" → diarahkan ke Login dengan return URL
  yang membawa produk, varian, jumlah, dan template.
• Jangan melompati pemilihan varian.

STATE (4 frame)
1. Default, produk jadi, varian sudah dipilih
2. Default, produk custom, varian belum dipilih (CTA disabled)
3. Loading skeleton (CMP-11), bentuk sama seperti konten asli — bukan spinner
4. Produk tidak ditemukan

KOMPONEN: CMP-03 stepper · CMP-04 swatch · CMP-07 chip · CMP-11 skeleton ·
CMP-13 tabs · CMP-18 placeholder gambar hilang.
```

---

## 3. S-CDSN-01 — Editor Desain 2D

Dasar: `SCREEN-SPECIFICATION.md` §6 · prompt asli A4. **Layar inti skripsi.**

> **Status 15 Des 2026: 5 frame sudah ada.** Tugasnya bukan menggambar, tapi
> memeriksa. Hasil audit isi frame (`25:2`, `25:723`, `25:1463`, `25:2635`,
> `25:2790`):
>
> Sudah benar: header hanya-baca (produk, varian, jumlah + MOQ, SLA) · "Simpan
> sebagai Draft" + "Preview Desain" · tool Tambah Teks / Unggah Gambar (maks
> 5 MB) / Template / Lapisan · canvas + "Area Cetak Aman 280 × 320 px" dengan
> garis putus-putus · properti X/Y/Lebar/Tinggi/Rotasi/Bawa ke Depan/Kirim ke
> Belakang/Hapus Elemen · Mode Revisi dengan nomor putaran · toast
> `Desainmu sudah disimpan sebagai draft.` · peringatan resolusi rendah ·
> toast "Elemen tidak boleh keluar dari area cetak" · error unggah spesifik ·
> skeleton ada · **tidak ada tombol Tambah ke Keranjang (C-CDS-01 aman)**.
>
> Yang perlu diperbaiki, urut prioritas:
>
> 1. **Kontradiksi resolusi.** Frame "3. Peringatan & Toast" menampilkan
>    `Resolusi 512 × 512 px.` sekaligus peringatan
>    `< 200x200 px`. 512 px tidak memicu peringatan. Ganti angka contoh jadi
>    di bawah 200 (mis. `160 × 160 px`) atau pindahkan peringatan ke state
>    sendiri.
> 2. **Label FR/UC berlebih.** Semua frame menyebut
>    `FR-CDSN-02, FR-CDSN-03, FR-CDSN-04, FR-CDSN-06 · UC-17, UC-18, UC-19,
>    UC-20 · T-CDSN-02..04, T-CDSN-06`. Menurut §6, S-CDSN-01 hanya
>    `FR-CDSN-02, 03, 06 · UC-17, 18, 20`. FR-CDSN-04 + UC-19 + T-CDSN-04
>    milik Preview.
> 3. **Lebar kolom menyimpang dari §6.** Frame 768 px, panel tool 240 px,
>    canvas 528 px — §6 minta 280 / canvas / 280. Panel properti tidak tampil
>    sebagai kolom ketiga (teksnya ada di dalam frame, jadi kemungkinan panel
>    mengambang di atas canvas). Putuskan: ikuti §6 pada 926 px, atau catat
>    deviasi.
> 4. **Font Cousine dipakai 3 frame** untuk label hex `#7B1C2E` 13 px.
>    `DESIGN-SYSTEM` melarang Cousine. Ganti ke Plus Jakarta Sans 12.
> 5. **Legenda state dobel nomor.** Satu legenda memuat `4. Preview`,
>    `5. Loading Editor`, `5. Loading Preview`, `6. Error Unggah`,
>    `6. Error Preview` — dua layar dicampur jadi dua nomor 5 dan dua nomor 6.
> 6. **Anotasi TBD-06 belum ada.** Dropdown font tertutup sudah benar
>    (`Font` → `Fraunces`), tapi keputusan yang belum diambil belum dicatat di
>    frame.
> 7. **Cek visual state Loading.** Di dalam `Body` ada frame `Editor` **dan**
>    frame `SkeletonEditor`, plus satu `SkeletonEditor` lagi di tingkat atas.
>    Pastikan yang tampil hanya skeleton.

```text
TUGAS DESAIN — S-CDSN-01 Editor Desain 2D
FR: FR-CDSN-02, FR-CDSN-03, FR-CDSN-06
UC: UC-17, UC-18, UC-20
Test: T-CDSN-02, T-CDSN-03, T-CDSN-06
Aktor: User (login wajib; guest tidak boleh sampai ke sini)
Breakpoint: TABLET 926 px.
Halaman: 01 - Storefront (Guest & User)

TATA LETAK — TIGA KOLOM
Panel tool kiri 280 px · canvas tengah di latar Blush Light ·
panel properti kanan 280 px (lihat CMP-22).
Di atas panel kanan: "Simpan sebagai Draft" (Ghost, ikon save) dan
"Preview Desain" (Primary, ikon eye).

HEADER EDITOR (hanya-baca)
nama produk · varian · jumlah · MOQ · label SLA.
Varian dan jumlah TIDAK bisa diubah di sini.

PANEL TOOL KIRI
• Tambah Teks (ikon type)
• Unggah Gambar (ikon upload), keterangan "JPG/PNG maks 5 MB"
• Template (ikon layers)
• Lapisan (ikon layers)

CANVAS TENGAH
Frame putih radius 24. Area cetak dengan garis batas jelas (satu gaya garis,
pakai konsisten). Elemen terpilih menampilkan handle. Semua elemen di dalam
batas cetak.

PANEL PROPERTI KANAN
posisi · ukuran · warna · font · rotasi · lapisan naik/turun · hapus
(ikon trash-2, Destructive).

CATATAN FONT — KRITIS
Daftar font editor adalah TBD-06, masih terbuka.
JANGAN memakai font picker bebas. Gambar kontrolnya sebagai dropdown tertutup
berlabel "Font" dengan satu nilai terpilih, plus anotasi:
"Daftar font menunggu keputusan TBD-06".

PANEL LAPISAN
Daftar elemen dengan ikon per jenis (type untuk teks, image untuk gambar) dan
tombol mata eye / eye-off.

STATE REVISI
Catatan revisi Admin tampil di ATAS canvas dengan nomor putaran, contoh
"Revisi ke-2". Gambar sebagai state terpisah.

TEKS WAJIB (persis)
• Toast simpan: "Desainmu sudah disimpan sebagai draft."
• Keluar area cetak: toast + ikon triangle-alert, elemen kembali ke posisi
  valid terakhir
• "Resolusi gambar rendah, hasil cetak mungkin kurang tajam"
• Error unggah: pesan spesifik per sebab (tipe tidak valid / ukuran > 5 MB)

ATURAN
• TIDAK ADA tombol Tambah ke Keranjang di editor.
• Gambar <200×200 px tetap diizinkan, hanya diberi peringatan.
• Canvas diperbarui dalam 500 ms (NFR-PRF-02) — anotasi, bukan angka di UI.

STATE (4 frame)
1. Default — dua elemen di canvas (satu teks terpilih, satu gambar)
2. Revisi — catatan revisi + "Revisi ke-2" di atas canvas
3. Loading skeleton canvas
4. Error unggah (tipe/ukuran tidak valid)

HINDARI: menumpuk panel sampai tidak terbaca. Kalau tiga kolom sempit di 926 px,
perkecil padding — jangan mengubah lebar 280 px.
```

---

## 4. S-CDSN-02 — Preview Desain

Dasar: `SCREEN-SPECIFICATION.md` §7 · prompt asli A4 companion.

> **Status 15 Des 2026: 3 frame sudah ada.** Hasil audit (`25:2200`,
> `25:3525`, `25:3930`):
>
> Sudah benar: render besar di tengah · detail Nama Produk / Varian / Jumlah /
> Harga Satuan / Total Harga · baris estimasi SLA · "Edit Lagi" +
> "Tambahkan ke Keranjang" bersebelahan · error preview dengan ajakan
> memeriksa elemen.
>
> Yang perlu diperbaiki:
>
> 1. **State "sukses tambah keranjang" belum ada** (§7 State
>    mencantumkannya: toast sukses + tautan `Lihat Keranjang`). Ini state
>    terpenting untuk alur C-CDS-01, justru yang hilang.
> 2. **State Loading masih memuat isi asli.** Frame "5. Loading Preview"
>    memuat teks harga, detail, dan tombol yang sama dengan Default (39 teks
>    vs 40). Skeleton harus menggantikan isi, dan kedua tombol disabled.
> 3. **Label FR/UC berlebih.** Frame menyebut
>    `FR-CDSN-04, FR-CDSN-06 · UC-19 · T-CDSN-04, T-CDSN-06`. Menurut §7 dan
>    §23 Keterlacakan, S-CDSN-02 hanya `FR-CDSN-04 · UC-19 · T-CDSN-04`.
>    FR-CDSN-06 adalah SLA — kalau memang mau ditampilkan di sini, tambahkan
>    juga ke §7 dan §23, karena itu perubahan dokumen.
> 4. **Legenda state mencampur dua layar** (`4. Preview Default`,
>    `5. Loading Preview`, `6. Error Preview` plus milik editor).

```text
TUGAS DESAIN — S-CDSN-02 Preview Desain
FR: FR-CDSN-04
UC: UC-19
Test: T-CDSN-04
Aktor: User
Breakpoint: TABLET 926 px.
Halaman: 01 - Storefront (Guest & User)

TATA LETAK
Render besar di tengah dalam frame putih radius 24.
Detail produk / varian / jumlah / harga di samping ATAU di bawah render —
pilih satu, jangan dua-duanya.
Di bawah render, dua tombol bersebelahan:
• "Edit Lagi" (Secondary, ikon arrow-left) — kembali ke editor, elemen utuh
• "Tambahkan ke Keranjang" (Primary, ikon shopping-cart)

INI SATU-SATUNYA JALAN "Tambah ke Keranjang" untuk produk custom.

ATURAN
• Preview menampilkan template plus elemen sedekat mungkin dengan hasil cetak.
• Rendering maksimal 5 detik (NFR-PRF-03).
• Saat merender: skeleton CMP-11 dengan frame yang sama — BUKAN spinner.
• Preview gagal: error jelas yang meminta User memeriksa elemen desainnya lagi.
• Setelah berhasil menambah ke keranjang: toast sukses + tautan "Lihat Keranjang".

STATE (4 frame)
1. Default — preview berhasil, dua tombol aktif
2. Loading — skeleton CMP-11 di frame putih yang sama
3. Error preview gagal
4. Sukses tambah keranjang — toast + "Lihat Keranjang"
```

---

## 5. S-CDSN-03 — Daftar Draft Desain

Dasar: `SCREEN-SPECIFICATION.md` §8. Status di dokumen: **disetujui 14 Des 2026**.

Tiga keputusan sudah diambil — jangan dikarang ulang:

1. **Tempat daftar:** di Profil User, `/profile/drafts`.
2. **Draft yang sudah masuk keranjang/checkout:** tetap tampil, tanpa penanda
   tambahan. Status tetap hanya `Draft` / `Perlu Revisi`.
3. **Batas jumlah draft:** tidak ada. Urutkan dari yang terakhir diubah, tanpa
   paginasi dan tanpa kedaluwarsa.

```text
TUGAS DESAIN — S-CDSN-03 Daftar Draft Desain
FR: FR-CDSN-02 (bagian draft)
UC: UC-17
Test: T-CDSN-02 (bagian draft)
Aktor: User
Breakpoint: TABLET 926 px.
Halaman: Profil User — /profile/drafts

ISI
• Kartu draft: thumbnail preview · nama produk · varian · tanggal terakhir
  diubah · status draft ("Draft" / "Perlu Revisi").
• Urutkan dari yang terakhir diubah. Tidak ada batas jumlah, jadi tidak ada
  kuota, counter "x/y", paginasi, atau tanggal kedaluwarsa.
• Draft yang sudah masuk keranjang/checkout tetap tampil apa adanya — tanpa
  badge "Di Keranjang" dan tanpa status baru.
• Aksi per kartu:
  "Lanjutkan Desain" (Primary, ikon pencil) → membuka S-CDSN-01 dengan
  elemen utuh
  "Hapus Draft" (Ghost, ikon trash-2) → modal konfirmasi CMP-09
• Empty state: "Belum ada draft desain" + aksi "Buat Desain Kustom"
  (menuju Katalog dengan filter Custom)
• Loading skeleton kartu; gambar hilang memakai CMP-18.

DILARANG
• Mengarang batas jumlah draft, kuota, atau tanggal kedaluwarsa.
• Memakai status selain "Draft" dan "Perlu Revisi".
• Menambah badge atau label "Di Keranjang".
• Menambah kolom di luar daftar di atas.

STATE (4): Default (≥2 kartu) · Kosong · Loading skeleton · Modal Hapus Draft.
```

---

## 6. S-ADM-S-01 — Dashboard Admin SCM (OPSIONAL)

Dasar: `SCREEN-SPECIFICATION.md` §18 · prompt asli C1.

```text
TUGAS DESAIN — S-ADM-S-01 Dashboard Admin SCM
FR: FR-DASH-02 (OPSIONAL)
UC: UC-55
Test: T-DASH-02
Aktor: Admin SCM
Breakpoint: TABLET 926 px.
Halaman: 03 - Admin SCM

Gaya admin: polos dan fungsional, sidebar gelap (Deep Maroon), tanpa hero dan
tanpa ilustrasi dekoratif. Harus terlihat jelas beda dari storefront.

ISI — semua kartu ringkasan, setiap kartu adalah tautan
1. Ringkasan stok: Aman / Menipis / Habis — chip CMP-07 + jumlah varian per
   status → menaut ke S-ADM-S-02
2. Daftar varian "Menunggu Stok Awal" (varian baru mulai dari 0) dengan tombol
   "Input Stok Awal" (ikon plus) → S-ADM-S-02
3. Ringkasan PO → S-ADM-S-03
4. Ringkasan keuangan → S-ADM-S-04

ATURAN
• Dashboard ini OPSIONAL. Kalau tidak dibangun, login Admin SCM tetap berhasil
  dan mendarat di S-ADM-S-02. Jangan memblokir login karena dashboard belum ada.
• Tersedia = Fisik − Direservasi. Di dashboard cukup agregat status, bukan
  kolom per SKU.

DILARANG
• Menambah grafik penjualan, target, atau KPI yang tidak ada di §18.
• Memakai nama menu baru di sidebar.

STATE (3): Default (ada data) · Loading skeleton kartu · Kosong (belum ada
varian/PO sama sekali — kartu tetap tampil dengan angka 0, bukan hilang).
```

---

## 7. S-ADM-S-04 — Laporan Keuangan Sederhana (OPSIONAL)

Dasar: `SCREEN-SPECIFICATION.md` §21 · prompt asli C4.

```text
TUGAS DESAIN — S-ADM-S-04 Laporan Keuangan Sederhana
FR: FR-SCM-05 (OPSIONAL)
UC: UC-53
Test: T-SCM-05
Aktor: Admin SCM
Breakpoint: TABLET 926 px.
Halaman: 03 - Admin SCM

INI LAPORAN YANG DIHITUNG, BUKAN TABEL DI DATABASE.
Tulis itu sebagai anotasi di frame.

ISI
• Filter tanggal (CMP-02 + ikon calendar): dari – sampai
• Empat kartu ringkasan:
  Pemasukan — dari pesanan berstatus Lunas
  Pengeluaran — dari PO yang sudah selesai, memakai jumlah aktual diterima
  Laba Kotor
  Nilai Persediaan
• Tabel rekap per periode: OPSIONAL, hanya kalau membantu membaca. Laporan
  tetap dihitung, bukan tabel yang disimpan.
• Tombol "Unduh PDF" (ikon download, Primary)

DILARANG
• Format ekspor Excel — itu usulan, bukan SRS.
• Field "Harga Beli Terakhir" — tidak ada di SRS sebagai field laporan.
• Menyebut angka pajak, diskon, atau biaya yang tidak ada di dokumen.

TEKS WAJIB
• "Tidak ada transaksi pada periode ini"
• "Unduh PDF"

STATE (3): Default (ada transaksi) · Kosong (periode tanpa transaksi) ·
Loading skeleton kartu ringkasan.
```

---

## 8. S-ADM-E — Pelabelan 21 frame + gambar E-05

**Pelabelan: SELESAI 15 Des 2026.** 21 frame Admin Ecommerce sudah diberi nama
`S-ADM-E-0N · … · TABLET · State` dan terverifikasi 0 frame bernama generik.
Hasil pemetaan bukti:

| Kode | Frame | Isi |
|---|---|---|
| S-ADM-E-02 | 7 | Daftar Produk, Kosong, Loading, Modal Nonaktifkan, Form Produk Custom, Form Produk Jadi, Form Error Validasi |
| S-ADM-E-03 | 7 | Daftar Antrean, Kosong, Loading, Error, Detail Pemeriksaan, Modal Setujui, Modal Minta Revisi |
| S-ADM-E-04 | 7 | Daftar Pesanan, Kosong, Loading, Detail Diproses/Input Resi, Modal Input Resi, Detail Dikirim/Selesai, Modal Batalkan Pesanan |
| S-ADM-E-01 | 0 | OPSIONAL — tidak dipaksa ada |
| S-ADM-E-05 | **0** | **WAJIB (FR-CKOT-04) → §8.3** |

### 8.1 Tanda pengenal per layar (dari §13–§17)

| Kode | Layar | Tanda yang paling kuat |
|---|---|---|
| S-ADM-E-01 | Dashboard Admin Ecommerce — OPSIONAL<br>FR-DASH-01 · UC-54 · T-DASH-01 | kartu ringkasan tugas (validasi menunggu + jumlah), ringkasan pesanan per status, ringkasan penjualan. Angka 0 tetap tampil, bukan kartu hilang |
| S-ADM-E-02 | Kelola Produk, Varian & Template Desain<br>FR-PROD-01/02/03, FR-CDSN-01/07 · UC-09–11, 15, 16 | tabel produk: Nama, Kategori, Jenis (Jadi/Custom), Harga, Stok Tersedia **hanya-baca**, Status; form produk; tabel varian; modal kategori; template; SLA. **Tidak ada input stok** |
| S-ADM-E-03 | Validasi Desain Custom<br>FR-CDSN-05 · UC-21–23 · T-CDSN-05 | tabel antrean: Preview, Produk, User, Waktu Submit, Hari Menunggu, Status, Aksi; flag "Terlambat Divalidasi" (triangle-alert); detail dua kolom: viewer kiri + panel keputusan kanan; tombol **Setujui (Maroon, bukan hijau)** dan Minta Revisi (catatan wajib); riwayat validasi |
| S-ADM-E-04 | Antrian Pesanan, Produksi & Pengiriman<br>FR-ORDR-03/04/06 · UC-37–39, 42 | tabel pesanan: Nomor Pesanan, User, Total, Status, Tanggal, Aksi; nomor invoice (mis. `INV-20261208-0042`); "Unduh Work Order"; ubah status produksi; "Input Resi". Tanda terkuat: menu "Pesanan", "Daftar Pesanan", "Kelola Pesanan", "Detail Diproses / Input Resi" |
| S-ADM-E-05 | Pengaturan Kurir & Kelola Voucher<br>FR-CKOT-04 (WAJIB), FR-CKOT-03 (OPSIONAL) | daftar layanan kurir (nama, layanan, toggle Aktif/Nonaktif); alamat asal pengiriman dengan autocomplete; tabel voucher (Kode, Tipe Nominal/Persentase, Syarat, Periode, Kuota, Status) |

Bukti yang sudah terbaca dari 21 frame itu sejauh ini: `Pesanan`,
`Daftar Pesanan`, `Kelola Pesanan`, `Detail Diproses / Input Resi`,
`INV-20261208-0042`. Itu menunjuk kuat ke **S-ADM-E-04**, tapi belum cukup
untuk 21 frame lainnya.

### 8.2 Langkah kerja

```text
TUGAS — Pelabelan 21 frame Admin Ecommerce (rename saja)

SIFAT TUGAS: mengubah NAMA FRAME. Tidak menggambar ulang, tidak memindahkan,
tidak mengganti warna, tidak mengubah teks di dalam frame.

TAHAP 1 — PEMETAAN (baca saja, belum menulis)
Untuk setiap frame, kumpulkan teks yang terbaca di dalamnya, lalu cocokkan
dengan tabel di §8.1. Jangan mencocokkan dari nama frame — 21 frame itu
semuanya bernama "Storefront (User - Guest)".

Keluarkan tabel:
| frame id | lebar | teks bukti (maks 3) | dugaan kode | keyakinan (tinggi/sedang/rendah) |

Laporkan juga:
• kode S-ADM-E-xx yang TIDAK punya frame sama sekali
• frame yang tidak bisa dipetakan (tulis "?" dan keyakinan rendah)
• jumlah frame per kode

TAHAP 2 — RENAME
• Nama baru: "S-ADM-E-0N · <Nama Layar> · TABLET · <State>"
  State hanya ditulis kalau terbaca jelas dari isi frame. Kalau tidak jelas:
  hilangkan bagian state, jangan menebak.
• Frame yang tidak terpetakan JANGAN diberi kode karangan. Beri nama
  "S-ADM-E-? · TIDAK TERPETAKAN · <teks bukti terkuat>" supaya kelihatan
  sebagai utang.
• Simpan daftar pasangan (nama lama → nama baru).

LARANGAN
• Mengubah isi, warna, ukuran, atau posisi node apa pun.
• Menggambar frame baru untuk menambal kode yang hilang.
• Memberi kode berdasarkan urutan frame, bukan berdasarkan bukti.
```

Sesudah itu baru kolom **Figma HF** di `SCREEN-SPECIFICATION.md` §2 dan di
`§13–§17` bisa diisi. Itu perubahan dokumen — lakukan terpisah, karena itu
source of truth.

### 8.3 S-ADM-E-05 — Pengaturan Kurir & Ongkir (WAJIB, 0 frame)

Sumber: `SCREEN-SPECIFICATION.md` §17 · prompt asli B5.
**Kenapa ini tidak boleh dilewati:** FR-CKOT-04 bertanda WAJIB, dan S-CKOT-01
yang sudah ada menghitung ongkir dari layanan kurir yang belum pernah
didefinisikan di file ini.

```text
TUGAS DESAIN — S-ADM-E-05 Pengaturan Kurir & Ongkir
FR: FR-CKOT-04 (WAJIB) · FR-CKOT-03 (OPSIONAL)
UC: UC-08, UC-27, UC-28, UC-30 (OPSIONAL)
Test: T-CKOT-04, T-CKOT-03 (OPSIONAL)
Aktor: Admin Ecommerce
Breakpoint: TABLET 926 px.
Halaman: 02 - Admin Ecommerce

Gaya admin: sidebar Deep Maroon, tanpa hero, tanpa ilustrasi dekoratif.

ISI — KURIR & ONGKIR (WAJIB)
• Tabel layanan kurir: Nama Kurir, Layanan, Status (toggle Aktif/Nonaktif).
  Daftar kurir/layanan BERASAL DARI RajaOngkir (SRS SI-02 dan DP-02:
  "RajaOngkir → Sistem: daftar lokasi, kurir/layanan, tarif"). Admin
  TIDAK membuat layanan: ia hanya menyalakan atau mematikan baris yang
  sudah ada. Karena itu TIDAK ADA tombol tambah, TIDAK ADA form nama
  kurir / layanan yang diketik bebas — nama karangan tidak punya kode
  kurir di API sehingga ongkir tidak bisa dihitung.
  Dasar: User Story FR-CKOT-04 AC #2 "Daftar kurir dan layanan yang
  didukung layanan kurir tampil · Admin mengaktifkan kurir/layanan".
• Alamat asal pengiriman: kolom "Cari lokasi (kecamatan/kelurahan)"
  (CMP-02, ikon search) yang menampilkan hasil pencarian dan satu hasil
  TERPILIH berlabel lengkap, plus kolom "Alamat Jalan" terpisah. Lokasi
  TIDAK boleh diketik bebas; alamat tanpa lokasi terpilih tidak dapat
  disimpan (FR-CKOT-04 AC #1). Ini titik asal hitung ongkir di S-CKOT-01.
• Menonaktifkan layanan terakhir → DITOLAK, dengan pesan spesifik. Jangan
  biarkan toggle-nya mati lalu ditolak belakangan; tahan di titik itu.

ISI — VOUCHER (OPSIONAL, FR-CKOT-03)
• Tabel voucher (CMP-14): Kode, Tipe (Nominal/Persentase), Syarat, Periode,
  Kuota, Status, Aksi
• Form tambah/ubah voucher · kartu voucher (CMP-16) sebagai preview
• Kalau voucher tidak dibangun: JANGAN digambar setengah jadi. Buang
  seluruh blok voucher, jangan biarkan tabel kosong.

STATE (4 frame; 3 saja kalau voucher tidak dibangun)
1. Default — ada ≥2 layanan kurir aktif + alamat asal terisi
2. Tidak ada kurir aktif — banner blokir Amber (ikon triangle-alert) +
   aksi aktifkan kurir. Ini kondisi AWAL sebelum ada layanan diaktifkan,
   bukan hasil menonaktifkan yang terakhir (yang ditolak di titik toggle,
   lihat FR-CKOT-04 AC #4).
3. Modal konfirmasi nonaktifkan layanan kurir
4. Voucher kosong — empty state (hanya kalau FR-CKOT-03 dibangun)

DILARANG
• Mengarang nama kurir, tarif, atau berat yang tidak ada di dokumen.
• Menambah field ongkir per kg / per wilayah kalau tidak ada di §17.
• Memakai status "Diproses Distributor".
```

---

## 9. Lintas peran §22 — 403, Sesi Berakhir, Notifikasi

Dasar: `SCREEN-SPECIFICATION.md` §22. Belum pernah ada prompt untuk ini.

```text
TUGAS DESAIN — Layar lintas peran (403, Sesi Berakhir, Notifikasi)
Dasar: SCREEN-SPECIFICATION.md §22
Aktor: ketiga role (User, Admin Ecommerce, Admin SCM)
Breakpoint: TABLET 926 px
Halaman: 01 - Storefront (Guest & User), sebagai frame rujukan.
Kalau ingin halaman terpisah ("04 - Lintas Peran"), putuskan dulu.

Ini BUKAN empat layar baru yang berdiri sendiri: ini komponen + satu contoh
pemakaian, supaya semua layar lain merujuk ke bentuk yang sama.

A. 403 Akses Ditolak
Ikon lock 24 px · judul "Akses Ditolak" (Fraunces) · satu paragraf penjelasan
singkat · satu tombol "Kembali ke Halaman Utama" yang tujuannya mengikuti role
(User → beranda; Admin Ecommerce → S-ADM-E-04; Admin SCM → S-ADM-S-02).
Tampil saat User membuka /admin/*, atau Admin membuka URL role lain.

B. Sesi Berakhir
Dua bentuk dalam satu frame, diberi label:
• toast: "Sesi Anda telah berakhir, silakan login kembali"
• halaman login dengan pesan yang sama + return URL ke halaman sebelumnya
  kalau aman. Kalau tidak aman, jangan tampilkan tautan kembali.

C. Notifikasi
• Ikon bell + badge jumlah belum dibaca di header/sidebar
• Daftar notifikasi: ikon per jenis (circle-check sukses, triangle-alert
  peringatan, info info), waktu WIB, tautan ke layar detail yang tepat
Aturan: notifikasi tanpa layar tujuan bukan navigasi yang lengkap — jangan
menggambar notifikasi yang tidak punya halaman tujuan.

D. Empty State umum (CMP-10)
Satu frame contoh: ilustrasi hadiah lembut, judul Fraunces, satu baris
pendukung, satu aksi utama. Rujukan untuk semua empty state lain.

DILARANG
• Menambah jenis notifikasi atau status yang tidak ada di §22.
• Memakai emoji sebagai ikon.
• Menaruh badge notifikasi di layar yang tidak punya daftar notifikasi.
```

---

## 10. Batasan yang harus kamu sadari sebelum mulai

| Hal | Kondisi | Akibat |
|---|---|---|
| Breakpoint | file hanya punya 768 & 926 px, nol mobile, nol ≥1024 | semua layar berstatus **belum lengkap** menurut `AI-DESIGN-INSTRUCTIONS.md` §7 |
| TBD-06 | daftar font editor belum diputuskan | S-CDSN-01 digambar dengan dropdown tertutup + anotasi |
| FR-ORDR-05 | rating & ulasan | blok rating hanya muncul kalau fitur ini dibangun, kalau tidak: jangan digambar |
| SOFT 100 | tidak tersedia di akun | Fraunces SemiBold sebagai pengganti, dicatat di frame |
| Token | 0 variable, 0 text style, 0 component | warna masih hardcoded; layar baru sebaiknya memakai Variable supaya tidak menambah utang |
| Status "Diproses Distributor" | tidak ada di SRS | dilarang di semua layar |
| Hex nyelip | `#757575` (62 node), `#FDECEA`, `#FBF1DD`, `#EAF0F6`, `#EAF3EE`, `#000000` | belum token; bukan bagian dokumen ini, tapi akan terus menumpuk kalau tidak dibereskan |
| Font nyelip | `Cousine` di 8 node teks | dilarang oleh `DESIGN-SYSTEM`; perlu diganti |

---

## 11. Checklist setelah satu layar selesai

1. Nama frame mengikuti pola `S-XXX-NN · Nama · TABLET · State`.
2. Label `S-… · FR-… · UC-… · T-…` tertulis di dalam frame.
3. Semua state yang diminta ada (bukan hanya Default).
4. Tidak ada hex lepas — setiap warna terikat Variable.
5. Tidak ada Inter / DM Sans / Cousine / emoji.
6. Isi kolom **Figma HF** di `SCREEN-SPECIFICATION.md` §2 untuk layar itu.
7. Baru setelah itu lanjut ke layar berikutnya — satu layar per putaran.
