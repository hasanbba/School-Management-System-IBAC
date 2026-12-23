<template>
  <span class="school-logo" :style="{ width: size + 'px', height: size + 'px' }">
    <img v-if="school.logo" :src="mediaUrl(school.logo)" :alt="school.school_name || 'School logo'">
    <svg v-else viewBox="0 0 48 48" role="img" aria-label="School emblem">
      <defs>
        <linearGradient id="slg" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stop-color="var(--gold)" />
          <stop offset="1" stop-color="var(--green)" />
        </linearGradient>
      </defs>
      <path d="M24 3 42 10v13c0 10.5-7.4 18.2-18 22C13.4 41.200 6 33.500 6 23V10z" fill="url(#slg)" />
      <path d="M24 12 12.500 17.500 24 23l9-4.300v7.800h2.500V17.500z" fill="#fff" />
      <path d="M17.500 24.500v4.200c0 1.800 3 3.300 6.500 3.300s6.500-1.500 6.500-3.300v-4.200L24 27.300z" fill="#fff" opacity=".88" />
    </svg>
  </span>
</template>

<script setup>
import { useSchoolSettings } from '../services/schoolSettings'
import { mediaUrl } from '../services/media'

defineProps({ size: { type: Number, default: 42 } })
const { school } = useSchoolSettings()
</script>

<style>
.school-logo { display: inline-grid; flex: 0 0 auto; place-items: center; }
.school-logo img, .school-logo svg { width: 100%; height: 100%; object-fit: contain; }
</style>
