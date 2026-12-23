<template>
  <div class="home-page">
    <section class="hero-section">
      <div class="hero-copy">
        <span class="eyebrow">A welcoming school community</span>
        <h1>{{ heroTitle }}</h1>
        <p>{{ heroSubtitle }}</p>
        <div class="hero-actions">
          <RouterLink to="/admission" class="btn">Explore admissions <ArrowRight :size="16" /></RouterLink>
          <RouterLink to="/about" class="btn btn-secondary">Discover our school</RouterLink>
        </div>
        <div class="hero-note"><span class="hero-note-dot"></span><strong>Play · Nursery · Class 1–5</strong><span>Learning at every stage</span></div>
      </div>

      <div class="hero-art">
        <img v-if="heroImage" :src="img(heroImage)" :alt="setting?.school_name ? `${setting.school_name} campus` : 'School campus'" />
        <svg v-else class="school-illustration" viewBox="0 0 520 400" fill="none" role="img" aria-label="Illustration of a welcoming school building">
          <circle cx="403" cy="83" r="43" fill="#E6BD75" />
          <path d="M0 280C78 231 138 268 214 246C292 224 375 237 520 191V400H0V280Z" fill="#B7D3BF" />
          <path d="M0 315C106 277 179 304 263 274C347 244 422 267 520 238V400H0V315Z" fill="#8FB79D" />
          <path d="M76 318V151L255 72L432 151V318H76Z" fill="#F9F6E9" stroke="#446A58" stroke-width="7" stroke-linejoin="round" />
          <path d="M59 155L255 66L449 155" stroke="#315845" stroke-width="13" stroke-linecap="round" stroke-linejoin="round" />
          <path d="M221 318V235C221 216 236 201 255 201C274 201 289 216 289 235V318" fill="#DDAF6D" stroke="#446A58" stroke-width="6" />
          <path d="M105 184H158V235H105V184ZM352 184H405V235H352V184Z" fill="#BAD9D4" stroke="#446A58" stroke-width="6" />
          <path d="M131 184V235M105 209.5H158M378 184V235M352 209.5H405" stroke="#446A58" stroke-width="4" />
          <path d="M178 115H214V150H178V115ZM296 115H332V150H296V115Z" fill="#BAD9D4" stroke="#446A58" stroke-width="5" />
          <path d="M210 318H300M199 333H311M186 348H324" stroke="#D2AA6F" stroke-width="8" stroke-linecap="round" />
          <path d="M54 324C41 294 48 267 69 246C89 267 96 294 82 324H54ZM428 320C414 291 421 264 444 243C464 264 471 291 457 320H428Z" fill="#4F7C5D" />
          <path d="M67 322V351M443 318V348" stroke="#70563B" stroke-width="8" stroke-linecap="round" />
          <path d="M126 352C167 338 205 342 235 355M289 356C337 340 380 339 415 350" stroke="#F3E7C9" stroke-width="6" stroke-linecap="round" />
        </svg>
        <div v-if="setting?.school_name" class="hero-visual-label"><b>{{ setting.school_name }}</b><span>{{ setting.tagline || 'A place to learn and grow' }}</span></div>
      </div>
    </section>

    <div class="home-content">
      <div class="home-stats" aria-label="School community">
        <div class="home-stat"><strong>{{ stats.students || 0 }}</strong><span>students in our community</span></div>
        <div class="home-stat"><strong>{{ stats.teachers || 0 }}</strong><span>teachers guiding each step</span></div>
      </div>

      <section class="home-section">
        <div class="home-split">
          <article class="home-panel principal-panel">
            <span class="section-kicker">A note from our leadership</span>
            <h2>Learning with care and purpose.</h2>
            <p>{{ setting?.principal_message || setting?.about || 'We believe a supportive school community helps every learner find confidence, curiosity and a sense of belonging.' }}</p>
            <div v-if="setting?.principal_name" class="principal-signature"><b>{{ setting.principal_name }}</b><span>{{ setting.principal_designation }}</span></div>
          </article>
          <article class="home-panel">
            <div class="home-panel-heading"><div><span class="section-kicker">From the school</span><h2>Latest notices</h2></div><span class="panel-icon"><Megaphone :size="18" /></span></div>
            <ul v-if="notices.length" class="home-notices">
              <li v-for="notice in notices" :key="notice.id"><b>{{ notice.title }}</b><time>{{ notice.publish_date || 'Date not set' }}</time></li>
            </ul>
            <p v-else class="muted-empty">There are no published notices right now.</p>
          </article>
        </div>
      </section>

      <section v-if="teachers.length" class="home-section">
        <div class="home-section-heading"><span class="section-kicker">The people who guide us</span><h2>Meet our teachers</h2><p>Our teachers help students build strong foundations and enjoy the process of learning.</p></div>
        <div class="teacher-grid">
          <article v-for="teacher in teachers" :key="teacher.id" class="teacher-card">
            <span class="teacher-avatar">{{ teacher.name?.[0] }}</span>
            <span><b>{{ teacher.name }}</b><span>{{ teacher.designation || 'Teacher' }}</span></span>
          </article>
        </div>
      </section>

      <section v-if="gallery.length" class="home-section">
        <div class="home-section-heading"><span class="section-kicker">A glimpse of school life</span><h2>Moments from our campus</h2></div>
        <div class="gallery-grid">
          <article v-for="item in gallery" :key="item.id" class="gallery-item"><img :src="img(item.image)" :alt="item.title || 'School gallery photo'" /><p>{{ item.title || 'School life' }}</p></article>
        </div>
      </section>

      <section class="home-section admission-band">
        <div>
          <span class="section-kicker">Start a conversation</span>
          <h2>Thinking about joining our school?</h2>
          <p>Send an enquiry and the school office will be able to follow up with you.</p>
        </div>
        <form @submit.prevent="submit">
          <div class="form-grid">
            <label>Student name<input v-model="form.student_name" placeholder="Student's full name" required /></label>
            <label>Guardian name<input v-model="form.guardian_name" placeholder="Parent or guardian" /></label>
            <label>Phone number<input v-model="form.phone" type="tel" placeholder="Contact number" required /></label>
            <label>Class of interest<SmartSelect v-model="form.class" :options="['Play', 'Nursery', '1', '2', '3', '4', '5']" empty-label="Choose a class" /></label>
          </div>
          <label>Message<textarea v-model="form.message" placeholder="Anything you'd like the school to know?" rows="3" /></label>
          <button type="submit" :disabled="submitting">{{ submitting ? 'Sending…' : 'Send enquiry' }} <ArrowRight :size="15" /></button>
          <p v-if="msg" :class="messageIsError ? 'error-message' : 'success-message'" role="status">{{ msg }}</p>
        </form>
      </section>
    </div>
  </div>
