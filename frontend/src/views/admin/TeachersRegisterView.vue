<template>
  <main class="teacher-form-page">
    <header class="teacher-form-heading">
      <div>
        <p class="teacher-form-eyebrow">Faculty records</p>
        <h1>{{ isEdit ? 'Edit teacher' : 'Teacher registration' }}</h1>
        <p class="teacher-form-intro">{{ isEdit ? 'Update the teacher’s profile and employment details.' : 'Add a teacher profile to your school directory.' }}</p>
      </div>
      <RouterLink to="/admin/teachers" class="teacher-back-link">All teachers</RouterLink>
    </header>

    <div v-if="loading" class="teacher-form-state" role="status">Loading teacher details…</div>
    <div v-if="loadError" class="teacher-form-state teacher-form-error" role="alert">{{ loadError }}</div>

    <form class="teacher-form" @submit.prevent="save">
      <section class="teacher-form-section">
        <div class="teacher-form-section-head"><span class="teacher-form-index">01</span><div><h2>Personal information</h2><p>Teacher name and identification</p></div></div>
        <div class="teacher-split">
        <div class="teacher-fields teacher-fields-two">
          <label><span>Full name<span class="required-mark" title="Required" aria-label="required">*</span></span><input v-model="form.name" autocomplete="name" placeholder="Teacher’s full name" required></label>
          <label>Email address<input v-model="form.email" autocomplete="email" type="email" placeholder="name@example.com"></label>
          <label>{{ isEdit && form.user_id ? 'Reset login password' : 'Login password' }}<input v-model="form.login_password" autocomplete="new-password" type="password" minlength="12" placeholder="Optional, at least 12 characters"><span class="teacher-field-hint">Needs an email address. Creates a Teacher login so they can sign in and see their routine.</span></label>
          <label>Phone number<input v-model="form.phone" autocomplete="tel" type="tel" placeholder="Phone number"></label>
          <label>National ID number<input v-model="form.nid" placeholder="NID number"></label>
        </div>
        <aside class="photo-card">
          <h3>Profile photo</h3>
          <span class="photo-preview"><img v-if="photoShown" :src="photoShown" alt="Teacher photo"><span v-else>No photo</span></span>
          <label class="photo-upload">Choose photo<input ref="photoInput" type="file" accept="image/*" @change="onPhoto"></label>
          <span class="teacher-field-hint">Upload a recent photo. JPG or PNG.</span>
        </aside>
        </div>
      </section>

      <section class="teacher-form-section">
        <div class="teacher-form-section-head"><span class="teacher-form-index">02</span><div><h2>Professional information</h2><p>Role, qualification and workplace</p></div></div>
        <div class="teacher-fields">
          <label>Designation<input v-model="form.designation" placeholder="For example, Senior Teacher"></label>
          <label>Qualification<input v-model="form.qualification" placeholder="Highest qualification"></label>
          <label>Joining date<SmartDate v-model="form.joining_date" /></label>
          <label>Employment status<SmartSelect v-model="form.status" :options="[{ value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }]" /></label>
          <label>Monthly salary<input v-model="form.salary" type="number" min="0" step="0.01" placeholder="0.00"></label>
          <label class="teacher-field-wide">Address<textarea v-model="form.address" rows="3" placeholder="Current address"></textarea></label>
        </div>
      </section>

      <div class="teacher-form-footer">
        <p v-if="errorMessage" class="teacher-form-error-text" role="alert">{{ errorMessage }}</p>
        <p v-else-if="successMessage" class="teacher-form-success" role="status">{{ successMessage }}</p>
        <div class="teacher-form-actions">
          <button type="button" class="teacher-reset" :disabled="saving || loading" @click="resetForm">Reset form</button>
          <button type="submit" :disabled="saving || loading || !!loadError">{{ saving ? 'Saving…' : isEdit ? 'Save changes' : 'Save teacher' }}</button>
        </div>
      </div>
    </form>
  </main>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../../services/api'
