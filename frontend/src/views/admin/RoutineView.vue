<template>
  <main class="routine-page">
    <header class="routine-heading">
      <div>
        <p class="routine-eyebrow">Academics</p>
        <h1>Class routine</h1>
        <p class="routine-intro">Plan and review the weekly timetable for classes and teachers.</p>
      </div>
      <button v-if="canManage" class="routine-primary" type="button" @click="startNew"><Plus :size="16" /> New routine</button>
    </header>

    <div class="routine-summary">
      <div class="routine-stat"><span class="routine-stat-icon"><CalendarDays :size="17" /></span><span><b>{{ items.length }}</b><small>Periods shown</small></span></div>
      <div class="routine-stat"><span class="routine-stat-icon routine-stat-icon-blue"><Clock3 :size="17" /></span><span><b>{{ slots.length }}</b><small>Time slots</small></span></div>
      <div class="routine-stat"><span class="routine-stat-icon routine-stat-icon-gold"><BookOpen :size="17" /></span><span><b>{{ visibleDayCount }}</b><small>School days</small></span></div>
    </div>

    <section class="routine-toolbar" :class="{ 'routine-toolbar-list': mode === 'list' }" aria-label="Routine filters">
      <label class="routine-control"><span>View</span><SmartSelect v-model="mode" :options="viewOptions" @change="loadRoutines" /></label>
      <label v-if="mode !== 'teacher'" class="routine-control"><span>Class</span><SmartSelect v-model="filterClass" :options="classes" value-key="id" label-key="name" empty-label="All classes" @change="loadRoutines" /></label>
      <label v-if="mode !== 'class' && canManage" class="routine-control"><span>Teacher</span><SmartSelect v-model="filterTeacher" :options="teachers" value-key="id" label-key="name" empty-label="All teachers" @change="loadRoutines" /></label>
      <label class="routine-control"><span>Academic session</span><SmartSelect v-model="filterYear" :options="years" value-key="id" label-key="name" empty-label="All sessions" @change="loadRoutines" /></label>
      <button class="routine-refresh" type="button" :disabled="loading" @click="loadRoutines"><RefreshCw :size="15" /> Refresh</button>
    </section>

    <p v-if="message" class="routine-message" :class="{ 'routine-message-error': messageError }" role="status">{{ message }}</p>

    <section v-if="showForm" ref="formCard" class="routine-form-card">
      <div class="routine-form-heading">
        <span class="routine-section-icon"><CalendarPlus :size="18" /></span>
        <div><p class="routine-eyebrow">Timetable entry</p><h2>{{ form.id ? 'Edit routine' : 'Create a routine' }}</h2><p>Choose the class, subject, teacher and period time.</p></div>
        <button class="routine-icon-button" type="button" aria-label="Close form" @click="closeForm"><X :size="17" /></button>
      </div>
      <form @submit.prevent="save">
        <div class="routine-form-grid">
          <label>Class <span class="routine-required">Required</span><SmartSelect v-model="form.class_id" :options="classes" value-key="id" label-key="name" empty-label="Select class" required @change="onFormClassChange" /></label>
          <label v-if="sectionEnabled">Section<SmartSelect v-model="form.section_id" :options="formSections" value-key="id" label-key="name" empty-label="No section" /></label>
          <label>Subject<SmartSelect v-model="form.subject_id" :options="formSubjects" value-key="id" label-key="name" empty-label="Select subject" /></label>
          <label>Teacher<SmartSelect v-model="form.teacher_id" :options="teachers" value-key="id" label-key="name" empty-label="Select teacher" /></label>
          <label>Day<SmartSelect v-model="form.day_of_week" :options="days" empty-label="Select day" required /></label>
          <label>Academic session<SmartSelect v-model="form.academic_year_id" :options="years" value-key="id" label-key="name" empty-label="Select session" /></label>
          <label>Start time<input v-model="form.start_time" type="time" required></label>
          <label>End time<input v-model="form.end_time" type="time" required :min="form.start_time"></label>
          <label>Room<input v-model="form.room_no" placeholder="For example, Room 204"></label>
        </div>
        <div class="routine-form-footer">
          <p v-if="formError" class="routine-form-error" role="alert">{{ formError }}</p>
          <div class="routine-form-actions"><button class="routine-secondary" type="button" :disabled="saving" @click="closeForm">Cancel</button><button class="routine-primary" type="submit" :disabled="saving">{{ saving ? 'Saving...' : form.id ? 'Save changes' : 'Save routine' }}</button></div>
        </div>
      </form>
    </section>

    <section id="routine-print-area" class="routine-content-card">
      <div class="routine-content-heading">
        <div><p class="routine-eyebrow">Weekly schedule</p><h2>{{ scheduleTitle }}</h2><p>{{ scheduleSubtitle }}</p></div>
        <button class="routine-secondary routine-print-button" type="button" :disabled="loading || !items.length" @click="printRoutine"><Printer :size="15" /> {{ mode === 'class' ? 'Print class routine' : 'Print schedule' }}</button>
      </div>

      <div v-if="loading" class="routine-state"><span class="routine-spinner"></span>Loading timetable...</div>
      <template v-else-if="mode !== 'list' && slots.length">
        <div class="routine-grid-scroll">
          <table class="routine-grid-table">
            <thead><tr><th class="routine-time-heading">Period</th><th v-for="day in days" :key="day"><span>{{ day }}</span><small>{{ day.slice(0, 3).toUpperCase() }}</small></th></tr></thead>
            <tbody>
              <tr v-for="slot in slots" :key="slot.key">
                <th class="routine-time-cell"><b>{{ slot.start }}</b><span>{{ slot.end }}</span></th>
                <td v-for="day in days" :key="day" class="routine-grid-cell">
                  <article v-for="routine in getCell(day, slot.key)" :key="routine.id" class="routine-period-card" :class="subjectTone(routine)">
                    <div class="routine-period-top"><span class="routine-subject-mark"><BookOpen :size="13" /></span><span class="routine-period-time">{{ formatTime(routine.start_time) }} – {{ formatTime(routine.end_time) }}</span></div>
                    <b class="routine-subject-name">{{ routine.subject?.name || findName(subjects, routine.subject_id) || 'Subject not set' }}</b>
                    <span v-if="mode !== 'teacher'" class="routine-period-detail"><UserRound :size="12" />{{ routine.teacher?.name || findName(teachers, routine.teacher_id) || 'Teacher not set' }}</span>
                    <span v-if="mode === 'teacher' || !filterClass" class="routine-period-detail"><School :size="12" />{{ routine.school_class?.name || findName(classes, routine.class_id) || 'Class not set' }}<template v-if="sectionEnabled && (routine.section?.name || findName(sections, routine.section_id))"> · {{ routine.section?.name || findName(sections, routine.section_id) }}</template></span>
                    <span v-else-if="sectionEnabled && (routine.section?.name || findName(sections, routine.section_id))" class="routine-period-detail"><School :size="12" />{{ routine.section?.name || findName(sections, routine.section_id) }}</span>
                    <span v-if="routine.room_no" class="routine-period-detail"><MapPin :size="12" />{{ routine.room_no }}</span>
                    <div v-if="canManage" class="routine-period-actions"><button type="button" :aria-label="`Edit ${routine.subject?.name || 'routine'}`" title="Edit" @click="edit(routine)"><Pencil :size="13" /></button><button type="button" class="routine-delete-action" :aria-label="`Delete routine ${routine.id}`" title="Delete" @click="askDelete(routine)"><Trash2 :size="13" /></button></div>
                  </article>
                  <span v-if="!getCell(day, slot.key).length" class="routine-empty-cell">—</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>
      <div v-else-if="mode !== 'list'" class="routine-empty-state"><span class="routine-empty-icon"><CalendarDays :size="22" /></span><h3>No routine periods yet</h3><p>There are no periods matching these filters. Add a routine to fill the timetable.</p><button v-if="canManage" class="routine-primary" type="button" @click="startNew"><Plus :size="15" /> Add a period</button></div>

      <div v-else-if="items.length" class="routine-list-scroll">
        <table class="routine-list-table"><thead><tr><th>{{ sectionEnabled ? 'Class / section' : 'Class' }}</th><th>Day</th><th>Period</th><th>Subject</th><th>Teacher</th><th>Room</th><th v-if="canManage" class="routine-list-actions-head">Actions</th></tr></thead>
          <tbody><tr v-for="routine in items" :key="routine.id"><td><b>{{ routine.school_class?.name || findName(classes, routine.class_id) || '—' }}</b><small v-if="sectionEnabled">{{ routine.section?.name || findName(sections, routine.section_id) || 'No section' }}</small></td><td>{{ routine.day_of_week }}</td><td>{{ formatTime(routine.start_time) }} – {{ formatTime(routine.end_time) }}</td><td>{{ routine.subject?.name || findName(subjects, routine.subject_id) || '—' }}</td><td>{{ routine.teacher?.name || findName(teachers, routine.teacher_id) || '—' }}</td><td>{{ routine.room_no || '—' }}</td><td v-if="canManage"><div class="routine-list-actions"><button type="button" aria-label="Edit routine" title="Edit" @click="edit(routine)"><Pencil :size="14" /></button><button type="button" class="routine-delete-action" aria-label="Delete routine" title="Delete" @click="askDelete(routine)"><Trash2 :size="14" /></button></div></td></tr></tbody>
        </table>
      </div>
      <div v-else-if="mode === 'list'" class="routine-empty-state"><span class="routine-empty-icon"><CalendarDays :size="22" /></span><h3>No routines found</h3><p>Try changing the filters or create the first timetable entry.</p><button v-if="canManage" class="routine-primary" type="button" @click="startNew"><Plus :size="15" /> Add a routine</button></div>
    </section>

    <div v-if="mode === 'class' && printGroups.length" id="routine-class-print-area" class="routine-class-print-area">
      <article v-for="(group, groupIndex) in printGroups" :key="group.key" class="routine-print-page" :class="{ 'routine-print-page-break': groupIndex < printGroups.length - 1 }">
        <header class="routine-print-header">
          <h1>{{ schoolName || 'Imam Bokhari Academy' }}</h1>
          <h2>{{ printClassLabel(group.className) }}<span v-if="group.sectionName"> — {{ group.sectionName }}</span></h2>
          <h3>Class Routine- {{ printYear }}</h3>
        </header>
        <table class="routine-print-table">
          <tbody>
            <tr class="routine-print-table-heading">
              <th class="routine-print-day-heading">Day</th>
              <th v-for="period in group.beforeTiffin" :key="period.key"><b>{{ ordinal(period.number) }}</b><small>({{ printTime(period.start) }} – {{ printTime(period.end) }})</small></th>
              <td class="routine-print-tiffin" :rowspan="days.length + 1"><span>9.50 – 10.10<br>Tiffin</span></td>
              <th v-for="period in group.afterTiffin" :key="period.key"><b>{{ ordinal(period.number) }}</b><small>({{ printTime(period.start) }} – {{ printTime(period.end) }})</small></th>
            </tr>
            <tr v-for="(day, dayIndex) in days" :key="day" class="routine-print-day-row">
              <th class="routine-print-day">{{ day }}</th>
              <td v-for="period in group.beforeTiffin" :key="period.key">{{ printSubject(group, day, period) }}</td>
              <td v-for="period in group.afterTiffin" :key="period.key">{{ printSubject(group, day, period) }}</td>
            </tr>
          </tbody>
        </table>
      </article>
    </div>

    <div v-if="deleteDialog.open" class="routine-dialog-overlay" @click.self="resolveDelete(false)">
      <section class="routine-dialog" role="alertdialog" aria-modal="true" aria-labelledby="routine-dialog-title" aria-describedby="routine-dialog-description" tabindex="-1" @keydown.esc.prevent="resolveDelete(false)">
        <span class="routine-dialog-icon"><Trash2 :size="20" /></span><p class="routine-eyebrow">Timetable entry</p><h2 id="routine-dialog-title">Delete this routine?</h2><p id="routine-dialog-description">{{ deleteDialog.description }} This action cannot be undone.</p>
        <div class="routine-dialog-actions"><button class="routine-secondary" type="button" @click="resolveDelete(false)">Cancel</button><button class="routine-delete-confirm" type="button" :disabled="deleting" @click="resolveDelete(true)">{{ deleting ? 'Deleting...' : 'Delete routine' }}</button></div>
      </section>
    </div>
  </main>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import api from '../../services/api'
