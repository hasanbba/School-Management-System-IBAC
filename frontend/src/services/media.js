const backendBase = import.meta.env.VITE_BACKEND_URL || ''

export function mediaUrl(path) {
  if (!path) return ''
  if (/^https?:\/\//i.test(path)) return path
  return `${backendBase}/storage/${String(path).replace(/^\/+/, '')}`
}
