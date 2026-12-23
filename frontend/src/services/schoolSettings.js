import { ref } from 'vue'
import api from './api'
import { applyTheme, DEFAULT_THEME } from './theme'

const sectionEnabled = ref(false)
const settingsLoaded = ref(false)
const school = ref({ school_name: '', tagline: '', logo: '' })
const theme = ref({ ...DEFAULT_THEME })
let settingsRequest = null

export function useSchoolSettings() {
  return { sectionEnabled, settingsLoaded, school, theme, loadSchoolSettings, setSectionEnabled, setBranding }
}

/** Updates the shared branding state and applies the theme to the page. */
export function setBranding(setting) {
  if (!setting) return
  school.value = setting
  theme.value = applyTheme(setting.theme)
}

export function loadSchoolSettings(force = false) {
  if (settingsLoaded.value && !force) return Promise.resolve(sectionEnabled.value)
  if (!settingsRequest || force) {
    settingsRequest = api.get('/website')
      .then(response => {
        sectionEnabled.value = response.data.setting?.section_enabled ?? true
        settingsLoaded.value = true
        setBranding(response.data.setting)
        return sectionEnabled.value
      })
      .catch(error => {
        sectionEnabled.value = false
        settingsLoaded.value = false
        throw error
      })
      .finally(() => { settingsRequest = null })
  }
  return settingsRequest
}

export function setSectionEnabled(enabled) {
  sectionEnabled.value = Boolean(enabled)
  settingsLoaded.value = true
}
