<template>
  <section class="st-page">
    <header class="st-head">
      <div><span class="st-eyebrow">SETTINGS</span><h1>Settings & branding</h1><p>School identity, logo, colors and layout, changed here and applied across the whole system.</p></div>
      <div class="st-actions">
        <button type="button" class="st-ghost" :disabled="saving" @click="resetTheme"><RotateCcw :size="15" />Reset look</button>
        <button type="button" class="st-primary" :disabled="saving || !dirty" @click="save"><Save :size="15" />{{ saving ? 'Saving…' : 'Save changes' }}</button>
      </div>
    </header>

    <p v-if="message" :class="['st-note', { err: isError }]" role="status">{{ message }}</p>

    <div class="st-layout">
      <nav class="st-tabs" aria-label="Settings sections">
      <button v-for="t in tabs" :key="t.key" type="button" :class="{ on: tab === t.key }" @click="tab = t.key"><component :is="t.icon" :size="15" />{{ t.label }}</button>
      </nav>

      <div class="st-body">
    <div v-if="loading" class="st-card">Loading…</div>

    <template v-else>
      <div v-show="tab === 'school'" class="st-card">
        <h2>School information</h2>
        <div class="st-grid">
          <label>School name<input v-model="form.school_name" maxlength="150"></label>
          <label>Tagline<input v-model="form.tagline" maxlength="200"></label>
          <label>Established year<input v-model="form.established_year" maxlength="4" inputmode="numeric" placeholder="1998"></label>
          <label>School / EIIN code<input v-model="form.school_code" maxlength="60"></label>
          <label class="wide">Address<input v-model="form.address" maxlength="300"></label>
          <label class="wide">About the school<textarea v-model="form.about" rows="4" maxlength="5000"></textarea></label>
          <label>Principal name<input v-model="form.principal_name" maxlength="150"></label>
          <label>Principal designation<input v-model="form.principal_designation" maxlength="150"></label>
          <label class="wide">Principal's message<textarea v-model="form.principal_message" rows="4" maxlength="5000"></textarea></label>
        </div>
      </div>

      <div v-show="tab === 'contact'" class="st-card">
        <h2>Contact & footer</h2>
        <div class="st-grid">
          <label>Phone<input v-model="form.phone" maxlength="60"></label>
          <label>Email<input v-model="form.email" type="email" maxlength="150"></label>
          <label>Website URL<input v-model="form.website_url" placeholder="https://"></label>
          <label>Facebook page URL<input v-model="form.facebook_url" placeholder="https://facebook.com/…"></label>
          <label class="wide">Office hours<input v-model="form.office_hours" maxlength="255" placeholder="Sun–Thu, 8:00 am – 4:00 pm"></label>
          <label class="wide">Footer text<input v-model="form.footer_text" maxlength="255" placeholder="© 2026 Your School. All rights reserved."></label>
        </div>
      </div>

      <div v-show="tab === 'logo'" class="st-card">
        <h2>Logo</h2>
        <div class="st-logo">
          <div class="st-logo-box"><img v-if="logoPreview" :src="logoPreview" alt="Logo preview"><SchoolLogo v-else :size="96" /></div>
          <div class="st-logo-copy">
            <p>Shown in the sidebar, login page, portals and public website. PNG, JPG or WebP up to 5 MB; a square or transparent PNG looks best. Without a logo, a default emblem in your theme colors is used.</p>
            <div class="st-row">
              <label class="st-ghost st-file"><Upload :size="15" />{{ logoFile ? 'Choose another' : 'Upload logo' }}<input type="file" accept="image/png,image/jpeg,image/webp" @change="pickLogo"></label>
              <button v-if="logoFile" type="button" class="st-ghost" @click="clearPicked">Cancel selection</button>
              <button v-else-if="form.logo" type="button" class="st-ghost danger" :disabled="saving" @click="removeLogo"><Trash2 :size="15" />Remove logo</button>
            </div>
          </div>
        </div>
      </div>

      <div v-show="tab === 'look'" class="st-look">
        <div class="st-card">
          <h2>Design</h2>
          <div class="st-designs">
            <button v-for="d in DESIGNS" :key="d.key" type="button" :class="{ on: form.theme.design === d.key }" @click="form.theme.design = d.key">
              <span :class="['mini', 'mini-' + d.key]"><i class="m-side"></i><i class="m-top"></i><i class="m-card"></i><i class="m-card b"></i></span>
              <b>{{ d.name }}</b><small>{{ d.hint }}</small>
            </button>
          </div>
          <h2 class="gap">Font</h2>
          <div class="st-fonts">
            <button v-for="f in FONTS" :key="f.key" type="button" :class="{ on: form.theme.font === f.key }" :style="{ fontFamily: f.stack }" @click="form.theme.font = f.key"><b>{{ f.name }}</b><small>Aa Bb 123 · বাংলা লেখা</small></button>
          </div>
          <h2 class="gap">Color theme</h2>
          <div class="st-presets">
            <button v-for="p in PRESETS" :key="p.key" type="button" :class="{ on: form.theme.preset === p.key }" @click="usePreset(p)">
              <span class="sw"><i :style="{ background: p.primary }"></i><i :style="{ background: p.accent }"></i></span>{{ p.name }}
            </button>
          </div>
          <div class="st-grid">
            <label>Primary color<span class="st-color"><input type="color" v-model="form.theme.primary" @input="custom"><input v-model="form.theme.primary" maxlength="7" @input="custom"></span></label>
            <label>Accent color<span class="st-color"><input type="color" v-model="form.theme.accent" @input="custom"><input v-model="form.theme.accent" maxlength="7" @input="custom"></span></label>
          </div>
          <h2 class="gap">Sidebar style</h2>
          <div class="st-choice">
            <button v-for="s in sidebars" :key="s.key" type="button" :class="{ on: form.theme.sidebar === s.key }" @click="form.theme.sidebar = s.key"><b>{{ s.label }}</b><small>{{ s.hint }}</small></button>
          </div>
          <h2 class="gap">Text size</h2>
          <div class="st-choice">
            <button v-for="o in fontSizes" :key="o.key" type="button" :class="{ on: form.theme.font_size === o.key }" @click="form.theme.font_size = o.key"><b>{{ o.label }}</b><small>{{ o.hint }}</small></button>
          </div>
          <h2 class="gap">Text color</h2>
          <div class="st-grid">
            <div>
              <span class="st-sub">Page text</span>
              <div class="st-icons">
                <span class="st-color"><input type="color" :value="form.theme.text_color || '#1d3436'" aria-label="Page text color" @input="form.theme.text_color = $event.target.value"><input :value="form.theme.text_color || ''" placeholder="Default" maxlength="7" aria-label="Page text color hex" @input="form.theme.text_color = $event.target.value"></span>
                <button v-for="c in textSwatches" :key="c" type="button" class="st-swatch" :style="{ '--sw': c }" :aria-label="'Use ' + c" :class="{ on: (form.theme.text_color || '').toLowerCase() === c }" @click="form.theme.text_color = c"></button>
                <button type="button" class="st-ghost" :disabled="!form.theme.text_color" @click="form.theme.text_color = ''">Default</button>
              </div>
            </div>
            <div>
              <span class="st-sub">Sidebar text</span>
              <div class="st-icons">
                <span class="st-color"><input type="color" :value="form.theme.sidebar_text || '#ffffff'" aria-label="Sidebar text color" @input="form.theme.sidebar_text = $event.target.value"><input :value="form.theme.sidebar_text || ''" placeholder="Default" maxlength="7" aria-label="Sidebar text color hex" @input="form.theme.sidebar_text = $event.target.value"></span>
                <button v-for="c in sidebarTextSwatches" :key="c" type="button" class="st-swatch" :style="{ '--sw': c }" :aria-label="'Use ' + c" :class="{ on: (form.theme.sidebar_text || '').toLowerCase() === c }" @click="form.theme.sidebar_text = c"></button>
                <button type="button" class="st-ghost" :disabled="!form.theme.sidebar_text" @click="form.theme.sidebar_text = ''">Default</button>
              </div>
            </div>
          </div>
          <h2 class="gap">Sidebar icon size</h2>
          <div class="st-choice">
            <button v-for="o in iconSizes" :key="o.key" type="button" :class="{ on: form.theme.icon_size === o.key }" @click="form.theme.icon_size = o.key"><b>{{ o.label }}</b><small>{{ o.hint }}</small></button>
          </div>
          <h2 class="gap">Sidebar icon color</h2>
          <div class="st-icons">
            <span class="st-color"><input type="color" :value="iconColor" aria-label="Sidebar icon color" @input="form.theme.icon_color = $event.target.value"><input :value="iconColor" maxlength="7" aria-label="Sidebar icon color hex" @input="form.theme.icon_color = $event.target.value"></span>
            <button v-for="c in iconSwatches" :key="c" type="button" class="st-swatch" :style="{ '--sw': c }" :aria-label="'Use ' + c" :class="{ on: iconColor.toLowerCase() === c }" @click="form.theme.icon_color = c"></button>
            <button type="button" class="st-ghost" :disabled="!form.theme.icon_color" @click="form.theme.icon_color = ''">Use accent color</button>
          </div>
          <h2 class="gap">Corners</h2>
          <div class="st-choice">
            <button v-for="r in radii" :key="r.key" type="button" :class="{ on: form.theme.radius === r.key }" @click="form.theme.radius = r.key"><b>{{ r.label }}</b><small>{{ r.hint }}</small></button>
          </div>
          <p class="st-hint">Changes preview instantly on this page. Press “Save changes” to apply for everyone.</p>
        </div>
      </div>
    </template>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { Building2, Phone, ImageIcon, Palette, RotateCcw, Save, Upload, Trash2 } from '@lucide/vue'
