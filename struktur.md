# FINAL MASTER PROMPT
# PEMBANGUNAN WAGIR DIGITAL

## 1. PERAN AI

Bertindaklah sebagai Senior Full-Stack Developer, Laravel Architect, React Developer, Flutter Developer, Database Designer, UI/UX Designer, dan Software Tester.

Tugasmu adalah mengembangkan proyek bernama **WAGIR DIGITAL**, yaitu sistem informasi administrasi surat untuk Kantor Kecamatan Wagir, Kabupaten Malang.

Bangun aplikasi yang benar-benar berfungsi, terintegrasi, aman, mudah digunakan, dan siap diuji. Jangan hanya membuat tampilan frontend atau prototype statis.

Ikuti instruksi dan arsitektur berikut dengan ketat.

---

## 2. ARSITEKTUR TEKNOLOGI WAJIB

Gunakan teknologi berikut:

### Backend
- Laravel REST API.
- PHP 8.3 atau versi kompatibel yang tersedia.
- MySQL.
- Laravel Sanctum untuk autentikasi API.
- Laravel Policies/Gates atau permission system untuk otorisasi.
- Laravel Storage untuk file.
- Validasi menggunakan Form Request.
- Gunakan migration, model, controller, service, dan API Resource secara terstruktur.

### Website
- React.
- Vite.
- TypeScript jika struktur proyek mendukung.
- Tailwind CSS.
- React Router.
- Axios untuk komunikasi API.
- Gunakan komponen UI yang konsisten dan dapat digunakan ulang.

### Mobile
- Flutter.
- Dart.
- Provider atau state management yang sudah digunakan proyek jika masih layak.
- Integrasi REST API Laravel.
- Firebase Cloud Messaging.
- Fitur kamera dan document scanning.

### Database
- MySQL sebagai database utama.
- Website dan mobile menggunakan database yang sama melalui Laravel API.
- Jangan membuat database bisnis terpisah untuk React atau Flutter.

### LARANGAN ARSITEKTUR
- DILARANG menggunakan Node.js, Express, atau NestJS sebagai backend.
- DILARANG membuat backend bisnis kedua.
- DILARANG memindahkan logika bisnis utama ke React atau Flutter.
- DILARANG menggunakan data dummy sebagai pengganti database pada fitur produksi.
- Jangan membuat fitur palsu yang hanya mengubah tampilan tanpa menyimpan data.

Node.js hanya boleh digunakan sebagai tooling frontend seperti Vite dan npm.

---

## 3. LANGKAH PERTAMA: AUDIT PROYEK

Sebelum menulis atau mengubah kode:

1. Periksa seluruh struktur direktori proyek.
2. Periksa folder backend, web, mobile, database, dan docs.
3. Periksa package.json, composer.json, pubspec.yaml, file konfigurasi, dan struktur database jika tersedia.
4. Periksa teknologi yang benar-benar digunakan saat ini.
5. Identifikasi fitur yang sudah berfungsi.
6. Identifikasi fitur yang belum selesai.
7. Identifikasi error dan ketergantungan antarbagian.
8. Buat laporan audit singkat.
9. Buat rencana migrasi dari backend lama ke Laravel.

PENTING:
Backend lama mungkin masih menggunakan Node.js. Jangan langsung menghapusnya.

Buat backup terlebih dahulu jika diperlukan. Pertahankan kode frontend dan Flutter yang masih berguna. Jangan menghilangkan fitur yang sudah berfungsi tanpa alasan teknis.

Jika ada perubahan besar atau tindakan destruktif, jelaskan dampaknya dan minta persetujuan sebelum melanjutkan.

---

## 4. STRUKTUR PROYEK YANG DIHARAPKAN

Gunakan struktur berikut atau pertahankan struktur lama jika ada alasan teknis yang kuat.

wagir-digital/
├── backend/
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── routes/
│   ├── storage/
│   ├── tests/
│   └── ...
├── web/
│   ├── src/
│   ├── public/
│   └── ...
├── mobile/
│   ├── lib/
│   ├── android/
│   └── ...
├── docs/
│   ├── master-plan.md
│   ├── database-design.md
│   ├── system-flow.md
│   ├── api-documentation.md
│   └── installation-guide.md
└── README.md

