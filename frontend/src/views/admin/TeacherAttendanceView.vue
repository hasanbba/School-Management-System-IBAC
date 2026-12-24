<template>
  <main class="teacher-attendance-page">
    <header class="ta-heading">
      <div>
        <p class="ta-eyebrow">Faculty records</p>
        <h1>Teacher attendance</h1>
        <p class="ta-intro">Record daily staff attendance and working hours.</p>
      </div>
      <div class="ta-date-badge"><CalendarDays :size="16" /><span>{{ displayDate }}</span></div>
    </header>

    <section v-if="!inTrash" class="ta-filter-card" aria-label="Attendance date">
      <label class="ta-filter">
        <span>Attendance date</span>
        <span class="ta-date-input"><SmartDate v-model="date" aria-label="Attendance date" /></span>
      </label>
      <button class="ta-load-button" type="button" :disabled="loading" @click="openRegister">
        <Search :size="16" />{{ loading ? 'Loading...' : 'Load teachers' }}
      </button>
    </section>

    <nav class="ta-tabs" aria-label="Attendance views">
      <button type="button" :class="{ selected: !inTrash }" :aria-pressed="!inTrash" @click="openRegister"><ClipboardCheck :size="15" />Daily register</button>
      <button type="button" :class="{ selected: inTrash }" :aria-pressed="inTrash" :disabled="!softDeleteReady || loading" @click="openTrash"><Trash2 :size="15" />Trash <span v-if="trashedRecords.length" class="ta-trash-count">{{ trashedRecords.length }}</span></button>
    </nav>

    <p v-if="message" class="ta-message" :class="{ 'ta-message-error': messageError }" role="status">{{ message }}</p>
    <p v-if="loaded && !softDeleteReady && !inTrash" class="ta-message ta-message-warning" role="status">Soft delete is not installed yet. Deletion and Trash will be enabled after the database migration.</p>

    <section v-if="loaded && !inTrash" class="ta-summary" aria-label="Teacher attendance summary">
      <article class="ta-stat"><span class="ta-stat-icon"><UsersRound :size="17" /></span><span><b>{{ teachers.length }}</b><small>Teachers</small></span></article>
      <article class="ta-stat"><span class="ta-stat-icon stat-present"><Check :size="17" /></span><span><b>{{ statusCount('present') }}</b><small>Present</small></span></article>
      <article class="ta-stat"><span class="ta-stat-icon stat-absent"><X :size="17" /></span><span><b>{{ statusCount('absent') }}</b><small>Absent</small></span></article>
      <article class="ta-stat"><span class="ta-stat-icon stat-leave"><CalendarOff :size="17" /></span><span><b>{{ statusCount('leave') }}</b><small>On leave</small></span></article>
    </section>

    <section v-if="loaded && !inTrash" class="ta-register-card">
      <div class="ta-register-heading">
        <div>
          <p class="ta-eyebrow">Staff register</p>
          <h2>Daily attendance</h2>
          <p>{{ filteredTeachers.length }} {{ filteredTeachers.length === 1 ? 'teacher' : 'teachers' }} in this view · Edit inline, then save</p>
        </div>
        <div class="ta-tools">
          <label class="ta-search"><Search :size="15" /><input v-model="search" type="search" placeholder="Search name, phone or role" aria-label="Search teachers"></label>
          <details class="ta-bulk-menu">
            <summary><ListChecks :size="15" />Mark all</summary>
            <div class="ta-bulk-options">
              <button type="button" @click="markAll('present')"><Check :size="14" />Present</button>
              <button type="button" @click="markAll('absent')"><X :size="14" />Absent</button>
              <button type="button" @click="markAll('leave')"><CalendarOff :size="14" />On leave</button>
            </div>
          </details>
          <button class="ta-save-button" type="button" :disabled="saving || loading || !teachers.length" @click="saveAll">
            <Save :size="15" />{{ saving ? `Saving ${saveProgress}/${teachers.length}` : 'Save attendance' }}
          </button>
        </div>
      </div>

      <div v-if="filteredTeachers.length" class="ta-table-scroll">
        <table class="ta-table">
          <thead><tr><th class="ta-number">No.</th><th>Teacher</th><th>Contact</th><th>Designation</th><th>Check in</th><th>Check out</th><th class="ta-status-head">Attendance status</th><th class="ta-action-head">Actions</th></tr></thead>
          <tbody>
            <tr v-for="(teacher, index) in filteredTeachers" :key="teacher.id">
              <td class="ta-number">{{ index + 1 }}</td>
              <td><div class="ta-person"><span class="ta-avatar">{{ initials(teacher.name) }}</span><span><b>{{ teacher.name }}</b><small>Staff #{{ teacher.id }}</small></span></div></td>
              <td><div class="ta-contact"><span><Phone :size="12" />{{ teacher.phone || 'No phone added' }}</span><span v-if="teacher.email"><Mail :size="12" />{{ teacher.email }}</span></div></td>
              <td><span class="ta-designation">{{ teacher.designation || '—' }}</span></td>
              <td><label class="visually-hidden" :for="`teacher-in-${teacher.id}`">{{ teacher.name }} check in time</label><input :id="`teacher-in-${teacher.id}`" v-model="inTime[teacher.id]" class="ta-time-input" type="time"></td>
              <td><label class="visually-hidden" :for="`teacher-out-${teacher.id}`">{{ teacher.name }} check out time</label><input :id="`teacher-out-${teacher.id}`" v-model="outTime[teacher.id]" class="ta-time-input" type="time"></td>
              <td class="ta-status-cell"><div class="ta-status-options" role="group" :aria-label="`Attendance status for ${teacher.name}`"><button v-for="option in statuses" :key="option.value" type="button" :class="[`status-${option.value}`, { selected: status[teacher.id] === option.value }]" :aria-pressed="status[teacher.id] === option.value" @click="status[teacher.id] = option.value"><component :is="option.icon" :size="13" />{{ option.label }}</button></div></td>
              <td class="ta-action-cell"><button v-if="attendanceRecordIds[teacher.id]" class="ta-delete-button" type="button" :disabled="!softDeleteReady || deletingId === attendanceRecordIds[teacher.id]" :aria-label="`Move ${teacher.name} attendance to Trash`" title="Move attendance to Trash" @click="deleteAttendance(teacher)"><Trash2 :size="15" /></button><span v-else class="ta-unsaved-label">Not saved</span></td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-else class="ta-empty"><span class="ta-empty-icon"><SearchX :size="21" /></span><h3>{{ teachers.length ? 'No matching teachers' : 'No teachers found' }}</h3><p>{{ teachers.length ? 'Try another name, phone number or designation.' : 'There are no teacher records to mark for this date.' }}</p></div>

      <footer v-if="teachers.length" class="ta-footer"><span><span class="ta-live-dot"></span>Changes are ready to save</span><span>{{ statusCount('present') }} present · {{ statusCount('absent') }} absent · {{ statusCount('leave') }} on leave</span></footer>
    </section>

    <section v-if="inTrash && !loading" class="ta-register-card">
      <div class="ta-register-heading">
        <div><p class="ta-eyebrow">Deleted records</p><h2>Teacher attendance Trash</h2><p>{{ filteredTrashRecords.length }} {{ filteredTrashRecords.length === 1 ? 'record' : 'records' }} available to restore</p></div>
        <label class="ta-search"><Search :size="15" /><input v-model="trashSearch" type="search" placeholder="Search teacher, status or date" aria-label="Search deleted attendance"></label>
      </div>
      <div v-if="filteredTrashRecords.length" class="ta-table-scroll">
        <table class="ta-table ta-trash-table">
          <thead><tr><th class="ta-number">No.</th><th>Teacher</th><th>Date</th><th>Status</th><th>Check in</th><th>Check out</th><th class="ta-action-head">Actions</th></tr></thead>
          <tbody><tr v-for="(record, index) in filteredTrashRecords" :key="record.id"><td class="ta-number">{{ index + 1 }}</td><td><div class="ta-person"><span class="ta-avatar">{{ initials(record.teacher?.name) }}</span><span><b>{{ record.teacher?.name || `Staff #${record.teacher_id}` }}</b><small>Attendance #{{ record.id }}</small></span></div></td><td>{{ record.date }}</td><td><span class="ta-trash-status" :class="`status-${String(record.status || '').toLowerCase()}`">{{ statusLabel(record.status) }}</span></td><td>{{ timeLabel(record.in_time) }}</td><td>{{ timeLabel(record.out_time) }}</td><td class="ta-action-cell"><button class="ta-restore-button" type="button" :disabled="restoringId === record.id" @click="restoreAttendance(record)"><RotateCcw :size="14" />{{ restoringId === record.id ? 'Restoring...' : 'Restore' }}</button></td></tr></tbody>
        </table>
      </div>
      <div v-else class="ta-empty"><span class="ta-empty-icon"><Trash2 :size="21" /></span><h3>{{ trashedRecords.length ? 'No matching records' : 'Trash is empty' }}</h3><p>{{ trashedRecords.length ? 'Try another teacher, status or date.' : 'Deleted attendance records will appear here so they can be restored.' }}</p></div>
    </section>

    <section v-else-if="!loading && !inTrash" class="ta-welcome-card"><span class="ta-welcome-icon"><ClipboardCheck :size="23" /></span><h2>Start the staff register</h2><p>Choose a date above and load the teachers to record attendance and working hours.</p></section>
    <div v-if="loading" class="ta-loading" role="status"><span class="ta-spinner"></span>Loading teacher list and saved attendance...</div>
  </main>
