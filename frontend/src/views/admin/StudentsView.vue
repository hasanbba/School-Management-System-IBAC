<template>
<div>
<div style="display:flex;justify-content:space-between;align-items:center"><h2 style="margin:0">Student Registration</h2><button @click="showForm=!showForm; form=empty()">+ New Student</button></div>
<form v-if="showForm" @submit.prevent="save">
<div class="form-grid">
<label>Name *<input v-model="form.name" required></label>
<label>Gender<SmartSelect v-model="form.gender" :options="['Male', 'Female', 'Other']" /></label>
<label>Date of Birth<SmartDate v-model="form.date_of_birth" /></label>
<label>Blood Group<SmartSelect v-model="form.blood_group" :options="bloodGroups" empty-label="Select blood group" /></label>
<label>Religion<SmartSelect v-model="religionChoice" :options="religions" empty-label="Select religion" /></label>
<label v-if="religionChoice === 'Other'">Specify religion<input v-model="otherReligion" placeholder="Write religion"></label>
<label>Admission Date<SmartDate v-model="form.admission_date" /></label>
<label>Class *<SmartSelect v-model="form.class_id" :options="classes" value-key="id" label-key="name" empty-label="Select" required /></label>
<label v-if="sectionEnabled">Section<SmartSelect v-model="form.section_id" :options="sections" value-key="id" label-key="name" empty-label="Select" /></label>
<label>Session<SmartSelect v-model="form.academic_year_id" :options="years" value-key="id" label-key="name" empty-label="Select" /></label>
<label>Roll<input v-model="form.roll_no"></label>
<label>Photo<input type="file" @change="onPhoto"></label>
<label>Student status<SmartSelect v-model="form.status" :options="[{ value: 'active', label: 'Active (studying)' }, { value: 'inactive', label: 'Inactive (left school)' }]" /></label>
</div>
<h4 style="margin:16px 0 8px">Guardian Info</h4>
<div class="form-grid">
<label>Father Name<input v-model="form.guardian.father_name"></label>
<label>Father Phone<input v-model="form.guardian.father_phone"></label>
<label>Mother Name<input v-model="form.guardian.mother_name"></label>
<label>Mother Phone<input v-model="form.guardian.mother_phone"></label>
<label>Guardian<input v-model="form.guardian.guardian_name"></label>
<label>Relation<input v-model="form.guardian.relation"></label>
<label>Guardian Phone<input v-model="form.guardian.guardian_phone"></label>
<label>Address<input v-model="form.guardian.address"></label>
</div>
<button type="submit">Save</button> <button type="button" @click="showForm=false">Cancel</button>
<p>{{msg}}</p>
</form>
<input v-model="search" placeholder="Search..." @input="load">
<table>
<thead><tr><th>ID</th><th>Student</th><th>Class</th><th>Guardian</th><th style="width:70px">Action</th></tr></thead>
<tbody>
<tr v-for="s in items" :key="s.id">
<td>{{s.student_id}}</td>
<td><img v-if="s.photo" :src="photoUrl(s.photo)" width="40"> {{s.name}}<br>{{s.gender}} {{s.date_of_birth}}</td>
<td>{{s.school_class?.name||s.class_id}}</td>
<td>{{s.guardian?.father_name}}<br>{{s.guardian?.father_phone||s.guardian?.guardian_phone}}</td>
<td style="width:90px;text-align:right"><span class="icon-wrap"><button class="icon-btn" title="Edit" @click="edit(s)">✏️</button><button class="icon-btn red" title="Delete" @click="del(s.id)">🗑</button><button class="icon-btn" title="Portal" @click="portal(s.id)">👤</button></span></td>
</tr>
</tbody>
</table>
</div>
</template>
<script setup>
import { confirmDialog, promptDialog, notify } from '../../services/dialog'
import {ref,onMounted} from 'vue'
import { useReligion } from '../../composables/useReligion'
import api from '../../services/api'
import {mediaUrl} from '../../services/media'
import {useSchoolSettings, loadSchoolSettings} from '../../services/schoolSettings'
const items=ref([]),search=ref(''),showForm=ref(false),msg=ref('')
const classes=ref([]),sections=ref([]),years=ref([])
const {sectionEnabled}=useSchoolSettings()
const photoFile=ref(null)
const bloodGroups=['A+','A-','B+','B-','AB+','AB-','O+','O-']
const empty=()=>({id:null,name:'',gender:'Male',date_of_birth:'',blood_group:'',religion:'',admission_date:'',class_id:'',section_id:'',academic_year_id:'',roll_no:'',status:'active',photo:'',guardian:{father_name:'',father_phone:'',mother_name:'',mother_phone:'',guardian_name:'',relation:'',guardian_phone:'',address:''}})
const form=ref(empty())
const {religions,religionChoice,otherReligion}=useReligion(form)
function photoUrl(p){ return mediaUrl(p) }
function onPhoto(e){ photoFile.value=e.target.files[0] }
async function load(){ await loadSchoolSettings().catch(()=>false); const [a,b,c,d]=await Promise.all([api.get('/classes'),sectionEnabled.value?api.get('/sections'):Promise.resolve({data:{data:[]}}),api.get('/academic-years'),api.get('/students?search='+search.value)]); classes.value=a.data.data; sections.value=b.data.data; years.value=c.data.data; items.value=d.data.data }
function edit(s){ form.value={...empty(),...s,guardian:s.guardian||empty().guardian}; showForm.value=true }
async function save(){ const fd=new FormData(); for(const k in form.value){ if(k==='guardian') fd.append('guardian',JSON.stringify(form.value.guardian)); else if(form.value[k]!==null&&form.value[k]!=='') fd.append(k,form.value[k]) } if(photoFile.value) fd.append('photo',photoFile.value); try{ if(form.value.id) await api.post('/students/'+form.value.id+'/update',fd,{headers:{'Content-Type':'multipart/form-data'}}); else await api.post('/students',fd,{headers:{'Content-Type':'multipart/form-data'}}); msg.value='Saved!'; showForm.value=false; load() }catch(e){ msg.value='Error: '+(e.response?.data?.message||JSON.stringify(e.response?.data)) } }
async function del(id){ if(await confirmDialog({title:'Delete?',message:'This cannot be undone.',confirmText:'Delete',danger:true})){ await api.delete('/students/'+id); load()} }
async function portal(sid){ const email=await promptDialog({title:'Create guardian portal',label:'Guardian email',type:'email',placeholder:'guardian@example.com'}); if(!email) return; const pass=await promptDialog({title:'Choose a password',label:'Private password',type:'password',hint:'At least 12 characters.',confirmText:'Create portal'}); if(!pass) return; if(pass.length<12){ notify('The portal password must be at least 12 characters long.'); return } try{ const r=await api.post('/portal/students/'+sid+'/user',{email,password:pass}); notify('Portal created: '+r.data.user.email) }catch(error){ const errors=Object.values(error.response?.data?.errors||{}).flat(); notify(errors.length?errors.join(' '):(error.response?.data?.message||'Student portal could not be created.')) } }
onMounted(load)
</script>