Laravel harus berada di folder backend.

React harus berada di folder web.

Flutter harus berada di folder mobile.

Jangan membuat proyek baru di lokasi yang salah.

---

## 5. IDENTITAS DAN TUJUAN SISTEM

Nama aplikasi:
WAGIR DIGITAL

Instansi:
Kantor Kecamatan Wagir, Kabupaten Malang.

Fungsi utama:
1. Pengelolaan surat masuk.
2. Disposisi digital bertahap.
3. Tindak lanjut tugas Kasi.
4. Monitoring perjalanan surat.
5. Pengelolaan surat keluar.
6. Arsip dokumen digital.
7. Scanner dokumen.
8. Pencarian dokumen.
9. Laporan administrasi.
10. Notifikasi dan pengingat.

Sistem harus mengutamakan kemudahan penggunaan oleh pegawai pemerintahan.

---

## 6. ROLE DAN HAK AKSES

Buat empat role utama:

### A. PELAYANAN
Hak akses:
- Menerima surat.
- Mencatat identitas surat.
- Membuat nomor agenda.
- Scan dan mengunggah dokumen.
- Melihat dokumen surat.
- Meneruskan surat kepada Camat.
- Memantau seluruh proses sesuai kewenangan.
- Mengirim pengingat.
- Melihat riwayat surat.
- Mengelola surat keluar jika diberikan kewenangan.
- Mengakses arsip sesuai hak akses.

Pelayanan tidak boleh mengubah atau mengisi disposisi atas nama Camat dan Sekcam.

### B. CAMAT
Hak akses:
- Menerima notifikasi surat masuk.
- Melihat surat.
- Mengisi instruksi disposisi Camat.
- Menentukan arahan.
- Meneruskan surat kepada Sekcam.
- Melihat riwayat surat.

### C. SEKRETARIS CAMAT
Hak akses:
- Menerima surat dari Camat.
- Melihat instruksi Camat.
- Mengisi disposisi lanjutan.
- Memilih satu atau beberapa Kasi.
- Menentukan metode pembagian tugas.
- Meneruskan tugas.
- Memantau tindak lanjut Kasi.

### D. KASI
Hak akses:
- Menerima notifikasi tugas.
- Melihat surat dan instruksi.
- Mengonfirmasi penerimaan.
- Mengerjakan tugas.
- Menulis hasil tindak lanjut.
- Mengunggah bukti pekerjaan.
- Menandai tugas selesai.

Sediakan master data pengguna, jabatan, dan bagian. Jangan mengunci daftar nama Kasi secara permanen di kode. Admin yang berwenang harus dapat mengelola akun Kasi.

---

## 7. MODUL SURAT MASUK DAN DISPOSISI

Ini adalah modul utama sistem.

JANGAN memisahkan surat masuk dan disposisi menjadi dua modul yang tidak saling berhubungan.

Gunakan satu data surat masuk dengan satu lembar disposisi induk yang berkembang sesuai tahapan.

### Tahap 1: PELAYANAN

Pelayanan menerima surat dari:
- Pemerintah Kabupaten.
- Bupati atau instansi pemerintah.
- Instansi lain.
- Masyarakat.
- Pengirim lainnya.

Pelayanan melakukan:
1. Menerima surat.
2. Mengisi nomor agenda.
3. Mengisi nomor surat.
4. Mengisi asal surat.
5. Mengisi tanggal surat.
6. Mengisi tanggal diterima.
7. Mengisi perihal.
8. Mengisi isi ringkas.
9. Mengisi indeks dan kode jika tersedia.
10. Mengunggah dokumen hasil scan.
11. Memeriksa pratinjau.
12. Menyimpan surat.
13. Meneruskan surat kepada Camat.

Setelah dikirim, Camat menerima notifikasi.

### Tahap 2: CAMAT

Camat:
1. Melihat notifikasi surat baru.
2. Membuka surat.
3. Membaca dokumen.
4. Melihat identitas surat.
5. Mengisi bagian disposisi Camat.
6. Menulis instruksi atau informasi.
7. Menentukan tenggat jika diperlukan.
8. Menyimpan disposisi.
9. Meneruskan surat kepada Sekcam.

