<template>
  <main class="teachers-page">
    <header class="teachers-heading">
      <div><p class="teachers-eyebrow">Faculty records</p><h1>{{ inTrash ? 'Deleted teachers' : 'All teachers' }}</h1><p class="teachers-intro">Search, filter and manage teacher profiles.</p></div>
      <div class="teachers-heading-actions">
        <button v-if="!inTrash" class="btn-secondary" type="button" @click="downloadTemplate"><FileDown :size="15" /> CSV template</button>
        <button v-if="!inTrash" type="button" @click="openImport"><FileUp :size="15" /> Import CSV</button>
        <button class="btn-secondary" type="button" :disabled="exporting || !pagination.total" @click="exportCsv"><Download :size="15" /> {{ exporting ? 'Preparing…' : 'Export CSV' }}</button>
        <RouterLink v-if="!inTrash" to="/admin/teachers/register" class="new-teacher-link"><Plus :size="15" /> New teacher</RouterLink>
        <input ref="importInput" class="visually-hidden" type="file" accept=".csv,text/csv" @change="importCsv">
      </div>
    </header>

    <div class="teachers-tabs" role="tablist" aria-label="Teacher records">
      <button type="button" role="tab" :aria-selected="!inTrash" :class="{ selected: !inTrash }" @click="setView(false)"><UsersRound :size="15" /> Active teachers</button>
      <button type="button" role="tab" :aria-selected="inTrash" :class="{ selected: inTrash }" :disabled="!softDeleteReady" @click="setView(true)"><Trash2 :size="15" /> Trash</button>
    </div>

    <section class="stu-stats" aria-label="Teacher summary">
      <article v-for="card in summaryCards" :key="card.label" class="stu-stat" :style="toneVars(card.tone)">
        <span class="stu-stat-icon"><component :is="card.icon" :size="18" /></span>
        <div><span>{{ card.label }}</span><strong><CountUp :value="card.value" /></strong></div>
      </article>
    </section>

    <p v-if="message" class="teachers-message" :class="{ 'message-error': messageIsError }" role="status">{{ message }}</p>

    <section class="teachers-tools" aria-label="Search and filter teachers">
      <label class="teacher-search"><Search :size="17" /><input v-model="search" type="search" placeholder="Search name, email, phone or designation" @input="onSearch"></label>
      <SmartSelect v-model="filters.designation" :options="designations" :empty-label="optionsLoaded ? 'All designations' : 'Loading designations…'" :disabled="!optionsLoaded" aria-label="Filter by designation" compact />
      <SmartSelect v-model="filters.status" :options="[{ value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }]" empty-label="All statuses" aria-label="Filter by status" compact />
      <button type="button" class="clear-teacher-filters" @click="clearFilters">Clear filters</button>
    </section>

    <div v-if="selected.length" class="teacher-bulk-toolbar">
      <span>{{ selected.length }} selected</span>
      <button v-if="inTrash" type="button" @click="restoreSelected"><RotateCcw :size="15" /> Restore selected</button>
      <button v-else type="button" class="teacher-danger" :disabled="!softDeleteReady" @click="deleteSelected"><Trash2 :size="15" /> Move selected to trash</button>
    </div>

    <div class="teacher-column-toolbar">
      <span>{{ visibleColumnCount }} of {{ columns.length }} columns shown</span>
      <details class="teacher-column-menu"><summary><Columns3 :size="15" /> Columns</summary><div class="teacher-column-panel"><label v-for="column in columns" :key="column.key"><input v-model="visibleColumns" type="checkbox" :value="column.key">{{ column.label }}</label><button type="button" class="teacher-reset-columns" @click="resetColumns">Reset columns</button></div></details>
    </div>

    <div class="teacher-table-frame"><div class="teacher-table-scroll">
      <table class="teacher-table">
        <thead><tr>
          <th class="teacher-checkbox-col"><input type="checkbox" :checked="allSelected" :indeterminate="partiallySelected" aria-label="Select all teachers on this page" @change="toggleAll($event.target.checked)"></th>
          <th>No.</th>
          <th v-if="columnVisible('name')" :aria-sort="ariaSort('name')"><button type="button" class="teacher-sort-button" @click="sortColumn('name')">Name <component :is="sortIcon('name')" :size="14" /></button></th>
          <th v-if="columnVisible('email')" :aria-sort="ariaSort('email')"><button type="button" class="teacher-sort-button" @click="sortColumn('email')">Email <component :is="sortIcon('email')" :size="14" /></button></th>
          <th v-if="columnVisible('phone')" :aria-sort="ariaSort('phone')"><button type="button" class="teacher-sort-button" @click="sortColumn('phone')">Phone <component :is="sortIcon('phone')" :size="14" /></button></th>
          <th v-if="columnVisible('designation')" :aria-sort="ariaSort('designation')"><button type="button" class="teacher-sort-button" @click="sortColumn('designation')">Designation <component :is="sortIcon('designation')" :size="14" /></button></th>
          <th v-if="columnVisible('qualification')">Qualification</th>
          <th v-if="columnVisible('salary')" :aria-sort="ariaSort('salary')"><button type="button" class="teacher-sort-button" @click="sortColumn('salary')">Salary <component :is="sortIcon('salary')" :size="14" /></button></th>
          <th v-if="columnVisible('joining_date')" :aria-sort="ariaSort('joining_date')"><button type="button" class="teacher-sort-button" @click="sortColumn('joining_date')">Joining date <component :is="sortIcon('joining_date')" :size="14" /></button></th>
          <th v-if="columnVisible('status')" :aria-sort="ariaSort('status')"><button type="button" class="teacher-sort-button" @click="sortColumn('status')">Status <component :is="sortIcon('status')" :size="14" /></button></th>
          <th class="teacher-action-col">Actions</th>
        </tr></thead>
        <tbody v-if="loading"><tr><td :colspan="tableColumnCount" class="teacher-table-state">Loading teacher records…</td></tr></tbody>
        <tbody v-else-if="items.length">
          <tr v-for="(teacher,index) in items" :key="teacher.id">
            <td class="teacher-checkbox-col"><input type="checkbox" :checked="isSelected(teacher.id)" :aria-label="`Select ${teacher.name}`" @change="toggleTeacher(teacher.id,$event.target.checked)"></td>
            <td>{{ (pagination.from || 1) + index }}</td>
            <td v-if="columnVisible('name')"><div class="stu-cell"><span class="stu-avatar" :style="toneVars(teacher.id)"><img v-if="teacher.photo && !failedPhotos[teacher.id]" :src="mediaUrl(teacher.photo)" :alt="teacher.name" loading="lazy" @error="failedPhotos[teacher.id] = true"><template v-else>{{ initialsOf(teacher.name) }}</template></span><div><b class="teacher-name">{{ teacher.name }}</b><small v-if="teacher.nid" class="teacher-subline">NID {{ teacher.nid }}</small></div></div></td>
            <td v-if="columnVisible('email')">{{ teacher.email || '—' }}</td>
            <td v-if="columnVisible('phone')">{{ teacher.phone || '—' }}</td>
            <td v-if="columnVisible('designation')"><span v-if="teacher.designation" class="stu-class" :style="toneVars(hashOf(teacher.designation))">{{ teacher.designation }}</span><template v-else>—</template></td>
            <td v-if="columnVisible('qualification')">{{ teacher.qualification || '—' }}</td>
            <td v-if="columnVisible('salary')">{{ teacher.salary == null ? '—' : money(teacher.salary) }}</td>
            <td v-if="columnVisible('joining_date')">{{ dateValue(teacher.joining_date) }}</td>
            <td v-if="columnVisible('status')"><span class="teacher-status" :class="`teacher-status-${String(teacher.status || 'unknown').toLowerCase()}`">{{ teacher.status || 'Unknown' }}</span></td>
            <td class="teacher-action-col"><div class="teacher-row-actions">
              <template v-if="!inTrash">
                <RouterLink :to="`/admin/teachers/view/${teacher.id}`" class="teacher-row-icon" :aria-label="`View ${teacher.name}`" title="View"><Eye :size="15" /></RouterLink>
                <RouterLink :to="`/admin/teachers/edit/${teacher.id}`" class="teacher-row-icon" :aria-label="`Edit ${teacher.name}`" title="Edit"><Pencil :size="15" /></RouterLink>
                <button type="button" class="teacher-row-icon teacher-danger-icon" :disabled="!softDeleteReady" :aria-label="`Move ${teacher.name} to trash`" title="Move to trash" @click="deleteTeacher(teacher)"><Trash2 :size="15" /></button>
              </template>
              <button v-else type="button" class="teacher-row-icon teacher-restore-icon" :aria-label="`Restore ${teacher.name}`" title="Restore teacher" @click="restoreTeacher(teacher)"><RotateCcw :size="15" /></button>
            </div></td>
          </tr>
        </tbody>
        <tbody v-else><tr><td :colspan="tableColumnCount" class="teacher-table-state">{{ inTrash ? 'Trash is empty.' : 'No teachers match these filters.' }}</td></tr></tbody>
      </table>
    </div>
    <footer class="teacher-table-footer">
      <div class="teacher-page-size"><label for="teacher-per-page">Rows per page</label><SmartSelect id="teacher-per-page" v-model="perPage" :options="[10, 25, 50, 100]" small @change="changePerPage" /><span>{{ pagination.from || 0 }}–{{ pagination.to || 0 }} of {{ pagination.total }}</span></div>
      <div class="teacher-pagination"><span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span><button type="button" aria-label="Previous page" :disabled="loading || pagination.current_page <= 1" @click="loadPage(pagination.current_page - 1)"><ChevronLeft :size="16" /></button><button v-for="pageNumber in pageNumbers" :key="pageNumber" type="button" class="teacher-page-number" :class="{ current: pageNumber === pagination.current_page }" :aria-label="`Go to page ${pageNumber}`" :aria-current="pageNumber === pagination.current_page ? 'page' : undefined" :disabled="loading" @click="loadPage(pageNumber)">{{ pageNumber }}</button><button type="button" aria-label="Next page" :disabled="loading || pagination.current_page >= pagination.last_page" @click="loadPage(pagination.current_page + 1)"><ChevronRight :size="16" /></button></div>
    </footer></div>

    <div v-if="confirmDialog.open" class="teacher-confirm-overlay" @click.self="resolveConfirmation(false)">
      <section ref="confirmDialogElement" class="teacher-confirm-dialog" :class="`confirm-${confirmDialog.kind}`" role="alertdialog" aria-modal="true" aria-labelledby="teacher-confirm-title" aria-describedby="teacher-confirm-description" tabindex="-1" @keydown="handleConfirmKeydown">
        <div class="teacher-confirm-icon"><Trash2 v-if="confirmDialog.kind === 'delete'" :size="21" /><RotateCcw v-else :size="21" /></div>
        <p class="teacher-confirm-eyebrow">Faculty records</p><h2 id="teacher-confirm-title">{{ confirmDialog.title }}</h2><p id="teacher-confirm-description" class="teacher-confirm-description">{{ confirmDialog.description }}</p>
        <div class="teacher-confirm-actions"><button ref="cancelConfirmButton" type="button" class="teacher-confirm-cancel" @click="resolveConfirmation(false)">Cancel</button><button type="button" class="teacher-confirm-accept" @click="resolveConfirmation(true)">{{ confirmDialog.confirmLabel }}</button></div>
      </section>
    </div>
  </main>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import api from '../../services/api'
