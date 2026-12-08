<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * NFR-AVL-01 (OPSIONAL), NFR-SAF-05, DP-05: cadangan harian database dan berkas
 * penting (hasil desain, gambar produk, template), retensi minimal 7 hari.
 *
 * Dua berkas per hari, satu untuk database dan satu untuk berkas, karena
 * memulihkan hanya salah satunya adalah keadaan yang sah: kode bisa di-deploy
 * ulang, data pesanan tidak.
 */
class BackupHarian extends Command
{
    protected $signature = 'backup:harian
        {--retensi= : Jumlah hari cadangan disimpan (bawaan: config backup.retensi_hari)}';

    protected $description = 'Mencadangkan database dan berkas penting, lalu menghapus cadangan yang melewati retensi';

    /**
     * Batas waktu `pg_dump`. Database skripsi ini kecil, jadi 10 menit sudah
     * longgar; angka ini juga mencegah proses menggantung menahan jadwal
     * berikutnya.
     */
    private const BATAS_DETIK = 600;

    public function handle(): int
    {
        $folder = $this->folder();

        File::ensureDirectoryExists($folder);

        if (! $this->cadangkanDatabase($folder)) {
            return self::FAILURE;
        }

        $this->cadangkanBerkas($folder);
        $this->hapusKedaluwarsa($folder);

        $this->info('Cadangan selesai di '.$folder);

        return self::SUCCESS;
    }

    /** Jalur relatif dihitung dari `storage_path()`, supaya `.env` singkat. */
    private function folder(): string
    {
        $folder = (string) config('backup.folder');

        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/])/', $folder) === 1) {
            return $folder;
        }

        return storage_path($folder);
    }

    private function cadangkanDatabase(string $folder): bool
    {
        [$perintah, $lingkungan] = $this->perintahDump();

        try {
            $hasil = Process::timeout(self::BATAS_DETIK)
                ->env($lingkungan)
                ->run($perintah);
        } catch (Throwable $e) {
            Log::error('Cadangan database gagal dijalankan', ['error' => $e->getMessage()]);
            $this->error('Cadangan database gagal dijalankan: '.$e->getMessage());

            return false;
        }

        if ($hasil->failed()) {
            $sebab = trim($hasil->errorOutput());

            Log::error('pg_dump menolak mencadangkan database', [
                'exit_code' => $hasil->exitCode(),
                'error' => $sebab,
            ]);
            $this->error('Cadangan database gagal: '.$sebab);

            return false;
        }

        // Ditulis ke berkas sementara lalu dipindah, supaya cadangan yang
        // setengah tertulis tidak pernah punya nama akhir yang terlihat sah.
        $tujuan = $folder.'/database-'.now()->toDateString().'.sql.gz';
        $sementara = $tujuan.'.tmp';

        File::put($sementara, gzencode($hasil->output()));
        File::move($sementara, $tujuan);

        $this->line('Database: '.basename($tujuan));

        return true;
    }

    /**
     * @return array{0: array<int, string>, 1: array<string, string>}
     */
    private function perintahDump(): array
    {
        $koneksi = config('database.connections.pgsql');

        $perintah = [
            (string) config('backup.pg_dump', 'pg_dump'),
            '--no-owner',
            '--no-privileges',
            '--format=plain',
            '--host='.$koneksi['host'],
            '--port='.$koneksi['port'],
            '--username='.$koneksi['username'],
            '--dbname='.$koneksi['database'],
        ];

        // Kata sandi lewat lingkungan proses, bukan argumen: argumen perintah
        // terlihat oleh pengguna lain di server yang sama lewat daftar proses.
        return [$perintah, ['PGPASSWORD' => (string) $koneksi['password']]];
    }

    /** DP-05: desain, gambar produk, dan template semuanya di disk `public`. */
    private function cadangkanBerkas(string $folder): void
    {
        $akar = rtrim(Storage::disk('public')->path(''), '/\\');

        $tujuan = $folder.'/berkas-'.now()->toDateString().'.zip';
        $sementara = $tujuan.'.tmp';

        $arsip = new ZipArchive;

        if ($arsip->open($sementara, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Arsip berkas tidak dapat dibuat: '.$sementara);
        }

        foreach (File::allFiles($akar) as $berkas) {
            // Zip memakai garis miring; pemisah Windows akan menghasilkan
            // nama entri yang tidak bisa dipulihkan di Linux.
            $arsip->addFile($berkas->getPathname(), str_replace('\\', '/', $berkas->getRelativePathname()));
        }

        $arsip->close();

        // libzip tidak membuat berkas bila arsipnya kosong. Tanpa ini perintah
        // gagal di server baru yang belum punya satu pun gambar, padahal tidak
        // ada yang rusak: memang belum ada berkas untuk dicadangkan.
        if (! File::exists($sementara)) {
            File::put($sementara, "PK\x05\x06".str_repeat("\0", 18));
        }

        File::move($sementara, $tujuan);

        $this->line('Berkas: '.basename($tujuan));
    }

    /**
     * Hanya berkas berpola nama cadangan yang dihapus. Folder ini bisa saja
     * dipakai bersama berkas lain, dan "hapus semua isi folder" akan
     * menghapusnya juga.
     */
    private function hapusKedaluwarsa(string $folder): void
    {
        $retensi = max(1, (int) ($this->option('retensi') ?? config('backup.retensi_hari', 7)));

        // "Minimal 7 hari" berarti hari ini dan 6 hari sebelumnya masih bisa
        // dipulihkan; yang lebih tua dari itu baru dihapus.
        $batas = now()->subDays($retensi - 1)->startOfDay();
        $dihapus = 0;

        foreach (File::files($folder) as $berkas) {
            $pola = '/^(?:database|berkas)-(\d{4}-\d{2}-\d{2})\.(?:sql\.gz|zip)$/';

            if (preg_match($pola, $berkas->getFilename(), $cocok) !== 1) {
                continue;
            }

            if (CarbonImmutable::createFromFormat('Y-m-d', $cocok[1])->startOfDay()->lt($batas)) {
                File::delete($berkas->getPathname());
                $dihapus++;
            }
        }

        $this->line('Cadangan dihapus: '.$dihapus.' (retensi '.$retensi.' hari)');
    }
}
