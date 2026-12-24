<template>
  <main class="attendance-page">
    <header class="attendance-heading">
      <div>
        <p class="attendance-eyebrow">Daily records</p>
        <h1>Student attendance</h1>
        <p class="attendance-intro">Select a date and class, then record each student's attendance.</p>
      </div>
      <div class="attendance-date-badge"><CalendarDays :size="16" /><span>{{ displayDate }}</span></div>
    </header>

    <section v-if="!inTrash" class="attendance-filter-card" aria-label="Attendance date and class">
      <label class="attendance-filter"><span>Attendance date</span><span class="attendance-input-wrap"><SmartDate v-model="date" aria-label="Attendance date" /></span></label>
      <label class="attendance-filter"><span>Class</span><SmartSelect v-model="cls" :options="classes" value-key="id" label-key="name" empty-label="All classes" aria-label="Select class" compact /></label>
      <button class="attendance-load-button" type="button" :disabled="loading || classesLoading" @click="openRegister"><Search :size="16" />{{ loading ? 'Loading...' : 'Load students' }}</button>
    </section>

    <nav class="attendance-tabs" aria-label="Attendance views">
      <button type="button" :class="{ selected: !inTrash }" :aria-pressed="!inTrash" @click="openRegister"><ClipboardCheck :size="15" />Daily register</button>
      <button type="button" :class="{ selected: inTrash }" :aria-pressed="inTrash" :disabled="!softDeleteReady || loading" @click="openTrash"><Trash2 :size="15" />Trash <span v-if="trashedRecords.length" class="attendance-trash-count">{{ trashedRecords.length }}</span></button>
    </nav>

    <p v-if="message" class="attendance-message" :class="{ 'attendance-message-error': messageError }" role="status">{{ message }}</p>
    <p v-if="loaded && !softDeleteReady && !inTrash" class="attendance-message attendance-message-warning" role="status">Soft delete is not installed yet. Deletion and Trash will be enabled after the database migration.</p>

    <section v-if="loaded && !inTrash" class="attendance-summary" aria-label="Attendance summary">
      <article class="attendance-stat"><span class="attendance-stat-icon"><UsersRound :size="17" /></span><span><b>{{ students.length }}</b><small>Students</small></span></article>
      <article class="attendance-stat"><span class="attendance-stat-icon stat-present"><Check :size="17" /></span><span><b>{{ statusCount('present') }}</b><small>Present</small></span></article>
      <article class="attendance-stat"><span class="attendance-stat-icon stat-absent"><X :size="17" /></span><span><b>{{ statusCount('absent') }}</b><small>Absent</small></span></article>
      <article class="attendance-stat"><span class="attendance-stat-icon stat-late"><Clock3 :size="17" /></span><span><b>{{ statusCount('late') }}</b><small>Late</small></span></article>
    </section>

    <section v-if="loaded && !inTrash" class="attendance-record-card">
      <div class="attendance-record-heading">
        <div><p class="attendance-eyebrow">Class register</p><h2>{{ cls ? (classes.find(item => String(item.id) === String(cls))?.name || 'Selected class') : 'All classes' }}</h2><p>{{ filteredStudents.length }} {{ filteredStudents.length === 1 ? 'student' : 'students' }} in this view</p></div>
        <div class="attendance-heading-tools">
          <label class="attendance-search"><Search :size="15" /><input v-model="search" type="search" placeholder="Search name, ID or roll" aria-label="Search students"></label>
          <details class="attendance-bulk-menu"><summary><ListChecks :size="15" /> Mark all</summary><div class="attendance-bulk-options"><button type="button" @click="markAll('present')"><Check :size="14" /> Present</button><button type="button" @click="markAll('absent')"><X :size="14" /> Absent</button><button type="button" @click="markAll('late')"><Clock3 :size="14" /> Late</button></div></details>
          <button class="attendance-save-button" type="button" :disabled="saving || loading || !students.length" @click="saveAll"><Save :size="15" />{{ saving ? `Saving ${saveProgress}/${students.length}` : 'Save attendance' }}</button>
        </div>
      </div>

      <div v-if="filteredStudents.length" class="attendance-table-scroll">
        <table class="attendance-table">
          <thead><tr><th class="attendance-number-col">No.</th><th>Student</th><th>Student ID</th><th>{{ sectionEnabled ? 'Class / section' : 'Class' }}</th><th>Roll</th><th class="attendance-status-head">Attendance status</th><th class="attendance-action-head">Actions</th></tr></thead>
          <tbody>
            <tr v-for="(student,index) in filteredStudents" :key="student.id">
              <td class="attendance-number-col">{{ index + 1 }}</td>
              <td><div class="attendance-student-cell"><span class="attendance-avatar">{{ initials(student.name) }}</span><span><b>{{ student.name }}</b><small>{{ student.name_bangla || student.gender || 'Student' }}</small></span></div></td>
              <td><span class="attendance-student-id">{{ student.student_id || '—' }}</span></td>
              <td><span class="attendance-class-name">{{ student.school_class?.name || findClass(student.class_id) }}</span><small v-if="sectionEnabled" class="attendance-section-name">{{ student.section?.name || (student.section_id ? `Section ${student.section_id}` : '—') }}</small></td>
              <td>{{ student.roll_no || '—' }}</td>
              <td class="attendance-status-cell"><div class="attendance-status-options" role="group" :aria-label="`Attendance status for ${student.name}`"><button v-for="option in statuses" :key="option.value" type="button" :class="[`status-${option.value}`, { selected: status[student.id] === option.value }]" :aria-pressed="status[student.id] === option.value" @click="status[student.id] = option.value"><component :is="option.icon" :size="13" />{{ option.label }}</button></div></td>
              <td class="attendance-action-cell"><button v-if="attendanceRecordIds[student.id]" class="attendance-delete-button" type="button" :disabled="!softDeleteReady || deletingId === attendanceRecordIds[student.id]" :aria-label="`Move ${student.name} attendance to Trash`" title="Move attendance to Trash" @click="deleteAttendance(student)"><Trash2 :size="15" /></button><span v-else class="attendance-unsaved-label">Not saved</span></td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="attendance-empty"><span class="attendance-empty-icon"><SearchX :size="21" /></span><h3>{{ students.length ? 'No matching students' : 'No students found' }}</h3><p>{{ students.length ? 'Try a different name, student ID or roll number.' : 'There are no students for this class. Check the class selection and try again.' }}</p></div>

      <footer v-if="students.length" class="attendance-table-footer"><span><span class="attendance-live-dot"></span> Changes are ready to save</span><span>{{ statusCount('present') }} present · {{ statusCount('absent') }} absent · {{ statusCount('late') }} late</span></footer>
    </section>

    <section v-if="inTrash && !loading" class="attendance-record-card">
      <div class="attendance-record-heading">
        <div><p class="attendance-eyebrow">Deleted records</p><h2>Student attendance Trash</h2><p>{{ filteredTrashRecords.length }} {{ filteredTrashRecords.length === 1 ? 'record' : 'records' }} available to restore</p></div>
        <label class="attendance-search"><Search :size="15" /><input v-model="trashSearch" type="search" placeholder="Search student, ID or date" aria-label="Search deleted attendance"></label>
      </div>
      <div v-if="filteredTrashRecords.length" class="attendance-table-scroll">
        <table class="attendance-table attendance-trash-table">
          <thead><tr><th class="attendance-number-col">No.</th><th>Student</th><th>Student ID</th><th>Date</th><th>Class</th><th>Roll</th><th>Status</th><th class="attendance-action-head">Actions</th></tr></thead>
          <tbody><tr v-for="(record, index) in filteredTrashRecords" :key="record.id"><td class="attendance-number-col">{{ index + 1 }}</td><td><div class="attendance-student-cell"><span class="attendance-avatar">{{ initials(record.student?.name) }}</span><span><b>{{ record.student?.name || `Student #${record.student_id}` }}</b><small>Attendance #{{ record.id }}</small></span></div></td><td><span class="attendance-student-id">{{ record.student?.student_id || '—' }}</span></td><td>{{ record.date }}</td><td>{{ record.student?.school_class?.name || findClass(record.class_id) }}</td><td>{{ record.student?.roll_no || '—' }}</td><td><span class="attendance-trash-status" :class="`status-${String(record.status || '').toLowerCase()}`">{{ statusLabel(record.status) }}</span></td><td class="attendance-action-cell"><button class="attendance-restore-button" type="button" :disabled="restoringId === record.id" @click="restoreAttendance(record)"><RotateCcw :size="14" />{{ restoringId === record.id ? 'Restoring...' : 'Restore' }}</button></td></tr></tbody>
        </table>
      </div>
      <div v-else class="attendance-empty"><span class="attendance-empty-icon"><Trash2 :size="21" /></span><h3>{{ trashedRecords.length ? 'No matching records' : 'Trash is empty' }}</h3><p>{{ trashedRecords.length ? 'Try another student, ID or date.' : 'Deleted attendance records will appear here so they can be restored.' }}</p></div>
    </section>

    <section v-else-if="!loading && !inTrash" class="attendance-welcome-card"><span class="attendance-welcome-icon"><ClipboardCheck :size="23" /></span><h2>Start today's register</h2><p>Choose an attendance date and class above, then load the students to begin marking attendance.</p></section>

    <div v-if="loading" class="attendance-loading" role="status"><span class="attendance-spinner"></span>Loading student list...</div>
  </main>
