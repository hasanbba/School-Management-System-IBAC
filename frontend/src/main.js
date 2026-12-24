import { createApp } from 'vue'
import { createPinia } from 'pinia'
import router from './router'
import App from './App.vue'
import SmartSelect from './components/SmartSelect.vue'
import SmartDate from './components/SmartDate.vue'
import './style.css'
import './redesign.css'
import './design-professional.css'
import './design-executive.css'
import './consistency.css'
import { loadSchoolSettings } from './services/schoolSettings'
import { applyCachedTheme } from './services/theme'
applyCachedTheme()
loadSchoolSettings().catch(() => false)
const app = createApp(App)
app.component('SmartSelect', SmartSelect)
app.component('SmartDate', SmartDate)
app.use(createPinia()).use(router).mount('#app')
