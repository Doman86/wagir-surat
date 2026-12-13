import { useEffect, useState } from 'react'
import { Download, FileArchive, Search } from 'lucide-react'
import { Button, Card, EmptyState, ErrorText, Input, PageHeader, Pagination, Select, Spinner } from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { api, downloadFile, errorMessage } from '../lib/api'
import { formatDate, formatSize } from '../lib/format'
import type { Arsip as ArsipItem } from '../lib/types'

const KATEGORI = [
  { value: '', label: 'Semua kategori' },
  { value: 'surat_masuk', label: 'Surat Masuk' },
  { value: 'surat_keluar', label: 'Surat Keluar' },
  { value: 'disposisi', label: 'Disposisi' },
  { value: 'tindak_lanjut', label: 'Bukti Tindak Lanjut' },
  { value: 'lampiran', label: 'Lampiran' },
]

export default function Arsip() {
  const { hasPermission } = useAuth()
  const [items, setItems] = useState<ArsipItem[]>([])
  const [meta, setMeta] = useState<{ current_page: number; last_page: number; total: number } | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [page, setPage] = useState(1)
  const [q, setQ] = useState('')
  const [kategori, setKategori] = useState('')
  const [tahun, setTahun] = useState('')

  useEffect(() => {
    setLoading(true)
    setError('')
    api
      .get('/arsip', { params: { q, kategori, tahun, page, per_page: 10 } })
      .then(({ data }) => {
        setItems(data.data)
        setMeta(data.meta)
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [q, kategori, tahun, page])

  const downloadZip = () =>
    downloadFile(`/arsip/zip?q=${encodeURIComponent(q)}&kategori=${kategori}&tahun=${tahun}`, 'arsip-wagir.zip').catch((err) =>
      setError(errorMessage(err)),
    )

  return (
    <div>
      <PageHeader
        title="Arsip Dokumen"
        description="Cari dokumen dari surat masuk, surat keluar, disposisi, dan bukti tindak lanjut."
        action={
          hasPermission('arsip.download') ? (
            <Button variant="secondary" onClick={() => void downloadZip()}>
              <FileArchive size={16} /> Unduh ZIP
            </Button>
          ) : undefined
        }
      />

      <Card className="mb-4 p-4">
        <div className="grid gap-3 md:grid-cols-4">
          <div className="relative md:col-span-2">
            <Search className="pointer-events-none absolute left-4 top-3.5 text-slate-400" size={20} />
            <Input
              className="input-search"
              placeholder="Cari nomor surat, agenda, pengirim, tujuan, perihal, isi OCR..."
              value={q}
              onChange={(event) => { setPage(1); setQ(event.target.value) }}
            />
          </div>
          <Select value={kategori} onChange={(event) => { setPage(1); setKategori(event.target.value) }}>
            {KATEGORI.map((item) => (
              <option key={item.value} value={item.value}>{item.label}</option>
            ))}
          </Select>
          <Select value={tahun} onChange={(event) => { setPage(1); setTahun(event.target.value) }}>
            <option value="">Semua tahun</option>
            {[0, 1, 2, 3, 4].map((offset) => {
              const value = new Date().getFullYear() - offset
              return <option key={value} value={value}>{value}</option>
            })}
          </Select>
        </div>
      </Card>

      {error && <ErrorText>{error}</ErrorText>}
      <Card>
        {loading ? (
          <Spinner />
        ) : items.length === 0 ? (
          <EmptyState title="Arsip tidak ditemukan" description="Ubah kata kunci atau filter pencarian." />
        ) : (
          <div className="overflow-x-auto">
            <table className="data-table">
              <thead>
                <tr>
                  <th>Judul Dokumen</th>
                  <th>Kategori</th>
                  <th>Nomor</th>
                  <th>Tanggal</th>
                  <th>Ukuran</th>
                  <th>Unduh</th>
                </tr>
              </thead>
              <tbody>
                {items.map((arsip) => (
                  <tr key={arsip.id}>
                    <td className="max-w-xs">
                      <p className="truncate font-medium text-slate-800">{arsip.judul}</p>
                      <p className="truncate text-sm text-slate-500">{arsip.perihal ?? arsip.pengirim ?? arsip.tujuan ?? '-'}</p>
                    </td>
                    <td className="text-slate-600">{KATEGORI.find((item) => item.value === arsip.kategori)?.label ?? arsip.kategori}</td>
                    <td className="text-slate-600">{arsip.nomor_surat ?? arsip.nomor_agenda ?? '-'}</td>
                    <td className="text-slate-600">{formatDate(arsip.tanggal)}</td>
                    <td className="text-slate-600">{formatSize(arsip.dokumen?.ukuran)}</td>
                    <td>
                      {arsip.dokumen && hasPermission('arsip.download') ? (
                        <Button
                          size="sm"
                          variant="secondary"
                          onClick={() => void downloadFile(`/dokumen/${arsip.dokumen!.id}/unduh`, arsip.dokumen!.nama_asli).catch((err) => setError(errorMessage(err)))}
                        >
                          <Download size={14} /> Unduh
                        </Button>
                      ) : (
                        <span className="text-xs text-slate-400">-</span>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {meta && <Pagination page={meta.current_page} lastPage={meta.last_page} onChange={setPage} />}
      </Card>
    </div>
  )
}
