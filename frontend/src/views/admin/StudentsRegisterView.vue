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

    <form class="student-register-form" novalidate @submit.prevent="onSubmit">
      <nav class="wizard-steps" aria-label="Registration steps">
        <ol>
          <li v-for="(item, i) in steps" :key="item.title" :class="{ current: i === step, done: i < step }" :style="{ '--t-bg': item.bg, '--t-fg': item.fg }">
            <button type="button" :aria-current="i === step ? 'step' : undefined" :disabled="i > step" @click="step = i"><span class="wizard-dot"><Check v-if="i < step" :size="15" /><template v-else>{{ i + 1 }}</template></span><span class="wizard-label"><b>{{ item.title }}</b><small>{{ item.note }}</small></span></button>
          </li>
        </ol>
        <div class="wizard-bar" role="progressbar" :aria-valuenow="step + 1" aria-valuemin="1" :aria-valuemax="steps.length"><span :style="{ width: ((step + 1) / steps.length) * 100 + '%', background: steps[step].fg }"></span></div>
      </nav>

      <section v-show="step === 0" class="register-section">
        <div class="register-split">
        <div class="register-fields register-fields-two">
          <label>Student name (Bangla)<input v-model="form.name_bangla" placeholder="বাংলায় নাম লিখুন"></label>
          <label><span>Student name (English)<span class="required-mark" title="Required" aria-label="required">*</span></span><input v-model="form.name" placeholder="Full name in English" required></label>
          <label>Gender<SmartSelect v-model="form.gender" :options="['Male', 'Female', 'Other']" /></label>
          <label>Date of birth<SmartDate v-model="form.date_of_birth" /></label>
          <label>Birth registration number<input v-model="form.birth_certificate_no" placeholder="Birth registration number"></label>
          <label>Blood group<SmartSelect v-model="form.blood_group" :options="bloodGroups" empty-label="Select blood group" /></label>
          <label>Religion<SmartSelect v-model="religionChoice" :options="religions" empty-label="Select religion" /></label>
          <label v-if="religionChoice === 'Other'">Specify religion<input v-model="otherReligion" placeholder="Write religion"></label>
          <label>Admission date<SmartDate v-model="form.admission_date" /></label>
          <label><span>Class<span class="required-mark" title="Required" aria-label="required">*</span></span><SmartSelect v-model="form.class_id" :options="classes" value-key="id" label-key="name" :empty-label="loading ? 'Loading classes…' : 'Select class'" :disabled="loading || !!loadError" required /></label>
          <label v-if="sectionEnabled">Section<SmartSelect v-model="form.section_id" :options="sections" value-key="id" label-key="name" :empty-label="loading ? 'Loading sections…' : 'Select section'" :disabled="loading || !!loadError" /></label>
          <label>Academic session<SmartSelect v-model="form.academic_year_id" :options="years" value-key="id" label-key="name" :empty-label="loading ? 'Loading sessions…' : 'Select session'" :disabled="loading || !!loadError" /></label>
          <label>Roll number<input v-model="form.roll_no" placeholder="Roll number"></label>
          <label>Student status<SmartSelect v-model="form.status" :options="[{ value: 'active', label: 'Active (studying)' }, { value: 'inactive', label: 'Inactive (left school)' }]" /></label>
        </div>
        <aside class="photo-card">
          <h3>Student photo</h3>
          <span class="photo-preview"><img v-if="photoPreview" :src="photoPreview" alt="Selected photo preview"><span v-else>No photo selected</span></span>
          <label class="photo-upload">Choose photo<input ref="photoInput" type="file" accept="image/*" @change="onPhoto"></label>
          <span class="field-hint">Upload a recent photo. JPG or PNG.</span>
        </aside>
        </div>
      </section>

      <section v-show="step === 1" class="register-section">
        <h3 class="register-subhead">Permanent address</h3>
        <div class="register-fields">
          <label>Village<input v-model="form.permanent_village" placeholder="Village"></label>
          <label>Post office<input v-model="form.permanent_post_office" placeholder="Post office"></label>
          <label>Thana / Upazila<input v-model="form.permanent_thana" placeholder="Thana or Upazila"></label>
          <label>District<input v-model="form.permanent_district" placeholder="District"></label>
        </div>
      </section>

      <section v-show="step === 1" class="register-section">
        <h3 class="register-subhead">Current address</h3>
        <div class="register-fields">
          <label>House<input v-model="form.current_house" placeholder="House or building"></label>
          <label>Road<input v-model="form.current_road" placeholder="Road"></label>
          <label>Ward number<input v-model="form.current_ward" placeholder="Ward number"></label>
          <label>Thana<input v-model="form.current_thana" placeholder="Thana"></label>
          <label>District<input v-model="form.current_district" placeholder="District"></label>
        </div>
      </section>

      <section v-show="step === 3" class="register-section">
        <h3 class="register-subhead">Previous school</h3>
        <div class="register-fields register-fields-two">
          <label>School name and address<input v-model="form.previous_school" placeholder="Previous school name and address"></label>
          <label>Previous class<input v-model="form.previous_class" placeholder="Previous class"></label>
        </div>
      </section>

      <section v-show="step === 2" class="register-section">
        <h3 class="register-subhead">Parent and guardian</h3>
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

      <section v-show="step === 2" class="register-section">
        <h3 class="register-subhead">Parent professions</h3>
        <div class="register-fields">
          <label>Father’s profession<input v-model="form.guardian.father_profession" placeholder="Profession"></label>
          <label>Father’s office address<input v-model="form.guardian.father_office_address" placeholder="Office address"></label>
          <label>Father’s phone<input v-model="form.guardian.father_phone" type="tel" placeholder="Phone number"></label>
          <label>Mother’s profession<input v-model="form.guardian.mother_profession" placeholder="Profession"></label>
          <label>Mother’s office address<input v-model="form.guardian.mother_office_address" placeholder="Office address"></label>
          <label>Mother’s phone<input v-model="form.guardian.mother_phone" type="tel" placeholder="Phone number"></label>
          <label>Signature date<SmartDate v-model="form.guardian.signature_date" /></label>
        </div>
      </section>

      <section v-show="step === 3" class="register-section register-review">
        <h3 class="register-subhead">Review and save</h3>
        <dl class="review-grid">
          <div v-for="row in reviewRows" :key="row.label"><dt>{{ row.label }}</dt><dd>{{ row.value || '—' }}</dd></div>
        </dl>
      </section>

      <div class="register-form-footer">
        <p v-if="stepError" class="register-message register-message-error" role="alert">{{ stepError }}</p>
        <p v-else-if="errorMessage" class="register-message register-message-error" role="alert">{{ errorMessage }}</p>
        <p v-else-if="successMessage" class="register-message register-message-success" role="status">{{ successMessage }}</p>
        <div class="register-form-actions">
          <button type="button" class="register-reset" :disabled="saving" @click="resetForm">Reset form</button>
          <span class="wizard-spacer"></span>
          <button v-if="step > 0" type="button" class="wizard-back" :disabled="saving" @click="prevStep"><ChevronLeft :size="16" /> Back</button>
          <button v-if="step < steps.length - 1" type="button" class="wizard-next" @click="nextStep">Next <ChevronRight :size="16" /></button>
          <button v-else type="submit" :disabled="saving || loading || !!loadError">{{ saving ? 'Saving student…' : 'Save student' }}</button>
        </div>
      </div>
    </form>
  </main>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Check, ChevronLeft, ChevronRight } from '@lucide/vue'
