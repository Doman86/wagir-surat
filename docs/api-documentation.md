# Dokumentasi API — Wagir Digital

Base URL lokal: `http://localhost:8000/api`

Autentikasi memakai Laravel Sanctum. Kirim header:

```
Authorization: Bearer <token>
Accept: application/json
```

Token didapat dari endpoint login. Pesan error memakai format Laravel:
`{ "message": "...", "errors": { "field": ["..."] } }`.

## 1. Autentikasi dan profil

| Metode | Path | Keterangan |
| --- | --- | --- |
| POST | `/login` | Login (rate limit 10/menit). Body: `email`, `password`, `device_name` opsional |
| GET | `/me` | Data pengguna dan izin |
| POST | `/logout` | Hapus token aktif |
| PUT | `/profil` | Ubah nama, telepon, kata sandi |
| POST | `/device-tokens` | Daftarkan token FCM. Body: `token`, `platform` |
| DELETE | `/device-tokens` | Hapus token. Body: `token` |

Contoh login:

```json
POST /api/login
{ "email": "pelayanan@wagir.test", "password": "password" }
```

Respons: `{ "token": "...", "user": { "id": 2, "name": "...", "role": {...}, "permissions": [...] } }`

## 2. Dashboard

| Metode | Path | Keterangan |
| --- | --- | --- |
| GET | `/dashboard` | Sapaan, statistik, surat terbaru, notifikasi, aktivitas, menu sesuai izin |

## 3. Surat masuk dan disposisi

| Metode | Path | Izin | Keterangan |
| --- | --- | --- | --- |
| GET | `/surat-masuk` | `surat_masuk.view` | Daftar. Query: `q`, `status`, `sifat`, `dari`, `sampai`, `per_page` |
| POST | `/surat-masuk` | `surat_masuk.create` | Catat surat (multipart bila ada `dokumen`) |
| GET | `/surat-masuk/{id}` | `surat_masuk.view` | Detail, disposisi, tugas, dokumen, riwayat |
| PUT | `/surat-masuk/{id}` | `surat_masuk.update` | Ubah saat status diterima/dikembalikan |
| DELETE | `/surat-masuk/{id}` | admin | Hapus (soft delete) |
| POST | `/surat-masuk/{id}/baca` | `surat_masuk.view` | Tandai dibaca oleh Camat/Sekcam |
| POST | `/surat-masuk/{id}/teruskan-camat` | `surat_masuk.forward_camat` | Body: `catatan` opsional |
| POST | `/surat-masuk/{id}/disposisi-camat` | `surat_masuk.disposisi_camat` | Body: `instruksi` wajib, `tenggat`, `diteruskan_kepada`, `unit`, `tanggal_kembali`, `teruskan` |
| POST | `/surat-masuk/{id}/disposisi-sekcam` | `surat_masuk.disposisi_sekcam` | Body: `instruksi`, `kasi_ids[]`, `instruksi_khusus{kasi_id}`, `metode` (`paralel`/`berurutan`), `tenggat` |
| POST | `/surat-masuk/{id}/pengingat` | `surat_masuk.remind` | Body: `pesan`, `user_id` opsional |
| POST | `/surat-masuk/{id}/dokumen` | `surat_masuk.update` | Unggah `dokumen` (pdf/jpg/jpeg/png/webp, maks 10 MB) |
| GET | `/surat-masuk/{id}/disposisi-pdf` | `surat_masuk.view` | Unduh lembar disposisi PDF |

Body catat surat:

```json
{
  "nomor_surat": "005/123/2026",
  "asal_surat": "Pemerintah Kabupaten Malang",
  "pengirim": "Bupati Malang",
  "tanggal_surat": "2026-12-01",
  "tanggal_diterima": "2026-12-02",
  "perihal": "Undangan Rapat Koordinasi",
  "isi_ringkas": "Rapat koordinasi kecamatan.",
  "indeks": "470",
  "kode": "005",
  "sifat": "biasa",
  "is_rahasia": false,
  "is_penting": false,
  "is_rutin": true,
  "dokumen": "<file>"
}
```

Nomor agenda dibuat otomatis dengan format `AG/<tahun>/<urut>` (prefix dapat
diubah pada setting `agenda_prefix`).

## 4. Tugas Kasi

| Metode | Path | Keterangan |
| --- | --- | --- |
| GET | `/tugas` | Daftar tugas sesuai izin. Query `per_page` |
| GET | `/tugas/{id}` | Detail tugas |
| POST | `/tugas/{id}/konfirmasi` | Konfirmasi penerimaan |
| POST | `/tugas/{id}/mulai` | Mulai pekerjaan |
| POST | `/tugas/{id}/selesai` | Body: `hasil` wajib, `catatan`, `dokumen` opsional |
| POST | `/tugas/{id}/kembalikan` | Body: `alasan` |

## 5. Surat keluar

