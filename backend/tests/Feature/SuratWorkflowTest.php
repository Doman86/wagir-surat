<?php

namespace Tests\Feature;

use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\SuratStatus;
use App\Support\TugasStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SuratWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $pelayanan;
    private User $camat;
    private User $sekcam;
    private User $kasi1;
    private User $kasi2;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');

        $this->pelayanan = User::where('email', 'pelayanan@wagir.test')->firstOrFail();
        $this->camat = User::where('email', 'camat@wagir.test')->firstOrFail();
        $this->sekcam = User::where('email', 'sekcam@wagir.test')->firstOrFail();
        $this->kasi1 = User::where('email', 'kasi.pemerintahan@wagir.test')->firstOrFail();
        $this->kasi2 = User::where('email', 'kasi.pembangunan@wagir.test')->firstOrFail();
        $this->admin = User::where('email', 'admin@wagir.test')->firstOrFail();
    }

    private function catatSurat(): SuratMasuk
    {
        Sanctum::actingAs($this->pelayanan);
        $response = $this->postJson('/api/surat-masuk', [
            'nomor_surat' => '005/123/2026',
            'asal_surat' => 'Pemerintah Kabupaten Malang',
            'pengirim' => 'Bupati Malang',
            'tanggal_surat' => '2026-12-01',
            'tanggal_diterima' => '2026-12-02',
            'perihal' => 'Undangan Rapat Koordinasi',
            'isi_ringkas' => 'Rapat koordinasi kecamatan.',
            'sifat' => 'biasa',
            'dokumen' => UploadedFile::fake()->create('surat.pdf', 200, 'application/pdf'),
        ]);

        $response->assertCreated();

        return SuratMasuk::findOrFail($response->json('data.id'));
    }

    public function test_login_setiap_role_berhasil(): void
    {
        foreach ([$this->pelayanan, $this->camat, $this->sekcam, $this->kasi1] as $user) {
            $response = $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

            $response->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'role']]);
        }

        $this->postJson('/api/login', [
            'email' => $this->pelayanan->email,
            'password' => 'salah',
        ])->assertUnprocessable();
    }

    public function test_alur_lengkap_paralel_sampai_selesai(): void
    {
        $surat = $this->catatSurat();
        $this->assertSame(SuratStatus::DITERIMA_PELAYANAN, $surat->status);
        $this->assertSame(1, $surat->dokumen()->count());

        // Pelayanan meneruskan ke Camat.
        $this->postJson("/api/surat-masuk/{$surat->id}/teruskan-camat")
            ->assertOk()
            ->assertJsonPath('data.status', SuratStatus::MENUNGGU_CAMAT);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->camat->id,
            'type' => 'surat_baru',
        ]);

        // Camat membaca dan mengisi disposisi.
        Sanctum::actingAs($this->camat);
        $this->postJson("/api/surat-masuk/{$surat->id}/baca")->assertOk();
        $this->postJson("/api/surat-masuk/{$surat->id}/disposisi-camat", [
            'instruksi' => 'Tindak lanjuti sesuai ketentuan.',
            'tenggat' => '2026-12-20',
            'teruskan' => true,
        ])->assertOk()->assertJsonPath('data.status', SuratStatus::MENUNGGU_SEKCAM);

        // Sekcam memilih dua Kasi dengan metode paralel.
        Sanctum::actingAs($this->sekcam);
        $this->postJson("/api/surat-masuk/{$surat->id}/disposisi-sekcam", [
            'instruksi' => 'Koordinasikan pelaksanaan rapat.',
            'kasi_ids' => [$this->kasi1->id, $this->kasi2->id],
            'instruksi_khusus' => [
                (string) $this->kasi1->id => 'Siapkan data pemerintahan.',
                (string) $this->kasi2->id => 'Siapkan data pembangunan.',
            ],
            'metode' => 'paralel',
            'tenggat' => '2026-12-18',
        ])->assertOk()->assertJsonPath('data.status', SuratStatus::MENUNGGU_KONFIRMASI_KASI);

        $this->assertDatabaseCount('disposisi_penerima', 2);
        $this->assertDatabaseHas('disposisi_penerima', [
            'surat_masuk_id' => $surat->id,
            'kasi_id' => $this->kasi1->id,
            'status' => TugasStatus::MENUNGGU,
        ]);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->kasi1->id, 'type' => 'tugas_baru']);

        // Kasi 1 mengerjakan lebih dulu; surat belum selesai.
        Sanctum::actingAs($this->kasi1);
        $tugas1 = $surat->penerima()->where('kasi_id', $this->kasi1->id)->firstOrFail();
        $this->postJson("/api/tugas/{$tugas1->id}/konfirmasi")->assertOk();
        $this->postJson("/api/tugas/{$tugas1->id}/mulai")->assertOk();
        $this->postJson("/api/tugas/{$tugas1->id}/selesai", [
            'hasil' => 'Data pemerintahan sudah disiapkan.',
            'dokumen' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertOk();

        $this->assertSame(SuratStatus::DIPROSES, $surat->fresh()->status);

        // Kasi 2 belum mengerjakan; tidak boleh mengubah tugas Kasi 1.
        Sanctum::actingAs($this->kasi2);
        $this->postJson("/api/tugas/{$tugas1->id}/konfirmasi")->assertForbidden();

        $tugas2 = $surat->penerima()->where('kasi_id', $this->kasi2->id)->firstOrFail();
        $this->postJson("/api/tugas/{$tugas2->id}/konfirmasi")->assertOk();
        $this->postJson("/api/tugas/{$tugas2->id}/selesai", [
            'hasil' => 'Data pembangunan sudah disiapkan.',
        ])->assertOk();

        $surat->refresh();
        $this->assertSame(SuratStatus::SELESAI, $surat->status);
        $this->assertNotNull($surat->tanggal_selesai);

        // Pelayanan dapat memantau hasil akhir.
        Sanctum::actingAs($this->pelayanan);
        $this->getJson("/api/surat-masuk/{$surat->id}")
            ->assertOk()
            ->assertJsonPath('data.status', SuratStatus::SELESAI)
            ->assertJsonCount(2, 'data.penerima');
    }

    public function test_pembagian_tugas_berurutan(): void
    {
        $surat = $this->catatSurat();

        Sanctum::actingAs($this->pelayanan);
        $this->postJson("/api/surat-masuk/{$surat->id}/teruskan-camat")->assertOk();

        Sanctum::actingAs($this->camat);
        $this->postJson("/api/surat-masuk/{$surat->id}/disposisi-camat", [
            'instruksi' => 'Segera ditindaklanjuti.',
        ])->assertOk();

        Sanctum::actingAs($this->sekcam);
        $this->postJson("/api/surat-masuk/{$surat->id}/disposisi-sekcam", [
            'instruksi' => 'Kerjakan sesuai urutan.',
            'kasi_ids' => [$this->kasi1->id, $this->kasi2->id],
            'metode' => 'berurutan',
        ])->assertOk();

        $tugasAktif = $surat->penerima()->where('status', TugasStatus::MENUNGGU)->firstOrFail();
        $tugasAntrian = $surat->penerima()->where('status', TugasStatus::MENUNGGU_ANTRIAN)->firstOrFail();

        $this->assertNotSame($tugasAktif->kasi_id, $tugasAntrian->kasi_id);

        // Kasi yang masih dalam antrian belum boleh bekerja.
        Sanctum::actingAs($tugasAntrian->kasi);
        $this->postJson("/api/tugas/{$tugasAntrian->id}/konfirmasi")->assertUnprocessable();

        Sanctum::actingAs($tugasAktif->kasi);
        $this->postJson("/api/tugas/{$tugasAktif->id}/konfirmasi")->assertOk();
        $this->postJson("/api/tugas/{$tugasAktif->id}/selesai", ['hasil' => 'Selesai tahap pertama.'])->assertOk();

        $this->assertSame(TugasStatus::MENUNGGU, $tugasAntrian->fresh()->status);
    }

    public function test_hak_akses_ditolak_untuk_tindakan_tidak_sah(): void
    {
        $surat = $this->catatSurat();

        // Camat tidak boleh mencatat surat masuk.
        Sanctum::actingAs($this->camat);
        $this->postJson('/api/surat-masuk', [
            'asal_surat' => 'Instansi Lain',
            'tanggal_surat' => '2026-12-01',
            'tanggal_diterima' => '2026-12-02',
            'perihal' => 'Percobaan',
            'sifat' => 'biasa',
        ])->assertForbidden();

        // Pelayanan tidak boleh mengisi disposisi Camat.
        Sanctum::actingAs($this->pelayanan);
        $this->postJson("/api/surat-masuk/{$surat->id}/disposisi-camat", [
            'instruksi' => 'Percobaan',
        ])->assertForbidden();

        // Kasi tidak boleh melihat surat yang bukan tugasnya.
        Sanctum::actingAs($this->kasi1);
        $this->getJson("/api/surat-masuk/{$surat->id}")->assertForbidden();

        // Tanpa token tidak boleh mengakses API.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/dashboard')->assertUnauthorized();
    }

    public function test_surat_keluar_mencegah_nomor_ganda_dan_ekspor(): void
    {
        Sanctum::actingAs($this->pelayanan);
        $payload = [
            'tanggal' => '2026-12-10',
            'tujuan' => 'Camat Wagir',
            'perihal' => 'Undangan',
            'status' => 'final',
            'nomor_surat' => '100/WGR/2026',
        ];

        $this->postJson('/api/surat-keluar', $payload)->assertCreated();
        $this->postJson('/api/surat-keluar', $payload)->assertUnprocessable();

        $this->getJson('/api/surat-keluar?tahun=2026')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/surat-keluar/rekap?tahun=2026')->assertOk()->assertJsonPath('total', 1);

        $this->get('/api/laporan/export/pdf?jenis=surat_keluar&tahun=2026')->assertOk();
        $this->get('/api/laporan/export/xls?jenis=surat_keluar&tahun=2026')->assertOk();
    }

    public function test_arsip_menyimpan_dokumen_surat_masuk(): void
    {
        $surat = $this->catatSurat();

        Sanctum::actingAs($this->pelayanan);
        $this->getJson('/api/arsip?q=Undangan')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nomor_agenda', $surat->nomor_agenda);
    }

    public function test_notifikasi_dapat_dibaca_dan_pengingat_dikirim(): void
    {
        $surat = $this->catatSurat();

        Sanctum::actingAs($this->pelayanan);
        $this->postJson("/api/surat-masuk/{$surat->id}/teruskan-camat")->assertOk();

        // Camat melihat notifikasi baru lalu menandainya dibaca.
        Sanctum::actingAs($this->camat);
        $daftar = $this->getJson('/api/notifikasi')->assertOk()->json('data');
        $this->assertNotEmpty($daftar);
        $notifikasiId = $daftar[0]['id'];

        $this->postJson("/api/notifikasi/{$notifikasiId}/baca")->assertOk();
        $this->postJson('/api/notifikasi/baca-semua')->assertOk();
        $this->assertSame(0, $this->getJson('/api/notifikasi')->json('meta.unread'));

        // Pengguna lain tidak boleh menandai notifikasi milik Camat.
        Sanctum::actingAs($this->sekcam);
        $this->postJson("/api/notifikasi/{$notifikasiId}/baca")->assertForbidden();

        // Pelayanan mengirim pengingat manual.
        Sanctum::actingAs($this->pelayanan);
        $this->postJson("/api/surat-masuk/{$surat->id}/pengingat", [
            'pesan' => 'Mohon segera ditindaklanjuti.',
            'user_id' => $this->camat->id,
        ])->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->camat->id,
            'type' => 'pengingat',
        ]);
    }

    public function test_dokumen_dilindungi_dan_arsip_dapat_diunduh_sebagai_zip(): void
    {
        $surat = $this->catatSurat();
        $dokumen = $surat->dokumen()->firstOrFail();

        // Pelayanan berhak mengunduh dokumen surat.
        Sanctum::actingAs($this->pelayanan);
        $this->get("/api/dokumen/{$dokumen->id}/unduh")->assertOk();

        // Kasi yang tidak ditugaskan tidak boleh mengunduh.
        Sanctum::actingAs($this->kasi1);
        $this->get("/api/dokumen/{$dokumen->id}/unduh")->assertForbidden();

        // Unduhan kumpulan arsip berupa ZIP.
        Sanctum::actingAs($this->pelayanan);
        $this->get('/api/arsip/zip')->assertOk()->assertHeader('content-type', 'application/zip');
    }

    public function test_lembar_disposisi_dapat_dicetak_sebagai_pdf(): void
    {
        $surat = $this->catatSurat();

        Sanctum::actingAs($this->pelayanan);
        $this->postJson("/api/surat-masuk/{$surat->id}/teruskan-camat")->assertOk();

        Sanctum::actingAs($this->camat);
        $this->postJson("/api/surat-masuk/{$surat->id}/disposisi-camat", [
            'instruksi' => 'Tindak lanjuti sesuai ketentuan.',
        ])->assertOk();

        $response = $this->get("/api/surat-masuk/{$surat->id}/disposisi-pdf")->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_admin_mengelola_pengguna_dan_data_master(): void
    {
        // Hanya admin yang boleh membuat akun baru.
        Sanctum::actingAs($this->camat);
        $this->postJson('/api/users', [
            'name' => 'Kasi Baru',
            'email' => 'kasi.baru@wagir.test',
            'password' => 'password123',
            'role_id' => $this->kasi1->role_id,
        ])->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->postJson('/api/users', [
            'name' => 'Kasi Baru',
            'email' => 'kasi.baru@wagir.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_id' => $this->kasi1->role_id,
        ])->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'kasi.baru@wagir.test', 'role_id' => $this->kasi1->role_id]);

        // Kasi baru otomatis muncul pada pilihan penerima tugas Sekcam.
        $this->getJson('/api/master/data')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Kasi Baru']);

        // Data master jabatan dapat ditambah dan diubah.
        $jabatan = $this->postJson('/api/master/jabatan', ['name' => 'Kepala Sub Bagian'])->assertCreated();
        $id = $jabatan->json('data.id');
        $this->putJson("/api/master/jabatan/{$id}", ['name' => 'Kasubbag Umum'])->assertOk();
        $this->deleteJson("/api/master/jabatan/{$id}")->assertOk();
    }

    public function test_hasil_ocr_disimpan_dan_dapat_dicari(): void
    {
        $surat = $this->catatSurat();
        $dokumen = $surat->dokumen()->firstOrFail();

        Sanctum::actingAs($this->pelayanan);
        $this->postJson("/api/dokumen/{$dokumen->id}/ocr", [
            'text' => 'Undangan rapat koordinasi wilayah kecamatan Wagir.',
            'engine' => 'mobile',
            'language' => 'id',
            'confidence' => 91.5,
        ])->assertOk();

        $this->assertDatabaseHas('ocr_results', [
            'dokumen_id' => $dokumen->id,
            'engine' => 'mobile',
        ]);

        // Teks OCR masuk ke indeks pencarian arsip.
        $this->getJson('/api/arsip?q=koordinasi%20wilayah')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        // Kasi yang tidak ditugaskan tidak boleh menyimpan OCR.
        Sanctum::actingAs($this->kasi1);
        $this->postJson("/api/dokumen/{$dokumen->id}/ocr", ['text' => 'Percobaan'])->assertForbidden();
    }

    public function test_pengingat_tenggat_otomatis_dikirim_sekali_sehari(): void
    {
        $surat = $this->catatSurat();

        Sanctum::actingAs($this->pelayanan);
        $this->postJson("/api/surat-masuk/{$surat->id}/teruskan-camat")->assertOk();

        Sanctum::actingAs($this->camat);
        $this->postJson("/api/surat-masuk/{$surat->id}/disposisi-camat", [
            'instruksi' => 'Segera ditindaklanjuti.',
        ])->assertOk();

        Sanctum::actingAs($this->sekcam);
        $this->postJson("/api/surat-masuk/{$surat->id}/disposisi-sekcam", [
            'instruksi' => 'Kerjakan segera.',
            'kasi_ids' => [$this->kasi1->id],
            'metode' => 'paralel',
            'tenggat' => now()->subDay()->toDateString(),
        ])->assertOk();

        $this->artisan('wagir:reminder-tenggat')->assertSuccessful();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->kasi1->id,
            'type' => 'tugas_terlambat',
        ]);

        // Perintah dijalankan lagi pada hari yang sama tidak membuat duplikat.
        $this->artisan('wagir:reminder-tenggat')->assertSuccessful();

        $this->assertSame(1, \App\Models\Notifikasi::query()
            ->where('user_id', $this->kasi1->id)
            ->where('type', 'tugas_terlambat')
            ->count());
    }
}