import CountUp from '../../components/CountUp.vue'
import { mediaUrl } from '../../services/media'
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, Columns3, Download, Eye, FileDown, FileUp, Pencil, Plus, RotateCcw, Search, Trash2, UserPlus, UsersRound } from '@lucide/vue'

const columns = [
  { key: 'name', label: 'Name' }, { key: 'email', label: 'Email' }, { key: 'phone', label: 'Phone' },
  { key: 'designation', label: 'Designation' }, { key: 'qualification', label: 'Qualification' },
  { key: 'salary', label: 'Salary' }, { key: 'joining_date', label: 'Joining date' }, { key: 'status', label: 'Status' },
]
const items = ref([]), designations = ref([]), selected = ref([]), search = ref('')
const loading = ref(false), exporting = ref(false), inTrash = ref(false), optionsLoaded = ref(false), softDeleteReady = ref(false)
const perPage = ref(25), message = ref(''), messageIsError = ref(false), importInput = ref(null)
const visibleColumns = ref(columns.map(column => column.key))
const sort = reactive({ field: 'id', direction: 'desc' })
const filters = reactive({ designation: '', status: '' })
const pagination = reactive({ current_page: 1, last_page: 1, from: 0, to: 0, total: 0 })
const confirmDialogElement = ref(null), cancelConfirmButton = ref(null)
const confirmDialog = ref({ open: false, kind: 'delete', title: '', description: '', confirmLabel: 'Confirm' })
const page = ref(1), requestNumber = ref(0)
let searchTimer, pendingConfirmation = null, previousFocusElement = null

