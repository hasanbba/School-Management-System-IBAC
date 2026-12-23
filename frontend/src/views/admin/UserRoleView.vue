<template>
  <main class="users-page">
    <header class="users-heading">
      <div>
        <p class="users-eyebrow">Access control</p>
        <h1>{{ activeTab === 'users' ? 'User management' : 'Role management' }}</h1>
        <p class="users-intro">Manage workspace accounts, roles and permissions.</p>
      </div>
      <button v-if="activeTab === 'users'" class="users-primary" type="button" @click="openUserForm()"><Plus :size="15" /> New user</button>
      <button v-else class="users-primary" type="button" @click="openRoleForm()"><Plus :size="15" /> New role</button>
    </header>

    <nav class="users-tabs" role="tablist" aria-label="User and role management">
      <button type="button" role="tab" :aria-selected="activeTab === 'users'" :class="{ selected: activeTab === 'users' }" @click="changeTab('users')"><UsersRound :size="15" /> Users <span>{{ userTotal }}</span></button>
      <button type="button" role="tab" :aria-selected="activeTab === 'roles'" :class="{ selected: activeTab === 'roles' }" @click="changeTab('roles')"><ShieldCheck :size="15" /> Roles & permissions <span>{{ roles.length }}</span></button>
    </nav>

    <p v-if="message" class="users-message" :class="{ 'message-error': messageIsError }" role="status">{{ message }}</p>

    <template v-if="activeTab === 'users'">
      <section class="users-tools" aria-label="Search and filter users">
        <label class="users-search"><Search :size="17" /><input v-model="search" type="search" placeholder="Search name or email" @input="onSearch"></label>
        <SmartSelect v-model="roleFilter" :options="roleOptions" empty-label="All roles" aria-label="Filter by role" compact @change="loadUsers(1)" />
        <button class="users-clear" type="button" @click="clearFilters">Clear filters</button>
      </section>

      <div class="users-table-frame"><div class="users-table-scroll">
        <table class="users-table">
          <thead><tr>
            <th>No.</th>
            <th :aria-sort="ariaSort('name')"><button class="users-sort" type="button" @click="sortBy('name')">User <component :is="sortIcon('name')" :size="14" /></button></th>
            <th :aria-sort="ariaSort('email')"><button class="users-sort" type="button" @click="sortBy('email')">Email <component :is="sortIcon('email')" :size="14" /></button></th>
            <th>Roles</th>
            <th>Status</th>
            <th>Joined</th>
            <th class="users-actions-col">Actions</th>
          </tr></thead>
          <tbody v-if="loading"><tr><td colspan="7" class="users-table-state">Loading users…</td></tr></tbody>
          <tbody v-else-if="visibleUsers.length">
            <tr v-for="(user,index) in visibleUsers" :key="user.id">
              <td>{{ (pagination.from || 1) + index }}</td>
              <td><b class="users-name">{{ user.name }}</b><small class="users-subline">Account #{{ user.id }}</small></td>
              <td>{{ user.email }}</td>
              <td><div v-if="user.roles?.length" class="users-role-list"><span v-for="role in user.roles" :key="role.id || role.name" class="users-role-chip">{{ role.name }}</span></div><span v-else class="users-muted">No role assigned</span></td>
              <td><span class="users-status" :class="{ 'users-status-off': user.is_active === false }">{{ user.is_active === false ? 'Disabled' : 'Active' }}</span></td>
              <td>{{ dateValue(user.created_at) }}</td>
              <td class="users-actions-col"><div class="users-row-actions">
                <button class="users-row-icon" type="button" :aria-label="`${user.is_active === false ? 'Enable' : 'Disable'} ${user.name}`" :title="user.is_active === false ? 'Enable login' : 'Disable login'" @click="toggleActive(user)"><Power :size="15" /></button>
                <button class="users-row-icon" type="button" :aria-label="`View ${user.name}`" title="View" @click="viewUser(user)"><Eye :size="15" /></button>
                <button class="users-row-icon" type="button" :aria-label="`Edit ${user.name}`" title="Edit" @click="openUserForm(user)"><Pencil :size="15" /></button>
                <button class="users-row-icon users-danger-icon" type="button" :aria-label="`Delete ${user.name}`" title="Delete user" @click="askDelete('user', user)"><Trash2 :size="15" /></button>
              </div></td>
            </tr>
          </tbody>
          <tbody v-else><tr><td colspan="7" class="users-table-state">No users match your search or role filter.</td></tr></tbody>
        </table>
      </div>
      <footer class="users-table-footer">
        <div class="users-page-size"><label for="users-per-page">Rows per page</label><SmartSelect id="users-per-page" v-model="perPage" :options="[10, 20, 50, 100]" small @change="changePerPage" /><span>{{ pagination.from || 0 }}–{{ pagination.to || 0 }} of {{ pagination.total }}</span></div>
        <div class="users-pagination"><span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span><button type="button" aria-label="Previous page" :disabled="loading || pagination.current_page <= 1" @click="loadUsers(pagination.current_page - 1)"><ChevronLeft :size="16" /></button><button v-for="pageNumber in pageNumbers" :key="pageNumber" type="button" class="users-page-number" :class="{ current: pageNumber === pagination.current_page }" :aria-current="pageNumber === pagination.current_page ? 'page' : undefined" :disabled="loading" @click="loadUsers(pageNumber)">{{ pageNumber }}</button><button type="button" aria-label="Next page" :disabled="loading || pagination.current_page >= pagination.last_page" @click="loadUsers(pagination.current_page + 1)"><ChevronRight :size="16" /></button></div>
      </footer></div>
    </template>

    <template v-else>
      <section class="roles-tools" aria-label="Search roles">
        <label class="users-search"><Search :size="17" /><input v-model="roleSearch" type="search" placeholder="Search role or permission"></label>
        <span class="roles-count"><ShieldCheck :size="15" /> {{ filteredRoles.length }} {{ filteredRoles.length === 1 ? 'role' : 'roles' }}</span>
      </section>
      <div v-if="loadingRoles" class="users-state">Loading roles and permissions…</div>
      <div v-else-if="filteredRoles.length" class="roles-table-frame"><div class="users-table-scroll">
        <table class="users-table roles-table"><thead><tr><th>No.</th><th>Role</th><th>Permissions</th><th>Users</th><th class="users-actions-col">Actions</th></tr></thead>
          <tbody><tr v-for="(role,index) in filteredRoles" :key="role.id"><td>{{ index + 1 }}</td><td><b class="users-name role-name">{{ role.name }}</b><small class="users-subline">Role #{{ role.id }}</small></td><td><div v-if="role.permissions?.length" class="permission-chips"><span v-for="permission in role.permissions" :key="permission.id || permission.name" class="permission-chip">{{ permission.name }}</span></div><span v-else class="users-muted">No permissions assigned</span></td><td>{{ role.user_count ?? '—' }}</td><td class="users-actions-col"><div class="users-row-actions"><button class="users-row-icon" type="button" :aria-label="`View ${role.name}`" title="View permissions" @click="viewRole(role)"><Eye :size="15" /></button><button class="users-row-icon" type="button" :aria-label="`Edit ${role.name}`" title="Edit role" @click="openRoleForm(role)"><Pencil :size="15" /></button><button class="users-row-icon users-danger-icon" type="button" :aria-label="`Delete ${role.name}`" title="Delete role" @click="askDelete('role', role)"><Trash2 :size="15" /></button></div></td></tr></tbody>
        </table>
      </div></div>
      <div v-else class="users-state">No roles match your search.</div>
      <p class="roles-note"><ShieldCheck :size="15" /> Permissions control which admin areas an account can access. Changes apply to all users assigned to a role.</p>
    </template>

    <div v-if="formDialog.open" class="users-overlay" @click.self="closeForm">
      <section class="users-dialog" role="dialog" aria-modal="true" :aria-labelledby="formDialog.kind === 'user' ? 'user-form-title' : 'role-form-title'">
        <header class="users-dialog-head"><div class="users-dialog-icon"><component :is="formDialog.kind === 'user' ? UserRound : ShieldCheck" :size="19" /></div><div><p class="users-eyebrow">{{ formDialog.editing ? 'Update access' : 'Create access' }}</p><h2 :id="formDialog.kind === 'user' ? 'user-form-title' : 'role-form-title'">{{ formDialog.kind === 'user' ? (formDialog.editing ? 'Edit user' : 'New user') : (formDialog.editing ? 'Edit role' : 'New role') }}</h2></div><button class="users-dialog-close" type="button" aria-label="Close" @click="closeForm"><X :size="18" /></button></header>
        <form v-if="formDialog.kind === 'user'" class="users-form" @submit.prevent="saveUser">
          <div class="users-form-grid"><label>Name<input v-model.trim="userForm.name" autocomplete="name" required placeholder="Full name"></label><label>Email address<input v-model.trim="userForm.email" type="email" autocomplete="email" required placeholder="name@school.edu"></label><label class="users-field-wide">Password <span class="users-hint">{{ formDialog.editing ? 'Leave blank to keep current password' : 'At least 12 characters' }}</span><input v-model="userForm.password" type="password" :required="!formDialog.editing" :minlength="userForm.password ? 12 : undefined" autocomplete="new-password" :placeholder="formDialog.editing ? 'Leave blank to keep current password' : 'Enter a password'"></label></div>
          <fieldset class="users-choice-group"><legend>Assign roles</legend><p>Select the access roles this account should have.</p><div v-if="roles.length" class="users-check-grid"><label v-for="role in roles" :key="role.id" class="users-check"><input v-model="userForm.roles" type="checkbox" :value="role.name"><span><b>{{ role.name }}</b><small>{{ role.permissions?.length || 0 }} permissions</small></span></label></div><p v-else class="users-muted">Create a role first to assign access.</p></fieldset>
          <p v-if="formError" class="form-error" role="alert">{{ formError }}</p><footer class="users-form-actions"><button class="users-secondary" type="button" @click="closeForm">Cancel</button><button class="users-primary" type="submit" :disabled="saving"><LoaderCircle v-if="saving" :size="15" class="spin" />{{ saving ? 'Saving…' : formDialog.editing ? 'Save changes' : 'Create user' }}</button></footer>
        </form>
        <form v-else class="users-form" @submit.prevent="saveRole">
          <label>Role name<input v-model.trim="roleForm.name" required placeholder="For example, Accountant"></label>
          <fieldset class="users-choice-group"><legend>Permissions</legend><p>Choose what users with this role can manage.</p><div v-if="permissions.length" class="users-check-grid permission-grid"><label v-for="permission in permissions" :key="permission" class="users-check"><input v-model="roleForm.permissions" type="checkbox" :value="permission"><span><b>{{ permissionLabel(permission) }}</b><small>{{ permission }}</small></span></label></div><p v-else class="users-muted">No permissions are configured.</p></fieldset>
          <p v-if="formError" class="form-error" role="alert">{{ formError }}</p><footer class="users-form-actions"><button class="users-secondary" type="button" @click="closeForm">Cancel</button><button class="users-primary" type="submit" :disabled="saving"><LoaderCircle v-if="saving" :size="15" class="spin" />{{ saving ? 'Saving…' : formDialog.editing ? 'Save changes' : 'Create role' }}</button></footer>
        </form>
      </section>
    </div>

    <div v-if="detailsDialog.open" class="users-overlay" @click.self="detailsDialog.open = false"><section class="users-dialog users-details-dialog" role="dialog" aria-modal="true" :aria-labelledby="detailsDialog.kind === 'user' ? 'user-details-title' : 'role-details-title'"><header class="users-dialog-head"><div class="users-dialog-icon"><component :is="detailsDialog.kind === 'user' ? UserRound : ShieldCheck" :size="19" /></div><div><p class="users-eyebrow">Access details</p><h2 :id="detailsDialog.kind === 'user' ? 'user-details-title' : 'role-details-title'">{{ detailsDialog.item?.name }}</h2></div><button class="users-dialog-close" type="button" aria-label="Close" @click="detailsDialog.open = false"><X :size="18" /></button></header><dl v-if="detailsDialog.kind === 'user'" class="users-details"><div><dt>Email address</dt><dd>{{ detailsDialog.item?.email }}</dd></div><div><dt>Account ID</dt><dd>#{{ detailsDialog.item?.id }}</dd></div><div class="users-detail-wide"><dt>Assigned roles</dt><dd><div v-if="detailsDialog.item?.roles?.length" class="users-role-list"><span v-for="role in detailsDialog.item.roles" :key="role.id || role.name" class="users-role-chip">{{ role.name }}</span></div><span v-else>No role assigned</span></dd></div></dl><div v-else class="role-details"><p>{{ detailsDialog.item?.permissions?.length || 0 }} permissions assigned to this role.</p><div v-if="detailsDialog.item?.permissions?.length" class="permission-chips"><span v-for="permission in detailsDialog.item.permissions" :key="permission.id || permission.name" class="permission-chip">{{ permissionLabel(permission.name || permission) }}</span></div><p v-else class="users-muted">This role has no permissions.</p></div><footer class="users-form-actions"><button class="users-secondary" type="button" @click="detailsDialog.open = false">Close</button></footer></section></div>

    <div v-if="confirmDialog.open" class="users-overlay" @click.self="resolveDelete(false)"><section class="users-confirm" role="alertdialog" aria-modal="true" aria-labelledby="users-confirm-title" aria-describedby="users-confirm-description"><div class="users-confirm-icon"><Trash2 :size="20" /></div><p class="users-eyebrow">Access control</p><h2 id="users-confirm-title">{{ confirmDialog.title }}</h2><p id="users-confirm-description">{{ confirmDialog.description }}</p><footer class="users-form-actions"><button class="users-secondary" type="button" @click="resolveDelete(false)">Cancel</button><button class="users-delete-button" type="button" @click="resolveDelete(true)">Delete</button></footer></section></div>
  </main>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import api from '../../services/api'