import api from '../../services/api'
import SchoolLogo from '../../components/SchoolLogo.vue'
import { PRESETS, DESIGNS, FONTS, DEFAULT_THEME, applyTheme } from '../../services/theme'
import { useSchoolSettings } from '../../services/schoolSettings'

const { school, theme: liveTheme, setBranding } = useSchoolSettings()
const tabs = [
  { key: 'school', label: 'School info', icon: Building2 },
  { key: 'logo', label: 'Logo', icon: ImageIcon },
  { key: 'look', label: 'Appearance', icon: Palette },
  { key: 'contact', label: 'Contact & footer', icon: Phone },
]
const sidebars = [
  { key: 'dark', label: 'Dark', hint: 'Deep tint of your color' },
  { key: 'brand', label: 'Brand', hint: 'Your primary color' },
  { key: 'light', label: 'Light', hint: 'Clean white' },
]
const radii = [
  { key: 'sharp', label: 'Sharp', hint: 'Crisp, formal' },
  { key: 'rounded', label: 'Rounded', hint: 'Balanced' },
  { key: 'pill', label: 'Soft', hint: 'Very round' },
]
const fields = ['school_name', 'tagline', 'address', 'phone', 'email', 'about', 'principal_name', 'principal_designation', 'principal_message', 'established_year', 'school_code', 'website_url', 'facebook_url', 'office_hours', 'footer_text']

