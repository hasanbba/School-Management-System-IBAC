<template>
  <div class="page-wrap">
    <section class="page-hero about-hero">
      <span class="section-kicker">About our school</span>
      <h1>{{ setting?.school_name || 'A school for growing minds' }}</h1>
      <p>{{ setting?.tagline || 'A welcoming place to learn, discover and grow.' }}</p>
    </section>

    <section class="about-content">
      <article class="about-story">
        <span class="section-kicker">Our story</span>
        <h2>Every learner deserves room to grow.</h2>
        <p>{{ setting?.about || 'We bring students, families and teachers together in a caring learning community. Our school supports young learners as they build knowledge, confidence and friendships.' }}</p>
      </article>
      <aside class="about-contact card">
        <span class="section-kicker">Get in touch</span>
        <h2>We are happy to hear from you.</h2>
        <p v-if="setting?.address"><MapPin :size="16" />{{ setting.address }}</p>
        <p v-if="setting?.phone"><Phone :size="16" /><a :href="`tel:${setting.phone}`">{{ setting.phone }}</a></p>
        <p v-if="setting?.email"><Mail :size="16" /><a :href="`mailto:${setting.email}`">{{ setting.email }}</a></p>
        <RouterLink to="/admission" class="btn">Ask about admission <ArrowRight :size="15" /></RouterLink>
      </aside>
    </section>

    <section v-if="setting?.principal_message || setting?.principal_name" class="principal-quote">
      <div class="quote-mark">“</div>
      <div><span class="section-kicker">A message from the principal</span><blockquote>{{ setting.principal_message }}</blockquote><b>{{ setting.principal_name }}</b><span>{{ setting.principal_designation }}</span></div>
    </section>
  </div>
</template>

<script setup>
import {ArrowRight,MapPin,Phone,Mail} from '@lucide/vue'
defineProps({setting:{type:Object,default:null}})
</script>

<style>
.about-hero { padding: 48px; }
.about-hero h1 { max-width: 800px; }
.about-content { display: grid; grid-template-columns: 1.2fr .8fr; gap: 28px; align-items: start; margin-top: 26px; }
.about-story { padding: 32px 18px 20px 8px; }
.about-story h2 { max-width: 530px; font-family: Georgia,"Times New Roman",serif; font-size: 2.5rem; font-weight: 500; letter-spacing: -.045em; }
.about-story p { max-width: 650px; color: #657873; font-size: 1rem; white-space: pre-line; }
.about-contact h2 { font-size: 1.4rem; }
.about-contact p { display: flex; align-items: center; gap: 9px; margin: 12px 0; color: var(--muted); font-size: .84rem; }
.about-contact p svg { flex: 0 0 auto; color: var(--green); }
.about-contact .btn { margin-top: 10px; }
.principal-quote { display: grid; grid-template-columns: 62px 1fr; gap: 14px; margin-top: 26px; padding: 29px; border: 1px solid #d8e6de; border-radius: 21px; background: #eef4ef; }
.quote-mark { color: #a6c4b0; font-family: Georgia,serif; font-size: 5rem; line-height: .9; }
.principal-quote blockquote { margin: 8px 0 17px; color: #405a54; font-family: Georgia,serif; font-size: 1.2rem; line-height: 1.65; }
.principal-quote b, .principal-quote div > span:last-child { display: block; }
.principal-quote b { color: var(--ink-strong); font-size: .84rem; }
.principal-quote div > span:last-child { margin-top: 4px; color: var(--muted); font-size: .75rem; }
@media (max-width: 700px) { .about-hero { padding: 28px 22px; } .about-content { grid-template-columns: 1fr; gap: 6px; } .about-story { padding: 22px 4px 8px; } .about-story h2 { font-size: 2rem; } .principal-quote { grid-template-columns: 35px 1fr; padding: 19px; } }
</style>
