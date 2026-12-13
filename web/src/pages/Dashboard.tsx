import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import {
  Archive,
  Bell,
  ChevronRight,
  ClipboardList,
  FileInput,
  FileOutput,
  Settings,
  Users,
} from 'lucide-react'
import { Badge, Card, Spinner } from '../components/ui'
import { api, errorMessage } from '../lib/api'
import { formatDate, formatDateTime } from '../lib/format'
import type { Dashboard as DashboardData } from '../lib/types'

const MENU_META: Record<string, { icon: typeof FileInput; to: string; description: string }> = {
  'surat-masuk': { icon: FileInput, to: '/surat-masuk', description: 'Catat surat, disposisi, dan pantau perjalanan surat.' },
  'surat-keluar': { icon: FileOutput, to: '/surat-keluar', description: 'Kelola nomor, arsip, dan rekap surat keluar.' },
  arsip: { icon: Archive, to: '/arsip', description: 'Cari dan unduh dokumen surat yang tersimpan.' },
  laporan: { icon: ClipboardList, to: '/laporan', description: 'Lihat dan ekspor laporan administrasi surat.' },
  notifikasi: { icon: Bell, to: '/notifikasi', description: 'Baca pemberitahuan dan pengingat tugas.' },
  pengguna: { icon: Users, to: '/pengguna', description: 'Kelola akun pegawai dan pengaturan sistem.' },
}

export default function Dashboard() {
  const [data, setData] = useState<DashboardData | null>(null)
  const [error, setError] = useState('')

  useEffect(() => {
    api
      .get('/dashboard')
      .then((response) => setData(response.data))
      .catch((err) => setError(errorMessage(err)))
  }, [])

  if (error) return <Card className="p-6 text-sm text-rose-700">{error}</Card>
  if (!data) return <Spinner />

  const stats = [
    { label: 'Surat masuk', value: data.statistik.surat_masuk_total, tone: 'text-blue-700' },
    { label: 'Surat berjalan', value: data.statistik.surat_masuk_aktif, tone: 'text-amber-700' },
    { label: 'Surat selesai', value: data.statistik.surat_masuk_selesai, tone: 'text-emerald-700' },
    { label: 'Tugas saya', value: data.statistik.tugas_saya, tone: 'text-sky-700' },
    { label: 'Surat keluar bulan ini', value: data.statistik.surat_keluar_bulan_ini, tone: 'text-slate-700' },
    { label: 'Notifikasi belum dibaca', value: data.statistik.notifikasi_belum_dibaca, tone: 'text-rose-700' },
  ]

  return (
    <div className="space-y-6">
      <Card className="bg-gradient-to-r from-blue-700 to-blue-600 p-6 text-white sm:p-8">
        <p className="text-base text-blue-100">{data.sapaan},</p>
        <h1 className="mt-1 text-[28px] font-extrabold leading-tight sm:text-[34px]">
          Selamat datang di Wagir Digital
        </h1>
        <p className="mt-2 max-w-2xl text-base leading-relaxed text-blue-100">
          Kelola surat masuk, disposisi, dan tugas dengan mudah. Pilih menu di bawah untuk mulai bekerja.
        </p>
        {data.statistik.tugas_saya > 0 && (
          <Link
            to="/tugas"
            className="mt-5 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-base font-semibold text-blue-800 shadow-sm hover:bg-blue-50"
          >
            <ClipboardList size={18} /> {data.statistik.tugas_saya} tugas menunggu tindakan
            <ChevronRight size={18} />
          </Link>
        )}
      </Card>

      <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
        {stats.map((stat) => (
          <Card key={stat.label} className="p-4 sm:p-5">
            <p className="text-sm font-medium leading-snug text-slate-600">{stat.label}</p>
            <p className={`mt-1.5 text-3xl font-extrabold leading-none sm:text-4xl ${stat.tone}`}>{stat.value}</p>
          </Card>
        ))}
      </div>

      <div>
        <h2 className="mb-3 text-xl font-bold text-slate-900">Menu Utama</h2>
        <p className="mb-4 text-sm text-slate-600">Pilih salah satu menu untuk mulai bekerja.</p>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {data.menu
            .filter((item) => item.permission)
            .map((item) => {
              const meta = MENU_META[item.key] ?? { icon: ChevronRight, to: '/', description: '' }
              const Icon = meta.icon
              return (
                <Link
                  key={item.key}
                  to={meta.to}
                  className="group flex items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md"
                >
                  <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700 group-hover:bg-blue-700 group-hover:text-white">
                    <Icon size={26} />
                  </span>
                  <span className="min-w-0 flex-1">
                    <span className="block text-lg font-bold text-slate-800">{item.label}</span>
                    <span className="mt-1 block text-sm leading-relaxed text-slate-600">{meta.description}</span>
                  </span>
                  <ChevronRight size={20} className="mt-1 shrink-0 text-slate-300 group-hover:text-blue-600" />
                </Link>
              )
            })}
          {data.menu.some((item) => item.key === 'notifikasi') && (
            <Link
              to="/tugas"
              className="group flex items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md"
            >
              <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 group-hover:bg-emerald-700 group-hover:text-white">
                <ClipboardList size={26} />
              </span>
              <span className="min-w-0 flex-1">
                <span className="block text-lg font-bold text-slate-800">Tugas Tindak Lanjut</span>
                <span className="mt-1 block text-sm leading-relaxed text-slate-600">Konfirmasi dan selesaikan tugas dari Sekcam.</span>
              </span>
              <ChevronRight size={20} className="mt-1 shrink-0 text-slate-300 group-hover:text-emerald-600" />
            </Link>
          )}
        </div>
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 className="text-lg font-bold text-slate-800">Surat Terbaru</h2>
            <Link to="/surat-masuk" className="text-sm font-semibold text-blue-700 hover:underline">
              Lihat semua
            </Link>
          </div>
          <div className="divide-y divide-slate-100">
            {data.surat_terbaru.length === 0 && (
              <p className="px-5 py-8 text-center text-sm text-slate-600">Belum ada surat masuk.</p>
            )}
            {data.surat_terbaru.map((surat) => (
              <Link
                key={surat.id}
                to={`/surat-masuk/${surat.id}`}
                className="flex items-center gap-4 px-5 py-3 hover:bg-slate-50"
              >
                <div className="min-w-0 flex-1">
                  <p className="truncate text-base font-semibold text-slate-800">{surat.perihal}</p>
                  <p className="mt-0.5 truncate text-sm text-slate-600">
                    {surat.nomor_agenda} · {surat.asal_surat} · {formatDate(surat.tanggal_diterima)}
                  </p>
                </div>
                <Badge status={surat.status} label={surat.status_label} />
              </Link>
            ))}
          </div>
        </Card>

        <Card>
          <div className="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 className="text-lg font-bold text-slate-800">Aktivitas Terbaru</h2>
            <Settings size={16} className="text-slate-300" />
          </div>
          <div className="divide-y divide-slate-100">
            {data.aktivitas.length === 0 && (
              <p className="px-5 py-8 text-center text-sm text-slate-600">Belum ada aktivitas.</p>
            )}
            {data.aktivitas.map((item) => (
              <div key={item.id} className="px-5 py-3">
                <p className="text-base text-slate-800">{item.keterangan ?? item.aksi}</p>
                <p className="mt-0.5 text-sm text-slate-500">
                  {item.nama_pengguna ?? '-'} · {formatDateTime(item.created_at)}
                </p>
              </div>
            ))}
          </div>
        </Card>
      </div>
    </div>
  )
}