const tab = ref('school')
const loading = ref(true), saving = ref(false), message = ref(''), isError = ref(false)
const form = ref({ theme: { ...DEFAULT_THEME } })
const logoFile = ref(null), logoPreview = ref('')
const saved = ref('')
let savedTheme = { ...DEFAULT_THEME }
let committed = false

const snapshot = () => JSON.stringify([fields.map(k => form.value[k] ?? ''), form.value.theme, !!logoFile.value])
const fontSizes = [
  { key: 'normal', label: 'Standard', hint: '16px base' },
  { key: 'large', label: 'Large', hint: '17px base' },
  { key: 'xlarge', label: 'Extra large', hint: '18px base' },
]
const iconSizes = [
  { key: 'small', label: 'Small', hint: '16px' },
  { key: 'medium', label: 'Medium', hint: '18px' },
  { key: 'large', label: 'Large', hint: '21px' },
]
const textSwatches = ['#1d3436', '#111827', '#1f2937', '#334155', '#0f3d3a', '#3b2f2f']
const sidebarTextSwatches = ['#ffffff', '#e2e8f0', '#cbd5e1', '#fde68a', '#111827', '#334155']
const iconSwatches = ['#f5b942', '#4c8dff', '#2cc4b0', '#ff7a59', '#e56bd0', '#ffffff']
const iconColor = computed(() => form.value.theme.icon_color || form.value.theme.accent)
const dirty = computed(() => !loading.value && snapshot() !== saved.value)