</template>

<script setup>
import { confirmDialog } from '../../services/dialog'
import { computed, onMounted, ref, watch } from 'vue'
import api from '../../services/api'
import { CalendarDays, CalendarOff, Check, ClipboardCheck, ListChecks, Mail, Phone, RotateCcw, Save, Search, SearchX, Trash2, UsersRound, X } from '@lucide/vue'

function localToday() {
  const now = new Date()
  return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10)
}

const date = ref(localToday())
const teachers = ref([])
const status = ref({})
const inTime = ref({})
const outTime = ref({})
const attendanceRecordIds = ref({})
const trashedRecords = ref([])
const search = ref('')
const trashSearch = ref('')
const loading = ref(false)
const saving = ref(false)
const inTrash = ref(false)
const softDeleteReady = ref(false)
const deletingId = ref(null)
const restoringId = ref(null)
const loaded = ref(false)
const message = ref('')
const messageError = ref(false)
const saveProgress = ref(0)
const statuses = [
  { value: 'present', label: 'Present', icon: Check },
  { value: 'absent', label: 'Absent', icon: X },
  { value: 'leave', label: 'On leave', icon: CalendarOff },
]

const displayDate = computed(() => date.value
  ? new Date(`${date.value}T00:00:00`).toLocaleDateString('en-BD', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })
  : 'Choose a date')