import SmartSelect from '../../components/SmartSelect.vue'
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, Eye, LoaderCircle, Pencil, Plus, Power, Search, ShieldCheck, Trash2, UserRound, UsersRound, X } from '@lucide/vue'

const activeTab = ref('users')
const users = ref([]), roles = ref([]), permissions = ref([])
const loading = ref(false), loadingRoles = ref(false), saving = ref(false)
const search = ref(''), roleSearch = ref(''), roleFilter = ref(''), perPage = ref(20)
const message = ref(''), messageIsError = ref(false), formError = ref('')
const sort = reactive({ field: 'id', direction: 'desc' })
const pagination = reactive({ current_page: 1, last_page: 1, from: 0, to: 0, total: 0 })
const formDialog = reactive({ open: false, kind: 'user', editing: false, id: null })
const detailsDialog = reactive({ open: false, kind: 'user', item: null })
const confirmDialog = reactive({ open: false, kind: 'user', id: null, title: '', description: '' })
const userForm = reactive({ name: '', email: '', password: '', roles: [] })
const roleForm = reactive({ name: '', permissions: [] })
let searchTimer = null

const userTotal = computed(() => pagination.total)
const roleOptions = computed(() => roles.value.map(role => ({ value: role.name, label: role.name })))
const filteredRoles = computed(() => {
  const query = roleSearch.value.trim().toLowerCase()
  if (!query) return roles.value
  return roles.value.filter(role => role.name.toLowerCase().includes(query) || role.permissions?.some(permission => String(permission.name || permission).toLowerCase().includes(query)))
})
const visibleUsers = computed(() => {
  let list = [...users.value]
  if (roleFilter.value) list = list.filter(user => user.roles?.some(role => role.name === roleFilter.value))
  if (sort.field !== 'id') list.sort((a, b) => String(a[sort.field] || '').localeCompare(String(b[sort.field] || ''), undefined, { sensitivity: 'base' }) * (sort.direction === 'asc' ? 1 : -1))
  return list
})
const pageNumbers = computed(() => {
  const start = Math.max(1, pagination.current_page - 2), end = Math.min(pagination.last_page, start + 4)
  return Array.from({ length: end - start + 1 }, (_, index) => start + index)
})