</template>

<script setup>
import { confirmDialog } from '../../services/dialog'
import { computed, onMounted, ref, watch } from 'vue'
import api from '../../services/api'
import { useSchoolSettings, loadSchoolSettings } from '../../services/schoolSettings'
import { CalendarDays, Check, Clock3, ClipboardCheck, ListChecks, RotateCcw, Save, Search, SearchX, Trash2, UsersRound, X } from '@lucide/vue'

const localToday = () => {
  const now = new Date()
  return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10)
}
const date = ref(localToday())
const cls = ref('')
const classes = ref([])
const students = ref([])
const status = ref({})
const attendanceRecordIds = ref({})
const trashedRecords = ref([])
const search = ref('')
const trashSearch = ref('')
const loading = ref(false)
const saving = ref(false)
const classesLoading = ref(false)
const loaded = ref(false)
const inTrash = ref(false)
const softDeleteReady = ref(false)
const deletingId = ref(null)
const restoringId = ref(null)
const message = ref('')
const messageError = ref(false)
const saveProgress = ref(0)
const { sectionEnabled } = useSchoolSettings()
const statuses = [
  { value: 'present', label: 'Present', icon: Check },
  { value: 'absent', label: 'Absent', icon: X },
  { value: 'late', label: 'Late', icon: Clock3 },
]
const displayDate = computed(() => {
  if (!date.value) return 'Choose a date'
  return new Date(`${date.value}T00:00:00`).toLocaleDateString('en-BD', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })
})
const filteredStudents = computed(() => {
  const query = search.value.trim().toLowerCase()
  if (!query) return students.value
  return students.value.filter(student => [student.name, student.name_bangla, student.student_id, student.roll_no, student.school_class?.name].some(value => String(value || '').toLowerCase().includes(query)))
})
const filteredTrashRecords = computed(() => {
  const query = trashSearch.value.trim().toLowerCase()
  if (!query) return trashedRecords.value
  return trashedRecords.value.filter(record => [record.student?.name, record.student?.student_id, record.student?.roll_no, record.student?.school_class?.name, record.date, record.status].some(value => String(value || '').toLowerCase().includes(query)))
})

