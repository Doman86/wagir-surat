<?php

namespace Database\Seeders;

use App\Models\Bagian;
use App\Models\Jabatan;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Camat', 'Sekretaris Camat', 'Kepala Seksi', 'Staf Pelayanan', 'Administrator'] as $name) {
            Jabatan::query()->firstOrCreate(['name' => $name]);
        }

        foreach ([
            'Pelayanan', 'Sekretariat', 'Seksi Pemerintahan', 'Seksi Pembangunan',
            'Seksi Kesejahteraan Rakyat', 'Seksi Pelayanan Umum',
        ] as $name) {
            Bagian::query()->firstOrCreate(['name' => $name]);
        }

        $settings = [
            ['key' => 'agenda_prefix', 'value' => 'AG', 'group' => 'umum'],
            ['key' => 'format_nomor_surat', 'value' => '{urut}/{kode}/{tahun}', 'group' => 'umum'],
            ['key' => 'kode_klasifikasi_default', 'value' => '470', 'group' => 'umum'],
            ['key' => 'reminder_deadline_days', 'value' => '1', 'group' => 'umum'],
            ['key' => 'nama_kecamatan', 'value' => 'Wagir', 'group' => 'instansi'],
            ['key' => 'nama_kabupaten', 'value' => 'Malang', 'group' => 'instansi'],
            ['key' => 'ocr_language', 'value' => 'ind', 'group' => 'ocr'],
        ];

        foreach ($settings as $setting) {
            Setting::query()->updateOrCreate(['key' => $setting['key']], $setting + ['type' => 'string']);
        }
    }
}
