<template>
  <main class="notices-page">
    <header class="notices-heading">
      <div><p class="notices-eyebrow">COMMUNICATIONS</p><h1>Notices</h1><p class="notices-intro">Create and manage school announcements for your community.</p></div>
      <button type="button" class="notices-primary" @click="openCreate"><Plus :size="16" /> New notice</button>
    </header>

    <nav class="notices-tabs" role="tablist" aria-label="Notice status">
      <button type="button" role="tab" :aria-selected="activeTab === 'all'" :class="{ selected: activeTab === 'all' }" @click="setTab('all')"><Megaphone :size="15" /> All notices <span>{{ items.length }}</span></button>
      <button type="button" role="tab" :aria-selected="activeTab === 'published'" :class="{ selected: activeTab === 'published' }" @click="setTab('published')"><CircleCheck :size="15" /> Published <span>{{ publishedCount }}</span></button>
      <button type="button" role="tab" :aria-selected="activeTab === 'drafts'" :class="{ selected: activeTab === 'drafts' }" @click="setTab('drafts')"><FileText :size="15" /> Drafts <span>{{ draftCount }}</span></button>
    </nav>

    <p v-if="message" class="notices-message" :class="{ 'message-error': messageIsError }" role="status">{{ message }}</p>

    <section class="notices-tools" aria-label="Search and filter notices">
      <label class="notices-search"><Search :size="17" /><input v-model.trim="search" type="search" placeholder="Search title or notice details" aria-label="Search notices"></label>
      <SmartSelect v-model="targetFilter" :options="targetOptions" empty-label="All audiences" aria-label="Filter by audience" compact />
      <SmartSelect v-model="yearFilter" :options="yearOptions" empty-label="All years" aria-label="Filter by publish year" compact />
      <button type="button" class="notices-clear" @click="clearFilters">Clear filters</button>
    </section>

    <div v-if="selected.length" class="notices-bulk-toolbar">
      <span>{{ selected.length }} selected</span>
      <button type="button" class="notices-danger" @click="deleteSelected"><Trash2 :size="15" /> Delete selected</button>
    </div>

    <section class="notices-table-frame" aria-label="School notices">
      <div class="notices-table-scroll">
        <table class="notices-table">
          <thead><tr>
            <th class="notices-checkbox-col"><input type="checkbox" :checked="allPageSelected" :indeterminate="partiallySelected" aria-label="Select all notices on this page" @change="toggleAll($event.target.checked)"></th>
            <th>No.</th><th>Notice</th><th>Audience</th><th>Publish date</th><th>Expiry date</th><th>Status</th><th class="notices-action-col">Actions</th>
          </tr></thead>
          <tbody v-if="loading"><tr><td colspan="8" class="notices-table-state">Loading notices...</td></tr></tbody>
          <tbody v-else-if="pageItems.length">
            <tr v-for="(notice,index) in pageItems" :key="notice.id">
              <td class="notices-checkbox-col"><input type="checkbox" :checked="selected.includes(notice.id)" :aria-label="`Select ${notice.title}`" @change="toggleNotice(notice.id,$event.target.checked)"></td>
              <td>{{ pageStart + index }}</td>
              <td><b class="notices-title">{{ notice.title }}</b><small class="notices-preview">{{ preview(notice.body) }}</small></td>
              <td><span class="notices-audience"><UsersRound :size="13" />{{ targetLabel(notice.target) }}</span></td>
              <td>{{ dateLabel(notice.publish_date) }}</td><td>{{ dateLabel(notice.expiry_date) }}</td>
              <td><span class="notices-status" :class="isPublished(notice) ? 'is-published' : 'is-draft'">{{ isPublished(notice) ? 'Published' : 'Draft' }}</span></td>
              <td class="notices-action-col"><div class="notices-row-actions">
                <button type="button" class="notices-row-icon" :aria-label="`View ${notice.title}`" title="View notice" @click="viewNotice(notice)"><Eye :size="15" /></button>
                <button type="button" class="notices-row-icon" :aria-label="`Edit ${notice.title}`" title="Edit notice" @click="editNotice(notice)"><Pencil :size="15" /></button>
                <button type="button" class="notices-row-icon is-danger" :aria-label="`Delete ${notice.title}`" title="Delete notice" @click="deleteNotice(notice)"><Trash2 :size="15" /></button>
              </div></td>
            </tr>
          </tbody>
          <tbody v-else><tr><td colspan="8" class="notices-table-state">{{ search || targetFilter || yearFilter ? 'No notices match these filters.' : 'No notices have been added yet.' }}</td></tr></tbody>
        </table>
      </div>
      <footer class="notices-table-footer">
        <div class="notices-page-size"><label for="notices-per-page">Rows per page</label><SmartSelect id="notices-per-page" v-model="perPage" :options="[10,25,50,100]" small /><span>{{ pageStart }}–{{ pageEnd }} of {{ filteredItems.length }}</span></div>
        <nav class="notices-pagination" aria-label="Notice pages"><span>Page {{ currentPage }} of {{ totalPages }}</span><button type="button" aria-label="Previous page" :disabled="currentPage <= 1" @click="currentPage--"><ChevronLeft :size="16" /></button><button v-for="number in pageNumbers" :key="number" type="button" class="notices-page-number" :class="{ current: number === currentPage }" :aria-current="number === currentPage ? 'page' : undefined" @click="currentPage = number">{{ number }}</button><button type="button" aria-label="Next page" :disabled="currentPage >= totalPages" @click="currentPage++"><ChevronRight :size="16" /></button></nav>
      </footer>
    </section>

    <div v-if="formOpen" class="notices-overlay" @click.self="closeForm" @keydown.esc="closeForm">
      <section class="notices-dialog notices-dialog--form" role="dialog" aria-modal="true" aria-labelledby="notice-form-title">
        <header><div><p class="notices-eyebrow">SCHOOL COMMUNITY</p><h2 id="notice-form-title">{{ editingId ? 'Edit notice' : 'Create a notice' }}</h2><p>{{ editingId ? 'Update the announcement details.' : 'Write an announcement and choose who should see it.' }}</p></div><button type="button" class="notices-dialog-close" aria-label="Close form" @click="closeForm">×</button></header>
        <form class="notices-form" @submit.prevent="save">
          <label class="notices-form__wide">Title<input v-model.trim="form.title" maxlength="255" placeholder="Notice title" required></label>
          <label class="notices-form__wide">Details<textarea v-model.trim="form.body" rows="6" placeholder="Write the notice details" required></textarea></label>
          <label>Audience<SmartSelect v-model="form.target" :options="targetOptions" aria-label="Notice audience" /></label>
          <label>Publish date<input v-model="form.publish_date" type="date"></label>
          <label>Expiry date<input v-model="form.expiry_date" type="date" :min="form.publish_date || undefined"></label>
          <label class="notices-publish-toggle"><input v-model="form.is_published" type="checkbox"><span><b>Publish now</b><small>Turn off to save this notice as a draft.</small></span></label>
          <p v-if="formError" class="notices-form-error" role="alert">{{ formError }}</p>
          <footer class="notices-dialog-actions"><button type="button" class="notices-secondary" @click="closeForm">Cancel</button><button type="submit" class="notices-primary" :disabled="saving"><Save :size="15" />{{ saving ? 'Saving...' : editingId ? 'Update notice' : 'Save notice' }}</button></footer>
        </form>
      </section>
    </div>

    <div v-if="viewingNotice" class="notices-overlay" @click.self="viewingNotice = null" @keydown.esc="viewingNotice = null">
      <section class="notices-dialog notices-dialog--view" role="dialog" aria-modal="true" aria-labelledby="notice-view-title">
        <header><div><p class="notices-eyebrow">NOTICE DETAILS</p><h2 id="notice-view-title">{{ viewingNotice.title }}</h2><p>{{ targetLabel(viewingNotice.target) }} · {{ dateLabel(viewingNotice.publish_date) }}</p></div><button type="button" class="notices-dialog-close" aria-label="Close details" @click="viewingNotice = null">×</button></header>
        <p class="notices-view-body">{{ viewingNotice.body }}</p>
        <div class="notices-view-meta"><span>Expires <b>{{ dateLabel(viewingNotice.expiry_date) }}</b></span><span :class="isPublished(viewingNotice) ? 'is-published' : 'is-draft'">{{ isPublished(viewingNotice) ? 'Published' : 'Draft' }}</span></div>
        <footer class="notices-dialog-actions"><button type="button" class="notices-secondary" @click="viewingNotice = null">Close</button><button type="button" class="notices-primary" @click="editNotice(viewingNotice)"><Pencil :size="15" />Edit notice</button></footer>
      </section>
    </div>

    <div v-if="confirmDialog.open" class="notices-overlay notices-confirm-overlay" @click.self="resolveConfirmation(false)">
      <section ref="confirmDialogElement" class="notices-confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="notice-confirm-title" aria-describedby="notice-confirm-description" tabindex="-1" @keydown="handleConfirmKeydown">
        <span class="notices-confirm-icon"><Trash2 :size="21" /></span><p class="notices-eyebrow">NOTICE MANAGEMENT</p><h2 id="notice-confirm-title">{{ confirmDialog.title }}</h2><p id="notice-confirm-description">{{ confirmDialog.description }}</p>
        <footer class="notices-dialog-actions"><button ref="cancelConfirmButton" type="button" class="notices-secondary" @click="resolveConfirmation(false)">Cancel</button><button type="button" class="notices-danger-button" @click="resolveConfirmation(true)">{{ confirmDialog.confirmLabel }}</button></footer>
      </section>
    </div>
  </main>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import api from '../../services/api'
