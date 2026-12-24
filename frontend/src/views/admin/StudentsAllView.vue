<template>
  <main class="students-page">
    <header class="students-heading">
      <div>
        <p class="students-eyebrow">Student records</p>
        <h1>{{ inTrash ? 'Deleted students' : 'All students' }}</h1>
        <p class="students-intro">Search, filter and manage student profiles.</p>
      </div>
      <div class="students-heading-actions">
        <button v-if="!inTrash" type="button" class="btn-secondary" @click="downloadTemplate"><FileDown :size="15" /> CSV template</button>
        <button v-if="!inTrash" type="button" :disabled="importing" @click="openImport"><FileUp :size="15" /> Import CSV</button>
        <button type="button" class="btn-secondary" :disabled="exporting || !pagination.total" @click="exportCsv"><Download :size="15" /> {{ exporting ? 'Preparing...' : 'Export CSV' }}</button>
        <RouterLink v-if="!inTrash" to="/admin/students/register" class="new-student-link"><Plus :size="15" /> New student</RouterLink>
        <input ref="importInput" class="visually-hidden" type="file" accept=".csv,text/csv" @change="importCsv">
      </div>
    </header>

    <div class="students-tabs" role="tablist" aria-label="Student records">
      <button type="button" role="tab" :aria-selected="!inTrash" :class="{ selected: !inTrash }" @click="setView(false)"><UsersRound :size="15" /> Active students</button>
      <button type="button" role="tab" :aria-selected="inTrash" :class="{ selected: inTrash }" @click="setView(true)"><Trash2 :size="15" /> Trash</button>
    </div>

    <section class="stu-stats" aria-label="Student summary">
      <article v-for="card in summaryCards" :key="card.label" class="stu-stat" :style="toneVars(card.tone)">
        <span class="stu-stat-icon"><component :is="card.icon" :size="18" /></span>
        <div><span>{{ card.label }}</span><strong><CountUp :value="card.value" /></strong></div>
      </article>
    </section>

    <p v-if="message" class="students-message" :class="{ 'message-error': messageIsError }" role="status">{{ message }}</p>

    <section class="students-tools" aria-label="Search and filter students">
      <label class="student-search"><Search :size="17" /><input v-model="search" type="search" placeholder="Search name, ID, roll or guardian" aria-label="Search students" @input="onSearch"></label>
      <SmartSelect v-model="filters.class_id" :options="classes" value-key="id" label-key="name" empty-label="All classes" aria-label="Filter by class" @change="applyFilters" compact />
      <SmartSelect v-model="filters.academic_year_id" :options="years" value-key="id" label-key="name" empty-label="All sessions" aria-label="Filter by session" @change="applyFilters" compact />
      <SmartSelect v-model="filters.status" :options="[{ value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }]" empty-label="All statuses" aria-label="Filter by status" @change="applyFilters" compact />
      <button type="button" class="clear-student-filters" @click="clearFilters">Clear filters</button>
    </section>

    <div v-if="selected.length" class="student-bulk-toolbar">
      <span>{{ selected.length }} selected</span>
      <button v-if="inTrash" type="button" @click="restoreSelected"><RotateCcw :size="15" /> Restore selected</button>
      <button v-else type="button" class="student-danger" @click="deleteSelected"><Trash2 :size="15" /> Move selected to trash</button>
    </div>

    <div class="student-column-toolbar"><span>{{ visibleColumnCount }} of {{ columns.length }} columns shown</span><details class="student-column-menu"><summary><Columns3 :size="15" /> Columns</summary><div class="student-column-panel"><label v-for="column in columns" :key="column.key"><input v-model="visibleColumns" type="checkbox" :value="column.key">{{ column.label }}</label><button type="button" class="student-reset-columns" @click="resetColumns">Reset columns</button></div></details></div>
    <div class="student-table-frame">
      <div class="student-table-scroll">
        <table class="student-table">
          <thead>
            <tr>
              <th class="student-checkbox-col"><input type="checkbox" :checked="allSelected" :indeterminate="partiallySelected" :aria-label="`Select all students on this page`" @change="toggleAll($event.target.checked)"></th>
              <th>No.</th><th v-if="columnVisible('name')" :aria-sort="ariaSort('name')"><button type="button" class="student-sort-button" @click="sortColumn('name')">Student <component :is="sortIcon('name')" :size="14" /></button></th><th v-if="columnVisible('class_id')" :aria-sort="ariaSort('class_id')"><button type="button" class="student-sort-button" @click="sortColumn('class_id')">{{ sectionEnabled ? 'Class / section' : 'Class' }} <component :is="sortIcon('class_id')" :size="14" /></button></th><th v-if="columnVisible('academic_year_id')" :aria-sort="ariaSort('academic_year_id')"><button type="button" class="student-sort-button" @click="sortColumn('academic_year_id')">Session <component :is="sortIcon('academic_year_id')" :size="14" /></button></th><th v-if="columnVisible('guardian')">Guardian</th><th v-if="columnVisible('status')" :aria-sort="ariaSort('status')"><button type="button" class="student-sort-button" @click="sortColumn('status')">Status <component :is="sortIcon('status')" :size="14" /></button></th><th class="student-action-col">Actions</th>
            </tr>
          </thead>
          <tbody v-if="loading"><tr><td :colspan="tableColumnCount" class="student-table-state">Loading student records...</td></tr></tbody>
          <tbody v-else-if="items.length">
            <tr v-for="(student, index) in items" :key="student.id">
              <td class="student-checkbox-col"><input type="checkbox" :checked="isSelected(student.id)" :aria-label="`Select ${student.name}`" @change="toggleStudent(student.id, $event.target.checked)"></td>
              <td>{{ (pagination.from || 1) + index }}</td>
              <td v-if="columnVisible('name')"><div class="stu-cell"><span class="stu-avatar" :style="toneVars(student.id)"><img v-if="student.photo && !failedPhotos[student.id]" :src="mediaUrl(student.photo)" :alt="student.name" loading="lazy" @error="failedPhotos[student.id] = true"><template v-else>{{ initialsOf(student.name) }}</template></span><div><b class="student-name">{{ student.name }}</b><small class="student-subline">{{ student.student_id || 'No student ID' }}<template v-if="student.roll_no"> · Roll {{ student.roll_no }}</template></small></div></div></td>
              <td v-if="columnVisible('class_id')"><span v-if="student.school_class?.name" class="stu-class" :style="toneVars(student.class_id)">{{ student.school_class.name }}</span><template v-else>—</template><small v-if="sectionEnabled && student.section?.name" class="student-subline">Section {{ student.section.name }}</small></td>
              <td v-if="columnVisible('academic_year_id')">{{ student.academic_year?.name || yearName(student.academic_year_id) }}</td>
              <td v-if="columnVisible('guardian')">{{ student.guardian?.father_name || student.guardian?.guardian_name || '—' }}<small v-if="student.guardian?.father_phone || student.guardian?.guardian_phone" class="student-subline">{{ student.guardian?.father_phone || student.guardian?.guardian_phone }}</small></td>
              <td v-if="columnVisible('status')"><span class="student-status" :class="`student-status-${String(student.status || 'unknown').toLowerCase()}`">{{ student.status || 'Unknown' }}</span></td>
              <td class="student-action-col"><div class="student-row-actions">
                <template v-if="!inTrash">
                  <RouterLink :to="`/admin/students/view/${student.id}`" class="student-row-icon" :aria-label="`View ${student.name}`" title="View"><Eye :size="15" /></RouterLink>
                  <RouterLink :to="`/admin/students/edit/${student.id}`" class="student-row-icon" :aria-label="`Edit ${student.name}`" title="Edit"><Pencil :size="15" /></RouterLink>
                  <button type="button" class="student-row-icon student-danger-icon" :aria-label="`Move ${student.name} to trash`" title="Move to trash" @click="deleteStudent(student)"><Trash2 :size="15" /></button>
                  <button type="button" class="student-row-icon" :aria-label="`Create portal for ${student.name}`" title="Create guardian portal" @click="createPortal(student)"><UserPlus :size="15" /></button>
                  <button type="button" class="student-row-icon" :aria-label="`Link an existing guardian login to ${student.name}`" title="Link an existing guardian login (for siblings)" @click="linkPortal(student)"><Link2 :size="15" /></button>
                </template>
                <button v-else type="button" class="student-row-icon student-restore-icon" :aria-label="`Restore ${student.name}`" title="Restore student" @click="restoreStudent(student)"><RotateCcw :size="15" /></button>
              </div></td>
            </tr>
          </tbody>
          <tbody v-else><tr><td :colspan="tableColumnCount" class="student-table-state">{{ inTrash ? 'Trash is empty.' : 'No students match these filters.' }}</td></tr></tbody>
        </table>
      </div>
      <footer class="student-table-footer">
        <div class="student-page-size"><label for="student-per-page">Rows per page</label><SmartSelect id="student-per-page" v-model="perPage" :options="[10, 25, 50, 100]" small @change="changePerPage" /><span>{{ pagination.from }}–{{ pagination.to }} of {{ pagination.total }}</span></div>
        <div class="student-pagination"><span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span><button type="button" aria-label="Previous page" :disabled="loading || pagination.current_page <= 1" @click="loadPage(pagination.current_page - 1)"><ChevronLeft :size="16" /></button><button v-for="pageNumber in pageNumbers" :key="pageNumber" type="button" class="student-page-number" :class="{ current: pageNumber === pagination.current_page }" :aria-label="`Go to page ${pageNumber}`" :aria-current="pageNumber === pagination.current_page ? 'page' : undefined" :disabled="loading" @click="loadPage(pageNumber)">{{ pageNumber }}</button><button type="button" aria-label="Next page" :disabled="loading || pagination.current_page >= pagination.last_page" @click="loadPage(pagination.current_page + 1)"><ChevronRight :size="16" /></button></div>
      </footer>
    </div>
    <div v-if="confirmDialog.open" class="student-confirm-overlay" @click.self="resolveConfirmation(false)">
      <section ref="confirmDialogElement" class="student-confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="student-confirm-title" aria-describedby="student-confirm-description" tabindex="-1" @keydown="handleConfirmKeydown">
        <span class="student-confirm-icon"><Trash2 :size="21" /></span>
        <p class="student-confirm-eyebrow">Student records</p><h2 id="student-confirm-title">{{ confirmDialog.title }}</h2><p id="student-confirm-description" class="student-confirm-description">{{ confirmDialog.description }}</p>
        <div class="student-confirm-actions"><button ref="cancelConfirmButton" type="button" class="student-confirm-cancel" @click="resolveConfirmation(false)">Cancel</button><button type="button" class="student-confirm-accept" @click="resolveConfirmation(true)">{{ confirmDialog.confirmLabel }}</button></div>
      </section>
    </div>
  </main>
