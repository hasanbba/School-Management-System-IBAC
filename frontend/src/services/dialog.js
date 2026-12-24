import { reactive } from 'vue'

export const dialogState = reactive({ current: null })

function open(config) {
  return new Promise((resolve) => {
    dialogState.current = { ...config, resolve }
  })
}

export function closeDialog(result) {
  const current = dialogState.current
  dialogState.current = null
  current?.resolve(result)
}

/** @returns {Promise<boolean>} */
export function confirmDialog({ title = 'Are you sure?', message = '', confirmText = 'Confirm', cancelText = 'Cancel', danger = false } = {}) {
  return open({ kind: 'confirm', title, message, confirmText, cancelText, danger, cancelValue: false })
}

/** @returns {Promise<string|null>} the typed value, or null when cancelled */
export function promptDialog({ title = '', message = '', label = '', type = 'text', placeholder = '', confirmText = 'Continue', cancelText = 'Cancel', hint = '' } = {}) {
  return open({ kind: 'prompt', title, message, label, type, placeholder, confirmText, cancelText, hint, cancelValue: null })
}

/** @returns {Promise<void>} */
export function alertDialog({ title = 'Notice', message = '', confirmText = 'OK' } = {}) {
  return open({ kind: 'alert', title, message, confirmText, cancelValue: undefined })
}

/** Fire-and-forget notice that replaces window.alert. */
export function notify(message, title = 'Notice') {
  return alertDialog({ title, message: String(message) })
}