import { mediaUrl } from '../../services/media'

const route = useRoute()
const router = useRouter()
const isEdit = computed(() => Boolean(route.params.id))
const loading = ref(Boolean(route.params.id))
const saving = ref(false)
const loadError = ref('')
const errorMessage = ref('')
const successMessage = ref('')
const photoFile = ref(null)
const photoInput = ref(null)
const empty = () => ({ id: null, name: '', email: '', phone: '', nid: '', designation: '', qualification: '', salary: '', joining_date: '', address: '', status: 'active', photo: '', login_password: '' })
const form = ref(empty())
const photoPreview = ref('')
const photoShown = computed(() => photoPreview.value || (form.value.photo ? mediaUrl(form.value.photo) : ''))

function resetForm() {
  form.value = empty()
  photoFile.value = null
  setPreview(null)
  if (photoInput.value) photoInput.value.value = ''
  errorMessage.value = ''
  successMessage.value = ''
}

function setPreview(file) {
  if (photoPreview.value) URL.revokeObjectURL(photoPreview.value)
  photoPreview.value = file ? URL.createObjectURL(file) : ''
}

function onPhoto(event) {
  photoFile.value = event.target.files?.[0] || null
  setPreview(photoFile.value)
}

onBeforeUnmount(() => setPreview(null))

async function load() {
  if (!isEdit.value) return
  loading.value = true
  loadError.value = ''
  try {
    const response = await api.get('/teachers/' + route.params.id)
    form.value = { ...empty(), ...response.data }
  } catch (error) {
    loadError.value = error.response?.data?.message || 'Teacher details could not be loaded.'
  } finally {
    loading.value = false
  }
}

