import { Navigate, Route, Routes } from 'react-router-dom'
import Layout from './components/Layout'
import { Spinner } from './components/ui'
import { useAuth } from './context/AuthContext'
import Arsip from './pages/Arsip'
import Dashboard from './pages/Dashboard'
import Laporan from './pages/Laporan'
import Login from './pages/Login'
import Notifikasi from './pages/Notifikasi'
import Pengaturan from './pages/Pengaturan'
import Pengguna from './pages/Pengguna'
import Profil from './pages/Profil'
import SuratKeluarList from './pages/SuratKeluarList'
import SuratMasukDetail from './pages/SuratMasukDetail'
import SuratMasukForm from './pages/SuratMasukForm'
import SuratMasukList from './pages/SuratMasukList'
import TugasList from './pages/TugasList'

function Protected() {
  const { user, loading } = useAuth()
  if (loading) return <Spinner />
  if (!user) return <Navigate to="/login" replace />
  return <Layout />
}

function Guard({ permission, children }: { permission: string; children: React.ReactNode }) {
  const { hasPermission } = useAuth()
  if (!hasPermission(permission)) return <Navigate to="/" replace />
  return <>{children}</>
}

export default function App() {
  const { user, loading } = useAuth()
  if (loading) return <Spinner />
  if (!user) return <Login />

  return (
    <Routes>
      <Route element={<Protected />}>
        <Route index element={<Dashboard />} />
        <Route path="surat-masuk" element={<Guard permission="surat_masuk.view"><SuratMasukList /></Guard>} />
        <Route path="surat-masuk/baru" element={<SuratMasukForm />} />
        <Route path="surat-masuk/:id" element={<SuratMasukDetail />} />
        <Route path="surat-masuk/:id/ubah" element={<SuratMasukForm />} />
        <Route path="surat-keluar" element={<Guard permission="surat_keluar.view"><SuratKeluarList /></Guard>} />
        <Route path="tugas" element={<TugasList />} />
        <Route path="arsip" element={<Guard permission="arsip.view"><Arsip /></Guard>} />
        <Route path="laporan" element={<Guard permission="laporan.view"><Laporan /></Guard>} />
        <Route path="notifikasi" element={<Notifikasi />} />
        <Route path="pengguna" element={<Guard permission="users.manage"><Pengguna /></Guard>} />
        <Route path="pengaturan" element={<Guard permission="settings.manage"><Pengaturan /></Guard>} />
        <Route path="profil" element={<Profil />} />
        <Route path="*" element={<Navigate to="/" replace />} />
      </Route>
    </Routes>
  )
}
