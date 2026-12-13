<?php

namespace App\Console\Commands;

use App\Models\DisposisiPenerima;
use App\Models\Notifikasi;
use App\Models\Setting;
use App\Services\NotificationService;
use App\Support\TugasStatus;
use Illuminate\Console\Command;

/**
 * Mengirim pengingat otomatis untuk tugas Kasi yang mendekati atau melewati
 * tenggat. Dijadwalkan setiap hari melalui routes/console.php. Jumlah hari
 * pengingat diatur pada setting `reminder_deadline_days`.
 */
class SendDeadlineReminders extends Command
{
    protected $signature = 'wagir:reminder-tenggat';

    protected $description = 'Kirim pengingat otomatis untuk tugas yang mendekati atau melewati tenggat';

    public function handle(NotificationService $notifications): int
    {
        $days = max(0, (int) Setting::get('reminder_deadline_days', 1));
        $today = now()->toDateString();
        $batas = now()->addDays($days)->toDateString();

        $tugasAktif = DisposisiPenerima::query()
            ->with(['suratMasuk', 'kasi'])
            ->whereNotNull('tenggat')
            ->whereNotIn('status', [TugasStatus::SELESAI, TugasStatus::DIKEMBALIKAN])
            ->whereDate('tenggat', '<=', $batas)
            ->get();

        $terkirim = 0;

        foreach ($tugasAktif as $tugas) {
            if ($tugas->kasi === null || $tugas->suratMasuk === null) {
                continue;
            }

            $terlambat = $tugas->tenggat->toDateString() < $today;
            $type = $terlambat ? 'tugas_terlambat' : 'tenggat_tugas';

            $sudahDikirim = Notifikasi::query()
                ->where('user_id', $tugas->kasi_id)
                ->where('surat_masuk_id', $tugas->surat_masuk_id)
                ->where('type', $type)
                ->whereDate('created_at', $today)
                ->exists();

            if ($sudahDikirim) {
                continue;
            }

            $nomor = $tugas->suratMasuk->nomor_agenda;
            $tenggat = $tugas->tenggat->format('d/m/Y');

            $title = $terlambat ? 'Tugas Melewati Tenggat' : 'Tenggat Tugas Mendekat';
            $body = $terlambat
                ? "Tugas surat {$nomor} melewati tenggat {$tenggat}. Mohon segera diselesaikan."
                : "Tugas surat {$nomor} memiliki tenggat {$tenggat}. Mohon diselesaikan tepat waktu.";

            $notifications->sendToUser($tugas->kasi, $type, $title, $body, $tugas->suratMasuk, [
                'tugas_id' => (string) $tugas->id,
            ]);

            $terkirim++;
        }

        $this->info("Pengingat tenggat dikirim: {$terkirim}.");

        return self::SUCCESS;
    }
}
