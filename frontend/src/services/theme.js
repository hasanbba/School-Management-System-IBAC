export const PRESETS = [
  { key: 'emerald', name: 'Emerald', primary: '#147461', accent: '#c59854' },
  { key: 'ocean', name: 'Ocean', primary: '#1f5fa8', accent: '#e0a030' },
  { key: 'royal', name: 'Royal', primary: '#5b3fa8', accent: '#e0a030' },
  { key: 'crimson', name: 'Crimson', primary: '#a8293d', accent: '#d0a24a' },
  { key: 'sunset', name: 'Sunset', primary: '#c2571a', accent: '#2c7a7b' },
  { key: 'slate', name: 'Slate', primary: '#334155', accent: '#d4a24c' },
]

export const DESIGNS = [
  { key: 'professional', name: 'Professional', hint: 'Flat, calm, enterprise' },
  { key: 'executive', name: 'Executive', hint: 'Dark title bar, sharp, dense' },
  { key: 'modern', name: 'Modern', hint: 'Soft, glassy, gradients' },
]

const BN = '"Hind Siliguri", "Nirmala UI", "Segoe UI", system-ui, -apple-system, Arial, sans-serif'
const GF = 'https://fonts.googleapis.com/css2?family='
export const FONTS = [
  { key: 'jakarta', name: 'Plus Jakarta Sans', stack: `"Plus Jakarta Sans", ${BN}`, href: `${GF}Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap` },
  { key: 'inter', name: 'Inter', stack: `Inter, "Noto Sans Bengali", ${BN}`, href: `${GF}Inter:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap` },
  { key: 'poppins', name: 'Poppins', stack: `Poppins, ${BN}`, href: `${GF}Poppins:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap` },
  { key: 'dmsans', name: 'DM Sans', stack: `"DM Sans", ${BN}`, href: `${GF}DM+Sans:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap` },
  { key: 'nunito', name: 'Nunito', stack: `Nunito, ${BN}`, href: `${GF}Nunito:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap` },
]

export const DEFAULT_THEME = { preset: 'emerald', primary: '#147461', accent: '#c59854', sidebar: 'dark', radius: 'rounded', design: 'professional', font: 'jakarta', icon_color: '', icon_size: 'medium', font_size: 'normal', text_color: '', sidebar_text: '' }

/** Loads the chosen web font once and points --font-sans at it, so every page and the sign-in use the same family. */
function applyFont(key) {
  const font = FONTS.find(f => f.key === key) || FONTS[0]
  let link = document.getElementById('school-font')
  if (!link) { link = document.createElement('link'); link.id = 'school-font'; link.rel = 'stylesheet'; document.head.appendChild(link) }
  if (link.getAttribute('href') !== font.href) link.setAttribute('href', font.href)
  document.documentElement.style.setProperty('--font-sans', font.stack)
  return font.key
}

const CACHE_KEY = 'school_theme'

/** Applies the last known theme before the first paint, so there is no flash while settings load. */
export function applyCachedTheme() {
  try { const raw = localStorage.getItem(CACHE_KEY); if (raw) applyTheme(JSON.parse(raw)) } catch { /* ignore a corrupt cache */ }
  if (!document.documentElement.dataset.design) document.documentElement.dataset.design = DEFAULT_THEME.design
}

const RADII = { sharp: [4, 6, 10], rounded: [12, 18, 26], pill: [16, 24, 34] }
const HEX = /^#[0-9a-f]{6}$/i

function rgb(hex) {
  const n = parseInt(hex.slice(1), 16)
  return [(n >> 16) & 255, (n >> 8) & 255, n & 255]
}

