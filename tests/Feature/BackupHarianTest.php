<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/**
 * NFR-AVL-01 (OPSIONAL), NFR-SAF-05, DP-05: database dan berkas penting
 * (desain, gambar produk, template) dicadangkan setiap hari dengan retensi
 * minimal 7 hari.
 *
 * Perintahnya tidak menyentuh database sungguhan saat diuji: keluaran
 * `pg_dump` dipalsukan lewat `Process::fake`, dan disk `public` diganti disk
 * uji. Yang diperiksa adalah hasil akhir di folder cadangan: bentuk berkas,
 * isinya, umur yang dihapus, dan apa yang terjadi saat `pg_dump` gagal.
 */
class BackupHarianTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        // Folder cadangan dipindah ke tempat sementara supaya pengujian tidak
        // menulis ke `storage/app/backup` milik pengembangan.
        $this->folder = storage_path('app/uji-backup-'.uniqid());

        config([
            'backup.folder' => $this->folder,
            'backup.retensi_hari' => 7,
        ]);

        Storage::fake('public');

        // Tanpa ini, pola `pg_dump` yang tidak cocok membuat proses sungguhan
        // berjalan dan menulis dump database pengembangan selama pengujian.
        // Lebih baik pengujian gagal keras daripada diam-diam menyentuh DB asli.
        Process::preventStrayProcesses();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    /** Skenario #1: isi database ikut tersimpan, bukan hanya berkas kosong. */
    public function test_perintah_menyimpan_dump_database_terkompresi(): void
    {
        Process::fake([
            '*pg_dump*' => Process::result("CREATE TABLE contoh (id integer);\n"),
        ]);

        $this->artisan('backup:harian')->assertSuccessful();

        $berkas = $this->folder.'/database-'.now()->toDateString().'.sql.gz';

        $this->assertFileExists($berkas);
        $this->assertSame(
            "CREATE TABLE contoh (id integer);\n",
            gzdecode((string) file_get_contents($berkas)),
        );
    }

    /** DP-05: hasil desain, gambar produk, dan template ada di disk `public`. */
    public function test_perintah_menyimpan_arsip_berkas_publik(): void
    {
        Process::fake([
            '*pg_dump*' => Process::result('-- dump'),
        ]);

        Storage::disk('public')->put('desain/unggahan/a.png', 'isi-gambar');
        Storage::disk('public')->put('produk/tote.jpg', 'isi-foto');

        $this->artisan('backup:harian')->assertSuccessful();

        $arsip = $this->folder.'/berkas-'.now()->toDateString().'.zip';

        $this->assertFileExists($arsip);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($arsip) === true);

        $nama = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('desain/unggahan/a.png', $nama);
        $this->assertContains('produk/tote.jpg', $nama);
    }

    /** Skenario #2: yang lebih tua dari 7 hari dihapus, yang masih muda tinggal. */
    public function test_berkas_lebih_tua_dari_retensi_dihapus(): void
    {
        Process::fake([
            '*pg_dump*' => Process::result('-- dump'),
        ]);

        File::ensureDirectoryExists($this->folder);

        $terlaluTua = $this->folder.'/database-'.now()->subDays(9)->toDateString().'.sql.gz';
        $masihMuda = $this->folder.'/database-'.now()->subDays(6)->toDateString().'.sql.gz';
        $bukanCadangan = $this->folder.'/catatan.txt';

        file_put_contents($terlaluTua, 'lama');
        file_put_contents($masihMuda, 'baru');
        file_put_contents($bukanCadangan, 'jangan dihapus');

        $this->artisan('backup:harian')->assertSuccessful();

        $this->assertFileDoesNotExist($terlaluTua);
        $this->assertFileExists($masihMuda);
        $this->assertFileExists($bukanCadangan);
    }

    /** Retensi bisa diatur tanpa mengubah kode, karena kebutuhan penyimpanan tiap server berbeda. */
    public function test_opsi_retensi_mengalahkan_nilai_bawaan(): void
    {
        Process::fake([
            '*pg_dump*' => Process::result('-- dump'),
        ]);

        File::ensureDirectoryExists($this->folder);

        $duaHariLalu = $this->folder.'/database-'.now()->subDays(2)->toDateString().'.sql.gz';
        $kemarin = $this->folder.'/database-'.now()->subDays(1)->toDateString().'.sql.gz';

        file_put_contents($duaHariLalu, 'lama');
        file_put_contents($kemarin, 'baru');

        $this->artisan('backup:harian', ['--retensi' => 2])->assertSuccessful();

        $this->assertFileDoesNotExist($duaHariLalu);
        $this->assertFileExists($kemarin);
    }

    /**
     * Perangkat lunak `pg_dump` bisa tidak terpasang di server. Cadangan yang
     * setengah jadi lebih berbahaya daripada tidak ada: berkas rusak akan
     * dianggap cadangan sah saat dipulihkan.
     */
    public function test_pg_dump_gagal_tidak_meninggalkan_berkas_rusak(): void
    {
        Log::spy();

        Process::fake([
            '*pg_dump*' => Process::result('', 'pg_dump: command not found', 127),
        ]);

        $this->artisan('backup:harian')->assertFailed();

        $this->assertFileDoesNotExist($this->folder.'/database-'.now()->toDateString().'.sql.gz');
        Log::shouldHaveReceived('error');
    }

    /** "Setiap hari" di NFR-AVL-01 harus benar-benar terjadwal, bukan hanya ada perintahnya. */
    public function test_perintah_dijadwalkan_setiap_hari(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($satu) => str_contains((string) $satu->command, 'backup:harian'));

        $this->assertNotNull($event);
        $this->assertSame('0 1 * * *', $event->expression);
    }
}
