import { createRouter, createWebHistory } from 'vue-router'
import PublicLayout from '../views/public/PublicLayout.vue'
import HomeView from '../views/public/HomeView.vue'
import AboutView from '../views/public/AboutView.vue'
import AdmissionView from '../views/public/AdmissionView.vue'
import GalleryView from '../views/public/GalleryView.vue'
import LoginView from '../views/auth/LoginView.vue'
import AdminLayout from '../views/admin/AdminLayout.vue'
import DashboardView from '../views/admin/DashboardView.vue'
import StudentsView from '../views/admin/StudentsView.vue'
import TeachersView from '../views/admin/TeachersView.vue'
import RoutineView from '../views/admin/RoutineView.vue'
import AttendanceView from '../views/admin/AttendanceView.vue'
import ExamMarksView from '../views/admin/ExamMarksView.vue'
import ExamScheduleView from '../views/admin/ExamScheduleView.vue'
import FeeView from '../views/admin/FeeView.vue'
import AccountsView from '../views/admin/AccountsView.vue'
import SetupView from '../views/admin/SetupView.vue'
import NoticesView from '../views/admin/NoticesView.vue'
import UserRoleView from '../views/admin/UserRoleView.vue'
import ResultView from '../views/admin/ResultView.vue'
import AdmitCardView from '../views/admin/AdmitCardView.vue'
import SettingsView from '../views/admin/SettingsView.vue'
import WebsiteView from '../views/admin/WebsiteView.vue'
import FeeDueView from '../views/admin/FeeDueView.vue'
import TeacherAttendanceView from '../views/admin/TeacherAttendanceView.vue'
import PromotionView from '../views/admin/PromotionView.vue'
import PortalView from '../views/portal/PortalView.vue'
import ForgotPasswordView from '../views/auth/ForgotPasswordView.vue'
import ResetPasswordView from '../views/auth/ResetPasswordView.vue'
import ChangePasswordView from '../views/auth/ChangePasswordView.vue'
import TeacherPortalView from '../views/portal/TeacherPortalView.vue'
import StudentsRegisterView from '../views/admin/StudentsRegisterView.vue'
import StudentsAllView from '../views/admin/StudentsAllView.vue'
import StudentView from '../views/admin/StudentView.vue'
import StudentEditView from '../views/admin/StudentEditView.vue'
import TeachersRegisterView from '../views/admin/TeachersRegisterView.vue'
import TeacherView from '../views/admin/TeacherView.vue'
import ActivityLogView from '../views/admin/ActivityLogView.vue'
import {useAuthStore} from '../stores/auth'
const routes=[
 {path:'/',component:PublicLayout,children:[{path:'',component:HomeView},{path:'about',component:AboutView},{path:'admission',component:AdmissionView},{path:'gallery',component:GalleryView}]},
 {path:'/login',component:LoginView},
 {path:'/forgot-password',component:ForgotPasswordView},
 {path:'/reset-password',component:ResetPasswordView},
 {path:'/portal',component:PortalView,meta:{auth:true}},
 {path:'/account/password',component:ChangePasswordView,meta:{auth:true}},
 {path:'/teacher',component:TeacherPortalView,meta:{auth:true}},
 {path:'/admin',component:AdminLayout,meta:{auth:true},children:[
   {path:'',component:DashboardView,meta:{permissions:['view-dashboard']}},
   {path:'students',component:StudentsView,meta:{permissions:['manage-students']}},
   {path:'students/register',component:StudentsRegisterView,meta:{permissions:['manage-students']}},
   {path:'students/all',component:StudentsAllView,meta:{permissions:['manage-students']}},
   {path:'students/view/:id',component:StudentView,meta:{permissions:['manage-students']}},
   {path:'students/edit/:id',component:StudentEditView,meta:{permissions:['manage-students']}},
   {path:'teachers',component:TeachersView,meta:{permissions:['manage-teachers']}},
   {path:'teachers/register',component:TeachersRegisterView,meta:{permissions:['manage-teachers']}},
   {path:'teachers/edit/:id',component:TeachersRegisterView,meta:{permissions:['manage-teachers']}},
   {path:'teachers/view/:id',component:TeacherView,meta:{permissions:['manage-teachers']}},
   {path:'routine',component:RoutineView,meta:{anyPermissions:['manage-routine','view-routine']}},
   {path:'attendance',component:AttendanceView,meta:{permissions:['manage-attendance']}},
   {path:'exams',component:ExamMarksView,meta:{permissions:['manage-exams']}},
   {path:'exam-schedule',component:ExamScheduleView,meta:{permissions:['manage-exams']}},
   {path:'fee',component:FeeView,meta:{permissions:['manage-fees']}},
   {path:'accounts',component:AccountsView,meta:{permissions:['manage-accounts']}},
   {path:'setup',component:SetupView,meta:{permissions:['manage-academic']}},
   {path:'notices',component:NoticesView,meta:{permissions:['manage-notices']}},
   {path:'users',component:UserRoleView,meta:{permissions:['manage-users','manage-roles']}},
   {path:'activity-log',component:ActivityLogView,meta:{roles:['Admin']}},
   {path:'results',component:ResultView,meta:{permissions:['manage-exams']}},
   {path:'admit-cards',component:AdmitCardView,meta:{permissions:['manage-exams']}},
   {path:'settings',component:SettingsView,meta:{permissions:['manage-settings']}},
   {path:'website',component:WebsiteView,meta:{permissions:['manage-notices']}},
   {path:'fee-due',component:FeeDueView,meta:{permissions:['manage-fees']}},
   {path:'teacher-attendance',component:TeacherAttendanceView,meta:{permissions:['manage-attendance']}},
   {path:'promotion',component:PromotionView,meta:{permissions:['manage-students']}},
 ]},
]
const router=createRouter({history:createWebHistory(),routes})
router.beforeEach(async(to)=>{
  if(!to.meta.auth) return true
  const auth=useAuthStore()
  if(!auth.token) return '/login'
  if(!auth.user){
    try{ await auth.me() }catch(e){ auth.logout(); return '/login' }
  }
  const required=to.meta.permissions||[]
  const anyOf=to.meta.anyPermissions||[]
  if(anyOf.length && !anyOf.some(permission=>auth.permissions.includes(permission))) return auth.permissions.includes('view-dashboard') ? '/admin' : '/login'
  const requiredRoles=to.meta.roles||[]
  if(requiredRoles.length && !requiredRoles.some(role=>auth.roles.includes(role))) return auth.permissions.includes('view-dashboard') ? '/admin' : '/login'
  if(required.length && !required.every(permission=>auth.permissions.includes(permission))){
    if(auth.roles.includes('Guardian')) return '/portal'
    return auth.permissions.includes('view-dashboard') ? '/admin' : '/login'
  }
  return true
})
export default router
