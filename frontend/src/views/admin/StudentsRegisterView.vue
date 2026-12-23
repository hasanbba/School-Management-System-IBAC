<template>
  <main class="student-register-page">
    <header class="register-page-heading">
      <div>
        <p class="register-eyebrow">Admissions</p>
        <h1>Student registration</h1>
        <p class="register-intro">Complete the student and family information to create an admission record.</p>
      </div>
      <span class="register-status">New admission</span>
    </header>

    <div v-if="loading" class="register-loading-note" role="status">Loading class and session options…</div>
    <div v-if="loadError" class="register-state register-state-error" role="alert">{{ loadError }} <button type="button" @click="load">Try again</button></div>

    <form class="student-register-form" @submit.prevent="save">
      <section class="register-section">
        <div class="register-section-heading">
          <span class="register-section-index">01</span>
          <div><h2>Student information</h2><p>Personal details and academic placement</p></div>
        </div>
        <div class="register-fields">
          <label>Student name (Bangla)<input v-model="form.name_bangla" placeholder="বাংলায় নাম লিখুন"></label>
          <label>Student name (English)<input v-model="form.name" placeholder="Full name in English" required></label>
          <label>Gender<SmartSelect v-model="form.gender" :options="['Male', 'Female', 'Other']" /></label>
          <label>Date of birth<input v-model="form.date_of_birth" type="date"></label>
          <label>Birth registration number<input v-model="form.birth_certificate_no" placeholder="Birth registration number"></label>
          <label>Blood group<input v-model="form.blood_group" placeholder="For example, B+"></label>
          <label>Religion<input v-model="form.religion" placeholder="Religion"></label>
          <label>Admission date<input v-model="form.admission_date" type="date"></label>
          <label>Class <span class="required-mark">Required</span><SmartSelect v-model="form.class_id" :options="classes" value-key="id" label-key="name" :empty-label="loading ? 'Loading classes…' : 'Select class'" :disabled="loading || !!loadError" required /></label>
          <label v-if="sectionEnabled">Section<SmartSelect v-model="form.section_id" :options="sections" value-key="id" label-key="name" :empty-label="loading ? 'Loading sections…' : 'Select section'" :disabled="loading || !!loadError" /></label>
          <label>Academic session<SmartSelect v-model="form.academic_year_id" :options="years" value-key="id" label-key="name" :empty-label="loading ? 'Loading sessions…' : 'Select session'" :disabled="loading || !!loadError" /></label>
          <label>Roll number<input v-model="form.roll_no" placeholder="Roll number"></label>
          <label>Enrollment status<SmartSelect v-model="form.status" :options="['active', 'inactive']" /></label>
          <label class="register-field-wide">Student photo<input ref="photoInput" type="file" accept="image/*" @change="onPhoto"><span class="field-hint">Upload a recent photo. Supported formats depend on your school setup.</span></label>
        </div>
      </section>

      <section class="register-section">
        <div class="register-section-heading">
          <span class="register-section-index">02</span>
          <div><h2>Permanent address</h2><p>Student’s permanent residence</p></div>
        </div>
        <div class="register-fields">
          <label>Village<input v-model="form.permanent_village" placeholder="Village"></label>
          <label>Post office<input v-model="form.permanent_post_office" placeholder="Post office"></label>
          <label>Thana / Upazila<input v-model="form.permanent_thana" placeholder="Thana or Upazila"></label>
          <label>District<input v-model="form.permanent_district" placeholder="District"></label>
        </div>
      </section>

      <section class="register-section">
        <div class="register-section-heading">
          <span class="register-section-index">03</span>
          <div><h2>Current address</h2><p>Student’s present residence</p></div>
        </div>
        <div class="register-fields">
          <label>House<input v-model="form.current_house" placeholder="House or building"></label>
          <label>Road<input v-model="form.current_road" placeholder="Road"></label>
          <label>Ward number<input v-model="form.current_ward" placeholder="Ward number"></label>
          <label>Thana<input v-model="form.current_thana" placeholder="Thana"></label>
          <label>District<input v-model="form.current_district" placeholder="District"></label>
        </div>
      </section>

      <section class="register-section">
        <div class="register-section-heading">
          <span class="register-section-index">04</span>
          <div><h2>Previous school</h2><p>Most recent school information</p></div>
        </div>
        <div class="register-fields register-fields-two">
          <label>School name and address<input v-model="form.previous_school" placeholder="Previous school name and address"></label>
          <label>Previous class<input v-model="form.previous_class" placeholder="Previous class"></label>
        </div>
      </section>

      <section class="register-section">
        <div class="register-section-heading">
          <span class="register-section-index">05</span>
          <div><h2>Parent and guardian</h2><p>Parent names and primary guardian contact</p></div>
        </div>
        <div class="register-fields">
          <label>Father’s name (Bangla)<input v-model="form.guardian.father_name_bangla" placeholder="Father’s name in Bangla"></label>
          <label>Father’s name (English)<input v-model="form.guardian.father_name_english" placeholder="Father’s name in English"></label>
          <label>Mother’s name (Bangla)<input v-model="form.guardian.mother_name_bangla" placeholder="Mother’s name in Bangla"></label>
          <label>Mother’s name (English)<input v-model="form.guardian.mother_name_english" placeholder="Mother’s name in English"></label>
          <label>Current guardian name<input v-model="form.guardian.guardian_name" placeholder="Guardian’s full name"></label>
          <label>Guardian phone<input v-model="form.guardian.guardian_phone" type="tel" placeholder="Phone number"></label>
          <label>Relationship to student<input v-model="form.guardian.relation" placeholder="For example, Uncle"></label>
        </div>
      </section>

      <section class="register-section">
        <div class="register-section-heading">
          <span class="register-section-index">06</span>
          <div><h2>Parent professions</h2><p>Occupation and office contact information</p></div>
        </div>
        <div class="register-fields">
          <label>Father’s profession<input v-model="form.guardian.father_profession" placeholder="Profession"></label>
          <label>Father’s office address<input v-model="form.guardian.father_office_address" placeholder="Office address"></label>
          <label>Father’s phone<input v-model="form.guardian.father_phone" type="tel" placeholder="Phone number"></label>
          <label>Mother’s profession<input v-model="form.guardian.mother_profession" placeholder="Profession"></label>
          <label>Mother’s office address<input v-model="form.guardian.mother_office_address" placeholder="Office address"></label>
          <label>Mother’s phone<input v-model="form.guardian.mother_phone" type="tel" placeholder="Phone number"></label>
          <label>Signature date<input v-model="form.guardian.signature_date" type="date"></label>
        </div>
      </section>

      <div class="register-form-footer">
        <p v-if="errorMessage" class="register-message register-message-error" role="alert">{{ errorMessage }}</p>
        <p v-else-if="successMessage" class="register-message register-message-success" role="status">{{ successMessage }}</p>
        <div class="register-form-actions">
          <button type="button" class="register-reset" :disabled="saving" @click="resetForm">Reset form</button>
          <button type="submit" :disabled="saving || loading || !!loadError">{{ saving ? 'Saving student…' : 'Save student' }}</button>
        </div>
      </div>
    </form>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../../services/api'
