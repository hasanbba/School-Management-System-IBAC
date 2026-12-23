<template>
  <div class="page-wrap">
    <section class="page-hero">
      <span class="section-kicker">Life around our school</span>
      <h1>Our gallery</h1>
      <p>A collection of moments shared by our school community.</p>
    </section>
    <div v-if="error" class="error-message">{{ error }}</div>
    <div v-else-if="images.length" class="gallery-page-grid">
      <article v-for="image in images" :key="image.id" class="gallery-page-item">
        <img :src="imageUrl(image.image)" :alt="image.title || 'School gallery photo'" loading="lazy" />
        <div><b>{{ image.title || 'School life' }}</b><span v-if="image.category">{{ image.category }}</span></div>
      </article>
    </div>
    <div v-else class="gallery-empty"><span class="gallery-empty-mark"><Images :size="22" /></span><h2>Photos will appear here</h2><p>There are no gallery photos to show yet.</p></div>
  </div>
</template>

<script setup>
import {onMounted,ref} from 'vue'
import api from '../../services/api'
import {mediaUrl} from '../../services/media'
import {Images} from '@lucide/vue'

const images=ref([]),error=ref('')
function imageUrl(path){ return mediaUrl(path) }
onMounted(async()=>{ try{ const r=await api.get('/website/gallery'); images.value=r.data.data||[] }catch(e){ error.value='We could not load the gallery right now.' } })
</script>

<style>
.gallery-page-grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 16px; margin-top: 22px; }
.gallery-page-item { overflow: hidden; border: 1px solid var(--line); border-radius: 18px; background: #fff; box-shadow: var(--shadow-sm); }
.gallery-page-item img { display: block; width: 100%; height: 225px; object-fit: cover; background: #e8f0e9; }
.gallery-page-item > div { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; padding: 14px 16px; }
.gallery-page-item b { color: var(--ink-strong); font-size: .875rem; }
.gallery-page-item span { color: var(--muted); font-size: .75rem; }
.gallery-empty { display: grid; justify-items: center; margin-top: 25px; padding: 58px 20px; border: 1px dashed #cbd9d1; border-radius: 20px; background: #f7faf7; text-align: center; }
.gallery-empty-mark { display: grid; width: 50px; height: 50px; place-items: center; border-radius: 16px; background: #e8f1eb; color: var(--green); }
.gallery-empty h2 { margin: 15px 0 4px; font-size: 1.125rem; }
.gallery-empty p { margin: 0; color: var(--muted); font-size: .875rem; }
@media (max-width: 800px) { .gallery-page-grid { grid-template-columns: repeat(2,minmax(0,1fr)); } }
@media (max-width: 520px) { .gallery-page-grid { grid-template-columns: 1fr; } .gallery-page-item img { height: 240px; } }
</style>