import api from '../../services/api'
import { useReligion } from '../../composables/useReligion'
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
const bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']
const photoFile = ref(null)
const photoInput = ref(null)
const photoPreview = ref('')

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
const { religions, religionChoice, otherReligion } = useReligion(form)

const steps = [
  { title: 'Student', note: 'Personal and class', bg: '#e3edff', fg: '#2f6fe4' },
  { title: 'Address', note: 'Permanent and current', bg: '#dcf6f3', fg: '#0f9d94' },
  { title: 'Family', note: 'Parents and guardian', bg: '#eee8ff', fg: '#7c4dff' },
  { title: 'Finish', note: 'Previous school, review', bg: '#fff2d6', fg: '#d98a00' },
]
const step = ref(0)
const stepError = ref('')
const className = computed(() => classes.value.find(item => String(item.id) === String(form.value.class_id))?.name || '')
const reviewRows = computed(() => [
  { label: 'Student', value: form.value.name },
  { label: 'Name (Bangla)', value: form.value.name_bangla },
  { label: 'Class', value: className.value },
  { label: 'Roll number', value: form.value.roll_no },
  { label: 'Date of birth', value: form.value.date_of_birth },
  { label: 'Father', value: form.value.guardian.father_name },
  { label: 'Mother', value: form.value.guardian.mother_name },
  { label: 'Guardian phone', value: form.value.guardian.guardian_phone || form.value.guardian.father_phone },
])