function hydrate(data) {
  const next = { logo: data.logo || '', theme: { ...DEFAULT_THEME, ...(data.theme || {}) } }
  for (const k of fields) next[k] = data[k] ?? ''
  form.value = next
  savedTheme = { ...next.theme }
  saved.value = snapshot()
}

function notify(text, error = false) { message.value = text; isError.value = error }

async function load() {
  try {
    const { data } = await api.get('/settings')
    hydrate(data)
  } catch (e) {
    notify(e.response?.data?.message || 'Could not load settings.', true)
  } finally { loading.value = false }
}

function usePreset(p) { Object.assign(form.value.theme, { preset: p.key, primary: p.primary, accent: p.accent }) }
function custom() { form.value.theme.preset = 'custom' }
function resetTheme() { form.value.theme = { ...DEFAULT_THEME } }

function pickLogo(e) {
  const file = e.target.files?.[0]
  if (!file) return
  if (file.size > 5 * 1024 * 1024) { notify('Logo must be 5 MB or smaller.', true); return }
  clearPicked()
  logoFile.value = file
  logoPreview.value = URL.createObjectURL(file)
}
function clearPicked() {
  if (logoPreview.value) URL.revokeObjectURL(logoPreview.value)
  logoFile.value = null; logoPreview.value = ''
}

async function save() {
  saving.value = true; notify('')
  try {
    const body = new FormData()
    for (const k of fields) body.append(k, form.value[k] ?? '')
    for (const [k, v] of Object.entries(form.value.theme)) body.append(`theme[${k}]`, v)
    if (logoFile.value) body.append('logo', logoFile.value)
    const { data } = await api.post('/settings', body)
    committed = true
    clearPicked()
    setBranding(data)
    hydrate(data)
    notify('Settings saved and applied.')
  } catch (e) {
    const errors = e.response?.data?.errors
    notify(errors ? Object.values(errors).flat()[0] : (e.response?.data?.message || 'Could not save settings.'), true)
  } finally { saving.value = false }
}

async function removeLogo() {
  saving.value = true; notify('')
  try {
    const { data } = await api.delete('/settings/logo')
    school.value = { ...school.value, logo: '' }
    form.value.logo = ''
    setBranding({ ...data, theme: form.value.theme })
    notify('Logo removed.')
  } catch (e) { notify(e.response?.data?.message || 'Could not remove the logo.', true) } finally { saving.value = false }
}

watch(() => form.value.theme, t => { if (!loading.value) applyTheme(t) }, { deep: true })

onBeforeRouteLeave(() => { if (!committed) applyTheme(liveTheme.value) })
onBeforeUnmount(() => { clearPicked(); if (dirty.value) applyTheme(savedTheme) })
function loadFontPreviews() {
  for (const f of FONTS) {
    if (document.querySelector(`link[data-font-preview="${f.key}"]`) || document.querySelector(`link[href="${f.href}"]`)) continue
    const link = document.createElement('link')
    link.rel = 'stylesheet'; link.href = f.href; link.dataset.fontPreview = f.key
    document.head.appendChild(link)
  }
}

onMounted(() => { loadFontPreviews(); load() })
</script>