const failedPhotos = reactive({})
const TONES = [['#e3f7ec', '#1e9e5a'], ['#e3edff', '#2f6fe4'], ['#eee8ff', '#7c4dff'], ['#fff2d6', '#d98a00'], ['#dcf6f3', '#0f9d94'], ['#ffe5ec', '#e0446b'], ['#e8edf6', '#52617d']]
const toneVars = (key) => {
  const tone = typeof key === 'string' ? ({ green: 0, blue: 1, violet: 2, gold: 3, teal: 4, rose: 5, slate: 6 })[key] : Math.abs(Number(key) || 0) % TONES.length
  const [bg, fg] = TONES[tone ?? 0]
  return { '--t-bg': bg, '--t-fg': fg }
}
const hashOf = (text) => [...String(text)].reduce((sum, char) => sum + char.charCodeAt(0), 0)
const initialsOf = (name) => String(name || '?').trim().split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase()
const activeOnPage = computed(() => items.value.filter(teacher => String(teacher.status).toLowerCase() === 'active').length)
const summaryCards = computed(() => [
  { label: inTrash.value ? 'In trash' : 'Total teachers', value: pagination.total, tone: 'blue', icon: UsersRound },
  { label: 'Shown on this page', value: items.value.length, tone: 'violet', icon: Eye },
  { label: 'Active on this page', value: activeOnPage.value, tone: 'green', icon: UserPlus },
  { label: 'Inactive on this page', value: items.value.length - activeOnPage.value, tone: 'rose', icon: Trash2 },
])

