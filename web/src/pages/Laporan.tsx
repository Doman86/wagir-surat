import { useCallback, useEffect, useState } from 'react'
import { Download } from 'lucide-react'
import { Button, Card, EmptyState, ErrorText, Field, Input, PageHeader, Select, Spinner } from '../components/ui'
import { api, downloadFile, errorMessage } from '../lib/api'
import { BULAN } from '../lib/format'
import type { MasterData } from '../lib/types'

type LaporanData = {
  judul: string
  headings: string[]
  rows: (string | number)[][]
  ringkasan: Record<string, number>
  periode: string
  jenis: string
}

const JENIS = [
  ['surat_masuk', 'Surat Masuk'],
  ['surat_keluar', 'Surat Keluar'],
  ['disposisi', 'Disposisi'],
  ['tugas', 'Tugas Kasi'],
  ['belum_selesai', 'Surat Belum Selesai'],
  ['rekap_bulanan', 'Rekap Bulanan'],
  ['rekap_tahunan', 'Rekap Tahunan'],
] as const

export default function Laporan() {
  const [jenis, setJenis] = useState('surat_masuk')
  const [data, setData] = useState<LaporanData | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [filters, setFilters] = useState({ dari: '', sampai: '', bulan: '', tahun: String(new Date().getFullYear()), status: '', pengirim: '', kasi_id: '', q: '' })
  const [master, setMaster] = useState<MasterData | null>(null)
  const [busyExport, setBusyExport] = useState(false)

  useEffect(() => {
    api.get('/master/data').then(({ data }) => setMaster(data)).catch(() => undefined)
  }, [])

  const query = useCallback(() => {
    const params = new URLSearchParams({ jenis })
    Object.entries(filters).forEach(([key, value]) => {
      if (value) params.append(key, value)
    })
    return params
  }, [jenis, filters])

  useEffect(() => {
    setLoading(true)
    setError('')
    api
      .get(`/laporan?${query().toString()}`)
      .then(({ data }) => setData(data))
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [query])

  const exportFile = async (format: 'pdf' | 'xls') => {
    setBusyExport(true)
    try {
      await downloadFile(`/laporan/export/${format}?${query().toString()}`, `laporan-${jenis}.${format}`)
    } catch (err) {
      setError(errorMessage(err))
    } finally {
      setBusyExport(false)
    }
  }

  return (
    <div>
      <PageHeader title="Laporan" description="Laporan diambil langsung dari database. Pilih jenis dan periode, lalu ekspor." />

      <Card className="mb-4 p-4">
        <div className="grid gap-3 md:grid-cols-4">
          <Field label="Jenis laporan">
            <Select value={jenis} onChange={(event) => setJenis(event.target.value)}>
              {JENIS.map(([value, label]) => (
                <option key={value} value={value}>{label}</option>
              ))}
            </Select>
          </Field>
          <Field label="Dari tanggal">
            <Input type="date" value={filters.dari} onChange={(event) => setFilters({ ...filters, dari: event.target.value })} />
          </Field>
          <Field label="Sampai tanggal">
            <Input type="date" value={filters.sampai} onChange={(event) => setFilters({ ...filters, sampai: event.target.value })} />
          </Field>
          <Field label="Status">
            <Select value={filters.status} onChange={(event) => setFilters({ ...filters, status: event.target.value })}>
              <option value="">Semua status</option>
              {(master?.status_surat ?? []).map((item) => (
                <option key={item.value} value={item.value}>{item.label}</option>
              ))}
            </Select>
          </Field>
          <Field label="Bulan">
            <Select value={filters.bulan} onChange={(event) => setFilters({ ...filters, bulan: event.target.value })}>
              <option value="">Semua bulan</option>
              {BULAN.map((label, index) => (
                <option key={label} value={index + 1}>{label}</option>
              ))}
            </Select>
          </Field>
          <Field label="Tahun">
            <Select value={filters.tahun} onChange={(event) => setFilters({ ...filters, tahun: event.target.value })}>
              {[0, 1, 2, 3, 4].map((offset) => {
                const value = new Date().getFullYear() - offset
                return <option key={value} value={value}>{value}</option>
              })}
            </Select>
          </Field>
          <Field label="Pengirim">
            <Input value={filters.pengirim} onChange={(event) => setFilters({ ...filters, pengirim: event.target.value })} />
          </Field>
          <Field label="Kasi">
            <Select value={filters.kasi_id} onChange={(event) => setFilters({ ...filters, kasi_id: event.target.value })}>
              <option value="">Semua Kasi</option>
              {(master?.kasi ?? []).map((kasi) => (
                <option key={kasi.id} value={kasi.id}>{kasi.name}</option>
              ))}
            </Select>
          </Field>
        </div>
        <div className="mt-3 flex flex-wrap justify-end gap-2">
          <Button variant="secondary" disabled={busyExport} onClick={() => void exportFile('pdf')}>
            <Download size={15} /> Ekspor PDF
          </Button>
          <Button variant="secondary" disabled={busyExport} onClick={() => void exportFile('xls')}>
            <Download size={15} /> Ekspor Excel
          </Button>
        </div>
      </Card>

      {error && <ErrorText>{error}</ErrorText>}

      <Card>
        {data && (
          <div className="border-b border-slate-100 px-5 py-4">
            <h2 className="text-lg font-bold text-slate-800">{data.judul}</h2>
            <p className="text-sm text-slate-600">Periode: {data.periode}</p>
            <div className="mt-2 flex flex-wrap gap-3 text-sm">
              {Object.entries(data.ringkasan ?? {}).map(([label, value]) => (
                <span key={label} className="rounded-lg bg-blue-50 px-2.5 py-1 text-blue-800">
                  {label}: <strong>{value}</strong>
                </span>
              ))}
            </div>
          </div>
        )}

        {loading ? (
          <Spinner />
        ) : !data || data.rows.length === 0 ? (
          <EmptyState title="Tidak ada data" description="Coba ubah filter atau periode laporan." />
        ) : (
          <div className="overflow-x-auto">
            <table className="data-table">
              <thead>
                <tr>
                  {data.headings.map((heading) => (
                    <th key={heading}>{heading}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {data.rows.map((row, index) => (
                  <tr key={index}>
                    {row.map((cell, cellIndex) => (
                      <td key={cellIndex} className="text-slate-700">{cell ?? '-'}</td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>
    </div>
  )
}