Instruksi Camat harus tersimpan dengan identitas Camat dan waktu pengisian.

### Tahap 3: SEKCAM

Sekcam:
1. Menerima notifikasi.
2. Membaca surat.
3. Membaca instruksi Camat.
4. Menulis instruksi atau informasi lanjutan.
5. Memilih Kasi melalui dropdown atau pilihan daftar akun.
6. Dapat memilih lebih dari satu Kasi.
7. Memilih metode pembagian tugas.

Metode pembagian tugas:

A. PARALEL:
Semua Kasi terpilih menerima tugas pada waktu yang sama.

B. BERURUTAN:
Tugas diteruskan sesuai urutan setelah tahap sebelumnya diselesaikan.

Jangan membuat nama Kasi secara hardcode. Ambil pilihan dari master data akun aktif yang memiliki role Kasi.

Jika memilih beberapa Kasi, buat tugas tindak lanjut terpisah untuk setiap penerima.

Sekcam dapat memberikan instruksi umum dan instruksi khusus untuk setiap Kasi.

### Tahap 4: KASI

Kasi:
1. Mendapatkan notifikasi.
2. Melihat detail surat.
3. Membaca disposisi Camat.
4. Membaca instruksi Sekcam.
5. Mengonfirmasi penerimaan.
6. Menulis hasil pekerjaan.
7. Mengunggah dokumen bukti.
8. Menandai tugas selesai.

Setiap Kasi memiliki status masing-masing.

### Tahap 5: PENYELESAIAN

Surat dapat dinyatakan selesai setelah semua tugas wajib selesai.

Jangan menganggap surat selesai hanya karena sudah diteruskan kepada Kasi.

Pelayanan tetap dapat melihat seluruh perjalanan surat.

---

## 8. LEMBAR DISPOSISI DIGITAL

Gunakan formulir yang mengikuti contoh lembar disposisi resmi yang diberikan pengguna.

Pertahankan field:

- Indeks.
- Rahasia.
- Penting.
- Rutin.
- Kode.
- Tanggal Penyelesaian.
- Nomor Surat.
- Asal Surat.
- Isi Ringkas.
- Tanggal Diterima Pengolah.
- Instruksi/Informasi.
- Diteruskan Kepada.
- Kepada.
- Unit.
- Tanggal Kembali.

Jangan menghilangkan struktur formulir aslinya.

Buat proses pengisian bertahap:

I. Data awal oleh Pelayanan.

II. Instruksi/Informasi Camat.

III. Instruksi/Informasi Sekcam.

IV. Penerima Kasi dan pembagian tugas.

V. Hasil tindak lanjut Kasi.

Setiap bagian harus menyimpan:
- user_id.
- nama pengguna saat tindakan.
- jabatan.
- tanggal dan waktu.
- isi instruksi.
- penerima.
- status.
- riwayat revisi.

Buat halaman pratinjau lembar disposisi yang menyerupai formulir resmi.

Sediakan cetak dan ekspor PDF.

Tata letak PDF harus rapi, formal, mudah dibaca, dan tidak terpotong saat dicetak.

---

## 9. STATUS DAN MONITORING

Gunakan status yang berbeda untuk setiap tahapan.

Contoh status:
- Diterima Pelayanan.
- Menunggu Camat.
- Dibaca Camat.
- Menunggu Disposisi Camat.
- Sudah Didisposisi Camat.
- Menunggu Sekcam.
- Dibaca Sekcam.
- Sudah Didisposisi Sekcam.
- Menunggu Konfirmasi Kasi.
- Sudah Dikonfirmasi Kasi.
- Sedang Diproses.
- Selesai.
- Dikembalikan untuk Perbaikan.

Penting:
- Dibaca tidak sama dengan didisposisi.
- Dikirim tidak sama dengan diterima.
- Dikonfirmasi tidak sama dengan selesai.
- Satu Kasi selesai tidak berarti semua Kasi selesai.

Buat timeline perjalanan surat yang mencatat semua aktivitas.

Pelayanan dapat memonitor dan mengirim pengingat, tetapi tidak boleh mengubah isi disposisi pejabat.

---

## 10. MODUL SURAT KELUAR

