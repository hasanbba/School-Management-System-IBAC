<template>
  <main class="teacher-detail-page">
    <header class="teacher-detail-heading">
      <div>
        <p class="teacher-detail-eyebrow">Faculty records</p>
        <h1>Teacher profile</h1>
        <p class="teacher-detail-intro">Professional and contact information for this teacher.</p>
      </div>
      <div class="teacher-detail-actions">
        <RouterLink to="/admin/teachers" class="teacher-detail-secondary">All teachers</RouterLink>
        <RouterLink v-if="data" :to="`/admin/teachers/edit/${data.id}`" class="teacher-detail-primary">Edit profile</RouterLink>
      </div>
    </header>

    <div v-if="loading" class="teacher-detail-state" role="status">Loading teacher profile...</div>
    <div v-else-if="loadError" class="teacher-detail-state teacher-detail-state-error" role="alert">
      <h2>Teacher profile unavailable</h2>
      <p>{{ loadError }}</p>
      <RouterLink to="/admin/teachers" class="teacher-detail-secondary">Back to all teachers</RouterLink>
    </div>

    <template v-else-if="data">
      <section class="teacher-profile-card">
        <div class="teacher-avatar" aria-hidden="true">
          <img v-if="photoVisible" :src="mediaUrl(data.photo)" :alt="`${data.name} photo`" @error="photoVisible = false">
          <span v-else>{{ initials(data.name) }}</span>
        </div>
        <div class="teacher-profile-copy">
          <p class="teacher-profile-kicker">Teacher record · {{ data.id }}</p>
          <h2>{{ display(data.name) }}</h2>
          <div class="teacher-profile-meta">
            <span v-if="data.designation">{{ data.designation }}</span>
            <span v-if="data.email">{{ data.email }}</span>
            <span v-if="data.phone">{{ data.phone }}</span>
          </div>
        </div>
        <span class="teacher-status" :class="`teacher-status-${String(data.status || 'unknown').toLowerCase()}`">{{ display(data.status) }}</span>
      </section>

      <section class="teacher-detail-section">
        <div class="teacher-section-heading"><span class="teacher-section-index">01</span><div><h2>Professional information</h2><p>Role, qualifications and employment details</p></div></div>
        <dl class="teacher-fields">
          <div><dt>Designation</dt><dd>{{ display(data.designation) }}</dd></div>
          <div><dt>Qualification</dt><dd>{{ display(data.qualification) }}</dd></div>
          <div><dt>NID</dt><dd>{{ display(data.nid) }}</dd></div>
          <div><dt>Joining date</dt><dd>{{ dateValue(data.joining_date) }}</dd></div>
          <div><dt>Salary</dt><dd>{{ display(data.salary) }}</dd></div>
          <div><dt>Status</dt><dd><span class="teacher-status teacher-status-inline" :class="`teacher-status-${String(data.status || 'unknown').toLowerCase()}`">{{ display(data.status) }}</span></dd></div>
        </dl>
      </section>

      <section class="teacher-detail-section">
        <div class="teacher-section-heading"><span class="teacher-section-index">02</span><div><h2>Contact information</h2><p>How to reach this teacher</p></div></div>
        <dl class="teacher-fields teacher-fields-two">
          <div><dt>Email address</dt><dd>{{ display(data.email) }}</dd></div>
          <div><dt>Phone number</dt><dd>{{ display(data.phone) }}</dd></div>
          <div class="teacher-field-wide"><dt>Address</dt><dd>{{ display(data.address) }}</dd></div>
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

const route = useRoute()
const data = ref(null)
const loading = ref(true)
const loadError = ref('')
const photoVisible = ref(false)

function display(input) {
  return input === null || input === undefined || String(input).trim() === '' ? 'Not provided' : input
}

function dateValue(input) {
  return input ? String(input).slice(0, 10) : 'Not provided'
}

function initials(name) {
  return String(name || 'T').trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase()
}

