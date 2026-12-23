<template>
  <main class="activity-page">
    <header class="activity-heading">
      <div><p class="activity-eyebrow">Administration</p><h1>Activity log</h1><p>Review who changed records and when.</p></div>
      <button type="button" class="activity-refresh" :disabled="loading" @click="loadPage(page)"><RefreshCw :size="15" /> Refresh</button>
    </header>

    <section class="activity-filters" aria-label="Filter activity log">
      <label class="activity-search"><Search :size="16" /><input v-model="search" type="search" placeholder="Search user, record or module" @keydown.enter="loadPage(1)"></label>
      <select v-model="action" aria-label="Filter by action" @change="loadPage(1)"><option value="">All actions</option><option value="created">Added</option><option value="updated">Edited</option><option value="deleted">Deleted</option><option value="restored">Restored</option></select>
      <button type="button" class="activity-filter-button" @click="loadPage(1)"><Search :size="14" /> Search</button>
    </section>

    <p v-if="error" class="activity-error" role="alert">{{ error }}</p>
    <section class="activity-card">
      <div class="activity-table-scroll"><table class="activity-table"><thead><tr><th>When</th><th>User</th><th>Action</th><th>Module / record</th><th>Changes</th></tr></thead>
        <tbody v-if="loading"><tr><td colspan="5" class="activity-state">Loading activity…</td></tr></tbody>
        <tbody v-else-if="items.length"><tr v-for="entry in items" :key="entry.id">
          <td class="activity-date">{{ formatDate(entry.created_at) }}</td>
          <td><strong>{{ entry.actor_name }}</strong><small>{{ entry.actor_email || 'System action' }}</small></td>
          <td><span class="activity-action" :class="`is-${entry.action}`">{{ actionLabel(entry.action) }}</span></td>
          <td><strong>{{ entry.subject_type }}</strong><small>{{ entry.subject_label || 'Record' }}<template v-if="entry.subject_id"> · #{{ entry.subject_id }}</template></small></td>
          <td><details v-if="entry.changes"><summary>View details</summary><pre>{{ formatChanges(entry.changes) }}</pre></details><span v-else class="activity-muted">No field details</span></td>
        </tr></tbody>
        <tbody v-else><tr><td colspan="5" class="activity-state">No activity found.</td></tr></tbody>
      </table></div>
      <footer class="activity-footer"><span>{{ pagination.from || 0 }}–{{ pagination.to || 0 }} of {{ pagination.total }} records</span><div><button type="button" :disabled="loading || pagination.current_page <= 1" @click="loadPage(pagination.current_page - 1)"><ChevronLeft :size="15" /> Previous</button><span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span><button type="button" :disabled="loading || pagination.current_page >= pagination.last_page" @click="loadPage(pagination.current_page + 1)">Next <ChevronRight :size="15" /></button></div></footer>
    </section>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { ChevronLeft, ChevronRight, RefreshCw, Search } from '@lucide/vue'
import api from '../../services/api'

const items = ref([]), loading = ref(false), error = ref(''), search = ref(''), action = ref(''), page = ref(1)
const pagination = ref({ current_page: 1, last_page: 1, from: 0, to: 0, total: 0 })
async function loadPage(nextPage = 1) {
  page.value = nextPage
  loading.value = true
  error.value = ''
  try {
    const response = await api.get('/activity-logs', { params: { page: page.value, per_page: 25, search: search.value.trim() || undefined, action: action.value || undefined } })
    items.value = response.data.data || []
    pagination.value = { current_page: response.data.current_page || 1, last_page: response.data.last_page || 1, from: response.data.from || 0, to: response.data.to || 0, total: response.data.total || 0 }
  } catch (exception) {
    items.value = []
    error.value = exception.response?.status === 403 ? 'Only administrators can view the activity log.' : exception.response?.data?.message || 'Activity log could not be loaded.'
  } finally { loading.value = false }
}
function actionLabel(value) { return ({ created: 'Added', updated: 'Edited', deleted: 'Deleted', restored: 'Restored' })[value] || value }
function formatDate(value) { return value ? new Date(value).toLocaleString('en-BD', { dateStyle: 'medium', timeStyle: 'short' }) : '—' }
function formatChanges(value) { return JSON.stringify(value, null, 2) }
onMounted(() => loadPage(1))
</script>

