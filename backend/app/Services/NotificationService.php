<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\Roles;

class NotificationService
{
    public function __construct(private readonly FcmService $fcm) {}

    public function sendToUser(
        User $user,
        string $type,
        string $title,
        string $body,
        ?SuratMasuk $surat = null,
        array $data = [],
    ): void {
        if (! $user->is_active) {
            return;
        }

        Notifikasi::query()->create([
            'user_id' => $user->id,
            'surat_masuk_id' => $surat?->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data === [] ? null : $data,
        ]);

        $this->fcm->sendToUser($user, $title, $body, array_merge($data, [
            'type' => $type,
            'surat_id' => (string) ($surat?->id ?? ''),
        ]));
    }

    public function sendToRole(
        string $role,
        string $type,
        string $title,
        string $body,
        ?SuratMasuk $surat = null,
        array $data = [],
    ): void {
        User::query()
            ->active()
            ->whereHas('role', fn ($query) => $query->where('name', $role))
            ->get()
            ->each(fn (User $user) => $this->sendToUser($user, $type, $title, $body, $surat, $data));
    }

    public function sendToRoles(
        array $roles,
        string $type,
        string $title,
        string $body,
        ?SuratMasuk $surat = null,
        array $data = [],
    ): void {
        foreach ($roles as $role) {
            $this->sendToRole($role, $type, $title, $body, $surat, $data);
        }
    }

    public function notifyPelayanan(string $type, string $title, string $body, ?SuratMasuk $surat = null, array $data = []): void
    {
        if ($surat?->creator) {
            $this->sendToUser($surat->creator, $type, $title, $body, $surat, $data);
        }

        $this->sendToRole(Roles::PELAYANAN, $type, $title, $body, $surat, $data);
    }
}
