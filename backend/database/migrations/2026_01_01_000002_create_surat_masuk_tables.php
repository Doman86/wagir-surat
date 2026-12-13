<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_masuk', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_agenda', 50)->unique();
            $table->string('nomor_surat', 150)->nullable();
            $table->string('asal_surat', 150);
            $table->string('pengirim', 150)->nullable();
            $table->date('tanggal_surat');
            $table->date('tanggal_diterima');
            $table->string('perihal', 255);
            $table->text('isi_ringkas')->nullable();
            $table->string('indeks', 100)->nullable();
            $table->string('kode', 100)->nullable();
            $table->boolean('is_rahasia')->default(false);
            $table->boolean('is_penting')->default(false);
            $table->boolean('is_rutin')->default(true);
            $table->enum('sifat', ['biasa', 'penting', 'segera', 'rahasia'])->default('biasa');
            $table->string('status', 40)->default('diterima_pelayanan')->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('current_holder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal_selesai')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tanggal_diterima', 'status']);
            $table->index('nomor_surat');
            $table->index('asal_surat');
        });

        Schema::create('disposisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_masuk_id')->unique()->constrained('surat_masuk')->cascadeOnDelete();
            $table->string('indeks', 100)->nullable();
            $table->string('kode', 100)->nullable();
            $table->boolean('is_rahasia')->default(false);
            $table->boolean('is_penting')->default(false);
            $table->boolean('is_rutin')->default(true);
            $table->date('tanggal_penyelesaian')->nullable();
            $table->string('status', 40)->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('disposisi_tahapan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disposisi_id')->constrained('disposisi')->cascadeOnDelete();
            $table->foreignId('surat_masuk_id')->constrained('surat_masuk')->cascadeOnDelete();
            $table->enum('tahap', ['camat', 'sekcam']);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('nama_pengguna', 150);
            $table->string('jabatan', 150)->nullable();
            $table->text('instruksi')->nullable();
            $table->json('instruksi_khusus')->nullable();
            $table->enum('metode', ['paralel', 'berurutan'])->nullable();
            $table->date('tenggat')->nullable();
            $table->text('diteruskan_kepada')->nullable();
            $table->string('kepada', 150)->nullable();
            $table->string('unit', 150)->nullable();
            $table->date('tanggal_kembali')->nullable();
            $table->string('status', 40)->default('menunggu');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();

            $table->index(['surat_masuk_id', 'tahap']);
        });

        Schema::create('disposisi_revisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disposisi_tahapan_id')->constrained('disposisi_tahapan')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('nama_pengguna', 150);
            $table->text('instruksi_lama')->nullable();
            $table->text('instruksi_baru')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('disposisi_penerima', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disposisi_id')->constrained('disposisi')->cascadeOnDelete();
            $table->foreignId('disposisi_tahapan_id')->constrained('disposisi_tahapan')->cascadeOnDelete();
            $table->foreignId('surat_masuk_id')->constrained('surat_masuk')->cascadeOnDelete();
            $table->foreignId('kasi_id')->constrained('users')->restrictOnDelete();
            $table->text('instruksi_khusus')->nullable();
            $table->unsignedInteger('urutan')->default(1);
            $table->enum('metode', ['paralel', 'berurutan'])->default('paralel');
            $table->string('status', 40)->default('menunggu');
            $table->date('tenggat')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('hasil')->nullable();
            $table->text('catatan_hasil')->nullable();
            $table->timestamps();

            $table->unique(['disposisi_tahapan_id', 'kasi_id']);
            $table->index(['surat_masuk_id', 'status']);
        });

        Schema::create('tindak_lanjut', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disposisi_penerima_id')->constrained('disposisi_penerima')->cascadeOnDelete();
            $table->foreignId('surat_masuk_id')->constrained('surat_masuk')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('hasil');
            $table->text('catatan')->nullable();
            $table->string('status', 40)->default('selesai');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tindak_lanjut');
        Schema::dropIfExists('disposisi_penerima');
        Schema::dropIfExists('disposisi_revisi');
        Schema::dropIfExists('disposisi_tahapan');
        Schema::dropIfExists('disposisi');
        Schema::dropIfExists('surat_masuk');
    }
};
