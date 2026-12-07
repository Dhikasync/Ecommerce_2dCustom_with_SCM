<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * FR-SYS-01 #3/#4/#6 + FR-CDSN-05 #10: penanda teknis untuk scheduler.
     * Bukan status bisnis Lampiran A; hanya mencegah pengingat ganda dan
     * menyimpan kapan desain diajukan agar "2 hari kerja" tidak memakai
     * `updated_at` yang berubah setiap Admin menyentuh baris.
     */
    public function up(): void
    {
        Schema::table('designs', function (Blueprint $table) {
            $table->timestamp('diajukan_pada')->nullable()->after('versi');
            $table->timestamp('pengingat_revisi_pada')->nullable()->after('diajukan_pada');
            $table->timestamp('pengingat_terlambat_pada')->nullable()->after('pengingat_revisi_pada');
        });

        Schema::table('variants', function (Blueprint $table) {
            $table->timestamp('pengingat_stok_pada')->nullable()->after('stok_minimum');
        });
    }

    public function down(): void
    {
        Schema::table('designs', function (Blueprint $table) {
            $table->dropColumn(['diajukan_pada', 'pengingat_revisi_pada', 'pengingat_terlambat_pada']);
        });

        Schema::table('variants', function (Blueprint $table) {
            $table->dropColumn('pengingat_stok_pada');
        });
    }
};
