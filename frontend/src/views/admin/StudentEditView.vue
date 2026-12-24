<template>
  <main class="student-edit-page">
    <header class="edit-page-heading">
      <div>
        <p class="edit-eyebrow">Student records</p>
        <h1>Edit student</h1>
        <p class="edit-intro">Update the student profile, academic placement and family details.</p>
      </div>
      <RouterLink to="/admin/students/all" class="edit-back">Back to students</RouterLink>
    </header>

    <div v-if="loading" class="edit-state" role="status">Loading student information…</div>
    <div v-else-if="loadError" class="edit-state edit-state-error" role="alert">{{ loadError }}</div>

    <form v-else class="student-edit-form" @submit.prevent="save">
      <section class="edit-section">
        <div class="edit-section-heading">
          <span class="edit-section-index">01</span>
          <div><h2>Student information</h2><p>Personal details and academic placement</p></div>
        </div>
        <div class="edit-fields">
          <label>Student name (Bangla)<input v-model="form.name_bangla" placeholder="বাংলায় নাম লিখুন"></label>
          <label><span>Student name (English)<span class="required-mark" title="Required" aria-label="required">*</span></span><input v-model="form.name" placeholder="Full name in English" required></label>
          <label>Gender<SmartSelect v-model="form.gender" :options="['Male', 'Female', 'Other']" /></label>
          <label>Date of birth<SmartDate v-model="form.date_of_birth" /></label>
          <label>Birth registration number<input v-model="form.birth_certificate_no" placeholder="Birth registration number"></label>
          <label>Blood group<SmartSelect v-model="form.blood_group" :options="bloodGroups" empty-label="Select blood group" /></label>
          <label>Religion<SmartSelect v-model="religionChoice" :options="religions" empty-label="Select religion" /></label>
          <label v-if="religionChoice === 'Other'">Specify religion<input v-model="otherReligion" placeholder="Write religion"></label>
          <label>Admission date<SmartDate v-model="form.admission_date" /></label>
          <label><span>Class<span class="required-mark" title="Required" aria-label="required">*</span></span><SmartSelect v-model="form.class_id" :options="classes" value-key="id" label-key="name" empty-label="Select class" required /></label>
          <label v-if="sectionEnabled">Section<SmartSelect v-model="form.section_id" :options="sections" value-key="id" label-key="name" empty-label="Select section" /></label>
          <label>Academic session<SmartSelect v-model="form.academic_year_id" :options="years" value-key="id" label-key="name" empty-label="Select session" /></label>
          <label>Roll number<input v-model="form.roll_no" placeholder="Roll number"></label>
          <label>Student status<SmartSelect v-model="form.status" :options="[{ value: 'active', label: 'Active (studying)' }, { value: 'inactive', label: 'Inactive (left school)' }]" /></label>
          <label class="edit-field-wide">Student photo<span class="photo-pick"><span class="photo-preview"><img v-if="photoShown" :src="photoShown" alt="Student photo"><span v-else>No photo</span></span><input type="file" accept="image/*" @change="onPhoto"></span><span class="field-hint">Choose a new photo to replace the current one.</span></label>
        </div>
      </section>

      <section class="edit-section">
        <div class="edit-section-heading">
          <span class="edit-section-index">02</span>
          <div><h2>Permanent address</h2><p>Student’s permanent residence</p></div>
        </div>
        <div class="edit-fields">
          <label>Village<input v-model="form.permanent_village" placeholder="Village"></label>
          <label>Post office<input v-model="form.permanent_post_office" placeholder="Post office"></label>
          <label>Thana / Upazila<input v-model="form.permanent_thana" placeholder="Thana or Upazila"></label>
          <label>District<input v-model="form.permanent_district" placeholder="District"></label>
        </div>
      </section>

      <section class="edit-section">
        <div class="edit-section-heading">
          <span class="edit-section-index">03</span>
          <div><h2>Current address</h2><p>Student’s present residence</p></div>
        </div>
        <div class="edit-fields">
          <label>House<input v-model="form.current_house" placeholder="House or building"></label>
          <label>Road<input v-model="form.current_road" placeholder="Road"></label>
          <label>Ward number<input v-model="form.current_ward" placeholder="Ward number"></label>
          <label>Thana<input v-model="form.current_thana" placeholder="Thana"></label>
          <label>District<input v-model="form.current_district" placeholder="District"></label>
        </div>
      </section>

      <section class="edit-section">
        <div class="edit-section-heading">
          <span class="edit-section-index">04</span>
          <div><h2>Previous school</h2><p>Most recent school information</p></div>
        </div>
        <div class="edit-fields edit-fields-two">
          <label>School name and address<input v-model="form.previous_school" placeholder="Previous school name and address"></label>
          <label>Previous class<input v-model="form.previous_class" placeholder="Previous class"></label>
        </div>
      </section>

      <section class="edit-section">
        <div class="edit-section-heading">
          <span class="edit-section-index">05</span>
          <div><h2>Parent and guardian</h2><p>Parent names and primary guardian contact</p></div>
        </div>
        <div class="edit-fields">
          <label>Father’s name (Bangla)<input v-model="form.guardian.father_name_bangla" placeholder="Father’s name in Bangla"></label>
          <label>Father’s name (English)<input v-model="form.guardian.father_name_english" placeholder="Father’s name in English"></label>
          <label>Mother’s name (Bangla)<input v-model="form.guardian.mother_name_bangla" placeholder="Mother’s name in Bangla"></label>
          <label>Mother’s name (English)<input v-model="form.guardian.mother_name_english" placeholder="Mother’s name in English"></label>
          <label>Current guardian name<input v-model="form.guardian.guardian_name" placeholder="Guardian’s full name"></label>
          <label>Guardian phone<input v-model="form.guardian.guardian_phone" type="tel" placeholder="Phone number"></label>
          <label>Relationship to student<input v-model="form.guardian.relation" placeholder="For example, Uncle"></label>
        </div>
      </section>

      <section class="edit-section">
        <div class="edit-section-heading">
          <span class="edit-section-index">06</span>
          <div><h2>Parent professions</h2><p>Occupation and office contact information</p></div>
        </div>
        <div class="edit-fields">
          <label>Father’s profession<input v-model="form.guardian.father_profession" placeholder="Profession"></label>
          <label>Father’s office address<input v-model="form.guardian.father_office_address" placeholder="Office address"></label>
          <label>Father’s phone<input v-model="form.guardian.father_phone" type="tel" placeholder="Phone number"></label>
          <label>Mother’s profession<input v-model="form.guardian.mother_profession" placeholder="Profession"></label>
          <label>Mother’s office address<input v-model="form.guardian.mother_office_address" placeholder="Office address"></label>
          <label>Mother’s phone<input v-model="form.guardian.mother_phone" type="tel" placeholder="Phone number"></label>
          <label>Signature date<SmartDate v-model="form.guardian.signature_date" /></label>
        </div>
      </section>

      <div class="edit-form-footer">
        <p v-if="saveError" class="save-error" role="alert">{{ saveError }}</p>
        <div class="edit-form-actions">
          <RouterLink to="/admin/students/all" class="edit-cancel">Cancel</RouterLink>
          <button type="submit" :disabled="saving">{{ saving ? 'Saving changes…' : 'Save changes' }}</button>
        </div>
      </div>
    </form>
  </main>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { mediaUrl } from '../../services/media'
