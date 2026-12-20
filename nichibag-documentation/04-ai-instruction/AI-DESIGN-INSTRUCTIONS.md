# AI-DESIGN-INSTRUCTIONS — Toko Nichibag Marketplace

**Folder:** `nichibag-documentation/04-ai-instructions/`
**Versi:** 1.0 — 8 Desember 2026
**Status:** Selesai, siap dipakai untuk Figma Make dan OpenCode. Menunggu cek ANDHIKA.
**Sumber:** Semua file di `nichibag-documentation/` 01–03, SRS v1.5, `PROJECT-CONTEXT.md` §8 (urutan bangun), `TRACEABILITY-MATRIX.md` §5 (cara memakai matriks).

**Untuk siapa dokumen ini:** untuk AI yang diminta menggambar di Figma (Figma Make) atau slicing ke Blade (OpenCode), dan untuk ANDHIKA saat menulis prompt ke AI itu. Dokumen ini bukan untuk thesis prose — thesis prose ada di system design yang terpisah.

**Aturan paling penting:** AI tidak boleh mengarang FR, status, field, atau aturan baru. Kalau satu hal tidak ada di dokumen ini atau di SRS, AI harus berhenti dan bertanya, bukan mengarang dan melanjutkan. Lihat §6.

---

## 1. Urutan baca — sebelum menggambar atau menulis code

AI harus membaca dokumen dalam urutan ini, dan tidak boleh melompati satu pun sebelum mulai:

1. `01-project-foundation/PROJECT-CONTEXT.md` — apa proyek ini, siapa aktornya, apa yang di luar scope, urutan bangun.
2. `01-project-foundation/USER-ANALYSIS.md` — siapa Guest / User / Admin Ecommerce / Admin SCM, apa yang boleh dan tidak boleh mereka lihat.
3. `01-project-foundation/TRACEABILITY-MATRIX.md` — FR → UC → Screen → Test untuk tugas yang sedang dikerjakan. Cari baris FR-nya, catat UC dan Screen-nya.
4. `02-ux-research/USER-FLOW.md` — flow yang sedang dikerjakan, termasuk jalur alternatif dan apa yang terjadi kalau gagal.
5. `02-ux-research/INFORMATION-ARCHITECTURE.md` — di mana layar ini tinggal di peta situs, dan apa navigasinya.
6. `03-ui-design/DESIGN-SYSTEM.md` — token warna, tipografi, layout, motif, Motion, skeleton, placeholder, dan ikon Lucide.
7. `03-ui-design/COMPONENT-SPECIFICATION.md` — komponen yang dipakai di layar ini, dengan ID `CMP-…`.
8. `03-ui-design/SCREEN-SPECIFICATION.md` — spesifikasi layar ini, dengan ID `S-…`.
9. `03-ui-design/INTERACTION-GUIDELINES.md` — micro-interactions untuk layar ini.
10. `03-ui-design/RESPONSIVE-GUIDELINES.md` — perilaku layar ini di Mobile / Tablet / Desktop.
11. `03-ui-design/ACCESSIBILITY.md` — cek aksesibilitas untuk layar ini.
12. `04-ai-instructions/DESIGN-CONSTRAINTS.md` — batasan yang tidak boleh dilanggar (baca bersama dokumen ini).
13. `04-ai-instructions/MASTER-PROMPT.md` — prompt siap pakai untuk tugas yang sedang dikerjakan.

**Kalau AI tidak bisa membaca satu dokumen di atas** (misal file tidak ada di konteks), AI harus bilang dokumen mana yang tidak bisa dibaca, dan berhenti — jangan menebak isinya dari nama file.

---

## 2. Cara kerja — satu tugas, satu Screen, satu FR

