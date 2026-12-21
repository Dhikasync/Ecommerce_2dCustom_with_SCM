<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Permintaan pengguna: teks di kanvas bisa langsung disunting dengan
 * klik-ganda (double-click / double-tap) lewat textarea overlay di atas
 * elemen, tanpa harus lewat input di panel properti. Teks baru dari
 * Tambah Teks langsung masuk mode edit.
 */
class EditorDesainEditTeksTest extends TestCase
{
    public function test_skrip_editor_menyediakan_edit_teks_langsung_di_kanvas(): void
    {
        $js = file_get_contents(resource_path('js/editor-desain.js'));

        foreach ([
            'dblclick',
            'dbltap',
            'mulaiEditTeks',
            'selesaiEditTeks',
            "document.createElement('textarea')",
            'data-editor-teks-inline',
            'Escape',
            "'blur'",
            '.focus()',
            '.select()',
            'stopPropagation',
            'getAbsolutePosition',
            'transformOrigin',
            'textAlign',
            'Teks diperbarui',
            'areaTeks.value',
        ] as $potongan) {
            $this->assertStringContainsString($potongan, $js, "Potongan '{$potongan}' tidak ada di editor-desain.js.");
        }

        // Dipanggil saat klik-ganda elemen teks dan saat Tambah Teks.
        $this->assertGreaterThanOrEqual(2, substr_count($js, 'mulaiEditTeks(entri)'));
    }
}
