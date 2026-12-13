import { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { ArrowLeft, Save } from 'lucide-react'
import { Button, Card, ErrorText, Field, Input, PageHeader, Select, Spinner, Textarea } from '../components/ui'
import { api, errorMessage } from '../lib/api'
import type { SuratMasukDetail } from '../lib/types'

const EMPTY = {
  nomor_surat: '',
  asal_surat: '',
  pengirim: '',
  tanggal_surat: '',
  tanggal_diterima: new Date().toISOString().slice(0, 10),
  perihal: '',
  isi_ringkas: '',
  indeks: '',
  kode: '',
  is_rahasia: false,
  is_penting: false,
  is_rutin: false,
  sifat: 'biasa',
  catatan: '',
}

export default function SuratMasukForm() {
  const { id } = useParams()
  const navigate = useNavigate()
  const editing = Boolean(id)
  const [form, setForm] = useState(EMPTY)
  const [file, setFile] = useState<File | null>(null)
  const [forward, setForward] = useState(false)
  const [busy, setBusy] = useState(false)
  const [loading, setLoading] = useState(editing)
  const [error, setError] = useState('')

  useEffect(() => {
    if (!id) return
    api
      .get<SuratMasukDetail | { data: SuratMasukDetail }>(`/surat-masuk/${id}`)
      .then(({ data }) => {
        const surat: SuratMasukDetail = (data as { data?: SuratMasukDetail }).data ?? (data as SuratMasukDetail)
        setForm({
          nomor_surat: surat.nomor_surat ?? '',
          asal_surat: surat.asal_surat,
          pengirim: surat.pengirim ?? '',
          tanggal_surat: surat.tanggal_surat ?? '',
          tanggal_diterima: surat.tanggal_diterima ?? '',
          perihal: surat.perihal,
          isi_ringkas: surat.isi_ringkas ?? '',
          indeks: surat.indeks ?? '',
          kode: surat.kode ?? '',
          is_rahasia: surat.is_rahasia,
          is_penting: surat.is_penting,
          is_rutin: surat.is_rutin,
          sifat: surat.sifat,
          catatan: surat.catatan ?? '',
        })
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [id])

  const set = <K extends keyof typeof EMPTY>(key: K, value: (typeof EMPTY)[K]) =>
    setForm((current) => ({ ...current, [key]: value }))

  const submit = async (event: React.FormEvent) => {
    event.preventDefault()
    setBusy(true)
    setError('')

    const body = new FormData()
    Object.entries(form).forEach(([key, value]) => {
      if (typeof value === 'boolean') {
        body.append(key, value ? '1' : '0')
      } else if (value !== '') {
        body.append(key, value as string)
      }
    })
    if (file) body.append('dokumen', file)

    try {
      if (editing) {
        await api.post(`/surat-masuk/${id}?_method=PUT`, body)
        navigate(`/surat-masuk/${id}`)
      } else {
        const { data } = await api.post('/surat-masuk', body)
        if (forward) {
          await api.post(`/surat-masuk/${data.data.id}/teruskan-camat`, {})
        }
        navigate(`/surat-masuk/${data.data.id}`)
      }
    } catch (err) {
      setError(errorMessage(err))
    } finally {
      setBusy(false)
    }
  }

  if (loading) return <Spinner />

  return (
    <div>
      <PageHeader
        title={editing ? 'Ubah Data Surat Masuk' : 'Catat Surat Masuk'}
        description="Isi identitas surat sesuai dokumen asli. Nomor agenda dibuat otomatis oleh sistem."
        action={
          <Button variant="secondary" onClick={() => navigate(-1)}>
            <ArrowLeft size={16} /> Kembali
          </Button>
        }
      />

      <form onSubmit={submit}>
        <Card className="p-5">
          <div className="grid gap-4 md:grid-cols-2">
            {error && <div className="md:col-span-2"><ErrorText>{error}</ErrorText></div>}

            <Field label="Nomor surat">
              <Input value={form.nomor_surat} onChange={(event) => set('nomor_surat', event.target.value)} placeholder="Nomor surat dari pengirim" />
            </Field>
            <Field label="Asal surat *">
              <Input required value={form.asal_surat} onChange={(event) => set('asal_surat', event.target.value)} placeholder="Contoh: Pemerintah Kabupaten Malang" />
            </Field>
            <Field label="Nama pengirim">
              <Input value={form.pengirim} onChange={(event) => set('pengirim', event.target.value)} placeholder="Nama orang atau instansi" />
            </Field>
            <Field label="Perihal *">
              <Input required value={form.perihal} onChange={(event) => set('perihal', event.target.value)} placeholder="Perihal surat" />
            </Field>
            <Field label="Tanggal surat *">
              <Input type="date" required value={form.tanggal_surat} onChange={(event) => set('tanggal_surat', event.target.value)} />
            </Field>
            <Field label="Tanggal diterima *">
              <Input
                type="date"
                required
                value={form.tanggal_diterima}
                onChange={(event) => set('tanggal_diterima', event.target.value)}
              />
            </Field>
            <Field label="Indeks">
              <Input value={form.indeks} onChange={(event) => set('indeks', event.target.value)} placeholder="Indeks surat" />
            </Field>
            <Field label="Kode">
              <Input value={form.kode} onChange={(event) => set('kode', event.target.value)} placeholder="Kode klasifikasi" />
            </Field>
            <Field label="Sifat surat *">
              <Select value={form.sifat} onChange={(event) => set('sifat', event.target.value)}>
                <option value="biasa">Biasa</option>
                <option value="penting">Penting</option>
                <option value="segera">Segera</option>
                <option value="rahasia">Rahasia</option>
              </Select>
            </Field>
            <Field label="Isi ringkas">
              <Textarea
                className="min-h-24"
                value={form.isi_ringkas}
                onChange={(event) => set('isi_ringkas', event.target.value)}
                placeholder="Ringkasan isi surat"
              />
            </Field>
            <Field label="Catatan">
              <Textarea
                className="min-h-20"
                value={form.catatan}
                onChange={(event) => set('catatan', event.target.value)}
                placeholder="Catatan tambahan (opsional)"
              />
            </Field>
            <Field label="Dokumen scan" hint="PDF, JPG, PNG, atau WEBP. Maksimal 10 MB.">
              <input
                type="file"
                accept=".pdf,.jpg,.jpeg,.png,.webp"
                className="input file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-blue-700"
                onChange={(event) => setFile(event.target.files?.[0] ?? null)}
              />
            </Field>
          </div>

          <div className="mt-4 flex flex-wrap gap-5 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
            <label className="flex items-center gap-2">
              <input type="checkbox" checked={form.is_rahasia} onChange={(event) => set('is_rahasia', event.target.checked)} />
              Rahasia
            </label>
            <label className="flex items-center gap-2">
              <input type="checkbox" checked={form.is_penting} onChange={(event) => set('is_penting', event.target.checked)} />
              Penting
            </label>
            <label className="flex items-center gap-2">
              <input type="checkbox" checked={form.is_rutin} onChange={(event) => set('is_rutin', event.target.checked)} />
              Rutin
            </label>
          </div>

          {!editing && (
            <label className="mt-4 flex items-center gap-2 text-sm font-medium text-slate-700">
              <input type="checkbox" checked={forward} onChange={(event) => setForward(event.target.checked)} />
              Langsung teruskan surat kepada Camat setelah disimpan
            </label>
          )}

          <div className="mt-6 flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => navigate(-1)}>
              Batal
            </Button>
            <Button type="submit" disabled={busy}>
              <Save size={16} /> {busy ? 'Menyimpan...' : 'Simpan Surat'}
            </Button>
          </div>
        </Card>
      </form>
    </div>
  )
}
