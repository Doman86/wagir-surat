import { useCallback, useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import {
  ArrowLeft,
  BellRing,
  CheckCheck,
  Download,
  FileText,
  Pencil,
  Printer,
  Send,
  Trash2,
  Upload,
} from 'lucide-react'
import {
  Badge,
  Button,
  Card,
  ErrorText,
  Field,
  Input,
  Modal,
  Select,
  Spinner,
  Textarea,
} from '../components/ui'
import TugasActions from '../components/TugasActions'
import { useAuth } from '../context/AuthContext'
import { api, downloadFile, errorMessage } from '../lib/api'
import { formatDate, formatDateTime, formatSize } from '../lib/format'
import type { MasterData, SuratMasukDetail } from '../lib/types'

export default function SuratMasukDetail() {
  const { id } = useParams()
  const navigate = useNavigate()
  const { user, hasPermission } = useAuth()
  const [surat, setSurat] = useState<SuratMasukDetail | null>(null)
  const [master, setMaster] = useState<MasterData | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  const [camatOpen, setCamatOpen] = useState(false)
  const [sekcamOpen, setSekcamOpen] = useState(false)
  const [remindOpen, setRemindOpen] = useState(false)
  const [uploadOpen, setUploadOpen] = useState(false)
  const [readBusy, setReadBusy] = useState(false)

  const [camat, setCamat] = useState({ instruksi: '', tenggat: '', diteruskan_kepada: 'Sekretaris Camat', unit: '', tanggal_kembali: '', teruskan: true })
  const [sekcam, setSekcam] = useState({ instruksi: '', kasi_ids: [] as number[], instruksi_khusus: {} as Record<string, string>, metode: 'paralel', tenggat: '', unit: '', tanggal_kembali: '' })
  const [pesan, setPesan] = useState('')
  const [targetUser, setTargetUser] = useState('')
  const [file, setFile] = useState<File | null>(null)
  const [busy, setBusy] = useState(false)

  const load = useCallback(() => {
    if (!id) return
    setLoading(true)
    api
      .get<SuratMasukDetail | { data: SuratMasukDetail }>(`/surat-masuk/${id}`)
      .then(({ data }) => {
        const surat: SuratMasukDetail = (data as { data?: SuratMasukDetail }).data ?? (data as SuratMasukDetail)
        setSurat(surat)
        const camatTahap = surat.disposisi?.tahapan.find((item) => item.tahap === 'camat')
        if (camatTahap && !camat.instruksi) {
          setCamat({
            instruksi: camatTahap.instruksi ?? '',
            tenggat: camatTahap.tenggat ?? '',
            diteruskan_kepada: camatTahap.diteruskan_kepada ?? 'Sekretaris Camat',
            unit: camatTahap.unit ?? '',
            tanggal_kembali: camatTahap.tanggal_kembali ?? '',
            teruskan: true,
          })
        }
        const sekcamTahap = surat.disposisi?.tahapan.find((item) => item.tahap === 'sekcam')
        if (sekcamTahap && sekcam.kasi_ids.length === 0) {
          setSekcam({
            instruksi: sekcamTahap.instruksi ?? '',
            kasi_ids: surat.penerima.map((item) => item.kasi?.id ?? 0).filter(Boolean),
            instruksi_khusus: (sekcamTahap.instruksi_khusus as Record<string, string>) ?? {},
            metode: (sekcamTahap.metode as 'paralel' | 'berurutan') ?? 'paralel',
            tenggat: sekcamTahap.tenggat ?? '',
            unit: sekcamTahap.unit ?? '',
            tanggal_kembali: sekcamTahap.tanggal_kembali ?? '',
          })
        }
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id])

  useEffect(() => {
    load()
    api.get('/master/data').then(({ data }) => setMaster(data)).catch(() => undefined)
  }, [load])

  const action = async (fn: () => Promise<unknown>, success: string) => {
    setBusy(true)
    setError('')
    setMessage('')
    try {
      await fn()
      setMessage(success)
      load()
    } catch (err) {
      setError(errorMessage(err))
    } finally {
      setBusy(false)
    }
  }

  const submitCamat = async (event: React.FormEvent) => {
    event.preventDefault()
    await action(async () => {
      await api.post(`/surat-masuk/${id}/disposisi-camat`, camat)
      setCamatOpen(false)
    }, camat.teruskan ? 'Disposisi Camat disimpan dan diteruskan kepada Sekcam.' : 'Disposisi Camat disimpan.')
  }

  const submitSekcam = async (event: React.FormEvent) => {
    event.preventDefault()
    await action(async () => {
      await api.post(`/surat-masuk/${id}/disposisi-sekcam`, sekcam)
      setSekcamOpen(false)
    }, 'Tugas diteruskan kepada Kasi terpilih.')
  }

  const submitReminder = async (event: React.FormEvent) => {
    event.preventDefault()
    await action(async () => {
      await api.post(`/surat-masuk/${id}/pengingat`, { pesan, user_id: targetUser || null })
      setRemindOpen(false)
      setPesan('')
    }, 'Pengingat terkirim.')
  }

  const submitUpload = async (event: React.FormEvent) => {
    event.preventDefault()
    if (!file) return
    const body = new FormData()
    body.append('dokumen', file)
    await action(async () => {
      await api.post(`/surat-masuk/${id}/dokumen`, body)
      setUploadOpen(false)
      setFile(null)
    }, 'Dokumen berhasil diunggah.')
  }

  const markRead = () =>
    action(() => api.post(`/surat-masuk/${id}/baca`), 'Surat ditandai telah dibaca.')

  const remove = async () => {
    if (!window.confirm('Hapus surat ini? Tindakan ini tidak bisa dibatalkan.')) return
    try {
      await api.delete(`/surat-masuk/${id}`)
      navigate('/surat-masuk')
    } catch (err) {
      setError(errorMessage(err))
    }
  }

  if (loading && !surat) return <Spinner />
  if (!surat) return <Card className="p-6 text-sm text-rose-700">{error || 'Surat tidak ditemukan.'}</Card>

  const camatTahap = surat.disposisi?.tahapan.find((item) => item.tahap === 'camat')
  const sekcamTahap = surat.disposisi?.tahapan.find((item) => item.tahap === 'sekcam')
  const canMarkRead =
    (user?.role?.name === 'camat' && surat.status === 'menunggu_camat') ||
    (user?.role?.name === 'sekcam' && surat.status === 'menunggu_sekcam')

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <div className="flex items-center gap-2">
            <Link to="/surat-masuk" className="text-sm font-semibold text-blue-700 hover:underline">
              Surat Masuk
            </Link>
            <span className="text-slate-300">/</span>
            <span className="text-sm text-slate-500">{surat.nomor_agenda}</span>
          </div>
          <h1 className="mt-1 text-[26px] font-extrabold leading-tight text-slate-900 sm:text-3xl">{surat.perihal}</h1>
          <div className="mt-2 flex flex-wrap items-center gap-2">
            <Badge status={surat.status} label={surat.status_label} />
            <span className="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700">
              Sifat: {surat.sifat}
            </span>
            {surat.is_rahasia && <span className="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700">Rahasia</span>}
            {surat.is_penting && <span className="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">Penting</span>}
          </div>
        </div>
        <Button variant="secondary" onClick={() => navigate('/surat-masuk')}>
          <ArrowLeft size={16} /> Kembali
        </Button>
      </div>

      {error && <ErrorText>{error}</ErrorText>}
      {message && <p className="rounded-xl bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{message}</p>}

      <Card className="p-3">
        <div className="flex flex-wrap gap-2">
          {canMarkRead && (
            <Button size="sm" variant="secondary" disabled={readBusy} onClick={() => { setReadBusy(true); void markRead().finally(() => setReadBusy(false)) }}>
              <CheckCheck size={15} /> Tandai Dibaca
            </Button>
          )}
          {surat.permissions.forward_to_camat && (
            <Button size="sm" disabled={busy} onClick={() => action(() => api.post(`/surat-masuk/${id}/teruskan-camat`), 'Surat diteruskan kepada Camat.')}>
              <Send size={15} /> Teruskan ke Camat
            </Button>
          )}
          {surat.permissions.disposisi_camat && (
            <Button size="sm" disabled={busy} onClick={() => setCamatOpen(true)}>
              <Pencil size={15} /> {camatTahap ? 'Revisi Disposisi Camat' : 'Isi Disposisi Camat'}
            </Button>
          )}
          {surat.permissions.disposisi_sekcam && (
            <Button size="sm" disabled={busy} onClick={() => setSekcamOpen(true)}>
              <Pencil size={15} /> {sekcamTahap ? 'Perbarui Disposisi Sekcam' : 'Isi Disposisi Sekcam'}
            </Button>
          )}
          {surat.permissions.remind && (
            <Button size="sm" variant="secondary" onClick={() => setRemindOpen(true)}>
              <BellRing size={15} /> Kirim Pengingat
            </Button>
          )}
          <Button size="sm" variant="secondary" onClick={() => void downloadFile(`/surat-masuk/${id}/disposisi-pdf`, `lembar-disposisi-${surat.nomor_agenda.replace(/[^A-Za-z0-9._-]+/g, '-')}.pdf`)}>
            <Download size={15} /> Unduh PDF Disposisi
          </Button>
          <Button size="sm" variant="secondary" onClick={() => window.print()}>
            <Printer size={15} /> Cetak
          </Button>
          {hasPermission('surat_masuk.update') && (
            <>
              <Button size="sm" variant="secondary" onClick={() => setUploadOpen(true)}>
                <Upload size={15} /> Unggah Dokumen
              </Button>
              <Link to={`/surat-masuk/${id}/ubah`}>
                <Button size="sm" variant="secondary">
                  <Pencil size={15} /> Ubah
                </Button>
              </Link>
            </>
          )}
          {surat.permissions.delete && (
            <Button size="sm" variant="danger" onClick={remove}>
              <Trash2 size={15} /> Hapus
            </Button>
          )}
        </div>
      </Card>

      {surat.tugas_saya && (
        <Card className="border-blue-200 bg-blue-50/40 p-4">
          <h2 className="mb-2 text-lg font-bold text-slate-900">Tugas Saya</h2>
          <p className="text-sm text-slate-600">
            Status: <strong>{surat.tugas_saya.status_label}</strong>
            {surat.tugas_saya.instruksi_khusus && <> — {surat.tugas_saya.instruksi_khusus}</>}
          </p>
          <div className="mt-3">
            <TugasActions tugas={surat.tugas_saya} onDone={load} />
          </div>
        </Card>
      )}

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="p-5 lg:col-span-2">
          <h2 className="mb-4 text-lg font-bold text-slate-900">Identitas Surat</h2>
          <dl className="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
            {[
              ['Nomor agenda', surat.nomor_agenda],
              ['Nomor surat', surat.nomor_surat ?? '-'],
              ['Asal surat', surat.asal_surat],
              ['Pengirim', surat.pengirim ?? '-'],
              ['Tanggal surat', formatDate(surat.tanggal_surat)],
              ['Tanggal diterima', formatDate(surat.tanggal_diterima)],
              ['Indeks', surat.indeks ?? '-'],
              ['Kode', surat.kode ?? '-'],
              ['Dicatat oleh', surat.creator ?? '-'],
              ['Pemegang saat ini', surat.current_holder ?? '-'],
            ].map(([label, value]) => (
              <div key={label}>
                <dt className="text-sm font-semibold text-slate-600">{label}</dt>
                <dd className="mt-0.5 font-medium text-slate-800">{value}</dd>
              </div>
            ))}
          </dl>
          <div className="mt-4 border-t border-slate-100 pt-4">
            <p className="text-sm font-semibold text-slate-600">Isi ringkas</p>
            <p className="mt-1 whitespace-pre-line text-sm text-slate-700">{surat.isi_ringkas || '-'}</p>
          </div>
          {surat.catatan && (
            <div className="mt-3">
              <p className="text-sm font-semibold text-slate-600">Catatan</p>
              <p className="mt-1 whitespace-pre-line text-sm text-slate-700">{surat.catatan}</p>
            </div>
          )}
        </Card>

        <Card className="p-5">
          <h2 className="mb-3 text-lg font-bold text-slate-900">Lembar Disposisi</h2>
          <div className="space-y-3 text-sm">
            <div className="rounded-xl border border-slate-200 p-3">
              <p className="text-sm font-semibold text-slate-600">Disposisi Camat</p>
              {camatTahap ? (
                <>
                  <p className="mt-1 whitespace-pre-line text-slate-700">{camatTahap.instruksi}</p>
                  <p className="mt-2 text-xs text-slate-500">
                    {camatTahap.nama_pengguna} · {formatDateTime(camatTahap.acted_at ?? camatTahap.created_at)}
                  </p>
                  {camatTahap.tenggat && <p className="text-xs text-slate-500">Tenggat: {formatDate(camatTahap.tenggat)}</p>}
                </>
              ) : (
                <p className="mt-1 text-slate-400">Belum diisi.</p>
              )}
            </div>
            <div className="rounded-xl border border-slate-200 p-3">
              <p className="text-sm font-semibold text-slate-600">Disposisi Sekcam</p>
              {sekcamTahap ? (
                <>
                  <p className="mt-1 whitespace-pre-line text-slate-700">{sekcamTahap.instruksi}</p>
                  <p className="mt-1 text-xs text-slate-500">Metode: {sekcamTahap.metode ?? '-'}</p>
                  <p className="text-xs text-slate-500">
                    {sekcamTahap.nama_pengguna} · {formatDateTime(sekcamTahap.acted_at ?? sekcamTahap.created_at)}
                  </p>
                </>
              ) : (
                <p className="mt-1 text-slate-400">Belum diisi.</p>
              )}
            </div>
          </div>
        </Card>
      </div>

      {surat.penerima.length > 0 && (
        <Card className="p-5">
          <h2 className="mb-3 text-lg font-bold text-slate-900">Penerima Tugas (Kasi)</h2>
          <div className="grid gap-3 md:grid-cols-2">
            {surat.penerima.map((tugas) => (
              <div key={tugas.id} className="rounded-xl border border-slate-200 p-3">
                <div className="flex items-center justify-between">
                  <p className="font-semibold text-slate-800">{tugas.kasi?.name ?? '-'}</p>
                  <Badge status={tugas.status} label={tugas.status_label} />
                </div>
                <p className="mt-1 text-xs text-slate-500">
                  Urutan {tugas.urutan} · Metode {tugas.metode ?? '-'} · Tenggat {formatDate(tugas.tenggat)}
                </p>
                {tugas.instruksi_khusus && <p className="mt-2 text-sm text-slate-700">{tugas.instruksi_khusus}</p>}
                {tugas.hasil && (
                  <div className="mt-2 rounded-lg bg-slate-50 p-2">
                    <p className="text-xs font-semibold text-slate-500">Hasil</p>
                    <p className="whitespace-pre-line text-sm text-slate-700">{tugas.hasil}</p>
                  </div>
                )}
                {tugas.dokumen && tugas.dokumen.length > 0 && (
                  <div className="mt-2 flex flex-wrap gap-2">
                    {tugas.dokumen.map((doc) => (
                      <button
                        key={doc.id}
                        className="text-xs font-semibold text-blue-700 hover:underline"
                        onClick={() => void downloadFile(`/dokumen/${doc.id}/unduh`, doc.nama_asli)}
                      >
                        {doc.nama_asli}
                      </button>
                    ))}
                  </div>
                )}
              </div>
            ))}
          </div>
        </Card>
      )}

      <div className="grid gap-4 lg:grid-cols-2">
        <Card className="p-5">
          <h2 className="mb-3 flex items-center gap-2 text-lg font-bold text-slate-900">
            <FileText size={18} /> Dokumen ({surat.dokumen.length})
          </h2>
          {surat.dokumen.length === 0 && <p className="text-sm text-slate-500">Belum ada dokumen.</p>}
          <ul className="divide-y divide-slate-100">
            {surat.dokumen.map((doc) => (
              <li key={doc.id} className="flex items-center justify-between gap-3 py-2.5">
                <div className="min-w-0">
                  <p className="truncate text-sm font-medium text-slate-800">{doc.nama_asli}</p>
                  <p className="text-xs text-slate-500">
                    {formatSize(doc.ukuran)} · versi {doc.versi} · {doc.uploader ?? '-'} {doc.has_ocr ? '· OCR' : ''}
                  </p>
                </div>
                <Button size="sm" variant="secondary" onClick={() => void downloadFile(`/dokumen/${doc.id}/unduh`, doc.nama_asli)}>
                  <Download size={14} /> Unduh
                </Button>
              </li>
            ))}
          </ul>
        </Card>

        <Card className="p-5">
          <h2 className="mb-3 text-lg font-bold text-slate-900">Riwayat Perjalanan Surat</h2>
          <ol className="space-y-3">
            {surat.riwayat.map((item) => (
              <li key={item.id} className="relative border-l-2 border-slate-200 pl-4">
                <span className="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-blue-600" />
                <p className="text-sm font-medium text-slate-800">{item.aksi}</p>
                <p className="text-xs text-slate-500">
                  {item.nama_pengguna ?? '-'} · {formatDateTime(item.created_at)}
                </p>
                {item.keterangan && <p className="mt-0.5 text-xs text-slate-600">{item.keterangan}</p>}
              </li>
            ))}
          </ol>
        </Card>
      </div>

      <Modal open={camatOpen} title="Disposisi Camat" onClose={() => setCamatOpen(false)} wide>
        <form onSubmit={submitCamat} className="space-y-4">
          <Field label="Instruksi / informasi Camat *">
            <Textarea required value={camat.instruksi} onChange={(event) => setCamat({ ...camat, instruksi: event.target.value })} />
          </Field>
          <div className="grid gap-3 sm:grid-cols-2">
            <Field label="Tenggat">
              <Input type="date" value={camat.tenggat} onChange={(event) => setCamat({ ...camat, tenggat: event.target.value })} />
            </Field>
            <Field label="Diteruskan kepada">
              <Input value={camat.diteruskan_kepada} onChange={(event) => setCamat({ ...camat, diteruskan_kepada: event.target.value })} />
            </Field>
            <Field label="Unit">
              <Input value={camat.unit} onChange={(event) => setCamat({ ...camat, unit: event.target.value })} />
            </Field>
            <Field label="Tanggal kembali">
              <Input type="date" value={camat.tanggal_kembali} onChange={(event) => setCamat({ ...camat, tanggal_kembali: event.target.value })} />
            </Field>
          </div>
          <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
            <input type="checkbox" checked={camat.teruskan} onChange={(event) => setCamat({ ...camat, teruskan: event.target.checked })} />
            Teruskan surat kepada Sekcam setelah disimpan
          </label>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setCamatOpen(false)}>Batal</Button>
            <Button type="submit" disabled={busy}>{busy ? 'Menyimpan...' : 'Simpan Disposisi'}</Button>
          </div>
        </form>
      </Modal>

      <Modal open={sekcamOpen} title="Disposisi Sekcam dan Pembagian Tugas" onClose={() => setSekcamOpen(false)} wide>
        <form onSubmit={submitSekcam} className="space-y-4">
          <Field label="Instruksi umum Sekcam *">
            <Textarea required value={sekcam.instruksi} onChange={(event) => setSekcam({ ...sekcam, instruksi: event.target.value })} />
          </Field>

          <div>
            <p className="field-label">Pilih Kasi penerima tugas *</p>
            <div className="grid gap-2 sm:grid-cols-2">
              {(master?.kasi ?? []).map((kasi) => {
                const checked = sekcam.kasi_ids.includes(kasi.id)
                return (
                  <div key={kasi.id} className="rounded-xl border border-slate-200 p-3">
                    <label className="flex items-center gap-2 text-sm font-medium text-slate-800">
                      <input
                        type="checkbox"
                        checked={checked}
                        onChange={(event) =>
                          setSekcam((current) => ({
                            ...current,
                            kasi_ids: event.target.checked
                              ? [...current.kasi_ids, kasi.id]
                              : current.kasi_ids.filter((value) => value !== kasi.id),
                          }))
                        }
                      />
                      {kasi.name}
                    </label>
                    <p className="ml-6 text-xs text-slate-500">{kasi.jabatan ?? 'Kepala Seksi'}</p>
                    {checked && (
                      <Input
                        className="mt-2 text-xs"
                        placeholder="Instruksi khusus untuk Kasi ini (opsional)"
                        value={sekcam.instruksi_khusus[kasi.id] ?? ''}
                        onChange={(event) =>
                          setSekcam((current) => ({
                            ...current,
                            instruksi_khusus: { ...current.instruksi_khusus, [kasi.id]: event.target.value },
                          }))
                        }
                      />
                    )}
                  </div>
                )
              })}
            </div>
            {(master?.kasi ?? []).length === 0 && (
              <p className="text-sm text-slate-500">Belum ada akun Kasi aktif. Tambahkan melalui menu Pengguna.</p>
            )}
          </div>

          <div className="grid gap-3 sm:grid-cols-2">
            <Field label="Metode pembagian tugas *">
              <Select value={sekcam.metode} onChange={(event) => setSekcam({ ...sekcam, metode: event.target.value })}>
                <option value="paralel">Paralel — semua Kasi menerima tugas bersamaan</option>
                <option value="berurutan">Berurutan — tugas diberikan sesuai urutan</option>
              </Select>
            </Field>
            <Field label="Tenggat">
              <Input type="date" value={sekcam.tenggat} onChange={(event) => setSekcam({ ...sekcam, tenggat: event.target.value })} />
            </Field>
            <Field label="Unit">
              <Input value={sekcam.unit} onChange={(event) => setSekcam({ ...sekcam, unit: event.target.value })} />
            </Field>
            <Field label="Tanggal kembali">
              <Input type="date" value={sekcam.tanggal_kembali} onChange={(event) => setSekcam({ ...sekcam, tanggal_kembali: event.target.value })} />
            </Field>
          </div>

          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setSekcamOpen(false)}>Batal</Button>
            <Button type="submit" disabled={busy || sekcam.kasi_ids.length === 0}>
              {busy ? 'Menyimpan...' : 'Simpan & Teruskan Tugas'}
            </Button>
          </div>
        </form>
      </Modal>

      <Modal open={remindOpen} title="Kirim Pengingat" onClose={() => setRemindOpen(false)}>
        <form onSubmit={submitReminder} className="space-y-4">
          <Field label="Pesan pengingat *">
            <Textarea required value={pesan} onChange={(event) => setPesan(event.target.value)} placeholder="Contoh: Mohon segera ditindaklanjuti." />
          </Field>
          <Field label="Kirim kepada" hint="Kosongkan untuk mengirim ke pemegang surat saat ini.">
            <Select value={targetUser} onChange={(event) => setTargetUser(event.target.value)}>
              <option value="">Pemegang surat saat ini</option>
              {(master?.kasi ?? []).map((kasi) => (
                <option key={kasi.id} value={kasi.id}>{kasi.name}</option>
              ))}
            </Select>
          </Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setRemindOpen(false)}>Batal</Button>
            <Button type="submit" disabled={busy}>Kirim</Button>
          </div>
        </form>
      </Modal>

      <Modal open={uploadOpen} title="Unggah Dokumen Surat" onClose={() => setUploadOpen(false)}>
        <form onSubmit={submitUpload} className="space-y-4">
          <Field label="File dokumen *" hint="PDF, JPG, PNG, atau WEBP. Maksimal 10 MB.">
            <Input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required onChange={(event) => setFile(event.target.files?.[0] ?? null)} />
          </Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setUploadOpen(false)}>Batal</Button>
            <Button type="submit" disabled={busy || !file}>Unggah</Button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
