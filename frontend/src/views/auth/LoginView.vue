<template>
  <main class="auth-page">
    <section class="auth-shell" aria-label="SchoolERP sign in">
      <aside class="auth-art-panel">
        <RouterLink to="/" class="auth-back-home" aria-label="Back to school website"><ArrowLeft :size="18" /></RouterLink>

        <div class="auth-art-copy">
          <span class="auth-kicker"><span></span> SCHOOL COMMUNITY</span>
          <h1>Great schools<br />grow <em>together.</em></h1>
          <p>A welcoming space for the people, progress, and everyday moments that make your school special.</p>
        </div>

        <div class="auth-illustration" aria-hidden="true">
          <svg viewBox="0 0 560 390" role="presentation" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="desk-screen" x1="0" y1="0" x2="1" y2="1">
                <stop stop-color="#167f9d" />
                <stop offset="1" stop-color="#5bc1c2" />
              </linearGradient>
              <linearGradient id="desk-book" x1="0" y1="0" x2="1" y2="1">
                <stop stop-color="#f3b96f" />
                <stop offset="1" stop-color="#e88d62" />
              </linearGradient>
              <filter id="desk-shadow" x="-30%" y="-30%" width="160%" height="180%">
                <feDropShadow dx="0" dy="11" stdDeviation="11" flood-color="#54869b" flood-opacity=".16" />
              </filter>
            </defs>
            <ellipse cx="284" cy="236" rx="220" ry="137" fill="#d2eaf2" />
            <circle cx="142" cy="111" r="32" fill="#e4f2f7" />
            <circle cx="435" cy="129" r="18" fill="#d4e9f2" />
            <path d="M69 250c42-75 105-119 188-130 89-11 163 26 223 99-37 67-112 111-222 117-77 4-143-25-189-86Z" fill="#c4e3ed" opacity=".72" />

            <!-- floating graduation cap -->
            <g filter="url(#desk-shadow)" transform="translate(80 91) rotate(-13 72 47)">
              <path d="m6 42 67-30 67 30-67 30L6 42Z" fill="#183f50" />
              <path d="M31 54v27c26 15 58 15 84 0V54L73 73 31 54Z" fill="#254f5d" />
              <path d="m140 43 15 8-5 30h-8l3-27-10-5 5-6Z" fill="#f0a76e" />
              <circle cx="147" cy="84" r="5" fill="#f0a76e" />
            </g>

            <!-- open book -->
            <g filter="url(#desk-shadow)" transform="translate(348 67) rotate(8)">
              <path d="M0 22c29-13 54-10 76 4v82c-23-14-48-17-76-4V22Z" fill="#fff" />
              <path d="M76 26c22-14 48-17 76-4v82c-28-13-53-10-76 4V26Z" fill="#fff" />
              <path d="M76 26v82" stroke="#9cc7d4" stroke-width="3" />
              <path d="M15 42c17-6 32-5 46 2M15 55c17-6 32-5 46 2M92 48c17-8 32-9 48-5M92 62c17-8 32-9 48-5" stroke="#78b5c1" stroke-width="4" stroke-linecap="round" />
              <path d="M0 22c29-13 54-10 76 4v82c-23-14-48-17-76-4V22Zm76 4c22-14 48-17 76-4v82c-28-13-53-10-76 4V26Z" fill="none" stroke="#8ebbc8" stroke-width="2" />
            </g>

            <!-- desk and monitor -->
            <g filter="url(#desk-shadow)">
              <rect x="144" y="164" width="246" height="153" rx="16" fill="#2e5262" />
              <rect x="154" y="174" width="226" height="127" rx="10" fill="url(#desk-screen)" />
              <circle cx="267" cy="309" r="3" fill="#a6dce0" />
              <path d="M245 317h44l15 23h-74l15-23Z" fill="#789eaa" />
              <path d="M202 342h130c9 0 15 6 17 12H185c2-6 8-12 17-12Z" fill="#a9c7ce" />
              <path d="M172 359h211" stroke="#fff" stroke-opacity=".75" stroke-width="5" stroke-linecap="round" />
            </g>

            <!-- small plant -->
            <g transform="translate(405 249)">
              <path d="M20 64c-4-23-3-42 8-59M26 42C7 36 4 24 7 13c16 2 24 10 23 22M29 31c2-17 13-25 27-25 1 14-6 25-24 31" fill="#6bb79b" />
              <path d="m10 58 42 0-5 38H15l-5-38Z" fill="#e99a71" />
              <path d="M8 58h46" stroke="#d78362" stroke-width="6" stroke-linecap="round" />
            </g>

            <!-- pencil and notebooks -->
            <g filter="url(#desk-shadow)" transform="translate(96 317) rotate(-8)">
              <path d="M0 27h117v19H0z" fill="url(#desk-book)" />
              <path d="M0 22c34-18 81-18 117 0v7c-36-13-79-13-117 0v-7Z" fill="#ffd49e" />
              <path d="M0 47h105v15H0z" fill="#7eb9ba" />
              <path d="m128 10 8 3-38 68-8-4 38-67Z" fill="#f2bb72" />
              <path d="m90 77 8 4-12 8 4-12Z" fill="#486c78" />
            </g>

            <!-- tiny sparkle marks -->
            <path d="M83 192v16m-8-8h16M452 219v13m-6.5-6.5h13" stroke="#80b8c4" stroke-width="3" stroke-linecap="round" />
            <path d="m426 306 5 5 10-12" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </div>

        <div class="auth-art-caption"><span class="auth-caption-mark"><BookOpen :size="16" /></span><span><b>Learn. Grow. Thrive.</b><small>One school community, moving forward.</small></span></div>
      </aside>

      <div class="auth-form-panel">
        <div class="auth-form-content">
          <RouterLink to="/" class="auth-wordmark">
            <span class="auth-logo"><SchoolLogo :size="30" /></span>
            <span>{{ school.school_name || 'SchoolERP' }}<small>SCHOOL COMMUNITY</small></span>
          </RouterLink>

          <div class="auth-heading">
            <span class="auth-mobile-kicker">SCHOOL WORKSPACE</span>
            <h2>Welcome back</h2>
            <p>Sign in to continue to your school workspace.</p>
          </div>

          <form class="auth-form" @submit.prevent="login">
            <label class="auth-field-label" for="login-email">Email address</label>
            <div class="auth-input-wrap">
              <Mail :size="18" class="auth-input-icon" aria-hidden="true" />
              <input id="login-email" v-model="email" type="email" autocomplete="username" placeholder="you@school.edu" required />
            </div>

            <label class="auth-field-label" for="login-password">Password</label>
            <div class="auth-input-wrap auth-password-wrap">
              <LockKeyhole :size="18" class="auth-input-icon" aria-hidden="true" />
              <input id="login-password" v-model="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="Enter your password" required />
              <button class="auth-password-toggle" type="button" :aria-label="showPassword ? 'Hide password' : 'Show password'" @click="showPassword = !showPassword">
                <EyeOff v-if="showPassword" :size="18" />
                <Eye v-else :size="18" />
              </button>
            </div>

            <p class="auth-forgot"><RouterLink to="/forgot-password">Forgot your password?</RouterLink></p>
            <button class="auth-submit" type="submit" :disabled="submitting">
              <span>{{ submitting ? 'Signing in…' : 'Sign in' }}</span>
              <ArrowRight :size="18" />
            </button>
            <p v-if="err" class="auth-error" role="alert"><CircleAlert :size="17" /> <span>{{ err }}</span></p>
          </form>

          <div class="auth-help"><ShieldCheck :size="16" /><span>Your account is protected and private.</span></div>
          <RouterLink to="/" class="auth-back-link"><ArrowLeft :size="15" /> Back to the school website</RouterLink>
        </div>
        <p class="auth-copyright">© {{ new Date().getFullYear() }} SchoolERP <span>·</span> Built for better school days</p>
      </div>
    </section>
  </main>