const visibleColumnCount = computed(() => visibleColumns.value.length)
const tableColumnCount = computed(() => 3 + visibleColumnCount.value)
const allSelected = computed(() => items.value.length > 0 && items.value.every(item => selected.value.includes(item.id)))
const partiallySelected = computed(() => items.value.some(item => selected.value.includes(item.id)) && !allSelected.value)
const pageNumbers = computed(() => {
  const last = pagination.last_page || 1
  const count = Math.min(5, last)
  const start = Math.max(1, Math.min(pagination.current_page - 2, last - count + 1))
  return Array.from({ length: count }, (_, index) => start + index)
})

watch(visibleColumns, value => { try { localStorage.setItem('schoolerp.teachers.visibleColumns', JSON.stringify(value)) } catch {} }, { deep: true })

function queryParams(includePage = true) {
  const params = { per_page: perPage.value, sort_by: sort.field, sort_direction: sort.direction }
  if (includePage) params.page = page.value
  if (!optionsLoaded.value && includePage) params.with_filter_options = 1
  if (search.value.trim()) params.search = search.value.trim()
  if (filters.designation) params.designation = filters.designation
  if (filters.status) params.status = filters.status
  if (inTrash.value) params.trash = 1
  return params
}

async function loadPage(nextPage = 1) {
  page.value = nextPage
  const currentRequest = ++requestNumber.value
  loading.value = true
  message.value = ''
  try {
    const response = await api.get('/teachers', { params: queryParams() })
    if (currentRequest !== requestNumber.value) return
    items.value = response.data.data || []
    softDeleteReady.value = Boolean(response.data.soft_delete_ready)
    if (response.data.filter_options) {
      designations.value = response.data.filter_options.designations || []
      optionsLoaded.value = true
    }
    Object.assign(pagination, { current_page: response.data.current_page || 1, last_page: response.data.last_page || 1, from: response.data.from || 0, to: response.data.to || 0, total: response.data.total || 0 })
  } catch (error) {
    if (currentRequest !== requestNumber.value) return
    items.value = []
    if (error.response?.status === 409) softDeleteReady.value = false
    Object.assign(pagination, { current_page: 1, last_page: 1, from: 0, to: 0, total: 0 })
    showMessage(error.response?.data?.message || 'Teacher records could not be loaded.', true)
  } finally {
    if (currentRequest === requestNumber.value) loading.value = false
  }
}

function showMessage(text, isError = false) { message.value = text; messageIsError.value = isError }
function columnVisible(key) { return visibleColumns.value.includes(key) }
function resetColumns() { visibleColumns.value = columns.map(column => column.key) }
function sortIcon(field) { return sort.field !== field ? ArrowUpDown : sort.direction === 'asc' ? ArrowUp : ArrowDown }
function ariaSort(field) { return sort.field !== field ? 'none' : sort.direction === 'asc' ? 'ascending' : 'descending' }
function sortColumn(field) { if (sort.field === field) sort.direction = sort.direction === 'asc' ? 'desc' : 'asc'; else { sort.field = field; sort.direction = 'asc' }; selected.value = []; loadPage(1) }
function money(value) { return Number(value || 0).toLocaleString('en-BD', { maximumFractionDigits: 2 }) }
function dateValue(value) { return value ? String(value).slice(0, 10) : '—' }
function isSelected(id) { return selected.value.includes(id) }
function toggleTeacher(id, checked) { selected.value = checked ? [...new Set([...selected.value, id])] : selected.value.filter(value => value !== id) }
function toggleAll(checked) { const ids = new Set(items.value.map(item => item.id)); selected.value = checked ? [...new Set([...selected.value, ...ids])] : selected.value.filter(id => !ids.has(id)) }
function applyFilters() { selected.value = []; loadPage(1) }
function clearFilters() { search.value = ''; filters.designation = ''; filters.status = ''; selected.value = []; loadPage(1) }
function changePerPage() { selected.value = []; loadPage(1) }
function setView(trash) { if (trash && !softDeleteReady.value) { showMessage('Teacher trash needs the soft-delete migration first.', true); return }; inTrash.value = trash; selected.value = []; loadPage(1) }
function onSearch() { clearTimeout(searchTimer); searchTimer = setTimeout(() => { selected.value = []; loadPage(1) }, 300) }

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

