<template>
  <div class="border-b border-neutral-800 pb-4 last:border-b-0">
    <div class="flex items-center justify-between">
      <label class="text-sm text-neutral-400">{{ label }}</label>
      <div class="flex items-center gap-2">
        <button
          v-if="isPassword"
          @click="toggleVisibility"
          type="button"
          class="text-neutral-400 hover:text-white transition-colors"
          :title="isVisible ? 'Esconder' : 'Mostrar'"
        >
          <Icon :icon="isVisible ? 'eye-off' : 'eye'" />
        </button>
        <button
          @click="copyToClipboard"
          type="button"
          class="text-neutral-400 hover:text-white transition-colors"
          :title="copied ? 'Copiado!' : 'Copiar'"
        >
          <Icon :icon="copied ? 'check' : 'copy'" />
        </button>
      </div>
    </div>
    <div class="mt-1 flex items-center">
      <input
        type="text"
        :value="isPassword && !isVisible ? '•'.repeat(Math.min(value?.length || 0, 20)) : value"
        readonly
        class="flex-1 px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white text-sm font-mono"
      />
    </div>
  </div>
</template>

<script setup>
import { defineProps, ref } from 'vue'
import Icon from './Icon.vue'

const props = defineProps({
  label: String,
  value: [String, Number],
  isPassword: {
    type: Boolean,
    default: false,
  },
})

const isVisible = ref(false)
const copied = ref(false)

const toggleVisibility = () => {
  isVisible.value = !isVisible.value
}

const copyToClipboard = async () => {
  if (props.value) {
    try {
      await navigator.clipboard.writeText(String(props.value))
      copied.value = true
      setTimeout(() => {
        copied.value = false
      }, 2000)
    } catch (err) {
      console.error('Falha ao copiar:', err)
    }
  }
}
</script>