</template>

<script setup>
import {ref} from 'vue'
import {useRouter,RouterLink} from 'vue-router'
import {useAuthStore} from '../../stores/auth'
import SchoolLogo from '../../components/SchoolLogo.vue'
import {useSchoolSettings} from '../../services/schoolSettings'
import {GraduationCap,ArrowRight,ArrowLeft,Mail,LockKeyhole,Eye,EyeOff,BookOpen,ShieldCheck,CircleAlert} from '@lucide/vue'
const {school}=useSchoolSettings()

const email=ref(''),password=ref(''),err=ref(''),submitting=ref(false),showPassword=ref(false)
const router=useRouter()
async function login(){
  err.value='';submitting.value=true
  try{ const store=useAuthStore(); await store.login(email.value,password.value); await router.push(store.roles.includes('Guardian')?'/portal':(store.roles.includes('Teacher')&&!store.roles.includes('Admin')?'/teacher':'/admin')) }
  catch(e){ err.value=e.response?.data?.message||(e.response ? 'We could not sign you in. Check your details and try again.' : 'We could not connect to the school server. Please try again in a moment.') }
  finally{ submitting.value=false }
}
</script>

<style>
.auth-page.auth-page { display: grid; min-height: 100vh; grid-template-columns: minmax(0, 1fr); place-items: center; padding: 34px; background: radial-gradient(ellipse at 12% 18%, #d8eef7 0, transparent 35%), radial-gradient(ellipse at 90% 88%, #d9edf2 0, transparent 37%), #eaf5f9; }
.auth-shell { display: grid; width: min(1080px, 100%); min-height: 625px; grid-template-columns: 1.03fr .97fr; overflow: hidden; border: 1px solid rgba(255,255,255,.9); border-radius: 20px; background: #fff; box-shadow: 0 28px 80px rgba(53, 103, 122, .18), 0 4px 14px rgba(53, 103, 122, .07); }
.auth-art-panel { position: relative; display: flex; min-height: 625px; flex-direction: column; overflow: hidden; padding: 34px 42px 30px; background: linear-gradient(145deg, #f4fbfd 0%, #e8f5fa 68%, #e2f1f7 100%); }
.auth-art-panel::before { position: absolute; top: -90px; right: 18%; width: 220px; height: 220px; border-radius: 50%; background: rgba(203, 231, 241, .35); content: ''; }
.auth-art-panel::after { position: absolute; right: -110px; bottom: 32px; width: 350px; height: 220px; border: 1px solid rgba(130, 187, 203, .15); border-radius: 50%; content: ''; transform: rotate(-18deg); }
.auth-back-home { position: relative; z-index: 1; display: grid; width: 38px; height: 38px; place-items: center; border: 1px solid rgba(111, 162, 178, .18); border-radius: 12px; background: rgba(255,255,255,.65); color: #3b6877; transition: background .18s, transform .18s; }
.auth-back-home:hover { transform: translateX(-2px); background: #fff; color: #155b6b; }
.auth-art-copy { position: relative; z-index: 1; margin-top: 32px; }
.auth-kicker { display: flex; align-items: center; gap: 8px; color: #4e8796; font-size: .65rem; font-weight: 800; letter-spacing: .14em; }
.auth-kicker span { width: 7px; height: 7px; border-radius: 50%; background: #55aeb2; box-shadow: 0 0 0 4px rgba(85,174,178,.12); }
.auth-art-copy h1 { margin: 14px 0 11px; color: #244956; font-family: Georgia, 'Times New Roman', serif; font-size: clamp(2.2rem, 4vw, 3.2rem); font-weight: 500; line-height: 1.05; letter-spacing: -.045em; }
.auth-art-copy h1 em { color: var(--green); font-weight: 500; }
.auth-art-copy p { max-width: 380px; margin: 0; color: #6c8993; font-size: .86rem; line-height: 1.7; }
.auth-illustration { position: relative; z-index: 1; display: grid; flex: 1; min-height: 230px; place-items: center; margin: 5px -30px 0; }
.auth-illustration svg { display: block; width: min(100%, 520px); max-height: 310px; overflow: visible; }
.auth-art-caption { position: relative; z-index: 1; display: flex; align-items: center; gap: 11px; width: fit-content; padding: 10px 15px 10px 10px; border: 1px solid rgba(255,255,255,.86); border-radius: 14px; background: rgba(255,255,255,.7); box-shadow: 0 6px 20px rgba(69,123,142,.07); }
.auth-caption-mark { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 10px; background: #dff0f2; color: #2c838b; }
.auth-art-caption b, .auth-art-caption small { display: block; }
.auth-art-caption b { color: #3b626e; font-size: .71rem; }
.auth-art-caption small { margin-top: 2px; color: #829da5; font-size: .63rem; }

.auth-form-panel { position: relative; display: grid; place-items: center; padding: 54px clamp(38px, 5vw, 70px) 74px; background: #fff; }
.auth-form-content { width: min(365px, 100%); }
.auth-wordmark { display: inline-flex; align-items: center; gap: 10px; color: #204a56; font-size: .92rem; font-weight: 800; letter-spacing: -.025em; }
.auth-wordmark:hover { color: #176c75; }
.auth-logo { display: grid; width: 39px; height: 39px; place-items: center; border: 1px solid #d7ebec; border-radius: 12px; background: var(--green-pale); color: #267a7d; }
.auth-wordmark small { display: block; margin-top: 2px; color: #91a7a8; font-size: .52rem; font-weight: 750; letter-spacing: .12em; }
.auth-heading { margin: 45px 0 29px; }
.auth-mobile-kicker { display: none; color: #58939b; font-size: .61rem; font-weight: 800; letter-spacing: .14em; }
.auth-heading h2 { margin: 0 0 8px; color: #264b54; font-size: 2rem; font-weight: 730; letter-spacing: -.05em; }
.auth-heading p { margin: 0; color: #81959a; font-size: .84rem; }
.auth-form-panel .auth-form { margin: 0; padding: 0; border: 0 !important; background: transparent !important; box-shadow: none !important; }
.auth-field-label { display: block; margin: 0 0 6px; color: #557078; font-size: .72rem; font-weight: 700; }
.auth-input-wrap { position: relative; display: flex; align-items: center; margin: 0 0 22px; }
.auth-input-icon { position: absolute; left: 1px; color: #87a4aa; pointer-events: none; }
.auth-input-wrap input { width: 100%; height: 46px !important; min-height: 46px !important; margin: 0 !important; padding: 0 41px 0 31px !important; border: 0 !important; border-bottom: 1px solid #cbdadd !important; border-radius: 0 !important; outline: 0 !important; background: transparent !important; box-shadow: none !important; color: #274d56 !important; font: inherit; font-size: .83rem; transition: border-color .18s; }
.auth-input-wrap input::placeholder { color: #a3b2b5; opacity: 1; }
.auth-input-wrap input:focus { border-bottom-color: var(--green) !important; box-shadow: 0 1px 0 var(--green) !important; }
.auth-input-wrap input:-webkit-autofill, .auth-input-wrap input:-webkit-autofill:hover, .auth-input-wrap input:-webkit-autofill:focus { -webkit-text-fill-color: #274d56 !important; -webkit-box-shadow: 0 0 0 1000px #fff inset !important; }
.auth-password-wrap { margin-bottom: 10px; }
.auth-forgot { margin: 0 0 18px; text-align: right; font-size: .8rem; }
.auth-forgot a { color: #26777e; font-weight: 650; }
.auth-password-toggle { position: absolute; right: 0; display: grid; width: 36px; height: 36px; min-height: 36px; padding: 0; place-items: center; border: 0; border-radius: 9px; background: transparent !important; box-shadow: none !important; color: #7e999e !important; }
.auth-password-toggle:hover { background: var(--green-pale) !important; color: #26777e !important; }
.auth-form-panel .auth-form .auth-submit { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; min-height: 48px; margin: 8px 0 0; border: 0; border-radius: 8px; background: linear-gradient(100deg,#248eaa,#1684a4); box-shadow: 0 7px 16px rgba(29,132,160,.18); color: #fff; font-size: .86rem; font-weight: 750; transition: transform .18s, box-shadow .18s, filter .18s; }
.auth-form-panel .auth-form .auth-submit:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 10px 20px rgba(29,132,160,.24); filter: brightness(1.04); }
.auth-form-panel .auth-form .auth-submit:disabled { cursor: wait; opacity: .75; }
.auth-error { display: flex; align-items: flex-start; gap: 9px; margin: 14px 0 0; padding: 11px 12px; border: 1px solid #f2d4d1; border-radius: 9px; background: #fff7f6; color: #bc403b; font-size: .74rem; line-height: 1.5; }
.auth-error svg { flex: 0 0 auto; margin-top: 1px; }
.auth-help { display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 26px; color: #8ba0a3; font-size: .68rem; }
.auth-help svg { color: #60a8a0; }
.auth-back-link { display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 26px; color: #6c898f; font-size: .72rem; font-weight: 620; }
.auth-back-link:hover { color: #177786; }
.auth-copyright { position: absolute; right: 15px; bottom: 17px; left: 15px; margin: 0; color: #a1b1b3; font-size: .61rem; text-align: center; }
.auth-copyright span { padding: 0 4px; color: #c3cecf; }

@media (max-width: 900px) {
  .auth-page { padding: 22px; }
  .auth-shell { min-height: 590px; grid-template-columns: .95fr 1.05fr; }
  .auth-art-panel { min-height: 590px; padding: 28px 30px 25px; }
  .auth-art-copy h1 { font-size: clamp(2rem, 4.4vw, 2.7rem); }
  .auth-form-panel { padding-right: 34px; padding-left: 34px; }
}
@media (max-width: 680px) {
  .auth-page.auth-page { min-height: 100dvh; padding: 12px; }
  .auth-shell { width: min(460px, 100%); min-height: auto; grid-template-columns: 1fr; border-radius: 17px; }
  .auth-art-panel { min-height: 0; padding: 13px 19px 10px; }
  .auth-back-home { width: 31px; height: 31px; }
  .auth-art-copy { margin-top: 12px; }
  .auth-art-copy h1 { margin: 8px 0 5px; font-size: 1.7rem; }
  .auth-art-copy p { max-width: 330px; font-size: .72rem; line-height: 1.5; }
  .auth-illustration { min-height: 82px; max-height: 112px; margin: -4px -10px -6px; }
  .auth-illustration svg { max-height: 125px; }
  .auth-art-caption { display: none; }
  .auth-form-panel { padding: 23px 26px 53px; }
  .auth-heading { margin: 18px 0 19px; }
  .auth-heading h2 { font-size: 1.75rem; }
  .auth-mobile-kicker { display: block; margin-bottom: 8px; }
  .auth-input-wrap { margin-bottom: 16px; }
  .auth-password-wrap { margin-bottom: 19px; }
  .auth-help { margin-top: 17px; }
  .auth-back-link { margin-top: 18px; }
}
@media (max-width: 390px) {
  .auth-art-copy h1 { font-size: 1.55rem; }
  .auth-art-copy p { display: none; }
  .auth-art-panel { padding-right: 17px; padding-left: 17px; }
  .auth-illustration { min-height: 74px; max-height: 96px; }
  .auth-illustration svg { max-height: 110px; }
  .auth-form-panel { padding: 20px 21px 48px; }
  .auth-heading { margin: 15px 0 16px; }
}
</style>
