import { useEffect, useState } from 'react'
import { Download, FileOutput, Plus, Search } from 'lucide-react'
import {
  Badge,
  Button,
  Card,
  EmptyState,
  ErrorText,
  Field,
  Input,
  Modal,
  PageHeader,
  Pagination,
  Select,
  Spinner,
  Textarea,
} from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { api, downloadFile, errorMessage } from '../lib/api'
import { BULAN, formatDate } from '../lib/format'
import type { SuratKeluar } from '../lib/types'

const EMPTY = {
  nomor_surat: '',
  tanggal: new Date().toISOString().slice(0, 10),
  tujuan: '',
  perihal: '',
  jenis_surat: '',
  penandatangan: '',
  kode_klasifikasi: '',
  isi: '',
  status: 'draft',
}

export default function SuratKeluarList() {
  const { hasPermission } = useAuth()
  const [items, setItems] = useState<SuratKeluar[]>([])
  const [meta, setMeta] = useState<{ current_page: number; last_page: number; total: number } | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [page, setPage] = useState(1)
  const [q, setQ] = useState('')
  const [tahun, setTahun] = useState(String(new Date().getFullYear()))
  const [bulan, setBulan] = useState('')

  const [rekap, setRekap] = useState<{ tahun: number; total: number; bulanan: { bulan: number; label: string; total: number }[] } | null>(null)

  const [open, setOpen] = useState(false)
  const [editing, setEditing] = useState<SuratKeluar | null>(null)
  const [form, setForm] = useState(EMPTY)
  const [file, setFile] = useState<File | null>(null)
  const [busy, setBusy] = useState(false)
  const [formError, setFormError] = useState('')

  const load = () => {
    setLoading(true)
    setError('')
    api
      .get('/surat-keluar', { params: { q, tahun, bulan, page, per_page: 10 } })
      .then(({ data }) => {
        setItems(data.data)
        setMeta(data.meta)
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }

  useEffect(load, [q, tahun, bulan, page])

  useEffect(() => {
    api.get('/surat-keluar/rekap', { params: { tahun } }).then(({ data }) => setRekap(data)).catch(() => undefined)
  }, [tahun, items.length])

  const openCreate = () => {
    setEditing(null)
    setForm(EMPTY)
    setFile(null)
    setFormError('')
    setOpen(true)
  }

  const openEdit = (surat: SuratKeluar) => {
    setEditing(surat)
    setForm({
      nomor_surat: surat.nomor_surat,
      tanggal: surat.tanggal,
      tujuan: surat.tujuan,
      perihal: surat.perihal,
      jenis_surat: surat.jenis_surat ?? '',
      penandatangan: surat.penandatangan ?? '',
      kode_klasifikasi: surat.kode_klasifikasi ?? '',
      isi: surat.isi ?? '',
      status: surat.status,
    })
    setFile(null)
    setFormError('')
    setOpen(true)
  }

  const suggestNumber = async () => {
    try {
      const { data } = await api.get('/surat-keluar/nomor-berikutnya', {
        params: { tanggal: form.tanggal, kode_klasifikasi: form.kode_klasifikasi || null },
      })
      setForm((current) => ({ ...current, nomor_surat: data.nomor_surat }))
    } catch (err) {
      setFormError(errorMessage(err))
    }
  }

  const submit = async (event: React.FormEvent) => {
    event.preventDefault()
    setBusy(true)
    setFormError('')

    const body = new FormData()
    Object.entries(form).forEach(([key, value]) => {
      if (value !== '') body.append(key, value)
    })
    if (file) body.append('dokumen', file)

    try {
      if (editing) {
        await api.post(`/surat-keluar/${editing.id}?_method=PUT`, body)
      } else {
        await api.post('/surat-keluar', body)
      }
      setOpen(false)
      load()
    } catch (err) {
      setFormError(errorMessage(err))
    } finally {
      setBusy(false)
    }
  }

  const remove = async (surat: SuratKeluar) => {
    if (!window.confirm(`Hapus surat keluar ${surat.nomor_surat}?`)) return
    try {
      await api.delete(`/surat-keluar/${surat.id}`)
      load()
    } catch (err) {
      setError(errorMessage(err))
    }
  }

  return (
    <div>
      <PageHeader
        title="Surat Keluar"
        description="Catat surat keluar, cegah nomor ganda, dan unduh rekap."
        action={
          hasPermission('surat_keluar.create') ? (
            <Button onClick={openCreate}>
              <Plus size={16} /> Tambah Surat Keluar
            </Button>
          ) : undefined
        }
      />

      <div className="mb-4 grid gap-4 lg:grid-cols-3">
        <Card className="p-4 lg:col-span-2">
          <div className="grid gap-3 sm:grid-cols-3">
            <div className="relative sm:col-span-2">
              <Search className="pointer-events-none absolute left-4 top-3.5 text-slate-400" size={20} />
              <Input className="input-search" placeholder="Cari nomor, tujuan, atau perihal..." value={q} onChange={(event) => { setPage(1); setQ(event.target.value) }} />
            </div>
            <Select value={bulan} onChange={(event) => { setPage(1); setBulan(event.target.value) }}>
              <option value="">Semua bulan</option>
              {BULAN.map((label, index) => (
                <option key={label} value={index + 1}>{label}</option>
              ))}
            </Select>
          </div>
          <div className="mt-3 flex flex-wrap items-center gap-2 text-sm">
            <span className="text-slate-500">Tahun:</span>
            <Select className="w-28" value={tahun} onChange={(event) => { setPage(1); setTahun(event.target.value) }}>
              {[0, 1, 2, 3, 4, 5].map((offset) => {
                const value = new Date().getFullYear() - offset
                return <option key={value} value={value}>{value}</option>
              })}
            </Select>
            <Button size="sm" variant="secondary" onClick={() => void downloadFile(`/surat-keluar/export/pdf?tahun=${tahun}${bulan ? `&bulan=${bulan}` : ''}`, 'surat-keluar.pdf')}>
              <Download size={14} /> PDF
            </Button>
            <Button size="sm" variant="secondary" onClick={() => void downloadFile(`/surat-keluar/export/xls?tahun=${tahun}${bulan ? `&bulan=${bulan}` : ''}`, 'surat-keluar.xls')}>
              <Download size={14} /> Excel
            </Button>
          </div>
        </Card>

        <Card className="p-4">
          <p className="text-sm font-semibold text-slate-700">Rekap {rekap?.tahun ?? tahun}</p>
          <p className="mt-1 text-2xl font-bold text-blue-700">{rekap?.total ?? 0} surat</p>
          <div className="mt-2 max-h-28 overflow-y-auto text-xs text-slate-500">
            {rekap?.bulanan.filter((item) => item.total > 0).map((item) => (
              <span key={item.bulan} className="mr-2 inline-block">{item.label}: <strong>{item.total}</strong></span>
            ))}
            {rekap && rekap.total === 0 && <span>Belum ada surat keluar tahun ini.</span>}
          </div>
        </Card>
      </div>

      {error && <ErrorText>{error}</ErrorText>}
      <Card>
        {loading ? (
          <Spinner />
        ) : items.length === 0 ? (
          <EmptyState title="Belum ada surat keluar" description="Tambahkan surat keluar untuk tahun dan filter ini." />
        ) : (
          <div className="overflow-x-auto">
            <table className="data-table">
              <thead>
                <tr>
                  <th>Nomor Surat</th>
                  <th>Tanggal</th>
                  <th>Tujuan</th>
                  <th>Perihal</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                {items.map((surat) => (
                  <tr key={surat.id}>
                    <td className="font-semibold text-slate-800">{surat.nomor_surat}</td>
                    <td className="text-slate-600">{formatDate(surat.tanggal)}</td>
                    <td className="text-slate-600">{surat.tujuan}</td>
                    <td className="max-w-xs">
                      <p className="truncate text-slate-700">{surat.perihal}</p>
                      <p className="text-sm text-slate-500">{surat.jenis_surat ?? '-'}</p>
                    </td>
                    <td>
                      <Badge status={surat.status === 'final' ? 'selesai' : 'menunggu'} label={surat.status === 'final' ? 'Final' : 'Draft'} />
                    </td>
                    <td>
                      <div className="flex flex-wrap gap-1">
                        {surat.dokumen && surat.dokumen[0] && (
                          <Button size="sm" variant="ghost" onClick={() => void downloadFile(`/dokumen/${surat.dokumen![0].id}/unduh`, surat.dokumen![0].nama_asli)}>
                            <Download size={14} />
                          </Button>
                        )}
                        {hasPermission('surat_keluar.update') && (
                          <Button size="sm" variant="secondary" onClick={() => openEdit(surat)}>Ubah</Button>
                        )}
                        {hasPermission('surat_keluar.delete') && (
                          <Button size="sm" variant="ghost" className="text-rose-600" onClick={() => void remove(surat)}>Hapus</Button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {meta && <Pagination page={meta.current_page} lastPage={meta.last_page} onChange={setPage} />}
      </Card>

      <Modal open={open} title={editing ? 'Ubah Surat Keluar' : 'Tambah Surat Keluar'} onClose={() => setOpen(false)} wide>
        <form onSubmit={submit} className="space-y-4">
          {formError && <ErrorText>{formError}</ErrorText>}
          <div className="grid gap-3 sm:grid-cols-2">
            <Field label="Tanggal surat *">
              <Input type="date" required value={form.tanggal} onChange={(event) => setForm({ ...form, tanggal: event.target.value })} />
            </Field>
            <Field label="Nomor surat" hint="Kosongkan untuk nomor otomatis sesuai pengaturan.">
              <div className="flex gap-2">
                <Input value={form.nomor_surat} onChange={(event) => setForm({ ...form, nomor_surat: event.target.value })} />
                <Button type="button" variant="secondary" onClick={() => void suggestNumber()}>Saran</Button>
              </div>
            </Field>
            <Field label="Tujuan *">
              <Input required value={form.tujuan} onChange={(event) => setForm({ ...form, tujuan: event.target.value })} />
            </Field>
            <Field label="Perihal *">
              <Input required value={form.perihal} onChange={(event) => setForm({ ...form, perihal: event.target.value })} />
            </Field>
            <Field label="Jenis surat">
              <Input value={form.jenis_surat} onChange={(event) => setForm({ ...form, jenis_surat: event.target.value })} placeholder="Undangan, pemberitahuan, ..." />
            </Field>
            <Field label="Penandatangan">
              <Input value={form.penandatangan} onChange={(event) => setForm({ ...form, penandatangan: event.target.value })} />
            </Field>
            <Field label="Kode klasifikasi">
              <Input value={form.kode_klasifikasi} onChange={(event) => setForm({ ...form, kode_klasifikasi: event.target.value })} />
            </Field>
            <Field label="Status *">
              <Select value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })}>
                <option value="draft">Draft</option>
                <option value="final">Final</option>
              </Select>
            </Field>
          </div>
          <Field label="Isi / keterangan">
            <Textarea value={form.isi} onChange={(event) => setForm({ ...form, isi: event.target.value })} />
          </Field>
          <Field label="Dokumen" hint="PDF atau foto, maksimal 10 MB.">
            <Input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" onChange={(event) => setFile(event.target.files?.[0] ?? null)} />
          </Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setOpen(false)}>Batal</Button>
            <Button type="submit" disabled={busy}>
              <FileOutput size={16} /> {busy ? 'Menyimpan...' : 'Simpan'}
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
