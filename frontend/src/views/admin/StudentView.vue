<template>
  <main class="student-detail-page">
    <header class="sheet-toolbar">
      <div>
        <p class="sheet-eyebrow">Student records</p>
        <h1>Admission form</h1>
      </div>
      <div class="sheet-actions">
        <RouterLink to="/admin/students/all" class="sheet-btn">All students</RouterLink>
        <RouterLink v-if="data" :to="`/admin/students/edit/${data.id}`" class="sheet-btn">Edit</RouterLink>
        <button v-if="data" type="button" class="sheet-btn primary" @click="printForm"><Printer :size="16" /> Print A4</button>
      </div>
    </header>

    <div v-if="loading" class="sheet-state" role="status">Loading student profile…</div>
    <div v-else-if="loadError" class="sheet-state sheet-state-error" role="alert">
      <h2>Student profile unavailable</h2>
      <p>{{ loadError }}</p>
      <RouterLink to="/admin/students/all" class="sheet-btn">Back to all students</RouterLink>
    </div>

    <article v-else-if="data" ref="sheet" class="admission-sheet">
      <div ref="fit" class="sheet-fit">
      <div class="sheet-letterhead">
        <SchoolLogo class="sheet-logo" :size="83" />
        <div class="sheet-school">
          <h2>{{ school.school_name || 'School name' }}</h2>
          <p v-if="school.tagline" class="sheet-tagline">{{ school.tagline }}</p>
          <p v-if="school.address" class="sheet-contact">{{ school.address }}</p>
          <p v-if="contactLine" class="sheet-contact">{{ contactLine }}</p>
        </div>
        <div class="sheet-photo">
          <img v-if="photoVisible" :src="mediaUrl(data.photo)" :alt="`${data.name} photo`" @error="photoVisible = false">
          <span v-else>Passport size<br>photo</span>
        </div>
      </div>

      <div class="sheet-title">
        <span>Admission form</span>
      </div>

      <div class="sheet-meta">
        <div><b>Student ID</b><span>{{ value(data.student_id) }}</span></div>
        <div><b>Session</b><span>{{ value(yearName) }}</span></div>
        <div><b>Class</b><span>{{ value(data.school_class?.name) }}</span></div>
        <div v-if="sectionEnabled"><b>Section</b><span>{{ value(data.section?.name) }}</span></div>
        <div><b>Roll</b><span>{{ value(data.roll_no) }}</span></div>
        <div><b>Admission date</b><span>{{ dateValue(data.admission_date) }}</span></div>
      </div>

      <section class="sheet-block">
        <h3>1. Student information</h3>
        <dl class="sheet-grid">
          <div class="wide"><dt>Name (English)</dt><dd>{{ value(data.name) }}</dd></div>
          <div class="wide"><dt>Name (Bangla)</dt><dd>{{ value(data.name_bangla) }}</dd></div>
          <div><dt>Gender</dt><dd>{{ value(data.gender) }}</dd></div>
          <div><dt>Date of birth</dt><dd>{{ dateValue(data.date_of_birth) }}</dd></div>
          <div><dt>Birth registration no.</dt><dd>{{ value(data.birth_certificate_no) }}</dd></div>
          <div><dt>Blood group</dt><dd>{{ value(data.blood_group) }}</dd></div>
          <div><dt>Religion</dt><dd>{{ value(data.religion) }}</dd></div>
          <div><dt>Status</dt><dd class="cap">{{ value(data.status) }}</dd></div>
        </dl>
      </section>

      <section class="sheet-block">
        <h3>2. Address</h3>
        <div class="sheet-two">
          <dl class="sheet-grid one">
            <div class="sub"><dt>Permanent address</dt></div>
            <div><dt>Village</dt><dd>{{ value(data.permanent_village) }}</dd></div>
            <div><dt>Post office</dt><dd>{{ value(data.permanent_post_office) }}</dd></div>
            <div><dt>Thana / Upazila</dt><dd>{{ value(data.permanent_thana) }}</dd></div>
            <div><dt>District</dt><dd>{{ value(data.permanent_district) }}</dd></div>
          </dl>
          <dl class="sheet-grid one">
            <div class="sub"><dt>Current address</dt></div>
            <div><dt>House / Road</dt><dd>{{ houseRoad }}</dd></div>
            <div><dt>Ward</dt><dd>{{ value(data.current_ward) }}</dd></div>
            <div><dt>Thana</dt><dd>{{ value(data.current_thana) }}</dd></div>
            <div><dt>District</dt><dd>{{ value(data.current_district) }}</dd></div>
          </dl>
        </div>
      </section>

      <section class="sheet-block">
        <h3>3. Previous school</h3>
        <dl class="sheet-grid">
          <div class="wide"><dt>School name and address</dt><dd>{{ value(data.previous_school) }}</dd></div>
          <div class="wide"><dt>Previous class</dt><dd>{{ value(data.previous_class) }}</dd></div>
        </dl>
      </section>

      <section class="sheet-block">
        <h3>4. Parents and guardian</h3>
        <dl class="sheet-grid">
          <div class="wide"><dt>Father’s name</dt><dd>{{ pair(data.guardian?.father_name_english, data.guardian?.father_name_bangla) }}</dd></div>
          <div class="wide"><dt>Mother’s name</dt><dd>{{ pair(data.guardian?.mother_name_english, data.guardian?.mother_name_bangla) }}</dd></div>
          <div><dt>Father’s profession</dt><dd>{{ value(data.guardian?.father_profession) }}</dd></div>
          <div><dt>Father’s phone</dt><dd>{{ value(data.guardian?.father_phone) }}</dd></div>
          <div><dt>Father’s office address</dt><dd>{{ value(data.guardian?.father_office_address) }}</dd></div>
          <div><dt>Mother’s profession</dt><dd>{{ value(data.guardian?.mother_profession) }}</dd></div>
          <div><dt>Mother’s phone</dt><dd>{{ value(data.guardian?.mother_phone) }}</dd></div>
          <div><dt>Mother’s office address</dt><dd>{{ value(data.guardian?.mother_office_address) }}</dd></div>
          <div><dt>Current guardian</dt><dd>{{ value(data.guardian?.guardian_name) }}</dd></div>
          <div><dt>Relationship</dt><dd>{{ value(data.guardian?.relation) }}</dd></div>
          <div><dt>Guardian phone</dt><dd>{{ value(data.guardian?.guardian_phone) }}</dd></div>
        </dl>
      </section>

      <section class="sheet-declaration">
        <p><b>Declaration:</b> I declare that the information given above is true and correct. I agree to follow the rules and regulations of the school.</p>
        <p v-if="data.guardian?.signature_date" class="sheet-signed">Date: {{ dateValue(data.guardian.signature_date) }}</p>
      </section>

      <div class="sheet-signatures">
        <div><i></i><span>Parent / Guardian</span></div>
        <div><i></i><span>Class teacher</span></div>
        <div><i></i><span>{{ school.principal_designation || 'Principal' }}<template v-if="school.principal_name"><br><small>{{ school.principal_name }}</small></template></span></div>
      </div>

      <footer class="sheet-footer">
        <span>{{ school.footer_text || school.school_name }}</span>
        <span>Printed on {{ printedOn }}</span>
      </footer>
      </div>
    </article>
  </main>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { Printer } from '@lucide/vue'