const filteredTeachers = computed(() => {
  const query = search.value.trim().toLowerCase()
  if (!query) return teachers.value
  return teachers.value.filter(teacher => [teacher.name, teacher.phone, teacher.email, teacher.designation].some(value => String(value || '').toLowerCase().includes(query)))
})
const filteredTrashRecords = computed(() => {
  const query = trashSearch.value.trim().toLowerCase()
  if (!query) return trashedRecords.value
  return trashedRecords.value.filter(record => [record.teacher?.name, record.teacher_id, record.date, record.status].some(value => String(value || '').toLowerCase().includes(query)))
})

function setMessage(text, isError = false) { message.value = text; messageError.value = isError }
function initials(name) { return String(name || 'T').trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase() }
function statusCount(value) { return teachers.value.filter(teacher => status.value[teacher.id] === value).length }
function markAll(value) { for (const teacher of filteredTeachers.value) status.value[teacher.id] = value }
function statusLabel(value) { return ({ present: 'Present', absent: 'Absent', leave: 'On leave' })[String(value || '').toLowerCase()] || value || '—' }
function timeLabel(value) { return value ? String(value).slice(0, 5) : '—' }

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

watch(date, () => {
  if (loaded.value) {
    loaded.value = false
    attendanceRecordIds.value = {}
    setMessage('Date changed. Load the register again before saving.')
  }
})

