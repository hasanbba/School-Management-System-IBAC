<template>
<div>
<h2>Student Promotion</h2>
<div class="card">
<p>Promote students from one session to the next (Play→Nursery→1→2→3→4→5)</p>
<div class="promotion-filters">
  <label>From Year <SmartSelect v-model="fromYear" :options="years" value-key="id" label-key="name" /></label>
  <label>To Year <SmartSelect v-model="toYear" :options="years" value-key="id" label-key="name" /></label>
  <label>Class <SmartSelect v-model="classId" :options="classes" value-key="id" label-key="name" empty-label="All Classes" /></label>
  <button type="button" @click="promote">Promote All</button>
</div>
<p class="promotion-message">{{msg}}</p>
</div>
</div>
</template>
<script setup>
import {ref,onMounted} from 'vue'
import api from '../../services/api'
const years=ref([]),classes=ref([]),fromYear=ref(''),toYear=ref(''),classId=ref(''),msg=ref('')
async function promote(){ try{ const r=await api.post('/promote',{from_year_id:fromYear.value,to_year_id:toYear.value,class_id:classId.value}); msg.value=`Promoted ${r.data.promoted}; already promoted ${r.data.already_promoted}.` }catch(e){ msg.value=e.response?.data?.message||JSON.stringify(e.response?.data) } }
onMounted(async()=>{ const [a,b]=await Promise.all([api.get('/academic-years'),api.get('/classes')]); years.value=a.data.data; classes.value=b.data.data; if(years.value.length>0) fromYear.value=years.value[0].id })
</script>
<style>
.promotion-filters { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)) auto; align-items: end; gap: 12px; margin-top: 16px; }
.promotion-filters label { display: grid; min-width: 0; gap: 6px; margin: 0; }
.promotion-filters > button { min-height: 43px; align-self: end; white-space: nowrap; }
.promotion-message { margin: 12px 0 0; }
@media (max-width: 760px) { .promotion-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } .promotion-filters > button { grid-column: 1 / -1; } }
@media (max-width: 480px) { .promotion-filters { grid-template-columns: minmax(0, 1fr); gap: 10px; } .promotion-filters > button { grid-column: auto; } }
</style>