function setMessage(text, isError = false) { message.value = text; messageError.value = isError }
watch([date, cls], () => {
  if (loaded.value) {
    loaded.value = false
    attendanceRecordIds.value = {}
    setMessage('Date or class changed. Load students again before saving attendance.')
  }
})
function findClass(id) { return classes.value.find(item => String(item.id) === String(id))?.name || '—' }
function initials(name) { return String(name || 'S').trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase() }
function statusCount(value) { return students.value.filter(student => status.value[student.id] === value).length }
function markAll(value) { for (const student of filteredStudents.value) status.value[student.id] = value }
function statusLabel(value) { return ({ present: 'Present', absent: 'Absent', late: 'Late' })[String(value || '').toLowerCase()] || value || '—' }

async function getAllPages(resource, params = {}) {
  const first = await api.get(resource, { params: { ...params, per_page: 100, page: 1 } })
  const payload = first.data
  const items = [...(payload.data || [])]
  const lastPage = Math.max(1, Number(payload.last_page) || 1)
  for (let page = 2; page <= lastPage; page++) {
    const response = await api.get(resource, { params: { ...params, per_page: 100, page } })
    items.push(...(response.data.data || []))
  }
  return { items, softDeleteReady: Boolean(payload.soft_delete_ready) }
}

