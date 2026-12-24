<template>
  <main class="dashboard-page">
    <section class="dashboard-hero">
      <div class="dashboard-hero-copy">
        <span class="dashboard-kicker"><span class="dashboard-kicker-dot"></span> SCHOOL OVERVIEW</span>
        <h1>{{ greeting }}, {{ firstName }}.</h1>
        <p>Your school at a glance. People, learning and finances in one place.</p>
        <div class="dashboard-hero-meta"><span><CalendarDays :size="15" /> {{ todayLabel }}</span><i></i><span>Academic year <b>{{ data.academic_year || 'Not configured' }}</b></span></div>
      </div>
      <div class="dashboard-hero-live" aria-live="off">
        <div class="live-clock"><Clock3 :size="16" /><b>{{ clockLabel }}</b></div>
        <div v-if="metricsReady" class="live-ring" :title="`${data.attendance_today || 0} attendance records marked today`">
          <svg viewBox="0 0 80 80" role="img" :aria-label="`Attendance marked for ${attendancePercent}% of students today`"><circle cx="40" cy="40" r="34" class="ring-track" /><circle cx="40" cy="40" r="34" class="ring-value" :stroke-dasharray="ringCircumference" :stroke-dashoffset="ringOffset" /></svg>
          <span><b>{{ attendancePercent }}%</b><small>marked</small></span>
        </div>
        <small v-if="updatedLabel" class="live-updated">Updated {{ updatedLabel }}</small>
      </div>
      <button class="dashboard-refresh" type="button" :disabled="loading" aria-label="Refresh dashboard" title="Refresh dashboard" @click="loadDashboard"><RefreshCw :size="16" :class="{ spinning: loading }" /></button>
    </section>

    <div v-if="error" class="dashboard-error" role="alert"><span>{{ error }}</span><button type="button" @click="loadDashboard">Try again</button></div>

    <section class="dashboard-metrics" aria-label="School summary">
      <article v-for="metric in visibleMetrics" :key="metric.key" class="metric-card" :class="`metric-${metric.tone}`">
        <span class="metric-icon"><component :is="metric.icon" :size="19" /></span>
        <div class="metric-copy"><span>{{ metric.label }}</span><strong><CountUp :value="data[metric.key]" :money="metric.money" /></strong><small>{{ metric.note }}</small></div>
        <span class="metric-watermark"><component :is="metric.icon" :size="62" /></span>
      </article>
    </section>

    <section class="dashboard-charts" aria-label="School trends">
      <article class="dashboard-panel chart-panel">
        <div class="dashboard-section-heading"><div><span class="dashboard-section-kicker">LAST 7 DAYS</span><h2>Student attendance trend</h2></div><span class="chart-caption">Daily records by status</span></div>
        <div class="chart-legend"><span><i class="legend-present"></i>Present</span><span><i class="legend-absent"></i>Absent</span><span><i class="legend-leave"></i>On leave</span></div>
        <div v-if="hasAttendanceChartData" class="chart-canvas"><svg :viewBox="`0 0 ${attendanceChart.width} ${attendanceChart.height}`" role="img" aria-label="Stacked bar chart showing attendance by status over the last seven days">
          <g v-for="tick in attendanceChart.ticks" :key="tick.value"><line :x1="attendanceChart.left" :x2="attendanceChart.width - attendanceChart.right" :y1="tick.y" :y2="tick.y" class="chart-grid-line"/><text :x="attendanceChart.left - 10" :y="tick.y + 4" text-anchor="end" class="chart-axis-label">{{ tick.value }}</text></g>
          <g v-for="bar in attendanceChart.bars" :key="bar.date"><rect v-for="segment in bar.segments" :key="segment.key" :x="bar.x" :y="segment.y" :width="bar.width" :height="segment.height" :class="`chart-bar-${segment.key}`"><title>{{ bar.label }} · {{ segment.label }}: {{ segment.value }}</title></rect><text :x="bar.x + bar.width / 2" :y="attendanceChart.height - 12" text-anchor="middle" class="chart-axis-label">{{ bar.day }}</text></g>
        </svg></div>
        <div v-else class="chart-empty"><ClipboardCheck :size="20" /><span>No attendance records in the last seven days.</span></div>
      </article>

      <article v-if="data.charts?.finance" class="dashboard-panel chart-panel">
        <div class="dashboard-section-heading"><div><span class="dashboard-section-kicker">LAST 6 MONTHS</span><h2>Finance overview</h2></div><span class="chart-caption">Fees, income and expenses</span></div>
        <div class="chart-legend"><span v-if="access.fees"><i class="legend-fees"></i>Fees collected</span><span v-if="access.accounts"><i class="legend-income"></i>Other income</span><span v-if="access.accounts"><i class="legend-expense"></i>Expenses</span></div>
        <div v-if="hasFinanceChartData" class="chart-canvas"><svg :viewBox="`0 0 ${financeChart.width} ${financeChart.height}`" role="img" aria-label="Grouped bar chart showing fee collections, income and expenses by month">
          <g v-for="tick in financeChart.ticks" :key="tick.value"><line :x1="financeChart.left" :x2="financeChart.width - financeChart.right" :y1="tick.y" :y2="tick.y" class="chart-grid-line"/><text :x="financeChart.left - 8" :y="tick.y + 4" text-anchor="end" class="chart-axis-label">{{ compactMoney(tick.value) }}</text></g>
          <g v-for="bar in financeChart.bars" :key="bar.month"><rect v-for="series in bar.series" :key="series.key" :x="series.x" :y="series.y" :width="series.width" :height="series.height" :class="`chart-bar-${series.key}`"><title>{{ bar.label }} · {{ series.label }}: {{ money(series.value) }}</title></rect><text :x="bar.center" :y="financeChart.height - 12" text-anchor="middle" class="chart-axis-label">{{ bar.label }}</text></g>
        </svg></div>
        <div v-else class="chart-empty"><Wallet :size="20" /><span>No finance records in the last six months.</span></div>
      </article>
    </section>

    <section v-if="shortcuts.length" class="dashboard-panel dashboard-shortcuts-panel">
      <div class="dashboard-section-heading"><div><span class="dashboard-section-kicker">GET THINGS DONE</span><h2>Quick access</h2></div><span class="dashboard-heading-note">Shortcuts based on your access</span></div>
      <div class="dashboard-shortcuts">
        <RouterLink v-for="shortcut in shortcuts" :key="shortcut.to" :to="shortcut.to" class="dashboard-shortcut" :class="`shortcut-${shortcut.tone}`">
          <span class="shortcut-icon"><component :is="shortcut.icon" :size="18" /></span><span class="shortcut-copy"><b>{{ shortcut.title }}</b><small>{{ shortcut.note }}</small></span><ArrowUpRight :size="16" class="shortcut-arrow" />
        </RouterLink>
      </div>
    </section>

    <section class="dashboard-bottom" :class="{ 'dashboard-bottom-admin': isAdmin }">
      <article class="dashboard-panel dashboard-notices-panel">
        <div class="dashboard-section-heading"><div><span class="dashboard-section-kicker">SCHOOL UPDATES</span><h2>Recent notices</h2></div><RouterLink v-if="can('manage-notices')" to="/admin/notices" class="dashboard-view-link">All notices <ArrowUpRight :size="14" /></RouterLink></div>
        <div v-if="data.notices?.length" class="dashboard-notice-list"><RouterLink v-for="notice in data.notices" :key="notice.id" to="/admin/notices" class="dashboard-notice">
          <span class="notice-icon"><Megaphone :size="17" /></span><span class="notice-copy"><b>{{ notice.title }}</b><small>{{ formatDate(notice.publish_date) }}</small></span><ChevronRight :size="16" class="notice-chevron" />
        </RouterLink></div>
        <div v-else class="dashboard-empty"><span class="empty-icon"><Megaphone :size="19" /></span><b>No published notices yet</b><small>School announcements will appear here.</small></div>
      </article>

      <article v-if="isAdmin" class="dashboard-panel dashboard-activity-panel">
        <div class="dashboard-section-heading"><div><span class="dashboard-section-kicker">RECENT CHANGES</span><h2>Activity</h2></div><RouterLink to="/admin/activity-log" class="dashboard-view-link">Full log <ArrowUpRight :size="14" /></RouterLink></div>
        <div v-if="data.recent_activity?.length" class="dashboard-activity-list"><div v-for="entry in data.recent_activity" :key="entry.id" class="dashboard-activity">
          <span class="activity-mark" :class="`activity-${entry.action}`"><component :is="activityIcon(entry.action)" :size="15" /></span><span class="activity-copy"><b>{{ entry.actor_name }} <em>{{ activityLabel(entry.action) }}</em> {{ entry.subject_type }}</b><small>{{ entry.subject_label || 'Record' }} <span v-if="entry.subject_label">·</span> {{ relativeDate(entry.created_at) }}</small></span>
        </div></div>
        <div v-else class="dashboard-empty"><span class="empty-icon"><Activity :size="19" /></span><b>No activity recorded yet</b><small>New changes will appear here.</small></div>
      </article>
    </section>
    <p class="dashboard-footnote"><Activity :size="14" /> Summary data refreshes from the school records when you open or refresh this page.</p>
  </main>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import CountUp from '../../components/CountUp.vue'
