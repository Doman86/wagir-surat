<?php

namespace App\Services;

use App\Models\Disposisi;
use App\Models\DisposisiPenerima;
use App\Models\DisposisiRevisi;
use App\Models\DisposisiTahapan;
use App\Models\RiwayatSurat;
use App\Models\Setting;
use App\Models\SuratMasuk;
use App\Models\TindakLanjut;
use App\Models\User;
use App\Support\Roles;
use App\Support\SuratStatus;
use App\Support\TugasStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SuratWorkflowService
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly DocumentService $documents,
    ) {}

    public function create(array $data, User $user, ?UploadedFile $file = null): SuratMasuk
    {
        return DB::transaction(function () use ($data, $user, $file) {
            $surat = SuratMasuk::query()->create(array_merge($data, [
                'nomor_agenda' => $this->nextAgendaNumber($data['tanggal_diterima']),
                'is_rahasia' => (bool) ($data['is_rahasia'] ?? false),
                'is_penting' => (bool) ($data['is_penting'] ?? false),
                'is_rutin' => (bool) ($data['is_rutin'] ?? false),
                'status' => SuratStatus::DITERIMA_PELAYANAN,
                'created_by' => $user->id,
                'current_holder_id' => $user->id,
            ]));

            Disposisi::query()->create([
                'surat_masuk_id' => $surat->id,
                'indeks' => $surat->indeks,
                'kode' => $surat->kode,
                'is_rahasia' => $surat->is_rahasia,
                'is_penting' => $surat->is_penting,
                'is_rutin' => $surat->is_rutin,
                'status' => 'draft',
                'created_by' => $user->id,
            ]);

            if ($file !== null) {
                $this->documents->store($file, $surat, 'surat_masuk', $user);
            }

            $this->log($surat, $user, 'Mencatat surat masuk', null, SuratStatus::DITERIMA_PELAYANAN,
                'Surat diterima dan dicatat oleh Pelayanan.');

            return $surat->fresh();
        });
    }

    public function update(SuratMasuk $surat, array $data, User $user): SuratMasuk
    {
        return DB::transaction(function () use ($surat, $data, $user) {
            $before = $surat->only(array_keys($data));
            $surat->update($data);
            $surat->disposisi?->update([
                'indeks' => $surat->indeks,
                'kode' => $surat->kode,
                'is_rahasia' => $surat->is_rahasia,
                'is_penting' => $surat->is_penting,
                'is_rutin' => $surat->is_rutin,
            ]);

            $this->log($surat, $user, 'Memperbarui data surat', $surat->status, $surat->status,
                'Data surat diperbarui oleh Pelayanan.', ['sebelum' => $before]);
            $this->audit($user, 'update', $surat, $before, $surat->only(array_keys($data)));

            return $surat->fresh();
        });
    }

    public function forwardToCamat(SuratMasuk $surat, User $user, ?string $catatan = null): SuratMasuk
    {
        return DB::transaction(function () use ($surat, $user, $catatan) {
            $before = $surat->status;
            $camat = $this->firstUserWithRole(Roles::CAMAT);

            $surat->update([
                'status' => SuratStatus::MENUNGGU_CAMAT,
                'current_holder_id' => $camat?->id,
            ]);

            $this->log($surat, $user, 'Meneruskan surat kepada Camat', $before, SuratStatus::MENUNGGU_CAMAT, $catatan);

            $this->notifications->sendToRole(Roles::CAMAT, 'surat_baru',
                'Surat masuk baru menunggu disposisi',
                'Surat '.$surat->nomor_agenda.' dari '.$surat->asal_surat.' telah diteruskan kepada Anda.',
                $surat);

            return $surat->fresh();
        });
    }

    public function markRead(SuratMasuk $surat, User $user): SuratMasuk
    {
        if ($user->hasRole(Roles::CAMAT) && $surat->status === SuratStatus::MENUNGGU_CAMAT) {
            $surat->update(['status' => SuratStatus::DIBACA_CAMAT]);
            $this->log($surat, $user, 'Membaca surat', SuratStatus::MENUNGGU_CAMAT, SuratStatus::DIBACA_CAMAT);
        } elseif ($user->hasRole(Roles::SEKCAM) && $surat->status === SuratStatus::MENUNGGU_SEKCAM) {
            $surat->update(['status' => SuratStatus::DIBACA_SEKCAM]);
            $this->log($surat, $user, 'Membaca surat', SuratStatus::MENUNGGU_SEKCAM, SuratStatus::DIBACA_SEKCAM);
        }

        return $surat->fresh();
    }

    public function saveCamatDisposition(SuratMasuk $surat, User $user, array $data, bool $forward = true): SuratMasuk
    {
        return DB::transaction(function () use ($surat, $user, $data, $forward) {
            $before = $surat->status;
            $disposisi = $surat->disposisi()->firstOrCreate(
                ['surat_masuk_id' => $surat->id],
                ['status' => 'draft', 'created_by' => $user->id],
            );

            $disposisi->update([
                'tanggal_penyelesaian' => $data['tenggat'] ?? $disposisi->tanggal_penyelesaian,
            ]);

            $tahapan = $disposisi->tahapan()->where('tahap', 'camat')->first();
            $payload = [
                'surat_masuk_id' => $surat->id,
                'user_id' => $user->id,
                'nama_pengguna' => $user->name,
                'jabatan' => $user->jabatanName(),
                'instruksi' => $data['instruksi'],
                'tenggat' => $data['tenggat'] ?? null,
                'diteruskan_kepada' => $data['diteruskan_kepada'] ?? 'Sekretaris Camat',
                'kepada' => 'Sekretaris Camat',
                'unit' => $data['unit'] ?? null,
                'tanggal_kembali' => $data['tanggal_kembali'] ?? null,
                'status' => 'selesai',
                'read_at' => now(),
                'acted_at' => now(),
            ];

            if ($tahapan) {
                if ($tahapan->instruksi !== $data['instruksi']) {
                    DisposisiRevisi::query()->create([
                        'disposisi_tahapan_id' => $tahapan->id,
                        'user_id' => $user->id,
                        'nama_pengguna' => $user->name,
                        'instruksi_lama' => $tahapan->instruksi,
                        'instruksi_baru' => $data['instruksi'],
                        'catatan' => $data['catatan_revisi'] ?? 'Perbaikan disposisi Camat',
                    ]);
                }
                $tahapan->update($payload);
            } else {
                $tahapan = $disposisi->tahapan()->create($payload + ['tahap' => 'camat']);
            }

            if ($forward) {
                $sekcam = $this->firstUserWithRole(Roles::SEKCAM);
                $surat->update([
                    'status' => SuratStatus::MENUNGGU_SEKCAM,
                    'current_holder_id' => $sekcam?->id,
                ]);
                $logStatus = SuratStatus::MENUNGGU_SEKCAM;
            } else {
                $surat->update(['status' => SuratStatus::SUDAH_DISPOSISI_CAMAT, 'current_holder_id' => $user->id]);
                $logStatus = SuratStatus::SUDAH_DISPOSISI_CAMAT;
            }

            $disposisi->update(['status' => 'didisposisikan']);

            $this->log($surat, $user, 'Mengisi disposisi Camat', $before, $logStatus, $data['instruksi']);

            if ($forward) {
                $this->notifications->sendToRole(Roles::SEKCAM, 'disposisi_camat',
                    'Disposisi Camat menunggu tindak lanjut',
                    'Surat '.$surat->nomor_agenda.' telah didisposisikan Camat kepada Anda.',
                    $surat);
            }

            return $surat->fresh();
        });
    }

    public function saveSekcamDisposition(SuratMasuk $surat, User $user, array $data): SuratMasuk
    {
        return DB::transaction(function () use ($surat, $user, $data) {
            $before = $surat->status;
            $disposisi = $surat->disposisi()->first();

            if ($disposisi === null) {
                throw ValidationException::withMessages(['disposisi' => 'Lembar disposisi belum tersedia.']);
            }

            $tahapanSekcamTerakhir = $disposisi->tahapan()->where('tahap', 'sekcam')->latest('id')->first();

            if ($tahapanSekcamTerakhir !== null && $tahapanSekcamTerakhir->penerima()
                ->whereIn('status', [TugasStatus::MENUNGGU, TugasStatus::MENUNGGU_ANTRIAN, TugasStatus::DIKONFIRMASI, TugasStatus::DIPROSES])
                ->exists()) {
                throw ValidationException::withMessages([
                    'kasi_ids' => 'Masih ada tugas yang berjalan. Selesaikan atau kembalikan tugas tersebut sebelum meneruskan ulang.',
                ]);
            }

            $kasiIds = array_values(array_unique($data['kasi_ids']));
            $kasiUsers = User::query()->active()
                ->whereIn('id', $kasiIds)
                ->whereHas('role', fn ($q) => $q->where('name', Roles::KASI))
                ->orderBy('name')
                ->get();

            if ($kasiUsers->count() !== count($kasiIds)) {
                throw ValidationException::withMessages([
                    'kasi_ids' => 'Sebagian penerima tugas bukan Kasi aktif.',
                ]);
            }

            $metode = $data['metode'];
            $tenggat = $data['tenggat'] ?? null;

            $tahapan = $disposisi->tahapan()->create([
                'surat_masuk_id' => $surat->id,
                'tahap' => 'sekcam',
                'user_id' => $user->id,
                'nama_pengguna' => $user->name,
                'jabatan' => $user->jabatanName(),
                'instruksi' => $data['instruksi'],
                'instruksi_khusus' => $data['instruksi_khusus'] ?? null,
                'metode' => $metode,
                'tenggat' => $tenggat,
                'diteruskan_kepada' => $kasiUsers->pluck('name')->implode(', '),
                'kepada' => $kasiUsers->pluck('name')->implode(', '),
                'unit' => $data['unit'] ?? null,
                'tanggal_kembali' => $data['tanggal_kembali'] ?? null,
                'status' => 'selesai',
                'read_at' => now(),
                'acted_at' => now(),
            ]);

            foreach ($kasiUsers->values() as $index => $kasi) {
                $status = $metode === 'berurutan' && $index > 0
                    ? TugasStatus::MENUNGGU_ANTRIAN
                    : TugasStatus::MENUNGGU;

                DisposisiPenerima::query()->create([
                    'disposisi_id' => $disposisi->id,
                    'disposisi_tahapan_id' => $tahapan->id,
                    'surat_masuk_id' => $surat->id,
                    'kasi_id' => $kasi->id,
                    'instruksi_khusus' => is_array($data['instruksi_khusus'] ?? null)
                        ? ($data['instruksi_khusus'][$kasi->id] ?? null)
                        : null,
                    'urutan' => $index + 1,
                    'metode' => $metode,
                    'status' => $status,
                    'tenggat' => $tenggat,
                ]);

                if ($status === TugasStatus::MENUNGGU) {
                    $this->notifications->sendToUser($kasi, 'tugas_baru',
                        'Tugas tindak lanjut baru',
                        'Anda menerima tugas untuk surat '.$surat->nomor_agenda.' ('.$surat->perihal.').',
                        $surat);
                }
            }

            $surat->update([
                'status' => SuratStatus::MENUNGGU_KONFIRMASI_KASI,
                'current_holder_id' => null,
            ]);

            $disposisi->update([
                'status' => 'ditindaklanjuti',
                'tanggal_penyelesaian' => $tenggat ?? $disposisi->tanggal_penyelesaian,
            ]);

            $this->log($surat, $user, 'Meneruskan disposisi kepada Kasi', $before,
                SuratStatus::MENUNGGU_KONFIRMASI_KASI,
                'Tugas diteruskan kepada '.$kasiUsers->pluck('name')->implode(', ').' ('.$metode.').');

            return $surat->fresh();
        });
    }

    public function confirmTask(DisposisiPenerima $tugas, User $user): DisposisiPenerima
    {
        return DB::transaction(function () use ($tugas, $user) {
            if ($tugas->status !== TugasStatus::MENUNGGU) {
                throw ValidationException::withMessages(['status' => 'Tugas tidak dapat dikonfirmasi pada status ini.']);
            }

            $tugas->update(['status' => TugasStatus::DIKONFIRMASI, 'confirmed_at' => now()]);
            $this->recomputeSuratStatus($tugas->suratMasuk, $user);
            $this->log($tugas->suratMasuk, $user, 'Mengonfirmasi tugas', null, null,
                'Kasi '.$user->name.' mengonfirmasi penerimaan tugas.');

            $this->notifications->sendToRole(Roles::SEKCAM, 'tugas_dikonfirmasi',
                'Tugas dikonfirmasi Kasi',
                $user->name.' telah mengonfirmasi tugas surat '.$tugas->suratMasuk->nomor_agenda.'.',
                $tugas->suratMasuk);

            return $tugas->fresh();
        });
    }

    public function startTask(DisposisiPenerima $tugas, User $user): DisposisiPenerima
    {
        return DB::transaction(function () use ($tugas, $user) {
            if (! in_array($tugas->status, [TugasStatus::DIKONFIRMASI, TugasStatus::DIPROSES], true)) {
                throw ValidationException::withMessages(['status' => 'Tugas belum dikonfirmasi.']);
            }

            $tugas->update(['status' => TugasStatus::DIPROSES, 'started_at' => $tugas->started_at ?? now()]);
            $this->recomputeSuratStatus($tugas->suratMasuk, $user);

            return $tugas->fresh();
        });
    }

    public function completeTask(DisposisiPenerima $tugas, User $user, array $data, ?UploadedFile $file = null): DisposisiPenerima
    {
        return DB::transaction(function () use ($tugas, $user, $data, $file) {
            if (! in_array($tugas->status, [TugasStatus::DIKONFIRMASI, TugasStatus::DIPROSES], true)) {
                throw ValidationException::withMessages(['status' => 'Tugas harus dikonfirmasi sebelum diselesaikan.']);
            }

            $tugas->update([
                'status' => TugasStatus::SELESAI,
                'completed_at' => now(),
                'hasil' => $data['hasil'],
                'catatan_hasil' => $data['catatan'] ?? null,
            ]);

            TindakLanjut::query()->create([
                'disposisi_penerima_id' => $tugas->id,
                'surat_masuk_id' => $tugas->surat_masuk_id,
                'user_id' => $user->id,
                'hasil' => $data['hasil'],
                'catatan' => $data['catatan'] ?? null,
                'status' => 'selesai',
            ]);

            if ($file !== null) {
                $this->documents->store($file, $tugas, 'bukti_tindak_lanjut', $user);
            }

            $this->activateNextTask($tugas);
            $this->recomputeSuratStatus($tugas->suratMasuk, $user);

            $this->log($tugas->suratMasuk, $user, 'Menyelesaikan tugas', null, null,
                'Hasil tindak lanjut: '.$data['hasil']);

            $this->notifications->sendToRoles([Roles::SEKCAM, Roles::CAMAT], 'tugas_selesai',
                'Tugas Kasi telah diselesaikan',
                $user->name.' menyelesaikan tugas surat '.$tugas->suratMasuk->nomor_agenda.'.',
                $tugas->suratMasuk);

            return $tugas->fresh();
        });
    }

    public function returnTask(DisposisiPenerima $tugas, User $user, string $alasan): DisposisiPenerima
    {
        return DB::transaction(function () use ($tugas, $user, $alasan) {
            if (in_array($tugas->status, [TugasStatus::SELESAI, TugasStatus::DIKEMBALIKAN], true)) {
                throw ValidationException::withMessages(['status' => 'Tugas ini tidak dapat dikembalikan.']);
            }

            $statusSebelum = $tugas->suratMasuk->status;
            $tugas->update(['status' => TugasStatus::DIKEMBALIKAN, 'catatan_hasil' => $alasan]);
            $tugas->suratMasuk->update([
                'status' => SuratStatus::DIKEMBALIKAN,
                'current_holder_id' => $tugas->suratMasuk->created_by,
            ]);

            $this->log($tugas->suratMasuk, $user, 'Mengembalikan tugas untuk perbaikan',
                $statusSebelum, SuratStatus::DIKEMBALIKAN, $alasan);

            $this->notifications->notifyPelayanan('tugas_dikembalikan',
                'Tugas dikembalikan untuk perbaikan',
                $user->name.' mengembalikan tugas surat '.$tugas->suratMasuk->nomor_agenda.': '.$alasan,
                $tugas->suratMasuk);

            return $tugas->fresh();
        });
    }

    public function sendReminder(SuratMasuk $surat, User $user, string $pesan, ?User $target = null): void
    {
        $recipients = collect();

        if ($target !== null) {
            $recipients->push($target);
        } elseif ($surat->current_holder_id) {
            $recipients->push($surat->current_holder);
        } else {
            foreach ($surat->penerima as $penerima) {
                if (! in_array($penerima->status, [TugasStatus::SELESAI, TugasStatus::DIKEMBALIKAN], true)) {
                    $recipients->push($penerima->kasi);
                }
            }
        }

        $recipients = $recipients->filter()->unique('id');

        foreach ($recipients as $recipient) {
            $this->notifications->sendToUser($recipient, 'pengingat', 'Pengingat surat',
                $pesan, $surat, ['dari' => $user->name]);
        }

        $this->log($surat, $user, 'Mengirim pengingat', $surat->status, $surat->status, $pesan,
            ['penerima' => $recipients->pluck('name')->all()]);
    }

    public function addSuratDocument(SuratMasuk $surat, UploadedFile $file, User $user): void
    {
        $this->documents->store($file, $surat, 'lampiran', $user);
        $this->log($surat, $user, 'Menambahkan dokumen surat', $surat->status, $surat->status,
            'Dokumen '.$file->getClientOriginalName().' diunggah.');
    }

    public function recomputeSuratStatus(SuratMasuk $surat, ?User $user = null): void
    {
        $tahapan = $surat->disposisi?->tahapan()->where('tahap', 'sekcam')->latest('id')->first();

        if ($tahapan === null) {
            return;
        }

        $statuses = $tahapan->penerima()->pluck('status');
        $before = $surat->status;

        if ($statuses->contains(TugasStatus::DIKEMBALIKAN)) {
            $newStatus = SuratStatus::DIKEMBALIKAN;
        } elseif ($statuses->isNotEmpty() && $statuses->every(fn ($status) => $status === TugasStatus::SELESAI)) {
            $newStatus = SuratStatus::SELESAI;
        } elseif ($statuses->contains(TugasStatus::DIPROSES) || $statuses->contains(TugasStatus::SELESAI)) {
            $newStatus = SuratStatus::DIPROSES;
        } elseif ($statuses->contains(TugasStatus::DIKONFIRMASI)) {
            $newStatus = SuratStatus::DIKONFIRMASI_KASI;
        } else {
            $newStatus = SuratStatus::MENUNGGU_KONFIRMASI_KASI;
        }

        if ($newStatus === $before) {
            return;
        }

        $surat->update([
            'status' => $newStatus,
            'tanggal_selesai' => $newStatus === SuratStatus::SELESAI ? now()->toDateString() : null,
            'current_holder_id' => $newStatus === SuratStatus::SELESAI ? null : $surat->current_holder_id,
        ]);

        $this->log($surat, $user, 'Status surat diperbarui', $before, $newStatus);

        if ($newStatus === SuratStatus::SELESAI) {
            $this->notifications->notifyPelayanan('surat_selesai',
                'Surat telah selesai',
                'Semua tugas untuk surat '.$surat->nomor_agenda.' telah selesai.',
                $surat);
            $this->notifications->sendToRoles([Roles::CAMAT, Roles::SEKCAM], 'surat_selesai',
                'Surat telah selesai',
                'Semua tugas untuk surat '.$surat->nomor_agenda.' telah selesai.',
                $surat);
        }
    }

    private function activateNextTask(DisposisiPenerima $current): void
    {
        if ($current->metode !== 'berurutan') {
            return;
        }

        $next = DisposisiPenerima::query()
            ->where('disposisi_tahapan_id', $current->disposisi_tahapan_id)
            ->where('status', TugasStatus::MENUNGGU_ANTRIAN)
            ->orderBy('urutan')
            ->first();

        if ($next === null) {
            return;
        }

        $next->update(['status' => TugasStatus::MENUNGGU]);

        $this->notifications->sendToUser($next->kasi, 'tugas_baru',
            'Tugas tindak lanjut diteruskan kepada Anda',
            'Tugas surat '.$next->suratMasuk->nomor_agenda.' sekarang dapat dikerjakan.',
            $next->suratMasuk);
    }

    private function log(
        SuratMasuk $surat,
        ?User $user,
        string $aksi,
        ?string $from,
        ?string $to,
        ?string $keterangan = null,
        ?array $metadata = null,
    ): void {
        RiwayatSurat::query()->create([
            'surat_masuk_id' => $surat->id,
            'user_id' => $user?->id,
            'nama_pengguna' => $user?->name,
            'jabatan' => $user?->jabatanName(),
            'aksi' => $aksi,
            'status_dari' => $from,
            'status_ke' => $to,
            'keterangan' => $keterangan,
            'metadata' => $metadata,
        ]);
    }

    private function audit(User $user, string $action, SuratMasuk $surat, array $old, array $new): void
    {
        \App\Models\AuditLog::query()->create([
            'user_id' => $user->id,
            'action' => $action,
            'model_type' => SuratMasuk::class,
            'model_id' => $surat->id,
            'old_values' => $old,
            'new_values' => $new,
            'ip' => request()->ip(),
            'user_agent' => (string) request()->userAgent(),
        ]);
    }

    private function firstUserWithRole(string $role): ?User
    {
        return User::query()->active()
            ->whereHas('role', fn ($query) => $query->where('name', $role))
            ->orderBy('id')
            ->first();
    }

    private function nextAgendaNumber(string $tanggalDiterima): string
    {
        $year = Carbon::parse($tanggalDiterima)->year;
        $prefix = Setting::get('agenda_prefix', 'AG');
        $sequence = SuratMasuk::withTrashed()->whereYear('tanggal_diterima', $year)->count() + 1;

        do {
            $nomor = sprintf('%s/%s/%04d', $prefix, $year, $sequence);
            $exists = SuratMasuk::withTrashed()->where('nomor_agenda', $nomor)->exists();
            $sequence++;
        } while ($exists);

        return $nomor;
    }
}
