<template>
  <main class="cms-page">
    <header class="cms-header">
      <div><span class="cms-eyebrow">SCHOOL WEBSITE</span><h1>Website studio</h1><p>Keep your public school pages current from one workspace.</p></div>
      <a class="cms-preview-link" href="/" target="_blank" rel="noopener"><Eye :size="16" /> Preview website <ArrowUpRight :size="15" /></a>
    </header>

    <section class="cms-overview" aria-label="Website content overview">
      <article><span class="cms-overview-icon overview-green"><Globe :size="17" /></span><span><b>School profile</b><small>Identity and contact details</small></span><span class="cms-overview-state">{{ setting.school_name ? 'Ready' : 'Needs details' }}</span></article>
      <article><span class="cms-overview-icon overview-gold"><PanelsTopLeft :size="17" /></span><span><b>Homepage slides</b><small>Hero banners on your website</small></span><strong>{{ sliders.length }}</strong></article>
      <article><span class="cms-overview-icon overview-blue"><Images :size="17" /></span><span><b>Gallery photos</b><small>Moments from school life</small></span><strong>{{ galleries.length }}</strong></article>
      <article><span class="cms-overview-icon overview-violet"><Inbox :size="17" /></span><span><b>Admission enquiries</b><small>{{ enquiryPagination.total }} received</small></span><strong>{{ newEnquiries }}</strong></article>
    </section>

    <p v-if="notice" class="cms-notice" :class="{ 'is-error': noticeError }" role="status">{{ notice }}</p>

    <nav class="cms-tabs" aria-label="Website management sections" role="tablist">
      <button v-for="tab in tabs" :key="tab.id" type="button" role="tab" :aria-selected="activeTab === tab.id" :class="{ selected: activeTab === tab.id }" @click="activeTab = tab.id"><component :is="tab.icon" :size="16" /><span>{{ tab.label }}</span><small v-if="tab.count !== null">{{ tab.count }}</small></button>
    </nav>

    <div v-if="loading" class="cms-loading"><span class="cms-spinner"></span>Loading website content…</div>

    <template v-else>
      <section v-if="activeTab === 'profile'" class="cms-panel">
        <div class="cms-panel-heading"><span class="cms-panel-icon"><Building2 :size="18" /></span><div><h2>School profile</h2><p>This information appears across the public website.</p></div></div>
        <form class="cms-profile-form" @submit.prevent="saveSetting">
          <div class="cms-logo-field">
            <div class="cms-logo-preview"><img v-if="logoPreview" :src="logoPreview" alt="School logo preview"><span v-else><GraduationCap :size="34" /></span></div>
            <div class="cms-logo-copy"><b>School logo</b><small>Choose a clear PNG, JPG or WebP image.</small><label class="cms-upload-button"><Upload :size="14" /> {{ logoFile ? 'Change logo' : 'Upload logo' }}<input type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml" @change="onLogoChange"></label><button v-if="logoFile" class="cms-inline-clear" type="button" @click="clearLogo">Remove selected file</button></div>
          </div>
          <div class="cms-form-grid">
            <label>School name<input v-model.trim="setting.school_name" required maxlength="255" placeholder="Your school name"></label>
            <label>Tagline<input v-model.trim="setting.tagline" maxlength="255" placeholder="A short line about your school"></label>
            <label>Phone number<input v-model.trim="setting.phone" type="tel" maxlength="255" placeholder="School contact number"></label>
            <label>Email address<input v-model.trim="setting.email" type="email" maxlength="255" placeholder="office@school.edu"></label>
            <label class="cms-field-wide">Address<textarea v-model.trim="setting.address" rows="2" placeholder="School address"></textarea></label>
            <label class="cms-field-wide">About the school<textarea v-model.trim="setting.about" rows="4" placeholder="Introduce your school and its learning community"></textarea></label>
          </div>
          <div class="cms-subsection-heading"><span><UserRound :size="16" /></span><div><b>Principal’s message</b><small>Show a welcome note on the homepage.</small></div></div>
          <div class="cms-form-grid">
            <label>Principal name<input v-model.trim="setting.principal_name" maxlength="255" placeholder="Principal’s name"></label>
            <label>Designation<input v-model.trim="setting.principal_designation" maxlength="255" placeholder="Principal"></label>
            <label class="cms-field-wide">Message<textarea v-model.trim="setting.principal_message" rows="4" placeholder="A message to students and families"></textarea></label>
          </div>
          <footer class="cms-form-footer"><span>Changes will appear on your public website after saving.</span><button class="cms-primary" type="submit" :disabled="saving"><Save :size="15" /> {{ saving ? 'Saving…' : 'Save school profile' }}</button></footer>
        </form>
      </section>

      <section v-else-if="activeTab === 'sliders'" class="cms-content-grid">
        <form class="cms-panel cms-create-panel" @submit.prevent="addSlider">
          <div class="cms-panel-heading"><span class="cms-panel-icon cms-gold"><PanelsTopLeft :size="18" /></span><div><h2>Add homepage slide</h2><p>Set the main message visitors see first.</p></div></div>
          <label>Headline<input v-model.trim="slider.title" maxlength="255" placeholder="A bright start for every learner"></label>
          <label>Supporting text<textarea v-model.trim="slider.subtitle" rows="3" placeholder="Add a short introduction"></textarea></label>
          <label>Link URL <span class="cms-optional">Optional</span><input v-model.trim="slider.link" type="url" placeholder="https://school.edu/admissions"></label>
          <label class="cms-file-field">Slide image <span class="cms-optional">Optional</span><input type="file" accept="image/*" @change="onSliderChange"><small>Wide landscape images work best.</small></label>
          <div v-if="sliderPreview" class="cms-upload-preview"><img :src="sliderPreview" alt="Selected slide preview"><button type="button" aria-label="Remove selected slide image" @click="clearSliderImage"><X :size="15" /></button></div>
          <button class="cms-primary cms-full-button" type="submit" :disabled="savingSlider"><Plus :size="16" />{{ savingSlider ? 'Adding slide…' : 'Add homepage slide' }}</button>
        </form>
        <div class="cms-panel cms-list-panel"><div class="cms-panel-heading cms-list-heading"><span class="cms-panel-icon cms-gold"><PanelsTopLeft :size="18" /></span><div><h2>Homepage slides</h2><p>{{ sliders.length }} {{ sliders.length === 1 ? 'slide' : 'slides' }} in display order.</p></div></div>
          <div v-if="sliders.length" class="cms-slider-list"><article v-for="(item,index) in sliders" :key="item.id" class="cms-slider-card">
            <div class="cms-slider-image"><img v-if="item.image" :src="imageUrl(item.image)" :alt="item.title || 'Homepage slide'"><span v-else><Image :size="23" /></span><small>{{ String(index + 1).padStart(2,'0') }}</small></div>
            <div class="cms-slider-copy"><div><b>{{ item.title || 'Untitled slide' }}</b><span class="cms-state-pill" :class="item.is_active ? 'state-active' : 'state-muted'">{{ item.is_active ? 'Active' : 'Hidden' }}</span></div><p>{{ item.subtitle || 'No supporting text' }}</p><small v-if="item.link" class="cms-slide-link"><Link2 :size="12" /> {{ item.link }}</small></div>
            <button class="cms-icon-button is-danger" type="button" :aria-label="`Delete ${item.title || 'slide'}`" title="Delete slide" @click="deleteSlider(item)"><Trash2 :size="16" /></button>
          </article></div>
          <div v-else class="cms-empty"><span><PanelsTopLeft :size="20" /></span><b>No homepage slides yet</b><small>Add a slide to introduce your school.</small></div>
        </div>
      </section>

      <section v-else-if="activeTab === 'gallery'" class="cms-panel">
        <div class="cms-gallery-top"><div class="cms-panel-heading"><span class="cms-panel-icon cms-blue"><Images :size="18" /></span><div><h2>School gallery</h2><p>Upload campus, classroom and school event photos.</p></div></div><span class="cms-count-badge">{{ galleries.length }} photos</span></div>
        <form class="cms-gallery-form" @submit.prevent="addGallery">
          <label>Photo title<input v-model.trim="gallery.title" maxlength="255" placeholder="Annual sports day"></label>
          <label>Category<input v-model.trim="gallery.category" maxlength="255" placeholder="Events, campus, classroom"></label>
          <label class="cms-gallery-upload"><span>Photo <small>Required</small></span><input type="file" accept="image/*" required @change="onGalleryChange"></label>
          <button class="cms-primary" type="submit" :disabled="savingGallery || !galleryFile"><Plus :size="15" />{{ savingGallery ? 'Uploading…' : 'Add photo' }}</button>
        </form>
        <div v-if="galleryPreview" class="cms-gallery-selected"><img :src="galleryPreview" alt="Selected gallery photo preview"><span>{{ galleryFile?.name }}</span><button type="button" @click="clearGalleryImage">Remove</button></div>
        <div v-if="galleries.length" class="cms-gallery-grid"><article v-for="item in galleries" :key="item.id" class="cms-gallery-card">
          <div class="cms-gallery-image"><img :src="imageUrl(item.image)" :alt="item.title || 'School gallery photo'"><span v-if="item.category" class="cms-category-pill">{{ item.category }}</span><button class="cms-icon-button is-danger" type="button" :aria-label="`Delete ${item.title || 'gallery photo'}`" title="Delete photo" @click="deleteGallery(item)"><Trash2 :size="15" /></button></div>
          <div class="cms-gallery-caption"><b>{{ item.title || 'Untitled photo' }}</b><small>{{ item.category || 'Uncategorized' }}</small></div>
        </article></div>
        <div v-else class="cms-empty cms-gallery-empty"><span><Images :size="20" /></span><b>Your gallery is ready for its first photo</b><small>Choose a photo above to add it to your public gallery.</small></div>
      </section>

      <section v-else class="cms-panel cms-enquiries-panel">
        <div class="cms-enquiry-heading"><div class="cms-panel-heading"><span class="cms-panel-icon cms-violet"><Inbox :size="18" /></span><div><h2>Admission enquiries</h2><p>Review messages sent from your public admissions page.</p></div></div><span class="cms-count-badge">{{ enquiryPagination.total }} total</span></div>
        <form class="cms-enquiry-tools" @submit.prevent="loadEnquiries(1)"><label class="cms-search"><Search :size="16" /><input v-model.trim="enquirySearch" type="search" placeholder="Search student, guardian or phone"></label><select v-model="enquiryStatus" aria-label="Filter by enquiry status" @change="loadEnquiries(1)"><option value="">All statuses</option><option value="new">New</option><option value="contacted">Contacted</option><option value="admitted">Admitted</option><option value="closed">Closed</option></select><button class="cms-secondary" type="submit"><Search :size="14" />Search</button></form>
        <div class="cms-enquiry-table-wrap"><table class="cms-enquiry-table"><thead><tr><th>Student & guardian</th><th>Contact</th><th>Class</th><th>Message</th><th>Status</th><th>Update status</th></tr></thead><tbody v-if="enquiryLoading"><tr><td colspan="6" class="cms-table-state">Loading enquiries…</td></tr></tbody><tbody v-else-if="enquiries.length"><tr v-for="item in enquiries" :key="item.id"><td><b>{{ item.student_name }}</b><small>{{ item.guardian_name || 'Guardian not named' }}</small></td><td><a :href="`tel:${item.phone}`">{{ item.phone }}</a></td><td>{{ item.class || '—' }}</td><td class="cms-message-cell">{{ item.message || 'No message' }}</td><td><span class="cms-state-pill" :class="`state-${item.status}`">{{ statusLabel(item.status) }}</span></td><td><select :value="item.status" :disabled="updatingEnquiries.includes(item.id)" :aria-label="`Update status for ${item.student_name}`" @change="updateEnquiry(item,$event.target.value)"><option value="new">New</option><option value="contacted">Contacted</option><option value="admitted">Admitted</option><option value="closed">Closed</option></select></td></tr></tbody><tbody v-else><tr><td colspan="6" class="cms-table-state">No enquiries match your search.</td></tr></tbody></table></div>
        <footer class="cms-pagination"><span>Showing {{ enquiryPagination.from || 0 }}–{{ enquiryPagination.to || 0 }} of {{ enquiryPagination.total }} enquiries</span><div><button class="cms-secondary" type="button" :disabled="enquiryLoading || enquiryPagination.current_page <= 1" @click="loadEnquiries(enquiryPagination.current_page - 1)"><ChevronLeft :size="14" />Previous</button><span>Page {{ enquiryPagination.current_page }} of {{ enquiryPagination.last_page }}</span><button class="cms-secondary" type="button" :disabled="enquiryLoading || enquiryPagination.current_page >= enquiryPagination.last_page" @click="loadEnquiries(enquiryPagination.current_page + 1)">Next<ChevronRight :size="14" /></button></div></footer>
      </section>
    </template>
  </main>
