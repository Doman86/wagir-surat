import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { Plus, Search } from 'lucide-react'
import {
  Badge,
  Button,
  Card,
  EmptyState,
  Input,
  PageHeader,
  Pagination,
  Select,
  Spinner,
} from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { api, errorMessage } from '../lib/api'
import { formatDate } from '../lib/format'
import type { MasterData, SuratMasuk } from '../lib/types'

export default function SuratMasukList() {
  const { hasPermission } = useAuth()
  const [items, setItems] = useState<SuratMasuk[]>([])
  const [meta, setMeta] = useState<{ current_page: number; last_page: number; total: number; counts: Record<string, number> } | null>(null)
  const [statuses, setStatuses] = useState<MasterData['status_surat']>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [page, setPage] = useState(1)

  const [q, setQ] = useState('')
  const [status, setStatus] = useState('')
  const [dari, setDari] = useState('')
  const [sampai, setSampai] = useState('')
  const [sifat, setSifat] = useState('')

  useEffect(() => {
    api.get('/master/data').then(({ data }) => setStatuses(data.status_surat)).catch(() => undefined)
  }, [])

  useEffect(() => {
    setLoading(true)
    setError('')
    api
      .get('/surat-masuk', { params: { q, status, dari, sampai, sifat, page, per_page: 10 } })
      .then(({ data }) => {
        setItems(data.data)
        setMeta(data.meta)
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [q, status, dari, sampai, sifat, page])

  return (
    <div>
      <PageHeader
        title="Surat Masuk & Disposisi"
        description="Catat surat, pantau disposisi Camat dan Sekcam, serta tindak lanjut Kasi."
        action={
          hasPermission('surat_masuk.create') ? (
            <Link to="/surat-masuk/baru">
              <Button>
                <Plus size={16} /> Catat Surat Baru
              </Button>
            </Link>
          ) : undefined
        }
      />

      <Card className="mb-4 p-4 sm:p-5">
        <div className="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-6">
          <div className="relative sm:col-span-2 lg:col-span-2">
            <Search className="pointer-events-none absolute left-4 top-3.5 text-slate-400" size={20} />
            <Input
              className="input-search"
              placeholder="Cari nomor agenda, asal surat, perihal..."
              value={q}
              onChange={(event) => {
                setPage(1)
                setQ(event.target.value)
              }}
            />
          </div>
          <Select
            value={status}
            onChange={(event) => {
              setPage(1)
              setStatus(event.target.value)
            }}
          >
            <option value="">Semua status</option>
            {statuses.map((item) => (
              <option key={item.value} value={item.value}>
                {item.label}
              </option>
            ))}
          </Select>
          <Select
            value={sifat}
            onChange={(event) => {
              setPage(1)
              setSifat(event.target.value)
            }}
          >
            <option value="">Semua sifat</option>
            <option value="biasa">Biasa</option>
            <option value="penting">Penting</option>
            <option value="segera">Segera</option>
            <option value="rahasia">Rahasia</option>
          </Select>
          <label className="block min-w-0">
            <span className="mb-1 block text-xs font-semibold text-slate-600">Dari tanggal</span>
            <Input
              type="date"
              value={dari}
              onChange={(event) => {
                setPage(1)
                setDari(event.target.value)
              }}
            />
          </label>
          <label className="block min-w-0">
            <span className="mb-1 block text-xs font-semibold text-slate-600">Sampai tanggal</span>
            <Input
              type="date"
              value={sampai}
              onChange={(event) => {
                setPage(1)
                setSampai(event.target.value)
              }}
            />
          </label>
        </div>
        {meta && (
          <p className="mt-3 text-sm leading-relaxed text-slate-600">
            {meta.total} surat ditemukan
            {status === '' &&
              Object.entries(meta.counts ?? {}).length > 0 &&
              ` · ${Object.entries(meta.counts)
                .map(([key, value]) => `${statuses.find((item) => item.value === key)?.label ?? key}: ${value}`)
                .join(' · ')}`}
          </p>
        )}
      </Card>

      <Card>
        {error && <p className="p-4 text-sm text-rose-700">{error}</p>}
        {loading ? (
          <Spinner />
        ) : items.length === 0 ? (
          <EmptyState
            title="Belum ada surat masuk"
            description="Surat yang dicatat oleh Pelayanan akan tampil di sini."
          />
        ) : (
          <>
            {/* Tampilan kartu untuk layar kecil dan HP. */}
            <div className="divide-y divide-slate-100 md:hidden">
              {items.map((surat) => (
                <Link
                  key={surat.id}
                  to={`/surat-masuk/${surat.id}`}
                  className="block px-4 py-4 transition-colors hover:bg-blue-50/40"
                >
                  <div className="flex items-start justify-between gap-3">
                    <p className="text-base font-semibold leading-snug text-slate-900">{surat.perihal}</p>
                    <Badge status={surat.status} label={surat.status_label} />
                  </div>
                  <p className="mt-1.5 text-sm text-slate-600">
                    {surat.nomor_agenda} · {surat.asal_surat}
                  </p>
                  <p className="mt-0.5 text-sm text-slate-500">
                    Diterima {formatDate(surat.tanggal_diterima)}
                    {surat.jumlah_tugas ? ` · Tugas ${surat.jumlah_tugas_selesai}/${surat.jumlah_tugas}` : ''}
                  </p>
                </Link>
              ))}
            </div>

            {/* Tampilan tabel untuk layar lebar. */}
            <div className="table-shell hidden md:block">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Nomor Agenda</th>
                    <th>Perihal</th>
                    <th>Asal Surat</th>
                    <th>Tanggal Diterima</th>
                    <th>Status</th>
                    <th>Tugas</th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((surat) => (
                    <tr key={surat.id}>
                      <td className="font-semibold text-blue-800">
                        <Link to={`/surat-masuk/${surat.id}`} className="hover:underline">
                          {surat.nomor_agenda}
                        </Link>
                      </td>
                      <td className="max-w-xs">
                        <p className="truncate font-medium text-slate-800">{surat.perihal}</p>
                        <p className="text-sm text-slate-500">{surat.nomor_surat ?? 'Tanpa nomor surat'}</p>
                      </td>
                      <td className="text-slate-600">{surat.asal_surat}</td>
                      <td className="text-slate-600">{formatDate(surat.tanggal_diterima)}</td>
                      <td>
                        <Badge status={surat.status} label={surat.status_label} />
                      </td>
                      <td className="text-slate-600">
                        {surat.jumlah_tugas ? `${surat.jumlah_tugas_selesai}/${surat.jumlah_tugas}` : '-'}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </>
        )}
        {meta && <Pagination page={meta.current_page} lastPage={meta.last_page} onChange={setPage} />}
      </Card>
    </div>
  )
}
