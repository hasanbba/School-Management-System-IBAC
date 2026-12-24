<template><span>{{ text }}</span></template>

<script setup>
import { computed, toRef } from 'vue'
import { useCountUp } from '../composables/useCountUp'

const props = defineProps({ value: { type: [Number, String], default: 0 }, money: { type: Boolean, default: false } })
const shown = useCountUp(toRef(props, 'value'))
const text = computed(() => {
  const n = Math.round(shown.value)
  return props.money ? `৳${n.toLocaleString('en-BD')}` : n.toLocaleString('en-BD')
})
</script>
