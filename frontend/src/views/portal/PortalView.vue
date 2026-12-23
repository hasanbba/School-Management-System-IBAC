<template>
  <main class="portal-page">
    <div class="portal-wrap">
      <header class="portal-header">
        <RouterLink to="/" class="portal-brand"><span class="brand-mark"><GraduationCap :size="20" /></span><span>{{ data.student?.school_class?.name ? `${data.student.school_class.name} · Parent portal` : 'Parent portal' }}</span></RouterLink>
        <span class="teacher-portal-actions"><RouterLink to="/account/password" class="btn-secondary"><KeyRound :size="15" />Password</RouterLink><button type="button" class="btn-secondary" @click="logout"><LogOut :size="15" />Sign out</button></span>
      </header>

      <div v-if="data.student" class="portal-content">
        <nav v-if="data.children?.length > 1" class="portal-children" aria-label="Choose a child">
          <button v-for="child in data.children" :key="child.id" type="button" :class="{ active: child.id === data.student.id }" :aria-pressed="child.id === data.student.id" @click="load(child.id)">{{ child.name }}<small v-if="child.class_name"> · {{ child.class_name }}</small></button>
        </nav>
        <section class="portal-student-card">
          <div class="portal-profile">
            <span class="teacher-avatar">{{ data.student.name?.[0] || 'S' }}</span>
            <span><span class="section-kicker">Student profile</span><h1>{{ data.student.name }}</h1><span class="portal-id">{{ data.student.student_id }}</span></span>
          </div>
          <div class="portal-class"><span>Class</span><b>{{ data.student.school_class?.name || '—' }}</b><span v-if="data.student.roll_no">Roll {{ data.student.roll_no }}</span></div>
        </section>

        <section class="portal-stat-grid" aria-label="Student summary">
          <article class="portal-stat"><span class="portal-stat-icon"><CheckCircle2 :size="18" /></span><b>{{ data.attendance?.percent || 0 }}%</b><span>Attendance</span></article>
          <article class="portal-stat"><span class="portal-stat-icon fees"><Wallet :size="18" /></span><b>Tk {{ money(totalFees) }}</b><span>Fees paid</span></article>
          <article class="portal-stat"><span class="portal-stat-icon results"><Award :size="18" /></span><b>{{ data.results?.length || 0 }}</b><span>Exam results</span></article>
        </section>

        <section class="portal-sections">
          <article class="card portal-card portal-notices">
            <div class="portal-section-title"><span><span class="section-kicker">From the school</span><h2>Notices</h2></span><Megaphone :size="19" /></div>
            <div v-if="data.notices?.length" class="portal-notice-list"><article v-for="notice in data.notices" :key="notice.id"><header><b>{{ notice.title }}</b><time v-if="notice.publish_date">{{ String(notice.publish_date).slice(0, 10) }}</time></header><p>{{ notice.body }}</p></article></div>
            <p v-else class="portal-empty">There are no notices right now.</p>
          </article>
          <article class="card portal-card">
            <div class="portal-section-title"><span><span class="section-kicker">Learning progress</span><h2>Recent results</h2></span><Award :size="19" /></div>
            <div v-if="data.results?.length" class="portal-result-list"><div v-for="result in data.results" :key="result.exam.id"><span><b>{{ result.exam.name }}</b><small>{{ result.exam.start_date || 'Exam' }}</small></span><strong>{{ result.total }} <small>/ {{ result.full }}</small></strong></div></div>
            <p v-else class="portal-empty">Results will appear here when they are available.</p>
          </article>
          <article class="card portal-card">
            <div class="portal-section-title"><span><span class="section-kicker">School day</span><h2>Class routine</h2></span><Clock :size="19" /></div>
            <div class="table-scroll"><table class="portal-table"><thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Teacher</th></tr></thead><tbody><tr v-for="routine in data.routines" :key="routine.id"><td>{{ routine.day_of_week }}</td><td>{{ routine.start_time }}–{{ routine.end_time }}</td><td>{{ routine.subject?.name || '—' }}</td><td>{{ routine.teacher?.name || '—' }}</td></tr></tbody></table></div>
            <p v-if="!data.routines?.length" class="portal-empty">No class routine is available yet.</p>
          </article>
          <article class="card portal-card portal-fees">
            <div class="portal-section-title"><span><span class="section-kicker">Payments</span><h2>Recent fee records</h2></span><Wallet :size="19" /></div>
            <div v-if="data.fees?.length" class="portal-result-list"><div v-for="fee in data.fees" :key="fee.id"><span><b>{{ fee.month }} {{ fee.year }}</b><small>{{ fee.receipt_no || 'Fee payment' }}</small></span><strong>Tk {{ money(fee.paid_amount) }}</strong></div></div>
            <p v-else class="portal-empty">No fee records are available yet.</p>
          </article>
        </section>
      </div>
      <div v-else class="portal-loading card" role="status"><span class="portal-loading-mark"><GraduationCap :size="23" /></span><h1>{{ msg==='Loading...'?'Loading student information':'Portal unavailable' }}</h1><p>{{ msg }}</p><RouterLink to="/" class="auth-back">Return to the school website</RouterLink></div>
    </div>
  </main>
</template>

<script setup>
import {computed,onMounted,ref} from 'vue'
import api from '../../services/api'
import {useAuthStore} from '../../stores/auth'
import {useRouter,RouterLink} from 'vue-router'
import {KeyRound,GraduationCap,LogOut,CheckCircle2,Wallet,Award,Clock,Megaphone} from '@lucide/vue'

