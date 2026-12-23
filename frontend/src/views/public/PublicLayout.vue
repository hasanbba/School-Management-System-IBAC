<template>
  <div class="public-site">
    <header class="site-nav">
      <div class="site-nav-inner">
        <RouterLink to="/" class="site-brand" @click="menuOpen=false">
          <span class="brand-mark"><img v-if="setting?.logo" :src="imageUrl(setting.logo)" alt="" /><GraduationCap v-else :size="22" /></span>
          <span>{{ setting?.school_name || 'SchoolERP' }}</span>
        </RouterLink>
        <button class="site-menu-toggle" type="button" :aria-expanded="menuOpen" aria-label="Toggle navigation" @click="menuOpen=!menuOpen">
          <X v-if="menuOpen" :size="19" /><Menu v-else :size="19" />
        </button>
        <nav :class="['site-links',{open:menuOpen}]" aria-label="Main navigation">
          <RouterLink to="/" @click="menuOpen=false">Home</RouterLink>
          <RouterLink to="/about" @click="menuOpen=false">About</RouterLink>
          <RouterLink to="/admission" @click="menuOpen=false">Admissions</RouterLink>
          <RouterLink to="/gallery" @click="menuOpen=false">Gallery</RouterLink>
          <RouterLink to="/login" class="site-login" @click="menuOpen=false">School login <ArrowUpRight :size="14" /></RouterLink>
        </nav>
      </div>
    </header>

    <main><router-view :setting="setting" /></main>

    <footer class="site-footer">
      <div class="site-footer-inner">
        <div><b>{{ setting?.school_name || 'SchoolERP' }}</b><div class="footer-tagline">{{ setting?.tagline || 'Learning, belonging, becoming.' }}</div></div>
        <div class="footer-contact">
          <span v-if="setting?.address">{{ setting.address }}</span>
          <a v-if="setting?.phone" :href="`tel:${setting.phone}`">{{ setting.phone }}</a>
          <a v-if="setting?.email" :href="`mailto:${setting.email}`">{{ setting.email }}</a>
        </div>
        <span class="footer-copy">© {{ new Date().getFullYear() }} {{ setting?.school_name || 'SchoolERP' }}</span>
      </div>
    </footer>
  </div>
</template>

<script setup>
import {onMounted,ref} from 'vue'
import api from '../../services/api'
import {mediaUrl} from '../../services/media'
import {GraduationCap,Menu,X,ArrowUpRight} from '@lucide/vue'

const setting=ref(null),menuOpen=ref(false)
function imageUrl(path){ return mediaUrl(path) }
onMounted(async()=>{ try{ const r=await api.get('/website'); setting.value=r.data.setting }catch(e){} })
</script>

<style>
.public-site { min-height: 100vh; background: #fbfcfa; }
.brand-mark img { width: 27px; height: 27px; object-fit: contain; }
.site-login { display: inline-flex; align-items: center; gap: 6px; }
.footer-tagline { margin-top: 5px; color: #71827d; font-size: .8125rem; }
.footer-contact { display: flex; flex-wrap: wrap; gap: 9px 18px; color: #657873; font-size: .8125rem; }
.footer-contact a { color: #55716a; }
.footer-copy { color: #82918d; font-size: .75rem; }
</style>