import { useSchoolSettings } from '../../services/schoolSettings'

const loading = ref(true)
const saving = ref(false)
const loadError = ref('')
const errorMessage = ref('')
const successMessage = ref('')
const { sectionEnabled, setSectionEnabled } = useSchoolSettings()
const classes = ref([])
const sections = ref([])
const years = ref([])
const photoFile = ref(null)
const photoInput = ref(null)

const empty = () => ({
  id: null,
  name: '',
  name_bangla: '',
  gender: 'Male',
  date_of_birth: '',
  birth_certificate_no: '',
  blood_group: '',
  religion: '',
  admission_date: '',
  class_id: '',
  section_id: '',
  academic_year_id: '',
  roll_no: '',
  status: 'active',
  photo: '',
  permanent_village: '',
  permanent_post_office: '',
  permanent_thana: '',
  permanent_district: '',
  current_house: '',
  current_road: '',
  current_ward: '',
  current_thana: '',
  current_district: '',
  previous_school: '',
  previous_class: '',
  guardian: {
    father_name: '', father_name_bangla: '', father_name_english: '', father_phone: '', father_profession: '',
    father_office_address: '', mother_name: '', mother_name_bangla: '', mother_name_english: '', mother_phone: '',
    mother_profession: '', mother_office_address: '', guardian_name: '', relation: '', guardian_phone: '', address: '',
  },
})

const form = ref(empty())

function onPhoto(event) {
  photoFile.value = event.target.files?.[0] || null
  errorMessage.value = ''
  successMessage.value = ''
}

function resetForm() {
  form.value = empty()
  photoFile.value = null
  if (photoInput.value) photoInput.value.value = ''
  errorMessage.value = ''
  successMessage.value = ''
}

