import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { Badge, Card, EmptyState, PageHeader, Select, Spinner } from '../components/ui'
import TugasActions from '../components/TugasActions'
import { api, errorMessage } from '../lib/api'
import { formatDate } from '../lib/format'
import type { MasterData, Tugas } from '../lib/types'

export default function TugasList() {
  const [items, setItems] = useState<Tugas[]>([])
  const [statuses, setStatuses] = useState<MasterData['status_tugas']>([])
  const [status, setStatus] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  const load = useCallback(() => {
    setLoading(true)
    api
      .get('/tugas', { params: { status, per_page: 100 } })
      .then(({ data }) => setItems(data.data))
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [status])

  useEffect(() => {
    load()
    api.get('/master/data').then(({ data }) => setStatuses(data.status_tugas)).catch(() => undefined)
  }, [load])

  return (
    <div>
      <PageHeader
        title="Tugas Tindak Lanjut Saya"
        description="Konfirmasi tugas dari Sekcam, kerjakan, dan unggah hasilnya."
        action={
          <Select value={status} onChange={(event) => setStatus(event.target.value)} className="w-56">
            <option value="">Semua status</option>
            {statuses.map((item) => (
              <option key={item.value} value={item.value}>{item.label}</option>
            ))}
          </Select>
        }
      />

      {error && <Card className="mb-4 p-4 text-sm text-rose-700">{error}</Card>}
      {loading ? (
        <Spinner />
      ) : items.length === 0 ? (
        <Card>
          <EmptyState title="Tidak ada tugas" description="Tugas dari Sekcam akan muncul di halaman ini." />
        </Card>
      ) : (
        <div className="grid gap-3 lg:grid-cols-2">
          {items.map((tugas) => (
            <Card key={tugas.id} className="p-4">
              <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                  <Link to={`/surat-masuk/${tugas.surat_masuk_id}`} className="text-lg font-bold leading-snug text-slate-900 hover:text-blue-700">
                    {tugas.perihal}
                  </Link>
                  <p className="mt-1 text-sm text-slate-600">
                    {tugas.nomor_agenda} · {tugas.asal_surat} · tenggat {formatDate(tugas.tenggat)}
                  </p>
                </div>
                <Badge status={tugas.status} label={tugas.status_label} />
              </div>

              {tugas.instruksi_camat && (
                <div className="mt-3 rounded-xl bg-slate-50 p-3 text-sm">
                  <p className="text-sm font-semibold text-slate-600">Instruksi Camat</p>
                  <p className="text-slate-700">{tugas.instruksi_camat}</p>
                </div>
              )}
              {tugas.instruksi_sekcam && (
                <div className="mt-2 rounded-xl bg-blue-50 p-3 text-sm">
                  <p className="text-sm font-semibold text-blue-600">Instruksi Sekcam</p>
                  <p className="text-slate-700">{tugas.instruksi_sekcam}</p>
                </div>
              )}
              {tugas.instruksi_khusus && (
                <p className="mt-2 text-sm text-slate-600">Khusus: {tugas.instruksi_khusus}</p>
              )}
              {tugas.hasil && (
                <div className="mt-2 rounded-xl bg-emerald-50 p-3 text-sm">
                  <p className="text-sm font-semibold text-emerald-700">Hasil</p>
                  <p className="whitespace-pre-line text-slate-700">{tugas.hasil}</p>
                </div>
              )}

              <div className="mt-3">
                <TugasActions tugas={tugas} onDone={load} />
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  )
}