import { CircleCheck, ChevronLeft, ChevronRight, Eye, FileText, Megaphone, Pencil, Plus, Save, Search, SearchX, Trash2, UsersRound } from '@lucide/vue'

const items = ref([]), selected = ref([]), loading = ref(false), saving = ref(false)
const search = ref(''), targetFilter = ref(''), yearFilter = ref(''), activeTab = ref('all')
const currentPage = ref(1), perPage = ref(25), message = ref(''), messageIsError = ref(false)
const formOpen = ref(false), editingId = ref(null), viewingNotice = ref(null), formError = ref('')
const confirmDialogElement = ref(null), cancelConfirmButton = ref(null)
const confirmDialog = ref({ open: false, title: '', description: '', confirmLabel: 'Delete notice' })
let pendingConfirmation = null, previousFocusElement = null
const form = reactive({ title: '', body: '', publish_date: '', expiry_date: '', target: 'all', is_published: true })
const targetOptions = [{ value: 'all', label: 'Everyone' }, { value: 'students', label: 'Students' }, { value: 'teachers', label: 'Teachers' }]
const yearOptions = computed(() => [...new Set(items.value.map(item => String(item.publish_date || '').slice(0,4)).filter(value => value.length === 4))].sort((a,b) => b.localeCompare(a)))
const publishedCount = computed(() => items.value.filter(isPublished).length)
const draftCount = computed(() => items.value.length - publishedCount.value)
const filteredItems = computed(() => items.value.filter(item => {
  const published = isPublished(item)
  const matchesTab = activeTab.value === 'all' || (activeTab.value === 'published' ? published : !published)
  const matchesTarget = !targetFilter.value || item.target === targetFilter.value
  const matchesYear = !yearFilter.value || String(item.publish_date || '').slice(0,4) === yearFilter.value
  const query = search.value.toLowerCase()
  const matchesSearch = !query || [item.title, item.body, item.target].some(value => String(value || '').toLowerCase().includes(query))
  return matchesTab && matchesTarget && matchesYear && matchesSearch
}).sort((a,b) => String(b.publish_date || '').localeCompare(String(a.publish_date || '')) || Number(b.id)-Number(a.id)))
const totalPages = computed(() => Math.max(1, Math.ceil(filteredItems.value.length / Number(perPage.value || 25))))
const pageItems = computed(() => filteredItems.value.slice((currentPage.value-1)*Number(perPage.value||25),currentPage.value*Number(perPage.value||25)))
const pageStart = computed(() => filteredItems.value.length ? (currentPage.value-1)*Number(perPage.value||25)+1 : 0)
const pageEnd = computed(() => Math.min(currentPage.value*Number(perPage.value||25),filteredItems.value.length))
const pageNumbers = computed(() => { const last=totalPages.value,count=Math.min(5,last),start=Math.max(1,Math.min(currentPage.value-2,last-count+1));return Array.from({length:count},(_,index)=>start+index) })
const allPageSelected = computed(() => pageItems.value.length>0 && pageItems.value.every(item=>selected.value.includes(item.id)))
const partiallySelected = computed(() => pageItems.value.some(item=>selected.value.includes(item.id)) && !allPageSelected.value)

