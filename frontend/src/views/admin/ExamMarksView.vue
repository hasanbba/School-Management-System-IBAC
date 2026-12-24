<template>
  <main class="exam-marks-page">
    <header class="page-heading">
      <div><p class="eyebrow">Academic records</p><h1>Exams &amp; marks</h1><p class="page-description">Enter subject marks for a class from one workspace.</p></div>
      <div class="heading-actions">
        <button v-if="activeTab === 'marks' && markView === 'entry'" class="button button-light" type="button" @click="openAllExamMarks"><ClipboardList :size="16" />All Exam marks</button>
        <button v-if="activeTab === 'marks' && markView === 'saved'" class="button button-light" type="button" @click="markView = 'entry'"><ArrowLeft :size="16" />Back to marks</button>
        <div class="heading-icon"><BookOpenCheck :size="20" /></div>
      </div>
    </header>
    <p v-if="notice.text" class="notice" :class="{ 'notice-error': notice.error }" role="status"><CircleAlert v-if="notice.error" :size="16" />{{ notice.text }}</p>
    <nav class="view-tabs" aria-label="Exam and marks sections">
      <button type="button" :class="{ selected: activeTab === 'exams' }" @click="activeTab = 'exams'"><BookOpenCheck :size="16" />Exams</button>
      <button type="button" :class="{ selected: activeTab === 'marks' }" @click="activeTab = 'marks'"><ClipboardList :size="16" />Marks workspace</button>
    </nav>

    <section v-if="activeTab === 'exams'" class="panel">
      <div class="panel-heading"><div><p class="eyebrow">Exam setup</p><h2>{{ examEditId ? 'Edit exam' : 'Create an exam' }}</h2></div><button v-if="examEditId" class="button button-light" type="button" @click="resetExamForm"><X :size="15" />Cancel</button></div>
      <form class="form-grid" @submit.prevent="saveExam">
        <label class="field field-wide"><span>Exam name</span><input v-model.trim="examForm.name" maxlength="255" placeholder="Class test / First term" required></label>
        <label class="field"><span>Start date</span><SmartDate v-model="examForm.start_date" /></label>
        <label class="field"><span>End date</span><SmartDate v-model="examForm.end_date" :min="examForm.start_date || undefined" /></label>
        <div class="form-actions"><button class="button button-primary" type="submit" :disabled="savingExam"><Save :size="16" />{{ savingExam ? 'Saving...' : examEditId ? 'Update exam' : 'Save exam' }}</button></div>
      </form>
      <div class="table-wrap"><table><thead><tr><th>Exam</th><th>Start</th><th>End</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <tr v-for="item in exams" :key="item.id"><td><strong>{{ item.name }}</strong></td><td>{{ item.start_date || '—' }}</td><td>{{ item.end_date || '—' }}</td><td>{{ item.status || 'upcoming' }}</td><td class="row-actions"><button class="icon-button" type="button" title="Edit exam" @click="editExam(item)"><Pencil :size="15" /></button><button class="icon-button danger" type="button" title="Delete exam" @click="deleteExam(item)"><Trash2 :size="15" /></button></td></tr>
        <tr v-if="!loadingReferences && !exams.length"><td colspan="5" class="empty-cell">No exams yet. Create one above.</td></tr>
      </tbody></table></div>
    </section>

    <section v-else class="panel">
      <section v-if="markView === 'entry'" class="entry-panel">
        <div class="entry-context">
          <label class="field"><span>Exam</span><SmartSelect v-model="selectedExamId" :options="exams" value-key="id" label-key="name" empty-label="Select exam" string-values /></label>
          <label class="field"><span>Class</span><SmartSelect v-model="selectedClassId" :options="classes" value-key="id" label-key="name" empty-label="Select class" string-values /></label>
        </div>
        <div class="all-entry-heading"><div><h2>{{ className || 'Class register' }}</h2><p v-if="selectedExamId && selectedClassId">Enter marks in the subject columns. Empty fields will be skipped.</p><p v-else>Select an exam and class to load students.</p></div></div>
        <div class="table-wrap"><table class="entry-table marks-entry-grid"><thead><tr><th>SL</th><th>Student ID</th><th>Student name</th><th v-for="subject in classSubjects" :key="subject.id">{{ subject.name }}<small class="subline">Full: {{ fullMarkFor(subject.id) || 'Not set' }}</small></th><th>Action</th></tr></thead>
          <tbody v-if="registerLoading"><tr><td :colspan="classSubjects.length + 4" class="empty-cell">Loading students and marks...</td></tr></tbody>
          <tbody v-else-if="classRegister.length"><tr v-for="(row, index) in classRegister" :key="row.student.id"><td>{{ index + 1 }}</td><td><strong>{{ row.student.student_id }}</strong></td><td>{{ row.student.name }}</td><td v-for="cell in row.subjects" :key="cell.subject.id" class="entry-score-cell"><input v-model="cell.obtainedMark" type="number" min="0" :max="cell.fullMark || undefined" step="0.01" :placeholder="cell.fullMark ? `/${cell.fullMark}` : 'Set full mark'" :disabled="!cell.fullMark" :aria-label="`${cell.subject.name} mark for ${row.student.name}`"></td><td><button class="button button-light row-save" type="button" :disabled="savingRegister || isSavingStudent(row.student.id) || !hasPendingMarks(row)" @click="saveStudentMarks(row)"><LoaderCircle v-if="isSavingStudent(row.student.id)" class="spin" :size="14" /><Save v-else :size="14" />Save</button></td></tr></tbody>
          <tbody v-else><tr><td :colspan="classSubjects.length + 4" class="empty-cell">{{ selectedExamId && selectedClassId ? (classSubjects.length ? 'No students found in this class.' : 'No subjects are assigned to this class yet. Assign subjects in School setup.') : 'Choose an exam and class above.' }}</td></tr></tbody>
        </table></div>
        <div class="all-entry-footer"><button class="button button-primary" type="button" :disabled="savingRegister || registerLoading || !classRegister.length || !hasUnsavedMarks" @click="saveAllMarks"><LoaderCircle v-if="savingRegister" class="spin" :size="16" /><Save v-else :size="16" />{{ savingRegister ? 'Saving...' : 'Save All' }}</button></div>
        <div v-if="selectedExamId && subjects.some(subject => !fullMarkFor(subject.id))" class="setup-hint">Some subject inputs are disabled. Set full marks in <RouterLink to="/admin/setup">School setup → Exam subject full marks</RouterLink>.</div>
      </section>

      <section v-else class="saved-marks-panel">
        <div class="panel-heading"><div><p class="eyebrow">Saved results</p><h2>All Exam marks</h2></div><span class="record-count">{{ pagination.total }} marks</span></div>
        <div class="marks-toolbar">
          <label class="field"><span>Exam</span><SmartSelect v-model="savedExamFilter" :options="exams" value-key="id" label-key="name" empty-label="All exams" string-values /></label>
          <label class="field"><span>Class</span><SmartSelect v-model="savedClassFilter" :options="classes" value-key="id" label-key="name" empty-label="All classes" string-values /></label>
          <label class="field marks-search"><span>Search</span><span class="search-input"><Search :size="15" /><input v-model.trim="markSearch" type="search" placeholder="Student, ID, class, subject..."></span></label>
          <div class="table-actions"><button class="button button-light" type="button" @click="downloadTemplate"><FileDown :size="15" />Template</button><button class="button button-light" type="button" :disabled="importingMarks" @click="openImport"><FileUp :size="15" />{{ importingMarks ? 'Importing...' : 'Import CSV' }}</button><button class="button button-light" type="button" :disabled="exportingMarks || !filteredMarks.length" @click="exportCsv"><Download :size="15" />{{ exportingMarks ? 'Exporting...' : 'Export CSV' }}</button><details class="columns-menu"><summary>Columns</summary><div class="columns-panel"><label v-for="column in markColumns" :key="column.key"><input v-model="visibleColumns" type="checkbox" :value="column.key">{{ column.label }}</label><button type="button" class="reset-columns" @click="resetColumns">Reset columns</button></div></details></div>
        </div>
        <div class="marks-summary"><span v-if="loadingMarks" class="loading-label"><LoaderCircle class="spin" :size="15" />Loading marks...</span></div>
        <div class="table-wrap"><table class="marks-table"><thead><tr><th>SL</th><th v-if="columnVisible('student')"><button class="sort-button" type="button" @click="sortColumn('student')">Student <component :is="sortIcon('student')" :size="13" /></button></th><th v-if="columnVisible('student_id')"><button class="sort-button" type="button" @click="sortColumn('student_id')">Student ID <component :is="sortIcon('student_id')" :size="13" /></button></th><th v-if="columnVisible('class')"><button class="sort-button" type="button" @click="sortColumn('class')">Class <component :is="sortIcon('class')" :size="13" /></button></th><th v-if="columnVisible('exam')"><button class="sort-button" type="button" @click="sortColumn('exam')">Exam <component :is="sortIcon('exam')" :size="13" /></button></th><th v-if="columnVisible('subject')"><button class="sort-button" type="button" @click="sortColumn('subject')">Subject <component :is="sortIcon('subject')" :size="13" /></button></th><th v-if="columnVisible('obtained_mark')"><button class="sort-button" type="button" @click="sortColumn('obtained_mark')">Obtained <component :is="sortIcon('obtained_mark')" :size="13" /></button></th><th v-if="columnVisible('full_mark')"><button class="sort-button" type="button" @click="sortColumn('full_mark')">Full mark <component :is="sortIcon('full_mark')" :size="13" /></button></th><th v-if="columnVisible('remarks')">Remarks</th><th>Actions</th></tr></thead>
          <tbody v-if="paginatedMarks.length"><tr v-for="(item,index) in paginatedMarks" :key="item.id"><td>{{ pagination.from + index }}</td><td v-if="columnVisible('student')"><strong>{{ item.student?.name || `Student #${item.student_id}` }}</strong></td><td v-if="columnVisible('student_id')">{{ item.student?.student_id || '—' }}</td><td v-if="columnVisible('class')">{{ item.student?.school_class?.name || 'No class' }}</td><td v-if="columnVisible('exam')">{{ item.exam?.name || examName(item.exam_id) }}</td><td v-if="columnVisible('subject')">{{ item.subject?.name || item.subject_name || '—' }}</td><td v-if="columnVisible('obtained_mark')">{{ item.obtained_mark }}</td><td v-if="columnVisible('full_mark')">{{ item.full_mark }}</td><td v-if="columnVisible('remarks')">{{ item.remarks || '—' }}</td><td class="row-actions"><button class="icon-button danger" type="button" title="Delete mark" :disabled="deletingMarkId === item.id" @click="deleteMark(item)"><LoaderCircle v-if="deletingMarkId === item.id" class="spin" :size="15" /><Trash2 v-else :size="15" /></button></td></tr></tbody><tbody v-else><tr><td :colspan="tableColumnCount" class="empty-cell">No saved marks match these filters.</td></tr></tbody>
        </table></div>
        <footer class="marks-table-footer"><div class="page-size"><label for="marks-per-page">Rows per page</label><SmartSelect id="marks-per-page" v-model="perPage" :options="[10, 25, 50, 100]" small /><span>{{ pagination.from }}–{{ pagination.to }} of {{ pagination.total }}</span></div><div class="pagination"><span>Page {{ page }} of {{ lastPage }}</span><button type="button" aria-label="Previous page" :disabled="page <= 1" @click="page -= 1"><ChevronLeft :size="16" /></button><button type="button" aria-label="Next page" :disabled="page >= lastPage" @click="page += 1"><ChevronRight :size="16" /></button></div></footer>
      </section>
    </section>
    <input ref="importInput" class="visually-hidden" type="file" accept=".csv,text/csv" @change="importCsv">
  </main>