</template>

<script setup>
import { confirmDialog } from '../../services/dialog'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import api from '../../services/api'
import { mediaUrl } from '../../services/media'
import { ArrowUpRight, Building2, ChevronLeft, ChevronRight, Eye, Globe, GraduationCap, Image, Images, Inbox, Link2, Megaphone, PanelsTopLeft, Plus, Save, Search, Trash2, Upload, UserRound, X } from '@lucide/vue'

const defaultSetting = () => ({ school_name: '', tagline: '', address: '', phone: '', email: '', about: '', principal_name: '', principal_designation: '', principal_message: '', logo: '' })
const setting = ref(defaultSetting()), sliders = ref([]), galleries = ref([]), enquiries = ref([])
const loading = ref(true), saving = ref(false), savingSlider = ref(false), savingGallery = ref(false), enquiryLoading = ref(false), notice = ref(''), noticeError = ref(false)
const activeTab = ref('profile'), slider = ref({ title: '', subtitle: '', link: '' }), gallery = ref({ title: '', category: '' })
const sliderFile = ref(null), galleryFile = ref(null), logoFile = ref(null), sliderPreview = ref(''), galleryPreview = ref(''), logoPreview = ref('')
const enquirySearch = ref(''), enquiryStatus = ref(''), newEnquiries = ref(0), updatingEnquiries = ref([]), enquiryPagination = ref({ current_page: 1, last_page: 1, from: 0, to: 0, total: 0 })
const tabs = computed(() => [
  { id: 'profile', label: 'School profile', icon: Building2, count: null },
  { id: 'sliders', label: 'Homepage slides', icon: PanelsTopLeft, count: sliders.value.length },
  { id: 'gallery', label: 'Gallery', icon: Images, count: galleries.value.length },
  { id: 'enquiries', label: 'Admission enquiries', icon: Inbox, count: newEnquiries.value },
])
function imageUrl(path) { return mediaUrl(path) }
function statusLabel(status) { return ({ new: 'New', contacted: 'Contacted', admitted: 'Admitted', closed: 'Closed' })[status] || status || 'New' }
function setPreview(target, file) { if (target.value) URL.revokeObjectURL(target.value); target.value = file ? URL.createObjectURL(file) : '' }
function onLogoChange(event) { logoFile.value = event.target.files?.[0] || null; setPreview(logoPreview, logoFile.value) }
function onSliderChange(event) { sliderFile.value = event.target.files?.[0] || null; setPreview(sliderPreview, sliderFile.value) }
function onGalleryChange(event) { galleryFile.value = event.target.files?.[0] || null; setPreview(galleryPreview, galleryFile.value) }
function clearLogo() { logoFile.value = null; setPreview(logoPreview, setting.value.logo ? imageUrl(setting.value.logo) : null) }
function clearSliderImage() { sliderFile.value = null; setPreview(sliderPreview, null) }
function clearGalleryImage() { galleryFile.value = null; setPreview(galleryPreview, null) }
function showNotice(message, isError = false) { notice.value = message; noticeError.value = isError; window.scrollTo({ top: 0, behavior: 'smooth' }) }
async function load() {
  loading.value = true
  try {
    const [profileResponse, sliderResponse, galleryResponse] = await Promise.all([api.get('/cms/setting'), api.get('/cms/sliders'), api.get('/cms/galleries')])
    setting.value = { ...defaultSetting(), ...(profileResponse.data || {}) }
    setPreview(logoPreview, setting.value.logo ? imageUrl(setting.value.logo) : null)
    sliders.value = sliderResponse.data || []
    galleries.value = galleryResponse.data || []
    await loadEnquiries(1, false)
  } catch (error) {
    showNotice(error.response?.data?.message || 'Website content could not be loaded.', true)
  } finally { loading.value = false }
}
async function loadEnquiries(page = 1, showErrors = true) {
  enquiryLoading.value = true
  try {
    const response = await api.get('/cms/enquiries', { params: { page, search: enquirySearch.value || undefined, status: enquiryStatus.value || undefined } })
    enquiries.value = response.data.data || []
    newEnquiries.value = response.data.new_enquiries_count || 0
    enquiryPagination.value = { current_page: response.data.current_page || 1, last_page: response.data.last_page || 1, from: response.data.from || 0, to: response.data.to || 0, total: response.data.total || 0 }
  } catch (error) {
    if (showErrors) showNotice(error.response?.data?.message || 'Admission enquiries could not be loaded.', true)
  } finally { enquiryLoading.value = false }
}
async function saveSetting() {
  saving.value = true
  const form = new FormData()
  for (const key of ['school_name','tagline','address','phone','email','about','principal_name','principal_designation','principal_message']) form.append(key, setting.value[key] || '')
  if (logoFile.value) form.append('logo', logoFile.value)
  form.append('_method', 'PUT')
  try {
    const response = await api.post('/cms/setting', form)
    setting.value = { ...defaultSetting(), ...response.data }
    clearLogo()
    showNotice('School profile saved. Your public website is updated.')
  } catch (error) { showNotice(error.response?.data?.message || 'School profile could not be saved.', true) }
  finally { saving.value = false }
}
async function addSlider() {
  savingSlider.value = true
  const form = new FormData()
  form.append('title', slider.value.title); form.append('subtitle', slider.value.subtitle); form.append('link', slider.value.link)
  if (sliderFile.value) form.append('image', sliderFile.value)
  try { await api.post('/cms/sliders', form); slider.value = { title: '', subtitle: '', link: '' }; clearSliderImage(); await loadContentLists(); showNotice('Homepage slide added.') }
  catch (error) { showNotice(error.response?.data?.message || 'Homepage slide could not be added.', true) }
  finally { savingSlider.value = false }
}
async function deleteSlider(item) {
  if (!await confirmDialog({ title: 'Delete?', message: `Delete “${item.title || 'this slide'}” from the homepage?`, confirmText: 'Delete', danger: true })) return
  try { await api.delete(`/cms/sliders/${item.id}`); sliders.value = sliders.value.filter(slide => slide.id !== item.id); showNotice('Homepage slide deleted.') }
  catch (error) { showNotice(error.response?.data?.message || 'Slide could not be deleted.', true) }
}
async function addGallery() {
  if (!galleryFile.value) return
  savingGallery.value = true
  const form = new FormData()
  form.append('title', gallery.value.title); form.append('category', gallery.value.category); form.append('image', galleryFile.value)
  try { await api.post('/cms/galleries', form); gallery.value = { title: '', category: '' }; clearGalleryImage(); await loadContentLists(); showNotice('Photo added to the gallery.') }
  catch (error) { showNotice(error.response?.data?.message || 'Photo could not be added.', true) }
  finally { savingGallery.value = false }
}
async function deleteGallery(item) {
  if (!await confirmDialog({ title: 'Delete?', message: `Delete “${item.title || 'this photo'}” from the gallery?`, confirmText: 'Delete', danger: true })) return
  try { await api.delete(`/cms/galleries/${item.id}`); galleries.value = galleries.value.filter(photo => photo.id !== item.id); showNotice('Gallery photo deleted.') }
  catch (error) { showNotice(error.response?.data?.message || 'Gallery photo could not be deleted.', true) }
}
async function loadContentLists() {
  const [sliderResponse, galleryResponse] = await Promise.all([api.get('/cms/sliders'), api.get('/cms/galleries')])
  sliders.value = sliderResponse.data || []; galleries.value = galleryResponse.data || []
}
async function updateEnquiry(item, status) {
  if (status === item.status) return
  const previousStatus = item.status
  updatingEnquiries.value = [...updatingEnquiries.value, item.id]
  try {
    const response = await api.put(`/cms/enquiries/${item.id}`, { status })
    Object.assign(item, response.data)
    if (previousStatus === 'new' && status !== 'new') newEnquiries.value = Math.max(0, newEnquiries.value - 1)
    if (previousStatus !== 'new' && status === 'new') newEnquiries.value += 1
    showNotice(`Enquiry status changed to ${statusLabel(status)}.`)
    if (enquiryStatus.value && enquiryStatus.value !== status) await loadEnquiries(enquiryPagination.value.current_page, false)
  } catch (error) { showNotice(error.response?.data?.message || 'Enquiry status could not be updated.', true); await loadEnquiries(enquiryPagination.value.current_page, false) }
  finally { updatingEnquiries.value = updatingEnquiries.value.filter(id => id !== item.id) }
}
onMounted(load)
onBeforeUnmount(() => { for (const preview of [sliderPreview, galleryPreview, logoPreview]) if (preview.value) URL.revokeObjectURL(preview.value) })
</script>