import { useAuthStore } from '../../stores/auth'
import { useSchoolSettings, loadSchoolSettings } from '../../services/schoolSettings'
import { BookOpen, CalendarDays, CalendarPlus, Clock3, MapPin, Pencil, Plus, Printer, RefreshCw, School, Trash2, UserRound, X } from '@lucide/vue'

const items = ref([])
const classes = ref([])
const sections = ref([])
const auth = useAuthStore()
const canManage = computed(() => auth.permissions.includes('manage-routine'))
const viewOptions = computed(() => canManage.value
  ? [{ value: 'class', label: 'Class routine' }, { value: 'teacher', label: 'Teacher routine' }, { value: 'list', label: 'List view' }]
  : [{ value: 'teacher', label: 'My routine' }, { value: 'list', label: 'List view' }])
const subjects = ref([])
const teachers = ref([])
const years = ref([])
const schoolName = ref('')
const { sectionEnabled } = useSchoolSettings()
const mode = ref('class')
const filterClass = ref('')
const filterTeacher = ref('')
const filterYear = ref('')
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const showForm = ref(false)
const message = ref('')
const messageError = ref(false)
const formError = ref('')
const formCard = ref(null)
const deleteDialog = ref({ open: false, routine: null, description: '' })
let resolveDeletePromise = null