</template>

<script setup>
import { confirmDialog } from '../../services/dialog'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { ArrowDown, ArrowLeft, ArrowUp, ArrowUpDown, BookOpenCheck, ChevronLeft, ChevronRight, CircleAlert, ClipboardList, Download, FileDown, FileUp, LoaderCircle, Pencil, Save, Search, Trash2, X } from '@lucide/vue'
import api from '../../services/api'

const exams = ref([])
const subjects = ref([])
const classes = ref([])
const marks = ref([])
const markColumns = [{ key: 'student', label: 'Student name' }, { key: 'student_id', label: 'Student ID' }, { key: 'class', label: 'Class' }, { key: 'exam', label: 'Exam' }, { key: 'subject', label: 'Subject' }, { key: 'obtained_mark', label: 'Obtained mark' }, { key: 'full_mark', label: 'Full mark' }, { key: 'remarks', label: 'Remarks' }]
const visibleColumns = ref(markColumns.map(column => column.key))
const classRegister = ref([])
const examForm = ref({ name: '', start_date: '', end_date: '', status: 'upcoming' })
const selectedExamId = ref('')
const selectedClassId = ref('')
const savedExamFilter = ref('')
const savedClassFilter = ref('')
const examEditId = ref(null)
const activeTab = ref('marks')
const markView = ref('entry')
const markSearch = ref('')
const page = ref(1)
const perPage = ref(25)
const markSort = reactive({ field: 'student_id', direction: 'asc' })
const loadingReferences = ref(false)
const loadingMarks = ref(false)
const registerLoading = ref(false)
const savingExam = ref(false)
const savingRegister = ref(false)
const savingStudentIds = ref([])
const deletingMarkId = ref(null)
const exportingMarks = ref(false)
const importingMarks = ref(false)
const importInput = ref(null)
const notice = ref({ text: '', error: false })
let marksRequestSequence = 0
let registerRequestSequence = 0