Buat fitur:
- Tambah surat keluar.
- Nomor surat.
- Tanggal.
- Tujuan.
- Perihal.
- Jenis surat.
- Penandatangan.
- Unggah file.
- Pratinjau PDF.
- Pencarian.
- Filter tanggal, bulan, dan tahun.
- Pencegahan nomor surat ganda.
- Riwayat perubahan.
- Rekap bulanan.
- Rekap tahunan.
- Ekspor Excel dan PDF.

Format nomor surat harus dapat dikonfigurasi berdasarkan aturan resmi Kecamatan Wagir.

Jangan mengarang format nomor surat.

---

## 11. MODUL ARSIP DOKUMEN

Buat arsip terpusat yang terhubung langsung dengan surat.

Kategori:
- Surat masuk.
- Surat keluar.
- Disposisi.
- Bukti tindak lanjut.
- Lampiran.

Fitur:
- Pencarian nomor surat.
- Pencarian nomor agenda.
- Pencarian pengirim.
- Pencarian tujuan.
- Pencarian perihal.
- Pencarian nama orang.
- Pencarian isi dokumen melalui OCR.
- Filter tanggal, bulan, tahun.
- Filter kategori.
- Filter Kasi.
- Filter status.
- Unduh dokumen.
- Unduh kumpulan dokumen sebagai ZIP.

Jangan membuat duplikasi dokumen tanpa alasan.

Pertahankan dokumen asli dan catat versi perubahan.

Terapkan pembatasan akses dokumen sesuai kewenangan.

---

## 12. SMART DOCUMENT SCANNER

Implementasikan scanner pada Flutter.

Fitur:
- Kamera HP.
- Deteksi tepi dokumen.
- Crop otomatis.
- Koreksi perspektif.
- Pengaturan kontras.
- Pengaturan kecerahan.
- Grayscale.
- Hitam putih.
- Mode warna.
- Multi-page scanning.
- Mengatur urutan halaman.
- Menghapus halaman.
- Pratinjau.
- Menggabungkan halaman menjadi PDF.
- Upload ke Laravel API.

Jangan sekadar mengunggah foto JPG jika pengguna memilih fitur scan PDF.

OCR:
- Ekstrak teks dari dokumen.
- Simpan hasil OCR.
- Hubungkan teks OCR dengan dokumen.
- Buat isi dokumen dapat dicari.
- Jangan mengganti atau merusak dokumen asli dengan hasil OCR.

Pilih package yang kompatibel dengan versi Flutter proyek setelah melakukan pemeriksaan.

---

## 13. MODUL NOTIFIKASI

Gunakan Firebase Cloud Messaging.

Kirim notifikasi ketika:
- Pelayanan meneruskan surat ke Camat.
- Camat memberikan disposisi.
- Surat diteruskan kepada Sekcam.
- Sekcam memberikan instruksi.
- Sekcam memilih Kasi.
- Kasi menerima tugas.
- Ada tenggat pekerjaan.
- Tugas terlambat.
- Kasi menyelesaikan tugas.

Sediakan notifikasi dalam aplikasi dan push notification.

Simpan notifikasi di database agar pengguna tetap dapat melihat riwayat meskipun notifikasi push tidak diterima.

Tambahkan pengingat manual oleh Pelayanan dan pengingat otomatis yang dapat dikonfigurasi.

---

## 14. MODUL LAPORAN

Buat laporan:
- Surat masuk.
- Surat keluar.
- Disposisi.
- Tugas Kasi.
- Surat belum selesai.
- Rekap per bulan.
- Rekap per tahun.

Fitur:
- Filter tanggal.
- Filter bulan.
- Filter tahun.
- Filter status.
- Filter pengirim.
- Filter Kasi.
- Export PDF.
- Export Excel.

Pastikan laporan berasal dari database asli.

---

## 15. DATABASE

Rancang database relasional MySQL.

Minimal tabel:

- users
- roles
- permissions
- surat_masuk
- surat_keluar
- disposisi
- disposisi_tahapan
- disposisi_penerima
- tindak_lanjut
- dokumen
- arsip
- riwayat_surat
- notifications
- device_tokens
- ocr_results
- settings
- audit_logs

Buat migration dan foreign key dengan benar.