</template>

<script setup>
import { mediaUrl } from '../../services/media'
import { promptDialog } from '../../services/dialog'
import CountUp from '../../components/CountUp.vue'
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '../../services/api'
import { useSchoolSettings } from '../../services/schoolSettings'
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, Columns3, Download, Eye, FileDown, FileUp, Link2, Pencil, Plus, RotateCcw, Search, Trash2, UserPlus, UsersRound } from '@lucide/vue'

const columns = [{ key: 'name', label: 'Student' }, { key: 'class_id', label: 'Class' }, { key: 'academic_year_id', label: 'Session' }, { key: 'guardian', label: 'Guardian' }, { key: 'status', label: 'Status' }]

const router = useRouter()
const items = ref([]), classes = ref([]), years = ref([]), selected = ref([]), search = ref('')
const loading = ref(false), exporting = ref(false), importing = ref(false), inTrash = ref(false), message = ref(''), messageIsError = ref(false)
const importInput = ref(null), perPage = ref(25), page = ref(1), requestNumber = ref(0)
const confirmDialogElement = ref(null), cancelConfirmButton = ref(null)
const confirmDialog = ref({ open: false, title: '', description: '', confirmLabel: 'Move to trash' })
const { sectionEnabled, setSectionEnabled } = useSchoolSettings()
const filters = ref({ class_id: '', academic_year_id: '', status: '' })
const pagination = ref({ current_page: 1, last_page: 1, from: 0, to: 0, total: 0 })
const TONES = [['#e3f7ec', '#1e9e5a'], ['#e3edff', '#2f6fe4'], ['#eee8ff', '#7c4dff'], ['#fff2d6', '#d98a00'], ['#dcf6f3', '#0f9d94'], ['#ffe5ec', '#e0446b'], ['#e8edf6', '#52617d']]
const toneVars = (key) => {
  const tone = typeof key === 'string' ? ({ green: 0, blue: 1, violet: 2, gold: 3, teal: 4, rose: 5, slate: 6 })[key] : Math.abs(Number(key) || 0) % TONES.length
  const [bg, fg] = TONES[tone ?? 0]
  return { '--t-bg': bg, '--t-fg': fg }
}
const initialsOf = (name) => String(name || '?').trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase()
const activeOnPage = computed(() => items.value.filter(student => String(student.status).toLowerCase() === 'active').length)
const summaryCards = computed(() => [
  { label: inTrash.value ? 'In trash' : 'Total students', value: pagination.value.total, tone: 'blue', icon: UsersRound },
  { label: 'Shown on this page', value: items.value.length, tone: 'violet', icon: Eye },
  { label: 'Active on this page', value: activeOnPage.value, tone: 'green', icon: UserPlus },
  { label: 'Inactive on this page', value: items.value.length - activeOnPage.value, tone: 'rose', icon: Trash2 },
])
const visibleColumns = ref(columns.map(column => column.key)), sort = ref({ field: 'id', direction: 'desc' })
let searchTimer, pendingConfirmation = null, previousFocusElement = null

