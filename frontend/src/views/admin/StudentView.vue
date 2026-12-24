<template>
  <main class="student-detail-page">
    <header class="detail-page-heading">
      <div>
        <p class="detail-eyebrow">Student records</p>
        <h1>Student profile</h1>
        <p class="detail-intro">Admission and family information for this student.</p>
      </div>
      <div class="detail-heading-actions">
        <RouterLink to="/admin/students/all" class="detail-secondary-action">All students</RouterLink>
        <RouterLink v-if="data" :to="`/admin/students/edit/${data.id}`" class="detail-primary-action">Edit profile</RouterLink>
      </div>
    </header>

    <div v-if="loading" class="detail-state" role="status">Loading student profile…</div>
    <div v-else-if="loadError" class="detail-state detail-state-error" role="alert">
      <h2>Student profile unavailable</h2>
      <p>{{ loadError }}</p>
      <RouterLink to="/admin/students/all" class="detail-secondary-action">Back to all students</RouterLink>
    </div>

    <template v-else-if="data">
      <section class="detail-profile-card">
        <div class="detail-avatar" aria-hidden="true">
          <img v-if="photoVisible" :src="mediaUrl(data.photo)" :alt="`${data.name} photo`" @error="photoVisible = false">
          <span v-else>{{ initials(data.name) }}</span>
        </div>
        <div class="detail-profile-copy">
          <p class="detail-profile-kicker">{{ data.student_id || 'Student record' }}</p>
          <h2>{{ value(data.name) }}</h2>
          <p v-if="data.name_bangla" class="detail-bangla-name">{{ data.name_bangla }}</p>
          <div class="detail-profile-meta">
            <span>{{ data.school_class?.name || 'Class not assigned' }}</span>
            <span v-if="sectionEnabled && data.section?.name">Section {{ data.section.name }}</span>
            <span v-if="data.roll_no">Roll {{ data.roll_no }}</span>
          </div>
        </div>
        <span class="detail-status" :class="`detail-status-${String(data.status || 'unknown').toLowerCase()}`">{{ value(data.status) }}</span>
      </section>

      <section class="detail-section">
        <div class="detail-section-heading"><span class="detail-section-index">01</span><div><h2>Student information</h2><p>Personal details and academic placement</p></div></div>
        <dl class="detail-fields">
          <div><dt>Student name (Bangla)</dt><dd>{{ value(data.name_bangla) }}</dd></div>
          <div><dt>Student name (English)</dt><dd>{{ value(data.name) }}</dd></div>
          <div><dt>Gender</dt><dd>{{ value(data.gender) }}</dd></div>
          <div><dt>Date of birth</dt><dd>{{ dateValue(data.date_of_birth) }}</dd></div>
          <div><dt>Birth registration number</dt><dd>{{ value(data.birth_certificate_no) }}</dd></div>
          <div><dt>Blood group</dt><dd>{{ value(data.blood_group) }}</dd></div>
          <div><dt>Religion</dt><dd>{{ value(data.religion) }}</dd></div>
          <div><dt>Admission date</dt><dd>{{ dateValue(data.admission_date) }}</dd></div>
          <div><dt>Class</dt><dd>{{ value(data.school_class?.name) }}</dd></div>
          <div v-if="sectionEnabled"><dt>Section</dt><dd>{{ value(data.section?.name) }}</dd></div>
          <div><dt>Roll number</dt><dd>{{ value(data.roll_no) }}</dd></div>
          <div><dt>Enrollment status</dt><dd>{{ value(data.status) }}</dd></div>
        </dl>
      </section>

      <section class="detail-section">
        <div class="detail-section-heading"><span class="detail-section-index">02</span><div><h2>Permanent address</h2><p>Student’s permanent residence</p></div></div>
        <dl class="detail-fields">
          <div><dt>Village</dt><dd>{{ value(data.permanent_village) }}</dd></div>
          <div><dt>Post office</dt><dd>{{ value(data.permanent_post_office) }}</dd></div>
          <div><dt>Thana / Upazila</dt><dd>{{ value(data.permanent_thana) }}</dd></div>
          <div><dt>District</dt><dd>{{ value(data.permanent_district) }}</dd></div>
        </dl>
      </section>

      <section class="detail-section">
        <div class="detail-section-heading"><span class="detail-section-index">03</span><div><h2>Current address</h2><p>Student’s present residence</p></div></div>
        <dl class="detail-fields">
          <div><dt>House</dt><dd>{{ value(data.current_house) }}</dd></div>
          <div><dt>Road</dt><dd>{{ value(data.current_road) }}</dd></div>
          <div><dt>Ward number</dt><dd>{{ value(data.current_ward) }}</dd></div>
          <div><dt>Thana</dt><dd>{{ value(data.current_thana) }}</dd></div>
          <div><dt>District</dt><dd>{{ value(data.current_district) }}</dd></div>
        </dl>
      </section>

      <section class="detail-section">
        <div class="detail-section-heading"><span class="detail-section-index">04</span><div><h2>Previous school</h2><p>Most recent school information</p></div></div>
        <dl class="detail-fields detail-fields-two">
          <div><dt>School name and address</dt><dd>{{ value(data.previous_school) }}</dd></div>
          <div><dt>Previous class</dt><dd>{{ value(data.previous_class) }}</dd></div>
        </dl>
      </section>

      <section class="detail-section">
        <div class="detail-section-heading"><span class="detail-section-index">05</span><div><h2>Parent and guardian</h2><p>Parent names and primary guardian contact</p></div></div>
        <dl class="detail-fields">
          <div><dt>Father’s name (Bangla)</dt><dd>{{ value(data.guardian?.father_name_bangla) }}</dd></div>
          <div><dt>Father’s name (English)</dt><dd>{{ value(data.guardian?.father_name_english) }}</dd></div>
          <div><dt>Mother’s name (Bangla)</dt><dd>{{ value(data.guardian?.mother_name_bangla) }}</dd></div>
          <div><dt>Mother’s name (English)</dt><dd>{{ value(data.guardian?.mother_name_english) }}</dd></div>
          <div><dt>Current guardian</dt><dd>{{ value(data.guardian?.guardian_name) }}</dd></div>
          <div><dt>Relationship to student</dt><dd>{{ value(data.guardian?.relation) }}</dd></div>
          <div><dt>Guardian phone</dt><dd>{{ value(data.guardian?.guardian_phone) }}</dd></div>
        </dl>
      </section>

      <section class="detail-section">
        <div class="detail-section-heading"><span class="detail-section-index">06</span><div><h2>Parent professions</h2><p>Occupation and office contact information</p></div></div>
        <dl class="detail-fields">
          <div><dt>Father’s profession</dt><dd>{{ value(data.guardian?.father_profession) }}</dd></div>
          <div><dt>Father’s office address</dt><dd>{{ value(data.guardian?.father_office_address) }}</dd></div>
          <div><dt>Father’s phone</dt><dd>{{ value(data.guardian?.father_phone) }}</dd></div>
          <div><dt>Mother’s profession</dt><dd>{{ value(data.guardian?.mother_profession) }}</dd></div>
          <div><dt>Mother’s office address</dt><dd>{{ value(data.guardian?.mother_office_address) }}</dd></div>
          <div><dt>Mother’s phone</dt><dd>{{ value(data.guardian?.mother_phone) }}</dd></div>
          <div><dt>Signature date</dt><dd>{{ dateValue(data.guardian?.signature_date) }}</dd></div>
        </dl>
      </section>
    </template>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '../../services/api'