const configuredFullMarks = ref({})
const className = computed(() => classes.value.find(item => String(item.id) === String(selectedClassId.value))?.name || '')
const classSubjects = computed(() => subjects.value.filter(subject => (subject.classes || []).some(schoolClass => String(schoolClass.id) === String(selectedClassId.value))))
const lastPage = computed(() => Math.max(1, Math.ceil(filteredMarks.value.length / perPage.value)))
const filteredMarks = computed(() => {
  const query = markSearch.value.trim().toLocaleLowerCase()
  const rows = marks.value.filter(item => {
    if (savedExamFilter.value && String(item.exam_id) !== String(savedExamFilter.value)) return false
    if (savedClassFilter.value && String(item.student?.class_id || '') !== String(savedClassFilter.value)) return false
    if (!query) return true
    return [item.student?.name, item.student?.student_id, item.student?.school_class?.name, item.exam?.name, item.subject?.name, item.subject_name, item.remarks, item.obtained_mark].some(value => String(value ?? '').toLocaleLowerCase().includes(query))
  })
  const value = item => ({ student: item.student?.name || '', student_id: item.student?.student_id || '', class: item.student?.school_class?.name || '', exam: item.exam?.name || examName(item.exam_id), subject: item.subject?.name || item.subject_name || '', obtained_mark: Number(item.obtained_mark || 0), full_mark: Number(item.full_mark || 0) })[markSort.field] ?? ''
  return rows.sort((first, second) => {
    const left = value(first), right = value(second)
    const compared = typeof left === 'number' && typeof right === 'number' ? left - right : String(left).localeCompare(String(right), undefined, { numeric: true, sensitivity: 'base' })
    return markSort.direction === 'asc' ? compared : -compared
  })
})
const paginatedMarks = computed(() => filteredMarks.value.slice((page.value - 1) * perPage.value, page.value * perPage.value))
const pagination = computed(() => ({ total: filteredMarks.value.length, from: filteredMarks.value.length ? (page.value - 1) * perPage.value + 1 : 0, to: Math.min(page.value * perPage.value, filteredMarks.value.length) }))
const tableColumnCount = computed(() => visibleColumns.value.length + 2)
const hasUnsavedMarks = computed(() => classRegister.value.some(row => hasPendingMarks(row)))