const allSelected = computed(() => items.value.length > 0 && items.value.every(student => selected.value.includes(student.id)))
const partiallySelected = computed(() => items.value.some(student => selected.value.includes(student.id)) && !allSelected.value)
const visibleColumnCount = computed(() => visibleColumns.value.length)
const tableColumnCount = computed(() => 3 + visibleColumnCount.value)
const pageNumbers = computed(() => {
  const last = pagination.value.last_page || 1
  const count = Math.min(5, last)
  const start = Math.max(1, Math.min(pagination.value.current_page - 2, last - count + 1))
  return Array.from({ length: count }, (_, index) => start + index)
})

function queryParams(includePage = true) {
  const params = { per_page: perPage.value, sort_by: sort.value.field, sort_direction: sort.value.direction }
  if (includePage) params.page = page.value
  if (search.value.trim()) params.search = search.value.trim()
  for (const key of ['class_id', 'academic_year_id', 'status']) {
    if (filters.value[key]) params[key] = filters.value[key]
  }
  if (inTrash.value) params.trashed = 1
  return params
}

async function loadPage(nextPage = 1) {
  page.value = nextPage
  const currentRequest = ++requestNumber.value
  loading.value = true
  message.value = ''
  try {
    const response = await api.get('/students', { params: queryParams() })
    if (currentRequest !== requestNumber.value) return
    items.value = response.data.data || []
    Object.assign(pagination.value, {
      current_page: response.data.current_page || 1,
      last_page: response.data.last_page || 1,
      from: response.data.from || 0,
      to: response.data.to || 0,
      total: response.data.total || 0,
    })
  } catch (error) {
    if (currentRequest !== requestNumber.value) return
    items.value = []
    Object.assign(pagination.value, { current_page: 1, last_page: 1, from: 0, to: 0, total: 0 })
    showMessage(error.response?.data?.message || 'Student records could not be loaded.', true)
  } finally {
    if (currentRequest === requestNumber.value) loading.value = false
  }
}

