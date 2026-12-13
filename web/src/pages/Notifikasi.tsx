import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { Bell, CheckCheck } from 'lucide-react'
import { Button, Card, EmptyState, PageHeader, Pagination, Spinner } from '../components/ui'
import { api, errorMessage } from '../lib/api'
import { formatDateTime } from '../lib/format'
import type { Notifikasi as Notif } from '../lib/types'

export default function Notifikasi() {
  const [items, setItems] = useState<Notif[]>([])
  const [unread, setUnread] = useState(0)
  const [page, setPage] = useState(1)
  const [lastPage, setLastPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  const load = useCallback(() => {
    setLoading(true)
    api
      .get('/notifikasi', { params: { page, per_page: 15 } })
      .then(({ data }) => {
        setItems(data.data)
        setUnread(data.meta.unread)
        setLastPage(data.meta.last_page)
      })
      .catch((err) => setError(errorMessage(err)))
      .finally(() => setLoading(false))
  }, [page])

  useEffect(load, [load])

  const readAll = async () => {
    try {
      await api.post('/notifikasi/baca-semua')
      load()
    } catch (err) {
      setError(errorMessage(err))
    }
  }

  const read = async (item: Notif) => {
    if (item.is_read) return
    try {
      await api.post(`/notifikasi/${item.id}/baca`)
      load()
    } catch (err) {
      setError(errorMessage(err))
    }
  }

  return (
    <div>
      <PageHeader
        title="Notifikasi"
        description="Pemberitahuan disposisi, tugas, tenggat, dan pengingat."
        action={
          unread > 0 ? (
            <Button variant="secondary" onClick={() => void readAll()}>
              <CheckCheck size={16} /> Tandai semua dibaca ({unread})
            </Button>
          ) : undefined
        }
      />

      {error && <Card className="mb-4 p-4 text-sm text-rose-700">{error}</Card>}
      <Card>
        {loading ? (
          <Spinner />
        ) : items.length === 0 ? (
          <EmptyState title="Belum ada notifikasi" description="Pemberitahuan baru akan tampil di sini." />
        ) : (
          <ul className="divide-y divide-slate-100">
            {items.map((item) => {
              const body = (
                <div className="flex items-start gap-3">
                  <span className={`mt-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${item.is_read ? 'bg-slate-100 text-slate-400' : 'bg-blue-50 text-blue-700'}`}>
                    <Bell size={19} />
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className={`text-base ${item.is_read ? 'text-slate-700' : 'font-semibold text-slate-900'}`}>{item.title}</p>
                    <p className="mt-1 text-sm leading-relaxed text-slate-600">{item.body}</p>
                    <p className="mt-1.5 text-sm text-slate-500">{formatDateTime(item.created_at)}</p>
                  </div>
                  {!item.is_read && <span className="mt-1 h-2 w-2 shrink-0 rounded-full bg-blue-600" />}
                </div>
              )

              return (
                <li key={item.id} className={`px-5 py-4 ${item.is_read ? '' : 'bg-blue-50/30'}`}>
                  {item.surat_masuk_id ? (
                    <Link
                      to={`/surat-masuk/${item.surat_masuk_id}`}
                      onClick={() => void read(item)}
                      className="block"
                    >
                      {body}
                    </Link>
                  ) : (
                    <button onClick={() => void read(item)} className="block w-full text-left">
                      {body}
                    </button>
                  )}
                </li>
              )
            })}
          </ul>
        )}
        <Pagination page={page} lastPage={lastPage} onChange={setPage} />
      </Card>
    </div>
  )
}