watch([selectedExamId, selectedClassId], () => { page.value = 1; loadClassRegister() })
watch([savedExamFilter, savedClassFilter, markSearch, perPage], () => { page.value = 1 })
watch(filteredMarks, () => { if (page.value > lastPage.value) page.value = lastPage.value })
watch(savedExamFilter, () => loadMarks())
watch(savedClassFilter, () => loadMarks())
watch(visibleColumns, value => { try { localStorage.setItem('schoolerp.marks.visibleColumns', JSON.stringify(value)) } catch {} }, { deep: true })

function setNotice(text, error = false) { notice.value = { text, error } }
function getErrorMessage(error, fallback) { const errors = error.response?.data?.errors; return errors ? Object.values(errors).flat().join(' ') : error.response?.data?.message || fallback }
function examName(id) { return exams.value.find(item => String(item.id) === String(id))?.name || `Exam #${id}` }
function fullMarkFor(subjectId) { return configuredFullMarks.value[String(subjectId)] || null }
function hasPendingMarks(row) { return row.subjects.some(cell => cell.fullMark && cell.obtainedMark !== '' && cell.obtainedMark !== null && cell.obtainedMark !== undefined && (cell.recordId === null || String(cell.obtainedMark) !== cell.originalMark || Number(cell.fullMark) !== Number(cell.originalFullMark))) }
function isSavingStudent(id) { return savingStudentIds.value.includes(String(id)) }
function sortIcon(field) { return markSort.field !== field ? ArrowUpDown : markSort.direction === 'asc' ? ArrowUp : ArrowDown }
function columnVisible(key) { return visibleColumns.value.includes(key) }
function resetColumns() { visibleColumns.value = markColumns.map(column => column.key) }
function sortColumn(field) { if (markSort.field === field) markSort.direction = markSort.direction === 'asc' ? 'desc' : 'asc'; else { markSort.field = field; markSort.direction = 'asc' }; page.value = 1 }
function downloadBlob(blob, filename) { const url = URL.createObjectURL(blob); const link = document.createElement('a'); link.href = url; link.download = filename; document.body.appendChild(link); link.click(); link.remove(); URL.revokeObjectURL(url) }
function downloadTemplate() { const headers = ['exam_id','exam_name','student_id','student_name','class_id','class_name','subject_id','subject_name','full_mark','obtained_mark','remarks']; downloadBlob(new Blob(['\uFEFF' + headers.join(',') + '\r\n'], { type: 'text/csv;charset=utf-8' }), 'marks-import-template.csv') }
function openImport() { importInput.value?.click() }
async function importCsv(event) { const file = event.target.files?.[0]; event.target.value = ''; if (!file) return; importingMarks.value = true; try { const form = new FormData(); form.append('file', file); const response = await api.post('/marks/import', form); await loadMarks(); setNotice(`${response.data.imported} mark(s) imported.`) } catch (error) { setNotice(getErrorMessage(error, 'CSV import failed.'), true) } finally { importingMarks.value = false } }
async function exportCsv() { exportingMarks.value = true; try { const params = {}; if (savedExamFilter.value) params.exam_id = savedExamFilter.value; if (savedClassFilter.value) params.class_id = savedClassFilter.value; if (markSearch.value.trim()) params.search = markSearch.value.trim(); const response = await api.get('/marks/export', { params, responseType: 'blob' }); downloadBlob(response.data, 'marks.csv'); setNotice('Marks CSV downloaded.') } catch (error) { setNotice(getErrorMessage(error, 'CSV export failed.'), true) } finally { exportingMarks.value = false } }
async function getAllPages(resource, params = {}) { const first = await api.get(resource, { params: { ...params, per_page: 100, page: 1 } }); const items = [...(first.data.data || [])]; const last = Math.max(1, Number(first.data.last_page) || 1); for (let current = 2; current <= last; current += 1) { const next = await api.get(resource, { params: { ...params, per_page: 100, page: current } }); items.push(...(next.data.data || [])) }; return items }
async function loadReferences() { loadingReferences.value = true; try { const [examRows, subjectRows, classRows] = await Promise.all([getAllPages('/exams'), getAllPages('/subjects'), getAllPages('/classes')]); exams.value = examRows; subjects.value = subjectRows; classes.value = classRows; if (selectedExamId.value && !examRows.some(item => String(item.id) === String(selectedExamId.value))) selectedExamId.value = ''; if (!selectedExamId.value && examRows.length) selectedExamId.value = String(examRows[0].id) } catch (error) { setNotice(getErrorMessage(error, 'Exam, class, or subject lists could not be loaded.'), true) } finally { loadingReferences.value = false } }
async function loadMarks() { const sequence = ++marksRequestSequence; loadingMarks.value = true; try { const params = {}; if (savedExamFilter.value) params.exam_id = savedExamFilter.value; if (savedClassFilter.value) params.class_id = savedClassFilter.value; const rows = await getAllPages('/marks', params); if (sequence === marksRequestSequence) marks.value = rows } catch (error) { if (sequence === marksRequestSequence) setNotice(getErrorMessage(error, 'Saved marks could not be loaded.'), true) } finally { if (sequence === marksRequestSequence) loadingMarks.value = false } }
async function loadClassRegister() { const sequence = ++registerRequestSequence; if (!selectedExamId.value || !selectedClassId.value) { classRegister.value = []; configuredFullMarks.value = {}; registerLoading.value = false; return }; registerLoading.value = true; classRegister.value = []; try { const [students, savedRows, settingResponse] = await Promise.all([getAllPages('/students', { class_id: selectedClassId.value }), getAllPages('/marks', { exam_id: selectedExamId.value, class_id: selectedClassId.value }), api.get('/exam-subject-settings', { params: { exam_id: selectedExamId.value } })]); if (sequence !== registerRequestSequence) return; const settings = Object.fromEntries(settingResponse.data.data.map(item => [String(item.subject_id), Number(item.full_mark)])); for (const mark of savedRows) { if (!settings[String(mark.subject_id)]) settings[String(mark.subject_id)] = Number(mark.full_mark) }; configuredFullMarks.value = settings; const saved = Object.fromEntries(savedRows.map(item => [`${item.student_id}:${item.subject_id}`, item])); classRegister.value = students.map(student => ({ student, subjects: classSubjects.value.map(subject => { const record = saved[`${student.id}:${subject.id}`]; return { subject, recordId: record?.id || null, fullMark: settings[String(subject.id)] || null, originalFullMark: record ? Number(record.full_mark) : null, obtainedMark: record ? String(record.obtained_mark) : '', originalMark: record ? String(record.obtained_mark) : '' } }) })) } catch (error) { if (sequence === registerRequestSequence) setNotice(getErrorMessage(error, 'Students or marks could not be loaded.'), true) } finally { if (sequence === registerRequestSequence) registerLoading.value = false } }
function flattenRow(row) { return row.subjects.filter(cell => cell.fullMark && cell.obtainedMark !== '' && cell.obtainedMark !== null && cell.obtainedMark !== undefined).map(cell => ({ student_id: Number(row.student.id), subject_id: Number(cell.subject.id), obtained_mark: Number(cell.obtainedMark) })) }
async function postMarkRows(rows) { return api.post('/marks/bulk', { exam_id: Number(selectedExamId.value), class_id: Number(selectedClassId.value), marks: rows }) }
async function saveStudentMarks(row) { const rows = flattenRow(row); if (!rows.length) { setNotice('This student row has no marks to save.'); return }; savingStudentIds.value = [...savingStudentIds.value, String(row.student.id)]; try { const response = await postMarkRows(rows); await Promise.all([loadMarks(), loadClassRegister()]); setNotice(`${response.data.saved} subject mark(s) saved for ${row.student.name}.`) } catch (error) { setNotice(getErrorMessage(error, 'Student marks could not be saved.'), true) } finally { savingStudentIds.value = savingStudentIds.value.filter(id => id !== String(row.student.id)) } }
async function saveAllMarks() { const rows = classRegister.value.flatMap(flattenRow); if (!rows.length) { setNotice('There are no entered marks to save.'); return }; savingRegister.value = true; try { const response = await postMarkRows(rows); await Promise.all([loadMarks(), loadClassRegister()]); setNotice(`${response.data.saved} subject mark(s) saved for the class.`) } catch (error) { setNotice(getErrorMessage(error, 'Class marks could not be saved. No rows were changed.'), true) } finally { savingRegister.value = false } }
function openAllExamMarks() { savedExamFilter.value = ''; savedClassFilter.value = ''; markView.value = 'saved'; loadMarks() }
function resetExamForm() { examForm.value = { name: '', start_date: '', end_date: '', status: 'upcoming' }; examEditId.value = null }
function editExam(item) { examEditId.value = item.id; examForm.value = { name: item.name || '', start_date: item.start_date?.slice(0, 10) || '', end_date: item.end_date?.slice(0, 10) || '', status: item.status || 'upcoming' } }
async function saveExam() { savingExam.value = true; try { const payload = { ...examForm.value, start_date: examForm.value.start_date || null, end_date: examForm.value.end_date || null }; if (examEditId.value) await api.put(`/exams/${examEditId.value}`, payload); else await api.post('/exams', payload); resetExamForm(); await loadReferences(); setNotice('Exam saved.') } catch (error) { setNotice(getErrorMessage(error, 'Exam could not be saved.'), true) } finally { savingExam.value = false } }
async function deleteExam(item) { if (!await confirmDialog({ title: 'Delete?', message: `Delete "${item.name}" and its saved marks? This cannot be undone.`, confirmText: 'Delete', danger: true })) return; try { await api.delete(`/exams/${item.id}`); await loadReferences(); await loadMarks(); setNotice('Exam and its marks deleted.') } catch (error) { setNotice(getErrorMessage(error, 'Exam could not be deleted.'), true) } }
async function deleteMark(item) { if (!await confirmDialog({ title: 'Delete?', message: `Delete ${item.student?.name || 'this student'}'s ${item.subject?.name || item.subject_name || 'subject'} mark?`, confirmText: 'Delete', danger: true })) return; deletingMarkId.value = item.id; try { await api.delete(`/marks/${item.id}`); await Promise.all([loadMarks(), loadClassRegister()]); setNotice('Mark deleted.') } catch (error) { setNotice(getErrorMessage(error, 'Mark could not be deleted.'), true) } finally { deletingMarkId.value = null } }
onMounted(async () => { try { const saved = JSON.parse(localStorage.getItem('schoolerp.marks.visibleColumns') || 'null'); if (Array.isArray(saved)) visibleColumns.value = markColumns.map(column => column.key).filter(key => saved.includes(key)) } catch {}; await loadReferences(); await loadMarks() })
</script>

