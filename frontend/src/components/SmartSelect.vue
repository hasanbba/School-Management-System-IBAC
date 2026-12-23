<template>
  <div ref="root" class="smart-select" :class="[{ 'is-open': open, 'is-disabled': isDisabled }, attrs.class, compact && 'is-compact', small && 'is-small']" :style="attrs.style">
    <button
      ref="trigger"
      class="smart-select-trigger"
      type="button"
      :id="attrs.id"
      role="combobox"
      aria-haspopup="listbox"
      :aria-expanded="open"
      :aria-controls="listId"
      :aria-label="attrs['aria-label']"
      :aria-required="isRequired ? 'true' : undefined"
      :disabled="isDisabled"
      @click="toggleMenu"
      @keydown="onTriggerKeydown"
    >
      <span class="smart-select-value" :class="{ 'is-placeholder': !selectedOption }">{{ selectedOption?.label ?? emptyLabel ?? placeholder }}</span>
      <ChevronDown :size="16" class="smart-select-chevron" aria-hidden="true" />
    </button>

    <div v-if="open" :id="listId" class="smart-select-menu" role="listbox" :aria-label="attrs['aria-label'] || placeholder">
      <button
        v-if="emptyLabel !== null"
        :ref="el => setOptionRef(el, 0)"
        class="smart-select-option"
        :class="{ selected: isEmptyValue(modelValue) }"
        type="button"
        role="option"
        :aria-selected="isEmptyValue(modelValue)"
        @click="chooseEmpty"
        @keydown="onOptionKeydown($event, 0)"
      >{{ emptyLabel }}</button>
      <button
        v-for="(option, index) in options"
        :key="option.key ?? `${String(option.value)}-${index}`"
        :ref="el => setOptionRef(el, optionOffset + index)"
        class="smart-select-option"
        :class="{ selected: isSelected(option) }"
        type="button"
        role="option"
        :disabled="option.disabled"
        :aria-selected="isSelected(option)"
        @click="choose(option)"
        @keydown="onOptionKeydown($event, optionOffset + index)"
      >{{ option.label }}</button>
      <div v-if="!options.length && emptyLabel === null" class="smart-select-empty">No options available</div>
    </div>

    <select
      class="smart-select-native"
      :name="attrs.name"
      :value="modelValue ?? ''"
      :required="isRequired"
      :disabled="isDisabled"
      tabindex="-1"
      aria-hidden="true"
      @invalid.prevent="onInvalid"
    >
      <option v-if="emptyLabel !== null" :value="emptyValue">{{ emptyLabel }}</option>
      <option v-for="option in options" :key="option.key ?? option.value" :value="option.value" :disabled="option.disabled">{{ option.label }}</option>
    </select>
  </div>
</template>

<script setup>
import {computed, nextTick, onBeforeUnmount, onMounted, ref, useAttrs} from 'vue'
import {ChevronDown} from '@lucide/vue'

defineOptions({inheritAttrs: false})
const props = defineProps({
  modelValue: {type: [String, Number, Boolean], default: ''},
  options: {type: Array, default: () => []},
  valueKey: {type: String, default: 'value'},
  labelKey: {type: [String, Function], default: 'label'},
  placeholder: {type: String, default: 'Select'},
  emptyLabel: {type: String, default: null},
  emptyValue: {type: [String, Number], default: ''},
  stringValues: {type: Boolean, default: false},
  compact: {type: Boolean, default: false},
  small: {type: Boolean, default: false},
  required: {type: Boolean, default: false},
  disabled: {type: Boolean, default: false},
})
const emit = defineEmits(['update:modelValue', 'change'])
const attrs = useAttrs()
const root = ref(null), trigger = ref(null), open = ref(false), optionButtons = ref([]), activeIndex = ref(-1)
const listId = `smart-select-${Math.random().toString(36).slice(2, 10)}`
const isRequired = computed(() => props.required || attrs.required !== undefined)
const isDisabled = computed(() => props.disabled || (attrs.disabled !== undefined && attrs.disabled !== false))
const options = computed(() => props.options.map((item, index) => {
  const object = item !== null && typeof item === 'object'
  const rawValue = object ? item[props.valueKey] : item
  const value = props.stringValues ? String(rawValue ?? '') : rawValue
  const rawLabel = object
    ? (typeof props.labelKey === 'function' ? props.labelKey(item) : item[props.labelKey])
    : item
  return {key: object ? (item.id ?? item.key ?? index) : index, value, label: String(rawLabel ?? ''), disabled: Boolean(object && item.disabled)}
}))
const optionOffset = computed(() => props.emptyLabel === null ? 0 : 1)
const selectedOption = computed(() => options.value.find(option => sameValue(option.value, props.modelValue)) || null)

