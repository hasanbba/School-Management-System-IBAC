import { onBeforeUnmount, ref, watch } from 'vue'

/** Eases a numeric ref from its previous value to the new one (about 600 ms). */
export function useCountUp(source, duration = 600) {
  const shown = ref(0)
  let frame = 0
  const run = (to) => {
    cancelAnimationFrame(frame)
    const from = shown.value
    const target = Number(to) || 0
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || from === target) { shown.value = target; return }
    const start = performance.now()
    const tick = (now) => {
      const t = Math.min(1, (now - start) / duration)
      shown.value = from + (target - from) * (1 - Math.pow(1 - t, 3))
      if (t < 1) frame = requestAnimationFrame(tick)
    }
    frame = requestAnimationFrame(tick)
  }
  watch(source, run, { immediate: true })
  onBeforeUnmount(() => cancelAnimationFrame(frame))
  return shown
}
