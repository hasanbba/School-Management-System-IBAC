<template>
  <main class="portal-page">
    <div class="portal-wrap">
      <header class="portal-header">
        <RouterLink to="/login" class="portal-brand"><span class="brand-mark"><KeyRound :size="20" /></span><span>Account recovery</span></RouterLink>
      </header>
      <form class="card change-password-card" @submit.prevent="save">
        <span class="section-kicker">{{ email }}</span>
        <h1>Choose a new password</h1>
        <p class="change-password-note">Use at least 12 characters. You will be signed out on every device.</p>
        <label>New password<input v-model="password" type="password" autocomplete="new-password" minlength="12" required></label>
        <label>Confirm new password<input v-model="confirmation" type="password" autocomplete="new-password" minlength="12" required></label>
        <p v-if="error" class="change-password-error" role="alert">{{ error }} <RouterLink v-if="expired" to="/forgot-password">Request a new link</RouterLink></p>
        <p v-if="done" class="change-password-done" role="status">Your password has been changed. <RouterLink to="/login">Sign in</RouterLink></p>
        <button v-if="!done" type="submit" :disabled="saving">{{ saving ? 'Saving...' : 'Change password' }}</button>
      </form>
    </div>
  </main>
</template>

<script setup>
import { ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import api from '../../services/api'
import { KeyRound } from '@lucide/vue'

const route = useRoute()
const token = String(route.query.token || ''), email = String(route.query.email || '')
const password = ref(''), confirmation = ref(''), saving = ref(false), error = ref(''), done = ref(false), expired = ref(false)
async function save() {
  error.value = ''
  expired.value = false
  if (password.value !== confirmation.value) { error.value = 'The new password and its confirmation do not match.'; return }
  saving.value = true
  try {
    await api.post('/reset-password', { token, email, password: password.value, password_confirmation: confirmation.value })
    done.value = true
  } catch (e) {
    const errors = e.response?.data?.errors || {}
    error.value = Object.values(errors)[0]?.[0] || (e.response?.status === 429 ? 'Too many attempts. Please wait a minute.' : 'The password could not be changed.')
    expired.value = Boolean(errors.email)
  } finally { saving.value = false }
}
</script>
