<template>
  <div class="admin-shell">
    <aside :class="['admin-sidebar', { open: sidebarOpen }]" aria-label="Main navigation">
      <RouterLink class="admin-brand" to="/admin" @click="closeSidebar">
        <span class="admin-brand-mark"><SchoolLogo :size="40" /></span>
        <span class="admin-brand-copy"><b>{{ school.school_name || 'SchoolERP' }}</b><span>{{ school.tagline || 'School workspace' }}</span></span>
      </RouterLink>

      <nav class="admin-nav">
        <div class="sec" v-if="can('view-dashboard') || can('manage-students') || can('manage-teachers') || can('manage-routine') || can('view-routine') || can('manage-attendance')">Workspace</div>
        <RouterLink v-if="can('view-dashboard')" to="/admin" :class="nav('/admin')" data-tone="blue" @click="closeSidebar"><LayoutDashboard :size="17" />Overview</RouterLink>

        <div v-if="can('manage-students')" class="nav-group-wrap">
          <button class="nav-group" data-tone="violet" :class="{ active: studentsActive }" type="button" :aria-expanded="openStudents" :aria-current="studentsActive ? 'page' : undefined" @click="openStudents = !openStudents">
            <span class="nav-group-label"><GraduationCap :size="17" />Students</span>
            <ChevronDown v-if="openStudents" class="nav-chevron" :size="15" />
            <ChevronRight v-else class="nav-chevron" :size="15" />
          </button>
          <div v-if="openStudents" class="admin-subnav">
            <RouterLink to="/admin/students/register" :class="nav('/admin/students/register')" @click="closeSidebar">Registration</RouterLink>
            <RouterLink to="/admin/students/all" :class="nav('/admin/students/all')" @click="closeSidebar">All students</RouterLink>
          </div>
        </div>
        <div v-if="can('manage-teachers')" class="nav-group-wrap">
          <button class="nav-group" data-tone="teal" :class="{ active: teachersActive }" type="button" :aria-expanded="openTeachers" @click="openTeachers = !openTeachers">
            <span class="nav-group-label"><Presentation :size="17" />Teachers</span>
            <ChevronDown v-if="openTeachers" class="nav-chevron" :size="15" />
            <ChevronRight v-else class="nav-chevron" :size="15" />
          </button>
          <div v-if="openTeachers" class="admin-subnav">
            <RouterLink to="/admin/teachers/register" :class="nav('/admin/teachers/register')" @click="closeSidebar">Add Teacher</RouterLink>
            <RouterLink to="/admin/teachers" :class="nav('/admin/teachers')" @click="closeSidebar">All Teachers</RouterLink>
          </div>
        </div>
        <RouterLink v-if="can('manage-routine') || can('view-routine')" to="/admin/routine" :class="nav('/admin/routine')" data-tone="teal" @click="closeSidebar"><CalendarClock :size="17" />Class routine</RouterLink>
        <RouterLink v-if="can('manage-attendance')" to="/admin/attendance" :class="nav('/admin/attendance')" data-tone="green" @click="closeSidebar"><CalendarCheck :size="17" />Attendance</RouterLink>
        <RouterLink v-if="can('manage-attendance')" to="/admin/teacher-attendance" :class="nav('/admin/teacher-attendance')" data-tone="cyan" @click="closeSidebar"><UserRoundCheck :size="17" />Teacher attendance</RouterLink>

        <div class="sec" v-if="can('manage-exams') || can('manage-students')">Academics</div>
        <RouterLink v-if="can('manage-exams')" to="/admin/exams" :class="nav('/admin/exams')" data-tone="orange" @click="closeSidebar"><NotebookPen :size="17" />Exams & marks</RouterLink>
        <RouterLink v-if="can('manage-exams')" to="/admin/exam-schedule" :class="nav('/admin/exam-schedule')" data-tone="amber" @click="closeSidebar"><CalendarRange :size="17" />Exam schedule</RouterLink>
        <RouterLink v-if="can('manage-exams')" to="/admin/results" :class="nav('/admin/results')" data-tone="yellow" @click="closeSidebar"><Trophy :size="17" />Result cards</RouterLink>
        <RouterLink v-if="can('manage-exams')" to="/admin/admit-cards" :class="nav('/admin/admit-cards')" data-tone="pink" @click="closeSidebar"><IdCard :size="17" />Admit cards</RouterLink>
        <RouterLink v-if="can('manage-students')" to="/admin/promotion" :class="nav('/admin/promotion')" data-tone="green" @click="closeSidebar"><TrendingUp :size="17" />Promotion</RouterLink>

        <div class="sec" v-if="can('manage-fees') || can('manage-accounts')">Finance</div>
        <RouterLink v-if="can('manage-fees')" to="/admin/fee" :class="nav('/admin/fee')" data-tone="emerald" @click="closeSidebar"><HandCoins :size="17" />Fee collection</RouterLink>
        <RouterLink v-if="can('manage-fees')" to="/admin/fee-due" :class="nav('/admin/fee-due')" data-tone="red" @click="closeSidebar"><BellRing :size="17" />Fee due</RouterLink>
        <RouterLink v-if="can('manage-accounts')" to="/admin/accounts" :class="nav('/admin/accounts')" data-tone="indigo" @click="closeSidebar"><Landmark :size="17" />Accounts</RouterLink>

        <div class="sec" v-if="can('manage-academic') || can('manage-notices') || can('manage-users')">Administration</div>
        <RouterLink v-if="can('manage-academic')" to="/admin/setup" :class="nav('/admin/setup')" data-tone="blue" @click="closeSidebar"><School :size="17" />School setup</RouterLink>
        <RouterLink v-if="can('manage-notices')" to="/admin/notices" :class="nav('/admin/notices')" data-tone="rose" @click="closeSidebar"><Megaphone :size="17" />Notices</RouterLink>
        <RouterLink v-if="can('manage-users') && can('manage-roles')" to="/admin/users" :class="nav('/admin/users')" data-tone="violet" @click="closeSidebar"><ShieldCheck :size="17" />Users & roles</RouterLink>
        <RouterLink v-if="roles.includes('Teacher')" to="/teacher" :class="nav('/teacher')" data-tone="teal" @click="closeSidebar"><GraduationCap :size="17" />My teacher portal</RouterLink>
        <RouterLink v-if="roles.includes('Admin')" to="/admin/activity-log" :class="nav('/admin/activity-log')" data-tone="cyan" @click="closeSidebar"><Activity :size="17" />Activity log</RouterLink>
        <RouterLink v-if="can('manage-settings')" to="/admin/settings" :class="nav('/admin/settings')" data-tone="pink" @click="closeSidebar"><Palette :size="17" />Settings & branding</RouterLink>
        <RouterLink v-if="can('manage-notices')" to="/admin/website" :class="nav('/admin/website')" data-tone="sky" @click="closeSidebar"><Globe :size="17" />Website content</RouterLink>
      </nav>

      <div class="admin-sidebar-footer">
        <div class="admin-user">
          <span class="admin-user-avatar">{{ user?.name?.[0] || 'S' }}</span>
          <span class="admin-user-copy"><b>{{ user?.name || 'School user' }}</b><span>{{ roles.join(', ') }}</span></span>
          <RouterLink to="/account/password" class="icon-btn" aria-label="Change password" title="Change password"><KeyRound :size="15" /></RouterLink>
          <button type="button" aria-label="Log out" title="Log out" @click="logout"><LogOut :size="15" /></button>
        </div>
      </div>
    </aside>

    <button v-if="sidebarOpen" type="button" class="sidebar-backdrop open" aria-label="Close navigation" @click="closeSidebar"></button>

    <div class="admin-main-wrap">
      <header class="admin-header">
        <button type="button" class="mobile-menu-toggle" aria-label="Open navigation" @click="sidebarOpen = true"><Menu :size="18" /></button>
        <div class="admin-header-title">{{ pageTitle }}</div>
        <div class="admin-header-actions">
          <RouterLink to="/" class="admin-header-link"><ExternalLink :size="15" />View website</RouterLink>
        </div>
      </header>
      <main class="admin-content"><router-view v-slot="{ Component, route: r }"><Transition name="page" mode="out-in" @after-enter="onPageEnter"><component :is="Component" :key="r.path" /></Transition></router-view></main>
    </div>
  </div>
