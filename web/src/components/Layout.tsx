import { useEffect, useState } from 'react'
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom'
import {
  Archive,
  Bell,
  FileInput,
  FileOutput,
  LayoutGrid,
  LogOut,
  Settings,
  UserCircle2,
  Users,
} from 'lucide-react'
import { useAuth } from '../context/AuthContext'
import { api } from '../lib/api'

const NAV = [
  { to: '/', label: 'Beranda', icon: LayoutGrid },
  { to: '/surat-masuk', label: 'Surat Masuk', icon: FileInput, permission: 'surat_masuk.view' },
  { to: '/surat-keluar', label: 'Surat Keluar', icon: FileOutput, permission: 'surat_keluar.view' },
  { to: '/arsip', label: 'Arsip', icon: Archive, permission: 'arsip.view' },
  { to: '/laporan', label: 'Laporan', icon: FileOutput, permission: 'laporan.view' },
  { to: '/notifikasi', label: 'Notifikasi', icon: Bell },
  { to: '/pengguna', label: 'Pengguna', icon: Users, permission: 'users.manage' },
  { to: '/pengaturan', label: 'Pengaturan', icon: Settings, permission: 'settings.manage' },
]

export default function Layout() {
  const { user, logout, hasPermission } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [unread, setUnread] = useState(0)

  useEffect(() => {
    let active = true
    const load = () =>
      api
        .get('/notifikasi', { params: { per_page: 1 } })
        .then(({ data }) => active && setUnread(data.meta.unread ?? 0))
        .catch(() => undefined)
    void load()
    const timer = window.setInterval(load, 60000)
    return () => {
      active = false
      window.clearInterval(timer)
    }
  }, [location.pathname])

  const handleLogout = async () => {
    await logout()
    navigate('/login')
  }

  return (
    <div className="min-h-screen bg-slate-50">
      <header className="sticky top-0 z-40 border-b border-slate-200 bg-white">
        <div className="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3.5">
          <Link to="/" className="flex shrink-0 items-center gap-3">
            <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-700 text-sm font-bold text-white">
              WD
            </span>
            <span className="hidden sm:block">
              <span className="block text-lg font-bold leading-tight text-slate-900">Wagir Digital</span>
              <span className="block text-xs leading-tight text-slate-600">Kecamatan Wagir, Kabupaten Malang</span>
            </span>
          </Link>

          <nav className="hidden min-w-0 flex-1 items-center gap-0.5 overflow-x-auto lg:flex">
            {NAV.filter((item) => !item.permission || hasPermission(item.permission)).map((item) => {
              const Icon = item.icon
              return (
                <NavLink
                  key={item.to}
                  to={item.to}
                  end={item.to === '/'}
                  className={({ isActive }) =>
                    `flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl px-2.5 py-2.5 text-sm font-semibold transition xl:px-3 xl:text-[15px] ${
                      isActive ? 'bg-blue-50 text-blue-800' : 'text-slate-700 hover:bg-slate-100'
                    }`
                  }
                >
                  <Icon size={18} />
                  {item.label}
                </NavLink>
              )
            })}
          </nav>

          <div className="ml-auto flex shrink-0 items-center gap-1.5">
            <Link to="/notifikasi" className="relative rounded-xl p-2.5 text-slate-600 hover:bg-slate-100" title="Notifikasi" aria-label="Notifikasi">
              <Bell size={22} />
              {unread > 0 && (
                <span className="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">
                  {unread > 99 ? '99+' : unread}
                </span>
              )}
            </Link>
            <Link to="/profil" className="flex items-center gap-2.5 rounded-xl px-2 py-1.5 hover:bg-slate-100">
              <UserCircle2 className="text-blue-700" size={26} />
              <span className="hidden text-left sm:block">
                <span className="block text-sm font-semibold leading-tight text-slate-800">{user?.name}</span>
                <span className="block text-xs leading-tight text-slate-600">{user?.role?.label}</span>
              </span>
            </Link>
            <button
              onClick={handleLogout}
              className="rounded-xl p-2.5 text-slate-600 hover:bg-rose-50 hover:text-rose-700"
              title="Keluar"
              aria-label="Keluar"
            >
              <LogOut size={21} />
            </button>
          </div>
        </div>

        <nav className="flex gap-1.5 overflow-x-auto px-4 pb-3 lg:hidden">
          {NAV.filter((item) => !item.permission || hasPermission(item.permission)).map((item) => {
            const Icon = item.icon
            return (
              <NavLink
                key={item.to}
                to={item.to}
                end={item.to === '/'}
                className={({ isActive }) =>
                  `flex items-center gap-1.5 whitespace-nowrap rounded-xl px-3 py-2 text-[15px] font-semibold ${
                    isActive ? 'bg-blue-50 text-blue-800' : 'text-slate-700'
                  }`
                }
              >
                <Icon size={17} />
                {item.label}
              </NavLink>
            )
          })}
        </nav>
      </header>

      <main className="mx-auto max-w-7xl px-4 py-7 sm:py-8">
        <Outlet />
      </main>

      <footer className="mx-auto max-w-7xl px-4 pb-8 pt-2 text-center text-xs text-slate-500">
        Wagir Digital — Sistem Informasi Administrasi Surat, Kecamatan Wagir
      </footer>
    </div>
  )
}