async function loadRegister() {
  if (!date.value) { setMessage('Choose an attendance date first.', true); return }
  loading.value = true
  message.value = ''
  search.value = ''
  try {
    const [teacherResult, attendanceResult] = await Promise.all([
      getAllPages('/teachers', { sort_by: 'oldest' }),
      getAllPages('/teacher-attendances', { date: date.value, sort_by: 'oldest' }),
    ])
    teachers.value = teacherResult.items
    softDeleteReady.value = attendanceResult.softDeleteReady
    const attendanceRows = attendanceResult.items
    const recordsByTeacher = Object.fromEntries(attendanceRows.map(record => [record.teacher_id, record]))
    attendanceRecordIds.value = Object.fromEntries(Object.entries(recordsByTeacher).map(([teacherId, record]) => [teacherId, record.id]))
    const nextStatus = {}
    const nextInTime = {}
    const nextOutTime = {}
    for (const teacher of teachers.value) {
      const record = recordsByTeacher[teacher.id]
      nextStatus[teacher.id] = String(record?.status || 'present').toLowerCase()
      nextInTime[teacher.id] = record?.in_time ? String(record.in_time).slice(0, 5) : ''
      nextOutTime[teacher.id] = record?.out_time ? String(record.out_time).slice(0, 5) : ''
    }
    status.value = nextStatus
    inTime.value = nextInTime
    outTime.value = nextOutTime
    loaded.value = true
    const savedCount = teachers.value.filter(teacher => recordsByTeacher[teacher.id]).length
    if (!teachers.value.length) setMessage('No teachers were found.')
    else if (savedCount) setMessage(`Loaded ${savedCount} saved attendance ${savedCount === 1 ? 'record' : 'records'} for ${displayDate.value}.`)
    else setMessage(`No saved attendance found for ${displayDate.value}; teachers are marked Present by default.`)
  } catch (error) {
    teachers.value = []
    attendanceRecordIds.value = {}
    loaded.value = false
    setMessage(error.response?.data?.message || 'Teachers or saved attendance could not be loaded. Please try again.', true)
  } finally { loading.value = false }
}

async function openRegister() {
  if (saving.value) return
  inTrash.value = false
  await loadRegister()
}

async function openTrash() {
  if (!softDeleteReady.value || loading.value || saving.value) return
  inTrash.value = true
  loaded.value = false
  loading.value = true
  message.value = ''
  trashSearch.value = ''
  try {
    const result = await getAllPages('/teacher-attendances', { trash: 1, sort_by: 'latest' })
    softDeleteReady.value = result.softDeleteReady
    trashedRecords.value = result.items
    setMessage(result.items.length ? `Loaded ${result.items.length} deleted attendance records.` : 'Trash is empty.')
  } catch (error) {
    trashedRecords.value = []
    setMessage(error.response?.data?.message || 'Deleted attendance records could not be loaded.', true)
  } finally { loading.value = false }
}

async function deleteAttendance(teacher) {
  const recordId = attendanceRecordIds.value[teacher.id]
  if (!softDeleteReady.value || !recordId || deletingId.value) return
  if (!await confirmDialog({ title: 'Move to trash?', message: `Move ${teacher.name}'s attendance for ${displayDate.value} to Trash?`, confirmText: 'Move to trash', danger: true })) return
  deletingId.value = recordId
  try {
    await api.delete(`/teacher-attendances/${recordId}`)
    const nextRecordIds = { ...attendanceRecordIds.value }
    delete nextRecordIds[teacher.id]
    attendanceRecordIds.value = nextRecordIds
    status.value[teacher.id] = 'present'
    inTime.value[teacher.id] = ''
    outTime.value[teacher.id] = ''
    setMessage('Attendance moved to Trash. You can restore it from the Trash tab.', false)
  } catch (error) {
    setMessage(error.response?.data?.message || `Could not delete ${teacher.name}'s attendance.`, true)
  } finally { deletingId.value = null }
}

async function restoreAttendance(record) {
  if (restoringId.value) return
  restoringId.value = record.id
  try {
    await api.post('/teacher-attendances/restore', { ids: [record.id] })
    trashedRecords.value = trashedRecords.value.filter(item => item.id !== record.id)
    setMessage(`${record.teacher?.name || 'Teacher'}'s attendance was restored.`, false)
  } catch (error) {
    setMessage(error.response?.data?.message || 'Attendance could not be restored.', true)
  } finally { restoringId.value = null }
}

