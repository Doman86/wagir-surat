<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    private const ALLOWED = [
        'agenda_prefix', 'format_nomor_surat', 'kode_klasifikasi_default',
        'fcm_service_account_path', 'ocr_tesseract_path', 'ocr_language',
        'reminder_deadline_days', 'nama_kecamatan', 'nama_kabupaten',
        'alamat_kecamatan', 'telepon_kecamatan', 'email_kecamatan',
    ];

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);

        return response()->json([
            'data' => Setting::query()->orderBy('group')->orderBy('key')->get(),
            'fcm_configured' => app(\App\Services\FcmService::class)->isConfigured(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);

        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($data['settings'] as $key => $value) {
            if (! in_array($key, self::ALLOWED, true)) {
                continue;
            }

            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => str_contains($key, 'ocr') ? 'ocr' : (str_contains($key, 'fcm') ? 'notifikasi' : 'umum')],
            );
        }

        return response()->json(['message' => 'Pengaturan disimpan.']);
    }
}