1. **Satu tugas = satu Screen.** Jangan meminta AI membangun dua Screen sekaligus dalam satu prompt. Contoh yang benar: `Buatkan S-KTLG-01 Katalog Produk`. Contoh yang salah: `Buatkan semua halaman storefront`.
2. **Sebutkan FR-nya secara eksplisit di prompt.** Contoh: `FR-KTLG-01, FR-KTLG-03, UC-12, UC-14`. AI harus bisa menunjukkan di mana setiap FR itu dipenuhi di hasil kerjanya.
3. **WAJIB dulu, OPSIONAL kemudian.** Jangan membangun Screen OPSIONAL sebelum Screen WAJIB yang menjadi prasyaratnya selesai. Daftar OPSIONAL: FR-CKOT-02, FR-CKOT-03, FR-PAYM-04, FR-ORDR-02, FR-ORDR-05, FR-ORDR-06, FR-SCM-04, FR-SCM-05, FR-DASH-01, FR-DASH-02.
4. **Figma dulu, Blade kemudian, untuk satu Screen.** Gambar frame Figma untuk Screen itu, cek dengan ANDHIKA, lalu slicing ke Blade dengan OpenCode memakai frame itu sebagai rujukan. Jangan slicing dari deskripsi teks saja tanpa frame.
5. **Satu micro-step, lalu berhenti.** Setelah satu Screen selesai, AI berhenti dan menunggu ANDHIKA mengecek. Jangan melanjutkan ke Screen berikutnya tanpa `next` dari ANDHIKA.
6. **Jangan menyajikan partial set sebagai complete.** Kalau satu Screen belum selesai (misal mobile belum digambar, atau satu state belum dibuat), AI harus bilang apa yang belum selesai — jangan mengklaim Screen itu selesai.

---

## 3. Instruksi untuk Figma Make

**Prompt yang dipakai:** A1–C4 di `TRACEABILITY-MATRIX.md` §2, dengan koreksi 8 Des 2026 yang sudah dimasukkan ke `SCREEN-SPECIFICATION.md` §2. Jangan memakai prompt Figma Make asli dari `nichibag_ui_design_system_figma_make_prompts.md` tanpa koreksi itu — prompt asli memakai palet Crimson, token ganda, dan beberapa status / field yang tidak ada di SRS.

**Yang harus ada di setiap prompt Figma Make:**
- ID Screen (`S-…`), nama layar, aktor, FR dan UC.
- Token dari `DESIGN-SYSTEM.md` (Maroon `#7B1C2E`, Fraunces + Plus Jakarta Sans + Caveat, radius, shadow).
- Komponen dari `COMPONENT-SPECIFICATION.md` (ID `CMP-…`).
- Ikon Lucide dari `DESIGN-SYSTEM.md` §13 (nama kanonis, bukan nama lama).
- Layout Mobile / Tablet / Desktop (lihat `RESPONSIVE-GUIDELINES.md`).
- State yang harus digambar: default, loading (skeleton), kosong (empty state), error. Jangan hanya menggambar state default.
- Bahasa Indonesia untuk semua copy UI.

**Yang tidak boleh dilakukan Figma Make:**
- Mengganti token warna, font, atau radius dengan yang lain karena terlihat bagus.
- Menambahkan field, tombol, atau status yang tidak ada di `SCREEN-SPECIFICATION.md`.
- Menggambar ulang frame dari awal kalau frame itu sudah ada — warnai ulang dan ubah bentuknya ke sistem ini, dengan konten dan urutan yang sama.
- Mengklaim pemetaan HF ke `S-…` sudah benar tanpa dicek — pemetaan HF1–HF12 masih perlu diverifikasi langsung di Figma.

**Setelah Figma Make selesai:**
- Tulis di frame itu FR dan UC yang dipenuhinya.
- Cek frame itu terhadap `SCREEN-SPECIFICATION.md` § yang relevan, dan laporkan apa yang tidak sesuai — jangan menyembunyikan ketidaksesuaian.
- Tunggu ANDHIKA mengecek sebelum slicing ke Blade.

---

## 4. Instruksi untuk OpenCode (slicing ke Blade)

**Prasyarat:** frame Figma untuk Screen itu sudah selesai dan sudah dicek ANDHIKA. Jangan slicing dari deskripsi teks saja.

