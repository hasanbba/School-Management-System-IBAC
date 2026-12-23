<template>
  <main class="portal-page">
    <div class="portal-wrap">
      <header class="portal-header">
        <RouterLink to="/login" class="portal-brand"><span class="brand-mark"><KeyRound :size="20" /></span><span>Account recovery</span></RouterLink>
        <RouterLink to="/login" class="btn-secondary"><ArrowLeft :size="15" />Back to sign in</RouterLink>
      </header>
      <form class="card change-password-card" @submit.prevent="send">
        <h1>Forgot your password?</h1>
        <p class="change-password-note">Enter the email address of your account. If it exists, we will send you a link to choose a new password. The link works for 60 minutes.</p>
        <label>Email address<input v-model="email" type="email" autocomplete="username" required></label>
        <p v-if="error" class="change-password-error" role="alert">{{ error }}</p>
        <p v-if="message" class="change-password-done" role="status">{{ message }}</p>
        <button type="submit" :disabled="sending">{{ sending ? 'Sending...' : 'Send reset link' }}</button>
      </form>
    </div>
  </main>
</template>

<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import api from '../../services/api'
import { ArrowLeft, KeyRound } from '@lucide/vue'

const email = ref(''), sending = ref(false), error = ref(''), message = ref('')
async function send() {
  error.value = ''
  message.value = ''
  sending.value = true
  try {
    message.value = (await api.post('/forgot-password', { email: email.value })).data.message
  } catch (e) {
    error.value = e.response?.status === 429 ? 'Too many attempts. Please wait a minute and try again.' : (Object.values(e.response?.data?.errors || {})[0]?.[0] || 'The request could not be sent. Please try again.')
  } finally { sending.value = false }
}
</script>