const days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday']
const emptyForm = () => ({ id: null, class_id: '', section_id: '', subject_id: '', teacher_id: '', day_of_week: 'Saturday', start_time: '08:00', end_time: '08:50', room_no: '', academic_year_id: '' })
const form = ref(emptyForm())
const formSections = computed(() => form.value.class_id ? sections.value.filter(section => String(section.school_class_id) === String(form.value.class_id)) : sections.value)
const formSubjects = computed(() => form.value.class_id ? subjects.value.filter(subject => (subject.classes || []).some(schoolClass => String(schoolClass.id) === String(form.value.class_id))) : [])
const slots = computed(() => {
  const values = new Map()
  for (const item of items.value) {
    const start = String(item.start_time || '').slice(0, 5)
    const end = String(item.end_time || '').slice(0, 5)
    if (start && end) values.set(`${start}-${end}`, { key: `${start}-${end}`, start, end })
  }
  return [...values.values()].sort((a, b) => a.start.localeCompare(b.start) || a.end.localeCompare(b.end))
})
const visibleDayCount = computed(() => new Set(items.value.map(item => item.day_of_week)).size)
const scheduleTitle = computed(() => {
  if (mode.value === 'teacher' && filterTeacher.value) return `${findName(teachers.value, filterTeacher.value) || 'Teacher'}'s routine`
  if (mode.value === 'class' && filterClass.value) return `${findName(classes.value, filterClass.value) || 'Class'} routine`
  return mode.value === 'list' ? 'Routine list' : 'Weekly class routine'
})
const scheduleSubtitle = computed(() => `${items.value.length} ${items.value.length === 1 ? 'period' : 'periods'} · ${filterYear.value ? findName(years.value, filterYear.value) || 'Selected session' : 'All academic sessions'}`)
const printYear = computed(() => filterYear.value ? findName(years.value, filterYear.value) || new Date().getFullYear() : new Date().getFullYear())
const printGroups = computed(() => {
  const classIds = new Set(items.value.map(item => String(item.class_id)))
  return classes.value.filter(schoolClass => classIds.has(String(schoolClass.id))).flatMap(schoolClass => {
    const classItems = items.value.filter(item => String(item.class_id) === String(schoolClass.id))
    const sectionIds = sectionEnabled.value
      ? [...new Set(classItems.map(item => item.section_id).filter(id => id !== null && id !== undefined && id !== '').map(String))]
      : []
    const targets = sectionIds.length ? sectionIds : [null]

    return targets.map(sectionId => {
      const groupItems = sectionId === null
        ? classItems
        : classItems.filter(item => item.section_id === null || item.section_id === undefined || String(item.section_id) === sectionId)
      const periodMap = new Map()
      for (const item of groupItems) {
        const start = String(item.start_time || '').slice(0, 5)
        const end = String(item.end_time || '').slice(0, 5)
        if (start && end) periodMap.set(`${start}-${end}`, { key: `${start}-${end}`, start, end })
      }
      const periods = [...periodMap.values()].sort((a, b) => a.start.localeCompare(b.start) || a.end.localeCompare(b.end)).map((period, index) => ({ ...period, number: index + 1 }))

      return {
        key: `${schoolClass.id}-${sectionId ?? 'all'}`,
        className: schoolClass.name,
        sectionName: sectionId === null ? '' : findName(sections.value, sectionId),
        items: groupItems,
        periods,
        beforeTiffin: periods.filter(period => period.start < '10:10'),
        afterTiffin: periods.filter(period => period.start >= '10:10'),
      }
    }).filter(group => group.beforeTiffin.length || group.afterTiffin.length)
  })
})