import api from '../../services/api'
import { useAuthStore } from '../../stores/auth'
import { Activity, ArrowUpRight, BookOpen, CalendarDays, CheckCircle2, ChevronRight, ClipboardCheck, FileText, GraduationCap, Megaphone, RefreshCw, Receipt, School, Settings, TrendingUp, UserCheck, Users, Wallet, CircleDollarSign, Plus, Clock3, Pencil, RotateCcw, Trash2 } from '@lucide/vue'

const auth = useAuthStore()
const data = ref({}), loading = ref(false), error = ref('')
const now = ref(new Date()), loadedAt = ref(null)
let clockTimer = 0
const clockLabel = computed(() => now.value.toLocaleTimeString('en-BD', { hour: 'numeric', minute: '2-digit' }))
const updatedLabel = computed(() => {
  if (!loadedAt.value) return ''
  const minutes = Math.floor((now.value - loadedAt.value) / 60000)
  return minutes < 1 ? 'just now' : minutes === 1 ? '1 min ago' : `${minutes} min ago`
})
const metricsReady = computed(() => Number(data.value.students) > 0)
const attendancePercent = computed(() => Math.min(100, Math.round((Number(data.value.attendance_today || 0) / Math.max(1, Number(data.value.students || 0))) * 100)))
const ringCircumference = 2 * Math.PI * 34
const ringOffset = computed(() => ringCircumference * (1 - attendancePercent.value / 100))
const firstName = computed(() => auth.user?.name?.trim().split(/\s+/)[0] || 'there')
const currentHour = new Date().getHours()
const greeting = currentHour < 12 ? 'Good morning' : currentHour < 17 ? 'Good afternoon' : 'Good evening'
const todayLabel = new Date().toLocaleDateString('en-BD', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
const isAdmin = computed(() => auth.roles.includes('Admin'))
const attendanceRows = computed(() => data.value.charts?.attendance || [])
const financeRows = computed(() => data.value.charts?.finance || [])
const hasAttendanceChartData = computed(() => attendanceRows.value.some(row => Number(row.present || 0) + Number(row.absent || 0) + Number(row.leave || 0) > 0))
const hasFinanceChartData = computed(() => financeRows.value.some(row => Number(row.fees || 0) + Number(row.income || 0) + Number(row.expense || 0) > 0))
const attendanceChart = computed(() => {
  const width = 600, height = 235, left = 38, right = 12, top = 12, bottom = 34
  const plotHeight = height - top - bottom, plotWidth = width - left - right
  const max = Math.max(4, ...attendanceRows.value.map(row => Number(row.present || 0) + Number(row.absent || 0) + Number(row.leave || 0)))
  const step = plotWidth / Math.max(attendanceRows.value.length, 1), barWidth = Math.min(38, step * .55)
  const ticks = [0, Math.ceil(max / 2), max].map(value => ({ value, y: top + plotHeight - value / max * plotHeight }))
  const bars = attendanceRows.value.map((row, index) => {
    const values = [{ key: 'present', label: 'Present', value: Number(row.present || 0) }, { key: 'absent', label: 'Absent', value: Number(row.absent || 0) }, { key: 'leave', label: 'On leave', value: Number(row.leave || 0) }]
    let stacked = 0
    const segments = values.map(item => {
      const segmentHeight = item.value / max * plotHeight
      stacked += item.value
      return { ...item, height: segmentHeight, y: top + plotHeight - stacked / max * plotHeight }
    })
    const date = new Date(`${row.date}T00:00:00`)
    return { date: row.date, day: date.toLocaleDateString('en-BD', { weekday: 'short' }), label: date.toLocaleDateString('en-BD', { day: 'numeric', month: 'short' }), x: left + index * step + (step - barWidth) / 2, width: barWidth, segments }
  })
  return { width, height, left, right, ticks, bars }
})
const financeChart = computed(() => {
  const width = 600, height = 235, left = 60, right = 10, top = 12, bottom = 34
  const plotHeight = height - top - bottom, plotWidth = width - left - right
  const max = Math.max(1, ...financeRows.value.flatMap(row => [Number(row.fees || 0), Number(row.income || 0), Number(row.expense || 0)]))
  const tickStep = Math.ceil(max / 3)
  const tickValues = [0, tickStep, tickStep * 2, max].filter((value, index, values) => value <= max && values.indexOf(value) === index)
  const ticks = tickValues.map(value => ({ value, y: top + plotHeight - value / max * plotHeight }))
  const step = plotWidth / Math.max(financeRows.value.length, 1), barWidth = Math.min(20, step * .18), gap = Math.min(5, step * .045)
  const bars = financeRows.value.map((row, index) => {
    const center = left + index * step + step / 2
    const values = [{ key: 'fees', label: 'Fees collected', value: Number(row.fees || 0) }, { key: 'income', label: 'Other income', value: Number(row.income || 0) }, { key: 'expense', label: 'Expenses', value: Number(row.expense || 0) }].filter(item => row[item.key] !== undefined)
    const totalWidth = barWidth * values.length + gap * (values.length - 1)
    const series = values.map((item, seriesIndex) => {
      const barHeight = item.value / max * plotHeight
      return { ...item, width: barWidth, height: barHeight, x: center - totalWidth / 2 + seriesIndex * (barWidth + gap), y: top + plotHeight - barHeight }
    })
    const monthDate = new Date(`${row.month}-01T00:00:00`)
    return { month: row.month, label: monthDate.toLocaleDateString('en-BD', { month: 'short' }), center, series }
  })
  return { width, height, left, right, ticks, bars }
})
const access = computed(() => data.value.access || {})
const metrics = [
  { key: 'students', label: 'Students', note: 'Student records', icon: Users, tone: 'green' },
  { key: 'teachers', label: 'Teachers', note: 'Teaching staff', icon: UserCheck, tone: 'blue' },
  { key: 'classes', label: 'Classes', note: 'Across school years', icon: School, tone: 'violet' },
  { key: 'exams', label: 'Exams', note: 'In the system', icon: BookOpen, tone: 'gold' },
  { key: 'attendance_today', label: 'Attendance today', note: 'Records marked', icon: ClipboardCheck, tone: 'teal' },
  { key: 'fee_collected_month', label: 'Fees collected', note: 'This month', icon: Wallet, tone: 'gold', money: true, needs: 'fees' },
  { key: 'fees_due', label: 'Fees outstanding', note: 'Current recorded dues', icon: CircleDollarSign, tone: 'rose', money: true, needs: 'fees' },
  { key: 'net_balance', label: 'Net account balance', note: 'Income less expenses', icon: TrendingUp, tone: 'slate', money: true, needs: 'accounts' },
]
const visibleMetrics = computed(() => metrics.filter(metric => !metric.needs || access.value[metric.needs]))
const shortcuts = computed(() => [
  { permission: 'manage-students', to: '/admin/students/register', title: 'Register student', note: 'Add a new enrolment', icon: Users, tone: 'green' },
  { permission: 'manage-students', to: '/admin/students/all', title: 'All students', note: 'Find and manage records', icon: UserCheck, tone: 'blue' },
  { permission: 'manage-teachers', to: '/admin/teachers/register', title: 'Add teacher', note: 'Register teaching staff', icon: Plus, tone: 'violet' },
  { permission: 'manage-attendance', to: '/admin/attendance', title: 'Take attendance', note: 'Mark today’s register', icon: CheckCircle2, tone: 'teal' },
  { permission: 'manage-exams', to: '/admin/exams', title: 'Enter exam marks', note: 'Open the class roster', icon: FileText, tone: 'gold' },
  { permission: 'manage-fees', to: '/admin/fee', title: 'Collect a fee', note: 'Record a payment', icon: Wallet, tone: 'rose' },
  { permission: 'manage-accounts', to: '/admin/accounts', title: 'Accounts', note: 'Review income and expenses', icon: Receipt, tone: 'slate' },
  { permission: 'view-routine', alt: 'manage-routine', to: '/admin/routine', title: 'Class routine', note: 'View the timetable', icon: Clock3, tone: 'blue' },
  { permission: 'manage-academic', to: '/admin/setup', title: 'School setup', note: 'Classes, subjects and years', icon: Settings, tone: 'violet' },
  { permission: 'manage-notices', to: '/admin/notices', title: 'Notices', note: 'Publish school updates', icon: Megaphone, tone: 'gold' },
  { permission: 'manage-users', to: '/admin/users', title: 'Users and roles', note: 'Manage access', icon: UserCheck, tone: 'slate', extra: 'manage-roles' },
].filter(item => (can(item.permission) || (item.alt && can(item.alt))) && (!item.extra || can(item.extra))))

function can(permission) { return auth.permissions.includes(permission) }
function number(value) { return Number(value || 0).toLocaleString('en-BD') }
function money(value) { return `৳${Number(value || 0).toLocaleString('en-BD', { maximumFractionDigits: 0 })}` }
function formatDate(value) { return value ? new Date(value).toLocaleDateString('en-BD', { day: 'numeric', month: 'short', year: 'numeric' }) : 'Date not set' }
function relativeDate(value) { return value ? new Date(value).toLocaleString('en-BD', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }) : '' }
function activityLabel(action) { return ({ created: 'added', updated: 'edited', deleted: 'deleted', restored: 'restored' })[action] || 'changed' }
function activityIcon(action) { return ({ created: Plus, updated: Pencil, deleted: Trash2, restored: RotateCcw })[action] || Activity }
async function loadDashboard() {
  loading.value = true
  error.value = ''
  try {
    const response = await api.get('/dashboard')
    data.value = { ...response.data, net_balance: Number(response.data.income || 0) - Number(response.data.expense || 0) }
    loadedAt.value = new Date()
  } catch (exception) {
    error.value = exception.response?.data?.message || 'Dashboard information could not be loaded.'
  } finally { loading.value = false }
}
onMounted(() => { loadDashboard(); clockTimer = window.setInterval(() => { now.value = new Date() }, 30000) })
onBeforeUnmount(() => window.clearInterval(clockTimer))
</script>

