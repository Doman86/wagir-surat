import { useState } from 'react'
import { Save } from 'lucide-react'
import { Button, Card, ErrorText, Field, Input, PageHeader, SuccessText } from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { api, errorMessage } from '../lib/api'

export default function Profil() {
  const { user, refresh } = useAuth()
  const [name, setName] = useState(user?.name ?? '')
  const [phone, setPhone] = useState(user?.phone ?? '')
  const [currentPassword, setCurrentPassword] = useState('')
  const [password, setPassword] = useState('')
  const [confirm, setConfirm] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')

  const submit = async (event: React.FormEvent) => {
    event.preventDefault()
    setBusy(true)
    setError('')
    setMessage('')
    try {
      await api.put('/profil', {
        name,
        phone,
        current_password: currentPassword || undefined,
        password: password || undefined,
        password_confirmation: password ? confirm : undefined,
      })
      await refresh()
      setMessage('Profil diperbarui.')
      setCurrentPassword('')
      setPassword('')
      setConfirm('')
    } catch (err) {
      setError(errorMessage(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div>
      <PageHeader title="Profil Saya" description={`${user?.role?.label ?? ''} · ${user?.jabatan ?? ''}`} />
      <form onSubmit={submit}>
        <Card className="max-w-2xl p-5">
          {error && <ErrorText>{error}</ErrorText>}
          {message && <SuccessText>{message}</SuccessText>}
          <div className="mt-3 space-y-4">
            <Field label="Nama lengkap">
              <Input required value={name} onChange={(event) => setName(event.target.value)} />
            </Field>
            <Field label="Email">
              <Input disabled value={user?.email ?? ''} />
            </Field>
            <Field label="Telepon">
              <Input value={phone} onChange={(event) => setPhone(event.target.value)} />
            </Field>
            <div className="border-t border-slate-100 pt-4">
              <p className="mb-2 text-sm font-semibold text-slate-700">Ubah kata sandi (opsional)</p>
              <div className="space-y-3">
                <Field label="Kata sandi lama">
                  <Input type="password" value={currentPassword} onChange={(event) => setCurrentPassword(event.target.value)} />
                </Field>
                <Field label="Kata sandi baru" hint="Minimal 8 karakter.">
                  <Input type="password" value={password} onChange={(event) => setPassword(event.target.value)} />
                </Field>
                <Field label="Ulangi kata sandi baru">
                  <Input type="password" value={confirm} onChange={(event) => setConfirm(event.target.value)} />
                </Field>
              </div>
            </div>
          </div>
          <div className="mt-5 flex justify-end">
            <Button type="submit" disabled={busy}>
              <Save size={16} /> {busy ? 'Menyimpan...' : 'Simpan Profil'}
            </Button>
          </div>
        </Card>
      </form>
    </div>
  )
}