import { useRoute, useRouter } from 'vue-router'
import api from '../../services/api'
import { useReligion } from '../../composables/useReligion'
import { useSchoolSettings } from '../../services/schoolSettings'

const route = useRoute()
const router = useRouter()
const loading = ref(true)
const saving = ref(false)
const loadError = ref('')
const saveError = ref('')
const { sectionEnabled, setSectionEnabled } = useSchoolSettings()
const classes = ref([])
const sections = ref([])
const years = ref([])
const photoFile = ref(null)
const bloodGroups = computed(() => {
  const list = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']
  const current = form.value.blood_group
  return current && !list.includes(current) ? [...list, current] : list
})
const form = ref({ guardian: {} })
const { religions, religionChoice, otherReligion } = useReligion(form)

const photoPreview = ref('')
const photoShown = computed(() => photoPreview.value || (form.value.photo ? mediaUrl(form.value.photo) : ''))

function onPhoto(event) {
  photoFile.value = event.target.files?.[0] || null
  if (photoPreview.value) URL.revokeObjectURL(photoPreview.value)
  photoPreview.value = photoFile.value ? URL.createObjectURL(photoFile.value) : ''
}

onBeforeUnmount(() => {
  if (photoPreview.value) URL.revokeObjectURL(photoPreview.value)
})

onMounted(async () => {
  try {
    const [studentResponse, optionsResponse] = await Promise.all([
      api.get('/students/' + route.params.id),
      api.get('/students/filter-options'),
    ])
    form.value = { ...studentResponse.data, guardian: studentResponse.data.guardian || {} }
    classes.value = optionsResponse.data.classes || []
    sections.value = optionsResponse.data.sections || []
    years.value = optionsResponse.data.years || []
    setSectionEnabled(optionsResponse.data.section_enabled ?? true)
    if (!sectionEnabled.value) form.value.section_id = ''
  } catch (error) {
    loadError.value = error.response?.data?.message || 'Student information could not be loaded. Please try again.'
  } finally {
    loading.value = false
  }
})

