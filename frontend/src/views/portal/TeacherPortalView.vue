<template>
  <main class="portal-page">
    <div class="portal-wrap">
      <header class="portal-header">
        <RouterLink to="/" class="portal-brand"><span class="brand-mark"><GraduationCap :size="20" /></span><span>Teacher portal</span></RouterLink>
        <span class="teacher-portal-actions">
          <RouterLink v-if="canOpenAdmin" to="/admin" class="btn-secondary">Admin tools</RouterLink>
          <RouterLink to="/account/password" class="btn-secondary"><KeyRound :size="15" />Password</RouterLink>
          <button type="button" class="btn-secondary" @click="logout"><LogOut :size="15" />Sign out</button>
        </span>
      </header>

      <div v-if="data.teacher" class="portal-content">
        <section class="portal-student-card">
          <div class="portal-profile">
            <span class="teacher-avatar">{{ data.teacher.name?.[0] || 'T' }}</span>
            <span><span class="section-kicker">{{ data.teacher.designation || 'Teacher' }}</span><h1>{{ data.teacher.name }}</h1><span class="portal-id">{{ [data.teacher.qualification, data.teacher.email].filter(Boolean).join(' · ') }}</span></span>
          </div>
          <div class="portal-class"><span>Today</span><b>{{ data.today }}</b><span>{{ todays.length }} {{ todays.length === 1 ? 'period' : 'periods' }}</span></div>
        </section>

        <section class="portal-stat-grid" aria-label="Summary">
          <article class="portal-stat"><span class="portal-stat-icon"><CheckCircle2 :size="18" /></span><b>{{ data.attendance.present }}</b><span>Days present this month</span></article>
          <article class="portal-stat"><span class="portal-stat-icon fees"><CalendarDays :size="18" /></span><b>{{ data.routines.length }}</b><span>Periods per week</span></article>
          <article class="portal-stat"><span class="portal-stat-icon results"><BookOpen :size="18" /></span><b>{{ data.classes.length }}</b><span>{{ data.classes.length === 1 ? 'Class' : 'Classes' }} taught</span></article>
        </section>

        <section class="portal-sections">
          <article class="card portal-card">
            <div class="portal-section-title"><span><span class="section-kicker">{{ data.today }}</span><h2>Today’s periods</h2></span><Clock :size="19" /></div>
            <div v-if="todays.length" class="portal-result-list"><div v-for="period in todays" :key="period.id"><span><b>{{ period.subject?.name || 'Subject' }}</b><small>{{ period.school_class?.name || 'Class' }}<template v-if="period.room_no"> · Room {{ period.room_no }}</template></small></span><strong>{{ time(period.start_time) }} – {{ time(period.end_time) }}</strong></div></div>
            <p v-else class="portal-empty">No periods today.</p>
          </article>
          <article class="card portal-card">
            <div class="portal-section-title"><span><span class="section-kicker">This month</span><h2>My attendance</h2></span><CheckCircle2 :size="19" /></div>
            <p class="portal-empty" style="margin-top:0">Present {{ data.attendance.present }} · Absent {{ data.attendance.absent }} · Leave {{ data.attendance.leave }}</p>
            <div v-if="data.attendance.recent.length" class="portal-result-list"><div v-for="row in data.attendance.recent" :key="row.date"><span><b>{{ String(row.date).slice(0, 10) }}</b></span><strong style="text-transform:capitalize">{{ row.status }}</strong></div></div>
            <p v-else class="portal-empty">No attendance has been recorded this month.</p>
          </article>
          <article class="card portal-card portal-notices">
            <div class="portal-section-title"><span><span class="section-kicker">From the school</span><h2>Notices</h2></span><Megaphone :size="19" /></div>
            <div v-if="data.notices.length" class="portal-notice-list"><article v-for="notice in data.notices" :key="notice.id"><header><b>{{ notice.title }}</b><time v-if="notice.publish_date">{{ String(notice.publish_date).slice(0, 10) }}</time></header><p>{{ notice.body }}</p></article></div>
            <p v-else class="portal-empty">There are no notices right now.</p>
          </article>
          <article class="card portal-card portal-notices">
            <div class="portal-section-title"><span><span class="section-kicker">Weekly timetable</span><h2>My routine</h2></span><CalendarDays :size="19" /></div>
            <div v-if="data.routines.length" class="table-scroll"><table class="portal-table"><thead><tr><th>Day</th><th>Time</th><th>Class</th><th>Subject</th><th>Room</th></tr></thead><tbody><tr v-for="period in data.routines" :key="period.id" :class="{ 'teacher-today': period.day_of_week === data.today }"><td>{{ period.day_of_week }}</td><td>{{ time(period.start_time) }} – {{ time(period.end_time) }}</td><td>{{ period.school_class?.name || '—' }}</td><td>{{ period.subject?.name || '—' }}</td><td>{{ period.room_no || '—' }}</td></tr></tbody></table></div>
            <p v-else class="portal-empty">No periods have been assigned to you yet.</p>
          </article>
        </section>
      </div>
      <div v-else class="portal-loading card" role="status"><span class="portal-loading-mark"><GraduationCap :size="23" /></span><h1>{{ msg === 'Loading...' ? 'Loading your portal' : 'Portal unavailable' }}</h1><p>{{ msg }}</p><RouterLink v-if="canOpenAdmin" to="/admin" class="auth-link">Open admin tools</RouterLink></div>
    </div>
  </main>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import api from '../../services/api'
import { useAuthStore } from '../../stores/auth'
import { KeyRound, BookOpen, CalendarDays, CheckCircle2, Clock, GraduationCap, LogOut, Megaphone } from '@lucide/vue'

const data = ref({}), msg = ref('Loading...'), router = useRouter(), auth = useAuthStore()
const todays = computed(() => (data.value.routines || []).filter(period => period.day_of_week === data.value.today))
const canOpenAdmin = computed(() => auth.permissions.includes('view-dashboard'))
function time(value) {
  const [hour = '0', minute = '00'] = String(value || '').slice(0, 5).split(':')
  const h = Number(hour)
  return `${h % 12 || 12}:${minute} ${h >= 12 ? 'PM' : 'AM'}`
}
onMounted(async () => {
  try { data.value = (await api.get('/teacher-portal/me')).data }
  catch (error) { msg.value = error.response?.data?.error || 'Please contact the school office for assistance.' }
})
function logout() { auth.logout(); router.push('/login') }
</script>

<style>
.teacher-portal-actions { display: inline-flex; align-items: center; gap: 8px; }
.teacher-today td { background: #f3f8f4; font-weight: 650; }
</style>