<style scoped>
.dashboard-page{display:grid;gap:19px;padding-bottom:26px}.dashboard-hero{position:relative;display:flex;min-height:205px;align-items:center;justify-content:space-between;gap:24px;padding:30px 36px;overflow:hidden;border:1px solid #d2e2d9;border-radius:22px;background:linear-gradient(112deg,var(--green-deep) 0%,var(--green) 57%,#2b8268 100%);box-shadow:0 12px 30px rgba(20,75,62,.11)}.dashboard-hero::after{position:absolute;right:0;bottom:0;left:0;height:4px;background:linear-gradient(90deg,#dfbb78,#efd8a7 42%,#8cc1a7 100%);content:""}.dashboard-hero-copy{position:relative;z-index:2}.dashboard-kicker{display:flex;align-items:center;gap:8px;color:#b9d8c9;font-size:.875rem;font-weight:800;letter-spacing:.15em}.dashboard-kicker-dot{width:7px;height:7px;border-radius:50%;background:#e5c887;box-shadow:0 0 0 4px rgba(229,200,135,.13)}.dashboard-hero h1{margin:13px 0 7px;color:#fff;font-size:clamp(1.65rem,3.3vw,2.45rem);font-weight:720;letter-spacing:-.045em}.dashboard-hero p{margin:0;color:#d1e3d9;font-size:.875rem}.dashboard-hero-meta{display:flex;align-items:center;gap:11px;margin-top:20px;color:#d5e6dd;font-size:.875rem}.dashboard-hero-meta span{display:flex;align-items:center;gap:6px}.dashboard-hero-meta b{color:#fff;font-weight:700}.dashboard-hero-meta i{width:3px;height:3px;border-radius:50%;background:#9fc2b2}.dashboard-hero-art{position:absolute;top:0;right:7%;width:260px;height:100%;color:#e5c887}.hero-ring{position:absolute;top:50%;left:50%;border:1px solid rgba(226,237,229,.15);border-radius:50%;transform:translate(-50%,-50%)}.ring-one{width:204px;height:204px}.ring-two{width:150px;height:150px;border-color:rgba(226,237,229,.19)}.hero-orb{position:absolute;top:50%;left:50%;display:grid;width:92px;height:92px;place-items:center;border:1px solid rgba(255,255,255,.17);border-radius:28px;background:linear-gradient(145deg,rgba(255,255,255,.16),rgba(255,255,255,.045));color:#f0d7a0;box-shadow:0 14px 35px rgba(5,34,30,.16);transform:translate(-50%,-50%) rotate(-7deg)}.hero-spark{position:absolute;color:#edce8b;font-size:1.125rem}.spark-one{top:28%;left:17%}.spark-two{right:15%;bottom:28%;font-size:.875rem}.dashboard-refresh{position:absolute;z-index:3;top:17px;right:17px;display:grid;width:35px;min-width:35px;height:35px;min-height:35px;place-items:center;padding:0!important;border:1px solid rgba(255,255,255,.2)!important;border-radius:10px;background:rgba(255,255,255,.1)!important;color:#fff!important;box-shadow:none!important}.dashboard-refresh:hover{background:rgba(255,255,255,.18)!important}.spinning{animation:dashboard-spin .9s linear infinite}@keyframes dashboard-spin{to{transform:rotate(360deg)}}.dashboard-error{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 13px;border:1px solid #f0d8d8;border-radius:11px;background:#fff5f4;color:#a33b35;font-size:.875rem}.dashboard-error button{height:35px!important;min-height:35px!important;padding:5px 11px}.dashboard-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.metric-card{position:relative;display:flex;min-width:0;min-height:116px;align-items:flex-start;gap:12px;padding:17px 16px;overflow:hidden;border:1px solid #e4ebe7;border-radius:15px;background:#fff;box-shadow:0 3px 12px rgba(24,54,44,.035);transition:transform .18s ease,box-shadow .18s ease}.metric-card:hover{transform:translateY(-2px);box-shadow:0 9px 22px rgba(24,54,44,.08)}.metric-icon{position:relative;z-index:1;display:grid;width:39px;height:39px;flex:0 0 39px;place-items:center;border:1px solid transparent;border-radius:12px}.metric-copy{position:relative;z-index:1;display:grid;min-width:0;gap:3px}.metric-copy>span{color:#70827d;font-size:.875rem;font-weight:650}.metric-copy strong{overflow:hidden;color:#173a36;font-size:clamp(1.12rem,1.7vw,1.5rem);font-weight:780;letter-spacing:-.045em;text-overflow:ellipsis;white-space:nowrap}.metric-copy small{color:#94a19d;font-size:.875rem}.metric-watermark{position:absolute;right:8px;bottom:-10px;opacity:.055;transform:rotate(-13deg)}.metric-green .metric-icon,.shortcut-green .shortcut-icon{border-color:#d8ebe0;background:#edf7f0;color:#387955}.metric-blue .metric-icon,.shortcut-blue .shortcut-icon{border-color:#dce7f2;background:#f0f5fb;color:#52759a}.metric-violet .metric-icon,.shortcut-violet .shortcut-icon{border-color:#e5def2;background:#f5f1fa;color:#7d68a4}.metric-gold .metric-icon,.shortcut-gold .shortcut-icon{border-color:#efe4ca;background:#fbf6e9;color:#a7803e}.metric-teal .metric-icon,.shortcut-teal .shortcut-icon{border-color:#d4eae5;background:var(--green-pale);color:#3d8575}.metric-rose .metric-icon,.shortcut-rose .shortcut-icon{border-color:#f0dedd;background:#fcf1f0;color:#ad6862}.metric-slate .metric-icon,.shortcut-slate .shortcut-icon{border-color:#dfe4eb;background:#f1f3f7;color:#62738d}.dashboard-panel{min-width:0;padding:21px;border:1px solid #e2eae5;border-radius:16px;background:#fff;box-shadow:0 3px 13px rgba(24,54,44,.035)}.dashboard-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:15px}.dashboard-section-kicker{color:#8a9b94;font-size:.875rem;font-weight:800;letter-spacing:.14em}.dashboard-section-heading h2{margin:4px 0 0;color:#183c37;font-size:1.125rem;letter-spacing:-.025em}.dashboard-heading-note{color:#8c9a95;font-size:.875rem}.dashboard-shortcuts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px}.dashboard-shortcut{display:flex;min-width:0;min-height:70px;align-items:center;gap:10px;padding:10px;border:1px solid #edf1ee;border-radius:12px;background:#fcfdfc;color:#405654;transition:border-color .16s,background .16s,transform .16s}.dashboard-shortcut:hover{transform:translateY(-1px);border-color:#d5e6dd;background:#f7fbf8;color:#234c43}.shortcut-icon{display:grid;width:36px;height:36px;flex:0 0 36px;place-items:center;border:1px solid transparent;border-radius:11px}.shortcut-copy{flex:1;min-width:0}.shortcut-copy b{display:block;overflow:hidden;color:#34514b;font-size:.875rem;text-overflow:ellipsis;white-space:nowrap}.shortcut-copy small{display:block;overflow:hidden;margin-top:3px;color:#899994;font-size:.875rem;text-overflow:ellipsis;white-space:nowrap}.shortcut-arrow{flex:0 0 auto;color:#a3b0aa}.dashboard-bottom{display:grid;grid-template-columns:1fr;gap:13px}.dashboard-bottom-admin{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-view-link{display:inline-flex;align-items:center;gap:4px;color:var(--green);font-size:.875rem;font-weight:700;text-decoration:none;white-space:nowrap}.dashboard-view-link:hover{color:var(--green-deep)}.dashboard-notice-list,.dashboard-activity-list{display:grid}.dashboard-notice{display:flex;min-width:0;align-items:center;gap:10px;padding:10px 0;border-top:1px solid #edf1ef;color:inherit;text-decoration:none}.notice-icon{display:grid;width:34px;height:34px;flex:0 0 34px;place-items:center;border-radius:10px;background:#f2f6ed;color:#71834e}.notice-copy,.activity-copy{flex:1;min-width:0}.notice-copy b{display:block;overflow:hidden;color:#354e49;font-size:.875rem;text-overflow:ellipsis;white-space:nowrap}.notice-copy small{display:block;margin-top:3px;color:#91a09a;font-size:.875rem}.notice-chevron{flex:0 0 auto;color:#a9b4af}.dashboard-activity{display:flex;min-width:0;align-items:center;gap:10px;padding:10px 0;border-top:1px solid #edf1ef}.activity-mark{display:grid;width:32px;height:32px;flex:0 0 32px;place-items:center;border-radius:10px;background:var(--green-pale);color:#43806a}.activity-updated{background:#eef3fa;color:#55749a}.activity-deleted{background:#fff1ef;color:#a95750}.activity-restored{background:#edf7f0;color:#41805d}.activity-copy b{display:block;overflow:hidden;color:#3a504b;font-size:.875rem;font-weight:650;text-overflow:ellipsis;white-space:nowrap}.activity-copy em{color:#7e8c86;font-style:normal;font-weight:500}.activity-copy small{display:block;overflow:hidden;margin-top:3px;color:#8b9993;font-size:.875rem;text-overflow:ellipsis;white-space:nowrap}.dashboard-empty{display:grid;justify-items:center;gap:5px;padding:22px 10px;color:#83928c;text-align:center}.empty-icon{display:grid;width:40px;height:40px;margin-bottom:3px;place-items:center;border-radius:13px;background:#f0f5f1;color:#658777}.dashboard-empty b{color:#49615a;font-size:.875rem}.dashboard-empty small{font-size:.875rem}.dashboard-footnote{display:flex;align-items:center;gap:7px;margin:0;color:#8c9a95;font-size:.875rem}.dashboard-footnote svg{flex:0 0 auto;color:#83a093}
@media(max-width:1100px){.dashboard-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}.dashboard-shortcuts{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:820px){.dashboard-hero{min-height:190px;padding:25px}.dashboard-hero-art{right:1%;opacity:.8}.dashboard-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.dashboard-bottom-admin{grid-template-columns:1fr}.dashboard-shortcuts{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:520px){.dashboard-page{gap:13px}.dashboard-hero{min-height:185px;padding:22px 18px}.dashboard-hero h1{max-width:75%;font-size:1.5rem}.dashboard-hero p{max-width:78%;font-size:.875rem}.dashboard-hero-meta{align-items:flex-start;flex-direction:column;gap:6px;margin-top:14px}.dashboard-hero-meta i{display:none}.dashboard-hero-art{right:-62px;opacity:.55}.dashboard-refresh{top:12px;right:12px}.dashboard-metrics{gap:8px}.metric-card{min-height:100px;gap:8px;padding:12px 10px;border-radius:12px}.metric-icon{width:32px;height:32px;flex-basis:32px;border-radius:10px}.metric-icon svg{width:16px;height:16px}.metric-copy>span{font-size:.875rem}.metric-copy strong{font-size:1rem}.metric-copy small{font-size:.875rem}.metric-watermark{right:-3px}.dashboard-panel{padding:16px 13px}.dashboard-section-heading h2{font-size:1rem}.dashboard-heading-note{max-width:110px;text-align:right}.dashboard-shortcuts{gap:7px}.dashboard-shortcut{min-height:65px;gap:7px;padding:8px 7px}.shortcut-icon{width:31px;height:31px;flex-basis:31px}.shortcut-copy b{font-size:.875rem}.shortcut-copy small{font-size:.875rem}.shortcut-arrow{width:13px}.dashboard-footnote{align-items:flex-start;font-size:.875rem}}
.dashboard-charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}.chart-panel{padding:20px 20px 13px}.chart-panel .dashboard-section-heading{margin-bottom:9px}.chart-caption{color:#899994;font-size:.875rem;text-align:right}.chart-legend{display:flex;flex-wrap:wrap;gap:12px;margin:2px 0 4px 38px;color:#788983;font-size:.875rem}.chart-legend span{display:inline-flex;align-items:center;gap:5px}.chart-legend i{width:8px;height:8px;border-radius:3px}.legend-present,.legend-fees{background:#3d9676}.legend-absent,.legend-expense{background:#d87c72}.legend-leave{background:#d8b15e}.legend-income{background:#7294bb}.chart-canvas{width:100%;min-height:160px}.chart-canvas svg{display:block;width:100%;height:auto;overflow:visible}.chart-grid-line{stroke:#e9efeb;stroke-width:1;stroke-dasharray:3 4}.chart-axis-label{fill:#8a9993;font-family:inherit;font-size:.875rem}.chart-bar-present,.chart-bar-fees{fill:#3d9676}.chart-bar-absent,.chart-bar-expense{fill:#d87c72}.chart-bar-leave{fill:#d8b15e}.chart-bar-income{fill:#7294bb}.chart-empty{display:flex;min-height:170px;align-items:center;justify-content:center;flex-direction:column;gap:9px;color:#84948d;font-size:.875rem;text-align:center}.chart-empty svg{color:#86a194}
@media(max-width:820px){.dashboard-charts{grid-template-columns:1fr}}
@media(max-width:520px){.chart-panel{padding:16px 12px 10px}.chart-caption{max-width:100px}.chart-legend{gap:8px;margin-left:0;font-size:.875rem}.chart-axis-label{font-size:.875rem}}
</style>

<style>
/* Light, colorful dashboard. Unscoped and prefixed so it wins in every design. */
html body .dashboard-page { --d-green: #1e9e5a; --d-blue: #2f6fe4; --d-violet: #7c4dff; --d-gold: #d98a00; --d-teal: #0f9d94; --d-rose: #e0446b; --d-slate: #52617d; gap: 18px; }
html body .dashboard-page .dashboard-hero { position: relative; min-height: 0; padding: 26px 30px; overflow: hidden; border: 1px solid #e3ecfb; border-radius: var(--card-radius, 14px); background: radial-gradient(520px 220px at 100% 0%, #ffe9d6, transparent 70%), radial-gradient(520px 260px at 0% 100%, #d9f5ec, transparent 70%), linear-gradient(120deg, #eaf1ff, #f3ecff 55%, #fff1f6); box-shadow: 0 10px 30px -22px rgba(60, 80, 160, .5); }
html body .dashboard-page .dashboard-hero::after { display: block; top: 0; right: 0; bottom: auto; left: 0; height: 4px; background: linear-gradient(90deg, var(--d-blue), var(--d-violet), var(--d-rose), var(--d-gold), var(--d-green)); }
html body .dashboard-page .dashboard-hero-art { display: none; }
html body .dashboard-page .dashboard-hero h1, html body .admin-content .dashboard-page .dashboard-hero h1 { color: #1c2540; font-size: 1.75rem; letter-spacing: -.02em; -webkit-text-fill-color: #1c2540; background: none; }
html body .dashboard-page .dashboard-hero p { color: #53607f; }
html body .dashboard-page .dashboard-kicker { width: fit-content; padding: 4px 12px; border: 1px solid #d7e2fb; border-radius: 999px; background: #fff; color: var(--d-blue); }
html body .dashboard-page .dashboard-kicker-dot { background: var(--d-blue); box-shadow: 0 0 0 3px #dbe7ff; }
html body .dashboard-page .dashboard-hero-meta, html body .dashboard-page .dashboard-hero-meta b { color: #3d4a6b; }
html body .dashboard-page .dashboard-hero-meta i { background: #aab6d6; }
html body .dashboard-page .dashboard-refresh { border: 1px solid #d7e2fb !important; background: #fff !important; color: var(--d-blue) !important; box-shadow: none !important; }
.dashboard-hero-live { position: relative; z-index: 2; display: flex; align-items: center; gap: 16px; margin-left: auto; padding-right: 52px; }
.live-clock { display: inline-flex; align-items: center; gap: 7px; padding: 8px 14px; border: 1px solid #d7e2fb; border-radius: 999px; background: #fff; color: var(--d-blue); font-size: .875rem; }
.live-clock b { color: #1c2540; font-variant-numeric: tabular-nums; }
.live-ring { position: relative; display: grid; width: 100px; height: 100px; place-items: center; }
.live-ring svg { position: absolute; inset: 0; width: 100%; height: 100%; transform: rotate(-90deg); }
.live-ring .ring-track { fill: #fff; stroke: #e3e9f7; stroke-width: 8; }
.live-ring .ring-value { fill: none; stroke: var(--d-green); stroke-width: 8; stroke-linecap: round; transition: stroke-dashoffset .9s cubic-bezier(.4, 0, .2, 1); }
.live-ring span { position: relative; display: grid; text-align: center; line-height: 1.1; }
.live-ring b { color: #1c2540; font-size: 1.125rem; }
.live-ring small { color: #53607f; font-size: .875rem; }
.live-updated { position: absolute; right: 52px; bottom: -18px; color: #6b7798; font-size: .875rem; white-space: nowrap; }
@media (max-width: 820px) { .dashboard-hero-live { display: none; } }

html body .dashboard-page .metric-card { --t-bg: #eaeef5; --t-fg: var(--d-slate); border: 1px solid color-mix(in srgb, var(--t-fg) 16%, #fff); border-radius: var(--card-radius, 14px); background: linear-gradient(145deg, var(--t-bg), #fff 130%); box-shadow: 0 10px 24px -20px var(--t-fg); transition: transform .2s ease, box-shadow .2s ease; }
html body .dashboard-page .metric-card:hover { transform: translateY(-3px); box-shadow: 0 18px 30px -20px var(--t-fg); }
html body .dashboard-page .metric-green { --t-bg: #e3f7ec; --t-fg: var(--d-green); }
html body .dashboard-page .metric-blue { --t-bg: #e3edff; --t-fg: var(--d-blue); }
html body .dashboard-page .metric-violet { --t-bg: #eee8ff; --t-fg: var(--d-violet); }
html body .dashboard-page .metric-gold { --t-bg: #fff2d6; --t-fg: var(--d-gold); }
html body .dashboard-page .metric-teal { --t-bg: #dcf6f3; --t-fg: var(--d-teal); }
html body .dashboard-page .metric-rose { --t-bg: #ffe5ec; --t-fg: var(--d-rose); }
html body .dashboard-page .metric-slate { --t-bg: #e8edf6; --t-fg: var(--d-slate); }
html body .dashboard-page .metric-icon { background: #fff !important; color: var(--t-fg) !important; box-shadow: 0 6px 14px -8px var(--t-fg); }
html body .dashboard-page .metric-copy strong { color: var(--t-fg); }
html body .dashboard-page .metric-watermark { color: var(--t-fg); opacity: .12; }

html body .dashboard-page .dashboard-panel { border: 1px solid #e6ecf7; border-radius: var(--card-radius, 14px); background: #fff; box-shadow: 0 10px 26px -22px rgba(50, 70, 140, .5); }
html body .dashboard-page .dashboard-section-kicker { color: var(--d-violet); }
html body .dashboard-page .chart-bar-present, html body .dashboard-page .chart-bar-fees { fill: #3ec28f; }
html body .dashboard-page .chart-bar-absent, html body .dashboard-page .chart-bar-expense { fill: #ff7a8a; }
html body .dashboard-page .chart-bar-leave { fill: #ffc24b; }
html body .dashboard-page .chart-bar-income { fill: #6c9bff; }
html body .dashboard-page .legend-present, html body .dashboard-page .legend-fees { background: #3ec28f; }
html body .dashboard-page .legend-absent, html body .dashboard-page .legend-expense { background: #ff7a8a; }
html body .dashboard-page .legend-leave { background: #ffc24b; }
html body .dashboard-page .legend-income { background: #6c9bff; }

html body .dashboard-page .dashboard-shortcut { --t-bg: #eaeef5; --t-fg: var(--d-slate); border: 1px solid color-mix(in srgb, var(--t-fg) 14%, #fff); border-radius: var(--card-radius, 12px); background: var(--t-bg); transition: transform .2s ease, box-shadow .2s ease; }
html body .dashboard-page .dashboard-shortcut:hover { transform: translateY(-3px); box-shadow: 0 14px 24px -18px var(--t-fg); }
html body .dashboard-page .shortcut-green { --t-bg: #e3f7ec; --t-fg: var(--d-green); }
html body .dashboard-page .shortcut-blue { --t-bg: #e3edff; --t-fg: var(--d-blue); }
html body .dashboard-page .shortcut-violet { --t-bg: #eee8ff; --t-fg: var(--d-violet); }
html body .dashboard-page .shortcut-gold { --t-bg: #fff2d6; --t-fg: var(--d-gold); }
html body .dashboard-page .shortcut-teal { --t-bg: #dcf6f3; --t-fg: var(--d-teal); }
html body .dashboard-page .shortcut-rose { --t-bg: #ffe5ec; --t-fg: var(--d-rose); }
html body .dashboard-page .shortcut-slate { --t-bg: #e8edf6; --t-fg: var(--d-slate); }
html body .dashboard-page .shortcut-icon { background: #fff !important; color: var(--t-fg) !important; }
html body .dashboard-page .shortcut-copy b { color: #1c2540; }
html body .dashboard-page .shortcut-arrow { color: var(--t-fg); }
html body .dashboard-page .notice-icon { background: #fff2d6; color: var(--d-gold); }
html body .dashboard-page .dashboard-notice:hover { background: #fffaf0; }
@media (prefers-reduced-motion: reduce) { html body .dashboard-page .metric-card, html body .dashboard-page .dashboard-shortcut { transition: none; } .live-ring .ring-value { transition: none; } }
</style>