onMounted(async () => {
  try {
    const response = await api.get('/teachers/' + route.params.id)
    data.value = response.data
    photoVisible.value = Boolean(response.data.photo)
  } catch (error) {
    loadError.value = error.response?.data?.message || 'Teacher information could not be loaded. Please try again.'
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.teacher-detail-page { width: 100%; margin: 0; padding-bottom: 32px; }
.teacher-detail-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 22px; margin: 0 0 22px; }
.teacher-detail-eyebrow { margin: 0 0 7px; color: var(--green); font-size: .75rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.teacher-detail-heading h1 { margin: 0; color: var(--ink-strong); font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.teacher-detail-intro { margin: 7px 0 0; color: var(--muted); font-size: .875rem; }
.teacher-detail-actions { display: flex; align-items: center; gap: 9px; }
.teacher-detail-secondary, .teacher-detail-primary { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; padding: 10px 15px; border: 1px solid var(--line); border-radius: 11px; background: #fff; color: #405654; font-size: .875rem; font-weight: 650; text-decoration: none; white-space: nowrap; }
.teacher-detail-secondary:hover { background: #f1f6f3; color: var(--green-deep); }
.teacher-detail-primary { border-color: var(--green); background: var(--green); color: #fff; }
.teacher-detail-primary:hover { background: var(--green-deep); color: #fff; }
.teacher-profile-card { display: flex; align-items: center; gap: 18px; margin-bottom: 15px; padding: 22px 24px; border: 1px solid #d5e3dc; border-radius: 19px; background: linear-gradient(110deg, #e7f0e9, #f7f8f4); }
.teacher-avatar { display: grid; width: 72px; height: 72px; flex: 0 0 72px; overflow: hidden; place-items: center; border: 3px solid rgba(255,255,255,.9); border-radius: 21px; background: #d5e6db; color: var(--green-deep); font-size: 1.25rem; font-weight: 800; box-shadow: 0 4px 14px rgba(25,71,58,.1); }
.teacher-avatar img { width: 100%; height: 100%; object-fit: cover; }
.teacher-profile-copy { min-width: 0; flex: 1; }
.teacher-profile-kicker { margin: 0 0 4px; color: var(--green); font-size: .75rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
.teacher-profile-copy h2 { margin: 0; color: var(--ink-strong); font-size: clamp(1.25rem, 2.5vw, 1.65rem); letter-spacing: -.04em; }
.teacher-profile-meta { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 10px; }
.teacher-profile-meta span { padding: 5px 9px; border: 1px solid #d7e3dc; border-radius: 999px; background: rgba(255,255,255,.7); color: #536a64; font-size: .75rem; font-weight: 650; }
.teacher-status { align-self: flex-start; padding: 6px 10px; border: 1px solid #d8e8df; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size: .75rem; font-weight: 800; text-transform: capitalize; }
.teacher-status-inactive { border-color: #f0d8d8; background: #fff3f2; color: #a33b35; }
.teacher-detail-section { min-width: 0; margin-top: 15px; padding: 23px 25px 25px; border: 1px solid var(--line); border-radius: 19px; background: #fff; box-shadow: var(--shadow-sm); }
.teacher-section-heading { display: flex; align-items: center; gap: 14px; margin: 0 0 18px; padding-bottom: 16px; border-bottom: 1px solid #edf1ef; }
.teacher-section-index { display: grid; width: 39px; height: 39px; flex: 0 0 39px; place-items: center; border: 1px solid #d8e8df; border-radius: 12px; background: var(--green-pale); color: var(--green-deep); font-size: .75rem; font-weight: 800; letter-spacing: .03em; }
.teacher-section-heading h2 { margin: 0; color: var(--ink-strong); font-size: 1rem; font-weight: 750; letter-spacing: -.02em; }
.teacher-section-heading p { margin: 4px 0 0; color: var(--muted); font-size: .8125rem; }
.teacher-fields { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px 14px; margin: 0; }
.teacher-fields-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.teacher-fields > div { min-width: 0; padding: 12px 13px; border: 1px solid #edf1ef; border-radius: 11px; background: #fbfcfb; }
.teacher-fields dt { margin: 0 0 6px; color: #738480; font-size: .75rem; font-weight: 700; letter-spacing: .025em; }
.teacher-fields dd { margin: 0; overflow-wrap: anywhere; color: var(--ink-strong); font-size: .875rem; font-weight: 600; }
.teacher-field-wide { grid-column: 1 / -1; }
.teacher-status-inline { text-transform: capitalize; }
.teacher-detail-state { padding: 23px; border: 1px solid var(--line); border-radius: 16px; background: #fff; color: var(--muted); }
.teacher-detail-state h2 { margin: 0 0 6px; color: var(--ink-strong); font-size: 1.125rem; }
.teacher-detail-state p { margin: 0 0 16px; }
.teacher-detail-state-error { border-color: #f0d8d8; background: #fffaf9; color: #a33b35; }
@media (max-width: 900px) { .teacher-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 600px) {
  .teacher-detail-heading { align-items: flex-start; flex-direction: column; gap: 14px; }
  .teacher-profile-card { align-items: flex-start; flex-wrap: wrap; padding: 18px 16px; }
  .teacher-avatar { width: 58px; height: 58px; flex-basis: 58px; border-radius: 17px; }
  .teacher-status { margin-left: 76px; margin-top: -5px; }
  .teacher-detail-section { padding: 18px 16px 20px; border-radius: 16px; }
  .teacher-section-heading { gap: 11px; margin-bottom: 15px; }
  .teacher-fields, .teacher-fields-two { grid-template-columns: minmax(0, 1fr); }
  .teacher-field-wide { grid-column: auto; }
}
</style>
