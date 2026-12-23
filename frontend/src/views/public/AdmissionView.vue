<template>
  <div class="page-wrap">
    <section class="page-hero admission-page-hero">
      <span class="section-kicker">Admissions</span>
      <h1>Take the first step.</h1>
      <p>Tell us a little about your child and the class you are interested in. The school office will follow up with you.</p>
      <div class="admission-classes"><span>Play</span><span>Nursery</span><span>Class 1–5</span></div>
    </section>

    <form class="public-form admission-form" @submit.prevent="submit">
      <div class="admission-form-heading"><span class="section-kicker">Admission enquiry</span><h2>Let’s start a conversation.</h2><p>Fields marked required help us get back to you.</p></div>
      <div class="form-grid">
        <label>Student name <em>Required</em><input v-model="form.student_name" autocomplete="name" placeholder="Student's full name" required /></label>
        <label>Parent or guardian<input v-model="form.guardian_name" placeholder="Parent or guardian name" /></label>
        <label>Phone number <em>Required</em><input v-model="form.phone" type="tel" autocomplete="tel" placeholder="Contact number" required /></label>
        <label>Class of interest<SmartSelect v-model="form.class" :options="['Play', 'Nursery', '1', '2', '3', '4', '5']" empty-label="Choose a class" /></label>
      </div>
      <label>Message<textarea v-model="form.message" placeholder="Share any question or helpful detail" rows="4" /></label>
      <div class="admission-form-actions"><button type="submit" :disabled="submitting">{{ submitting ? 'Sending…' : 'Send enquiry' }} <ArrowRight :size="15" /></button><span>Your enquiry goes to the school office.</span></div>
      <p v-if="msg" :class="messageIsError ? 'error-message' : 'success-message'" role="status">{{ msg }}</p>
    </form>
  </div>
</template>

<script setup>
import {ref} from 'vue'
import api from '../../services/api'
import {ArrowRight} from '@lucide/vue'

const form=ref({student_name:'',phone:'',guardian_name:'',class:'',message:''}),msg=ref(''),submitting=ref(false),messageIsError=ref(false)
async function submit(){
  submitting.value=true;msg.value='';messageIsError.value=false
  try{ await api.post('/admission-enquiry',form.value); msg.value='Thank you. Your enquiry has been sent.'; form.value={student_name:'',phone:'',guardian_name:'',class:'',message:''} }
  catch(e){ messageIsError.value=true; msg.value=e.response?.data?.message||'We could not send your enquiry. Please try again.' }
  finally{ submitting.value=false }
}
</script>

<style>
.admission-page-hero { padding: 42px; }
.admission-classes { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 21px; }
.admission-classes span { padding: 8px 12px; border: 1px solid #d3e2d9; border-radius: 999px; background: rgba(255,255,255,.64); color: #55716a; font-size: .76rem; font-weight: 700; }
.admission-form { margin-top: 23px; padding: 30px; }
.admission-form-heading h2 { margin: 0 0 5px; font-family: Georgia,"Times New Roman",serif; font-size: 1.8rem; font-weight: 500; }
.admission-form-heading p { margin: 0 0 22px; color: var(--muted); font-size: .82rem; }
.admission-form label em { margin-left: 4px; color: #987448; font-size: .68rem; font-style: normal; font-weight: 650; }
.admission-form-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 13px; margin-top: 8px; }
.admission-form-actions > span { color: var(--muted); font-size: .75rem; }
@media (max-width: 620px) { .admission-page-hero { padding: 26px 21px; } .admission-form { padding: 20px; } }
</style>
