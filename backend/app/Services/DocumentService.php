<?php

namespace App\Services;

use App\Models\Dokumen;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentService
{
    public function __construct(private readonly ArchiveService $archive) {}

    /**
     * Simpan file ke storage publik, catat versi, lalu buat entri arsip.
     */
    public function store(UploadedFile $file, Model $owner, string $kategori, User $user): Dokumen
    {
        $versi = Dokumen::query()
            ->where('documentable_type', $owner->getMorphClass())
            ->where('documentable_id', $owner->getKey())
            ->where('kategori', $kategori)
            ->count() + 1;

        Dokumen::query()
            ->where('documentable_type', $owner->getMorphClass())
            ->where('documentable_id', $owner->getKey())
            ->where('kategori', $kategori)
            ->update(['is_current' => false]);

        $path = $file->store('dokumen/'.$kategori.'/'.date('Y/m'), 'public');

        $dokumen = Dokumen::query()->create([
            'documentable_type' => $owner->getMorphClass(),
            'documentable_id' => $owner->getKey(),
            'kategori' => $kategori,
            'nama_asli' => $file->getClientOriginalName(),
            'path' => $path,
            'mime' => $file->getClientMimeType() ?? 'application/octet-stream',
            'ukuran' => $file->getSize(),
            'versi' => $versi,
            'hash' => hash_file('sha256', $file->getRealPath()),
            'uploaded_by' => $user->id,
            'is_current' => true,
        ]);

        $this->archive->createFor($dokumen);

        return $dokumen;
    }

    public function delete(Dokumen $dokumen): void
    {
        Storage::disk('public')->delete($dokumen->path);
        $dokumen->arsip?->delete();
        $dokumen->delete();
    }
}
