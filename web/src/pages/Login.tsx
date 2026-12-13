import { useState } from 'react'
import { Navigate } from 'react-router-dom'
import { Lock, Mail } from 'lucide-react'
import { Button, Card, ErrorText, Field, Input } from '../components/ui'
import { useAuth } from '../context/AuthContext'
import { errorMessage } from '../lib/api'

export default function Login() {
  const { user, login } = useAuth()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to="/" replace />

  const submit = async (event: React.FormEvent) => {
    event.preventDefault()
    setBusy(true)
    setError('')
    try {
      await login(email, password)
    } catch (err) {
      setError(errorMessage(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-gradient-to-b from-blue-50 to-slate-50 px-4 py-10">
      <div className="w-full max-w-md">
        <div className="mb-6 text-center">
          <span className="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-700 text-xl font-bold text-white shadow-lg shadow-blue-200">
            WD
          </span>
          <h1 className="mt-4 text-3xl font-extrabold text-slate-900">Wagir Digital</h1>
          <p className="mt-1 text-base text-slate-600">Sistem Informasi Administrasi Surat</p>
          <p className="text-sm text-slate-500">Kecamatan Wagir, Kabupaten Malang</p>
        </div>

        <Card className="p-6 sm:p-7">
          <form onSubmit={submit} className="space-y-4">
            {error && <ErrorText>{error}</ErrorText>}
            <Field label="Email">
              <div className="relative">
                <Mail className="pointer-events-none absolute left-4 top-3.5 text-slate-400" size={20} />
                <Input
                  type="email"
                  required
                  autoComplete="email"
                  placeholder="nama@wagir.test"
                  className="input-search"
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                />
              </div>
            </Field>
            <Field label="Kata sandi">
              <div className="relative">
                <Lock className="pointer-events-none absolute left-4 top-3.5 text-slate-400" size={20} />
                <Input
                  type="password"
                  required
                  autoComplete="current-password"
                  placeholder="Kata sandi"
                  className="input-search"
                  value={password}
                  onChange={(event) => setPassword(event.target.value)}
                />
              </div>
            </Field>
            <Button type="submit" className="w-full" disabled={busy}>
              {busy ? 'Memproses...' : 'Masuk'}
            </Button>
          </form>
        </Card>

        <p className="mt-4 text-center text-sm text-slate-500">
          Lupa kata sandi? Hubungi administrator kantor.
        </p>
      </div>
    </div>
  )
}
