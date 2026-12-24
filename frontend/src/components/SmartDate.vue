<template>
  <div ref="root" class="smart-select smart-date" :class="{ 'is-open': open, 'is-disabled': disabled }">
    <button
      ref="trigger"
      class="smart-select-trigger smart-date-trigger"
      type="button"
      aria-haspopup="dialog"
      :aria-expanded="open"
      :aria-label="ariaLabel || undefined"
      :disabled="disabled"
      @click="toggle"
      @keydown.esc="close"
    >
      <span class="smart-select-value" :class="{ 'is-placeholder': !modelValue }">{{ display || placeholder }}</span>
      <CalendarDays :size="16" class="smart-date-icon" aria-hidden="true" />
    </button>
    <input class="smart-date-native" tabindex="-1" aria-hidden="true" :value="modelValue || ''" :required="required" @invalid.prevent="onInvalid">

    <div v-if="open" class="smart-date-pop" :class="{ 'is-up': openUp }" role="dialog" aria-label="Choose date" @click.prevent @keydown.esc="close">
      <div class="smart-date-head">
        <button type="button" class="smart-date-nav" aria-label="Previous" @click="shift(-1)"><ChevronLeft :size="16" /></button>
        <button type="button" class="smart-date-title" @click="view = view === 'days' ? 'months' : 'days'">
          {{ view === 'years' ? `${yearStart} – ${yearStart + 11}` : view === 'months' ? viewYear : `${MONTHS[viewMonth]} ${viewYear}` }}
          <ChevronDown :size="14" />
        </button>
        <button type="button" class="smart-date-nav" aria-label="Next" @click="shift(1)"><ChevronRight :size="16" /></button>
      </div>

      <div v-if="view === 'days'">
        <div class="smart-date-week"><span v-for="d in WEEK" :key="d">{{ d }}</span></div>
        <div class="smart-date-grid">
          <button
            v-for="cell in cells"
            :key="cell.iso"
            type="button"
            class="smart-date-day"
            :class="{ other: cell.other, today: cell.iso === todayIso, selected: cell.iso === modelValue, weekend: cell.weekend }"
            :disabled="cell.disabled"
            @click="pick(cell.iso)"
          >{{ cell.day }}</button>
        </div>
      </div>

      <div v-else-if="view === 'months'" class="smart-date-pick">
        <button v-for="(m, i) in MONTHS" :key="m" type="button" :class="{ selected: i === viewMonth }" @click="viewMonth = i; view = 'days'">{{ m.slice(0, 3) }}</button>
        <button type="button" class="smart-date-years-link" @click="yearStart = viewYear - 4; view = 'years'">Choose year</button>
      </div>

      <div v-else class="smart-date-pick">
        <button v-for="y in 12" :key="y" type="button" :class="{ selected: yearStart + y - 1 === viewYear }" @click="viewYear = yearStart + y - 1; view = 'months'">{{ yearStart + y - 1 }}</button>
      </div>

      <div class="smart-date-foot">
        <button type="button" class="smart-date-link" :disabled="todayDisabled" @click="pick(todayIso)">Today</button>
        <button v-if="!required" type="button" class="smart-date-link muted" :disabled="!modelValue" @click="pick('')">Clear</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { CalendarDays, ChevronDown, ChevronLeft, ChevronRight } from '@lucide/vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
  min: { type: String, default: undefined },
  max: { type: String, default: undefined },
  required: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
  placeholder: { type: String, default: 'Select date' },
  ariaLabel: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue'])

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
const WEEK = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']

const root = ref(null)
const trigger = ref(null)
const open = ref(false)
const openUp = ref(false)
const view = ref('days')
const viewYear = ref(new Date().getFullYear())
const viewMonth = ref(new Date().getMonth())
const yearStart = ref(viewYear.value - 4)