function toHex([r, g, b]) {
  return '#' + [r, g, b].map(v => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('')
}

export function mix(hexA, hexB, weightB) {
  const a = rgb(hexA), b = rgb(hexB)
  return toHex(a.map((v, i) => v * (1 - weightB) + b[i] * weightB))
}

/** Applies a theme object to the document as CSS variables. Invalid values fall back to the default. */
export function applyTheme(input) {
  const theme = { ...DEFAULT_THEME, ...(input || {}) }
  if (!HEX.test(theme.primary)) theme.primary = DEFAULT_THEME.primary
  if (!HEX.test(theme.accent)) theme.accent = DEFAULT_THEME.accent
  const deep = mix(theme.primary, '#000000', 0.38)
  const pale = mix(theme.primary, '#ffffff', 0.9)
  const [sm, md, lg] = RADII[theme.radius] || RADII.rounded
  const root = document.documentElement.style
  const set = (k, v) => root.setProperty(k, v)
  set('--green', theme.primary)
  set('--green-deep', deep)
  set('--green-pale', pale)
  set('--gold', theme.accent)
  set('--radius-sm', sm + 'px')
  set('--radius-md', md + 'px')
  set('--radius-lg', lg + 'px')
  set('--canvas', mix(theme.primary, '#ffffff', 0.955))
  set('--line', mix(theme.primary, '#ffffff', 0.86))
  theme.design = DESIGNS.some(d => d.key === theme.design) ? theme.design : DEFAULT_THEME.design
  document.documentElement.dataset.design = theme.design
  theme.font = applyFont(theme.font)
  try { localStorage.setItem(CACHE_KEY, JSON.stringify(theme)) } catch { /* storage may be unavailable */ }
  const mode = ['dark', 'light', 'brand'].includes(theme.sidebar) ? theme.sidebar : 'dark'
  if (mode === 'light') {
    set('--sb-bg', '#ffffff'); set('--sb-bg2', '#ffffff'); set('--sb-ink', '#5d706c'); set('--sb-strong', '#12282b')
    set('--sb-muted', '#94a29e'); set('--sb-line', '#e8eeeb'); set('--sb-hover', pale)
    set('--sb-active-bg', pale); set('--sb-active-ink', deep); set('--sb-mark-bg', theme.primary); set('--sb-mark-ink', '#ffffff')
  } else {
    const top = mode === 'brand' ? theme.primary : mix(theme.primary, '#0b1620', 0.82)
    const bottom = mode === 'brand' ? deep : mix(theme.primary, '#05090d', 0.9)
    set('--sb-bg', top); set('--sb-bg2', bottom); set('--sb-ink', 'rgba(255,255,255,.74)'); set('--sb-strong', '#ffffff')
    set('--sb-muted', 'rgba(255,255,255,.42)'); set('--sb-line', 'rgba(255,255,255,.1)'); set('--sb-hover', 'rgba(255,255,255,.09)')
    set('--sb-active-bg', 'rgba(255,255,255,.16)'); set('--sb-active-ink', '#ffffff'); set('--sb-mark-bg', theme.accent); set('--sb-mark-ink', '#1b1b1b')
  }
  set('--sb-accent', theme.accent)
  const sizes = { small: 16, medium: 18, large: 21 }
  set('--nav-icon', (sizes[theme.icon_size] || 18) + 'px')
  const scale = { normal: '100%', large: '106%', xlarge: '112%' }
  document.documentElement.style.fontSize = scale[theme.font_size] || '100%'
  if (HEX.test(theme.text_color || '')) {
    set('--ink', theme.text_color); set('--ink-strong', mix(theme.text_color, '#000000', 0.3)); set('--muted', mix(theme.text_color, '#ffffff', 0.42))
  } else {
    for (const k of ['--ink', '--ink-strong', '--muted']) root.removeProperty(k)
  }
  set('--sb-icon', HEX.test(theme.icon_color || '') ? theme.icon_color : theme.accent)
  if (theme.design === 'executive') {
    for (const k of ['bg', 'bg2', 'ink', 'strong', 'muted', 'line', 'hover', 'active-bg', 'active-ink', 'mark-bg', 'mark-ink']) root.removeProperty('--sb-' + k)
  }
  if (HEX.test(theme.sidebar_text || '')) {
    set('--sb-ink', mix(theme.sidebar_text, '#808080', 0.12)); set('--sb-strong', theme.sidebar_text); set('--sb-active-ink', theme.sidebar_text)
  }
  return theme
}
