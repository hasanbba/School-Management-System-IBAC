const localFrontendPorts = new Set(['5173', '5174'])
const backendBase = import.meta.env.VITE_BACKEND_URL || (localFrontendPorts.has(window.location.port) ? 'http://127.0.0.1:8000' : '')

export function mediaUrl(path) {
  if (!path) return ''
  if (/^https?:\/\//i.test(path)) return path
  return `${backendBase}/storage/${String(path).replace(/^\/+/, '')}`
}