function findName(collection, id) { return collection.find(item => String(item.id) === String(id))?.name || '' }
function formatTime(value) {
  if (!value) return '—'
  const [hour = '0', minute = '00'] = String(value).slice(0, 5).split(':')
  const h = Number(hour)
  return `${h % 12 || 12}:${minute} ${h >= 12 ? 'PM' : 'AM'}`
}
function printTime(value) {
  const [hour = '0', minute = '00'] = String(value || '').slice(0, 5).split(':')
  return `${Number(hour)}.${minute}`
}
function ordinal(number) { return `${number}${number === 1 ? 'st' : number === 2 ? 'nd' : number === 3 ? 'rd' : 'th'}` }
function printClassLabel(name) {
  const value = String(name || '').trim().replace(/^(class|grade)\s+/i, '').toLowerCase()
  return ({ play: 'Play', nursery: 'Nursery', '1': 'One', one: 'One', '2': 'Two', two: 'Two', '3': 'Three', three: 'Three', '4': 'Four', four: 'Four', '5': 'Five', five: 'Five' })[value] || name
}
function printSubject(group, day, period) {
  const subjectNames = group.className.trim().toLowerCase() === 'nursery'
    ? { 'Islam and Moral Education': 'Moral Development', 'General Knowledge': 'G.K.' }
    : {}
  return group.items
    .filter(item => item.day_of_week === day && String(item.start_time || '').slice(0, 5) === period.start && String(item.end_time || '').slice(0, 5) === period.end)
    .map(item => subjectNames[item.subject?.name || findName(subjects.value, item.subject_id)] || item.subject?.name || findName(subjects.value, item.subject_id))
    .filter(Boolean)
    .join(' / ')
}
function getCell(day, slotKey) {
  return items.value.filter(item => item.day_of_week === day && `${String(item.start_time || '').slice(0, 5)}-${String(item.end_time || '').slice(0, 5)}` === slotKey)
}
function subjectTone(item) {
  const palette = ['tone-mint', 'tone-blue', 'tone-violet', 'tone-amber', 'tone-rose']
  const id = Number(item.subject_id || item.id || 0)
  return palette[Math.abs(id) % palette.length]
}
function setMessage(text, error = false) { message.value = text; messageError.value = error }

