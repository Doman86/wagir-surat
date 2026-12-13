export function formatDate(value?: string | null): string {
  if (!value) return '-'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return date.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

export function formatDateTime(value?: string | null): string {
  if (!value) return '-'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return date.toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

export function formatSize(bytes?: number): string {
  if (!bytes) return '-'
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}

export function statusColor(status: string): string {
  if (['selesai'].includes(status)) return 'bg-emerald-100 text-emerald-800'
  if (['dikembalikan'].includes(status)) return 'bg-rose-100 text-rose-800'
  if (['diproses', 'dikonfirmasi'].includes(status)) return 'bg-sky-100 text-sky-800'
  if (['menunggu', 'menunggu_camat', 'menunggu_sekcam', 'menunggu_konfirmasi_kasi', 'menunggu_antrian'].includes(status))
    return 'bg-amber-100 text-amber-800'
  if (['diterima_pelayanan'].includes(status)) return 'bg-slate-100 text-slate-700'
  return 'bg-blue-100 text-blue-800'
}

export const BULAN = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
]