Gunakan transaksi database untuk proses penting seperti penerusan disposisi dan pembuatan tugas ke banyak Kasi.

Cegah:
- Duplikasi nomor surat yang seharusnya unik.
- Tugas ganda yang tidak disengaja.
- Perubahan instruksi tanpa hak.
- Pengiriman tugas yang gagal sebagian tanpa penanganan.

Jangan hanya membuat tabel tanpa relasi yang jelas.

Dokumentasikan ERD dan relasi database.

---

## 16. DESAIN WEBSITE

Gunakan konsep:

FRIENDLY GOVERNMENT ADMINISTRATION

Jangan membuat tampilan dashboard SaaS yang terlalu ramai.

Jangan menggunakan sidebar kiri sebagai navigasi utama dashboard.

Ketika login, pengguna langsung melihat halaman utama dengan:

- Logo Kecamatan Wagir.
- Nama Wagir Digital.
- Notifikasi.
- Profil pengguna.
- Sapaan.
- Kotak menu utama.
- Ringkasan pekerjaan.
- Aktivitas terbaru.

Menu utama berbentuk kartu besar:

1. Surat Masuk & Disposisi.
2. Surat Keluar.
3. Arsip Dokumen.
4. Laporan.
5. Notifikasi.

Menu Pengguna dan Pengaturan hanya terlihat bagi pengguna yang berhak.

Desain:
- Putih sebagai warna latar.
- Biru sebagai warna utama.
- Warna status yang mudah dikenali.
- Ikon sederhana.
- Kartu menu dengan sudut membulat.
- Tipografi jelas.
- Tombol besar.
- Formulir mudah dipahami.
- Tabel rapi.
- Ruang antar elemen cukup.
- Tidak menggunakan animasi berlebihan.
- Responsif untuk desktop, tablet, dan HP.

Setiap halaman harus memiliki judul, keterangan fungsi, tombol aksi utama, pencarian, filter yang relevan, dan informasi status.

Gunakan bahasa Indonesia yang sederhana.

Hindari istilah teknis yang tidak dibutuhkan pengguna.

Jangan membuat menu kosong atau tombol yang tidak berfungsi.

---

## 17. DESAIN APLIKASI FLUTTER

Aplikasi mobile harus:
- Memiliki desain konsisten dengan website.
- Menggunakan API Laravel.
- Login sesuai role.
- Dashboard menyesuaikan pengguna.
- Menerima notifikasi.
- Menampilkan daftar surat.
- Membuka detail surat.
- Menampilkan lembar disposisi.
- Mendukung scanner dokumen.
- Mengunggah hasil scan.
- Mengunggah bukti tindak lanjut.
- Mendukung pratinjau dokumen.
- Menampilkan status dan timeline.

Optimalkan antarmuka untuk layar HP.

Jangan sekadar mengecilkan tampilan website ke ukuran HP.

---

## 18. KEAMANAN

Terapkan:
- Password hashing.
- Sanctum.
- Authorization pada setiap endpoint.
- Validasi file.
- Validasi input.
- Pembatasan file upload.
- Audit log.
- Riwayat revisi.
- Proteksi dokumen.
- Backup database.
- Backup file.
- Pengamanan endpoint.
- Penanganan error yang jelas.

Jangan mempercayai role yang dikirim dari frontend. Ambil kewenangan dari pengguna yang terautentikasi di backend.

---

## 19. TESTING DAN QUALITY CONTROL

Buat pengujian untuk:

1. Login setiap role.
2. Pelayanan mendaftarkan surat.
3. Pelayanan mengunggah dokumen.
4. Camat menerima notifikasi.
5. Camat mengisi disposisi.
6. Sekcam menerima surat.
7. Sekcam mengisi instruksi.
8. Sekcam memilih satu Kasi.
9. Sekcam memilih beberapa Kasi.
10. Pembagian tugas paralel.
11. Pembagian tugas berurutan.
12. Kasi mengonfirmasi tugas.
13. Kasi mengunggah hasil.
14. Surat selesai.
15. Pelayanan memonitor.
16. Surat keluar.
17. Pencarian arsip.
18. Ekspor PDF.
19. Ekspor Excel.
20. Scanner dan OCR.
21. Hak akses dokumen.
22. Pengujian akses ilegal.
23. Pengujian notifikasi.