import { mediaUrl } from '../../services/media'
import { useSchoolSettings, loadSchoolSettings } from '../../services/schoolSettings'

const route = useRoute()
const data = ref(null)
const loading = ref(true)
const loadError = ref('')
const photoVisible = ref(false)
const { sectionEnabled } = useSchoolSettings()

function value(input) {
  return input === null || input === undefined || String(input).trim() === '' ? 'Not provided' : input
}

function dateValue(input) {
  return input ? String(input).slice(0, 10) : 'Not provided'
}

function initials(name) {
  return String(name || 'S').trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase()
}

onMounted(async () => {
  try {
    await loadSchoolSettings().catch(() => false)
    const response = await api.get('/students/' + route.params.id)
    data.value = response.data
    photoVisible.value = Boolean(response.data.photo)
  } catch (error) {
    loadError.value = error.response?.data?.message || 'Student information could not be loaded. Please try again.'
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.student-detail-page { width: 100%; margin: 0; padding-bottom: 32px; }
.detail-page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 22px; margin: 0 0 22px; }
.detail-eyebrow { margin: 0 0 7px; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.detail-page-heading h1 { margin: 0; color: var(--ink-strong); font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.detail-intro { margin: 7px 0 0; color: var(--muted); font-size:.875rem; }
.detail-heading-actions { display: flex; align-items: center; gap: 9px; }
.detail-secondary-action, .detail-primary-action { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; padding: 10px 15px; border: 1px solid var(--line); border-radius: 11px; background: #fff; color: #405654; font-size:.875rem; font-weight: 650; text-decoration: none; white-space: nowrap; }
.detail-secondary-action:hover { background: #f1f6f3; color: var(--green-deep); }
.detail-primary-action { border-color: var(--green); background: var(--green); color: #fff; }
.detail-primary-action:hover { background: var(--green-deep); color: #fff; }
.detail-profile-card { display: flex; align-items: center; gap: 18px; margin-bottom: 15px; padding: 22px 24px; border: 1px solid #d5e3dc; border-radius: 19px; background: linear-gradient(110deg, #e7f0e9, #f7f8f4); }
.detail-avatar { display: grid; width: 72px; height: 72px; flex: 0 0 72px; overflow: hidden; place-items: center; border: 3px solid rgba(255,255,255,.9); border-radius: 21px; background: #d5e6db; color: var(--green-deep); font-size: 1.25rem; font-weight: 800; box-shadow: 0 4px 14px rgba(25, 71, 58, .1); }
.detail-avatar img { width: 100%; height: 100%; object-fit: cover; }
.detail-profile-copy { min-width: 0; flex: 1; }
.detail-profile-kicker { margin: 0 0 4px; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
.detail-profile-copy h2 { margin: 0; color: var(--ink-strong); font-size: clamp(1.25rem, 2.5vw, 1.65rem); letter-spacing: -.04em; }
.detail-bangla-name { margin: 3px 0 0; color: #58706a; font-size:.875rem; }
.detail-profile-meta { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 10px; }
.detail-profile-meta span { padding: 5px 9px; border: 1px solid #d7e3dc; border-radius: 999px; background: rgba(255,255,255,.7); color: #536a64; font-size:.875rem; font-weight: 650; }
.detail-status { align-self: flex-start; padding: 6px 10px; border: 1px solid #d8e8df; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 800; text-transform: capitalize; }
.detail-status-inactive { border-color: #f0d8d8; background: #fff3f2; color: #a33b35; }
.detail-section { min-width: 0; margin-top: 15px; padding: 23px 25px 25px; border: 1px solid var(--line); border-radius: 19px; background: #fff; box-shadow: var(--shadow-sm); }
.detail-section-heading { display: flex; align-items: center; gap: 14px; margin: 0 0 18px; padding-bottom: 16px; border-bottom: 1px solid #edf1ef; }
.detail-section-index { display: grid; width: 39px; height: 39px; flex: 0 0 39px; place-items: center; border: 1px solid #d8e8df; border-radius: 12px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 800; }
.detail-section-heading h2 { margin: 0; color: var(--ink-strong); font-size: 1rem; font-weight: 750; letter-spacing: -.02em; }
.detail-section-heading p { margin: 4px 0 0; color: var(--muted); font-size:.875rem; }
.detail-fields { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px 14px; margin: 0; }
.detail-fields-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.detail-fields > div { min-width: 0; padding: 12px 13px; border: 1px solid #edf1ef; border-radius: 11px; background: #fbfcfb; }
.detail-fields dt { margin: 0 0 6px; color: #738480; font-size:.875rem; font-weight: 700; letter-spacing: .025em; }
.detail-fields dd { margin: 0; overflow-wrap: anywhere; color: var(--ink-strong); font-size:.875rem; font-weight: 600; }
.detail-state { padding: 23px; border: 1px solid var(--line); border-radius: 16px; background: #fff; color: var(--muted); }
.detail-state h2 { margin: 0 0 6px; color: var(--ink-strong); font-size: 1.125rem; }
.detail-state p { margin: 0 0 16px; }
.detail-state-error { border-color: #f0d8d8; background: #fffaf9; color: #a33b35; }
@media (max-width: 900px) { .detail-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) {
  .detail-page-heading { align-items: flex-start; flex-direction: column; gap: 14px; }
  .detail-profile-card { align-items: flex-start; flex-wrap: wrap; padding: 18px 16px; }
  .detail-avatar { width: 58px; height: 58px; flex-basis: 58px; border-radius: 17px; }
  .detail-status { margin-left: 76px; margin-top: -5px; }
  .detail-section { padding: 18px 16px 20px; border-radius: 16px; }
  .detail-section-heading { gap: 11px; margin-bottom: 15px; }
  .detail-fields, .detail-fields-two { grid-template-columns: minmax(0, 1fr); }
}
</style>
<style>
html body :is(.register-section-index, .detail-section-index, .edit-section-index) { border-radius: 10px; background: linear-gradient(135deg, #e3edff, #eee8ff) !important; color: #5b3fd0 !important; }
html body .detail-profile-card { border: 1px solid #e3ebfa; background: radial-gradient(420px 180px at 100% 0%, #ffe9d6, transparent 70%), linear-gradient(120deg, #eaf1ff, #f3ecff 60%, #fff1f6); }
html body .detail-avatar { background: #fff; color: #5b3fd0; box-shadow: 0 8px 18px -10px #5b3fd0; }
</style>
