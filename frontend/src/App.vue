<template>
  <router-view />
  <BackToTop />
  <DialogHost />
</template>

<script setup>
import BackToTop from './components/BackToTop.vue'
import DialogHost from './components/DialogHost.vue'
</script>