async function loadOptions() {
  const [optionResponse, websiteResponse] = await Promise.all([api.get('/routine-options'), api.get('/website')])
  const options = optionResponse.data
  classes.value = options.classes || []
  sections.value = sectionEnabled.value ? (options.sections || []) : []
  subjects.value = options.subjects || []
  teachers.value = options.teachers || []
  years.value = options.academic_years || []
  if (!canManage.value) {
    mode.value = 'teacher'
    filterTeacher.value = options.my_teacher_id || ''
  }
  if (!filterYear.value && years.value.length) filterYear.value = (years.value.find(year => year.is_current) || years.value[0]).id
  schoolName.value = websiteResponse.data.setting?.school_name || ''
}
async function loadRoutines() {
  loading.value = true
  message.value = ''
  const params = { per_page: 100, sort_by: 'oldest' }
  if (mode.value === 'class' && filterClass.value) params.class_id = filterClass.value
  if (mode.value === 'teacher' && filterTeacher.value) params.teacher_id = filterTeacher.value
  if (mode.value === 'list' && filterClass.value) params.class_id = filterClass.value
  if (mode.value === 'list' && filterTeacher.value) params.teacher_id = filterTeacher.value
  if (filterYear.value) params.academic_year_id = filterYear.value
  try {
    const firstPage = await api.get('/routines', { params: { ...params, page: 1 } })
    const routines = [...(firstPage.data.data || [])]
    const lastPage = Number(firstPage.data.last_page || 1)
    for (let page = 2; page <= lastPage; page += 1) {
      const response = await api.get('/routines', { params: { ...params, page } })
      routines.push(...(response.data.data || []))
    }
    items.value = routines
  } catch (error) {
    items.value = []
    setMessage(error.response?.data?.message || 'Could not load the class routine.', true)
  } finally { loading.value = false }
}
async function loadPage() {
  loading.value = true
  try { await loadSchoolSettings().catch(() => false); await loadOptions(); await loadRoutines() }
  catch (error) { setMessage(error.response?.data?.message || 'Routine filters could not be loaded.', true) }
  finally { loading.value = false }
}
function startNew() {
  form.value = { ...emptyForm(), class_id: mode.value === 'class' ? filterClass.value : '', teacher_id: mode.value === 'teacher' ? filterTeacher.value : '', academic_year_id: filterYear.value }
  formError.value = ''
  showForm.value = true
  nextTick(() => formCard.value?.scrollIntoView({ behavior: 'smooth', block: 'start' }))
}
function closeForm() { showForm.value = false; formError.value = '' }
function onFormClassChange() { if (!formSections.value.some(section => String(section.id) === String(form.value.section_id))) form.value.section_id = ''; if (!formSubjects.value.some(subject => String(subject.id) === String(form.value.subject_id))) form.value.subject_id = '' }
function edit(item) {
  form.value = { ...emptyForm(), ...item, class_id: item.class_id ?? '', section_id: sectionEnabled.value ? item.section_id ?? '' : '', subject_id: item.subject_id ?? '', teacher_id: item.teacher_id ?? '', academic_year_id: item.academic_year_id ?? '', start_time: String(item.start_time || '').slice(0, 5), end_time: String(item.end_time || '').slice(0, 5) }
  formError.value = ''
  showForm.value = true
  nextTick(() => formCard.value?.scrollIntoView({ behavior: 'smooth', block: 'start' }))
}
async function save() {
  if (saving.value) return
  if (form.value.end_time <= form.value.start_time) { formError.value = 'End time must be later than start time.'; return }
  saving.value = true
  formError.value = ''
  try {
    if (form.value.id) await api.put(`/routines/${form.value.id}`, form.value)
    else await api.post('/routines', form.value)
    closeForm()
    setMessage(form.value.id ? 'Routine updated.' : 'Routine created.')
    await loadRoutines()
  } catch (error) {
    const errors = error.response?.data?.errors
    formError.value = errors ? Object.values(errors).flat().join(' ') : error.response?.data?.message || 'Routine could not be saved. Please check the form.'
  } finally { saving.value = false }
}
function askDelete(item) {
  deleteDialog.value = { open: true, routine: item, description: `${item.subject?.name || findName(subjects.value, item.subject_id) || 'This period'} on ${item.day_of_week}, ${formatTime(item.start_time)}–${formatTime(item.end_time)} will be removed.` }
  return new Promise(resolve => { resolveDeletePromise = resolve })
}
function resolveDelete(confirmed) {
  const item = deleteDialog.value.routine
  deleteDialog.value.open = false
  const resolve = resolveDeletePromise
  resolveDeletePromise = null
  if (resolve) resolve(confirmed ? item : null)
  if (confirmed && item) performDelete(item)
}
async function performDelete(item) {
  deleting.value = true
  try { await api.delete(`/routines/${item.id}`); setMessage('Routine deleted.'); await loadRoutines() }
  catch (error) { setMessage(error.response?.data?.message || 'Routine could not be deleted.', true) }
  finally { deleting.value = false }
}
function printRoutine() {
  document.body.classList.toggle('routine-class-printing', mode.value === 'class')
  window.addEventListener('afterprint', () => document.body.classList.remove('routine-class-printing'), { once: true })
  window.print()
}
onMounted(loadPage)
onBeforeUnmount(() => { if (resolveDeletePromise) resolveDeletePromise(null) })
</script>