function setMessage(text, error = false) { message.value = text; messageIsError.value = error }
function errorMessage(error, fallback) { return error.response?.data?.message || Object.values(error.response?.data?.errors || {}).flat()[0] || fallback }
async function loadUsers(page = 1) {
  loading.value = true
  try {
    const response = await api.get('/users', { params: { page, per_page: perPage.value, search: search.value.trim() || undefined, role: roleFilter.value || undefined } })
    const data = response.data
    users.value = Array.isArray(data) ? data : data.data || []
    pagination.current_page = data.current_page || page
    pagination.last_page = data.last_page || 1
    pagination.from = data.from || (users.value.length ? 1 : 0)
    pagination.to = data.to || users.value.length
    pagination.total = data.total ?? users.value.length
  } catch (error) { setMessage(errorMessage(error, 'Could not load user accounts.'), true) }
  finally { loading.value = false }
}
async function loadRoles() {
  loadingRoles.value = true
  try {
    const [roleResponse, permissionResponse] = await Promise.all([api.get('/roles'), api.get('/permissions')])
    roles.value = roleResponse.data || []
    permissions.value = permissionResponse.data || []
  } catch (error) { setMessage(errorMessage(error, 'Could not load roles and permissions.'), true) }
  finally { loadingRoles.value = false }
}
function onSearch() { clearTimeout(searchTimer); searchTimer = setTimeout(() => loadUsers(1), 300) }
function changePerPage() { loadUsers(1) }
function clearFilters() { search.value = ''; roleFilter.value = ''; loadUsers(1) }
function changeTab(tab) { activeTab.value = tab; message.value = ''; if (tab === 'roles' && !roles.value.length) loadRoles() }
function sortBy(field) { if (sort.field === field) sort.direction = sort.direction === 'asc' ? 'desc' : 'asc'; else { sort.field = field; sort.direction = 'asc' } }
function ariaSort(field) { return sort.field !== field ? 'none' : sort.direction === 'asc' ? 'ascending' : 'descending' }
function sortIcon(field) { return sort.field !== field ? ArrowUpDown : sort.direction === 'asc' ? ArrowUp : ArrowDown }
function permissionLabel(permission) { return String(permission || '').replace(/[-_.]+/g, ' ').replace(/\b\w/g, letter => letter.toUpperCase()) }
function dateValue(value) { return value ? String(value).slice(0, 10) : '—' }
function resetUserForm() { Object.assign(userForm, { name: '', email: '', password: '', roles: [] }) }
function resetRoleForm() { Object.assign(roleForm, { name: '', permissions: [] }) }
function openUserForm(user = null) { resetUserForm(); formError.value = ''; formDialog.kind = 'user'; formDialog.editing = Boolean(user); formDialog.id = user?.id ?? null; if (user) Object.assign(userForm, { name: user.name, email: user.email, password: '', roles: user.roles?.map(role => role.name) || [] }); formDialog.open = true }
function openRoleForm(role = null) { resetRoleForm(); formError.value = ''; formDialog.kind = 'role'; formDialog.editing = Boolean(role); formDialog.id = role?.id ?? null; if (role) Object.assign(roleForm, { name: role.name, permissions: role.permissions?.map(permission => permission.name) || [] }); formDialog.open = true }
function closeForm() { formDialog.open = false; formError.value = '' }
function viewUser(user) { detailsDialog.kind = 'user'; detailsDialog.item = user; detailsDialog.open = true }
function viewRole(role) { detailsDialog.kind = 'role'; detailsDialog.item = role; detailsDialog.open = true }
async function saveUser() {
  saving.value = true; formError.value = ''
  const payload = { name: userForm.name, email: userForm.email, roles: userForm.roles }
  if (userForm.password) payload.password = userForm.password
  try {
    if (formDialog.editing) await api.put(`/users/${formDialog.id}`, payload)
    else await api.post('/users', payload)
    closeForm(); setMessage(formDialog.editing ? 'User account updated.' : 'User account created.'); await loadUsers(formDialog.editing ? pagination.current_page : 1)
  } catch (error) { formError.value = errorMessage(error, 'Could not save this user account.') }
  finally { saving.value = false }
}
async function saveRole() {
  saving.value = true; formError.value = ''
  try {
    const payload = { name: roleForm.name, permissions: roleForm.permissions }
    if (formDialog.editing) await api.put(`/roles/${formDialog.id}`, payload)
    else await api.post('/roles', payload)
    closeForm(); setMessage(formDialog.editing ? 'Role updated.' : 'Role created.'); await loadRoles(); await loadUsers(pagination.current_page)
  } catch (error) { formError.value = errorMessage(error, 'Could not save this role.') }
  finally { saving.value = false }
}
async function toggleActive(user) {
  const disable = user.is_active !== false
  try {
    await api.put(`/users/${user.id}`, { is_active: !disable })
    setMessage(disable ? `${user.name} can no longer sign in.` : `${user.name} can sign in again.`)
    await loadUsers(pagination.current_page)
  } catch (error) { setMessage(errorMessage(error, 'The account status could not be changed.'), true) }
}
function askDelete(kind, item) { confirmDialog.kind = kind; confirmDialog.id = item.id; confirmDialog.title = kind === 'user' ? 'Delete this user?' : 'Delete this role?'; confirmDialog.description = kind === 'user' ? `Delete ${item.name} (${item.email})? This account will lose access.` : `Delete the ${item.name} role? Users assigned to it may lose these permissions.`; confirmDialog.open = true }
function resolveDelete(confirmed) { const { kind, id } = confirmDialog; confirmDialog.open = false; if (confirmed) performDelete(kind, id) }
async function performDelete(kind, id) {
  try {
    await api.delete(`/${kind === 'user' ? 'users' : 'roles'}/${id}`)
    setMessage(kind === 'user' ? 'User account deleted.' : 'Role deleted.')
    if (kind === 'user') await loadUsers(users.value.length === 1 && pagination.current_page > 1 ? pagination.current_page - 1 : pagination.current_page)
    else { await loadRoles(); await loadUsers(pagination.current_page) }
  } catch (error) { setMessage(errorMessage(error, `Could not delete this ${kind}.`), true) }
}
onMounted(async () => { await Promise.all([loadUsers(), loadRoles()]) })
onBeforeUnmount(() => clearTimeout(searchTimer))
</script>

