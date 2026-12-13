import { useEffect, useState } from 'react'
import { Save } from 'lucide-react'
import { Button, Card, ErrorText, Field, Input, PageHeader, Spinner, SuccessText } from '../components/ui'
import { api, errorMessage } from '../lib/api'

type SettingRow = { id: number; key: string; value: string | null; group: string }

const FIELDS: { key: string; label: string; hint?: string; type?: string }[] = [
  { key: 'nama_kecamatan', label: 'Nama kecamatan' },
  { key: 'nama_kabupaten', label: 'Nama kabupaten' },
  { key: 'alamat_kecamatan', label: 'Alamat kantor' },
  { key: 'telepon_kecamatan', label: 'Telepon kantor' },
  { key: 'email_kecamatan', label: 'Email kantor', type: 'email' },
  { key: 'agenda_prefix', label: 'Awalan nomor agenda', hint: 'Contoh: WGR' },
  { key: 'format_nomor_surat', label: 'Format nomor surat', hint: 'Gunakan {urut}, {kode}, {tahun}, {bulan}. Sesuaikan dengan aturan resmi kecamatan.' },
  { key: 'kode_klasifikasi_default', label: 'Kode klasifikasi default' },
  { key: 'reminder_deadline_days', label: 'Pengingat sebelum tenggat (hari)', type: 'number' },
  { key: 'ocr_tesseract_path', label: 'Lokasi program Tesseract OCR', hint: 'Contoh Windows: C:\\Program Files\\Tesseract-OCR\\tesseract.exe' },
  { key: 'ocr_language', label: 'Bahasa OCR', hint: 'Contoh: ind+eng' },
  { key: 'fcm_service_account_path', label: 'Lokasi file service account Firebase', hint: 'File JSON dari Firebase Console. Jangan bagikan file ini.' },
]

export default function Pengaturan() {
  const [settings, setSettings] = useState<Record<string, string>>({})
  const [fcmConfigured, setFcmConfigured] = useState(false)
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  useEffect(() => {
    api
      .get('/settings')
      .then(({ data }) => {
        const map: Record<string, string> = {}
        ;(data.data as SettingRow[]).forEach((row) => {
          map[row.key] = row.value ?? ''
        })
        setSettings(map)
        setFcmConfigured(data.fcm_configured)
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [])

  const submit = async (event: React.FormEvent) => {
    event.preventDefault()
    setBusy(true)
    setError('')
    setMessage('')
    try {
      await api.put('/settings', { settings })
      setMessage('Pengaturan disimpan.')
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
        title="Pengaturan Sistem"
        description="Atur identitas kantor, format nomor surat, pengingat, OCR, dan notifikasi."
      />

      <form onSubmit={submit}>
        <Card className="p-5">
          {error && <ErrorText>{error}</ErrorText>}
          {message && <SuccessText>{message}</SuccessText>}

          <div className="mt-3 grid gap-4 md:grid-cols-2">
            {FIELDS.map((field) => (
              <Field key={field.key} label={field.label} hint={field.hint}>
                <Input
                  type={field.type ?? 'text'}
                  value={settings[field.key] ?? ''}
                  onChange={(event) => setSettings({ ...settings, [field.key]: event.target.value })}
                />
              </Field>
            ))}
          </div>

          <div className="mt-4 rounded-xl bg-slate-50 p-4 text-base leading-relaxed text-slate-600">
            Status Firebase Cloud Messaging: <strong>{fcmConfigured ? 'Aktif' : 'Belum dikonfigurasi'}</strong>.
            Notifikasi dalam aplikasi tetap tersimpan di database walau push belum aktif.
          </div>

          <div className="mt-5 flex justify-end">
            <Button type="submit" disabled={busy}>
              <Save size={16} /> {busy ? 'Menyimpan...' : 'Simpan Pengaturan'}
            </Button>
          </div>
        </Card>
      </form>
    </div>
  )
}