<style scoped>
.routine-page { width: 100%; margin: 0; padding-bottom: 30px; color: #19332f; }
.routine-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 20px; }
.routine-eyebrow { margin: 0 0 6px; color: var(--green); font-size: .75rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.routine-heading h1 { margin: 0; color: #17332f; font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.routine-intro { margin: 6px 0 0; color: #71827e; font-size: .875rem; }
.routine-primary, .routine-secondary, .routine-refresh { display: inline-flex; min-height: 40px; align-items: center; justify-content: center; gap: 7px; padding: 9px 14px; border: 1px solid transparent; border-radius: 10px; font: inherit; font-size: .8125rem; font-weight: 700; text-decoration: none; cursor: pointer; transition: .18s ease; }
.routine-primary { border-color: var(--green); background: var(--green); box-shadow: 0 5px 13px rgba(12,117,98,.15); color: #fff; }
.routine-primary:hover { border-color: var(--green-deep); background: var(--green-deep); }
.routine-secondary, .routine-refresh { border-color: #dce7e2; background: #fff; color: #405b55; }
.routine-secondary:hover, .routine-refresh:hover { background: #f2f7f4; color: var(--green); }
.routine-primary:disabled, .routine-secondary:disabled, .routine-refresh:disabled { opacity: .55; cursor: wait; }
.routine-summary { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 13px; margin-bottom: 15px; }
.routine-stat { display: flex; min-height: 78px; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid #e0e9e4; border-radius: 14px; background: #fff; box-shadow: 0 3px 12px rgba(26,60,48,.035); }
.routine-stat-icon, .routine-section-icon { display: grid; width: 40px; height: 40px; flex: 0 0 40px; place-items: center; border: 1px solid #d7e9df; border-radius: 12px; background: #edf6f0; color: var(--green); }
.routine-stat-icon-blue { border-color: #dce7f1; background: #eef4fa; color: #53789d; }
.routine-stat-icon-gold { border-color: #eee4d1; background: #f8f2e7; color: #a77b35; }
.routine-stat b, .routine-stat small { display: block; }
.routine-stat b { color: #19332f; font-size: 1.125rem; letter-spacing: -.03em; }
.routine-stat small { margin-top: 2px; color: #788984; font-size: .75rem; }
.routine-toolbar { display: grid; grid-template-columns: repeat(3,minmax(150px,1fr)) auto; align-items: end; gap: 11px; margin-bottom: 15px; padding: 14px; border: 1px solid #e0e9e4; border-radius: 15px; background: #fff; }
.routine-toolbar-list { grid-template-columns: repeat(4,minmax(150px,1fr)) auto; }
.routine-control { display: grid; min-width: 0; gap: 6px; margin: 0; color: #61736e; font-size: .75rem; font-weight: 750; }
.routine-control .smart-select { width: 100%; min-width: 0; }
.routine-form-grid .smart-select, .routine-form-grid input { width: 100%; min-width: 0; min-height: 39px; }
.routine-refresh { height: 43px; min-height: 43px; margin: 0; }
.routine-message { margin: 0 0 13px; padding: 10px 13px; border: 1px solid #d7e9df; border-radius: 10px; background: var(--green-pale); color: var(--green); font-size: .8125rem; font-weight: 650; }
.routine-message-error { border-color: #f0d6d4; background: #fff6f5; color: #a33b35; }
.routine-form-card, .routine-content-card { margin-bottom: 15px; overflow: hidden; border: 1px solid #dfe9e4; border-radius: 17px; background: #fff; box-shadow: 0 4px 16px rgba(27,60,49,.045); }
.routine-form-card { padding: 21px 22px 19px; scroll-margin-top: 18px; }
.routine-form-heading { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; padding-bottom: 15px; border-bottom: 1px solid #edf1ef; }
.routine-form-heading .routine-eyebrow { margin-bottom: 3px; }
.routine-form-heading h2, .routine-content-heading h2 { margin: 0; color: #18342f; font-size: 1rem; letter-spacing: -.02em; }
.routine-form-heading p:last-child, .routine-content-heading p:last-child { margin: 4px 0 0; color: #788984; font-size: .8125rem; }
.routine-icon-button { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; margin-left: auto; border: 1px solid #e0e8e4; border-radius: 9px; background: #fff; color: #60746e; cursor: pointer; }
.routine-form-grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 15px 17px; }
.routine-form-grid label { position: relative; display: grid; min-width: 0; gap: 6px; color: #435c56; font-size: .75rem; font-weight: 700; }
.routine-form-grid input, .routine-form-grid .smart-select { min-height: 41px; }
.routine-required { position: absolute; top: 0; right: 0; width: max-content; margin: 0; padding: 2px 6px; border-radius: 99px; background: #edf6f0; color: var(--green); font-size: .75rem; font-weight: 800; text-transform: uppercase; }
.routine-form-footer { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-top: 17px; padding-top: 14px; border-top: 1px solid #edf1ef; }
.routine-form-error { margin: 0; color: #a33b35; font-size: .8125rem; font-weight: 650; }
.routine-form-actions { display: flex; gap: 8px; margin-left: auto; }
.routine-form-actions .routine-primary, .routine-form-actions .routine-secondary { min-height: 38px; }
.routine-content-card { margin-bottom: 0; }
.routine-content-heading { display: flex; align-items: center; justify-content: space-between; gap: 15px; padding: 17px 19px; border-bottom: 1px solid #e9efec; }
.routine-content-heading .routine-eyebrow { margin-bottom: 4px; }
.routine-content-heading h2 { font-size: 1rem; }
.routine-print-button { min-height: 36px; padding: 7px 11px; font-size: .75rem; }
.routine-grid-scroll, .routine-list-scroll { overflow: auto; }
.routine-grid-table { width: 100%; min-width: 980px; border: 0; border-collapse: separate; border-spacing: 0; }
.routine-grid-table th { padding: 11px 10px; border-right: 1px solid #e7eeea; border-bottom: 1px solid #e2eae6; background: #f3f7f5; color: #536b64; font-size: .75rem; font-weight: 800; text-align: center; }
.routine-grid-table thead th { height: 51px; }
.routine-grid-table thead th:not(.routine-time-heading) span { display: block; color: #415a54; font-size: .75rem; }
.routine-grid-table thead th:not(.routine-time-heading) small { display: none; color: var(--green); font-size: .75rem; letter-spacing: .12em; }
.routine-grid-table th:last-child, .routine-grid-table td:last-child { border-right: 0; }
.routine-time-heading { width: 105px; min-width: 105px; text-align: left !important; }
.routine-grid-table tbody th, .routine-grid-table tbody td { min-height: 96px; padding: 9px; border-right: 1px solid #edf1ef; border-bottom: 1px solid #e9efec; vertical-align: top; }
.routine-grid-table tbody tr:last-child th, .routine-grid-table tbody tr:last-child td { border-bottom: 0; }
.routine-time-cell { background: #fafcfb; text-align: left !important; }
.routine-time-cell b, .routine-time-cell span { display: block; }
.routine-time-cell b { color: #31534a; font-size: .8125rem; }
.routine-time-cell span { margin-top: 4px; color: #82918c; font-size: .75rem; font-weight: 500; }
.routine-grid-cell { width: 14.2%; background: #fff; }
.routine-grid-table tbody tr:nth-child(even) .routine-grid-cell { background: #fcfdfc; }
.routine-period-card { position: relative; min-height: 118px; margin-bottom: 7px; padding: 10px 9px 33px; border: 1px solid #dce9e2; border-left: 3px solid var(--green); border-radius: 10px; background: #f3faf6; color: #24443b; }
.routine-period-card:last-child { margin-bottom: 0; }
.routine-period-card.tone-blue { border-color: #dae6f1; border-left-color: #6a91bb; background: #f3f7fc; }
.routine-period-card.tone-violet { border-color: #e4def0; border-left-color: #9175b3; background: #f8f5fc; }
.routine-period-card.tone-amber { border-color: #eee5d3; border-left-color: #bc914d; background: #fcf8f0; }
.routine-period-card.tone-rose { border-color: #f0dede; border-left-color: #c47777; background: #fdf6f6; }
.routine-period-top { display: flex; align-items: center; justify-content: space-between; gap: 5px; margin-bottom: 8px; }
.routine-subject-mark { display: grid; width: 23px; height: 23px; place-items: center; border-radius: 7px; background: rgba(39,137,104,.1); color: var(--green); }
.tone-blue .routine-subject-mark { background: rgba(91,132,179,.12); color: #53789d; }
.tone-violet .routine-subject-mark { background: rgba(140,112,177,.12); color: #8468a8; }
.tone-amber .routine-subject-mark { background: rgba(178,135,64,.12); color: #a77b35; }
.tone-rose .routine-subject-mark { background: rgba(185,102,102,.11); color: #a75e5e; }
.routine-period-time { color: #748680; font-size: .75rem; font-weight: 650; white-space: nowrap; }
.routine-subject-name { display: block; overflow: hidden; margin-bottom: 6px; color: #203c35; font-size: .8125rem; line-height: 1.3; text-overflow: ellipsis; }
.routine-period-detail { display: flex; align-items: center; gap: 4px; overflow: hidden; margin-top: 4px; color: #63766f; font-size: .75rem; line-height: 1.3; text-overflow: ellipsis; white-space: nowrap; }
.routine-period-detail :deep(svg) { flex: 0 0 12px; color: #8b9c95; }
.routine-period-actions, .routine-list-actions { position: absolute; right: 7px; bottom: 7px; display: flex; gap: 4px; }
.routine-period-actions button, .routine-list-actions button { display: grid; width: 25px; height: 25px; place-items: center; padding: 0; border: 1px solid #dce7e2; border-radius: 7px; background: rgba(255,255,255,.86); color: #41665b; cursor: pointer; }
.routine-period-actions button:hover, .routine-list-actions button:hover { background: var(--green-pale); color: var(--green); }
.routine-period-actions .routine-delete-action, .routine-list-actions .routine-delete-action { border-color: #f0d8d6; color: #a33b35; }
.routine-period-actions .routine-delete-action:hover, .routine-list-actions .routine-delete-action:hover { background: #fff0ef; }
.routine-empty-cell { display: grid; min-height: 78px; place-items: center; color: #c5cfca; font-size: .875rem; }
.routine-state { display: flex; min-height: 240px; align-items: center; justify-content: center; gap: 10px; color: #71827e; font-size: .875rem; }
.routine-spinner { width: 19px; height: 19px; border: 2px solid #dce9e2; border-top-color: var(--green); border-radius: 50%; animation: routine-spin .8s linear infinite; }
@keyframes routine-spin { to { transform: rotate(360deg); } }
.routine-empty-state { display: flex; min-height: 275px; align-items: center; justify-content: center; flex-direction: column; padding: 30px; text-align: center; }
.routine-empty-icon { display: grid; width: 48px; height: 48px; place-items: center; border: 1px solid #dce9e2; border-radius: 15px; background: var(--green-pale); color: var(--green); }
.routine-empty-state h3 { margin: 14px 0 4px; color: #24423a; font-size: 1rem; }
.routine-empty-state p { max-width: 390px; margin: 0 0 15px; color: #7a8984; font-size: .8125rem; line-height: 1.55; }
.routine-empty-state .routine-primary { min-height: 36px; }
.routine-list-table { width: 100%; min-width: 800px; border: 0; border-collapse: separate; border-spacing: 0; }
.routine-list-table th { padding: 12px 13px; border-bottom: 1px solid #e2eae6; background: #f2f7f4; color: #596f68; font-size: .75rem; font-weight: 800; letter-spacing: .06em; text-align: left; text-transform: uppercase; }
.routine-list-table td { padding: 11px 13px; border-bottom: 1px solid #edf1ef; color: #435b55; font-size: .8125rem; vertical-align: middle; }
.routine-list-table tbody tr:nth-child(even) td { background: #fafcfb; }
.routine-list-table tbody tr:hover td { background: #f1f7f3; }
.routine-list-table tbody tr:last-child td { border-bottom: 0; }
.routine-list-table td b, .routine-list-table td small { display: block; }
.routine-list-table td b { color: #203c35; }
.routine-list-table td small { margin-top: 3px; color: #82918c; font-size: .75rem; }
.routine-list-actions-head { width: 90px; text-align: right !important; }
.routine-list-actions { position: static; justify-content: flex-end; }
.routine-dialog-overlay { position: fixed; z-index: 1200; inset: 0; display: grid; place-items: center; padding: 20px; background: rgba(18,34,30,.48); backdrop-filter: blur(5px); }
.routine-dialog { width: min(420px,100%); padding: 25px; border: 1px solid #dce7e2; border-radius: 19px; background: #fff; box-shadow: 0 25px 70px rgba(15,39,32,.23); outline: 0; }
.routine-dialog-icon { display: grid; width: 46px; height: 46px; place-items: center; border: 1px solid #f0d8d6; border-radius: 14px; background: #fff3f2; color: #a33b35; }
.routine-dialog .routine-eyebrow { margin-top: 17px; }
.routine-dialog h2 { margin: 0; color: #203a35; font-size: 1.125rem; letter-spacing: -.03em; }
.routine-dialog > p:last-of-type { margin: 8px 0 21px; color: #70807b; font-size: .875rem; line-height: 1.55; }
.routine-dialog-actions { display: flex; justify-content: flex-end; gap: 8px; }
.routine-dialog-actions button { min-height: 39px; }
.routine-delete-confirm { min-height: 40px; padding: 9px 14px; border: 1px solid #a33b35; border-radius: 10px; background: #a33b35; color: #fff; font: inherit; font-size: .8125rem; font-weight: 700; cursor: pointer; }
.routine-delete-confirm:disabled { opacity: .6; cursor: wait; }
.routine-class-print-area { display: none; }
.routine-print-header { margin: 0 0 5mm; padding: 0 0 3mm; border-bottom: 1.2pt solid #684f7d; color: #342644; font-family: Georgia, 'Times New Roman', serif; font-style: italic; text-align: center; }
.routine-print-header h1 { margin: 0 0 2mm; color: #342644; font-size: 24pt; font-weight: 700; }
.routine-print-header h2 { margin: 0 0 1mm; color: #514064; font-size: 17pt; font-weight: 700; }
.routine-print-header h3 { margin: 0; color: #684f7d; font-size: 14pt; font-weight: 700; }
.routine-print-table { width: 100%; table-layout: fixed; border: 1.2pt solid #594568; border-collapse: collapse; font-family: Georgia, 'Times New Roman', serif; }
.routine-print-table th, .routine-print-table td { border: .6pt solid #8a7b93; text-align: center; }
.routine-print-table-heading th { height: 17mm; padding: 2mm 1.5mm; background: #684f7d; color: #fff; font-size: 13pt; font-style: italic; }
.routine-print-table-heading th b { display: block; color: #fff; font-size: 13pt; }
.routine-print-table-heading th small { display: block; margin-top: 2mm; color: #f3edf7; font-size: 11pt; font-style: italic; }
.routine-print-day-heading, .routine-print-day { width: 18%; }
.routine-print-day { height: 21mm; padding: 2mm; background: #80669a; color: #fff; font-size: 13pt; font-style: italic; }
.routine-print-day-row td { height: 21mm; padding: 2mm 1.5mm; background: #f3eff6; color: #342644; font-size: 13pt; font-style: italic; font-weight: 700; }
.routine-print-day-row:nth-child(odd) td { background: #e8e0ee; }
.routine-print-tiffin { width: 7%; padding: 2mm 1mm; background: #684f7d; color: #fff; font-size: 12pt; font-style: italic; font-weight: 700; }
.routine-print-tiffin span { display: inline-block; writing-mode: vertical-rl; transform: rotate(180deg); }
@media (max-width: 900px) { .routine-form-grid { grid-template-columns: repeat(2,minmax(0,1fr)); } .routine-summary { gap: 9px; } .routine-toolbar, .routine-toolbar-list { grid-template-columns: repeat(2,minmax(0,1fr)); } .routine-refresh { width: max-content; } }
@media (max-width: 640px) { .routine-heading { align-items: flex-start; flex-direction: column; } .routine-summary { grid-template-columns: 1fr; } .routine-stat { min-height: 65px; } .routine-form-card { padding: 17px 15px; } .routine-form-grid { grid-template-columns: 1fr; } .routine-form-footer { align-items: stretch; flex-direction: column; } .routine-form-actions { width: 100%; margin: 0; } .routine-form-actions > * { flex: 1; } .routine-content-heading { align-items: flex-start; flex-direction: column; padding: 15px; } .routine-grid-table thead th:not(.routine-time-heading) span { display: none; } .routine-grid-table thead th:not(.routine-time-heading) small { display: block; } }
@media print {
  @page { size: A4 landscape; margin: 7mm; }
  :global(body *) { visibility: hidden !important; }
  :global(body.routine-class-printing #routine-print-area) { visibility: hidden !important; }
  :global(body.routine-class-printing #routine-class-print-area), :global(body.routine-class-printing #routine-class-print-area *) { visibility: visible !important; }
  :global(body.routine-class-printing #routine-class-print-area) { display: block !important; position: absolute; inset: 0 auto auto 0; width: 100%; }
  :global(body:not(.routine-class-printing) #routine-print-area), :global(body:not(.routine-class-printing) #routine-print-area *) { visibility: visible !important; }
  :global(body:not(.routine-class-printing) #routine-print-area) { position: absolute; inset: 0 auto auto 0; width: 100%; border: 0; box-shadow: none; }
  .routine-period-actions, .routine-print-button { display: none !important; }
  .routine-grid-scroll, .routine-list-scroll { overflow: visible; }
  .routine-grid-table, .routine-list-table { min-width: 0; font-size: .75rem; }
  .routine-period-card { min-height: 90px; padding-bottom: 8px; break-inside: avoid; }
  .routine-page { padding: 0; }
  .routine-print-page { box-sizing: border-box; width: 100%; min-height: 195mm; padding: 7mm; border: 1.2pt solid #594568; break-inside: avoid; page-break-inside: avoid; }
  .routine-print-page-break { break-after: page; page-break-after: always; }
  .routine-print-page, .routine-print-header, .routine-print-table, .routine-print-table th, .routine-print-table td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