function showMessage(text, isError = false) { message.value = text; messageIsError.value = isError }
function columnVisible(key) { return visibleColumns.value.includes(key) }
function resetColumns() { visibleColumns.value = columns.map(column => column.key) }
function sortIcon(field) { return sort.value.field !== field ? ArrowUpDown : sort.value.direction === 'asc' ? ArrowUp : ArrowDown }
function ariaSort(field) { return sort.value.field !== field ? 'none' : sort.value.direction === 'asc' ? 'ascending' : 'descending' }
function sortColumn(field) { if (sort.value.field === field) sort.value.direction = sort.value.direction === 'asc' ? 'desc' : 'asc'; else { sort.value.field = field; sort.value.direction = 'asc' }; selected.value = []; loadPage(1) }
function isSelected(id) { return selected.value.includes(id) }
function toggleStudent(id, checked) { selected.value = checked ? [...new Set([...selected.value, id])] : selected.value.filter(value => value !== id) }
function toggleAll(checked) {
  const ids = new Set(items.value.map(student => student.id))
  selected.value = checked ? [...new Set([...selected.value, ...ids])] : selected.value.filter(id => !ids.has(id))
}
function applyFilters() { selected.value = []; loadPage(1) }
function clearFilters() { search.value = ''; filters.value = { class_id: '', academic_year_id: '', status: '' }; selected.value = []; loadPage(1) }
function changePerPage() { selected.value = []; loadPage(1) }
function setView(trash) { inTrash.value = trash; selected.value = []; items.value = []; Object.assign(pagination.value, { current_page: 1, last_page: 1, from: 0, to: 0, total: 0 }); loadPage(1) }
function onSearch() { clearTimeout(searchTimer); searchTimer = setTimeout(() => { selected.value = []; loadPage(1) }, 300) }
function yearName(id) { return years.value.find(year => String(year.id) === String(id))?.name || '—' }