async function save() {
  if (saving.value) return
  saving.value = true
  saveError.value = ''
  const formData = new FormData()
  for (const key in form.value) {
    if (key === 'guardian') formData.append('guardian', JSON.stringify(form.value.guardian))
    else if (form.value[key] !== null && form.value[key] !== undefined && form.value[key] !== '') formData.append(key, form.value[key])
  }
  if (photoFile.value) formData.append('photo', photoFile.value)
  try {
    await api.post('/students/' + form.value.id + '/update', formData, { headers: { 'Content-Type': 'multipart/form-data' } })
    router.push('/admin/students/all')
  } catch (error) {
    saveError.value = error.response?.data?.message || 'Changes could not be saved. Please review the form and try again.'
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.student-edit-page { width: 100%; margin: 0; padding-bottom: 32px; }
.edit-page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 22px; margin: 0 0 22px; }
.edit-eyebrow { margin: 0 0 7px; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.edit-page-heading h1 { margin: 0; color: var(--ink-strong); font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.edit-intro { margin: 7px 0 0; color: var(--muted); font-size:.875rem; }
.edit-back, .edit-cancel { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; padding: 10px 15px; border: 1px solid var(--line); border-radius: 11px; background: #fff; color: #405654; font-size:.875rem; font-weight: 650; text-decoration: none; white-space: nowrap; }
.edit-back:hover, .edit-cancel:hover { background: #f1f6f3; color: var(--green-deep); }
.student-edit-form { display: grid; gap: 15px; margin: 0; padding: 0; border: 0; background: transparent; box-shadow: none; }
.edit-section { min-width: 0; padding: 23px 25px 25px; border: 1px solid var(--line); border-radius: 19px; background: #fff; box-shadow: var(--shadow-sm); }
.edit-section-heading { display: flex; align-items: center; gap: 14px; margin: 0 0 21px; padding-bottom: 16px; border-bottom: 1px solid #edf1ef; }
.edit-section-index { display: grid; width: 39px; height: 39px; flex: 0 0 39px; place-items: center; border: 1px solid #d8e8df; border-radius: 12px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 800; letter-spacing: .03em; }
.edit-section-heading h2 { margin: 0; color: var(--ink-strong); font-size: 1rem; font-weight: 750; letter-spacing: -.02em; }
.edit-section-heading p { margin: 4px 0 0; color: var(--muted); font-size:.875rem; }
.edit-fields { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 17px 18px; }
.edit-fields-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.edit-fields label { position: relative; display: grid; min-width: 0; gap: 7px; color: #405654; font-size:.875rem; font-weight: 700; }
.edit-fields input, .edit-fields .smart-select { width: 100%; min-width: 0; min-height: 43px; }
.edit-fields input[type="file"] { min-height: 43px; padding: 7px; background: #f8faf9; }
.field-hint { color: var(--muted); font-size:.875rem; font-weight: 450; }
.required-mark { margin-left: 3px; color: var(--danger, #d64550); font-size: 1rem; font-weight: 700; line-height: 1; }
.edit-state { padding: 24px; border: 1px solid var(--line); border-radius: 16px; background: #fff; color: var(--muted); }
.edit-state-error, .save-error { color: #a33b35; }
.edit-form-footer { display: flex; min-height: 62px; align-items: center; justify-content: space-between; gap: 16px; padding: 7px 3px 0; }
.save-error { margin: 0; font-size:.875rem; font-weight: 650; }
.edit-form-actions { display: flex; align-items: center; gap: 10px; margin-left: auto; }
.edit-form-actions button { min-height: 43px; padding-inline: 20px; }
@media (max-width: 900px) { .edit-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) {
  .edit-page-heading { align-items: flex-start; flex-direction: column; gap: 14px; }
  .edit-section { padding: 18px 16px 20px; border-radius: 16px; }
  .edit-section-heading { gap: 11px; margin-bottom: 17px; }
  .edit-fields, .edit-fields-two { grid-template-columns: minmax(0, 1fr); gap: 14px; }
  .edit-form-footer { align-items: stretch; flex-direction: column; padding-top: 8px; }
  .edit-form-actions { width: 100%; }
  .edit-form-actions > * { flex: 1; }
}

.photo-pick { display: flex; align-items: center; gap: 16px; }
.photo-preview { display: grid; width: 96px; height: 96px; flex: 0 0 96px; place-items: center; overflow: hidden; border: 1px dashed var(--line); border-radius: 12px; background: #f4f7fb; color: var(--muted); font-size: .875rem; font-weight: 500; }
.photo-preview img { width: 100%; height: 100%; object-fit: cover; }
.photo-pick input[type="file"] { flex: 1; min-width: 0; }
</style>
