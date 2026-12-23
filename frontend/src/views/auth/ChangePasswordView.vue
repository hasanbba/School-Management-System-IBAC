<template>
  <main class="portal-page">
    <div class="portal-wrap">
      <header class="portal-header">
        <RouterLink :to="home" class="portal-brand"><span class="brand-mark"><KeyRound :size="20" /></span><span>Account security</span></RouterLink>
        <RouterLink :to="home" class="btn-secondary"><ArrowLeft :size="15" />Back</RouterLink>
      </header>
      <form class="card change-password-card" @submit.prevent="save">
        <span class="section-kicker">{{ auth.user?.email }}</span>
        <h1>Change your password</h1>
        <p class="change-password-note">Use at least 12 characters. Other devices where you are signed in will be signed out.</p>
        <label>Current password<input v-model="form.current_password" type="password" autocomplete="current-password" required></label>
        <label>New password<input v-model="form.password" type="password" autocomplete="new-password" minlength="12" required></label>
        <label>Confirm new password<input v-model="form.password_confirmation" type="password" autocomplete="new-password" minlength="12" required></label>
        <p v-if="error" class="change-password-error" role="alert">{{ error }}</p>
        <p v-if="done" class="change-password-done" role="status">Your password has been changed.</p>
        <button type="submit" :disabled="saving">{{ saving ? 'Saving...' : 'Change password' }}</button>
      </form>
    </div>
  </main>
</template>

<script setup>
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import api from '../../services/api'
import { useAuthStore } from '../../stores/auth'
import { ArrowLeft, KeyRound } from '@lucide/vue'

const auth = useAuthStore()
const blank = () => ({ current_password: '', password: '', password_confirmation: '' })
const form = ref(blank()), saving = ref(false), error = ref(''), done = ref(false)
const home = computed(() => auth.roles.includes('Guardian') ? '/portal' : (auth.roles.includes('Teacher') && !auth.roles.includes('Admin') ? '/teacher' : '/admin'))

async function save() {
  error.value = ''
  done.value = false
  if (form.value.password !== form.value.password_confirmation) { error.value = 'The new password and its confirmation do not match.'; return }
  saving.value = true
  try {
    await api.post('/change-password', form.value)
    form.value = blank()
    done.value = true
  } catch (e) {
    const errors = e.response?.data?.errors
    error.value = (errors && Object.values(errors)[0]?.[0]) || e.response?.data?.message || 'The password could not be changed.'
  } finally { saving.value = false }
}
</script>

<style>
.change-password-card { display: grid; gap: 14px; max-width: 460px; margin: 6vh auto; padding: 28px; }
.change-password-card h1 { margin: 0; font-family: Georgia,"Times New Roman",serif; font-size: 1.7rem; font-weight: 500; }
.change-password-card label { display: grid; gap: 6px; font-size: .8rem; font-weight: 650; }
.change-password-note { margin: 0; color: var(--muted); font-size: .8rem; }
.change-password-error { margin: 0; color: #a33b35; font-size: .8rem; }
.change-password-done { margin: 0; color: var(--green); font-size: .8rem; font-weight: 650; }
</style>
