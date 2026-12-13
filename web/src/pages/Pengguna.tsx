import { useCallback, useEffect, useState } from 'react'
import { Plus, Search, Trash2, UserCog } from 'lucide-react'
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
} from '../components/ui'
import { api, errorMessage } from '../lib/api'
import { formatDateTime } from '../lib/format'
import type { MasterData, User } from '../lib/types'

const EMPTY = {
  name: '',
  email: '',
  password: '',
  role_id: '',
  jabatan_id: '',
  bagian_id: '',
  phone: '',
  is_active: true,
}

export default function Pengguna() {
  const [tab, setTab] = useState<'akun' | 'master'>('akun')
  const [users, setUsers] = useState<User[]>([])
  const [meta, setMeta] = useState<{ current_page: number; last_page: number; total: number } | null>(null)
  const [master, setMaster] = useState<MasterData | null>(null)
  const [q, setQ] = useState('')
  const [role, setRole] = useState('')
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  const [open, setOpen] = useState(false)
  const [editing, setEditing] = useState<User | null>(null)
  const [form, setForm] = useState(EMPTY)
  const [busy, setBusy] = useState(false)
  const [formError, setFormError] = useState('')
  const [masterName, setMasterName] = useState('')

  const loadMaster = useCallback(() => {
    api.get('/master/data').then(({ data }) => setMaster(data)).catch((err) => setError(errorMessage(err)))
  }, [])

  const loadUsers = useCallback(() => {
    setLoading(true)
    api
      .get('/users', { params: { q, role, page, per_page: 15 } })
      .then(({ data }) => {
        setUsers(data.data)
        setMeta(data.meta)
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [q, role, page])

  useEffect(loadMaster, [loadMaster])
  useEffect(loadUsers, [loadUsers])

  const openCreate = () => {
    setEditing(null)
    setForm(EMPTY)
    setFormError('')
    setOpen(true)
  }

  const openEdit = (user: User) => {
    setEditing(user)
    setForm({
      name: user.name,
      email: user.email,
      password: '',
      role_id: String(user.role?.id ?? ''),
      jabatan_id: String(master?.jabatan.find((item) => item.name === user.jabatan)?.id ?? ''),
      bagian_id: String(master?.bagian.find((item) => item.name === user.bagian)?.id ?? ''),
      phone: user.phone ?? '',
      is_active: user.is_active,
    })
    setFormError('')
    setOpen(true)
  }

  const submit = async (event: React.FormEvent) => {
    event.preventDefault()
    setBusy(true)
    setFormError('')
    const body = {
      ...form,
      role_id: Number(form.role_id),
      jabatan_id: form.jabatan_id ? Number(form.jabatan_id) : null,
      bagian_id: form.bagian_id ? Number(form.bagian_id) : null,
      password: form.password || undefined,
    }
    try {
      if (editing) {
        await api.put(`/users/${editing.id}`, body)
      } else {
        await api.post('/users', body)
      }
      setOpen(false)
      loadUsers()
    } catch (err) {
      setFormError(errorMessage(err))
    } finally {
      setBusy(false)
    }
  }

  const deactivate = async (user: User) => {
    if (!window.confirm(`Nonaktifkan akun ${user.name}? Riwayat surat tetap tersimpan.`)) return
    try {
      await api.delete(`/users/${user.id}`)
      loadUsers()
    } catch (err) {
      setError(errorMessage(err))
    }
  }

  const addMaster = async (type: 'jabatan' | 'bagian') => {
    if (!masterName.trim()) return
    try {
      await api.post(`/master/${type}`, { name: masterName })
      setMasterName('')
      loadMaster()
    } catch (err) {
      setError(errorMessage(err))
    }
  }

  const removeMaster = async (type: 'jabatan' | 'bagian', id: number) => {
    if (!window.confirm('Hapus data ini?')) return
    try {
      await api.delete(`/master/${type}/${id}`)
      loadMaster()
    } catch (err) {
      setError(errorMessage(err))
    }
  }

  return (
    <div>
      <PageHeader
        title="Pengguna & Pengaturan"
        description="Kelola akun pegawai, jabatan, bagian, dan hak akses."
        action={
          tab === 'akun' ? (
            <Button onClick={openCreate}>
              <Plus size={16} /> Tambah Akun
            </Button>
          ) : undefined
        }
      />

      <div className="mb-4 flex gap-2">
        <Button variant={tab === 'akun' ? 'primary' : 'secondary'} size="sm" onClick={() => setTab('akun')}>
          <UserCog size={15} /> Akun Pegawai
        </Button>
        <Button variant={tab === 'master' ? 'primary' : 'secondary'} size="sm" onClick={() => setTab('master')}>
          Jabatan & Bagian
        </Button>
      </div>

      {error && <ErrorText>{error}</ErrorText>}

      {tab === 'akun' ? (
        <>
          <Card className="mb-4 p-4">
            <div className="grid gap-3 sm:grid-cols-3">
              <div className="relative sm:col-span-2">
                <Search className="pointer-events-none absolute left-3 top-3 text-slate-400" size={18} />
                <Input className="pl-10" placeholder="Cari nama atau email..." value={q} onChange={(event) => { setPage(1); setQ(event.target.value) }} />
              </div>
              <Select value={role} onChange={(event) => { setPage(1); setRole(event.target.value) }}>
                <option value="">Semua role</option>
                {(master?.roles ?? []).map((item) => (
                  <option key={item.id} value={item.name}>{item.label}</option>
                ))}
              </Select>
            </div>
          </Card>

          <Card>
            {loading ? (
              <Spinner />
            ) : users.length === 0 ? (
              <EmptyState title="Tidak ada akun" description="Ubah filter atau tambahkan akun baru." />
            ) : (
              <div className="overflow-x-auto">
                <table className="data-table">
                  <thead>
                    <tr>
                      <th>Nama</th>
                      <th>Role</th>
                      <th>Jabatan / Bagian</th>
                      <th>Terakhir Masuk</th>
                      <th>Status</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    {users.map((user) => (
                      <tr key={user.id}>
                        <td>
                          <p className="font-semibold text-slate-800">{user.name}</p>
                          <p className="text-sm text-slate-500">{user.email}</p>
                        </td>
                        <td className="text-slate-600">{user.role?.label ?? '-'}</td>
                        <td className="text-slate-600">
                          {user.jabatan ?? '-'}<br /><span className="text-sm text-slate-500">{user.bagian ?? '-'}</span>
                        </td>
                        <td className="text-slate-600">{formatDateTime(user.last_login_at)}</td>
                        <td>
                          <Badge status={user.is_active ? 'selesai' : 'dikembalikan'} label={user.is_active ? 'Aktif' : 'Nonaktif'} />
                        </td>
                        <td>
                          <div className="flex gap-1">
                            <Button size="sm" variant="secondary" onClick={() => openEdit(user)}>Ubah</Button>
                            {user.is_active && (
                              <Button size="sm" variant="ghost" className="text-rose-600" onClick={() => void deactivate(user)}>
                                <Trash2 size={14} />
                              </Button>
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
        </>
      ) : (
        <div className="grid gap-4 md:grid-cols-2">
          {(['jabatan', 'bagian'] as const).map((type) => (
            <Card key={type} className="p-5">
              <h2 className="mb-3 font-bold capitalize text-slate-800">{type}</h2>
              <div className="mb-3 flex gap-2">
                <Input value={masterName} placeholder={`Nama ${type} baru`} onChange={(event) => setMasterName(event.target.value)} />
                <Button size="sm" onClick={() => void addMaster(type)}>Tambah</Button>
              </div>
              <ul className="divide-y divide-slate-100">
                {(master?.[type] ?? []).map((item) => (
                  <li key={item.id} className="flex items-center justify-between py-2 text-sm">
                    <span className="text-slate-700">{item.name}</span>
                    <Button size="sm" variant="ghost" className="text-rose-600" onClick={() => void removeMaster(type, item.id)}>
                      <Trash2 size={14} />
                    </Button>
                  </li>
                ))}
                {(master?.[type] ?? []).length === 0 && <li className="py-2 text-sm text-slate-500">Belum ada data.</li>}
              </ul>
            </Card>
          ))}
        </div>
      )}

      <Modal open={open} title={editing ? 'Ubah Akun' : 'Tambah Akun'} onClose={() => setOpen(false)} wide>
        <form onSubmit={submit} className="space-y-4">
          {formError && <ErrorText>{formError}</ErrorText>}
          <div className="grid gap-3 sm:grid-cols-2">
            <Field label="Nama lengkap *">
              <Input required value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} />
            </Field>
            <Field label="Email *">
              <Input type="email" required value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} />
            </Field>
            <Field label={editing ? 'Kata sandi baru' : 'Kata sandi *'} hint={editing ? 'Kosongkan jika tidak diubah.' : 'Minimal 8 karakter.'}>
              <Input type="password" required={!editing} value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} />
            </Field>
            <Field label="Role *">
              <Select required value={form.role_id} onChange={(event) => setForm({ ...form, role_id: event.target.value })}>
                <option value="">Pilih role</option>
                {(master?.roles ?? []).map((item) => (
                  <option key={item.id} value={item.id}>{item.label}</option>
                ))}
              </Select>
            </Field>
            <Field label="Jabatan">
              <Select value={form.jabatan_id} onChange={(event) => setForm({ ...form, jabatan_id: event.target.value })}>
                <option value="">Pilih jabatan</option>
                {(master?.jabatan ?? []).map((item) => (
                  <option key={item.id} value={item.id}>{item.name}</option>
                ))}
              </Select>
            </Field>
            <Field label="Bagian">
              <Select value={form.bagian_id} onChange={(event) => setForm({ ...form, bagian_id: event.target.value })}>
                <option value="">Pilih bagian</option>
                {(master?.bagian ?? []).map((item) => (
                  <option key={item.id} value={item.id}>{item.name}</option>
                ))}
              </Select>
            </Field>
            <Field label="Telepon">
              <Input value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} />
            </Field>
            <label className="flex items-center gap-2 self-end pb-2 text-sm font-medium text-slate-700">
              <input type="checkbox" checked={form.is_active} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} />
              Akun aktif
            </label>
          </div>
          <div className="flex justify-end gap-2">
            <Button type="button" variant="secondary" onClick={() => setOpen(false)}>Batal</Button>
            <Button type="submit" disabled={busy}>{busy ? 'Menyimpan...' : 'Simpan'}</Button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