function isPublished(notice) { return notice.is_published === true || Number(notice.is_published) === 1 }
function targetLabel(target) { return ({ all: 'Everyone', students: 'Students', teachers: 'Teachers' })[target] || 'Everyone' }
function dateLabel(value) { if(!value)return 'Not set';const raw=String(value).slice(0,10);const date=new Date(`${raw}T00:00:00`);return Number.isNaN(date.getTime())?raw:date.toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'}) }
function preview(value) { const text=String(value||'').replace(/\s+/g,' ').trim();return text.length>100?`${text.slice(0,100)}...`:text }
function showMessage(text,isError=false) { message.value=text;messageIsError.value=isError }
async function load() { loading.value=true;try{const first=await api.get('/notices',{params:{per_page:100,page:1}});const rows=[...(first.data.data||[])];const last=Math.max(1,Number(first.data.last_page)||1);for(let page=2;page<=last;page++){const next=await api.get('/notices',{params:{per_page:100,page}});rows.push(...(next.data.data||[]))}items.value=rows}catch(error){showMessage(error.response?.data?.message||'Notices could not be loaded.',true)}finally{loading.value=false} }
function setTab(tab) { activeTab.value=tab;selected.value=[];currentPage.value=1 }
function clearFilters() { search.value='';targetFilter.value='';yearFilter.value='';selected.value=[];currentPage.value=1 }
function toggleNotice(id,checked) { selected.value=checked?[...new Set([...selected.value,id])]:selected.value.filter(value=>value!==id) }
function toggleAll(checked) { const ids=new Set(pageItems.value.map(item=>item.id));selected.value=checked?[...new Set([...selected.value,...ids])]:selected.value.filter(id=>!ids.has(id)) }
function resetForm() { Object.assign(form,{title:'',body:'',publish_date:'',expiry_date:'',target:'all',is_published:true}) }
function openCreate() { editingId.value=null;formError.value='';resetForm();formOpen.value=true }
function editNotice(notice) { viewingNotice.value=null;editingId.value=notice.id;formError.value='';Object.assign(form,{title:notice.title||'',body:notice.body||'',publish_date:String(notice.publish_date||'').slice(0,10),expiry_date:String(notice.expiry_date||'').slice(0,10),target:notice.target||'all',is_published:isPublished(notice)});formOpen.value=true }
function closeForm() { formOpen.value=false;editingId.value=null;formError.value='';resetForm() }
async function save() { saving.value=true;formError.value='';try{const payload={...form};if(editingId.value){await api.put(`/notices/${editingId.value}`,payload);showMessage('Notice updated.')}else{await api.post('/notices',payload);showMessage('Notice created.')}closeForm();selected.value=[];await load()}catch(error){formError.value=Object.values(error.response?.data?.errors||{}).flat().join(' ')||error.response?.data?.message||'Notice could not be saved.'}finally{saving.value=false} }
function viewNotice(notice) { viewingNotice.value={...notice} }
function requestConfirmation(options) { return new Promise(resolve=>{previousFocusElement=document.activeElement;pendingConfirmation=resolve;confirmDialog.value={open:true,...options};nextTick(()=>cancelConfirmButton.value?.focus())}) }
function resolveConfirmation(confirmed) { confirmDialog.value.open=false;const resolve=pendingConfirmation;pendingConfirmation=null;if(resolve)resolve(confirmed);nextTick(()=>previousFocusElement?.focus?.()) }
function handleConfirmKeydown(event) { if(event.key==='Escape'){event.preventDefault();resolveConfirmation(false);return}if(event.key!=='Tab')return;const buttons=confirmDialogElement.value?.querySelectorAll('button:not([disabled])');if(!buttons?.length)return;const first=buttons[0],last=buttons[buttons.length-1];if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus()}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus()} }
async function deleteNotice(notice) { if(!await requestConfirmation({title:'Delete this notice?',description:`"${notice.title}" will be permanently deleted. This action cannot be undone.`,confirmLabel:'Delete notice'}))return;try{await api.delete(`/notices/${notice.id}`);selected.value=selected.value.filter(id=>id!==notice.id);showMessage('Notice deleted.');await load()}catch(error){showMessage(error.response?.data?.message||'Notice could not be deleted.',true)} }
async function deleteSelected() { if(!selected.value.length)return;const ids=[...selected.value];if(!await requestConfirmation({title:`Delete ${ids.length} notices?`,description:`${ids.length} selected notices will be permanently deleted. This action cannot be undone.`,confirmLabel:'Delete selected'}))return;try{for(const id of ids)await api.delete(`/notices/${id}`);selected.value=[];showMessage(`${ids.length} notices deleted.`);await load()}catch(error){showMessage(error.response?.data?.message||'Some selected notices could not be deleted.',true);await load()} }
watch([search,targetFilter,yearFilter,perPage],()=>{currentPage.value=1;selected.value=[]})
watch(totalPages,value=>{if(currentPage.value>value)currentPage.value=value})
onMounted(load)
</script>