const data=ref({}),msg=ref('Loading...'),router=useRouter()
const totalFees=computed(()=>data.value.fees?.reduce((total,fee)=>total+Number(fee.paid_amount||0),0)||0)
function money(value){ return Number(value||0).toLocaleString('en-BD',{maximumFractionDigits:0}) }
async function load(id){ try{ const r=await api.get('/portal/me',{params:id?{student_id:id}:{}}); data.value=r.data }catch(e){ msg.value=e.response?.data?.error||'Please contact the school office for assistance.' } }
onMounted(()=>load())
function logout(){ useAuthStore().logout(); router.push('/login') }
</script>

<style>
.portal-brand { display: inline-flex; align-items: center; gap: 10px; color: var(--ink-strong); font-size: .85rem; font-weight: 750; }
.portal-brand .brand-mark { width: 38px; height: 38px; border-radius: 12px; }
.portal-header > button { min-height: 37px; }
.portal-content { display: grid; gap: 16px; }
.portal-children { display: flex; flex-wrap: wrap; gap: 8px; }
.portal-children button { min-height: 36px; padding: 6px 14px; border: 1px solid var(--line); border-radius: 999px; background: #fff; color: #405654; font-size: .8rem; font-weight: 650; }
.portal-children button.active { border-color: var(--green); background: var(--green-pale); color: var(--green-deep); }
.portal-children small { color: var(--muted); font-weight: 500; }
.portal-student-card { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 25px; border: 1px solid #d5e3dc; border-radius: 21px; background: linear-gradient(110deg,#e5efe8,#f5f7f1); }
.portal-profile { display: flex; align-items: center; gap: 15px; }
.portal-profile .teacher-avatar { width: 58px; height: 58px; flex-basis: 58px; border-radius: 18px; font-size: 1.2rem; }
.portal-profile .section-kicker { margin-bottom: 4px; }
.portal-profile h1 { margin: 0; font-family: Georgia,"Times New Roman",serif; font-size: 1.8rem; font-weight: 500; }
.portal-id { display: block; margin-top: 4px; color: var(--muted); font-size: .75rem; }
.portal-class { display: grid; justify-items: end; gap: 3px; color: var(--muted); font-size: .74rem; }
.portal-class b { color: var(--green-deep); font-size: 1.2rem; }
.portal-stat-grid { margin: 0; }
.portal-stat { position: relative; min-height: 132px; padding: 19px; background: #fff; box-shadow: var(--shadow-sm); }
.portal-stat-icon { display: grid; width: 35px; height: 35px; margin-bottom: 12px; place-items: center; border-radius: 11px; background: #e8f2ee; color: var(--green); }
.portal-stat-icon.fees { background: #f5efe2; color: #a67d3f; }
.portal-stat-icon.results { background: #edf0f5; color: #647895; }
.portal-stat b { display: block; color: var(--ink-strong); font-size: 1.25rem; }
.portal-stat > span:last-child { display: block; margin-top: 3px; color: var(--muted); font-size: .75rem; }
.portal-sections { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.portal-card { min-width: 0; }
.portal-section-title { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; color: var(--green); }
.portal-section-title .section-kicker { margin: 0 0 4px; }
.portal-section-title h2 { margin: 0; font-size: 1.1rem; }
.portal-notices { grid-column: 1 / -1; }
.portal-notice-list { display: grid; }
.portal-notice-list > article { padding: 12px 0; border-top: 1px solid #edf1ef; }
.portal-notice-list header { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
.portal-notice-list b { color: #354c49; font-size: .84rem; }
.portal-notice-list time { color: #738683; font-size: .72rem; white-space: nowrap; }
.portal-notice-list p { margin: 5px 0 0; color: #5d716e; font-size: .8rem; line-height: 1.5; white-space: pre-line; }
.portal-result-list { display: grid; }
.portal-result-list > div { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 0; border-top: 1px solid #edf1ef; }
.portal-result-list > div > span b, .portal-result-list strong { color: #354c49; font-size: .82rem; }
.portal-result-list small { display: block; margin-top: 3px; color: var(--muted); font-size: .69rem; font-weight: 500; }
.portal-result-list strong small { display: inline; }
.portal-empty { margin: 15px 0 4px; color: var(--muted); font-size: .8rem; }
.table-scroll { max-width: 100%; overflow-x: auto; }
.portal-table { min-width: 520px; margin: 0; }
.portal-loading { display: grid; justify-items: center; max-width: 500px; margin: 12vh auto; padding: 42px; text-align: center; }
.portal-loading-mark { display: grid; width: 52px; height: 52px; margin-bottom: 15px; place-items: center; border-radius: 16px; background: var(--green-pale); color: var(--green); }
.portal-loading h1 { margin-bottom: 4px; font-family: Georgia,"Times New Roman",serif; font-size: 1.8rem; font-weight: 500; }
.portal-loading p { color: var(--muted); font-size: .86rem; }
@media (max-width: 700px) { .portal-student-card { align-items: flex-start; flex-direction: column; padding: 19px; } .portal-class { justify-items: start; margin-left: 73px; } .portal-sections { grid-template-columns: 1fr; } .portal-loading { margin-top: 8vh; padding: 30px 20px; } }
</style>