async function save() {
  if (saving.value || loading.value || loadError.value) return
  saving.value = true
  errorMessage.value = ''
  successMessage.value = ''
  const formData = new FormData()
  for (const [key, value] of Object.entries(form.value)) {
    if (value !== null && value !== undefined && value !== '') formData.append(key, value)
  }
  if (photoFile.value) formData.append('photo', photoFile.value)
  try {
    if (isEdit.value) {
      await api.post(`/teachers/${form.value.id}/update`, formData)
      await router.push('/admin/teachers')
    } else {
      await api.post('/teachers', formData)
      successMessage.value = 'Teacher registered successfully.'
      resetForm()
      successMessage.value = 'Teacher registered successfully.'
    }
  } catch (error) {
    errorMessage.value = Object.values(error.response?.data?.errors || {})[0]?.[0] || error.response?.data?.message || 'Teacher details could not be saved. Please review the form.'
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.teacher-form-page { width: 100%; margin: 0; padding-bottom: 32px; }
.teacher-form-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 22px; }
.teacher-form-eyebrow { margin: 0 0 7px; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.teacher-form-heading h1 { margin: 0; color: var(--ink-strong); font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.teacher-form-intro { margin: 7px 0 0; color: var(--muted); font-size:.875rem; }
.teacher-back-link { display: inline-flex; min-height: 42px; align-items: center; padding: 10px 15px; border: 1px solid var(--line); border-radius: 11px; background: #fff; color: #405654; font-size:.875rem; font-weight: 650; text-decoration: none; }
.teacher-back-link:hover { background: #f1f6f3; color: var(--green-deep); }
.teacher-form { display: grid; gap: 15px; margin: 0; padding: 0; border: 0; background: transparent; box-shadow: none; }
.teacher-form-section { padding: 23px 25px 25px; border: 1px solid var(--line); border-radius: 19px; background: #fff; box-shadow: var(--shadow-sm); }
.teacher-form-section-head { display: flex; align-items: center; gap: 14px; margin: 0 0 21px; padding-bottom: 16px; border-bottom: 1px solid #edf1ef; }
.teacher-form-index { display: grid; width: 39px; height: 39px; flex: 0 0 39px; place-items: center; border: 1px solid #d8e8df; border-radius: 12px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 800; }
.teacher-form-section-head h2 { margin: 0; color: var(--ink-strong); font-size: 1rem; font-weight: 750; }
.teacher-form-section-head p { margin: 4px 0 0; color: var(--muted); font-size:.875rem; }
.teacher-fields { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 17px 18px; }
.teacher-fields label { position: relative; display: grid; min-width: 0; gap: 7px; color: #405654; font-size:.875rem; font-weight: 700; }
.teacher-fields input, .teacher-fields .smart-select, .teacher-fields textarea { width: 100%; min-width: 0; min-height: 43px; }
.teacher-fields input:focus, .teacher-fields textarea:focus { border-color: var(--green); outline: 0; box-shadow: 0 0 0 3px rgba(20,116,97,.11); }
.teacher-fields input[type="file"] { min-height: 43px; padding: 7px; background: #f8faf9; }
.teacher-fields textarea { min-height: 84px; resize: vertical; }
.teacher-field-wide { grid-column: span 2; }
.teacher-field-hint { color: var(--muted); font-size:.875rem; font-weight: 450; }
.required-label { position: absolute; top: 0; right: 0; width: max-content; margin: 0; padding: 2px 7px; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 750; text-transform: uppercase; }
.teacher-form-state { margin-bottom: 12px; padding: 13px 15px; border: 1px solid var(--line); border-radius: 12px; background: #fff; color: var(--muted); font-size:.875rem; }
.teacher-form-error { border-color: #f0d8d8; background: #fff8f7; color: #a33b35; }
.teacher-form-footer { display: flex; min-height: 62px; align-items: center; justify-content: space-between; gap: 16px; padding: 7px 3px 0; }
.teacher-form-error-text, .teacher-form-success { margin: 0; font-size:.875rem; font-weight: 650; }
.teacher-form-error-text { color: #a33b35; }
.teacher-form-success { color: var(--green-deep); }
.teacher-form-actions { display: flex; align-items: center; gap: 10px; margin-left: auto; }
.teacher-form-actions button { min-height: 43px; padding-inline: 20px; }
.teacher-form-actions .teacher-reset { border-color: var(--line) !important; background: #fff !important; box-shadow: none !important; color: #405654 !important; }
@media (max-width: 900px) { .teacher-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) { .teacher-form-heading { align-items: flex-start; flex-direction: column; } .teacher-form-section { padding: 18px 16px 20px; } .teacher-fields { grid-template-columns: 1fr; } .teacher-field-wide { grid-column: auto; } .teacher-form-footer { align-items: stretch; flex-direction: column; } .teacher-form-actions { width: 100%; } .teacher-form-actions > * { flex: 1; } }
.teacher-split { display: grid; grid-template-columns: minmax(0, 1fr) 210px; gap: 24px; align-items: start; }
.teacher-fields-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.required-mark { margin-left: 3px; color: var(--danger, #d64550); font-size: 1rem; font-weight: 700; line-height: 1; }
.photo-card { display: grid; justify-items: center; gap: 10px; padding: 10px; border: 1px solid var(--line); border-radius: 12px; background: #fff; text-align: center; }
.photo-card h3 { margin: 0; font-size: 1rem !important; }
.photo-preview { display: grid; width: 100%; aspect-ratio: 35 / 45; place-items: center; overflow: hidden; border: 1px dashed var(--line); border-radius: 8px; background: #f4f7fb; color: var(--muted); font-size: .875rem; }
.photo-preview img { width: 100%; height: 100%; object-fit: cover; }
.photo-upload { position: relative; display: inline-flex; width: 100%; align-items: center; justify-content: center; min-height: 40px; padding: 0 16px; overflow: hidden; border-radius: 8px; background: var(--green); color: #fff; font-size: .875rem; font-weight: 700; cursor: pointer; }
.photo-upload input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
@media (max-width: 900px) { .teacher-split { grid-template-columns: minmax(0, 1fr); } }
</style>