<style scoped>
.notices-page { width:100%; max-width:none; margin:0 auto; padding-bottom:30px; color:var(--ink-strong); }
.notices-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:20px; margin-bottom:19px; }
.notices-eyebrow { margin:0 0 6px; color:var(--green); font-size:.75rem; font-weight:800; letter-spacing:.13em; text-transform:uppercase; }
.notices-heading h1 { margin:0; font-size:clamp(1.5rem,3vw,1.9rem); letter-spacing:-.045em; }
.notices-intro { margin:6px 0 0; color:var(--muted); font-size:.875rem; }
.notices-primary,.notices-secondary,.notices-danger-button { display:inline-flex; min-height:39px; align-items:center; justify-content:center; gap:7px; padding:8px 13px; border:1px solid var(--green); border-radius:9px; background:var(--green); color:#fff; font:inherit; font-size:.8125rem; font-weight:700; cursor:pointer; }
.notices-primary:hover { background:var(--green-deep); }
.notices-primary:disabled { opacity:.55; cursor:wait; }
.notices-secondary { border-color:var(--line); background:#fff; color:#405654; }
.notices-tabs { display:flex; gap:5px; margin-bottom:14px; padding:4px; border:1px solid var(--line); border-radius:13px; background:#f2f6f3; }
.notices-tabs button { display:inline-flex; min-height:36px; align-items:center; gap:6px; padding:7px 12px; border:0; border-radius:9px; background:transparent; color:#62736f; font:inherit; font-size:.8125rem; font-weight:600; cursor:pointer; }
.notices-tabs button.selected { background:#fff; color:var(--green-deep); box-shadow:0 1px 4px rgba(20,60,50,.1); }
.notices-tabs button span { display:grid; min-width:19px; height:19px; place-items:center; padding:0 5px; border-radius:99px; background:var(--green-pale); font-size:.75rem; }
.notices-message { margin:0 0 12px; padding:10px 13px; border:1px solid #d8e8df; border-radius:11px; background:var(--green-pale); color:var(--green-deep); font-size:.8125rem; font-weight:600; }
.notices-message.message-error { border-color:#f0d8d8; background:#fff5f4; color:#a33b35; }
.notices-tools { display:grid; grid-template-columns:minmax(240px,1fr) minmax(145px,190px) minmax(120px,150px) auto; align-items:center; gap:9px; margin-bottom:12px; padding:13px; border:1px solid var(--line); border-radius:15px; background:#fff; }
.notices-search { display:flex; min-height:39px; align-items:center; gap:8px; padding:0 10px; border:1px solid #dce6e1; border-radius:10px; color:#788984; }
.notices-search input { width:100%; min-height:35px; margin:0; padding:6px 0; border:0; background:transparent; box-shadow:none; font-size:.8125rem; }
.notices-tools>.smart-select { width:auto; min-width:120px; }
.notices-clear { min-height:36px; padding:6px 9px; border:0; background:transparent; color:var(--green-deep); font:inherit; font-size:.8125rem; font-weight:650; cursor:pointer; }
.notices-bulk-toolbar { display:flex; align-items:center; gap:10px; margin:0 0 10px; padding:9px 12px; border:1px solid #dce8e1; border-radius:11px; background:var(--green-pale); color:#45605b; font-size:.8125rem; font-weight:700; }
.notices-danger,.notices-danger-button { min-height:34px; padding:7px 10px; border-color:#f0d8d8; background:#fff5f4; color:#a33b35; font:inherit; font-size:.8125rem; font-weight:700; cursor:pointer; }
.notices-table-frame { overflow:hidden; border:1px solid var(--line); border-radius:16px; background:#fff; box-shadow:var(--shadow-sm); }
.notices-table-scroll { overflow-x:auto; }
.notices-table { width:100%; min-width:970px; margin:0; border:0; box-shadow:none; border-collapse:separate; border-spacing:0; color:#435755; font-size:.8125rem; }
.notices-table th { padding:12px 13px; border-bottom:1px solid var(--line); background:#edf4f1; color:#546b65; font-size:.75rem; letter-spacing:.07em; text-align:left; text-transform:uppercase; }
.notices-table td { padding:11px 13px; border-bottom:1px solid #edf1ef; vertical-align:middle; }
.notices-table tbody tr:nth-child(even) td { background:#f7faf8; }
.notices-table tbody tr:hover td { background:var(--green-pale); }
.notices-table tbody tr:last-child td { border-bottom:0; }
.notices-checkbox-col { width:40px; text-align:center; }
.notices-checkbox-col input { margin:0; accent-color:var(--green); }
.notices-title { display:block; max-width:330px; overflow:hidden; color:var(--ink-strong); text-overflow:ellipsis; white-space:nowrap; }
.notices-preview { display:block; max-width:360px; overflow:hidden; margin-top:4px; color:var(--muted); font-size:.75rem; text-overflow:ellipsis; white-space:nowrap; }
.notices-audience { display:inline-flex; align-items:center; gap:6px; color:#4e6660; white-space:nowrap; }
.notices-status { display:inline-flex; padding:4px 8px; border:1px solid #d8e8df; border-radius:999px; background:var(--green-pale); color:var(--green-deep); font-size:.75rem; font-weight:750; }
.notices-status.is-draft,.notices-view-meta .is-draft { border-color:#e5e4df; background:#f3f3ef; color:#71726b; }
.notices-action-col { width:125px; text-align:right; }
.notices-row-actions { display:flex; justify-content:flex-end; gap:5px; }
.notices-row-icon { display:inline-flex; width:30px; min-width:30px; height:30px; min-height:30px; align-items:center; justify-content:center; padding:0; border:1px solid #dce6e1; border-radius:9px; background:#f6f9f7; color:var(--green-deep); cursor:pointer; }
.notices-row-icon.is-danger { border-color:#f0d8d8; background:#fff5f4; color:#a33b35; }
.notices-table-state { height:130px; color:var(--muted); text-align:center; }
.notices-table-footer { display:flex; min-height:57px; align-items:center; justify-content:space-between; gap:15px; padding:10px 14px; border-top:1px solid var(--line); background:#fff; color:#667975; font-size:.8125rem; }
.notices-page-size,.notices-pagination { display:flex; align-items:center; gap:8px; }
.notices-page-size label { margin:0; font-size:.8125rem; }
.notices-page-size .smart-select { width:auto; min-width:68px; }
.notices-pagination button { display:grid; width:31px; min-width:31px; min-height:31px; place-items:center; padding:0; border:1px solid #dce6e1; border-radius:8px; background:#fff; color:#405654; cursor:pointer; }
.notices-pagination button.notices-page-number { width:auto; padding:0 8px; font-size:.75rem; }
.notices-pagination button.current { border-color:var(--green); background:var(--green); color:#fff; }
.notices-pagination button:disabled { opacity:.4; cursor:not-allowed; }
.notices-overlay { position:fixed; z-index:1100; inset:0; display:grid; place-items:center; padding:20px; background:rgba(18,34,30,.48); backdrop-filter:blur(5px); }
.notices-dialog,.notices-confirm-dialog { width:min(560px,100%); max-height:min(90vh,850px); overflow-y:auto; padding:24px; border:1px solid rgba(218,229,223,.95); border-radius:20px; background:#fff; box-shadow:0 26px 80px rgba(15,39,32,.24); }
.notices-dialog--form { width:min(760px,100%); }
.notices-dialog>header { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; }
.notices-dialog h2,.notices-confirm-dialog h2 { margin:0; color:var(--ink-strong); font-size:1.25rem; letter-spacing:-.03em; }
.notices-dialog header p:not(.notices-eyebrow) { margin:6px 0 0; color:var(--muted); font-size:.875rem; }
.notices-dialog-close { display:grid; width:32px; height:32px; place-items:center; border:1px solid var(--line); border-radius:8px; background:#fff; color:#58716d; font-size:1.125rem; cursor:pointer; }
.notices-form { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; margin-top:19px; }
.notices-form label { display:grid; min-width:0; gap:6px; color:#48635e; font-size:.8125rem; font-weight:650; }
.notices-form input:not([type=checkbox]),.notices-form textarea { width:100%; min-width:0; padding:10px 11px; border:1px solid #dce6e1; border-radius:9px; background:#fff; color:#29433e; font:inherit; font-size:.875rem; }
.notices-form textarea { min-height:130px; resize:vertical; line-height:1.5; }
.notices-form__wide,.notices-form-error,.notices-dialog-actions { grid-column:1/-1; }
.notices-publish-toggle { display:flex!important; align-items:center; gap:9px!important; }
.notices-publish-toggle input { width:16px; height:16px; margin:0; accent-color:var(--green); }
.notices-publish-toggle b,.notices-publish-toggle small { display:block; }
.notices-publish-toggle small { margin-top:3px; color:var(--muted); font-size:.75rem; font-weight:450; }
.notices-form-error { margin:0; color:#a33b35; font-size:.8125rem; }
.notices-dialog-actions { display:flex; justify-content:flex-end; gap:9px; margin-top:5px; }
.notices-view-body { margin:19px 0; padding:15px; border:1px solid #e5eeea; border-radius:11px; background:#fafcfb; color:#405a55; font-size:.875rem; line-height:1.65; white-space:pre-wrap; }
.notices-view-meta { display:flex; align-items:center; justify-content:space-between; gap:12px; color:var(--muted); font-size:.8125rem; }
.notices-view-meta b { margin-left:5px; color:#405a55; }
.notices-view-meta>span:last-child { padding:4px 8px; border:1px solid #d8e8df; border-radius:999px; background:var(--green-pale); color:var(--green-deep); font-size:.75rem; font-weight:750; }
.notices-confirm-overlay { z-index:1200; }
.notices-confirm-dialog { width:min(430px,100%); padding:26px; outline:0; }
.notices-confirm-icon { display:grid; width:48px; height:48px; place-items:center; border:1px solid #f1d6d4; border-radius:15px; background:#fff3f2; color:#a33b35; }
.notices-confirm-dialog .notices-eyebrow { margin-top:19px; }
.notices-confirm-dialog>p:not(.notices-eyebrow) { margin:9px 0 23px; color:#687975; font-size:.875rem; line-height:1.6; }
.notices-danger-button { min-height:40px; padding:9px 15px; border-radius:9px; }
@media(max-width:900px) { .notices-tools { grid-template-columns:repeat(2,minmax(0,1fr)); } .notices-search { grid-column:1/-1; } .notices-clear { justify-self:start; } }
@media(max-width:760px) { .notices-heading { align-items:flex-start; flex-direction:column; } .notices-tools { grid-template-columns:1fr; } .notices-search { grid-column:auto; } .notices-table-footer { align-items:flex-start; flex-direction:column; } .notices-pagination { flex-wrap:wrap; align-self:flex-end; } }
@media(max-width:560px) { .notices-heading>.notices-primary { width:100%; } .notices-tabs { overflow-x:auto; } .notices-tabs button { flex:0 0 auto; } .notices-form { grid-template-columns:1fr; } .notices-form__wide,.notices-form-error,.notices-dialog-actions { grid-column:auto; } .notices-dialog,.notices-confirm-dialog { padding:19px; } .notices-dialog-actions { flex-direction:column-reverse; } .notices-dialog-actions>* { width:100%; } .notices-page-size { flex-wrap:wrap; } .notices-pagination { justify-content:space-between; width:100%; } }
</style>