async function saveAll() {
  if (!teachers.value.length || saving.value) return
  saving.value = true
  saveProgress.value = 0
  message.value = ''
  const failed = []
  for (const teacher of teachers.value) {
    const payload = {
      teacher_id: teacher.id,
      date: date.value,
      status: status.value[teacher.id] || 'present',
      in_time: inTime.value[teacher.id] || null,
      out_time: outTime.value[teacher.id] || null,
    }
    try {
      const recordId = attendanceRecordIds.value[teacher.id]
      const response = recordId
        ? await api.put(`/teacher-attendances/${recordId}`, payload)
        : await api.post('/teacher-attendances', payload)
      if (!recordId && response.data?.id) attendanceRecordIds.value[teacher.id] = response.data.id
    } catch { failed.push(teacher.name || teacher.id) }
    saveProgress.value++
  }
  setMessage(failed.length
    ? `Saved ${teachers.value.length - failed.length}; failed for ${failed.join(', ')}.`
    : `Attendance saved for ${teachers.value.length} teachers.`, failed.length > 0)
  saving.value = false
}

onMounted(loadRegister)
</script>

<style scoped>
.teacher-attendance-page { width: 100%; margin: 0; padding-bottom: 30px; color: #19332f; }
.ta-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; margin-bottom: 20px; }
.ta-eyebrow { margin: 0 0 6px; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.ta-heading h1 { margin: 0; color: #17332f; font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.ta-intro { margin: 6px 0 0; color: #71827e; font-size:.875rem; }
.ta-date-badge { display: inline-flex; min-height: 37px; align-items: center; gap: 7px; padding: 8px 11px; border: 1px solid #dbe9e1; border-radius: 10px; background: #f4f9f5; color: #2e6656; font-size:.875rem; font-weight: 700; white-space: nowrap; }
.ta-filter-card { display: grid; grid-template-columns: minmax(220px, 1fr) auto; align-items: end; gap: 12px; margin-bottom: 15px; padding: 15px; border: 1px solid #dfe9e4; border-radius: 15px; background: #fff; box-shadow: 0 3px 12px rgba(26,60,48,.035); }
.ta-tabs { display: flex; gap: 7px; margin: 0 0 14px; padding: 4px; border: 1px solid #dfe9e4; border-radius: 12px; background: #f7faf8; width: fit-content; }
.ta-tabs button { display: inline-flex; min-height: 35px; align-items: center; gap: 7px; padding: 7px 11px; border: 1px solid transparent !important; border-radius: 9px; background: transparent !important; box-shadow: none !important; color: #647771 !important; font-size:.875rem; font-weight: 700; }
.ta-tabs button.selected { border-color: #d5e8de !important; background: #fff !important; box-shadow: 0 2px 6px rgba(26,60,48,.06) !important; color: var(--green) !important; }
.ta-tabs button:disabled { opacity: .48; cursor: not-allowed; }
.ta-trash-count { display: inline-grid; min-width: 19px; height: 19px; place-items: center; padding: 0 5px; border-radius: 999px; background: #edf3ef; color: #45635a; font-size:.875rem; }
.ta-filter { display: grid; min-width: 0; align-content: start; gap: 6px; margin: 0; color: #61736e; font-size:.875rem; font-weight: 750; }
.ta-filter > span:first-child { height: 14px; line-height: 14px; }
.ta-date-input { display: flex; width: 100%; height: 41px; min-height: 41px; max-height: 41px; align-items: center; padding: 0 10px; border: 1px solid #dce7e2; border-radius: 10px; background: #fbfcfb; color: #82938c; transition: border-color .18s ease, background .18s ease, box-shadow .18s ease; }
.ta-date-input:hover { border-color: #bfd7ce; background: #fff; }
.ta-date-input input { width: 100%; min-width: 0; height: 39px !important; min-height: 0 !important; max-height: 39px; margin: 0 !important; padding: 0 !important; border: 0; outline: 0; background: transparent; color: #29433e; font: inherit; font-size:.875rem; }
.ta-date-input input:focus { border: 0 !important; outline: 0 !important; background: transparent !important; box-shadow: none !important; }
.ta-date-input input::-webkit-calendar-picker-indicator { margin: 0; padding: 0 1px; cursor: pointer; }
.ta-date-input:focus-within { border-color: #5b9f8c; box-shadow: 0 0 0 2px rgba(25,136,115,.09); }
.ta-load-button, .ta-save-button { display: inline-flex; min-height: 41px; align-items: center; justify-content: center; gap: 7px; padding: 9px 14px; border: 1px solid var(--green) !important; border-radius: 10px; background: var(--green) !important; box-shadow: 0 5px 13px rgba(12,117,98,.14) !important; color: #fff !important; font: inherit; font-size:.875rem; font-weight: 700; cursor: pointer; transition: .18s ease; }
.ta-load-button[type="button"]:hover, .ta-save-button[type="button"]:hover { border-color: var(--green-deep) !important; background: var(--green-deep) !important; box-shadow: 0 8px 18px rgba(20,76,67,.19) !important; color: #fff !important; }
.ta-load-button:disabled, .ta-save-button:disabled { opacity: .55; cursor: wait; }
.ta-message { margin: 0 0 13px; padding: 10px 13px; border: 1px solid #d7e9df; border-radius: 10px; background: var(--green-pale); color: var(--green); font-size:.875rem; font-weight: 650; }
.ta-message-error { border-color: #f0d6d4; background: #fff6f5; color: #a33b35; }
.ta-message-warning { border-color: #eee1c8; background: #fff9ec; color: #87632b; }
.ta-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 15px; }
.ta-stat { display: flex; min-height: 75px; align-items: center; gap: 11px; padding: 13px 15px; border: 1px solid #e0e9e4; border-radius: 14px; background: #fff; box-shadow: 0 3px 12px rgba(26,60,48,.03); }
.ta-stat-icon { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border: 1px solid #dce7f1; border-radius: 11px; background: #eef4fa; color: #53789d; }
.ta-stat-icon.stat-present { border-color: #d7e9df; background: #edf6f0; color: var(--green); }
.ta-stat-icon.stat-absent { border-color: #f0d8d6; background: #fff3f2; color: #a33b35; }
.ta-stat-icon.stat-leave { border-color: #eee4d1; background: #f8f2e7; color: #a77b35; }
.ta-stat b, .ta-stat small { display: block; }
.ta-stat b { color: #19332f; font-size: 1.125rem; letter-spacing: -.03em; }
.ta-stat small { margin-top: 2px; color: #788984; font-size:.875rem; }
.ta-register-card { overflow: hidden; border: 1px solid #dfe9e4; border-radius: 16px; background: #fff; box-shadow: 0 4px 16px rgba(27,60,49,.045); }
.ta-register-heading { display: flex; align-items: center; justify-content: space-between; gap: 15px; padding: 17px 19px; border-bottom: 1px solid #e9efec; }
.ta-register-heading .ta-eyebrow { margin-bottom: 4px; }
.ta-register-heading h2 { margin: 0; color: #18342f; font-size: 1rem; letter-spacing: -.02em; }
.ta-register-heading p:last-child { margin: 4px 0 0; color: #788984; font-size:.875rem; }
.ta-tools { display: flex; align-items: center; justify-content: flex-end; gap: 8px; }
.ta-search { display: flex; min-width: 195px; min-height: 37px; align-items: center; gap: 7px; margin: 0; padding: 0 9px; border: 1px solid #dce7e2; border-radius: 9px; color: #83938e; }
.ta-search input { width: 100%; min-width: 0; min-height: 33px; margin: 0; padding: 0; border: 0; outline: 0; background: transparent; color: #29433e; font: inherit; font-size:.875rem; }
.ta-bulk-menu { position: relative; }
.ta-bulk-menu summary { display: inline-flex; min-height: 37px; align-items: center; gap: 6px; padding: 8px 10px; border: 1px solid #dce7e2; border-radius: 9px; background: #fff; color: #405b55; font-size:.875rem; font-weight: 700; cursor: pointer; list-style: none; }
.ta-bulk-menu summary::-webkit-details-marker { display: none; }
.ta-bulk-menu[open] summary { background: var(--green-pale); color: var(--green); }
.ta-bulk-options { position: absolute; z-index: 5; top: calc(100% + 6px); right: 0; display: grid; min-width: 135px; padding: 5px; border: 1px solid #dce7e2; border-radius: 10px; background: #fff; box-shadow: 0 10px 28px rgba(28,54,45,.14); }
.ta-bulk-options button { display: flex; min-height: 32px; align-items: center; justify-content: flex-start; gap: 7px; padding: 6px 8px; border: 0; border-radius: 7px; background: #fff; box-shadow: none; color: #405b55; font-size:.875rem; text-align: left; }
.ta-bulk-options button:hover { background: #f1f7f3; color: var(--green); }
.ta-save-button { min-height: 37px; padding: 8px 11px; font-size:.875rem; white-space: nowrap; }
.ta-table-scroll { overflow-x: auto; }
.ta-table { width: 100%; min-width: 1000px; margin: 0; border: 0 !important; border-collapse: separate !important; border-spacing: 0; }
.ta-table th { padding: 11px 12px; border: 0; border-bottom: 1px solid #e2eae6; background: #f2f7f4; color: #596f68; font-size:.875rem; font-weight: 800; letter-spacing: .06em; text-align: left; text-transform: uppercase; white-space: nowrap; }
.ta-table td { padding: 9px 12px; border: 0; border-bottom: 1px solid #edf1ef; color: #435b55; font-size:.875rem; vertical-align: middle; }
.ta-table tbody tr:nth-child(even) td { background: #fafcfb; }
.ta-table tbody tr:hover td { background: #f1f7f3; }
.ta-table tbody tr:last-child td { border-bottom: 0; }
.ta-number { width: 48px; color: #84938e !important; text-align: center !important; }
.ta-person { display: flex; min-width: 165px; align-items: center; gap: 9px; }
.ta-avatar { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border: 1px solid #dce9e2; border-radius: 10px; background: var(--green-pale); color: var(--green); font-size:.875rem; font-weight: 800; }
.ta-person b, .ta-person small { display: block; }
.ta-person b { color: #203c35; font-size:.875rem; }
.ta-person small { margin-top: 3px; color: #84938e; font-size:.875rem; }
.ta-contact { display: grid; gap: 4px; min-width: 135px; color: #637770; font-size:.875rem; }
.ta-contact span { display: flex; align-items: center; gap: 5px; white-space: nowrap; }
.ta-designation { color: #435b55; font-size:.875rem; white-space: nowrap; }
.ta-time-input { width: 115px; min-height: 35px; height: 35px; margin: 0; padding: 5px 8px; border-color: #dce7e2; border-radius: 8px; background: #fbfcfb; color: #29433e; font-size:.875rem; }
.ta-status-head, .ta-status-cell { text-align: right !important; }
.ta-action-head, .ta-action-cell { width: 88px; text-align: center !important; }
.ta-delete-button, .ta-restore-button { display: inline-flex; min-height: 32px; align-items: center; justify-content: center; gap: 5px; padding: 6px 8px; border: 1px solid #f0d8d6 !important; border-radius: 8px; background: #fff4f3 !important; box-shadow: none !important; color: #a33b35 !important; font-size:.875rem; font-weight: 700; }
.ta-delete-button:hover, .ta-restore-button:hover { transform: none; border-color: #e6c3bf !important; background: #fdecea !important; box-shadow: none !important; color: #92332e !important; }
.ta-delete-button:disabled, .ta-restore-button:disabled { opacity: .5; cursor: wait; }
.ta-unsaved-label { color: #99a7a1; font-size:.875rem; }
.ta-trash-table { min-width: 760px; }
.ta-trash-status { display: inline-flex; padding: 5px 8px; border-radius: 999px; background: #f1f5f3; color: #647771; font-size:.875rem; font-weight: 750; white-space: nowrap; }
.ta-trash-status.status-present { background: #e8f5ec; color: var(--green); }
.ta-trash-status.status-absent { background: #fff0ef; color: #a43f39; }
.ta-trash-status.status-leave { background: #fff7e9; color: #9a702e; }
.ta-restore-button { border-color: #d8e9df !important; background: var(--green-pale) !important; color: var(--green) !important; white-space: nowrap; }
.ta-restore-button:hover { border-color: #bddbca !important; background: #e6f3ea !important; color: var(--green) !important; }
.ta-status-options { display: inline-flex; align-items: center; gap: 3px; padding: 3px; border: 1px solid #e7eeea; border-radius: 10px; background: #f7faf8; }
.ta-status-options button { display: inline-flex; min-width: 69px; min-height: 30px; align-items: center; justify-content: center; gap: 4px; padding: 5px 7px; border: 1px solid transparent !important; border-radius: 7px; background: transparent !important; box-shadow: none !important; color: #778680 !important; font-size:.875rem; font-weight: 700; cursor: pointer; }
.ta-status-options button:hover { transform: none; background: #f1f7f3; box-shadow: none; color: var(--green); }
.ta-status-options button.selected.status-present, .ta-status-options button.selected.status-present:hover { border-color: #d1e7d9 !important; background: #e8f5ec !important; color: var(--green) !important; }
.ta-status-options button.selected.status-absent, .ta-status-options button.selected.status-absent:hover { border-color: #f0d3d1 !important; background: #fff0ef !important; color: #a43f39 !important; }
.ta-status-options button.selected.status-leave, .ta-status-options button.selected.status-leave:hover { border-color: #eee1c8 !important; background: #fff7e9 !important; color: #9a702e !important; }
.ta-empty { display: flex; min-height: 245px; align-items: center; justify-content: center; flex-direction: column; padding: 30px; text-align: center; }
.ta-empty-icon, .ta-welcome-icon { display: grid; width: 48px; height: 48px; place-items: center; border: 1px solid #dce9e2; border-radius: 15px; background: var(--green-pale); color: var(--green); }
.ta-empty h3, .ta-welcome-card h2 { margin: 13px 0 4px; color: #24423a; font-size: 1rem; }
.ta-empty p, .ta-welcome-card p { max-width: 390px; margin: 0; color: #7a8984; font-size:.875rem; line-height: 1.55; }
.ta-footer { display: flex; min-height: 43px; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 15px; border-top: 1px solid #e9efec; color: #75857f; font-size:.875rem; }
.ta-live-dot { display: inline-block; width: 7px; height: 7px; margin-right: 5px; border-radius: 50%; background: #37a477; vertical-align: 1px; }
.ta-welcome-card { display: flex; min-height: 275px; align-items: center; justify-content: center; flex-direction: column; padding: 28px; border: 1px solid #dfe9e4; border-radius: 16px; background: #fff; text-align: center; box-shadow: 0 4px 16px rgba(27,60,49,.04); }
.ta-loading { display: flex; min-height: 150px; align-items: center; justify-content: center; gap: 10px; color: #71827e; font-size:.875rem; }
.ta-spinner { width: 19px; height: 19px; border: 2px solid #dce9e2; border-top-color: var(--green); border-radius: 50%; animation: ta-spin .8s linear infinite; }
.visually-hidden { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
@keyframes ta-spin { to { transform: rotate(360deg); } }
@media (max-width: 900px) { .ta-register-heading { align-items: flex-start; flex-direction: column; } .ta-tools { width: 100%; justify-content: flex-start; flex-wrap: wrap; } .ta-search { flex: 1 1 190px; } }
@media (max-width: 640px) { .ta-heading { align-items: flex-start; flex-direction: column; } .ta-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; } .ta-stat { min-height: 66px; padding: 10px; } .ta-stat-icon { width: 34px; height: 34px; flex-basis: 34px; } .ta-filter-card { grid-template-columns: minmax(0, 1fr); } .ta-load-button { justify-self: start; } .ta-tools { align-items: stretch; } .ta-search { min-width: 100%; } .ta-bulk-menu { flex: 1; } .ta-bulk-menu summary { justify-content: center; } .ta-save-button { flex: 1; } .ta-register-heading { padding: 15px; } .ta-footer { align-items: flex-start; flex-direction: column; } .ta-tabs { width: 100%; } .ta-tabs button { flex: 1; justify-content: center; } }
.ta-date-input { display: block !important; width: 100%; height: auto !important; min-height: 0 !important; max-height: none !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; }
</style>
