<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menambahkan pengaturan warna font pada `theme_palettes`:
 *  - text_primary: warna font utama (judul, isi, tabel, input) -> --neutral-900
 *  - text_secondary: warna font sekunder (subjudul, keterangan, hint) -> --neutral-600
 *  - text_on_primary: warna font di atas tombol utama & tab pill aktif -> --on-primary
 */
class AddFontColorsToThemePalettes extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('theme_palettes', [
            'text_primary' => [
                'type'       => 'CHAR',
                'constraint' => 7,
                'default'    => '#1C2226',
                'after'      => 'accent_500',
            ],
            'text_secondary' => [
                'type'       => 'CHAR',
                'constraint' => 7,
                'default'    => '#5B666B',
                'after'      => 'text_primary',
            ],
            'text_on_primary' => [
                'type'       => 'CHAR',
                'constraint' => 7,
                'default'    => '#FFFFFF',
                'after'      => 'text_secondary',
            ],
        ]);

        // Selaraskan warna font awal untuk palet bawaan yang sudah ada.
        $defaults = [
            'default'       => ['#1C2226', '#5B666B', '#FFFFFF'],
            'kemerdekaan'   => ['#241919', '#665252', '#FFFFFF'],
            'pendidikan'    => ['#172330', '#4F5E6E', '#FFFFFF'],
            'kartini_batik' => ['#281D16', '#695649', '#FFFFFF'],
            'anak_ceria'    => ['#18261F', '#4E6358', '#FFFFFF'],
            'harmoni_raya'  => ['#172623', '#4D635F', '#FFFFFF'],
        ];
        foreach ($defaults as $slug => [$tp, $ts, $top]) {
            $this->db->table('theme_palettes')->where('slug', $slug)->update([
                'text_primary'    => $tp,
                'text_secondary'  => $ts,
                'text_on_primary' => $top,
            ]);
        }
    }

    public function down(): void
    {
        $this->forge->dropColumn('theme_palettes', ['text_primary', 'text_secondary', 'text_on_primary']);
    }
}
