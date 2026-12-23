import { ref } from 'vue'
import api from './api'

const sectionEnabled = ref(false)
const settingsLoaded = ref(false)
let settingsRequest = null

export function useSchoolSettings() {
  return { sectionEnabled, settingsLoaded, loadSchoolSettings, setSectionEnabled }
}

export function loadSchoolSettings(force = false) {
  if (settingsLoaded.value && !force) return Promise.resolve(sectionEnabled.value)
  if (!settingsRequest || force) {
    settingsRequest = api.get('/website')
      .then(response => {
        sectionEnabled.value = response.data.setting?.section_enabled ?? true
        settingsLoaded.value = true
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
