<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menambahkan kolom gambar latar kustom (`bg_image_key`) & intensitas latar (`bg_opacity`)
 * pada tabel `national_days`.
 */
class AddBackgroundImageToNationalDays extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('national_days', [
            'bg_image_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'palette',
                'comment'    => 'Path WebP kustom di public/uploads/themes atau NULL untuk gambar bawaan palet',
            ],
            'bg_opacity' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 18,
                'after'      => 'bg_image_key',
                'comment'    => 'Persentase ketebalan gambar latar (5–35) agar teks tetap kontras',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('national_days', ['bg_image_key', 'bg_opacity']);
    }
}