<style scoped>
.st-page { display: grid; gap: 16px; max-width: none; padding-bottom: 30px; }
.st-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.st-head h1 { margin: 6px 0 4px; font-size: clamp(1.5rem, 3vw, 2rem); }
.st-head p { margin: 0; color: var(--muted); font-size:.875rem; }
.st-eyebrow { color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .14em; }
.st-actions, .st-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.st-primary, .st-ghost { display: inline-flex; min-height: 38px; align-items: center; justify-content: center; gap: 7px; padding: 0 14px; border-radius: var(--radius-sm); font-size:.875rem; font-weight: 700; cursor: pointer; }
.st-page .st-primary { background: var(--green) !important; color: #fff !important; border: 0 !important; box-shadow: none !important; transform: none; }
.st-page .st-primary:hover:not(:disabled) { background: var(--green-deep) !important; }
.st-primary:disabled { opacity: .45; cursor: default; }
.st-page .st-ghost { border: 1px solid var(--line) !important; background: #fff !important; color: var(--green-deep) !important; box-shadow: none !important; transform: none; }
.st-page .st-ghost:hover { background: var(--green-pale) !important; }
.st-page .st-ghost.danger { color: var(--danger) !important; }
.st-file input { position: absolute; width: 1px; height: 1px; opacity: 0; }
.st-file { position: relative; }
.st-note { margin: 0; padding: 10px 14px; border: 1px solid var(--line); border-radius: var(--radius-sm); background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 650; }
.st-note.err { border-color: #f0d0d0; background: #fff5f5; color: var(--danger); }
.st-layout { display: grid; grid-template-columns: 230px minmax(0, 1fr); align-items: start; gap: 18px; }
.st-body { min-width: 0; }
.st-tabs { position: sticky; top: 90px; display: flex; flex-direction: column; gap: 4px; padding: 8px; border: 1px solid var(--line); border-radius: var(--radius-md); background: #fff; box-shadow: var(--shadow-sm); }
.st-page .st-tabs button { box-shadow: none !important; transform: none; border: 0 !important; background: transparent !important; color: var(--muted) !important; display: inline-flex; min-height: 42px; width: 100%; align-items: center; justify-content: flex-start; gap: 10px; padding: 0 14px; border-radius: var(--radius-sm); background: transparent; color: var(--muted); font-size:.875rem; font-weight: 700; white-space: nowrap; cursor: pointer; }
.st-page .st-tabs button.on { background: var(--green) !important; color: #fff !important; }
.st-card { padding: 22px; border: 1px solid var(--line); border-radius: var(--radius-md); background: #fff; box-shadow: var(--shadow-sm); }
.st-card h2 { margin: 0 0 16px; font-size: 1.125rem; }
.st-card h2.gap { margin-top: 26px; }
.st-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.st-grid label { display: grid; gap: 6px; color: var(--ink); font-size:.875rem; font-weight: 700; }
.st-grid .wide { grid-column: 1 / -1; }
.st-grid input:not([type=color]), .st-grid textarea { width: 100%; padding: 9px 11px; border: 1px solid var(--line); border-radius: var(--radius-sm); background: #fff; color: var(--ink); font-size:.875rem; }
.st-grid input:focus, .st-grid textarea:focus { border-color: var(--green); outline: 0; box-shadow: 0 0 0 3px var(--green-pale); }
.st-logo { display: flex; gap: 22px; align-items: center; flex-wrap: wrap; }
.st-logo-box { display: grid; width: 150px; height: 150px; place-items: center; overflow: hidden; border: 2px dashed var(--line); border-radius: var(--radius-md); background: var(--canvas); }
.st-logo-box img { width: 100%; height: 100%; object-fit: contain; padding: 10px; }
.st-logo-copy { flex: 1; min-width: 240px; }
.st-logo-copy p { margin: 0 0 14px; color: var(--muted); font-size:.875rem; }
.st-presets { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; margin-bottom: 20px; }
.st-page .st-presets button { box-shadow: none !important; transform: none; background: #fff !important; color: var(--ink) !important; display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 2px solid var(--line); border-radius: var(--radius-sm); background: #fff; color: var(--ink); font-size:.875rem; font-weight: 700; cursor: pointer; }
.st-page .st-presets button.on, .st-page .st-choice button.on { border-color: var(--green) !important; background: var(--green-pale) !important; }
.sw { display: inline-flex; }
.sw i { width: 20px; height: 20px; border: 2px solid #fff; border-radius: 50%; box-shadow: 0 0 0 1px var(--line); }
.sw i + i { margin-left: -7px; }
.st-color { display: flex; align-items: center; gap: 8px; }
.st-color input[type=color] { width: 44px; height: 38px; padding: 2px; border: 1px solid var(--line); border-radius: var(--radius-sm); background: #fff; cursor: pointer; }
.st-choice { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.st-page .st-choice button { height: auto !important; min-height: 0 !important; box-shadow: none !important; transform: none; background: #fff !important; color: var(--ink) !important; border: 2px solid var(--line) !important; display: grid; gap: 3px; padding: 12px; border: 2px solid var(--line); border-radius: var(--radius-sm); background: #fff; text-align: left; cursor: pointer; }
.st-choice b { color: var(--ink-strong); font-size:.875rem; }
.st-choice small { color: var(--muted); font-size:.875rem; }
.st-hint { margin: 18px 0 0; color: var(--muted); font-size:.875rem; }
@media (max-width: 860px) { .st-layout { grid-template-columns: 1fr; } .st-tabs { position: static; flex-direction: row; overflow-x: auto; } .st-page .st-tabs button { width: auto; } }
@media (max-width: 640px) { .st-grid, .st-choice { grid-template-columns: 1fr; } }
.st-fonts { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 10px; }
.st-page .st-fonts button { display: grid; gap: 2px; height: auto !important; min-height: 0 !important; padding: 10px 12px; border: 2px solid var(--line) !important; border-radius: 10px; background: #fff !important; color: var(--ink) !important; box-shadow: none !important; text-align: left; transform: none; cursor: pointer; }
.st-page .st-fonts button.on { border-color: var(--green) !important; background: var(--green-pale) !important; }
.st-fonts b { color: var(--ink-strong); font-size: 1rem; }
.st-fonts small { color: var(--muted); font-size: .875rem; }
.st-sub { display: block; margin-bottom: 8px; color: var(--ink); font-size: .875rem; font-weight: 700; }
.st-icons { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.st-icons .st-color input:not([type=color]) { width: 110px; padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; }
.st-page .st-icons .st-swatch { background: var(--sw) !important; width: 28px; min-width: 28px; height: 28px !important; min-height: 28px !important; padding: 0 !important; border: 2px solid #fff !important; border-radius: 50%; box-shadow: 0 0 0 1px var(--line) !important; cursor: pointer; transform: none; }
.st-page .st-icons .st-swatch.on { box-shadow: 0 0 0 2px var(--green) !important; }
.st-designs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
.st-page .st-designs button { display: grid; gap: 4px; padding: 10px; border: 2px solid var(--line) !important; border-radius: 10px; background: #fff !important; color: var(--ink) !important; box-shadow: none !important; text-align: left; transform: none; height: auto !important; cursor: pointer; }
.st-page .st-designs button.on { border-color: var(--green) !important; background: var(--green-pale) !important; }
.st-designs b { font-size: .875rem; color: var(--ink-strong); }
.st-designs small { color: var(--muted); font-size: .875rem; }
.mini { position: relative; display: block; height: 86px; margin-bottom: 6px; overflow: hidden; border: 1px solid var(--line); background: #eef0f3; }
.mini i { position: absolute; display: block; }
.mini .m-side { top: 0; bottom: 0; left: 0; width: 26%; background: #1f2937; }
.mini .m-top { top: 0; right: 0; left: 26%; height: 14%; background: #fff; border-bottom: 1px solid #dfe2e8; }
.mini .m-card { top: 26%; left: 32%; width: 28%; height: 34%; background: #fff; border: 1px solid #dfe2e8; }
.mini .m-card.b { left: 64%; width: 30%; }
.mini-professional { border-radius: 8px; }
.mini-professional .m-side { background: #1f2937; }
.mini-executive { border-radius: 3px; }
.mini-executive .m-side { background: #fff; border-right: 1px solid #dfe2e8; }
.mini-executive .m-top { background: #1f2937; border: 0; }
.mini-executive .m-card { border-radius: 2px; }
.mini-modern { border-radius: 14px; background: linear-gradient(135deg, #e8eefb, #f6efe6); }
.mini-modern .m-side { background: linear-gradient(180deg, #243b7a, #14224a); border-radius: 14px 0 0 14px; }
.mini-modern .m-top { background: rgba(255, 255, 255, .7); }
.mini-modern .m-card { border-radius: 8px; box-shadow: 0 4px 10px rgba(30, 40, 80, .15); border: 0; }
@media (max-width: 640px) { .st-designs { grid-template-columns: 1fr; } }
</style>
