export type Role = {
  id: number
  name: string
  label: string
}

export type User = {
  id: number
  name: string
  email: string
  phone: string | null
  is_active: boolean
  last_login_at: string | null
  role?: Role
  jabatan?: string | null
  bagian?: string | null
  permissions?: string[]
}

export type Dokumen = {
  id: number
  kategori: string
  nama_asli: string
  mime: string
  ukuran: number
  versi: number
  is_current: boolean
  uploader?: string | null
  has_ocr?: boolean
  download_url: string
  created_at: string
}

export type DisposisiTahapan = {
  id: number
  tahap: 'camat' | 'sekcam'
  nama_pengguna: string
  jabatan: string | null
  instruksi: string
  instruksi_khusus: Record<string, string> | null
  metode: 'paralel' | 'berurutan' | null
  tenggat: string | null
  diteruskan_kepada: string | null
  kepada: string | null
  unit: string | null
  tanggal_kembali: string | null
  status: string
  read_at: string | null
  acted_at: string | null
  created_at: string
  revisi: {
    id: number
    nama_pengguna: string | null
    instruksi_lama: string | null
    instruksi_baru: string | null
    catatan: string | null
    created_at: string
  }[]
}

export type Tugas = {
  id: number
  surat_masuk_id: number
  nomor_agenda?: string
  nomor_surat?: string
  perihal?: string
  asal_surat?: string
  kasi?: { id: number; name: string }
  instruksi_khusus: string | null
  urutan: number
  metode: 'paralel' | 'berurutan' | null
  status: string
  status_label: string
  tenggat: string | null
  confirmed_at: string | null
  started_at: string | null
  completed_at: string | null
  hasil: string | null
  catatan_hasil: string | null
  dokumen?: Dokumen[]
  instruksi_camat?: string | null
  instruksi_sekcam?: string | null
  can_confirm: boolean
  can_work: boolean
  created_at: string
}

export type SuratMasuk = {
  id: number
  nomor_agenda: string
  nomor_surat: string | null
  asal_surat: string
  pengirim: string | null
  tanggal_surat: string | null
  tanggal_diterima: string | null
  perihal: string
  isi_ringkas: string | null
  indeks: string | null
  kode: string | null
  is_rahasia: boolean
  is_penting: boolean
  is_rutin: boolean
  sifat: string
  status: string
  status_label: string
  tanggal_selesai: string | null
  catatan: string | null
  creator?: string | null
  current_holder?: string | null
  jumlah_tugas?: number
  jumlah_tugas_selesai?: number
  jumlah_dokumen?: number
  created_at: string
  updated_at: string
}

export type SuratMasukDetail = SuratMasuk & {
  disposisi: {
    id: number
    indeks: string | null
    kode: string | null
    is_rahasia: boolean
    is_penting: boolean
    is_rutin: boolean
    tanggal_penyelesaian: string | null
    status: string
    tahapan: DisposisiTahapan[]
  } | null
  penerima: Tugas[]
  tugas_saya: Tugas | null
  dokumen: Dokumen[]
  riwayat: {
    id: number
    aksi: string
    nama_pengguna: string | null
    jabatan: string | null
    status_dari: string | null
    status_ke: string | null
    status_ke_label: string | null
    keterangan: string | null
    created_at: string
  }[]
  permissions: {
    update: boolean
    forward_to_camat: boolean
    disposisi_camat: boolean
    disposisi_sekcam: boolean
    remind: boolean
    delete: boolean
  }
}

export type SuratKeluar = {
  id: number
  nomor_urut: number
  nomor_surat: string
  tanggal: string
  tahun: number
  tujuan: string
  perihal: string
  jenis_surat: string | null
  penandatangan: string | null
  kode_klasifikasi: string | null
  isi: string | null
  status: 'draft' | 'final'
  creator?: string | null
  dokumen?: Dokumen[]
  created_at: string
}

export type Arsip = {
  id: number
  dokumen_id: number
  judul: string
  kategori: string
  nomor_surat: string | null
  nomor_agenda: string | null
  pengirim: string | null
  tujuan: string | null
  perihal: string | null
  tanggal: string | null
  dokumen: Dokumen | null
  created_at: string
}

export type Notifikasi = {
  id: number
  type: string
  title: string
  body: string
  data: Record<string, unknown> | null
  surat_masuk_id: number | null
  is_read: boolean
  read_at: string | null
  created_at: string
}

export type MasterData = {
  roles: { id: number; name: string; label: string; permissions: string[] }[]
  jabatan: { id: number; name: string }[]
  bagian: { id: number; name: string }[]
  kasi: { id: number; name: string; jabatan: string | null }[]
  status_surat: { value: string; label: string }[]
  status_tugas: { value: string; label: string }[]
}

export type Dashboard = {
  sapaan: string
  statistik: {
    surat_masuk_total: number
    surat_masuk_aktif: number
    surat_masuk_selesai: number
    surat_keluar_bulan_ini: number
    tugas_saya: number
    notifikasi_belum_dibaca: number
    tindak_lanjut_total: number
  }
  status_counts: Record<string, number>
  surat_terbaru: SuratMasuk[]
  notifikasi_terbaru: Notifikasi[]
  aktivitas: {
    id: number
    aksi: string
    nama_pengguna: string | null
    surat_masuk_id: number
    keterangan: string | null
    status_ke: string | null
    created_at: string
  }[]
  menu: { key: string; label: string; permission: boolean }[]
}