<style scoped>
.users-status { display: inline-block; padding: 3px 9px; border-radius: 999px; background: #e8f2ee; color: var(--green); font-size: .75rem; font-weight: 700; }
.users-status-off { background: #fbe9e7; color: #a33b35; }
.users-page { width: 100%; margin: 0; padding-bottom: 32px; }
.users-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 22px; margin: 0 0 19px; }
.users-eyebrow { margin: 0 0 7px; color: var(--green); font-size: .75rem; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
.users-heading h1 { margin: 0; color: var(--ink-strong); font-size: clamp(1.55rem, 3vw, 2rem); letter-spacing: -.045em; }
.users-intro { margin: 7px 0 0; color: var(--muted); font-size: .875rem; }
.users-primary,.users-secondary,.users-delete-button { display: inline-flex; min-height: 40px; align-items: center; justify-content: center; gap: 7px; padding: 9px 14px; border: 1px solid var(--green); border-radius: 10px; background: var(--green); color: #fff; cursor: pointer; font-size: .8125rem; font-weight: 700; text-decoration: none; white-space: nowrap; }
.users-primary:hover { background: var(--green-deep); }
.users-primary:disabled { cursor: wait; opacity: .65; }
.users-secondary { border-color: var(--line); background: #fff; color: #405654; }
.users-secondary:hover { background: #f1f6f3; color: var(--green-deep); }
.users-tabs { display: flex; gap: 5px; margin-bottom: 13px; padding: 4px; border: 1px solid var(--line); border-radius: 13px; background: #f2f6f3; }
.users-tabs button { display: inline-flex; min-height: 36px; align-items: center; gap: 7px; padding: 7px 12px; border: 0 !important; border-radius: 9px; background: transparent !important; box-shadow: none !important; color: #62736f !important; font-size: .8125rem; }
.users-tabs button.selected { background: #fff !important; color: var(--green-deep) !important; box-shadow: 0 1px 4px rgba(20,60,50,.1) !important; }
.users-tabs button span { display: inline-grid; min-width: 20px; height: 20px; place-items: center; padding: 0 5px; border-radius: 999px; background: #edf4f1; color: #587069; font-size: .75rem; font-weight: 750; }
.users-message { margin: 0 0 12px; padding: 10px 13px; border: 1px solid #d8e8df; border-radius: 11px; background: var(--green-pale); color: var(--green-deep); font-size: .8125rem; font-weight: 600; }
.users-message.message-error,.form-error { border-color: #f0d8d8; background: #fff5f4; color: #a33b35; }
.users-tools,.roles-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; margin-bottom: 12px; padding: 13px; border: 1px solid var(--line); border-radius: 15px; background: #fff; }
.users-search { display: flex; min-width: min(300px,100%); min-height: 39px; flex: 1 1 260px; align-items: center; gap: 8px; padding: 0 10px; border: 1px solid #dce6e1; border-radius: 10px; color: #788984; }
.users-search input { width: 100%; min-height: 35px; padding: 6px 0; border: 0; background: transparent; box-shadow: none; font-size: .8125rem; }
.users-tools > .smart-select { width: auto; min-width: 155px; flex: 0 1 190px; }
.users-clear { min-height: 36px; padding: 6px 9px; border: 0 !important; background: transparent !important; box-shadow: none !important; color: var(--green-deep) !important; font-size: .8125rem; }
.users-table-frame,.roles-table-frame { overflow: hidden; border: 1px solid var(--line); border-radius: 16px; background: #fff; box-shadow: var(--shadow-sm); }
.users-table-scroll { overflow-x: auto; }
.users-table { width: 100%; min-width: 760px; margin: 0; border: 0 !important; border-radius: 0; box-shadow: none; border-collapse: separate; border-spacing: 0; }
.users-table th { padding: 12px 13px !important; border-bottom: 1px solid var(--line); background: #edf4f1 !important; color: #546b65 !important; font-size: .75rem !important; letter-spacing: .07em; text-transform: uppercase; }
.users-table td { padding: 11px 13px !important; border-bottom: 1px solid #edf1ef; color: #435755; font-size: .8125rem; vertical-align: middle; }
.users-table tbody tr:nth-child(even) td { background: #f7faf8 !important; }
.users-table tbody tr:hover td { background: var(--green-pale) !important; }
.users-table tbody tr:last-child td { border-bottom: 0; }
.users-sort { display: inline-flex; min-height: 20px; align-items: center; gap: 6px; padding: 0; border: 0 !important; border-radius: 0; background: transparent !important; box-shadow: none !important; color: #546b65 !important; font-size: inherit; font-weight: inherit; letter-spacing: inherit; text-align: left; text-transform: inherit; white-space: nowrap; }
.users-sort :deep(svg) { color: #82938d; }
.users-name { display: block; color: var(--ink-strong); font-size: .8125rem; }
.users-subline { display: block; margin-top: 4px; color: var(--muted); font-size: .75rem; }
.users-role-list,.permission-chips { display: flex; flex-wrap: wrap; gap: 5px; }
.users-role-chip,.permission-chip { display: inline-flex; min-height: 23px; align-items: center; padding: 4px 8px; border: 1px solid #d8e8df; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size: .75rem; font-weight: 700; }
.users-status { display: inline-flex; padding: 4px 8px; border: 1px solid #d8e8df; border-radius: 999px; background: var(--green-pale); color: var(--green-deep); font-size: .75rem; font-weight: 750; }
.users-muted { color: var(--muted); font-size: .8125rem; }
.users-actions-col { width: 112px; text-align: right; }
.users-row-actions { display: flex; justify-content: flex-end; gap: 5px; }
.users-row-icon { display: inline-flex; width: 30px; min-width: 30px; height: 30px; min-height: 30px; align-items: center; justify-content: center; padding: 0; border: 1px solid #dce6e1; border-radius: 9px; background: #f6f9f7; color: var(--green-deep); cursor: pointer; }
.users-danger-icon { border-color: #f0d8d8 !important; background: #fff5f4 !important; color: #a33b35 !important; }
.users-table-state { height: 120px; color: var(--muted) !important; text-align: center; }
.users-table-footer { display: flex; min-height: 57px; align-items: center; justify-content: space-between; gap: 15px; padding: 10px 14px; border-top: 1px solid var(--line); background: #fff; color: #667975; font-size: .8125rem; }
.users-page-size,.users-pagination { display: flex; align-items: center; gap: 8px; }
.users-page-size .smart-select { width: auto; min-width: 68px; }
.users-pagination button { display: grid; width: 31px; min-width: 31px; min-height: 31px; place-items: center; padding: 0; border: 1px solid #dce6e1 !important; border-radius: 8px; background: #fff !important; box-shadow: none !important; color: #405654 !important; }
.users-pagination button.users-page-number { width: auto; min-width: 31px; padding: 0 8px; font-size: .75rem; }
.users-pagination button.users-page-number.current { border-color: var(--green) !important; background: var(--green) !important; color: #fff !important; }
.users-pagination button:disabled { opacity: .4; }
.roles-tools { justify-content: space-between; }
.roles-tools .users-search { max-width: 520px; }
.roles-count { display: inline-flex; align-items: center; gap: 7px; color: #60736e; font-size: .8125rem; font-weight: 700; }
.roles-table { min-width: 720px; }
.role-name { text-transform: capitalize; }
.permission-chip { border-color: #dce6e1; background: #f6f9f7; color: #546b65; font-weight: 600; }
.roles-note { display: flex; align-items: center; gap: 8px; margin: 13px 2px 0; color: var(--muted); font-size: .8125rem; }
.roles-note :deep(svg) { flex: 0 0 auto; color: var(--green); }
.users-state { padding: 32px 20px; border: 1px solid var(--line); border-radius: 15px; background: #fff; color: var(--muted); text-align: center; }
.users-overlay { position: fixed; z-index: 1200; inset: 0; display: grid; place-items: center; overflow-y: auto; padding: 20px; background: rgba(18,34,30,.48); backdrop-filter: blur(5px); }
.users-dialog,.users-confirm { width: min(640px,100%); max-height: min(90vh,900px); overflow-y: auto; padding: 24px; border: 1px solid rgba(218,229,223,.95); border-radius: 20px; background: #fff; box-shadow: 0 26px 80px rgba(15,39,32,.24); }
.users-dialog-head { display: flex; align-items: center; gap: 12px; margin-bottom: 21px; padding-bottom: 16px; border-bottom: 1px solid #edf1ef; }
.users-dialog-icon { display: grid; width: 43px; height: 43px; flex: 0 0 43px; place-items: center; border: 1px solid #d8e8df; border-radius: 13px; background: var(--green-pale); color: var(--green-deep); }
.users-dialog-head > div:nth-child(2) { flex: 1; }
.users-dialog-head .users-eyebrow { margin-bottom: 3px; }
.users-dialog-head h2 { margin: 0; color: var(--ink-strong); font-size: 1.125rem; letter-spacing: -.03em; }
.users-dialog-close { display: grid; width: 34px; height: 34px; place-items: center; border: 1px solid var(--line); border-radius: 9px; background: #fff; color: #536a64; }
.users-form { display: grid; gap: 16px; }
.users-form label { display: grid; gap: 6px; color: #405654; font-size: .8125rem; font-weight: 700; }
.users-form input:not([type=checkbox]) { width: 100%; min-height: 42px; padding: 9px 11px; border: 1px solid #dce6e1; border-radius: 10px; background: #fff; color: var(--ink-strong); font-size: .875rem; }
.users-form input:focus { border-color: #5b9f8c; outline: 0; box-shadow: 0 0 0 2px rgba(25,136,115,.1); }
.users-hint { color: var(--muted); font-weight: 450; }
.users-form-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 13px; }
.users-field-wide { grid-column: 1 / -1; }
.users-choice-group { min-width: 0; margin: 0; padding: 14px; border: 1px solid var(--line); border-radius: 13px; }
.users-choice-group legend { padding: 0 5px; color: var(--ink-strong); font-size: .875rem; font-weight: 750; }
.users-choice-group > p { margin: 0 0 12px; color: var(--muted); font-size: .8125rem; }
.users-check-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 8px; max-height: 260px; overflow: auto; }
.users-check { display: flex !important; min-height: 53px; grid-template-columns: 16px minmax(0,1fr); align-items: center; gap: 9px !important; padding: 8px 9px; border: 1px solid #e5ece8; border-radius: 10px; background: #fbfcfb; cursor: pointer; }
.users-check input { width: 15px; height: 15px; margin: 0; accent-color: var(--green); }
.users-check span { display: grid; gap: 3px; min-width: 0; }
.users-check b { color: var(--ink-strong); font-size: .8125rem; }
.users-check small { color: var(--muted); font-size: .75rem; font-weight: 450; }
.permission-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
.form-error { margin: 0; padding: 10px 12px; border: 1px solid; border-radius: 10px; font-size: .8125rem; }
.users-form-actions { display: flex; justify-content: flex-end; gap: 9px; margin-top: 2px; }
.users-details-dialog { width: min(520px,100%); }
.users-details { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 9px; margin: 0; }
.users-details > div { min-width: 0; padding: 12px; border: 1px solid #edf1ef; border-radius: 11px; background: #fbfcfb; }
.users-details dt { margin-bottom: 5px; color: #738480; font-size: .75rem; font-weight: 700; }
.users-details dd { margin: 0; overflow-wrap: anywhere; color: var(--ink-strong); font-size: .875rem; font-weight: 600; }
.users-detail-wide { grid-column: 1 / -1; }
.role-details { display: grid; gap: 12px; color: #536a64; font-size: .8125rem; }
.role-details p { margin: 0; }
.users-confirm { width: min(430px,100%); padding: 25px; }
.users-confirm-icon { display: grid; width: 46px; height: 46px; place-items: center; border: 1px solid #f1d6d4; border-radius: 14px; background: #fff3f2; color: #a33b35; }
.users-confirm .users-eyebrow { margin: 17px 0 5px; }
.users-confirm h2 { margin: 0; color: var(--ink-strong); font-size: 1.25rem; }
.users-confirm > p:not(.users-eyebrow) { margin: 8px 0 20px; color: #687975; font-size: .875rem; line-height: 1.55; }
.users-delete-button { border-color: #a33b35; background: #a33b35; }
.spin { animation: spin .9s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
@media (max-width: 760px) { .users-heading { align-items: flex-start; flex-direction: column; gap: 14px; } .users-table-footer { align-items: flex-start; flex-direction: column; } .users-pagination { flex-wrap: wrap; align-self: flex-end; } }
@media (max-width: 560px) { .users-tabs button { flex: 1; justify-content: center; padding-inline: 8px; } .users-tools > .smart-select { width: 100%; flex-basis: 100%; } .users-form-grid,.users-check-grid,.permission-grid,.users-details { grid-template-columns: minmax(0,1fr); } .users-field-wide,.users-detail-wide { grid-column: auto; } .users-dialog { padding: 19px 16px; } .users-overlay { place-items: start center; padding: 12px; } }
</style>
