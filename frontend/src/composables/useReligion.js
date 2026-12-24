import { computed, ref, watch } from 'vue'

export const RELIGIONS = ['Islam', 'Hinduism', 'Buddhism', 'Christianity', 'Other']
const LISTED = RELIGIONS.slice(0, -1)

export function useReligion(form) {
  const otherSelected = ref(false)

  const religionChoice = computed({
    get() {
      const current = form.value.religion || ''
      if (otherSelected.value || (current && !LISTED.includes(current))) return 'Other'
      return current
    },
    set(choice) {
      if (choice === 'Other') {
        otherSelected.value = true
        if (LISTED.includes(form.value.religion)) form.value.religion = ''
        return
      }
      otherSelected.value = false
      form.value.religion = choice || ''
    },
  })

  const otherReligion = computed({
    get: () => (religionChoice.value === 'Other' ? form.value.religion || '' : ''),
    set: (value) => { form.value.religion = value },
  })

  watch(() => form.value, () => { otherSelected.value = false })

  return { religions: RELIGIONS, religionChoice, otherReligion }
}