<style scoped>
.exam-marks-page { display: grid; gap: 16px; color: #17342c; }
.page-heading, .panel-heading, .all-entry-heading, .heading-actions { display: flex; align-items: center; justify-content: space-between; gap: 14px; }
.page-heading { margin-bottom: 2px; }
.page-heading h1, .panel-heading h2, .all-entry-heading h2 { margin: 2px 0; color: #15372e; }
.page-heading h1 { font-size: 1.5rem; }
.page-description, .all-entry-heading p { margin: 4px 0 0; color: #677c74; font-size:.875rem; }
.eyebrow { margin: 0; color: var(--green); font-size:.875rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
.heading-icon { display: grid; width: 42px; height: 42px; place-items: center; border: 1px solid #dcebe4; border-radius: 12px; background: var(--green-pale); color: var(--green); }
.panel { display: grid; gap: 16px; padding: 20px; border: 1px solid #e1ebe6; border-radius: 15px; background: #fff; box-shadow: 0 8px 24px rgba(23, 52, 44, .04); }
.panel-heading h2 { font-size: 1.125rem; }
.view-tabs { display: flex; width: fit-content; gap: 5px; padding: 4px; border: 1px solid #dfe9e4; border-radius: 10px; background: #f6f9f7; }
.view-tabs button, .button { display: inline-flex; min-height: 36px; align-items: center; justify-content: center; gap: 7px; padding: 7px 12px; border: 1px solid #dce7e1; border-radius: 8px; background: #fff; color: #35584d; cursor: pointer; font: inherit; font-size:.875rem; font-weight: 700; }
.view-tabs button.selected { border-color: #d6e8df; background: #fff; color: var(--green); box-shadow: 0 2px 6px rgba(26,60,48,.06); }
.button-primary { border-color: var(--green); background: var(--green); color: #fff; }
.button-light { background: #fff; color: #35584d; }
.button:disabled { cursor: not-allowed; opacity: .58; }
.form-grid, .entry-context { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.field { display: grid; gap: 5px; color: #49665c; font-size:.875rem; font-weight: 700; }
.field input, .field .smart-select, .search-input input { width: 100%; min-height: 39px; box-sizing: border-box; }
.field-wide { grid-column: span 2; }
.form-actions { display: flex; align-items: end; }
.notice { display: flex; align-items: center; gap: 8px; margin: 0; padding: 10px 12px; border: 1px solid #d8e9df; border-radius: 9px; background: var(--green-pale); color: #20684e; font-size:.875rem; }
.notice-error { border-color: #f2d1d1; background: #fff5f5; color: #c34242; }
.entry-panel, .saved-marks-panel { display: grid; gap: 14px; }
.entry-context { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 13px; border: 1px solid #e4ece8; border-radius: 12px; background: #f8fbf9; }
.all-entry-heading { align-items: end; }
.all-entry-footer { display: flex; justify-content: flex-end; }
.table-wrap { max-width: 100%; overflow: auto; border: 1px solid #e4ece8; border-radius: 10px; }
table { width: 100%; border-collapse: collapse; font-size:.875rem; }
th, td { padding: 10px 11px; border-bottom: 1px solid #edf1ee; text-align: left; vertical-align: middle; white-space: nowrap; }
th { background: #f7faf8; color: #526b61; font-size:.875rem; font-weight: 800; }
tbody tr:last-child td { border-bottom: 0; }
.entry-table th small { display: block; margin-top: 3px; color: #85958e; font-weight: 600; }
.marks-entry-grid { min-width: 760px; }
.entry-score-cell input { width: 92px; min-height: 35px; padding: 6px 8px; border: 1px solid #d9e5df; border-radius: 7px; color: #193b31; }
.entry-score-cell input:disabled { background: #f3f5f4; color: #8c9993; }
.row-save { min-height: 32px; padding: 5px 9px; }
.subline { display: block; margin-top: 3px; color: #85958e; font-size:.875rem; }
.setup-hint { color: #77653b; font-size:.875rem; }
.setup-hint a { color: var(--green); font-weight: 700; }
.marks-toolbar { display: grid; grid-template-columns: 1fr 1fr minmax(180px, 1.5fr) auto; align-items: end; gap: 10px; }
.marks-search { min-width: 180px; }
.search-input { position: relative; display: flex; align-items: center; }
.search-input svg { position: absolute; left: 10px; color: #82938b; }
.search-input input { padding-left: 32px; }
.table-actions { display: flex; flex-wrap: wrap; gap: 6px; }
.columns-menu { position: relative; }
.columns-menu summary { display: flex; min-height: 36px; align-items: center; padding: 0 10px; border: 1px solid #dce7e1; border-radius: 8px; background: #fff; color: #35584d; cursor: pointer; font-size:.875rem; font-weight: 700; list-style: none; }
.columns-panel { position: absolute; z-index: 3; top: calc(100% + 5px); right: 0; display: grid; min-width: 160px; gap: 8px; padding: 12px; border: 1px solid #dce7e1; border-radius: 9px; background: #fff; box-shadow: 0 8px 24px rgba(23,52,44,.12); }
.columns-panel label { display: flex; align-items: center; gap: 7px; color: #526b61; font-size:.875rem; }
.reset-columns { border: 0; background: transparent; color: var(--green); cursor: pointer; text-align: left; font-size:.875rem; font-weight: 700; }
.marks-summary { min-height: 16px; color: #73857d; font-size:.875rem; }
.loading-label { display: inline-flex; align-items: center; gap: 6px; }
.sort-button { display: inline-flex; align-items: center; gap: 5px; border: 0; background: transparent; color: inherit; cursor: pointer; font: inherit; font-weight: inherit; }
.marks-table-footer, .page-size, .pagination { display: flex; align-items: center; gap: 9px; }
.marks-table-footer { justify-content: space-between; color: #60756c; font-size:.875rem; }
.page-size .smart-select { width: auto; min-width: 68px; }
.pagination button { display: grid; width: 32px; height: 32px; place-items: center; border: 1px solid #d9e5df; border-radius: 7px; background: #fff; color: #35584d; cursor: pointer; }
.pagination button:disabled { opacity: .5; cursor: not-allowed; }
.empty-cell { padding: 24px; color: #71837b; text-align: center; }
.row-actions { display: flex; gap: 5px; }
.icon-button { display: inline-grid; width: 31px; height: 31px; place-items: center; border: 1px solid #dce7e1; border-radius: 7px; background: #f7faf8; color: #35584d; cursor: pointer; }
.icon-button.danger { color: #c54848; }
.visually-hidden { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); }
.spin { animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
@media (max-width: 900px) { .marks-toolbar { grid-template-columns: repeat(2, minmax(0, 1fr)); } .table-actions { justify-content: flex-start; } }
@media (max-width: 620px) { .panel { padding: 13px; } .page-heading { align-items: flex-start; } .heading-actions { flex-wrap: wrap; justify-content: flex-end; } .form-grid, .entry-context, .marks-toolbar { grid-template-columns: minmax(0, 1fr); } .field-wide { grid-column: auto; } .all-entry-heading { align-items: flex-start; flex-direction: column; } .marks-table-footer { align-items: flex-start; flex-direction: column; } .view-tabs { width: 100%; box-sizing: border-box; } .view-tabs button { flex: 1; justify-content: center; } }
</style>