<style scoped>
.cms-page{display:grid;gap:15px;padding-bottom:30px}.cms-header{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:1px}.cms-eyebrow{color:var(--green);font-size:.875rem;font-weight:800;letter-spacing:.14em}.cms-header h1{margin:6px 0 4px;color:var(--ink-strong);font-size:clamp(1.55rem,3vw,2rem);letter-spacing:-.04em}.cms-header p{margin:0;color:var(--muted);font-size:.875rem}.cms-preview-link{display:inline-flex;height:35px;align-items:center;gap:7px;padding:0 11px;border:1px solid var(--line);border-radius:9px;background:#fff;color:#3b6258;font-size:.875rem;font-weight:700;text-decoration:none;white-space:nowrap}.cms-preview-link:hover{border-color:#c6dbd0;background:#f7faf8;color:var(--green-deep)}.cms-overview{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px}.cms-overview article{display:flex;min-width:0;align-items:center;gap:9px;padding:11px;border:1px solid #e5ece8;border-radius:12px;background:#fff}.cms-overview article>span:nth-child(2){flex:1;min-width:0}.cms-overview article b,.cms-overview article small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.cms-overview article b{color:#294841;font-size:.875rem}.cms-overview article small{margin-top:3px;color:#899994;font-size:.875rem}.cms-overview article>strong,.cms-overview-state{color:#607770;font-size:.875rem;font-weight:750;white-space:nowrap}.cms-overview-icon{display:grid;width:33px;height:33px;flex:0 0 33px;place-items:center;border-radius:10px}.overview-green{background:#edf6f0;color:#39795b}.overview-gold{background:#fbf5e8;color:#a98141}.overview-blue{background:#eff4fa;color:#5b7ea2}.overview-violet{background:#f4f0f9;color:#7965a0}.cms-notice{margin:0;padding:10px 13px;border:1px solid #d6e8dd;border-radius:10px;background:var(--green-pale);color:#2e7354;font-size:.875rem;font-weight:650}.cms-notice.is-error{border-color:#f0d8d8;background:#fff5f4;color:#a33b35}.cms-tabs{display:flex;gap:5px;overflow-x:auto;margin-top:1px;padding:4px;border:1px solid #e2e9e5;border-radius:12px;background:#f2f6f3}.cms-tabs button{display:flex;min-width:max-content;height:35px;min-height:35px;align-items:center;gap:7px;padding:0 11px!important;border:0!important;border-radius:8px;background:transparent!important;box-shadow:none!important;color:#62746e!important;font-size:.875rem;font-weight:700}.cms-tabs button.selected{background:#fff!important;color:var(--green)!important;box-shadow:0 1px 4px rgba(20,60,50,.1)!important}.cms-tabs button small{display:inline-grid;min-width:19px;height:19px;place-items:center;padding:0 5px;border-radius:99px;background:#edf3ef;color:#63756e;font-size:.875rem}.cms-loading{display:flex;min-height:260px;align-items:center;justify-content:center;gap:10px;color:#75867f;font-size:.875rem}.cms-spinner{width:17px;height:17px;border:2px solid #dce8e1;border-top-color:var(--green);border-radius:50%;animation:cms-spin .8s linear infinite}@keyframes cms-spin{to{transform:rotate(360deg)}}.cms-panel{min-width:0;padding:20px;border:1px solid #e1e9e4;border-radius:15px;background:#fff;box-shadow:0 3px 12px rgba(25,54,44,.035)}.cms-panel-heading{display:flex;align-items:center;gap:11px;margin-bottom:17px}.cms-panel-icon{display:grid;width:38px;height:38px;flex:0 0 38px;place-items:center;border:1px solid #dcebe2;border-radius:12px;background:var(--green-pale);color:#34785c}.cms-panel-icon.cms-gold{border-color:#efe3c9;background:#fbf6eb;color:#a47e3e}.cms-panel-icon.cms-blue{border-color:#dce6f2;background:#f0f5fb;color:#5a7ea2}.cms-panel-icon.cms-violet{border-color:#e4def0;background:#f5f1fa;color:#7a67a1}.cms-panel-heading h2{margin:0;color:#24463f;font-size:1rem;letter-spacing:-.02em}.cms-panel-heading p{margin:4px 0 0;color:#82918b;font-size:.875rem}.cms-profile-form{display:grid;gap:17px}.cms-logo-field{display:flex;align-items:center;gap:15px;padding:14px;border:1px solid #e8eeea;border-radius:12px;background:#fafcfb}.cms-logo-preview{display:grid;width:73px;height:73px;flex:0 0 73px;place-items:center;overflow:hidden;border:1px dashed #ccdcd2;border-radius:13px;background:#f2f7f3;color:#6d9582}.cms-logo-preview img{width:100%;height:100%;object-fit:contain}.cms-logo-copy{display:grid;justify-items:start;gap:5px}.cms-logo-copy>b{color:#34524a;font-size:.875rem}.cms-logo-copy>small{color:#899891;font-size:.875rem}.cms-upload-button{display:inline-flex;height:31px;align-items:center;gap:6px;margin-top:2px;padding:0 10px;border:1px solid #d8e5dd;border-radius:8px;background:#fff;color:#346c59;font-size:.875rem;font-weight:700;cursor:pointer}.cms-upload-button input{position:absolute;width:1px;height:1px;overflow:hidden;opacity:0}.cms-inline-clear{height:auto!important;min-height:0!important;margin:0!important;padding:0!important;border:0!important;background:none!important;box-shadow:none!important;color:#a14f47!important;font-size:.875rem;text-decoration:underline}.cms-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 14px}.cms-form-grid label,.cms-create-panel>label,.cms-gallery-form>label{display:grid;min-width:0;gap:6px;color:#526963;font-size:.875rem;font-weight:700}.cms-form-grid input,.cms-form-grid textarea,.cms-create-panel input,.cms-create-panel textarea,.cms-gallery-form input{width:100%;height:35px;min-height:35px;margin:0;padding:7px 10px;border:1px solid #dce6e1;border-radius:9px;background:#fff;color:#2c4742;font-size:.875rem}.cms-form-grid textarea,.cms-create-panel textarea{height:auto;min-height:85px;resize:vertical}.cms-form-grid input:focus,.cms-form-grid textarea:focus,.cms-create-panel input:focus,.cms-create-panel textarea:focus,.cms-gallery-form input:focus{border-color:#74ad98;outline:0;box-shadow:0 0 0 3px rgba(34,125,99,.09)}.cms-field-wide{grid-column:1/-1}.cms-subsection-heading{display:flex;align-items:center;gap:9px;padding-top:3px;border-top:1px solid #edf1ee}.cms-subsection-heading>span{display:grid;width:31px;height:31px;place-items:center;border-radius:9px;background:#f2f6f3;color:#5c8171}.cms-subsection-heading b,.cms-subsection-heading small{display:block}.cms-subsection-heading b{color:#34534a;font-size:.875rem}.cms-subsection-heading small{margin-top:3px;color:#8a9891;font-size:.875rem}.cms-form-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-top:14px;border-top:1px solid #edf1ee}.cms-form-footer>span{color:#8c9b94;font-size:.875rem}.cms-primary,.cms-secondary{display:inline-flex;height:35px;min-height:35px;align-items:center;justify-content:center;gap:6px;padding:0 11px!important;border:1px solid var(--green)!important;border-radius:9px;background:var(--green)!important;box-shadow:none!important;color:#fff!important;font-size:.875rem;font-weight:700;text-decoration:none;white-space:nowrap}.cms-primary:hover{background:var(--green)!important}.cms-primary:disabled{opacity:.55}.cms-secondary{border-color:#dce7e1!important;background:#fff!important;color:#506a62!important}.cms-secondary:hover{background:#f4f8f5!important}.cms-content-grid{display:grid;grid-template-columns:minmax(260px,.72fr) minmax(0,1.55fr);align-items:start;gap:13px}.cms-create-panel{display:grid;gap:12px}.cms-create-panel .cms-panel-heading{margin-bottom:3px}.cms-optional{margin-left:4px;color:#9aa59f;font-size:.875rem;font-weight:500}.cms-file-field input[type=file],.cms-gallery-upload input[type=file]{height:auto;min-height:35px;padding:5px;background:#f8faf9}.cms-file-field small{color:#899891;font-size:.875rem;font-weight:500}.cms-full-button{width:100%}.cms-upload-preview{position:relative;overflow:hidden;border:1px solid #e5ece8;border-radius:10px}.cms-upload-preview img{display:block;width:100%;max-height:175px;object-fit:cover}.cms-upload-preview button{position:absolute;top:7px;right:7px;display:grid;width:28px;min-width:28px;height:28px;min-height:28px;place-items:center;padding:0!important;border:1px solid rgba(255,255,255,.7)!important;border-radius:8px;background:#fff!important;color:#506a62!important}.cms-list-panel{padding:18px}.cms-list-heading{margin-bottom:8px}.cms-slider-list{display:grid}.cms-slider-card{display:flex;align-items:center;gap:12px;padding:12px 0;border-top:1px solid #edf1ee}.cms-slider-image{position:relative;display:grid;width:115px;height:70px;flex:0 0 115px;place-items:center;overflow:hidden;border-radius:10px;background:linear-gradient(130deg,#e8f0e8,#d8e8dd);color:#59836e}.cms-slider-image img{width:100%;height:100%;object-fit:cover}.cms-slider-image>small{position:absolute;top:5px;left:6px;padding:2px 5px;border-radius:5px;background:rgba(255,255,255,.88);color:#557267;font-size:.875rem;font-weight:800}.cms-slider-copy{flex:1;min-width:0}.cms-slider-copy>div{display:flex;align-items:center;gap:7px;flex-wrap:wrap}.cms-slider-copy b{overflow:hidden;color:#34514a;font-size:.875rem;text-overflow:ellipsis;white-space:nowrap}.cms-slider-copy p{margin:5px 0 0;overflow:hidden;color:#82918a;font-size:.875rem;text-overflow:ellipsis;white-space:nowrap}.cms-slide-link{display:flex;align-items:center;gap:3px;margin-top:5px;overflow:hidden;color:#6d887c;font-size:.875rem;text-overflow:ellipsis;white-space:nowrap}.cms-state-pill{display:inline-flex;align-items:center;padding:4px 7px;border:1px solid #dce9e1;border-radius:99px;background:#f0f7f2;color:#427457;font-size:.875rem;font-weight:750;white-space:nowrap}.state-muted,.state-closed{border-color:#e4e8e5;background:#f4f6f4;color:#77857f}.state-new{border-color:#f0e2c3;background:#fcf6e8;color:#987534}.state-contacted{border-color:#dce6f2;background:#f0f5fb;color:#577a9c}.state-admitted{border-color:#d6eade;background:#edf7f0;color:#387a54}.cms-icon-button{display:grid;width:32px;min-width:32px;height:32px;min-height:32px;place-items:center;padding:0!important;border:1px solid #e3eae6!important;border-radius:9px;background:#fff!important;box-shadow:none!important;color:#71867d!important}.cms-icon-button.is-danger{border-color:#f0d9d6!important;background:#fff7f5!important;color:#ad5a51!important}.cms-empty{display:grid;justify-items:center;gap:5px;padding:35px 12px;color:#82918a;text-align:center}.cms-empty>span{display:grid;width:43px;height:43px;margin-bottom:3px;place-items:center;border-radius:13px;background:#f1f6f2;color:#71917f}.cms-empty b{color:#536c62;font-size:.875rem}.cms-empty small{font-size:.875rem}.cms-gallery-top,.cms-enquiry-heading{display:flex;align-items:center;justify-content:space-between;gap:12px}.cms-gallery-top .cms-panel-heading,.cms-enquiry-heading .cms-panel-heading{margin-bottom:14px}.cms-count-badge{padding:5px 9px;border:1px solid #e2eae5;border-radius:99px;background:#f7faf8;color:#657b71;font-size:.875rem;font-weight:750;white-space:nowrap}.cms-gallery-form{display:grid;grid-template-columns:1.1fr 1fr 1.2fr auto;align-items:end;gap:10px;padding:13px;border:1px solid #e6ece8;border-radius:12px;background:#fafcfb}.cms-gallery-form>label>span{display:flex;justify-content:space-between}.cms-gallery-form>label small{color:#9a7660;font-size:.875rem}.cms-gallery-selected{display:flex;align-items:center;gap:8px;margin-top:10px;color:#647970;font-size:.875rem}.cms-gallery-selected img{width:49px;height:39px;object-fit:cover;border-radius:6px}.cms-gallery-selected span{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.cms-gallery-selected button{height:auto!important;min-height:0!important;padding:0!important;border:0!important;background:none!important;box-shadow:none!important;color:#9e534c!important;font-size:.875rem}.cms-gallery-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px;margin-top:16px}.cms-gallery-card{overflow:hidden;border:1px solid #e6ece8;border-radius:12px;background:#fff}.cms-gallery-image{position:relative;height:130px;background:#f0f4f1}.cms-gallery-image>img{display:block;width:100%;height:100%;object-fit:cover}.cms-gallery-image>.cms-icon-button{position:absolute;top:7px;right:7px;background:rgba(255,255,255,.94)!important}.cms-category-pill{position:absolute;bottom:7px;left:7px;max-width:calc(100% - 58px);overflow:hidden;padding:4px 7px;border:1px solid rgba(255,255,255,.6);border-radius:99px;background:rgba(255,255,255,.9);color:#506b60;font-size:.875rem;text-overflow:ellipsis;white-space:nowrap}.cms-gallery-caption{display:grid;gap:4px;padding:9px}.cms-gallery-caption b{overflow:hidden;color:#365149;font-size:.875rem;text-overflow:ellipsis;white-space:nowrap}.cms-gallery-caption small{color:#8a9791;font-size:.875rem}.cms-gallery-empty{margin-top:12px}.cms-enquiry-tools{display:flex;align-items:center;gap:8px;margin:0 0 12px;padding:11px;border:1px solid #e6ece8;border-radius:11px;background:#fafcfb}.cms-search{display:flex;min-width:190px;height:35px;min-height:35px;flex:1;align-items:center;gap:7px;padding:0 9px;border:1px solid #dce6e1;border-radius:8px;background:#fff;color:#81918a}.cms-search input{width:100%;height:33px;min-height:33px;margin:0;padding:0;border:0;background:transparent;box-shadow:none;color:#34514a;font-size:.875rem}.cms-enquiry-tools select,.cms-enquiry-table select{width:auto;min-width:120px;height:35px;min-height:35px;margin:0;padding:4px 25px 4px 8px;border:1px solid #dce6e1;border-radius:8px;background:#fff;color:#476158;font-size:.875rem}.cms-enquiry-table-wrap{overflow:auto;border:1px solid #e6ece8;border-radius:11px}.cms-enquiry-table{width:100%;min-width:860px;margin:0;border:0!important;border-collapse:separate;border-spacing:0;border-radius:0;box-shadow:none}.cms-enquiry-table th{padding:10px!important;border-bottom:1px solid #e1e9e4;background:#f2f6f3!important;color:#647970!important;font-size:.875rem!important;letter-spacing:.06em;text-align:left;white-space:nowrap}.cms-enquiry-table td{padding:10px!important;border-bottom:1px solid #edf1ef;color:#455e55;font-size:.875rem;vertical-align:middle}.cms-enquiry-table tbody tr:nth-child(even) td{background:#fbfcfb!important}.cms-enquiry-table td b,.cms-enquiry-table td small{display:block}.cms-enquiry-table td b{color:#314d43;font-size:.875rem}.cms-enquiry-table td small{margin-top:3px;color:#87958e;font-size:.875rem}.cms-enquiry-table td a{color:#3d7661}.cms-message-cell{max-width:190px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.cms-table-state{height:90px;color:#84918b!important;text-align:center}.cms-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:11px;color:#85938d;font-size:.875rem}.cms-pagination>div{display:flex;align-items:center;gap:8px}.cms-pagination .cms-secondary{padding-inline:8px!important;font-size:.875rem}.cms-pagination button:disabled{opacity:.45}
@media(max-width:1100px){.cms-overview{grid-template-columns:repeat(2,minmax(0,1fr))}.cms-content-grid{grid-template-columns:minmax(240px,.85fr) minmax(0,1.4fr)}.cms-gallery-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.cms-gallery-form{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:780px){.cms-header{align-items:flex-start;flex-direction:column}.cms-content-grid{grid-template-columns:1fr}.cms-create-panel{grid-template-columns:repeat(2,minmax(0,1fr))}.cms-create-panel .cms-panel-heading,.cms-create-panel .cms-full-button,.cms-create-panel .cms-upload-preview{grid-column:1/-1}.cms-create-panel .cms-panel-heading{margin:0}.cms-gallery-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:560px){.cms-overview{grid-template-columns:1fr 1fr;gap:6px}.cms-overview article{gap:6px;padding:8px}.cms-overview-icon{width:29px;height:29px;flex-basis:29px}.cms-overview article b{font-size:.875rem}.cms-overview article small{font-size:.875rem}.cms-overview article>strong,.cms-overview-state{font-size:.875rem}.cms-tabs button{padding-inline:9px!important;font-size:.875rem}.cms-panel{padding:15px 12px}.cms-form-grid{grid-template-columns:1fr;gap:10px}.cms-field-wide{grid-column:auto}.cms-form-footer{align-items:flex-start;flex-direction:column}.cms-form-footer .cms-primary{width:100%}.cms-create-panel{grid-template-columns:1fr}.cms-create-panel .cms-panel-heading,.cms-create-panel .cms-full-button,.cms-create-panel .cms-upload-preview{grid-column:auto}.cms-slider-card{gap:8px}.cms-slider-image{width:79px;height:58px;flex-basis:79px}.cms-slider-copy b{font-size:.875rem}.cms-gallery-form{grid-template-columns:1fr}.cms-gallery-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.cms-gallery-image{height:110px}.cms-enquiry-tools{align-items:stretch;flex-direction:column}.cms-search{min-width:0}.cms-enquiry-tools select,.cms-enquiry-tools .cms-secondary{width:100%}.cms-pagination{align-items:flex-start;flex-direction:column}.cms-pagination>div{align-self:flex-end;flex-wrap:wrap}.cms-count-badge{font-size:.875rem}}
</style>