| Metode | Path | Izin | Keterangan |
| --- | --- | --- | --- |
| GET | `/surat-keluar` | `surat_keluar.view` | Daftar. Query: `q`, `status`, `dari`, `sampai`, `bulan`, `tahun`, `per_page` |
| GET | `/surat-keluar/nomor-berikutnya` | `surat_keluar.view` | Query: `tanggal`, `kode` |
| GET | `/surat-keluar/rekap` | `surat_keluar.view` | Query: `tahun` |
| GET | `/surat-keluar/export/{pdf\|xls}` | `surat_keluar.view` | Ekspor daftar surat keluar |
| POST | `/surat-keluar` | `surat_keluar.create` | Tambah surat |
| GET | `/surat-keluar/{id}` | `surat_keluar.view` | Detail |
| PUT | `/surat-keluar/{id}` | `surat_keluar.update` | Ubah |
| DELETE | `/surat-keluar/{id}` | `surat_keluar.delete` | Hapus (soft delete) |

Body surat keluar: `nomor_surat` (opsional, unik), `tanggal`, `tujuan`,
`perihal`, `jenis_surat`, `penandatangan`, `kode_klasifikasi`, `isi`,
`status` (`draft`/`final`), `dokumen` opsional.

## 6. Arsip dan dokumen

| Metode | Path | Izin | Keterangan |
| --- | --- | --- | --- |
| GET | `/arsip` | `arsip.view` | Daftar arsip. Query: `q`, `kategori`, `dari`, `sampai`, `tahun`, `bulan` |
| GET | `/arsip/zip` | `arsip.download` | Unduh hasil filter sebagai ZIP |
| GET | `/dokumen/{id}/unduh` | izin dokumen | Unduh dokumen asli |
| POST | `/dokumen/{id}/ocr` | izin dokumen | Simpan hasil OCR. Body: `text` opsional (bila kosong, pakai Tesseract), `engine`, `language`, `confidence` |
| DELETE | `/dokumen/{id}` | admin/pengunggah | Hapus dokumen |

Hak akses dokumen mengikuti pemilik dokumen: surat masuk memakai policy surat,
surat keluar memakai izin `surat_keluar.view`, bukti tugas hanya untuk Kasi
penerima dan pejabat terkait.

## 7. Laporan

| Metode | Path | Keterangan |
| --- | --- | --- |
| GET | `/laporan` | Query wajib `jenis`; filter `dari`, `sampai`, `bulan`, `tahun`, `tahun_dari`, `tahun_sampai`, `status`, `pengirim`, `kasi_id`, `q` |
| GET | `/laporan/export/{pdf\|xls}` | Ekspor laporan sesuai filter |

Nilai `jenis`: `surat_masuk`, `surat_keluar`, `disposisi`, `tugas`,
`belum_selesai`, `rekap_bulanan`, `rekap_tahunan`.

## 8. Notifikasi

| Metode | Path | Keterangan |
| --- | --- | --- |
| GET | `/notifikasi` | Daftar notifikasi milik pengguna. Query: `unread=1`, `per_page`. Meta berisi `unread` |
| POST | `/notifikasi/{id}/baca` | Tandai satu notifikasi dibaca |
| POST | `/notifikasi/baca-semua` | Tandai semua dibaca |

## 9. Pengguna dan master data

| Metode | Path | Izin | Keterangan |
| --- | --- | --- | --- |
| GET | `/users` | `users.manage` | Daftar pengguna |
| POST | `/users` | `users.manage` | Body: `name`, `email`, `password`, `role_id`, `jabatan_id`, `bagian_id`, `phone`, `is_active` |
| PUT | `/users/{id}` | `users.manage` | Ubah pengguna |
| DELETE | `/users/{id}` | `users.manage` | Nonaktifkan/hapus pengguna |
| GET | `/master/data` | `surat_masuk.view` atau `users.manage` | Role, jabatan, bagian, daftar Kasi aktif, status |
| POST/PUT/DELETE | `/master/jabatan[/{id}]` | `users.manage` | Kelola jabatan |
| POST/PUT/DELETE | `/master/bagian[/{id}]` | `users.manage` | Kelola bagian |

## 10. Pengaturan

| Metode | Path | Izin | Keterangan |
| --- | --- | --- | --- |
| GET | `/settings` | `settings.manage` | Semua setting dan status konfigurasi FCM |
| PUT | `/settings` | `settings.manage` | Body: `settings` berupa objek key-value |

Kunci yang diizinkan: `agenda_prefix`, `format_nomor_surat`,
`kode_klasifikasi_default`, `fcm_service_account_path`, `ocr_tesseract_path`,
`ocr_language`, `reminder_deadline_days`, `nama_kecamatan`, `nama_kabupaten`,
`alamat_kecamatan`, `telepon_kecamatan`, `email_kecamatan`.

## 11. Kode status HTTP

| Kode | Arti |
| --- | --- |
| 200 | Berhasil |
| 201 | Data dibuat |
| 401 | Token tidak ada/kedaluwarsa |
| 403 | Izin tidak cukup |
| 404 | Data tidak ditemukan |
| 422 | Validasi gagal |
| 429 | Terlalu banyak percobaan login |