import api from '../../services/api'
import { mediaUrl } from '../../services/media'
import SchoolLogo from '../../components/SchoolLogo.vue'
import { useSchoolSettings, loadSchoolSettings } from '../../services/schoolSettings'

const route = useRoute()
const data = ref(null)
const years = ref([])
const loading = ref(true)
const loadError = ref('')
const photoVisible = ref(false)
const { sectionEnabled, school } = useSchoolSettings()

const printedOn = new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
const yearName = computed(() => years.value.find(year => String(year.id) === String(data.value?.academic_year_id))?.name || '')
const contactLine = computed(() => [school.value.phone && `Phone: ${school.value.phone}`, school.value.email && `Email: ${school.value.email}`, school.value.website_url].filter(Boolean).join('  |  '))
const houseRoad = computed(() => [data.value?.current_house, data.value?.current_road].filter(Boolean).join(', ') || 'Not provided')

function value(input) {
  return input === null || input === undefined || String(input).trim() === '' ? '—' : input
}

function dateValue(input) {
  if (!input) return '—'
  const date = new Date(String(input).slice(0, 10) + 'T00:00:00')
  return Number.isNaN(date.getTime()) ? String(input).slice(0, 10) : date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
}

function pair(english, bangla) {
  return [english, bangla].filter(Boolean).join(' / ') || '—'
}