async function load() {
  loading.value = true
  loadError.value = ''
  try {
    const response = await api.get('/students/filter-options')
    classes.value = response.data.classes || []
    sections.value = response.data.sections || []
    years.value = response.data.years || []
    setSectionEnabled(response.data.section_enabled ?? true)
    if (!sectionEnabled.value) form.value.section_id = ''
  } catch (error) {
    loadError.value = error.response?.data?.message || 'Registration options could not be loaded. Please try again.'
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
  for (const key in form.value) {
    if (key === 'guardian') formData.append('guardian', JSON.stringify(form.value.guardian))
    else if (form.value[key] !== null && form.value[key] !== '') formData.append(key, form.value[key])
  }
  if (photoFile.value) formData.append('photo', photoFile.value)
  try {
    await api.post('/students', formData, { headers: { 'Content-Type': 'multipart/form-data' } })
    successMessage.value = 'Student registration saved successfully.'
    resetForm()
    successMessage.value = 'Student registration saved successfully.'
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Student registration could not be saved. Please review the form and try again.'
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<style scoped>
.student-register-page { width: 100%; margin: 0; padding-bottom: 32px; }
.register-page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 22px; margin: 0 0 22px; }
.register-eyebrow { margin: 0 0 7px; color: var(--green); font-size: .75rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.register-page-heading h1 { margin: 0; color: var(--ink-strong); font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.register-intro { margin: 7px 0 0; color: var(--muted); font-size: .875rem; }
.register-status { padding: 8px 12px; border: 1px solid #d8e8df; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size: .75rem; font-weight: 750; white-space: nowrap; }
.student-register-form { display: grid; gap: 15px; margin: 0; padding: 0; border: 0; background: transparent; box-shadow: none; }
.register-section { min-width: 0; padding: 23px 25px 25px; border: 1px solid var(--line); border-radius: 19px; background: #fff; box-shadow: var(--shadow-sm); }
.register-section-heading { display: flex; align-items: center; gap: 14px; margin: 0 0 21px; padding-bottom: 16px; border-bottom: 1px solid #edf1ef; }
.register-section-index { display: grid; width: 39px; height: 39px; flex: 0 0 39px; place-items: center; border: 1px solid #d8e8df; border-radius: 12px; background: var(--green-pale); color: var(--green-deep); font-size: .75rem; font-weight: 800; letter-spacing: .03em; }
.register-section-heading h2 { margin: 0; color: var(--ink-strong); font-size: 1rem; font-weight: 750; letter-spacing: -.02em; }
.register-section-heading p { margin: 4px 0 0; color: var(--muted); font-size: .8125rem; }
.register-fields { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 17px 18px; }
.register-fields-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.register-fields label { position: relative; display: grid; min-width: 0; gap: 7px; color: #405654; font-size: .8125rem; font-weight: 700; }
.register-fields input, .register-fields .smart-select { width: 100%; min-width: 0; min-height: 43px; }
.register-fields input[type="file"] { min-height: 43px; padding: 7px; background: #f8faf9; }
.register-loading-note { margin: -7px 0 12px; color: var(--muted); font-size: .8125rem; }
.field-hint { color: var(--muted); font-size: .75rem; font-weight: 450; }
.required-mark { position: absolute; top: 0; right: 0; width: max-content; margin: 0; padding: 2px 7px; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size: .75rem; font-weight: 750; text-transform: uppercase; }
.register-state { padding: 24px; border: 1px solid var(--line); border-radius: 16px; background: #fff; color: var(--muted); }
.register-state-error, .register-message-error { color: #a33b35; }
.register-form-footer { display: flex; min-height: 62px; align-items: center; justify-content: space-between; gap: 16px; padding: 7px 3px 0; }
.register-message { margin: 0; font-size: .875rem; font-weight: 650; }
.register-message-success { color: var(--green-deep); }
.register-form-actions { display: flex; align-items: center; gap: 10px; margin-left: auto; }
.register-form-actions button { min-height: 43px; padding-inline: 20px; }
.register-form-actions .register-reset { border-color: var(--line) !important; background: #fff !important; box-shadow: none !important; color: #405654 !important; }
@media (max-width: 900px) { .register-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) {
  .register-page-heading { align-items: flex-start; flex-direction: column; gap: 14px; }
  .register-section { padding: 18px 16px 20px; border-radius: 16px; }
  .register-section-heading { gap: 11px; margin-bottom: 17px; }
  .register-fields, .register-fields-two { grid-template-columns: minmax(0, 1fr); gap: 14px; }
  .register-form-footer { align-items: stretch; flex-direction: column; padding-top: 8px; }
  .register-form-actions { width: 100%; }
  .register-form-actions > * { flex: 1; }
}
</style>