<style scoped>
.activity-page{width:100%;padding-bottom:30px}.activity-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:18px}.activity-eyebrow{margin:0 0 6px;color:var(--green);font-size:.875rem;font-weight:800;letter-spacing:.13em;text-transform:uppercase}.activity-heading h1{margin:0;color:var(--ink-strong);font-size:clamp(1.5rem,3vw,1.9rem)}.activity-heading p:last-child{margin:6px 0 0;color:var(--muted);font-size:.875rem}.activity-refresh,.activity-filter-button{display:inline-flex;align-items:center;gap:6px;padding-inline:12px}.activity-filters{display:flex;align-items:center;gap:9px;margin-bottom:13px;padding:13px;border:1px solid var(--line);border-radius:14px;background:#fff}.activity-search{display:flex;min-width:min(320px,100%);height:35px;min-height:35px;flex:1;align-items:center;gap:8px;padding:0 10px;border:1px solid #dce6e1;border-radius:9px;color:#788984}.activity-search input{width:100%;height:35px;min-height:35px;margin:0;padding:0;border:0;background:transparent;box-shadow:none;font-size:.875rem}.activity-filters select{width:auto;min-width:145px;height:35px;min-height:35px;margin:0;padding:4px 28px 4px 10px;border:1px solid #dce6e1;border-radius:9px;font-size:.875rem}.activity-error{padding:10px 13px;border:1px solid #f0d8d8;border-radius:10px;background:#fff5f4;color:#a33b35;font-size:.875rem}.activity-card{overflow:hidden;border:1px solid var(--line);border-radius:15px;background:#fff;box-shadow:var(--shadow-sm)}.activity-table-scroll{overflow:auto}.activity-table{width:100%;min-width:900px;margin:0;border:0!important;border-collapse:separate;border-spacing:0;box-shadow:none}.activity-table th{padding:12px 13px!important;border-bottom:1px solid var(--line);background:#edf4f1!important;color:#546b65!important;font-size:.875rem!important;letter-spacing:.07em;text-align:left}.activity-table td{padding:11px 13px!important;border-bottom:1px solid #edf1ef;color:#435755;font-size:.875rem;vertical-align:top}.activity-table tbody tr:nth-child(even) td{background:#f7faf8!important}.activity-table tbody tr:last-child td{border-bottom:0}.activity-table td strong,.activity-table td small{display:block}.activity-table td strong{color:var(--ink-strong);font-size:.875rem}.activity-table td small{margin-top:4px;color:var(--muted);font-size:.875rem}.activity-date{min-width:155px;white-space:nowrap}.activity-action{display:inline-flex;padding:4px 8px;border:1px solid #d8e8df;border-radius:999px;background:var(--green-pale);color:var(--green-deep);font-size:.875rem;font-weight:750}.activity-action.is-updated{border-color:#d8e3ef;background:#f0f5fa;color:#41658b}.activity-action.is-deleted{border-color:#f0d8d8;background:#fff5f4;color:#a33b35}.activity-state{height:100px;color:var(--muted)!important;text-align:center}.activity-muted{color:var(--muted);font-size:.875rem}.activity-table details{max-width:360px}.activity-table summary{color:var(--green-deep);cursor:pointer;font-size:.875rem;font-weight:700}.activity-table pre{max-height:210px;overflow:auto;margin:7px 0 0;padding:9px;border-radius:8px;background:#f4f7f5;color:#435755;font-size:.875rem;white-space:pre-wrap;overflow-wrap:anywhere}.activity-footer{display:flex;min-height:53px;align-items:center;justify-content:space-between;gap:12px;padding:9px 13px;border-top:1px solid var(--line);color:#667975;font-size:.875rem}.activity-footer>div{display:flex;align-items:center;gap:10px}.activity-footer button{display:inline-flex;align-items:center;gap:4px;padding-inline:9px}.activity-footer button:disabled,.activity-refresh:disabled{opacity:.45}@media(max-width:650px){.activity-heading{align-items:flex-start;flex-direction:column}.activity-filters{align-items:stretch;flex-direction:column}.activity-search{min-width:0}.activity-filters select{width:100%}.activity-footer{align-items:flex-start;flex-direction:column}.activity-footer>div{align-self:flex-end;flex-wrap:wrap}}
</style>