</template>

<script setup>
import {computed, onMounted, ref, watch} from 'vue'
import {useRouter, useRoute} from 'vue-router'
import {useAuthStore} from '../../stores/auth'
import {revealIn} from '../../composables/useReveal'
import SchoolLogo from '../../components/SchoolLogo.vue'
import {useSchoolSettings} from '../../services/schoolSettings'
import {Presentation,CalendarClock,CalendarCheck,UserRoundCheck,NotebookPen,CalendarRange,Trophy,IdCard,TrendingUp,HandCoins,BellRing,Landmark,School,ShieldCheck,Activity,Palette,KeyRound,GraduationCap,LayoutDashboard,Users,UserCheck,Clock,CheckCircle2,ClipboardCheck,FileText,Award,ArrowUpCircle,Wallet,CircleDollarSign,Receipt,Settings,Megaphone,Shield,Globe,ExternalLink,LogOut,Menu,ChevronDown,ChevronRight} from '@lucide/vue'

const router=useRouter(),route=useRoute(),auth=useAuthStore()
const sidebarOpen=ref(false),openStudents=ref(route.path.startsWith('/admin/students')),openTeachers=ref(route.path.startsWith('/admin/teachers'))
let stopReveal=()=>{}
function onPageEnter(el){ stopReveal(); stopReveal=revealIn(el) }
const {school}=useSchoolSettings()
const user=computed(()=>auth.user),roles=computed(()=>auth.roles),permissions=computed(()=>auth.permissions)
const studentsActive=computed(()=>route.path.startsWith('/admin/students')),teachersActive=computed(()=>route.path.startsWith('/admin/teachers'))
const pageTitle=computed(()=>route.path==='/admin'?'School overview':route.path.replace('/admin/','').replaceAll('-',' '))

onMounted(async()=>{
  if(!auth.user){
    try{ await auth.me() }catch(e){ auth.logout(); router.push('/login') }
  }
})
watch(()=>route.path,(path)=>{ openStudents.value=path.startsWith('/admin/students'); openTeachers.value=path.startsWith('/admin/teachers'); closeSidebar() })
function nav(path){ return {nav:true,active:route.path===path} }
function can(permission){ return permissions.value.includes(permission) }
function closeSidebar(){ sidebarOpen.value=false }
function logout(){ auth.logout(); router.push('/login') }
</script>
