<?php

namespace App\Services;

use App\Models\Dokumen;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * OCR server-side memakai Tesseract CLI bila tersedia.
 *
 * Path binary diatur pada setting `ocr_tesseract_path`. OCR untuk PDF perlu
 * konversi halaman ke gambar terlebih dahulu; saat ini hanya gambar yang
 * diproses langsung. Hasil OCR dari perangkat (Flutter) dapat dikirim melalui
 * endpoint dokumen/{id}/ocr.
 */
class OcrService
{
    public function isAvailable(): bool
    {
        $path = Setting::get('ocr_tesseract_path');

        return $path !== null && is_file($path) && is_executable($path);
    }

    public function extract(Dokumen $dokumen): string
    {
        if (! $this->isAvailable()) {
            throw ValidationException::withMessages([
                'text' => 'OCR otomatis belum dikonfigurasi. Kirim hasil teks OCR dari aplikasi scanner.',
            ]);
        }

        if (! $dokumen->isImage()) {
            throw ValidationException::withMessages([
                'text' => 'OCR otomatis hanya mendukung berkas gambar. Untuk PDF, kirim hasil teks dari aplikasi scanner.',
            ]);
        }

        $path = Storage::disk('public')->path($dokumen->path);
        $language = Setting::get('ocr_language', 'ind');
        $command = sprintf(
            '%s %s stdout -l %s 2>&1',
            escapeshellarg((string) Setting::get('ocr_tesseract_path')),
            escapeshellarg($path),
            escapeshellarg($language),
        );

        $output = shell_exec($command);

        if (! is_string($output) || trim($output) === '') {
            Log::warning('OCR tidak menghasilkan teks untuk dokumen '.$dokumen->id);

            throw ValidationException::withMessages([
                'text' => 'Teks tidak terdeteksi pada dokumen ini.',
            ]);
        }

        return trim($output);
    }
}
