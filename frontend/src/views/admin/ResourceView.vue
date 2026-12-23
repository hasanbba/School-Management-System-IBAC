<template>
<div style="font-family:system-ui;padding:20px">
<h2>{{resource}}</h2>
<a href="/admin">Back to Dashboard</a>
<input v-model="search" placeholder="search" @input="load">
<button @click="load">Search</button>
<table border="1" cellpadding="5" style="border-collapse:collapse;width:100%">
<tr><th>ID</th><th>Data</th></tr>
<tr v-for="item in items" :key="item.id"><td>{{item.id}}</td><td><pre>{{JSON.stringify(item,null,2)}}</pre></td></tr>
</table>
</div>
</template>
<script setup>
import {ref,onMounted} from 'vue'
import api from '../../services/api'
const props=defineProps(['resource'])
const items=ref([]),search=ref('')
async function load(){ const r=await api.get('/'+props.resource+'?search='+search.value); items.value=r.data.data }
onMounted(load)
</script>
