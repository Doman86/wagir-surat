# Alur Sistem — Wagir Digital

## 1. Alur utama surat masuk

```mermaid
flowchart TD
    A[Pelayanan menerima surat] --> B[Catat identitas dan nomor agenda]
    B --> C[Scan / unggah dokumen]
    C --> D[Simpan surat]
    D --> E[Teruskan ke Camat]
    E --> F[Camat membaca surat]
    F --> G[Camat mengisi disposisi]
    G --> H[Teruskan ke Sekcam]
    H --> I[Sekcam membaca instruksi Camat]
    I --> J[Sekcam mengisi disposisi]
    J --> K[Pilih satu/beberapa Kasi]
    K --> L{Metode tugas}
    L -->|Paralel| M[Semua Kasi menerima tugas]
    L -->|Berurutan| N[Kasi pertama aktif, lainnya antri]
    M --> O[Kasi konfirmasi]
    N --> O
    O --> P[Kasi mengerjakan]
    P --> Q[Kasi menulis hasil dan bukti]
    Q --> R[Tugas selesai]
    R --> S{Semua tugas selesai?}
    S -->|Belum| T[Surat tetap diproses]
    S -->|Sudah| U[Surat selesai]
```

## 2. Tahap dan status

| Tahap | Aksi | Status hasil |
| --- | --- | --- |
| Pelayanan mencatat | simpan surat | `diterima_pelayanan` |
| Pelayanan meneruskan | teruskan ke Camat | `menunggu_camat` |
| Camat membuka | tandai dibaca | `dibaca_camat` |
| Camat mengisi disposisi | simpan, teruskan | `menunggu_sekcam` |
| Sekcam membuka | tandai dibaca | `dibaca_sekcam` |
| Sekcam meneruskan | pilih Kasi dan metode | `menunggu_konfirmasi_kasi` |
| Kasi konfirmasi | konfirmasi tugas | `dikonfirmasi_kasi` |
| Kasi mulai | mulai tugas | `diproses` |
| Semua Kasi selesai | tugas terakhir selesai | `selesai` |
| Kasi mengembalikan | kembalikan dengan alasan | `dikembalikan` |

Pengembalian tugas oleh Kasi menandai surat `dikembalikan` agar Pelayanan
memperbaiki data lalu meneruskan ulang. Tugas lain yang masih berjalan harus
diselesaikan atau dikembalikan sebelum penerusan ulang.

## 3. Tugas paralel

1. Sekcam memilih beberapa Kasi dan memilih `paralel`.
2. Sistem membuat satu baris `disposisi_penerima` per Kasi dalam satu transaksi.
3. Semua tugas berstatus `menunggu` dan semua Kasi mendapat notifikasi.
4. Setiap Kasi bekerja sendiri. Satu Kasi selesai tidak mengubah status Kasi lain.
5. Surat selesai hanya setelah semua tugas berstatus `selesai`.

## 4. Tugas berurutan

1. Sekcam memilih beberapa Kasi dan memilih `berurutan`.
2. Sistem mengurutkan tugas sesuai urutan pilihan Kasi (`urutan` 1, 2, dst.).
3. Hanya tugas pertama berstatus `menunggu`. Tugas berikutnya
   `menunggu_antrian`.
4. Saat tugas aktif selesai, tugas berikutnya otomatis berstatus `menunggu` dan
   pemiliknya mendapat notifikasi.
5. Surat selesai setelah tugas terakhir selesai.

## 5. Lembar disposisi

Satu surat memiliki satu `disposisi` induk. Isi lembar berkembang lewat
`disposisi_tahapan`:

1. Data awal oleh Pelayanan — diambil dari `surat_masuk`.
2. Instruksi Camat — `tahap = camat`, menyimpan pengguna, jabatan, waktu, isi.
3. Instruksi Sekcam — `tahap = sekcam`, menyimpan instruksi umum, metode, tenggat.
4. Penerima Kasi — `disposisi_penerima`, satu baris per Kasi dan instruksi khusus.
5. Hasil Kasi — `hasil`, `completed_at`, dan dokumen bukti.

Setiap perubahan instruksi dicatat di `disposisi_revisi`. Pratinjau dan cetak PDF
memakai tampilan `resources/views/pdf/lembar-disposisi.blade.php`.

## 6. Monitoring dan timeline

Setiap aksi penting menulis `riwayat_surat`: mencatat, meneruskan, membaca,
disposisi, membuat tugas, konfirmasi, mulai, selesai, mengembalikan, dan
menyelesaikan surat. Halaman detail surat menampilkan riwayat ini berurutan.
Pelayanan melihat seluruh perjalanan surat tetapi tidak dapat mengubah isi
disposisi pejabat.

## 7. Notifikasi

| Kejadian | Penerima | Jenis |
| --- | --- | --- |
| Surat diteruskan Pelayanan | Camat | `surat_baru` |
| Disposisi Camat | Sekcam | `disposisi_camat` |
| Tugas dibuat | Setiap Kasi terpilih | `tugas_baru` |
| Tugas antrian aktif | Kasi berikutnya | `tugas_aktif` |
| Kasi mengonfirmasi | Pelayanan | `tugas_dikonfirmasi` |
| Kasi selesai | Pelayanan | `tugas_selesai` |
| Semua tugas selesai | Pelayanan | `surat_selesai` |
| Pengingat manual | Pengguna tujuan | `pengingat` |
| Tenggat mendekat | Kasi | `tenggat_tugas` |
| Tenggat lewat | Kasi | `tugas_terlambat` |

Pengingat tenggat dijalankan otomatis setiap hari pukul 08.00 oleh perintah
`php artisan wagir:reminder-tenggat`. Jumlah hari sebelum tenggat diatur di
setting `reminder_deadline_days`. Pengingat yang sama tidak dikirim dua kali pada
hari yang sama.

## 8. Surat keluar

1. Pengguna membuka menu Surat Keluar dan menekan Tambah.
2. Sistem menawarkan nomor berikutnya dari format pada setting
   `format_nomor_surat` (placeholder `{urut}`, `{kode}`, `{tahun}`, `{bulan}`).
3. Nomor dapat diubah manual, tetapi duplikat ditolak.
4. Surat disimpan sebagai `draft` atau `final`, dengan dokumen opsional.
5. Rekap bulanan dan ekspor PDF/Excel memakai data dari database.

## 9. Arsip dan OCR

- Setiap dokumen yang diunggah otomatis masuk ke `arsip`.
- Pencarian memeriksa nomor surat, nomor agenda, pengirim, tujuan, perihal,
  judul, dan `search_text`.
- Bila Tesseract tersedia, endpoint OCR membaca gambar dan menyimpan teks ke
  `ocr_results` serta `arsip.search_text`.
- Untuk PDF, aplikasi pengirim dapat mengirim teks hasil OCR perangkat.
- Dokumen asli tidak diubah oleh OCR.
- Unduhan banyak dokumen dibuat sebagai ZIP dengan metode stored (tanpa
  kompresi), sehingga tidak memerlukan ekstensi `zip` PHP.