**Prompt slicing harus berisi:**
1. ID Screen (`S-…`) dan nama layar.
2. FR dan UC yang dipenuhi layar itu.
3. Frame Figma yang dirujuk (lewat MCP Figma — sebutkan nama frame dan ID-nya kalau ada).
4. Komponen Blade yang dipakai (ID `CMP-…` dan nama komponen usulan di `COMPONENT-SPECIFICATION.md`, misal `<x-button>`, `<x-product-card>`).
5. Token CSS variables dari `DESIGN-SYSTEM.md` §11 — jangan hardcode hex di Blade view.
6. Ikon Lucide (nama kanonis) dan Motion vanilla JS — pasang sekali di layout utama, bukan per halaman.
7. Rute (usulan) dari `SCREEN-SPECIFICATION.md` dan `INFORMATION-ARCHITECTURE.md` — cek ke `routes/web.php` di repo, dan kalau berbeda, perbarui dokumen, jangan mengarang rute baru.
8. Test yang harus lolos (ID `T-…` dari `TRACEABILITY-MATRIX.md` §3 untuk FR itu).

**Aturan slicing:**
- Satu Screen, satu branch, satu PR — mengikuti Git workflow di `AGENTS.md` (branch + PR ke main, merge hanya kalau CI hijau, lalu hapus branch).
- TDD dulu untuk logika yang bisa dites (lihat `PROJECT-CONTEXT.md` §8 dan AGENTS.md) — jangan menulis code produksi dulu lalu test belakangan untuk logika bisnis.
- Jangan menulis code untuk Screen OPSIONAL sebelum Screen WAJIB yang menjadi prasyaratnya selesai dan CI hijau.
- Jangan menambahkan field, status, atau tombol baru yang tidak ada di `SCREEN-SPECIFICATION.md`. Kalau OpenCode mengusulkan yang baru, tolak dan minta sumber FR-nya.
- Jangan mengubah token, komponen, atau layout yang sudah ada di `DESIGN-SYSTEM.md` / `COMPONENT-SPECIFICATION.md` dari dalam satu slicing — kalau perlu perubahan sistem, perbarui dokumen sistem dulu, lalu slicing.
- Periksa hasil slicing terhadap `SCREEN-SPECIFICATION.md` dan `ACCESSIBILITY.md` §8 sebelum menyebut selesai.

**Yang harus dicek OpenCode sebelum menyebut selesai:**
- [ ] Semua FR untuk Screen itu dipenuhi, dan bisa ditunjukkan di mana.
- [ ] Semua state ada: default, loading (skeleton), kosong, error.
- [ ] Mobile / Tablet / Desktop semua bisa dipakai (cek di tiga ukuran di `RESPONSIVE-GUIDELINES.md` §7).
- [ ] Aksesibilitas: focus ring, label, `aria-label` untuk tombol ikon-saja, kontras, reduced motion.
- [ ] Tidak ada hardcode hex, tidak ada ikon emoji, tidak ada library animasi / ikon lain.
- [ ] Test untuk FR itu lolos (atau, kalau test UI belum dibuat, tuliskan apa yang harus dicek manual).

---

## 5. Instruksi untuk Muse (saat membantu ANDHIKA menulis prompt)

- Bantu ANDHIKA menulis prompt dengan format di §3 / §4, dengan FR, UC, Screen, dan komponen yang sudah diisi — jangan meminta ANDHIKA mengisi sendiri dari nol.
- Kalau ANDHIKA meminta sesuatu yang bertentangan dengan SRS atau dokumen ini, katakan dengan jujur dan tunjukkan sumbernya (file dan baris / ID FR) — jangan jadi yes-man.
- Kalau ANDHIKA meminta AI membangun sesuatu yang OPSIONAL sebelum WAJIB selesai, ingatkan urutannya, tapi ikuti keputusan ANDHIKA kalau dia tetap meminta setelah diingatkan.
- Jangan mengarang prompt yang meminta AI membangun semua Screen sekaligus.

---

## 6. Kalau ada yang tidak jelas — berhenti dan bertanya

AI harus berhenti dan bertanya (ke ANDHIKA, lewat Muse) kalau:

1. **FR tidak ada di SRS.** Jangan mengarang FR baru. Tulis apa yang diminta, dan tanyakan apakah itu harus ditambahkan ke SRS dulu.
2. **Status, field, atau tombol tidak ada di `SCREEN-SPECIFICATION.md`.** Jangan mengarang. Tanyakan apakah itu harus ditambahkan ke spesifikasi dulu.
3. **Dua dokumen bertentangan.** SRS menang atas dokumen ini. Kalau SRS dan `nichibag-documentation/` bertentangan, ikuti SRS dan laporkan pertentangannya.
4. **TBD belum diputuskan.** Daftar TBD yang masih terbuka:
   - TBD-06: daftar font editor — jangan memakai font picker bebas.
   - TBD-03 / AS-12: durasi tautan verifikasi 24 jam dan threshold NFR-PRF-01–04 adalah usulan awal — perlu konfirmasi pemilik produk.
   - Status PO lengkap — `Diproses Distributor` tidak boleh dipakai sebelum ada keputusan tertulis.
   - Format ekspor laporan keuangan selain PDF (misal Excel) — usulan, bukan SRS.
   - S-CDSN-03 Daftar Draft Desain — disetujui ANDHIKA 14 Des 2026: layar di `/profile/drafts`, draft yang sudah di keranjang tetap tampil, tanpa batas jumlah.
   - URL final — cek ke `routes/web.php` di repo.
   - Pemetaan HF1–HF12 ke `S-…` — perlu dicek langsung di Figma.
5. **Data contoh (seed data) tidak ada.** Jangan mengarang nama produk, harga, atau distributor yang terlihat seperti data asli. Pakai data contoh yang jelas-jelas contoh (misal `Produk Contoh 1`, `Rp 10.000`), atau minta ANDHIKA menyediakan data contoh.
6. **Copy UI tidak ada di dokumen.** Jangan mengarang copy yang panjang. Pakai copy dari dokumen ini, atau tulis copy yang singkat dan tandai sebagai usulan yang perlu dicek ANDHIKA.

**Format saat bertanya:** tuliskan apa yang diminta, apa yang tidak jelas, dan apa opsi yang ada (dengan rekomendasi kalau ada) — lalu berhenti dan tunggu jawaban. Jangan melanjutkan dengan tebakan sambil menunggu jawaban.

---

## 7. Larangan — apa yang tidak boleh dilakukan AI

- Mengarang FR, UC, status, field, tombol, atau aturan baru.
- Membangun Super Admin, Kelola Akun Admin, pembayaran manual, atau status `Menunggu Verifikasi`.
- Memberi User akses ke dashboard, atau mencampur menu Admin Ecommerce dan Admin SCM.
- Menambahkan tombol `Tambah ke Keranjang` di editor (S-CDSN-01) — hanya dari Preview (S-CDSN-02).
- Menggabungkan keranjang jadi dan custom, atau checkout gabungan.
- Memakai palet Crimson `#B91C1C` dari draft Figma Make, token warna ganda, atau font DM Sans untuk body.
- Memakai emoji sebagai ikon, ikon gambar sendiri, atau library ikon selain Lucide.
- Memakai library animasi selain Motion (motion.dev), atau menganimasikan harga, hitung mundur, atau error.
- Mengganti foto produk asli dengan kotak abu-abu atau ilustrasi stok — placeholder abu-abu hanya untuk gambar yang hilang / rusak.
- Mengklaim satu Screen selesai kalau mobile belum digambar, satu state belum dibuat, atau test belum lolos.
- Mengubah dokumen SRS, `TRACEABILITY-MATRIX.md`, atau `SCREEN-SPECIFICATION.md` dari dalam satu tugas slicing / gambar — perubahan sistem harus dilakukan sebagai tugas terpisah, dengan revisi yang dicatat.

---

## 8. Checklist akhir — sebelum AI menyebut tugas selesai

- [ ] Dokumen di §1 sudah dibaca, dan FR / UC / Screen sudah disebutkan di prompt dan di hasil.
- [ ] Token, komponen, dan ikon mengikuti `DESIGN-SYSTEM.md` dan `COMPONENT-SPECIFICATION.md` — tidak ada token / komponen / ikon baru yang dikarang.
- [ ] Semua state ada: default, loading (skeleton), kosong, error.
- [ ] Mobile / Tablet / Desktop semua digambar / dibangun.
- [ ] Aksesibilitas di `ACCESSIBILITY.md` §8 sudah dicek (minimal cek keyboard dan kontras).
- [ ] Tidak ada larangan di §7 yang dilanggar.
- [ ] Kalau ada yang tidak jelas, sudah ditanyakan dan dijawab — bukan ditebak.
- [ ] Hasil ditulis dengan FR dan UC yang dipenuhinya, supaya bisa dicek balik ke `TRACEABILITY-MATRIX.md`.