async function deleteTeacher(teacher) {
  if (!await requestConfirmation({ kind: 'delete', title: 'Move teacher to trash?', description: `${teacher.name} will be moved to Trash. You can restore this teacher later.`, confirmLabel: 'Move to trash' })) return
  try { await api.delete('/teachers/' + teacher.id); selected.value = selected.value.filter(id => id !== teacher.id); showMessage(`${teacher.name} moved to trash.`); await loadPage(page.value) }
  catch (error) { showMessage(error.response?.data?.message || 'Teacher could not be moved to trash.', true) }
}
async function deleteSelected() {
  if (!selected.value.length) return
  const ids = [...selected.value]
  if (!await requestConfirmation({ kind: 'delete', title: `Move ${ids.length} teachers to trash?`, description: `The ${ids.length} selected teacher records can be restored later.`, confirmLabel: 'Move to trash' })) return
  try { await api.post('/teachers/trash', { ids }); selected.value = []; showMessage(`${ids.length} teacher(s) moved to trash.`); await loadPage(page.value) }
  catch (error) { showMessage(error.response?.data?.message || 'Selected teachers could not be moved to trash.', true) }
}
async function restoreTeacher(teacher) {
  if (!await requestConfirmation({ kind: 'restore', title: 'Restore this teacher?', description: `${teacher.name} will return to the active teacher list.`, confirmLabel: 'Restore teacher' })) return
  try { const response = await api.post(`/teachers/${teacher.id}/restore`); showMessage(response.data.restored ? `${teacher.name} restored.` : 'Teacher was not restored.', !response.data.restored); await loadPage(page.value) }
  catch (error) { showMessage(error.response?.data?.message || 'Teacher could not be restored.', true) }
}
async function restoreSelected() {
  if (!selected.value.length) return
  const ids = [...selected.value]
  if (!await requestConfirmation({ kind: 'restore', title: `Restore ${ids.length} teachers?`, description: `The ${ids.length} selected teacher records will return to the active list.`, confirmLabel: 'Restore teachers' })) return
  try { const response = await api.post('/teachers/restore', { ids }); selected.value = []; showMessage(`${response.data.restored || 0} teacher(s) restored.`); await loadPage(1) }
  catch (error) { showMessage(error.response?.data?.message || 'Selected teachers could not be restored.', true) }
}

function downloadBlob(blob, filename) { const url = URL.createObjectURL(blob); const link = document.createElement('a'); link.href = url; link.download = filename; document.body.appendChild(link); link.click(); link.remove(); URL.revokeObjectURL(url) }
async function exportCsv() {
  exporting.value = true
  try { const response = await api.get('/teachers/export', { params: queryParams(false), responseType: 'blob' }); downloadBlob(response.data, inTrash.value ? 'teachers-trash.csv' : 'teachers.csv'); showMessage('CSV export downloaded.') }
  catch { showMessage('CSV export could not be prepared.', true) }
  finally { exporting.value = false }
}
function downloadTemplate() { const headers = ['name','email','phone','nid','designation','qualification','salary','joining_date','address','status']; downloadBlob(new Blob(['\uFEFF' + headers.join(',') + '\r\n'], { type: 'text/csv;charset=utf-8' }), 'teachers-import-template.csv') }
function openImport() { importInput.value?.click() }
async function importCsv(event) {
  const file = event.target.files?.[0]
  if (!file) return
  const formData = new FormData(); formData.append('file', file)
  showMessage('Importing teacher records…')
  try { const response = await api.post('/teachers/import', formData); selected.value = []; showMessage(`${response.data.imported} teacher(s) imported successfully.`); await loadPage(1) }
  catch (error) { const errors = error.response?.data?.errors; const details = Array.isArray(errors) ? errors.slice(0, 4).map(item => `Row ${item.row}: ${item.message}`).join(' ') : ''; showMessage(details || error.response?.data?.message || 'CSV import failed.', true) }
  finally { event.target.value = '' }
}

onMounted(() => {
  try { const saved = JSON.parse(localStorage.getItem('schoolerp.teachers.visibleColumns') || 'null'); if (Array.isArray(saved)) visibleColumns.value = columns.map(column => column.key).filter(key => saved.includes(key)) } catch {}
  loadPage(1)
})
onBeforeUnmount(() => clearTimeout(searchTimer))
</script>