const sheet = ref(null)
const fit = ref(null)

/** Scales the form so the whole sheet always lands on one A4 page, keeping the on-screen design. */
function fitToPage() {
  if (!sheet.value || !fit.value) return
  sheet.value.style.removeProperty('--fit')
  const pageHeight = 297 * 96 / 25.4
  const pad = (14 + 10) * 96 / 25.4 + 6
  const content = fit.value.offsetHeight
  const narrow = sheet.value.clientWidth < 740
  const ratio = narrow ? 0.8 : (pageHeight - pad - 4) / content
  sheet.value.style.setProperty('--fit', String(Math.min(1, Math.max(0.55, ratio))))
}

async function printForm() {
  await nextTick()
  fitToPage()
  window.print()
}

onBeforeUnmount(() => window.removeEventListener('beforeprint', fitToPage))

onMounted(async () => {
  try {
    await loadSchoolSettings().catch(() => false)
    const [response, options] = await Promise.all([
      api.get('/students/' + route.params.id),
      api.get('/students/filter-options').catch(() => ({ data: {} })),
    ])
    data.value = response.data
    years.value = options.data.years || []
    photoVisible.value = Boolean(response.data.photo)
    window.addEventListener('beforeprint', fitToPage)
  } catch (error) {
    loadError.value = error.response?.data?.message || 'Student information could not be loaded. Please try again.'
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.student-detail-page { width: 100%; margin: 0; padding-bottom: 32px; }
.sheet-toolbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; margin: 0 0 18px; }
.sheet-eyebrow { margin: 0 0 6px; color: var(--green); font-size: .875rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.sheet-toolbar h1 { margin: 0; color: var(--ink-strong); }
.sheet-actions { display: flex; gap: 9px; }
.sheet-btn { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; gap: 7px; padding: 0 16px; border: 1px solid var(--line); border-radius: var(--ctl-radius, 8px); background: #fff; color: var(--ink-strong); font-size: .875rem; font-weight: 700; text-decoration: none; cursor: pointer; }
.sheet-btn:hover { border-color: var(--green); color: var(--green); }
.sheet-btn.primary { border-color: var(--green); background: var(--green); color: #fff !important; }
.sheet-state { padding: 23px; border: 1px solid var(--line); border-radius: 16px; background: #fff; color: var(--muted); }
.sheet-state-error { color: #a33b35; }

.admission-sheet { width: 210mm; max-width: 100%; min-height: 297mm; margin: 0 auto; padding: 14mm 14mm 10mm; border: 1px solid var(--line); border-top: 6px solid var(--green); background: #fff; box-shadow: 0 18px 50px -22px rgba(15, 30, 60, .28); color: #111; font-size: 13px; line-height: 1.35; box-sizing: border-box; }
.sheet-letterhead { display: grid; grid-template-columns: 22mm 1fr 30mm; align-items: center; gap: 6mm; padding-bottom: 3mm; border-bottom: 2px solid #111; }
.sheet-logo { width: 22mm; height: 22mm; }
.sheet-school { text-align: center; }
.sheet-school h2 { margin: 0; color: #000 !important; font-size: 24px !important; font-weight: 800; letter-spacing: .01em; text-transform: uppercase; line-height: 1.15; }
.sheet-tagline { margin: 2px 0 0; color: var(--green); font-size: 13px; font-weight: 700; }
.sheet-contact { margin: 2px 0 0; color: #333; font-size: 12px; }
.sheet-photo { display: grid; width: 30mm; height: 38.5mm; place-items: center; overflow: hidden; border: 1px solid #111; color: #666; font-size: 11px; text-align: center; }
.sheet-photo img { width: 100%; height: 100%; object-fit: cover; }
.sheet-title { display: flex; justify-content: center; margin: 4mm 0 3mm; }
.sheet-title span { padding: 1.5mm 10mm; border: 1.5px solid #111; border-radius: 2mm; font-size: 15px; font-weight: 800; letter-spacing: .2em; text-transform: uppercase; }
.sheet-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(32mm, 1fr)); margin-bottom: 4mm; border: 1px solid #111; }
.sheet-meta > div { display: grid; gap: 1px; padding: 1.6mm 2.4mm; border-right: 1px solid #111; }
.sheet-meta > div:last-child { border-right: 0; }
.sheet-meta b { color: #444; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
.sheet-meta span { font-size: 13px; font-weight: 700; }
.sheet-block { margin-top: 3mm; break-inside: avoid; }
.sheet-block h3 { margin: 0 0 1.5mm; padding: 1mm 2.4mm; background: #eceff3; border-left: 3px solid var(--green); color: #000 !important; font-size: 13px !important; font-weight: 800 !important; letter-spacing: .04em; text-transform: uppercase; }
.sheet-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); margin: 0; border-top: 1px solid #9aa3ae; border-left: 1px solid #9aa3ae; }
.sheet-grid > div { display: grid; grid-template-columns: 42% 1fr; gap: 2mm; min-width: 0; padding: 1mm 2.4mm; border-right: 1px solid #9aa3ae; border-bottom: 1px solid #9aa3ae; }
.sheet-grid > div.wide { grid-column: 1 / -1; }
.sheet-grid.one { grid-template-columns: 1fr; }
.sheet-grid > div.sub { display: block; background: #f6f7f9; }
.sheet-grid dt { color: #444; font-size: 12px; font-weight: 700; }
.sheet-grid > div.sub dt { color: #000; font-weight: 800; }
.sheet-grid dd { margin: 0; overflow-wrap: anywhere; color: #000; font-size: 13px; font-weight: 600; }
.sheet-grid dd.cap { text-transform: capitalize; }
.sheet-two { display: grid; grid-template-columns: 1fr 1fr; gap: 3mm; }
.sheet-declaration { margin-top: 5mm; padding: 2.5mm 3mm; border: 1px dashed #666; font-size: 12px; break-inside: avoid; }
.sheet-declaration p { margin: 0; }
.sheet-signed { margin-top: 1.5mm !important; font-weight: 700; }
.sheet-signatures { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12mm; margin-top: 12mm; break-inside: avoid; }
.sheet-signatures > div { text-align: center; }
.sheet-signatures i { display: block; border-top: 1px solid #111; }
.sheet-signatures span { display: block; margin-top: 1.5mm; font-size: 12px; font-weight: 700; }
.sheet-signatures small { font-weight: 500; }
.sheet-footer { display: flex; justify-content: space-between; gap: 8mm; margin-top: 5mm; padding-top: 2mm; border-top: 1px solid #9aa3ae; color: #555; font-size: 11px; }
@media screen and (max-width: 800px) {
  .sheet-toolbar { align-items: flex-start; flex-direction: column; }
  .admission-sheet { padding: 8mm 5mm; }
  .sheet-letterhead { grid-template-columns: 16mm 1fr; }
  .sheet-photo { grid-column: 1 / -1; justify-self: center; }
  .sheet-two { grid-template-columns: 1fr; }
  .sheet-grid { grid-template-columns: 1fr; }
}

@media print {
  @page { size: A4 portrait; margin: 0; }
  :global(html), :global(body) { background: #fff !important; }
  :global(body *) { visibility: hidden !important; }
  .admission-sheet, .admission-sheet * { visibility: visible !important; }
  .admission-sheet { position: absolute; top: 0; left: 0; width: 210mm; height: 297mm; min-height: 0; margin: 0; overflow: hidden; border: 0; border-top: 6px solid var(--green); box-shadow: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .sheet-fit { zoom: var(--fit, 1); }
  .sheet-toolbar { display: none !important; }
}
</style>

<style>
@media print { .admission-sheet .school-logo, .admission-sheet .school-logo * { visibility: visible !important; } }
</style>