async function loadStudents() {
  if (!date.value) { setMessage('Choose an attendance date first.', true); return }
  loading.value = true
  message.value = ''
  search.value = ''
  try {
    const params = { sort_by: 'latest' }
    if (cls.value) params.class_id = cls.value
    const [studentResult, attendanceResult] = await Promise.all([
      getAllPages('/students', params),
      getAllPages('/attendances', { sort_by: 'latest', date: date.value, ...(cls.value ? { class_id: cls.value } : {}) }),
    ])
    students.value = studentResult.items
    softDeleteReady.value = attendanceResult.softDeleteReady
    const recordsByStudent = {}
    for (const record of attendanceResult.items) recordsByStudent[record.student_id] = record
    attendanceRecordIds.value = Object.fromEntries(Object.entries(recordsByStudent).map(([studentId, record]) => [studentId, record.id]))
    const nextStatus = {}
    for (const student of students.value) nextStatus[student.id] = recordsByStudent[student.id]?.status || 'present'
    status.value = nextStatus
    loaded.value = true
    const savedCount = students.value.filter(student => recordsByStudent[student.id]).length
    if (!students.value.length) setMessage('No students were found for this class.')
    else if (savedCount) setMessage(`Loaded ${savedCount} saved attendance records for ${displayDate.value}.`)
    else setMessage(`No saved attendance found for ${displayDate.value}; students are marked Present by default.`)
  } catch (error) {
    students.value = []
    attendanceRecordIds.value = {}
    loaded.value = false
    setMessage(error.response?.data?.message || 'Students or saved attendance could not be loaded. Please try again.', true)
  } finally { loading.value = false }
}

async function openRegister() {
  if (saving.value) return
  inTrash.value = false
  await loadStudents()
}

async function openTrash() {
  if (!softDeleteReady.value || loading.value || saving.value) return
  inTrash.value = true
  loaded.value = false
  loading.value = true
  message.value = ''
  trashSearch.value = ''
  try {
    const result = await getAllPages('/attendances', { trash: 1, sort_by: 'latest' })
    softDeleteReady.value = result.softDeleteReady
    trashedRecords.value = result.items
    setMessage(result.items.length ? `Loaded ${result.items.length} deleted attendance records.` : 'Trash is empty.')
  } catch (error) {
    trashedRecords.value = []
    setMessage(error.response?.data?.message || 'Deleted attendance records could not be loaded.', true)
  } finally { loading.value = false }
}

async function deleteAttendance(student) {
  const recordId = attendanceRecordIds.value[student.id]
  if (!softDeleteReady.value || !recordId || deletingId.value) return
  if (!await confirmDialog({ title: 'Move to trash?', message: `Move ${student.name}'s attendance for ${displayDate.value} to Trash?`, confirmText: 'Move to trash', danger: true })) return
  deletingId.value = recordId
  try {
    await api.delete(`/attendances/${recordId}`)
    const nextRecordIds = { ...attendanceRecordIds.value }
    delete nextRecordIds[student.id]
    attendanceRecordIds.value = nextRecordIds
    status.value[student.id] = 'present'
    setMessage('Attendance moved to Trash. You can restore it from the Trash tab.')
  } catch (error) {
    setMessage(error.response?.data?.message || `Could not delete ${student.name}'s attendance.`, true)
  } finally { deletingId.value = null }
}

async function restoreAttendance(record) {
  if (restoringId.value) return
  restoringId.value = record.id
  try {
    await api.post('/attendances/restore', { ids: [record.id] })
    trashedRecords.value = trashedRecords.value.filter(item => item.id !== record.id)
    setMessage(`${record.student?.name || 'Student'}'s attendance was restored.`)
  } catch (error) {
    setMessage(error.response?.data?.message || 'Attendance could not be restored.', true)
  } finally { restoringId.value = null }
}