function downloadBlob(blob, filename) {
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  document.body.appendChild(link)
  link.click()
  link.remove()
  URL.revokeObjectURL(url)
}
function downloadTemplate() {
  const headers = ['name', 'class_id', 'student_id', 'academic_year_id', ...(sectionEnabled.value ? ['section_id'] : []), 'roll_no', 'gender', 'status', 'guardian__father_name', 'guardian__father_phone']
  downloadBlob(new Blob(['\uFEFF' + headers.join(',') + '\r\n'], { type: 'text/csv;charset=utf-8' }), 'students-import-template.csv')
}
function openImport() { importInput.value?.click() }
async function importCsv(event) {
  const file = event.target.files?.[0]
  if (!file) return
  const formData = new FormData()
  formData.append('file', file)
  importing.value = true
  showMessage('Importing student records...')
  try {
    const response = await api.post('/students/import', formData)
    selected.value = []
    showMessage(`${response.data.imported} student(s) imported successfully.`)
    await loadPage(1)
  } catch (error) {
    const errors = error.response?.data?.errors
    const details = Array.isArray(errors) ? errors.slice(0, 4).map(item => `Row ${item.row}: ${item.message}`).join(' ') : ''
    showMessage(details || error.response?.data?.message || 'CSV import failed.', true)
  } finally {
    importing.value = false
    event.target.value = ''
  }
}
async function exportCsv() {
  exporting.value = true
  try {
    const response = await api.get('/students/export', { params: { ...queryParams(false), trashed: inTrash.value ? 1 : undefined }, responseType: 'blob' })
    downloadBlob(response.data, inTrash.value ? 'students-trash.csv' : 'students.csv')
    showMessage('CSV export downloaded.')
  } catch {
    showMessage('CSV export could not be prepared.', true)
  } finally {
    exporting.value = false
  }
}
function requestConfirmation(options) {
  return new Promise(resolve => { previousFocusElement = document.activeElement; pendingConfirmation = resolve; confirmDialog.value = { open: true, ...options }; nextTick(() => cancelConfirmButton.value?.focus()) })
}
function resolveConfirmation(confirmed) {
  confirmDialog.value.open = false
  const resolve = pendingConfirmation
  pendingConfirmation = null
  if (resolve) resolve(confirmed)
  nextTick(() => previousFocusElement?.focus?.())
}
function handleConfirmKeydown(event) {
  if (event.key === 'Escape') { event.preventDefault(); resolveConfirmation(false); return }
  if (event.key !== 'Tab') return
  const buttons = confirmDialogElement.value?.querySelectorAll('button:not([disabled])')
  if (!buttons?.length) return
  const first = buttons[0], last = buttons[buttons.length - 1]
  if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus() }
  else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus() }
}
async function deleteStudent(student) {
  if (!await requestConfirmation({ title: 'Move student to trash?', description: `${student.name} will be moved to Trash. You can restore this student later.`, confirmLabel: 'Move to trash' })) return
  try {
    await api.delete(`/students/${student.id}`)
    selected.value = selected.value.filter(id => id !== student.id)
    showMessage(`${student.name} moved to trash.`)
    await loadPage(items.value.length === 1 && page.value > 1 ? page.value - 1 : page.value)
  } catch (error) {
    showMessage(error.response?.data?.message || 'Student could not be moved to trash.', true)
  }
}
async function deleteSelected() {
  if (!selected.value.length || !await requestConfirmation({ title: `Move ${selected.value.length} students to trash?`, description: `The ${selected.value.length} selected student records can be restored later.`, confirmLabel: 'Move to trash' })) return
  const currentPageIds = new Set(items.value.map(student => student.id))
  const currentPageDeleteCount = selected.value.filter(id => currentPageIds.has(id)).length
  try {
    const response = await api.post('/students/trash', { ids: [...selected.value] })
    const count = response.data.deleted || 0
    selected.value = []
    showMessage(`${count} student(s) moved to trash.`)
    await loadPage(currentPageDeleteCount === items.value.length && page.value > 1 ? page.value - 1 : page.value)
  } catch (error) {
    showMessage(error.response?.data?.message || 'Some selected students could not be moved to trash.', true)
    await loadPage(page.value)
  }
}
async function restoreStudent(student) {
  try {
    await api.post(`/students/${student.id}/restore`)
    showMessage(`${student.name} restored.`)
    await loadPage(items.value.length === 1 && page.value > 1 ? page.value - 1 : page.value)
  } catch (error) {
    showMessage(error.response?.data?.message || 'Student could not be restored.', true)
  }
}
async function restoreSelected() {
  if (!selected.value.length) return
  try {
    const response = await api.post('/students/restore', { ids: [...selected.value] })
    selected.value = []
    showMessage(`${response.data.restored || 0} student(s) restored.`)
    await loadPage(1)
  } catch (error) {
    showMessage(error.response?.data?.message || 'Selected students could not be restored.', true)
  }
}
const failedPhotos = reactive({})
const PORTAL_PASSWORD_MIN_LENGTH = 12
async function linkPortal(student) {
  const email = await promptDialog({ title: 'Link existing guardian login', message: `Link ${student.name} to a guardian who already has a portal login (for example, a sibling's parent).`, label: 'Guardian login email', type: 'email', placeholder: 'guardian@example.com', confirmText: 'Link login' })
  if (!email) return
  try {
    const response = await api.post(`/portal/students/${student.id}/link-user`, { email })
    showMessage(`${student.name} is now linked to ${response.data.user.email}.`)
  } catch (error) {
    const errors = Object.values(error.response?.data?.errors || {}).flat()
    showMessage(errors.length ? errors.join(' ') : error.response?.data?.message || 'The guardian login could not be linked.', true)
  }
}
async function createPortal(student) {
  const email = await promptDialog({ title: 'Create guardian portal', message: `Create a portal login for ${student.name}'s guardian.`, label: 'Guardian email', type: 'email', placeholder: 'guardian@example.com' })
  if (!email) return
  const password = await promptDialog({ title: 'Choose a password', label: 'Private password', type: 'password', hint: `At least ${PORTAL_PASSWORD_MIN_LENGTH} characters.`, confirmText: 'Create portal' })
  if (!password) return
  if (password.length < PORTAL_PASSWORD_MIN_LENGTH) {
    showMessage(`The portal password must be at least ${PORTAL_PASSWORD_MIN_LENGTH} characters long.`, true)
    return
  }
  try {
    const response = await api.post(`/portal/students/${student.id}/user`, { email, password })
    showMessage(`Portal created for ${response.data.user.email}.`)
  } catch (error) {
    const errors = Object.values(error.response?.data?.errors || {}).flat()
    showMessage(errors.length ? errors.join(' ') : error.response?.data?.message || 'Student portal could not be created.', true)
  }
}