function validateStep() {
  if (step.value === 0) {
    if (!String(form.value.name).trim()) return 'Enter the student name in English.'
    if (!form.value.class_id) return 'Select a class.'
  }
  return ''
}
function goTo(next) {
  step.value = next
  stepError.value = ''
  errorMessage.value = ''
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
function nextStep() {
  stepError.value = validateStep()
  if (!stepError.value) goTo(Math.min(step.value + 1, steps.length - 1))
}
function prevStep() { goTo(Math.max(step.value - 1, 0)) }
function onSubmit() {
  if (step.value < steps.length - 1) { nextStep(); return }
  stepError.value = validateStep()
  if (stepError.value) { step.value = 0; return }
  save()
}

function setPreview(file) {
  if (photoPreview.value) URL.revokeObjectURL(photoPreview.value)
  photoPreview.value = file ? URL.createObjectURL(file) : ''
}

onBeforeUnmount(() => setPreview(null))

function onPhoto(event) {
  photoFile.value = event.target.files?.[0] || null
  setPreview(photoFile.value)
  errorMessage.value = ''
  successMessage.value = ''
}

function resetForm() {
  form.value = empty()
  step.value = 0
  stepError.value = ''
  photoFile.value = null
  setPreview(null)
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
.register-subhead { margin: 0 0 14px; padding-bottom: 10px; border-bottom: 1px solid var(--line); color: var(--ink-strong); font-size: 1rem; font-weight: 700; }

.wizard-steps { margin: 0 0 18px; padding: 0; border: 0; background: none; }
.wizard-steps ol { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin: 0; padding: 0; gap: 12px; list-style: none; }
.wizard-steps li button { display: flex; width: 100%; align-items: center; gap: 12px; height: auto !important; min-height: 0 !important; padding: 12px 14px !important; border: 1px solid var(--line) !important; background: #fff !important; box-shadow: none !important; color: var(--muted) !important; text-align: left; transform: none !important; cursor: pointer; }
.wizard-steps li button:disabled { cursor: default; opacity: 1; }
.wizard-dot { display: grid; width: 36px; height: 36px; flex: 0 0 36px; place-items: center; border-radius: 50%; background: var(--t-bg); color: var(--t-fg); font-size: .875rem; font-weight: 800; transition: background .25s, color .25s, transform .25s, box-shadow .25s; }
.wizard-label b { display: block; color: var(--t-fg); font-size: .875rem; }
.wizard-label small { display: block; color: var(--t-fg); opacity: .75; font-size: .875rem; font-weight: 400; }
.wizard-steps li.current .wizard-dot { background: var(--t-fg); color: #fff; }
.wizard-steps li.current .wizard-label b { color: var(--t-fg); font-weight: 800; }
.wizard-steps li button { border-radius: 10px !important; }
.wizard-steps li.current button { background: var(--t-bg) !important; border-color: var(--t-fg) !important; box-shadow: 0 6px 16px -10px var(--t-fg) !important; }
.wizard-steps li.done .wizard-dot { background: var(--t-fg); color: #fff; }
.wizard-bar { height: 4px; margin: 14px 0 0; overflow: hidden; border-radius: 4px; background: #eef1f6; }
.wizard-bar span { display: block; height: 100%; transition: width .35s ease, background .35s ease; }
.wizard-spacer { flex: 1; }
.register-form-actions { display: flex; align-items: center; gap: 10px; }
.wizard-back, .wizard-next { gap: 6px; }
.register-section { animation: wizard-in .25s ease; }
@keyframes wizard-in { from { opacity: 0; transform: translateX(14px); } }
.review-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 24px; margin: 0; }
.review-grid div { padding: 10px 12px; border: 1px solid var(--line); border-radius: 8px; background: #f8faff; }
.review-grid dt { color: var(--muted); font-size: .875rem; }
.review-grid dd { margin: 2px 0 0; color: var(--ink-strong); font-weight: 700; }
@media (max-width: 760px) { .wizard-steps ol { grid-template-columns: repeat(2, minmax(0, 1fr)); } .wizard-label small { display: none; } .review-grid { grid-template-columns: 1fr; } }
@media (prefers-reduced-motion: reduce) { .register-section { animation: none; } }
.student-register-page { width: 100%; margin: 0; padding-bottom: 32px; }
.register-page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 22px; margin: 0 0 22px; }
.register-eyebrow { margin: 0 0 7px; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.register-page-heading h1 { margin: 0; color: var(--ink-strong); font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.register-intro { margin: 7px 0 0; color: var(--muted); font-size:.875rem; }
.register-status { padding: 8px 12px; border: 1px solid #d8e8df; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 750; white-space: nowrap; }
.student-register-form { display: grid; gap: 15px; margin: 0; padding: 0; border: 0; background: transparent; box-shadow: none; }
.register-section { min-width: 0; padding: 23px 25px 25px; border: 1px solid var(--line); border-radius: 19px; background: #fff; box-shadow: var(--shadow-sm); }
.register-section-heading { display: flex; align-items: center; gap: 14px; margin: 0 0 21px; padding-bottom: 16px; border-bottom: 1px solid #edf1ef; }
.register-section-index { display: grid; width: 39px; height: 39px; flex: 0 0 39px; place-items: center; border: 1px solid #d8e8df; border-radius: 12px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 800; letter-spacing: .03em; }
.register-section-heading h2 { margin: 0; color: var(--ink-strong); font-size: 1rem; font-weight: 750; letter-spacing: -.02em; }
.register-section-heading p { margin: 4px 0 0; color: var(--muted); font-size:.875rem; }
.register-fields { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 17px 18px; }
.register-fields-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.register-fields label { position: relative; display: grid; min-width: 0; gap: 7px; color: #405654; font-size:.875rem; font-weight: 700; }
.register-fields input, .register-fields .smart-select { width: 100%; min-width: 0; min-height: 43px; }
.register-fields input[type="file"] { min-height: 43px; padding: 7px; background: #f8faf9; }
.register-loading-note { margin: -7px 0 12px; color: var(--muted); font-size:.875rem; }
.field-hint { color: var(--muted); font-size:.875rem; font-weight: 450; }
.required-mark { margin-left: 3px; color: var(--danger, #d64550); font-size: 1rem; font-weight: 700; line-height: 1; }
.register-state { padding: 24px; border: 1px solid var(--line); border-radius: 16px; background: #fff; color: var(--muted); }
.register-state-error, .register-message-error { color: #a33b35; }
.register-form-footer { display: flex; min-height: 62px; align-items: center; justify-content: space-between; gap: 16px; padding: 7px 3px 0; }
.register-message { margin: 0; font-size:.875rem; font-weight: 650; }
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

.photo-pick { display: flex; align-items: center; gap: 16px; }
.photo-preview { display: grid; width: 96px; height: 96px; flex: 0 0 96px; place-items: center; overflow: hidden; border: 1px dashed var(--line); border-radius: 12px; background: #f4f7fb; color: var(--muted); font-size: .875rem; font-weight: 500; }
.photo-preview img { width: 100%; height: 100%; object-fit: cover; }
.photo-pick input[type="file"] { flex: 1; min-width: 0; }
.register-split { display: grid; grid-template-columns: minmax(0, 1fr) 210px; gap: 24px; align-items: start; }
.photo-card { display: grid; justify-items: center; gap: 10px; padding: 10px; border: 1px solid var(--line); border-radius: 12px; background: #fff; text-align: center; }
.photo-card h3 { margin: 0; }
.photo-card h3 { font-size: 1rem !important; }
.photo-card .photo-preview { width: 100%; height: auto; aspect-ratio: 35 / 45; border-radius: 8px; }
.photo-card .photo-upload { width: 100%; }
.photo-card .field-hint { font-size: .875rem; }
.photo-upload { position: relative; display: inline-flex; align-items: center; justify-content: center; min-height: 40px; padding: 0 16px; border-radius: 8px; background: var(--green); color: #fff; font-size: .875rem; font-weight: 700; cursor: pointer; overflow: hidden; }
.photo-upload input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
@media (max-width: 900px) { .register-split { grid-template-columns: minmax(0, 1fr); } }
</style>
