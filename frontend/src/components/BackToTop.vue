<template>
  <Transition name="btt">
    <button v-if="visible" type="button" class="back-to-top" aria-label="Back to top" title="Back to top" @click="toTop"><ArrowUp :size="19" /></button>
  </Transition>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { ArrowUp } from '@lucide/vue'

const visible = ref(false)
const update = () => { visible.value = window.scrollY > 320 }
const toTop = () => window.scrollTo({ top: 0, behavior: 'smooth' })
onMounted(() => { update(); window.addEventListener('scroll', update, { passive: true }) })
onBeforeUnmount(() => window.removeEventListener('scroll', update))
</script>

<style>
button.back-to-top { position: fixed; z-index: 60; right: 22px; bottom: 22px; display: grid; width: 44px; min-width: 44px; height: 44px !important; min-height: 44px !important; place-items: center; padding: 0 !important; border: 0 !important; border-radius: 50%; background: var(--green) !important; box-shadow: 0 10px 24px rgba(0, 0, 0, .22) !important; color: #fff !important; cursor: pointer; }
button.back-to-top:hover { background: var(--green-deep) !important; transform: translateY(-3px); }
button.back-to-top svg { transition: transform .2s; }
button.back-to-top:hover svg { transform: translateY(-2px); }
.btt-enter-active, .btt-leave-active { transition: opacity .2s, transform .2s; }
.btt-enter-from, .btt-leave-to { opacity: 0; transform: translateY(12px); }
@media (max-width: 560px) { button.back-to-top { right: 14px; bottom: 14px; } }
</style>
