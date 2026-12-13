# Master Plan — Wagir Digital

Sistem informasi administrasi surat Kantor Kecamatan Wagir, Kabupaten Malang.

## 1. Tujuan

Wagir Digital mencatat surat masuk, mengelola disposisi berjenjang, membagi tugas
kepada Kasi, memantau perjalanan surat, mengarsipkan dokumen, dan membuat laporan.
Website dan aplikasi Android memakai satu API Laravel dan satu database MySQL.

## 2. Teknologi

| Bagian | Teknologi |
| --- | --- |
| Backend | Laravel 13, PHP 8.3, MySQL, Sanctum, DomPDF |
| Website | React 19, Vite, TypeScript, Tailwind CSS, React Router, Axios |
| Mobile | Flutter 3.50, Provider, HTTP, image_picker, pdf, printing |
| Notifikasi | Database + Firebase Cloud Messaging (HTTP v1, opsional) |
| OCR | Tesseract CLI di server (opsional) atau teks OCR dari perangkat |

## 3. Peran pengguna

| Role | Tugas utama |
| --- | --- |
| Pelayanan | Mencatat surat masuk, mengunggah scan, meneruskan ke Camat, memantau, mengirim pengingat, mengelola surat keluar |
| Camat | Membaca surat, mengisi disposisi Camat, meneruskan ke Sekcam |
| Sekcam | Membaca instruksi Camat, mengisi disposisi, memilih satu atau beberapa Kasi, memilih metode paralel/berurutan |
| Kasi | Mengonfirmasi tugas, mengerjakan, mengunggah bukti, menandai selesai |
| Admin | Mengelola pengguna, jabatan, bagian, dan pengaturan sistem |

Hak akses disimpan pada tabel `permissions` dan `permission_role`. Frontend hanya
menyembunyikan menu; backend tetap memeriksa izin pada setiap endpoint.

## 4. Cakupan fitur

- Surat masuk: nomor agenda otomatis, identitas surat, scan dokumen, pencarian, filter.
- Disposisi digital: lembar disposisi bertahap, riwayat revisi, cetak PDF.
- Tugas Kasi: paralel dan berurutan, status per Kasi, hasil dan bukti pekerjaan.
- Monitoring: timeline perjalanan surat dan status yang berbeda tiap tahap.
- Surat keluar: nomor otomatis yang dapat dikonfigurasi, rekap bulanan, ekspor PDF/Excel.
- Arsip: pencarian teks dokumen, filter, unduh satuan atau ZIP.
- Notifikasi: tersimpan di database, push FCM bila dikonfigurasi, pengingat manual
  dan pengingat tenggat otomatis harian.
- Laporan: surat masuk, surat keluar, disposisi, tugas, surat belum selesai, rekap
  bulanan dan tahunan, ekspor PDF/Excel.
- Scanner mobile: kamera/galeri, hitam-putih atau warna, urutan halaman, gabung PDF,
  unggah ke API.

## 5. Tahapan dan status

| Tahap | Status |
| --- | --- |
| 1. Audit dan setup | Selesai |
| 2. Database, autentikasi, role, master data | Selesai |
| 3. Surat masuk dan dokumen | Selesai |
| 4. Disposisi Camat dan Sekcam | Selesai |
| 5. Pemilihan Kasi, tugas paralel/berurutan | Selesai |
| 6. Monitoring, timeline, notifikasi | Selesai |
| 7. Surat keluar | Selesai |
| 8. Arsip, pencarian, OCR | Selesai (OCR perlu Tesseract atau teks dari perangkat) |
| 9. Scanner Flutter | Selesai (deteksi tepi otomatis belum; lihat catatan) |
| 10. Laporan PDF dan Excel | Selesai |
| 11. Integrasi website dan Flutter | Selesai |
| 12. Testing dan dokumentasi | Selesai untuk alur utama |

## 6. Yang perlu dikonfirmasi kantor

- Format resmi nomor surat dan nomor agenda. Nilai awal `AG` dan
  `{urut}/{kode}/{tahun}` dapat diubah di menu Pengaturan.
- Alamat, telepon, email, dan logo resmi kecamatan untuk kop dokumen.
- Akun pegawai, jabatan, dan bagian yang sebenarnya. Akun contoh hanya untuk uji.
- Kredensial Firebase dan lokasi Tesseract bila fitur tersebut dipakai.

## 7. Batasan yang diketahui

- Push notification hanya aktif setelah service account Firebase di server dan
  nilai Firebase pada build aplikasi tersedia. Tanpa itu, notifikasi tetap
  tersimpan di database.
- OCR otomatis di server hanya untuk berkas gambar. PDF memakai teks OCR yang
  dikirim dari perangkat.
- Deteksi tepi dan koreksi perspektif otomatis pada scanner belum diterapkan.
  Aplikasi memakai pemrosesan grayscale/kontras dan pemotongan manual lewat
  kamera bawaan perangkat.
- Belum ada konfigurasi backup otomatis. Ikuti panduan di
  `installation-guide.md` untuk backup manual/cron.