<style scoped>
.teachers-page { width: 100%; margin: 0; padding-bottom: 30px; }
.teachers-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-bottom: 19px; }
.teachers-eyebrow { margin: 0 0 6px; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.teachers-heading h1 { margin: 0; color: var(--ink-strong); font-size: clamp(1.5rem, 3vw, 1.9rem); letter-spacing: -.045em; }
.teachers-intro { margin: 6px 0 0; color: var(--muted); font-size:.875rem; }
.teachers-heading-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; }
.teachers-heading-actions button, .new-teacher-link { display: inline-flex; min-height: 38px; align-items: center; gap: 6px; padding: 8px 12px; font-size:.875rem; text-decoration: none; }
.new-teacher-link { border-radius: 11px; background: var(--green); box-shadow: 0 5px 14px rgba(20,116,97,.15); color: #fff; font-weight: 700; }
.visually-hidden { position: absolute; width: 1px; height: 1px; padding: 0; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; clip-path: inset(50%); }
.teachers-tabs { display: flex; gap: 5px; margin-bottom: 14px; padding: 4px; border: 1px solid var(--line); border-radius: 13px; background: #f2f6f3; }
.teachers-tabs button { display: inline-flex; min-height: 36px; align-items: center; gap: 6px; padding: 7px 12px; border: 0 !important; border-radius: 9px; background: transparent !important; box-shadow: none !important; color: #62736f !important; font-size:.875rem; }
.teachers-tabs button.selected { background: #fff !important; color: var(--green-deep) !important; box-shadow: 0 1px 4px rgba(20,60,50,.1) !important; }
.teachers-tabs button:disabled { opacity: .45; cursor: not-allowed; }
.teachers-message { margin: 0 0 12px; padding: 10px 13px; border: 1px solid #d8e8df; border-radius: 11px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 600; }
.teachers-message.message-error { border-color: #f0d8d8; background: #fff5f4; color: #a33b35; }
.teachers-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; margin-bottom: 12px; padding: 13px; border: 1px solid var(--line); border-radius: 15px; background: #fff; }
.teacher-search { display: flex; min-width: min(320px,100%); min-height: 39px; flex: 1 1 260px; align-items: center; gap: 8px; padding: 0 10px; border: 1px solid #dce6e1; border-radius: 10px; color: #788984; }
.teacher-search input { width: 100%; min-height: 35px; padding: 6px 0; border: 0; background: transparent; box-shadow: none; font-size:.875rem; }
.teachers-tools > .smart-select { width: auto; min-width: 135px; flex: 0 1 155px; }
.clear-teacher-filters { min-height: 36px; padding: 6px 9px; border: 0 !important; background: transparent !important; box-shadow: none !important; color: var(--green-deep) !important; font-size:.875rem; }
.teacher-bulk-toolbar { display: flex; align-items: center; gap: 10px; margin: 0 0 10px; padding: 9px 12px; border: 1px solid #dce8e1; border-radius: 11px; background: var(--green-pale); color: #45605b; font-size:.875rem; font-weight: 700; }
.teacher-bulk-toolbar button { min-height: 34px; padding: 7px 10px; font-size:.875rem; }
.teacher-bulk-toolbar :deep(svg) { margin-right: 5px; vertical-align: -3px; }
.teacher-danger { border-color: #f0d8d8 !important; background: #fff5f4 !important; box-shadow: none !important; color: #a33b35 !important; }
.teacher-column-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 0 0 9px; color: var(--muted); font-size:.875rem; }
.teacher-column-menu { position: relative; z-index: 5; }
.teacher-column-menu summary { display: inline-flex; min-height: 34px; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid var(--line); border-radius: 9px; background: #fff; color: #405654; cursor: pointer; font-size:.875rem; font-weight: 700; list-style: none; }
.teacher-column-menu summary::-webkit-details-marker { display: none; }
.teacher-column-panel { position: absolute; top: calc(100% + 7px); right: 0; display: grid; width: 220px; gap: 2px; padding: 9px; border: 1px solid var(--line); border-radius: 13px; background: #fff; box-shadow: 0 14px 35px rgba(28,54,45,.16); }
.teacher-column-panel label { display: flex; min-height: 34px; align-items: center; gap: 9px; padding: 5px 7px; border-radius: 8px; color: #405654; cursor: pointer; font-size:.875rem; }
.teacher-column-panel input { width: 15px; min-width: 15px; height: 15px; min-height: 15px; margin: 0; accent-color: var(--green); }
.teacher-reset-columns { min-height: 32px; margin-top: 5px; padding: 6px 8px; border: 0 !important; border-top: 1px solid #edf1ef !important; border-radius: 0; background: #fff !important; box-shadow: none !important; color: var(--green-deep) !important; font-size:.875rem; text-align: left; }
.teacher-table-frame { overflow: hidden; border: 1px solid var(--line); border-radius: 16px; background: #fff; box-shadow: var(--shadow-sm); }
.teacher-table-scroll { overflow-x: auto; }
.teacher-table { width: 100%; min-width: 940px; margin: 0; border: 0 !important; border-radius: 0; box-shadow: none; border-collapse: separate; border-spacing: 0; }
.teacher-table th { padding: 12px 13px !important; border-bottom: 1px solid var(--line); background: #edf4f1 !important; color: #546b65 !important; font-size:.875rem !important; letter-spacing: .07em; }
.teacher-table td { padding: 11px 13px !important; border-bottom: 1px solid #edf1ef; color: #435755; font-size:.875rem; vertical-align: middle; }
.teacher-table tbody tr:nth-child(even) td { background: #f7faf8 !important; }
.teacher-table tbody tr:hover td { background: var(--green-pale) !important; }
.teacher-table tbody tr:last-child td { border-bottom: 0; }
.teacher-checkbox-col { width: 40px; text-align: center; }
.teacher-checkbox-col input { margin: 0; }
.teacher-sort-button { display: inline-flex; min-height: 20px; align-items: center; gap: 6px; padding: 0; border: 0 !important; border-radius: 0; background: transparent !important; box-shadow: none !important; color: #546b65 !important; font-size: inherit; font-weight: inherit; letter-spacing: inherit; text-align: left; text-transform: inherit; white-space: nowrap; }
.teacher-sort-button :deep(svg) { color: #82938d; }
.teacher-name { display: block; color: var(--ink-strong); font-size:.875rem; }
.teacher-subline { display: block; margin-top: 4px; color: var(--muted); font-size:.875rem; }
.teacher-status { display: inline-flex; padding: 4px 8px; border: 1px solid #d8e8df; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size:.875rem; font-weight: 750; text-transform: capitalize; }
.teacher-status-inactive { border-color: #e5e4df; background: #f3f3ef; color: #71726b; }
.teacher-row-actions { display: flex; justify-content: flex-end; gap: 5px; }
.teacher-row-icon { display: inline-flex; width: 30px; min-width: 30px; height: 30px; min-height: 30px; flex: 0 0 30px; align-items: center; justify-content: center; padding: 0; line-height: 1; border: 1px solid #dce6e1; border-radius: 9px; background: #f6f9f7; color: var(--green-deep); cursor: pointer; text-decoration: none; }
.teacher-danger-icon { border-color: #f0d8d8 !important; background: #fff5f4 !important; color: #a33b35 !important; }
.teacher-restore-icon { border-color: #d8e8df !important; background: var(--green-pale) !important; color: var(--green-deep) !important; }
.teacher-action-col { width: 112px; text-align: right; }
.teacher-table-state { height: 130px; color: var(--muted) !important; text-align: center; }
.teacher-table-footer { display: flex; min-height: 57px; align-items: center; justify-content: space-between; gap: 15px; padding: 10px 14px; border-top: 1px solid var(--line); background: #fff; color: #667975; font-size:.875rem; }
.teacher-page-size, .teacher-pagination { display: flex; align-items: center; gap: 8px; }
.teacher-page-size .smart-select { width: auto; min-width: 68px; }
.teacher-pagination button { display: grid; width: 31px; min-width: 31px; min-height: 31px; place-items: center; padding: 0; border: 1px solid #dce6e1 !important; border-radius: 8px; background: #fff !important; box-shadow: none !important; color: #405654 !important; }
.teacher-pagination button.teacher-page-number { width: auto; min-width: 31px; padding: 0 8px; font-size:.875rem; }
.teacher-pagination button.teacher-page-number.current { border-color: var(--green) !important; background: var(--green) !important; color: #fff !important; }
.teacher-pagination button:disabled { opacity: .4; }
.teacher-confirm-overlay { position: fixed; z-index: 1200; inset: 0; display: grid; place-items: center; padding: 20px; background: rgba(18,34,30,.48); backdrop-filter: blur(5px); }
.teacher-confirm-dialog { width: min(430px,100%); padding: 26px; border: 1px solid rgba(218,229,223,.95); border-radius: 22px; background: #fff; box-shadow: 0 26px 80px rgba(15,39,32,.24); outline: 0; }
.teacher-confirm-icon { display: grid; width: 48px; height: 48px; place-items: center; border: 1px solid #f1d6d4; border-radius: 15px; background: #fff3f2; color: #a33b35; }
.teacher-confirm-dialog.confirm-restore .teacher-confirm-icon { border-color: #d8e8df; background: var(--green-pale); color: var(--green-deep); }
.teacher-confirm-eyebrow { margin: 19px 0 5px; color: var(--muted); font-size:.875rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
.teacher-confirm-dialog h2 { margin: 0; color: var(--ink-strong); font-size: 1.25rem; letter-spacing: -.035em; }
.teacher-confirm-description { margin: 9px 0 23px; color: #687975; font-size:.875rem; line-height: 1.6; }
.teacher-confirm-actions { display: flex; justify-content: flex-end; gap: 9px; }
.teacher-confirm-actions button { min-height: 41px; padding: 9px 15px; color: #fff !important; font-size:.875rem; }
.teacher-confirm-actions .teacher-confirm-cancel { border-color: var(--line) !important; background: #fff !important; box-shadow: none !important; color: #405654 !important; }
.teacher-confirm-dialog.confirm-delete .teacher-confirm-accept { border-color: #a33b35 !important; background: #a33b35 !important; color: #fff !important; }
.teacher-confirm-dialog.confirm-restore .teacher-confirm-accept { border-color: var(--green) !important; background: var(--green) !important; color: #fff !important; }
@media (max-width: 760px) { .teachers-heading { align-items: flex-start; flex-direction: column; } .teachers-heading-actions { justify-content: flex-start; } .teacher-table-footer { align-items: flex-start; flex-direction: column; } .teacher-pagination { flex-wrap: wrap; align-self: flex-end; } }
</style>

<style>
/* Light, colorful teachers list (same look as the students list). */
html body .teachers-page .stu-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin: 0 0 14px; }
html body .teachers-page .stu-stat { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid color-mix(in srgb, var(--t-fg) 16%, #fff); border-radius: var(--card-radius, 12px); background: linear-gradient(145deg, var(--t-bg), #fff 130%); transition: transform .2s ease, box-shadow .2s ease; }
html body .teachers-page .stu-stat:hover { transform: translateY(-2px); box-shadow: 0 14px 24px -20px var(--t-fg); }
.stu-stat-icon { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 10px; background: #fff; color: var(--t-fg); box-shadow: 0 6px 12px -8px var(--t-fg); }
.stu-stat span:not(.stu-stat-icon) { display: block; color: #5b6784; font-size: .875rem; }
.stu-stat strong { display: block; color: var(--t-fg); font-size: 1.5rem; line-height: 1.1; }
.stu-cell { display: flex; align-items: center; gap: 12px; }
.stu-avatar { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; overflow: hidden; border-radius: 50%; background: var(--t-bg); color: var(--t-fg); font-size: .875rem; font-weight: 800; box-shadow: inset 0 0 0 2px color-mix(in srgb, var(--t-fg) 22%, transparent); }
.stu-avatar img { width: 100%; height: 100%; object-fit: cover; }
.stu-class { display: inline-block; padding: 3px 12px; border-radius: 999px; background: var(--t-bg); color: var(--t-fg); font-size: .875rem; font-weight: 700; }
html body .teachers-page .teachers-tools .smart-select { width: auto; min-width: 210px; }
html body .teachers-page .teachers-tools { border: 1px solid #e3ebfa; border-radius: var(--card-radius, 12px); background: linear-gradient(120deg, #f3f7ff, #fbf6ff); }
html body .teachers-page .teacher-table-frame { border: 1px solid #e3ebfa; background: #fff; box-shadow: 0 12px 28px -24px rgba(50, 70, 140, .5); }
html body .teachers-page .teacher-table-frame .teacher-table thead th { background: linear-gradient(120deg, #eaf1ff, #f3ecff) !important; color: #3b4a78 !important; border: 0 !important; }
html body .teachers-page .teacher-table-frame .teacher-table thead th button, html body .teachers-page .teacher-table-frame .teacher-table thead th svg { color: #3b4a78 !important; }
html body .teachers-page .teacher-table tbody tr:hover td { background: #f6f8ff !important; }
html body .teachers-page .teacher-table tbody tr:nth-child(even) td { background: #fff; }
html body .teachers-page .teacher-status { border-radius: 999px; font-weight: 700; }
html body .teachers-page .teacher-status-active { border: 1px solid #bfeccf; background: #e3f7ec; color: #1e9e5a; }
html body .teachers-page .teacher-status-inactive { border: 1px solid #ffc9d6; background: #ffe5ec; color: #e0446b; }
html body .teachers-page .teacher-row-icon { border: 0 !important; border-radius: 10px; background: #e3edff !important; color: #2f6fe4 !important; }
html body .teachers-page .teacher-row-icon:nth-child(2) { background: #fff2d6 !important; color: #d98a00 !important; }
html body .teachers-page .teacher-row-icon:nth-child(3), html body .teachers-page .teacher-danger-icon { background: #ffe5ec !important; color: #e0446b !important; }
html body .teachers-page .teacher-restore-icon { background: #dcf6f3 !important; color: #0f9d94 !important; }
html body .teachers-page .teacher-row-icon:hover { transform: translateY(-2px); filter: brightness(.97); }
.teachers-page .teacher-page-size .smart-select-menu { top: auto; bottom: calc(100% + 5px); min-width: 84px; }
@media (max-width: 900px) { html body .teachers-page .stu-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