const pad = (n) => String(n).padStart(2, '0')
const toIso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`
const todayIso = (() => { const t = new Date(); return toIso(t.getFullYear(), t.getMonth(), t.getDate()) })()

const display = computed(() => {
  const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(props.modelValue || '')
  return m ? `${Number(m[3])} ${MONTHS[Number(m[2]) - 1].slice(0, 3)} ${m[1]}` : ''
})
const outOfRange = (iso) => Boolean((props.min && iso < props.min) || (props.max && iso > props.max))
const todayDisabled = computed(() => outOfRange(todayIso))

const cells = computed(() => {
  const first = new Date(viewYear.value, viewMonth.value, 1)
  const start = new Date(viewYear.value, viewMonth.value, 1 - first.getDay())
  return Array.from({ length: 42 }, (_, i) => {
    const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i)
    const iso = toIso(d.getFullYear(), d.getMonth(), d.getDate())
    return { iso, day: d.getDate(), other: d.getMonth() !== viewMonth.value, weekend: d.getDay() === 5, disabled: outOfRange(iso) }
  })
})

function syncView() {
  const m = /^(\d{4})-(\d{2})/.exec(props.modelValue || '')
  const now = new Date()
  viewYear.value = m ? Number(m[1]) : now.getFullYear()
  viewMonth.value = m ? Number(m[2]) - 1 : now.getMonth()
  view.value = 'days'
}

function shift(step) {
  if (view.value === 'years') { yearStart.value += step * 12; return }
  if (view.value === 'months') { viewYear.value += step; return }
  let m = viewMonth.value + step
  let y = viewYear.value
  if (m < 0) { m = 11; y -= 1 } else if (m > 11) { m = 0; y += 1 }
  viewMonth.value = m
  viewYear.value = y
}

async function toggle() {
  if (open.value) { close(); return }
  syncView()
  open.value = true
  await nextTick()
  const rect = trigger.value?.getBoundingClientRect()
  openUp.value = Boolean(rect) && window.innerHeight - rect.bottom < 380 && rect.top > 380
}

function close() {
  if (!open.value) return
  open.value = false
  trigger.value?.focus()
}

function pick(iso) {
  emit('update:modelValue', iso)
  open.value = false
}

function onInvalid() {
  trigger.value?.focus()
}

function onOutside(event) {
  if (open.value && root.value && !root.value.contains(event.target)) open.value = false
}

watch(() => props.modelValue, () => { if (!open.value) syncView() })
onMounted(() => document.addEventListener('mousedown', onOutside))
onBeforeUnmount(() => document.removeEventListener('mousedown', onOutside))
</script>

<style>
.smart-date-trigger { cursor: pointer; }
.smart-date-icon { flex: 0 0 auto; color: var(--green); }
.smart-date-native { position: absolute !important; bottom: 0; left: 50%; width: 1px !important; height: 1px !important; min-height: 1px !important; padding: 0 !important; border: 0 !important; opacity: 0 !important; pointer-events: none !important; }
.smart-date-pop { position: absolute; z-index: 120; top: calc(100% + 6px); left: 0; width: 292px; padding: 12px; border: 1px solid var(--line); border-radius: 14px; background: #fff; box-shadow: 0 18px 44px -12px rgba(15, 30, 60, .28); animation: smart-date-in .14s ease; }
.smart-date-pop.is-up { top: auto; bottom: calc(100% + 6px); }
@keyframes smart-date-in { from { opacity: 0; transform: translateY(-4px); } }
.smart-date-head { display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 8px; }
.smart-date-pop button { box-sizing: border-box; margin: 0; background-image: none !important; box-shadow: none !important; transform: none !important; font: inherit; cursor: pointer; }
.smart-date-pop .smart-date-nav, .smart-date-pop .smart-date-title { display: inline-flex !important; align-items: center; justify-content: center; height: 34px !important; min-height: 0 !important; border: 0 !important; border-radius: 8px !important; background: transparent !important; color: var(--ink-strong, #14213d) !important; }
.smart-date-pop .smart-date-nav { width: 34px; padding: 0 !important; color: var(--muted) !important; }
.smart-date-pop .smart-date-title { flex: 1; gap: 6px; padding: 0 10px !important; font-size: 1rem; font-weight: 800; }
.smart-date-pop .smart-date-nav:hover, .smart-date-pop .smart-date-title:hover { background: var(--green-pale) !important; color: var(--green) !important; }
.smart-date-week, .smart-date-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; text-align: center; }
.smart-date-week span { padding: 4px 0 6px; color: var(--muted); font-size: .875rem; font-weight: 700; }
.smart-date-pop .smart-date-day { display: grid !important; place-items: center; width: 100%; height: 36px !important; min-height: 0 !important; padding: 0 !important; border: 1px solid transparent !important; border-radius: 9px !important; background: transparent !important; color: var(--ink-strong, #14213d) !important; font-size: .875rem; font-weight: 600; }
.smart-date-pop .smart-date-day.other { color: #a6b0be !important; font-weight: 500; }
.smart-date-pop .smart-date-day.weekend:not(.selected):not(.other) { color: #d4416b !important; }
.smart-date-pop .smart-date-day:hover:not(:disabled):not(.selected) { background: var(--green-pale) !important; color: var(--green) !important; }
.smart-date-pop .smart-date-day.today:not(.selected) { border-color: var(--green) !important; color: var(--green) !important; font-weight: 800; }
.smart-date-pop .smart-date-day.selected { background: var(--green) !important; color: #fff !important; font-weight: 800; }
.smart-date-pop .smart-date-day:disabled { opacity: .35; cursor: not-allowed; }
.smart-date-pick { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
.smart-date-pop .smart-date-pick button { height: 42px !important; min-height: 0 !important; padding: 0 !important; border: 1px solid var(--line) !important; border-radius: 9px !important; background: #fff !important; color: var(--ink-strong, #14213d) !important; font-size: .875rem; font-weight: 700; }
.smart-date-pop .smart-date-pick button:hover { border-color: var(--green) !important; color: var(--green) !important; }
.smart-date-pop .smart-date-pick button.selected { border-color: var(--green) !important; background: var(--green) !important; color: #fff !important; }
.smart-date-pop .smart-date-pick .smart-date-years-link { grid-column: 1 / -1; border-style: dashed !important; color: var(--green) !important; }
.smart-date-foot { display: flex; justify-content: space-between; margin-top: 10px; padding-top: 8px; border-top: 1px solid var(--line); }
.smart-date-pop .smart-date-link { height: 32px !important; min-height: 0 !important; padding: 0 10px !important; border: 0 !important; border-radius: 8px !important; background: transparent !important; color: var(--green) !important; font-size: .875rem; font-weight: 800; }
.smart-date-pop .smart-date-link.muted { color: var(--muted) !important; }
.smart-date-pop .smart-date-link:hover:not(:disabled) { background: var(--green-pale) !important; }
.smart-date-pop .smart-date-link:disabled { opacity: .4; cursor: default; }
@media (prefers-reduced-motion: reduce) { .smart-date-pop { animation: none; } }
</style>
