<template>
<div>
<h2>Result Card / Marks Report</h2>
<div class="result-filters" :class="{ 'has-section': sectionEnabled }">
<label>Exam <SmartSelect v-model="examId" :options="exams" value-key="id" label-key="name" empty-label="Select" /></label>
<label>Class <SmartSelect v-model="classId" :options="classes" value-key="id" label-key="name" empty-label="All" /></label>
<label v-if="sectionEnabled">Section <SmartSelect v-model="sectionId" :options="sections" value-key="id" label-key="name" empty-label="All" /></label>
<button @click="load">Load Result</button>
</div>
<section v-if="exam" class="result-section">
<div class="result-section__heading">
<div><span class="result-section__eyebrow">ACADEMIC RESULTS</span><h3>{{exam.name}} <span>Merit List</span></h3></div>
<span class="result-section__count">{{ results.length }} {{ results.length === 1 ? 'student' : 'students' }}</span>
</div>
<div class="result-table-scroll">
<table class="result-table">
<thead><tr><th>Rank</th><th>Student</th><th v-for="s in subjects" :key="s">{{s}}</th><th>Total</th><th>%</th><th>GPA</th><th>Grade</th><th>Status</th><th class="result-table__action-heading">Action</th></tr></thead>
<tbody>
<tr v-for="r in results" :key="r.student.id">
<td><span class="result-rank">{{r.rank}}</span></td>
<td><strong>{{r.student.student_id}} - {{r.student.name}}</strong><small>{{r.student.school_class?.name||r.student.class_id}}</small></td>
<td v-for="s in subjects" :key="s">{{r.subjects[s]?.mark ?? '-'}}</td>
<td><strong>{{r.total}}</strong><span class="result-total__full">/{{r.full}}</span></td><td>{{r.percent}}%</td><td>{{r.gpa}}</td><td><span class="result-grade">{{r.grade}}</span></td><td><span class="result-status" :class="r.status === 'Fail' ? 'is-fail' : r.status === 'Pass' ? 'is-pass' : 'is-none'">{{r.status}}</span></td>
<td class="result-table__action"><button class="result-card-button" @click="showCard(r.student.id)">Card</button></td>
</tr>
<tr v-if="!results.length"><td class="result-table__empty" :colspan="subjects.length + 8">No results found for this selection.</td></tr>
</tbody>
</table>
</div>
</section>
<div v-if="card" class="report-card" style="background:#fff;padding:30px;border:3px solid #1e3a5f;max-width:800px;margin:20px auto;position:relative">
<div style="text-align:center;border-bottom:2px solid #1e3a5f;padding-bottom:10px">
<h1 style="color:#1e3a5f;margin:0">SchoolERP</h1><p>Report Card — {{card.exam.name}}</p>
</div>
<p><b>Name:</b> {{card.student.name}} | <b>ID:</b> {{card.student.student_id}} | <b>Class:</b> {{card.student.school_class?.name}} | <b>Exam:</b> {{card.exam.name}}</p>
<table border="1" cellpadding="8" style="border-collapse:collapse;width:100%">
<thead><tr><th>Subject</th><th>Mark</th><th>Full</th><th>%</th><th>Grade</th></tr></thead>
<tbody><tr v-for="m in card.marks" :key="m.name"><td>{{m.name}}</td><td>{{m.mark}}</td><td>{{m.full}}</td><td>{{m.percent}}%</td><td>{{m.grade}}</td></tr></tbody>
</table>
<p style="font-size:18px"><b>Total:</b> {{card.total}}/{{card.full}} | <b>Percent:</b> {{card.percent}}% | <b>GPA:</b> {{card.gpa}} | <b>Grade:</b> {{card.grade}} | <b>Status:</b> {{card.status}}</p>
<p>Grading: A+ 80%+, A 70%+, B 60%+, C 50%+, D 40%+, F &lt;40% | Signature: __________</p>
<button onclick="window.print()">🖨 Print Card</button>
</div>
</div>
</template>
<script setup>
import {ref,onMounted} from 'vue'
import api from '../../services/api'
import {useSchoolSettings, loadSchoolSettings} from '../../services/schoolSettings'
const exams=ref([]),classes=ref([]),sections=ref([]),examId=ref(''),classId=ref(''),sectionId=ref('')
const exam=ref(null),subjects=ref([]),results=ref([]),card=ref(null)
const {sectionEnabled}=useSchoolSettings()
async function load(){ const params={exam_id:examId.value,class_id:classId.value}; if(sectionEnabled.value&&sectionId.value) params.section_id=sectionId.value; const r=await api.get('/results',{params}); exam.value=r.data.exam; subjects.value=r.data.subjects; results.value=r.data.results }
async function showCard(sid){ const r=await api.get('/results/student/'+sid+'/exam/'+examId.value); card.value=r.data }
onMounted(async()=>{ await loadSchoolSettings().catch(()=>false); const [a,b,c]=await Promise.all([api.get('/exams'),api.get('/classes'),sectionEnabled.value?api.get('/sections'):Promise.resolve({data:{data:[]}})]); exams.value=a.data.data; classes.value=b.data.data; sections.value=c.data.data })
</script>
<style>
.result-filters { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto; align-items: end; gap: 14px; margin: 12px 0 18px; padding: 16px; border: 1px solid #dfe8e4; border-radius: 15px; background: #fff; }
.result-filters.has-section { grid-template-columns: repeat(3, minmax(0, 1fr)) auto; }
.result-filters label { display: grid; min-width: 0; align-content: start; gap: 6px; margin: 0; color: #465e5d; font-size: .8125rem; font-weight: 650; }
.result-filters > button { min-height: 43px; align-self: end; white-space: nowrap; }
@media (max-width: 760px) { .result-filters, .result-filters.has-section { grid-template-columns: repeat(2, minmax(0, 1fr)); } .result-filters > button { grid-column: 1 / -1; } }
@media (max-width: 480px) { .result-filters, .result-filters.has-section { grid-template-columns: minmax(0, 1fr); gap: 10px; padding: 13px; } .result-filters > button { grid-column: auto; } }
@media print { aside,button{display:none!important} .report-card{border:2px solid #000} }
.result-section { margin: 0 0 22px; padding: 20px 22px 18px; overflow: hidden; border: 1px solid #dce9e4; border-radius: 17px; background: #fff; box-shadow: 0 8px 24px rgba(16, 77, 67, .055); }
.result-section__heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin: 0 0 16px; }
.result-section__eyebrow { display: block; margin-bottom: 5px; color: var(--green); font-size: .75rem; font-weight: 750; letter-spacing: .13em; }
.result-section__heading h3 { margin: 0; color: #123d3b; font-size: 1.125rem; font-weight: 750; letter-spacing: -.02em; }
.result-section__heading h3 span { color: #55716e; font-weight: 550; }
.result-section__count { flex: 0 0 auto; padding: 7px 11px; border: 1px solid #d9eae4; border-radius: 999px; background: var(--green-pale); color: #327067; font-size: .8125rem; font-weight: 650; }
.result-table-scroll { overflow-x: auto; border: 1px solid #dce9e4; border-radius: 13px; scrollbar-color: #9fc9be var(--green-pale); }
.result-table { width: 100%; min-width: 980px; border: 0; border-collapse: separate; border-spacing: 0; background: #fff; color: #294745; font-size: .875rem; }
.result-table th, .result-table td { padding: 12px 14px; border: 0; border-bottom: 1px solid #e8efec; text-align: left; white-space: nowrap; }
.result-table th { background: var(--green-pale); color: #43625e; font-size: .75rem; font-weight: 750; letter-spacing: .075em; text-transform: uppercase; }
.result-table tbody tr:last-child td { border-bottom: 0; }
.result-table tbody tr { transition: background-color .16s ease; }
.result-table tbody tr:hover { background: #f6faf8; }
.result-table td strong { color: #183e3b; font-weight: 700; }
.result-table td small { display: block; margin-top: 3px; color: #78908b; font-size: .75rem; }
.result-rank { display: inline-grid; width: 29px; height: 29px; place-items: center; border-radius: 9px; background: var(--green-pale); color: var(--green); font-weight: 750; }
.result-total__full { color: #829690; }
.result-grade { color: var(--green); font-weight: 750; }
.result-status { display: inline-flex; align-items: center; padding: 4px 9px; border: 1px solid transparent; border-radius: 999px; font-size: .75rem; font-weight: 700; }
.result-status.is-pass { border-color: #d5eae0; background: var(--green-pale); color: #28764d; }
.result-status.is-none { border-color: #dde3e2; background: #f3f5f5; color: #667372; }
.result-status.is-fail { border-color: #f2d8d5; background: #fff3f1; color: #bd5148; }
.result-table__action-heading, .result-table__action { text-align: center !important; }
.result-card-button { display: inline-flex; min-height: 36px; align-items: center; justify-content: center; gap: 7px; padding: 0 13px; border: 1px solid #cfe6dd; border-radius: 9px; background: var(--green-pale); color: var(--green); font: inherit; font-size: .8125rem; font-weight: 700; cursor: pointer; transition: background .16s ease, border-color .16s ease, color .16s ease, transform .16s ease; }
.result-card-button:hover { transform: translateY(-1px); border-color: var(--green); background: var(--green); color: #fff; }
.result-table__empty { padding: 28px 16px !important; color: #78908b; text-align: center !important; }
@media (max-width: 600px) { .result-section { padding: 15px 13px; border-radius: 13px; } .result-section__heading { align-items: flex-start; } .result-section__heading h3 { font-size: 1rem; } .result-section__count { padding: 6px 9px; font-size: .75rem; } }
</style>
