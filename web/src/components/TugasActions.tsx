import { useState } from 'react'
import { CheckCircle2, Play, RotateCcw, Send } from 'lucide-react'
import { Button, ErrorText, Field, Input, Modal, Textarea } from './ui'
import { api, errorMessage } from '../lib/api'
import type { Tugas } from '../lib/types'

export default function TugasActions({
  tugas,
  onDone,
}: {
  tugas: Tugas
  onDone: () => void
}) {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [completeOpen, setCompleteOpen] = useState(false)
  const [returnOpen, setReturnOpen] = useState(false)
  const [hasil, setHasil] = useState('')
  const [catatan, setCatatan] = useState('')
  const [alasan, setAlasan] = useState('')
  const [file, setFile] = useState<File | null>(null)

  const run = async (fn: () => Promise<unknown>) => {
    setBusy(true)
    setError('')
    try {
      await fn()
      onDone()
    } catch (err) {
      setError(errorMessage(err))
    } finally {
      setBusy(false)
    }
  }

  const complete = async (event: React.FormEvent) => {
    event.preventDefault()
    const body = new FormData()
    body.append('hasil', hasil)
    if (catatan) body.append('catatan', catatan)
    if (file) body.append('dokumen', file)

    await run(async () => {
      await api.post(`/tugas/${tugas.id}/selesai`, body)
      setCompleteOpen(false)
      setHasil('')
      setCatatan('')
      setFile(null)
    })
  }

  return (
    <div className="space-y-2">
      {error && <ErrorText>{error}</ErrorText>}
      <div className="flex flex-wrap gap-2">
        {tugas.can_confirm && (
          <Button size="sm" disabled={busy} onClick={() => run(() => api.post(`/tugas/${tugas.id}/konfirmasi`))}>
            <CheckCircle2 size={15} /> Konfirmasi Tugas
          </Button>
        )}
        {tugas.can_work && tugas.status === 'dikonfirmasi' && (
          <Button size="sm" variant="secondary" disabled={busy} onClick={() => run(() => api.post(`/tugas/${tugas.id}/mulai`))}>
            <Play size={15} /> Mulai Kerjakan
          </Button>
        )}
        {tugas.can_work && (
          <Button size="sm" disabled={busy} onClick={() => setCompleteOpen(true)}>
            <Send size={15} /> Tandai Selesai
          </Button>
        )}
        {['dikonfirmasi', 'diproses'].includes(tugas.status) && (
          <Button size="sm" variant="secondary" disabled={busy} onClick={() => setReturnOpen(true)}>
            <RotateCcw size={15} /> Kembalikan
          </Button>
        )}
      </div>

      <Modal open={completeOpen} title="Tandai Tugas Selesai" onClose={() => setCompleteOpen(false)}>
        <form onSubmit={complete} className="space-y-4">
          {error && <ErrorText>{error}</ErrorText>}
          <Field label="Hasil pekerjaan *">
            <Textarea required value={hasil} onChange={(event) => setHasil(event.target.value)} placeholder="Tulis hasil tindak lanjut" />
          </Field>
          <Field label="Catatan">
            <Textarea className="min-h-16" value={catatan} onChange={(event) => setCatatan(event.target.value)} />
          </Field>
          <Field label="Dokumen bukti" hint="PDF atau foto. Maksimal 10 MB.">
            <Input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" onChange={(event) => setFile(event.target.files?.[0] ?? null)} />
          </Field>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setCompleteOpen(false)}>Batal</Button>
            <Button type="submit" disabled={busy}>{busy ? 'Menyimpan...' : 'Simpan Hasil'}</Button>
          </div>
        </form>
      </Modal>

      <Modal open={returnOpen} title="Kembalikan Tugas untuk Perbaikan" onClose={() => setReturnOpen(false)}>
        <div className="space-y-4">
          {error && <ErrorText>{error}</ErrorText>}
          <Field label="Alasan pengembalian *">
            <Textarea required value={alasan} onChange={(event) => setAlasan(event.target.value)} />
          </Field>
          <div className="flex justify-end gap-2">
            <Button variant="secondary" onClick={() => setReturnOpen(false)}>Batal</Button>
            <Button
              variant="danger"
              disabled={busy || alasan.trim() === ''}
              onClick={() =>
                run(async () => {
                  await api.post(`/tugas/${tugas.id}/kembalikan`, { alasan })
                  setReturnOpen(false)
                  setAlasan('')
                })
              }
            >
              Kembalikan
            </Button>
          </div>
        </div>
      </Modal>
    </div>
  )
}