async function saveAll() {
  if (!students.value.length || saving.value) return
  saving.value = true
  saveProgress.value = 0
  message.value = ''
  const failed = []
  for (const student of students.value) {
    try {
      const payload = { student_id: student.id, class_id: student.class_id, date: date.value, status: status.value[student.id] || 'present' }
      const recordId = attendanceRecordIds.value[student.id]
      const response = recordId
        ? await api.put(`/attendances/${recordId}`, payload)
        : await api.post('/attendances', payload)
      if (!recordId && response.data?.id) attendanceRecordIds.value[student.id] = response.data.id
    } catch { failed.push(student.student_id || student.name || student.id) }
    saveProgress.value++
  }
  setMessage(failed.length ? `Saved ${students.value.length - failed.length}; failed for ${failed.join(', ')}.` : `Attendance saved for ${students.value.length} students.` , failed.length > 0)
  saving.value = false
}

async function loadClasses() {
  classesLoading.value = true
  try { const response = await api.get('/classes', { params: { per_page: 100 } }); classes.value = response.data.data || [] }
  catch (error) { setMessage(error.response?.data?.message || 'Class list could not be loaded.', true) }
  finally { classesLoading.value = false }
}
onMounted(() => { loadClasses(); loadSchoolSettings().catch(() => false) })
</script>

