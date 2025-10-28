import type { DirectiveBinding } from 'vue'

type ClickOutsideEl = HTMLElement & { __clickOutsideHandler__?: (e: Event) => void }

const clickOutside = {
  beforeMount(el: ClickOutsideEl, binding: DirectiveBinding<(e: Event) => void>) {
    const handler = (e: Event) => {
      const target = e.target as Node | null
      if (!target) return
      // If click is outside the bound element, invoke provided handler
      if (el !== target && !el.contains(target)) {
        if (typeof binding.value === 'function') {
          binding.value(e)
        }
      }
    }
    el.__clickOutsideHandler__ = handler
    // Use capture to ensure it runs even if event stops inside components
    document.addEventListener('mousedown', handler, true)
    document.addEventListener('touchstart', handler, true)
  },
  unmounted(el: ClickOutsideEl) {
    if (el.__clickOutsideHandler__) {
      document.removeEventListener('mousedown', el.__clickOutsideHandler__, true)
      document.removeEventListener('touchstart', el.__clickOutsideHandler__, true)
      delete el.__clickOutsideHandler__
    }
  },
}

export default clickOutside