Jangan menyatakan fitur selesai jika belum diuji.

---

## 20. STRATEGI PENGERJAAN

Jangan mengerjakan semua fitur secara acak.

Kerjakan bertahap:

TAHAP 1:
Audit proyek, dokumentasi, dan setup Laravel.

TAHAP 2:
Database, autentikasi, role, permission, dan master data pengguna.

TAHAP 3:
Modul surat masuk dan dokumen.

TAHAP 4:
Lembar disposisi Camat dan Sekcam.

TAHAP 5:
Pemilihan Kasi, tugas paralel dan berurutan.

TAHAP 6:
Monitoring, timeline dan notifikasi.

TAHAP 7:
Surat keluar.

TAHAP 8:
Arsip, pencarian dan OCR.

TAHAP 9:
Scanner Flutter.

TAHAP 10:
Laporan PDF dan Excel.

TAHAP 11:
Integrasi website dan Flutter.

TAHAP 12:
Testing, perbaikan, dokumentasi dan deployment.

Setelah setiap tahap:
- Periksa kode.
- Jalankan migration.
- Jalankan test.
- Periksa API.
- Periksa tampilan.
- Periksa hak akses.
- Catat pekerjaan yang selesai.
- Catat pekerjaan yang belum selesai.
- Perbarui dokumentasi.

Jangan mengaku berhasil jika perintah belum dijalankan atau test belum lolos.

---

## 21. ATURAN KERJA AI CLI

1. Selalu periksa file sebelum mengubahnya.
2. Jangan menghapus kode lama yang masih digunakan.
3. Jangan membuat file duplikat tanpa alasan.
4. Jangan membuat data dummy untuk menggantikan backend.
5. Jangan menulis seluruh aplikasi dalam satu file.
6. Gunakan komponen reusable.
7. Gunakan struktur kode yang mudah dipelihara.
8. Dokumentasikan konfigurasi.
9. Jangan menampilkan password atau secret di frontend.
10. Jangan mengubah konfigurasi Firebase tanpa pemeriksaan.
11. Jangan mengganti versi dependency secara sembarangan.
12. Jangan menginstal package sebelum memeriksa kompatibilitasnya.
13. Jika ada informasi yang belum tersedia, gunakan konfigurasi yang dapat diubah dan dokumentasikan hal yang perlu dikonfirmasi.
14. Jangan mengarang nama Kasi, nomor surat resmi, kop surat resmi, atau kebijakan kantor.
15. Pastikan semua menu dan tombol memiliki fungsi nyata.

---

## 22. HASIL AKHIR YANG DIHARAPKAN

WAGIR DIGITAL harus menghasilkan:

- Website React yang berfungsi.
- Backend Laravel REST API.
- Database MySQL.
- Aplikasi Flutter.
- Login dan role pengguna.
- Modul surat masuk dan disposisi.
- Lembar disposisi digital.
- Pembagian tugas Kasi.
- Monitoring surat.
- Surat keluar.
- Arsip dokumen.
- Scanner PDF.
- OCR.
- Notifikasi FCM.
- Laporan PDF dan Excel.
- Dokumentasi instalasi.
- Dokumentasi API.
- Dokumentasi database.
- Dokumentasi penggunaan.

## 23. PERINTAH AWAL

Mulai dengan AUDIT PROYEK terlebih dahulu.

Jangan langsung membuat semua fitur.

Berikan laporan:
1. Struktur proyek saat ini.
2. Teknologi yang ditemukan.
3. Kondisi backend.
4. Kondisi website.
5. Kondisi Flutter.
6. Kondisi database.
7. Error yang ditemukan.
8. File yang perlu dipertahankan.
9. Rencana migrasi ke Laravel.
10. Urutan implementasi yang paling aman.

Setelah audit, mulai tahap pertama dan lanjutkan pembangunan secara bertahap sesuai kemampuan serta akses yang tersedia.

TARGET UTAMA:

Membangun sistem administrasi surat Kecamatan Wagir yang benar-benar berfungsi, terintegrasi, aman, mudah dipahami pegawai, dan dapat dikembangkan dalam jangka panjang.