<style scoped>
.attendance-page { width: 100%; margin: 0; padding-bottom: 30px; color: #19332f; }
.attendance-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; margin-bottom: 20px; }
.attendance-eyebrow { margin: 0 0 6px; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.attendance-heading h1 { margin: 0; color: #17332f; font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.attendance-intro { margin: 6px 0 0; color: #71827e; font-size:.875rem; }
.attendance-date-badge { display: inline-flex; min-height: 37px; align-items: center; gap: 7px; padding: 8px 11px; border: 1px solid #dbe9e1; border-radius: 10px; background: #f4f9f5; color: #2e6656; font-size:.875rem; font-weight: 700; white-space: nowrap; }
.attendance-filter-card { display: grid; grid-template-columns: minmax(180px,1fr) minmax(180px,1fr) auto; align-items: start; gap: 12px; margin-bottom: 15px; padding: 15px; border: 1px solid #dfe9e4; border-radius: 15px; background: #fff; box-shadow: 0 3px 12px rgba(26,60,48,.035); }
.attendance-tabs { display: flex; width: fit-content; gap: 7px; margin: 0 0 14px; padding: 4px; border: 1px solid #dfe9e4; border-radius: 12px; background: #f7faf8; }
.attendance-tabs button { display: inline-flex; min-height: 35px; align-items: center; gap: 7px; padding: 7px 11px; border: 1px solid transparent !important; border-radius: 9px; background: transparent !important; box-shadow: none !important; color: #647771 !important; font-size:.875rem; font-weight: 700; }
.attendance-tabs button.selected { border-color: #d5e8de !important; background: #fff !important; box-shadow: 0 2px 6px rgba(26,60,48,.06) !important; color: var(--green) !important; }
.attendance-tabs button:disabled { opacity: .48; cursor: not-allowed; }
.attendance-trash-count { display: inline-grid; min-width: 19px; height: 19px; place-items: center; padding: 0 5px; border-radius: 999px; background: #edf3ef; color: #45635a; font-size:.875rem; }
.attendance-filter { display: grid; min-width: 0; align-content: start; gap: 6px; color: #61736e; font-size:.875rem; font-weight: 750; }
.attendance-filter > span:first-child { height: 14px; line-height: 14px; }
.attendance-filter select, .attendance-input-wrap { width: 100%; height: 41px; min-height: 41px; max-height: 41px; box-sizing: border-box; border: 1px solid #dce7e2; border-radius: 10px; background: #fbfcfb; color: #29433e; }
.attendance-filter .smart-select { width: 100%; }
.attendance-filter select { height: 41px; min-height: 41px; margin: 0; padding: 0 11px; font-family: var(--font-sans); font-size:.875rem; font-weight: 500; }
.attendance-filter select option { font-family: var(--font-sans); font-size:.875rem; font-weight: 400; color: #29433e; background: #fff; }
.attendance-input-wrap { display: flex; align-items: center; padding: 0 10px; border: 1px solid #dce7e2; border-radius: 10px; background: #fbfcfb; color: #82938c; transition: border-color .18s ease, background .18s ease, box-shadow .18s ease; }
.attendance-input-wrap:hover { border-color: #bfd7ce; background: #fff; }
.attendance-input-wrap input { width: 100%; min-width: 0; height: 39px !important; min-height: 0 !important; max-height: 39px; margin: 0 !important; padding: 0 !important; box-sizing: border-box; border: 0; outline: 0; background: transparent; color: #29433e; font: inherit; font-size:.875rem; }
.attendance-input-wrap input:focus { border: 0 !important; outline: 0 !important; background: transparent !important; box-shadow: none !important; }
.attendance-input-wrap:focus-within { border-color: #5b9f8c; box-shadow: 0 0 0 2px rgba(25,136,115,.09); }
.attendance-filter select:focus { border-color: var(--green); outline: 0; box-shadow: 0 0 0 3px rgba(25,136,115,.1); }
.attendance-load-button, .attendance-save-button { display: inline-flex; min-height: 41px; align-items: center; justify-content: center; gap: 7px; padding: 9px 14px; border: 1px solid var(--green); border-radius: 10px; background: var(--green); box-shadow: 0 5px 13px rgba(12,117,98,.14); color: #fff; font: inherit; font-size:.875rem; font-weight: 700; cursor: pointer; transition: .18s ease; }
.attendance-load-button { height: 41px; align-self: start; margin-top: 20px; box-sizing: border-box; }
.attendance-load-button:hover, .attendance-save-button:hover { border-color: var(--green-deep); background: var(--green-deep); }
.attendance-load-button:disabled, .attendance-save-button:disabled { opacity: .55; cursor: wait; }
.attendance-message { margin: 0 0 13px; padding: 10px 13px; border: 1px solid #d7e9df; border-radius: 10px; background: var(--green-pale); color: var(--green); font-size:.875rem; font-weight: 650; }
.attendance-message-error { border-color: #f0d6d4; background: #fff6f5; color: #a33b35; }
.attendance-message-warning { border-color: #eee1c8; background: #fff9ec; color: #87632b; }
.attendance-summary { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 12px; margin-bottom: 15px; }
.attendance-stat { display: flex; min-height: 75px; align-items: center; gap: 11px; padding: 13px 15px; border: 1px solid #e0e9e4; border-radius: 14px; background: #fff; box-shadow: 0 3px 12px rgba(26,60,48,.03); }
.attendance-stat-icon { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border: 1px solid #dce7f1; border-radius: 11px; background: #eef4fa; color: #53789d; }
.attendance-stat-icon.stat-present { border-color: #d7e9df; background: #edf6f0; color: var(--green); }
.attendance-stat-icon.stat-absent { border-color: #f0d8d6; background: #fff3f2; color: #a33b35; }
.attendance-stat-icon.stat-late { border-color: #eee4d1; background: #f8f2e7; color: #a77b35; }
.attendance-stat b, .attendance-stat small { display: block; }
.attendance-stat b { color: #19332f; font-size: 1.125rem; letter-spacing: -.03em; }
.attendance-stat small { margin-top: 2px; color: #788984; font-size:.875rem; }
.attendance-record-card { overflow: hidden; border: 1px solid #dfe9e4; border-radius: 16px; background: #fff; box-shadow: 0 4px 16px rgba(27,60,49,.045); }
.attendance-record-heading { display: flex; align-items: center; justify-content: space-between; gap: 15px; padding: 17px 19px; border-bottom: 1px solid #e9efec; }
.attendance-record-heading .attendance-eyebrow { margin-bottom: 4px; }
.attendance-record-heading h2 { margin: 0; color: #18342f; font-size: 1rem; letter-spacing: -.02em; }
.attendance-record-heading p:last-child { margin: 4px 0 0; color: #788984; font-size:.875rem; }
.attendance-heading-tools { display: flex; align-items: center; justify-content: flex-end; gap: 8px; }
.attendance-search { display: flex; min-width: 195px; min-height: 37px; align-items: center; gap: 7px; padding: 0 9px; border: 1px solid #dce7e2; border-radius: 9px; color: #83938e; }
.attendance-search input { width: 100%; min-width: 0; min-height: 33px; border: 0; outline: 0; background: transparent; color: #29433e; font: inherit; font-size:.875rem; }
.attendance-bulk-menu { position: relative; }
.attendance-bulk-menu summary { display: inline-flex; min-height: 37px; align-items: center; gap: 6px; padding: 8px 10px; border: 1px solid #dce7e2; border-radius: 9px; background: #fff; color: #405b55; font-size:.875rem; font-weight: 700; cursor: pointer; list-style: none; }
.attendance-bulk-menu summary::-webkit-details-marker { display: none; }
.attendance-bulk-menu[open] summary { background: var(--green-pale); color: var(--green); }
.attendance-bulk-options { position: absolute; z-index: 5; top: calc(100% + 6px); right: 0; display: grid; min-width: 130px; padding: 5px; border: 1px solid #dce7e2; border-radius: 10px; background: #fff; box-shadow: 0 10px 28px rgba(28,54,45,.14); }
.attendance-bulk-options button { display: flex; min-height: 32px; align-items: center; gap: 7px; padding: 6px 8px; border: 0; border-radius: 7px; background: #fff; color: #405b55; font: inherit; font-size:.875rem; text-align: left; cursor: pointer; }
.attendance-bulk-options button:hover { background: #f1f7f3; color: var(--green); }
.attendance-save-button { min-height: 37px; padding: 8px 11px; font-size:.875rem; white-space: nowrap; }
.attendance-table-scroll { overflow-x: auto; }
.attendance-table { width: 100%; min-width: 820px; border: 0; border-collapse: separate; border-spacing: 0; }
.attendance-table th { padding: 11px 13px; border-bottom: 1px solid #e2eae6; background: #f2f7f4; color: #596f68; font-size:.875rem; font-weight: 800; letter-spacing: .06em; text-align: left; text-transform: uppercase; white-space: nowrap; }
.attendance-table td { padding: 10px 13px; border-bottom: 1px solid #edf1ef; color: #435b55; font-size:.875rem; vertical-align: middle; }
.attendance-table tbody tr:nth-child(even) td { background: #fafcfb; }
.attendance-table tbody tr:hover td { background: #f1f7f3; }
.attendance-table tbody tr:last-child td { border-bottom: 0; }
.attendance-number-col { width: 52px; color: #84938e !important; text-align: center !important; }
.attendance-student-cell { display: flex; min-width: 190px; align-items: center; gap: 9px; }
.attendance-avatar { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border: 1px solid #dce9e2; border-radius: 10px; background: var(--green-pale); color: var(--green); font-size:.875rem; font-weight: 800; }
.attendance-student-cell b, .attendance-student-cell small, .attendance-section-name { display: block; }
.attendance-student-cell b { color: #203c35; font-size:.875rem; }
.attendance-student-cell small, .attendance-section-name { margin-top: 3px; color: #84938e; font-size:.875rem; }
.attendance-student-id { color: #31584c; font-size:.875rem; font-weight: 700; white-space: nowrap; }
.attendance-class-name { color: #435b55; font-size:.875rem; white-space: nowrap; }
.attendance-status-head { width: 280px; text-align: right !important; }
.attendance-status-cell { text-align: right; }
.attendance-action-head, .attendance-action-cell { width: 88px; text-align: center !important; }
.attendance-delete-button, .attendance-restore-button { display: inline-flex; min-height: 32px; align-items: center; justify-content: center; gap: 5px; padding: 6px 8px; border: 1px solid #f0d8d6 !important; border-radius: 8px; background: #fff4f3 !important; box-shadow: none !important; color: #a33b35 !important; font-size:.875rem; font-weight: 700; }
.attendance-delete-button:disabled, .attendance-restore-button:disabled { opacity: .5; cursor: wait; }
.attendance-unsaved-label { color: #99a7a1; font-size:.875rem; }
.attendance-trash-table { min-width: 920px; }
.attendance-trash-status { display: inline-flex; padding: 5px 8px; border-radius: 999px; background: #f1f5f3; color: #647771; font-size:.875rem; font-weight: 750; white-space: nowrap; }
.attendance-trash-status.status-present { background: #e8f5ec; color: var(--green); }
.attendance-trash-status.status-absent { background: #fff0ef; color: #a43f39; }
.attendance-trash-status.status-late { background: #fff7e9; color: #9a702e; }
.attendance-restore-button { border-color: #d8e9df !important; background: var(--green-pale) !important; color: var(--green) !important; white-space: nowrap; }
.attendance-status-options { display: inline-flex; align-items: center; gap: 5px; padding: 3px; border: 1px solid #e7eeea; border-radius: 10px; background: #f7faf8; }
.attendance-status-options button { display: inline-flex; min-width: 77px; min-height: 30px; align-items: center; justify-content: center; gap: 4px; padding: 5px 8px; border: 1px solid transparent; border-radius: 7px; background: transparent; color: #778680; font: inherit; font-size:.875rem; font-weight: 700; cursor: pointer; }
.attendance-status-options button { border-color: transparent !important; background: transparent !important; box-shadow: none !important; color: #778680 !important; }
.attendance-status-options button.selected.status-present, .attendance-status-options button.selected.status-present:hover { border-color: #d1e7d9 !important; background: #e8f5ec !important; color: var(--green) !important; }
.attendance-status-options button.selected.status-absent, .attendance-status-options button.selected.status-absent:hover { border-color: #f0d3d1 !important; background: #fff0ef !important; color: #a43f39 !important; }
.attendance-status-options button.selected.status-late, .attendance-status-options button.selected.status-late:hover { border-color: #eee1c8 !important; background: #fff7e9 !important; color: #9a702e !important; }
.attendance-empty { display: flex; min-height: 245px; align-items: center; justify-content: center; flex-direction: column; padding: 30px; text-align: center; }
.attendance-empty-icon, .attendance-welcome-icon { display: grid; width: 48px; height: 48px; place-items: center; border: 1px solid #dce9e2; border-radius: 15px; background: var(--green-pale); color: var(--green); }
.attendance-empty h3, .attendance-welcome-card h2 { margin: 13px 0 4px; color: #24423a; font-size: 1rem; }
.attendance-empty p, .attendance-welcome-card p { max-width: 390px; margin: 0; color: #7a8984; font-size:.875rem; line-height: 1.55; }
.attendance-table-footer { display: flex; min-height: 43px; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 15px; border-top: 1px solid #e9efec; color: #75857f; font-size:.875rem; }
.attendance-live-dot { display: inline-block; width: 7px; height: 7px; margin-right: 5px; border-radius: 50%; background: #37a477; vertical-align: 1px; }
.attendance-welcome-card { display: flex; min-height: 275px; align-items: center; justify-content: center; flex-direction: column; padding: 28px; border: 1px solid #dfe9e4; border-radius: 16px; background: #fff; text-align: center; box-shadow: 0 4px 16px rgba(27,60,49,.04); }
.attendance-loading { display: flex; min-height: 150px; align-items: center; justify-content: center; gap: 10px; color: #71827e; font-size:.875rem; }
.attendance-spinner { width: 19px; height: 19px; border: 2px solid #dce9e2; border-top-color: var(--green); border-radius: 50%; animation: attendance-spin .8s linear infinite; }
@keyframes attendance-spin { to { transform: rotate(360deg); } }
@media (max-width: 900px) { .attendance-record-heading { align-items: flex-start; flex-direction: column; } .attendance-heading-tools { width: 100%; justify-content: flex-start; flex-wrap: wrap; } .attendance-search { flex: 1 1 190px; } }
@media (max-width: 640px) { .attendance-heading { align-items: flex-start; flex-direction: column; } .attendance-summary { grid-template-columns: repeat(2,minmax(0,1fr)); gap: 8px; } .attendance-stat { min-height: 66px; padding: 10px; } .attendance-stat-icon { width: 34px; height: 34px; flex-basis: 34px; } .attendance-filter-card { grid-template-columns: minmax(0,1fr); } .attendance-load-button { align-self: start; margin-top: 0; } .attendance-heading-tools { align-items: stretch; } .attendance-search { min-width: 100%; } .attendance-bulk-menu { flex: 1; } .attendance-bulk-menu summary { justify-content: center; } .attendance-save-button { flex: 1; } .attendance-record-heading { padding: 15px; } .attendance-table-footer { align-items: flex-start; flex-direction: column; } .attendance-tabs { width: 100%; } .attendance-tabs button { flex: 1; justify-content: center; } }
.attendance-input-wrap { display: block !important; width: 100%; height: auto !important; min-height: 0 !important; max-height: none !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; }
</style>
