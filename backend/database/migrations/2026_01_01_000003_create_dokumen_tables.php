<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('documentable_type');
            $table->unsignedBigInteger('documentable_id');
            $table->enum('kategori', ['surat_masuk', 'surat_keluar', 'disposisi', 'bukti_tindak_lanjut', 'lampiran']);
            $table->string('nama_asli');
            $table->string('path');
            $table->string('mime', 150);
            $table->unsignedBigInteger('ukuran');
            $table->unsignedInteger('versi')->default(1);
            $table->string('hash', 64)->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->boolean('is_current')->default(true);
            $table->timestamps();

            $table->index(['documentable_type', 'documentable_id']);
            $table->index('kategori');
        });

        Schema::create('arsip', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_id')->nullable()->constrained('dokumen')->nullOnDelete();
            $table->string('judul');
            $table->enum('kategori', ['surat_masuk', 'surat_keluar', 'disposisi', 'bukti_tindak_lanjut', 'lampiran']);
            $table->string('nomor_surat', 150)->nullable()->index();
            $table->string('nomor_agenda', 50)->nullable()->index();
            $table->string('pengirim', 150)->nullable()->index();
            $table->string('tujuan', 150)->nullable()->index();
            $table->string('perihal', 255)->nullable()->index();
            $table->date('tanggal')->nullable()->index();
            $table->longText('search_text')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ocr_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_id')->unique()->constrained('dokumen')->cascadeOnDelete();
            $table->longText('text');
            $table->string('engine', 50)->default('manual');
            $table->string('language', 20)->default('id');
            $table->decimal('confidence', 5, 2)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocr_results');
        Schema::dropIfExists('arsip');
        Schema::dropIfExists('dokumen');
    }
};
