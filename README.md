# Nichibag — Marketplace Toko Nichibag

Marketplace tas dengan desain kustom 2D dan integrasi rantai pasok (SCM). Dibangun dengan Laravel 13, PostgreSQL, Blade, Tailwind CSS 4, dan Vite.

## Prasyarat

- PHP 8.3+ (disarankan 8.5) dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `dom`
- Composer
- Node.js 22+ dan npm
- PostgreSQL 15+ (disarankan 18)

## Cara Menjalankan

### 1. Ambil kode dan pasang dependensi

```bash
git clone https://github.com/Dhikasync/Ecommerce_2dCustom_with_SCM.git
cd Ecommerce_2dCustom_with_SCM
composer install
npm install
```

### 2. Siapkan `.env`

Salin file contoh, lalu buat application key:

```bash
copy .env.example .env    # Windows
cp .env.example .env      # Linux/macOS
php artisan key:generate
```

Sesuaikan bagian database di `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=nichibag_db
DB_USERNAME=postgres
DB_PASSWORD=isi_password_postgres_anda
```

Opsional, isi jika ingin memakai fitur ongkir dan pembayaran:

```env
RAJAONGKIR_API_KEY=
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
```

### 3. Buat database

Buat dua database PostgreSQL:

```sql
CREATE DATABASE nichibag_db;
CREATE DATABASE nichibag_test;
```

`nichibag_db` dipakai aplikasi, sedangkan `nichibag_test` dipakai test otomatis.

### 4. Migrasi, data demo, dan storage

```bash
php artisan migrate
php artisan db:seed --class=DemoSeeder
php artisan storage:link
```

`DemoSeeder` menyiapkan alamat toko, katalog produk, dan dua akun Admin demo.

### 5. Build aset dan jalankan server

```bash
npm run build
php artisan serve
```

Buka:

- Toko: http://127.0.0.1:8000
- Login Admin: http://127.0.0.1:8000/admin/login

Untuk pengembangan frontend dengan hot reload, jalankan `npm run dev` di terminal terpisah dan biarkan `php artisan serve` tetap berjalan.

## Akun Demo

| Peran | Email | Password |
| --- | --- | --- |
| Admin Ecommerce | `admin@nichibag.test` | `password` |
| Admin SCM | `scm@nichibag.test` | `password` |

## Scheduler (Opsional)

Beberapa proses otomatis (kedaluwarsa pembayaran, pengingat, konfirmasi pesanan) dijadwalkan lewat Laravel scheduler. Saat pengembangan lokal:

```bash
php artisan schedule:work
```

Di server, cukup tambahkan cron:

```bash
* * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
```

## Menjalankan Test

```bash
php artisan test
vendor/bin/pint --test
```

Di Windows, Pint dapat dijalankan dengan `vendor\bin\pint --test`.

Test memakai database `nichibag_test` sesuai pengaturan `phpunit.xml`.