function sameValue(left, right) { return String(left ?? '') === String(right ?? '') }
function isEmptyValue(value) { return sameValue(value, props.emptyValue) }
function isSelected(option) { return sameValue(option.value, props.modelValue) }
function setOptionRef(element, index) { if (element) optionButtons.value[index] = element }
function focusOption(index) {
  const available = optionButtons.value.filter(button => button && !button.disabled)
  if (!available.length) return
  const target = Math.max(0, Math.min(index, optionButtons.value.length - 1))
  activeIndex.value = target
  nextTick(() => optionButtons.value[target]?.focus())
}
function openMenu(focusFirst = false) {
  if (isDisabled.value) return
  open.value = true
  if (focusFirst) focusOption(Math.max(0, optionOffset.value + options.value.findIndex(isSelected)))
}
function closeMenu(returnFocus = false) {
  open.value = false
  activeIndex.value = -1
  optionButtons.value = []
  if (returnFocus) nextTick(() => trigger.value?.focus())
}
function toggleMenu() { open.value ? closeMenu() : openMenu() }
function commit(value) {
  emit('update:modelValue', value)
  emit('change', {target: {value}})
  closeMenu(true)
}
function choose(option) { if (!option.disabled) commit(option.value) }
function chooseEmpty() { commit(props.emptyValue) }
function onTriggerKeydown(event) {
  if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
    event.preventDefault()
    if (!open.value) openMenu(true)
    else focusOption(event.key === 'ArrowUp' ? optionButtons.value.length - 1 : 0)
  }
}
function onOptionKeydown(event, index) {
  if (event.key === 'ArrowDown') { event.preventDefault(); focusOption(index + 1) }
  else if (event.key === 'ArrowUp') { event.preventDefault(); focusOption(index - 1) }
  else if (event.key === 'Home') { event.preventDefault(); focusOption(0) }
  else if (event.key === 'End') { event.preventDefault(); focusOption(optionButtons.value.length - 1) }
  else if (event.key === 'Enter' || event.key === ' ') {
    event.preventDefault()
    if (index < optionOffset.value) chooseEmpty()
    else choose(options.value[index - optionOffset.value])
  } else if (event.key === 'Escape') { event.preventDefault(); closeMenu(true) }
}
function onInvalid() {
  openMenu(true)
  nextTick(() => trigger.value?.focus())
}
function onOutside(event) { if (open.value && !root.value?.contains(event.target)) closeMenu() }
onMounted(() => document.addEventListener('pointerdown', onOutside))
onBeforeUnmount(() => document.removeEventListener('pointerdown', onOutside))
</script>

<style>
.smart-select { position: relative; display: block; width: 100%; min-width: 0; font-family: Inter, "Noto Sans Bengali", "Nirmala UI", "Segoe UI", Arial, sans-serif; }
.smart-select-trigger { display: flex; width: 100%; height: 43px; min-height: 43px; align-items: center; justify-content: space-between; gap: 10px; margin: 0; padding: 0 12px; border: 1px solid #dbe5e1 !important; border-radius: 11px; background: #fff !important; box-shadow: none !important; color: #263e3e !important; font: inherit; font-size: .84rem; font-weight: 500; text-align: left !important; cursor: pointer; transition: border-color .16s, box-shadow .16s, background .16s; }
.smart-select-trigger:hover:not(:disabled) { transform: none; border-color: #afcfc3 !important; background: #fbfdfc !important; box-shadow: none !important; color: #263e3e !important; }
.smart-select-trigger:focus-visible { outline: 0; border-color: #5b9f8c !important; box-shadow: 0 0 0 2px rgba(25,136,115,.1) !important; }
.smart-select.is-open .smart-select-trigger { border-color: #5b9f8c !important; }
.smart-select.is-disabled .smart-select-trigger, .smart-select-trigger:disabled { cursor: not-allowed; opacity: .58; }
.smart-select-value { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.smart-select-value.is-placeholder { color: #738683; }
.smart-select-chevron { flex: 0 0 auto; color: #718681; transition: transform .16s; }
.smart-select.is-open .smart-select-chevron { transform: rotate(180deg); }
.smart-select-menu { position: absolute; z-index: 100; top: calc(100% + 5px); right: 0; left: 0; display: grid; max-height: 250px; gap: 2px; overflow: auto; padding: 5px; border: 1px solid #d9e5e0; border-radius: 9px; background: #fff; box-shadow: 0 12px 30px rgba(30,59,51,.15); }
.smart-select-option { display: flex; width: 100%; min-height: 36px; align-items: center; justify-content: flex-start !important; margin: 0; padding: 7px 10px; border: 0 !important; border-radius: 5px; background: #fff !important; box-shadow: none !important; color: #29433e !important; font: inherit; font-size: .82rem; font-weight: 450; line-height: 1.4; text-align: left !important; cursor: pointer; }
.smart-select-option:hover, .smart-select-option:focus-visible { transform: none; outline: 0; background: var(--green-pale) !important; color: var(--green) !important; }
.smart-select-option.selected { background: var(--green-pale) !important; color: var(--green) !important; font-weight: 650; }
.smart-select-option:disabled { cursor: not-allowed; opacity: .5; }
.smart-select-empty { padding: 10px; color: #83928d; font-size: .8rem; }
.smart-select-native { position: absolute !important; width: 1px !important; height: 1px !important; min-height: 1px !important; overflow: hidden !important; clip-path: inset(50%) !important; white-space: nowrap !important; opacity: 0 !important; pointer-events: none !important; }
.smart-select.is-compact .smart-select-trigger { height: 41px; min-height: 41px; border-radius: 10px; font-size: .79rem; }
.smart-select.is-small .smart-select-trigger { height: 31px; min-height: 31px; padding: 4px 8px; border-radius: 8px; font-size: .75rem; }
</style>