onMounted(async () => {
  try { const saved = JSON.parse(localStorage.getItem('schoolerp.students.visibleColumns') || 'null'); if (Array.isArray(saved)) visibleColumns.value = columns.map(column => column.key).filter(key => saved.includes(key)) } catch {}
  try {
    const response = await api.get('/students/filter-options')
    classes.value = response.data.classes || []
    years.value = response.data.years || []
    setSectionEnabled(response.data.section_enabled ?? true)
  } catch {
    showMessage('Class and session filters could not be loaded.', true)
  }
  await loadPage(1)
})
onBeforeUnmount(() => { clearTimeout(searchTimer); requestNumber.value++ })
watch(visibleColumns, value => { try { localStorage.setItem('schoolerp.students.visibleColumns', JSON.stringify(value)) } catch {} }, { deep: true })
</script>

<style scoped>
.students-page { width: 100%; margin: 0; padding-bottom: 30px; }
.students-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 19px; }
.students-eyebrow { margin: 0 0 6px; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.students-heading h1 { margin: 0; color: var(--ink-strong); font-size: clamp(1.5rem, 3vw, 1.9rem); letter-spacing: -.045em; }
.students-intro { margin: 6px 0 0; color: var(--muted); font-size:.875rem; }
.students-heading-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; }
.students-heading-actions button, .new-student-link { display: inline-flex; min-height: 38px; align-items: center; gap: 6px; padding: 8px 12px; font-size:.875rem; text-decoration: none; }
.new-student-link { border-radius: 11px; background: var(--green); box-shadow: 0 5px 14px rgba(20,116,97,.15); color: #fff; font-weight: 700; }
.new-student-link:hover { background: var(--green-deep); color: #fff; }
.visually-hidden { position: absolute; width: 1px; height: 1px; padding: 0; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; clip-path: inset(50%); }
.students-tabs { display: flex; gap: 5px; margin-bottom: 14px; padding: 4px; border: 1px solid var(--line); border-radius: 13px; background: #f2f6f3; }
.students-tabs button { display: inline-flex; min-height: 36px; align-items: center; gap: 6px; padding: 7px 12px; border: 0 !important; border-radius: 9px; background: transparent !important; box-shadow: none !important; color: #62736f !important; font-size:.875rem; }
.students-tabs button.selected { background: #fff !important; color: var(--green-deep) !important; box-shadow: 0 1px 4px rgba(20,60,50,.1) !important; }
.students-message { margin: 0 0 12px; padding: 10px 13px; border: 1px solid #d8e8df; border-radius: 11px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 600; }
.students-message.message-error { border-color: #f0d8d8; background: #fff5f4; color: #a33b35; }
.students-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; margin-bottom: 12px; padding: 13px; border: 1px solid var(--line); border-radius: 15px; background: #fff; }
.student-search { display: flex; min-width: min(280px,100%); min-height: 39px; flex: 1 1 260px; align-items: center; gap: 8px; padding: 0 10px; border: 1px solid #dce6e1; border-radius: 10px; color: #788984; }
.student-search input { width: 100%; min-height: 35px; margin: 0; padding: 6px 0; border: 0; background: transparent; box-shadow: none; font-size:.875rem; }
.students-tools > .smart-select { width: auto; min-width: 140px; flex: 1 1 160px; }
.students-tools select { min-height: 39px; width: auto; min-width: 130px; margin: 0; padding: 7px 28px 7px 10px; border: 1px solid #dce6e1; border-radius: 10px; background: #fff; color: #405654; font-size:.875rem; }
.clear-student-filters { min-height: 36px; padding: 6px 9px; border: 0 !important; background: transparent !important; box-shadow: none !important; color: var(--green-deep) !important; font-size:.875rem; }
.student-bulk-toolbar { display: flex; align-items: center; gap: 10px; margin: 0 0 10px; padding: 9px 12px; border: 1px solid #dce8e1; border-radius: 11px; background: var(--green-pale); color: #45605b; font-size:.875rem; font-weight: 700; }
.student-bulk-toolbar button { min-height: 34px; padding: 7px 10px; font-size:.875rem; }
.student-danger { border-color: #f0d8d8 !important; background: #fff5f4 !important; box-shadow: none !important; color: #a33b35 !important; }
.student-column-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 0 0 9px; color: var(--muted); font-size:.875rem; }
.student-column-menu { position: relative; z-index: 5; }
.student-column-menu summary { display: inline-flex; min-height: 34px; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid var(--line); border-radius: 9px; background: #fff; color: #405654; cursor: pointer; font-size:.875rem; font-weight: 700; list-style: none; }
.student-column-menu summary::-webkit-details-marker { display: none; }
.student-column-panel { position: absolute; top: calc(100% + 7px); right: 0; display: grid; width: 220px; gap: 2px; padding: 9px; border: 1px solid var(--line); border-radius: 13px; background: #fff; box-shadow: 0 14px 35px rgba(28,54,45,.16); }
.student-column-panel label { display: flex; min-height: 34px; align-items: center; gap: 9px; padding: 5px 7px; border-radius: 8px; color: #405654; cursor: pointer; font-size:.875rem; }
.student-column-panel input { width: 15px; min-width: 15px; height: 15px; min-height: 15px; margin: 0; accent-color: var(--green); }
.student-reset-columns { min-height: 32px; margin-top: 5px; padding: 6px 8px; border: 0 !important; border-top: 1px solid #edf1ef !important; border-radius: 0; background: #fff !important; box-shadow: none !important; color: var(--green-deep) !important; font-size:.875rem; text-align: left; }
.student-table-frame { overflow: hidden; border: 1px solid var(--line); border-radius: 16px; background: #fff; box-shadow: var(--shadow-sm); }
.student-table-scroll { overflow-x: auto; }
.student-page-size :deep(.smart-select-menu) { top: auto; bottom: calc(100% + 5px); min-width: 84px; }
.student-table { width: 100%; min-width: 970px; margin: 0; border: 0 !important; border-radius: 0; box-shadow: none; border-collapse: separate; border-spacing: 0; }
.student-table th { padding: 12px 13px !important; border-bottom: 1px solid var(--line); background: #edf4f1 !important; color: #546b65 !important; font-size:.875rem !important; letter-spacing: .07em; }
.student-table td { padding: 11px 13px !important; border-bottom: 1px solid #edf1ef; color: #435755; font-size:.875rem; vertical-align: middle; }
.student-table tbody tr:nth-child(even) td { background: #f7faf8 !important; }
.student-table tbody tr:hover td { background: var(--green-pale) !important; }
.student-table tbody tr:last-child td { border-bottom: 0; }
.student-checkbox-col { width: 40px; text-align: center; }
.student-checkbox-col input { margin: 0; }
.student-sort-button { display: inline-flex; min-height: 20px; align-items: center; gap: 6px; padding: 0; border: 0 !important; border-radius: 0; background: transparent !important; box-shadow: none !important; color: #546b65 !important; font-size: inherit; font-weight: inherit; letter-spacing: inherit; text-align: left; text-transform: inherit; white-space: nowrap; }
.student-sort-button :deep(svg) { color: #82938d; }
.student-name { display: block; color: var(--ink-strong); font-size:.875rem; }
.student-subline { display: block; margin-top: 4px; color: var(--muted); font-size:.875rem; }
.student-status { display: inline-flex; padding: 4px 8px; border: 1px solid #d8e8df; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 750; text-transform: capitalize; }
.student-status-inactive { border-color: #e5e4df; background: #f3f3ef; color: #71726b; }
.student-row-actions { display: flex; justify-content: flex-end; gap: 5px; }
.student-row-icon { display: inline-flex; width: 30px; min-width: 30px; height: 30px; min-height: 30px; flex: 0 0 30px; align-items: center; justify-content: center; padding: 0; border: 1px solid #dce6e1; border-radius: 9px; background: #f6f9f7; color: var(--green-deep); cursor: pointer; text-decoration: none; }
.student-danger-icon { border-color: #f0d8d8 !important; background: #fff5f4 !important; color: #a33b35 !important; }
.student-restore-icon { border-color: #d8e8df !important; background: var(--green-pale) !important; color: var(--green-deep) !important; }
.student-action-col { width: 150px; text-align: right; }
.student-table-state { height: 130px; color: var(--muted) !important; text-align: center; }
.student-table-footer { display: flex; min-height: 57px; align-items: center; justify-content: space-between; gap: 15px; padding: 10px 14px; border-top: 1px solid var(--line); background: #fff; color: #667975; font-size:.875rem; }
.student-page-size, .student-pagination { display: flex; align-items: center; gap: 8px; }
.student-page-size label { margin: 0; font-size:.875rem; }
.student-page-size .smart-select { width: auto; min-width: 68px; }
.student-pagination button { display: grid; width: 31px; min-width: 31px; min-height: 31px; place-items: center; padding: 0; border: 1px solid #dce6e1 !important; border-radius: 8px; background: #fff !important; box-shadow: none !important; color: #405654 !important; }
.student-pagination button.student-page-number { width: auto; min-width: 31px; padding: 0 8px; font-size:.875rem; }
.student-pagination button.student-page-number.current { border-color: var(--green) !important; background: var(--green) !important; color: #fff !important; }
.student-pagination button:disabled { opacity: .4; }
@media (max-width: 760px) {
  .students-heading { align-items: flex-start; flex-direction: column; }
  .students-heading-actions { justify-content: flex-start; }
  .student-table-footer { align-items: flex-start; flex-direction: column; }
  .student-pagination { flex-wrap: wrap; align-self: flex-end; }
}
.student-confirm-overlay { position: fixed; z-index: 1200; inset: 0; display: grid; place-items: center; padding: 20px; background: rgba(18,34,30,.48); backdrop-filter: blur(5px); }
.student-confirm-dialog { width: min(430px,100%); padding: 26px; border: 1px solid rgba(218,229,223,.95); border-radius: 22px; background: #fff; box-shadow: 0 26px 80px rgba(15,39,32,.24); outline: 0; }
.student-confirm-icon { display: grid; width: 48px; height: 48px; place-items: center; border: 1px solid #f1d6d4; border-radius: 15px; background: #fff3f2; color: #a33b35; }
.student-confirm-eyebrow { margin: 19px 0 5px; color: var(--muted); font-size:.875rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
.student-confirm-dialog h2 { margin: 0; color: var(--ink-strong); font-size: 1.25rem; letter-spacing: -.035em; }
.student-confirm-description { margin: 9px 0 23px; color: #687975; font-size:.875rem; line-height: 1.6; }
.student-confirm-actions { display: flex; justify-content: flex-end; gap: 9px; }
.student-confirm-actions button { min-height: 41px; padding: 9px 15px; color: #fff !important; font-size:.875rem; }
.student-confirm-actions .student-confirm-cancel { border-color: var(--line) !important; background: #fff !important; box-shadow: none !important; color: #405654 !important; }
.student-confirm-actions .student-confirm-accept { border-color: #a33b35 !important; background: #a33b35 !important; }
@media (max-width: 560px) { .student-confirm-dialog { padding: 21px; } .student-confirm-actions { display: grid; grid-template-columns: 1fr; } .student-confirm-actions button { width: 100%; } }
</style>

<style>
/* Light, colorful students list. */
html body .students-page .stu-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin: 0 0 14px; }
html body .students-page .stu-stat { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid color-mix(in srgb, var(--t-fg) 16%, #fff); border-radius: var(--card-radius, 12px); background: linear-gradient(145deg, var(--t-bg), #fff 130%); transition: transform .2s ease, box-shadow .2s ease; }
html body .students-page .stu-stat:hover { transform: translateY(-2px); box-shadow: 0 14px 24px -20px var(--t-fg); }
.stu-stat-icon { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 10px; background: #fff; color: var(--t-fg); box-shadow: 0 6px 12px -8px var(--t-fg); }
.stu-stat span:not(.stu-stat-icon) { display: block; color: #5b6784; font-size: .875rem; }
.stu-stat strong { display: block; color: var(--t-fg); font-size: 1.5rem; line-height: 1.1; }
html body .students-page .students-tools { border: 1px solid #e3ebfa; border-radius: var(--card-radius, 12px); background: linear-gradient(120deg, #f3f7ff, #fbf6ff); }
html body .students-page .student-table-frame { border: 1px solid #e3ebfa; background: #fff; box-shadow: 0 12px 28px -24px rgba(50, 70, 140, .5); }
html body .students-page .student-table-frame .student-table thead th { background: linear-gradient(120deg, #eaf1ff, #f3ecff) !important; color: #3b4a78 !important; border: 0 !important; }
html body .students-page .student-table-frame .student-table thead th button, html body .students-page .student-table-frame .student-table thead th svg { color: #3b4a78 !important; }
html body .students-page .student-table tbody tr:hover td { background: #f6f8ff !important; }
html body .students-page .student-table tbody tr:nth-child(even) td { background: #fff; }
.stu-cell { display: flex; align-items: center; gap: 12px; }
.stu-avatar { overflow: hidden; }
.stu-avatar img { width: 100%; height: 100%; object-fit: cover; }
.stu-avatar { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 50%; background: var(--t-bg); color: var(--t-fg); font-size: .875rem; font-weight: 800; box-shadow: inset 0 0 0 2px color-mix(in srgb, var(--t-fg) 22%, transparent); }
.stu-class { display: inline-block; padding: 3px 12px; border-radius: 999px; background: var(--t-bg); color: var(--t-fg); font-size: .875rem; font-weight: 700; }
html body .students-page .student-status { border-radius: 999px; font-weight: 700; }
html body .students-page .student-status-active { border: 1px solid #bfeccf; background: #e3f7ec; color: #1e9e5a; }
html body .students-page .student-status-inactive { border: 1px solid #ffc9d6; background: #ffe5ec; color: #e0446b; }
html body .students-page .student-row-icon { border: 0 !important; border-radius: 10px; background: #e3edff !important; color: #2f6fe4 !important; }
html body .students-page .student-row-icon:nth-child(2) { background: #fff2d6 !important; color: #d98a00 !important; }
html body .students-page .student-row-icon:nth-child(3) { background: #ffe5ec !important; color: #e0446b !important; }
html body .students-page .student-row-icon:nth-child(4) { background: #eee8ff !important; color: #7c4dff !important; }
html body .students-page .student-row-icon:nth-child(5) { background: #dcf6f3 !important; color: #0f9d94 !important; }
html body .students-page .student-row-icon:hover { transform: translateY(-2px); filter: brightness(.97); }
@media (max-width: 900px) { html body .students-page .stu-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