</template>

<script setup>
import {computed,onMounted,ref} from 'vue'
import api from '../../services/api'
import {mediaUrl} from '../../services/media'
import {ArrowRight,Megaphone} from '@lucide/vue'

const setting=ref(null),sliders=ref([]),notices=ref([]),gallery=ref([]),teachers=ref([]),stats=ref({})
const form=ref({student_name:'',guardian_name:'',phone:'',class:'',message:''}),msg=ref(''),submitting=ref(false),messageIsError=ref(false)
const heroTitle=computed(()=>sliders.value[0]?.title||'A bright start for every learner.')
const heroSubtitle=computed(()=>sliders.value[0]?.subtitle||setting.value?.about||'A caring school community where young learners build confidence, curiosity and strong foundations for the future.')
const heroImage=computed(()=>sliders.value[0]?.image||'')
function img(path){ return mediaUrl(path) }
onMounted(async()=>{
  try{
    const r=await api.get('/website')
    setting.value=r.data.setting
    sliders.value=r.data.sliders||[]
    notices.value=r.data.notices||[]
    gallery.value=r.data.gallery||[]
    teachers.value=r.data.teachers||[]
    stats.value=r.data.stats||{}
  }catch(e){}
})
async function submit(){
  submitting.value=true;msg.value='';messageIsError.value=false
  try{ await api.post('/admission-enquiry',form.value); msg.value='Thank you. Your enquiry has been sent.'; form.value={student_name:'',guardian_name:'',phone:'',class:'',message:''} }
  catch(e){ messageIsError.value=true; msg.value=e.response?.data?.message||'We could not send your enquiry. Please try again.' }
  finally{ submitting.value=false }
}
</script>

<style>
.hero-note-dot { width: 7px; height: 7px; border-radius: 50%; background: #4d9873; }
.principal-signature { display: grid; gap: 4px; margin-top: 22px; }
.principal-signature b { color: var(--ink-strong); font-size: .875rem; }
.principal-signature span { color: var(--muted); font-size: .8125rem; }
.home-panel-heading { display: flex; align-items: center; justify-content: space-between; }
.home-panel-heading h2 { margin: 0; font-size: 1.25rem; }
.panel-icon { display: grid; width: 40px; height: 40px; place-items: center; border-radius: 13px; background: #edf4f0; color: var(--green); }
.muted-empty { margin: 22px 0 0; color: var(--muted); font-size: .875rem; }
.admission-band .section-kicker { color: #c3d9cb; }
.admission-band h2 { max-width: 440px; margin: 0 0 12px; }
.admission-band form .form-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
.admission-band form p { margin: 10px 0 0; }
.admission-band .success-message { color: var(--green-deep); }
.admission-band .error-message { color: var(--danger); }
@media (max-width: 620px) { .admission-band form .form-grid { grid-template-columns: 1fr; } }
</style>
