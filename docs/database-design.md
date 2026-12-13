# Desain Database — Wagir Digital

Database: MySQL, nama bawaan `wagir_surat`. Semua tabel memakai foreign key dan
timestamps kecuali tabel riwayat/notifikasi yang memakai `created_at` saja.

## 1. ERD ringkas

```mermaid
erDiagram
    ROLES ||--o{ USERS : memiliki
    ROLES ||--o{ PERMISSION_ROLE : diberi
    PERMISSIONS ||--o{ PERMISSION_ROLE : termasuk
    JABATAN ||--o{ USERS : jabatan
    BAGIAN ||--o{ USERS : bagian

    USERS ||--o{ SURAT_MASUK : mencatat
    SURAT_MASUK ||--|| DISPOSISI : punya
    DISPOSISI ||--o{ DISPOSISI_TAHAPAN : berisi
    DISPOSISI_TAHAPAN ||--o{ DISPOSISI_REVISI : revisi
    DISPOSISI_TAHAPAN ||--o{ DISPOSISI_PENERIMA : menugaskan
    USERS ||--o{ DISPOSISI_PENERIMA : kasi
    DISPOSISI_PENERIMA ||--o{ TINDAK_LANJUT : hasil

    DOKUMEN }o--|| SURAT_MASUK : lampiran
    DOKUMEN }o--|| SURAT_KELUAR : lampiran
    DOKUMEN }o--|| DISPOSISI_PENERIMA : bukti
    DOKUMEN ||--o| OCR_RESULTS : teks
    DOKUMEN ||--o{ ARSIP : arsip
    SURAT_MASUK ||--o{ RIWAYAT_SURAT : timeline
    SURAT_MASUK ||--o{ NOTIFICATIONS : notifikasi
    USERS ||--o{ DEVICE_TOKENS : perangkat
    USERS ||--o{ AUDIT_LOGS : audit
```

Relasi `dokumen` memakai pola polymorphic: kolom `documentable_type` dan
`documentable_id`. Kategori dokumen: `surat_masuk`, `surat_keluar`, `disposisi`,
`bukti_tindak_lanjut`, `lampiran`.

## 2. Tabel utama

### Master dan autentikasi

| Tabel | Kolom penting | Keterangan |
| --- | --- | --- |
| `roles` | `name` unik, `label` | pelayanan, camat, sekcam, kasi, admin |
| `permissions` | `name` unik, `group` | izin granular per fitur |
| `permission_role` | `role_id`, `permission_id` | pivot, primary key gabungan |
| `jabatan` | `name` unik | master jabatan |
| `bagian` | `name` unik | master unit kerja |
| `users` | `role_id`, `jabatan_id`, `bagian_id`, `is_active`, `last_login_at` | akun pegawai |

### Surat masuk dan disposisi

| Tabel | Kolom penting | Keterangan |
| --- | --- | --- |
| `surat_masuk` | `nomor_agenda` unik, `nomor_surat`, `asal_surat`, `status`, `created_by`, `current_holder_id`, `tanggal_selesai` | satu baris per surat; soft delete |
| `disposisi` | `surat_masuk_id` unik, `status` | satu lembar induk per surat |
| `disposisi_tahapan` | `tahap` (`camat`/`sekcam`), `user_id`, `nama_pengguna`, `jabatan`, `instruksi`, `instruksi_khusus`, `metode`, `tenggat`, `diteruskan_kepada`, `read_at`, `acted_at` | riwayat disposisi pejabat |
| `disposisi_revisi` | `disposisi_tahapan_id`, `instruksi_lama`, `instruksi_baru` | riwayat perubahan instruksi |
| `disposisi_penerima` | `kasi_id`, `urutan`, `metode`, `status`, `tenggat`, `confirmed_at`, `started_at`, `completed_at`, `hasil` | satu tugas per Kasi; unik per tahapan+Kasi |
| `tindak_lanjut` | `disposisi_penerima_id`, `user_id`, `hasil` | catatan hasil pekerjaan |
| `riwayat_surat` | `surat_masuk_id`, `aksi`, `status_dari`, `status_ke`, `metadata` | timeline lengkap |

### Dokumen, arsip, dan pendukung

| Tabel | Kolom penting | Keterangan |
| --- | --- | --- |
| `dokumen` | `documentable_type`, `documentable_id`, `kategori`, `nama_asli`, `path`, `mime`, `versi`, `hash`, `is_current` | file asli, versi lama disimpan |
| `arsip` | `dokumen_id`, `kategori`, `nomor_surat`, `nomor_agenda`, `perihal`, `search_text` | indeks pencarian terpusat |
| `ocr_results` | `dokumen_id` unik, `text`, `engine`, `language`, `confidence` | teks OCR, tidak mengubah file asli |
| `surat_keluar` | `nomor_surat` unik, `tanggal`, `tahun`, `tujuan`, `perihal`, `status` | soft delete |
| `notifications` | `user_id`, `surat_masuk_id`, `type`, `title`, `body`, `data`, `read_at` | notifikasi dalam aplikasi |
| `device_tokens` | `user_id`, `token` unik, `platform` | token FCM |
| `settings` | `key` unik, `value`, `type`, `group` | konfigurasi yang dapat diubah |
| `audit_logs` | `user_id`, `action`, `model_type`, `model_id`, `old_values`, `new_values` | jejak audit |

## 3. Aturan integritas

- `surat_masuk.nomor_agenda` unik. Nomor dibuat dalam transaksi dan dicek ulang
  terhadap data yang sudah dihapus (soft delete).
- `surat_keluar.nomor_surat` unik. Nomor ganda ditolak validasi dan unique index.
- `disposisi_penerima` unik pada pasangan `disposisi_tahapan_id` + `kasi_id`,
  sehingga satu Kasi tidak menerima tugas ganda pada tahap yang sama.
- Penerusan disposisi dan pembuatan banyak tugas dijalankan dalam satu transaksi
  database (`DB::transaction`). Bila satu gagal, semua dibatalkan.
- Dokumen asli tidak ditimpa. Versi baru disimpan dengan `versi` bertambah.
- Setiap perubahan status surat dicatat pada `riwayat_surat`.

## 4. Status surat

```
diterima_pelayanan -> menunggu_camat -> dibaca_camat
-> menunggu_sekcam -> dibaca_sekcam
-> menunggu_konfirmasi_kasi -> dikonfirmasi_kasi -> diproses -> selesai
```

`dikembalikan` dipakai bila Kasi mengembalikan tugas untuk perbaikan. Status
`dibaca` berbeda dengan `disposisi`, dan `dikonfirmasi` berbeda dengan `selesai`.

## 5. Status tugas Kasi

`menunggu` -> `dikonfirmasi` -> `diproses` -> `selesai`.
Tugas berurutan yang belum aktif memakai `menunggu_antrian`. Tugas yang
dikembalikan memakai `dikembalikan`.

## 6. Indeks penting

- `surat_masuk`: `(tanggal_diterima, status)`, `nomor_surat`, `asal_surat`.
- `disposisi_tahapan`: `(surat_masuk_id, tahap)`.
- `disposisi_penerima`: `(surat_masuk_id, status)`.
- `riwayat_surat`: `(surat_masuk_id, created_at)`.
- `notifications`: `(user_id, read_at)`.
- `arsip`: `nomor_surat`, `nomor_agenda`, `pengirim`, `tujuan`, `perihal`, `tanggal`.
