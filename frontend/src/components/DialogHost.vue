<template>
  <Teleport to="body">
    <Transition name="app-dialog">
      <div v-if="dialog" class="app-dialog-backdrop" @mousedown.self="cancel">
        <form ref="box" class="app-dialog" role="dialog" aria-modal="true" :aria-labelledby="'app-dialog-title'" tabindex="-1" @submit.prevent="submit" @keydown.esc.stop="cancel">
          <span class="app-dialog-icon" :class="{ danger: dialog.danger, alert: dialog.kind === 'alert' }">
            <Trash2 v-if="dialog.danger" :size="22" />
            <Info v-else-if="dialog.kind === 'alert'" :size="22" />
            <KeyRound v-else-if="dialog.kind === 'prompt' && dialog.type === 'password'" :size="22" />
            <Mail v-else-if="dialog.kind === 'prompt'" :size="22" />
            <HelpCircle v-else :size="22" />
          </span>
          <h2 id="app-dialog-title">{{ dialog.title }}</h2>
          <p v-if="dialog.message" class="app-dialog-message">{{ dialog.message }}</p>
          <label v-if="dialog.kind === 'prompt'" class="app-dialog-field">
            <span v-if="dialog.label">{{ dialog.label }}</span>
            <input ref="input" v-model="value" :type="dialog.type" :placeholder="dialog.placeholder" autocomplete="off">
            <small v-if="dialog.hint">{{ dialog.hint }}</small>
          </label>
          <div class="app-dialog-actions">
            <button v-if="dialog.kind !== 'alert'" type="button" class="app-dialog-cancel" @click="cancel">{{ dialog.cancelText }}</button>
            <button type="submit" class="app-dialog-ok" :class="{ danger: dialog.danger }" :disabled="dialog.kind === 'prompt' && !value.trim()">{{ dialog.confirmText }}</button>
          </div>
        </form>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { HelpCircle, Info, KeyRound, Mail, Trash2 } from '@lucide/vue'
import { closeDialog, dialogState } from '../services/dialog'

const dialog = computed(() => dialogState.current)
const value = ref('')
const input = ref(null)
const box = ref(null)
let previousFocus = null

watch(dialog, async (current) => {
  if (!current) {
    previousFocus?.focus?.()
    previousFocus = null
    return
  }
  previousFocus = document.activeElement
  value.value = ''
  await nextTick()
  if (current.kind === 'prompt') input.value?.focus()
  else box.value?.querySelector('.app-dialog-ok')?.focus()
})

function submit() {
  const current = dialog.value
  if (!current) return
  if (current.kind === 'prompt') {
    if (!value.value.trim()) return
    closeDialog(value.value)
  } else {
    closeDialog(current.kind === 'confirm' ? true : undefined)
  }
}

function cancel() {
  closeDialog(dialog.value?.cancelValue)
}
</script>

<style>
.app-dialog-backdrop { position: fixed; z-index: 400; inset: 0; display: grid; place-items: center; padding: 20px; background: rgba(15, 26, 46, .45); backdrop-filter: blur(3px); }
.app-dialog { display: grid; width: min(440px, 100%); gap: 10px; padding: 26px; border: 1px solid var(--line); border-radius: var(--card-radius, 16px); background: #fff; box-shadow: 0 28px 80px rgba(15, 26, 46, .3); outline: 0; font-family: var(--font-sans); }
.app-dialog-icon { display: grid; width: 46px; height: 46px; place-items: center; border-radius: 14px; background: var(--green-pale); color: var(--green); }
.app-dialog-icon.danger { background: #ffe9ec; color: #d4416b; }
.app-dialog-icon.alert { background: #fff2d6; color: #d98a00; }
.app-dialog h2 { margin: 6px 0 0; color: #000; font-size: 1.375rem; font-weight: 800; letter-spacing: -.01em; }
.app-dialog-message { margin: 0; color: var(--muted); font-size: 1rem; line-height: 1.5; white-space: pre-line; }
.app-dialog-field { display: grid; gap: 7px; margin-top: 6px; color: var(--ink-strong, #14213d); font-size: .875rem; font-weight: 700; }
.app-dialog-field input { width: 100%; min-height: 43px; }
.app-dialog-field small { color: var(--muted); font-size: .875rem; font-weight: 400; }
.app-dialog-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 12px; }
.app-dialog-actions button { min-width: 96px; height: 42px !important; border-radius: var(--ctl-radius, 8px) !important; font-size: .875rem; font-weight: 700; cursor: pointer; }
.app-dialog-actions .app-dialog-cancel { border: 1px solid var(--line) !important; background: #fff !important; color: var(--ink-strong, #14213d) !important; }
.app-dialog-actions .app-dialog-ok.danger { background: #c9302c !important; border-color: #c9302c !important; color: #fff !important; }
.app-dialog-actions .app-dialog-ok:disabled { opacity: .5; cursor: not-allowed; }
.app-dialog-enter-active, .app-dialog-leave-active { transition: opacity .16s ease; }
.app-dialog-enter-active .app-dialog { transition: transform .2s cubic-bezier(.2, .9, .3, 1.2); }
.app-dialog-enter-from, .app-dialog-leave-to { opacity: 0; }
.app-dialog-enter-from .app-dialog { transform: translateY(10px) scale(.96); }
@media (prefers-reduced-motion: reduce) { .app-dialog-enter-active, .app-dialog-leave-active, .app-dialog-enter-active .app-dialog { transition: none; } }
</style>
