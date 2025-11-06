<template>
  <div class="relative" ref="root">
    <button type="button" @click="toggle" :class="['w-full text-left px-2 py-2 rounded bg-neutral-900 text-neutral-100 flex items-center justify-between h-10', open ? 'border-blue-600' : 'border-neutral-700']" style="border-width:1px">
      <div class="truncate">{{ buttonLabel }}</div>
      <svg class="ml-2 h-4 w-4 text-neutral-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.293l3.71-4.06a.75.75 0 111.1 1.02l-4.25 4.656a.75.75 0 01-1.06 0L5.21 8.29a.75.75 0 01.02-1.08z" clip-rule="evenodd"/></svg>
    </button>

    <div v-if="open" class="absolute z-50 mt-1 w-full bg-neutral-900 border border-neutral-700 rounded shadow max-h-56 overflow-auto">
      <ul class="p-1">
        <li v-for="(opt, idx) in options" :key="idx" class="px-2 py-1 hover:bg-neutral-800 rounded">
          <button type="button" @click="toggleOption(optValue(opt))" class="w-full text-left flex items-start gap-3">
            <span class="flex-shrink-0 mt-0.5">
              <svg v-if="isSelected(optValue(opt))" class="h-4 w-4 text-blue-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 00-1.414-1.414L8 11.172 4.707 7.879a1 1 0 10-1.414 1.414l4 4a1 1 0 001.414 0l8-8z" clip-rule="evenodd"/></svg>
              <svg v-else class="h-4 w-4 text-neutral-500" viewBox="0 0 20 20" fill="none" stroke="currentColor"><rect x="1" y="1" width="18" height="18" rx="2" stroke-width="1.5"/></svg>
            </span>
            <div class="flex-1">
              <div class="text-sm font-medium text-neutral-100">{{ displayLabel(opt) }}</div>
              <div class="text-xs text-neutral-400">{{ displaySubtext(opt) }}</div>
            </div>
          </button>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'

const props = defineProps<{
  modelValue: Array<string> | undefined,
  options: Array<any>,
  placeholder?: string,
}>()
const emit = defineEmits(['update:modelValue'])

const open = ref(false)
const root = ref<HTMLElement | null>(null)

function optValue(o: any) {
  // Use id as the unique identifier instead of value to avoid conflicts
  // when multiple taxes have the same rate/amount
  if (o.id != null) return String(o.id)
  if (o.value != null) return String(o.value)
  return String(o)
}

function isSelected(val: string) {
  return Array.isArray(props.modelValue) && props.modelValue.indexOf(val) !== -1
}

function toggleOption(val: string) {
  const cur = Array.isArray(props.modelValue) ? [...props.modelValue] : []
  const idx = cur.indexOf(val)
  if (idx === -1) cur.push(val)
  else cur.splice(idx, 1)
  emit('update:modelValue', cur)
}

function toggle() { open.value = !open.value }

function closeIfOutside(e: MouseEvent) {
  if (!root.value) return
  if (!(e.target instanceof Node)) return
  if (!root.value.contains(e.target)) open.value = false
}

onMounted(() => document.addEventListener('click', closeIfOutside))
onUnmounted(() => document.removeEventListener('click', closeIfOutside))

const buttonLabel = computed(() => {
  if (!props.modelValue || !props.modelValue.length) return props.placeholder || 'Sem Taxa'
  if (!props.options || !Array.isArray(props.options)) return props.placeholder || 'Sem Taxa'
  
  // show percent or currency label list by finding options by id (not value)
  try {
    const labels = props.modelValue.map(v => {
      // First try to find by ID, then by value
      const o = props.options.find(x => String(x.id) === String(v)) || 
                props.options.find(x => String(x.value) === String(v))
      if (o) return displayLabel(o)
      // If not found, try to format the raw value as percentage
      if (!isNaN(Number(v))) {
        return `${String(v).replace('.', ',')}%`
      }
      return String(v)
    })
    return labels.join(', ')
  } catch (e) { 
    console.warn('Error in buttonLabel computed:', e)
    return props.placeholder || 'Sem Taxa' 
  }
})

function displayLabel(o: any) {
  // Based on Taxa model structure: id, title, type, value
  if (o.type === 'percent' && o.value != null) {
    return `${String(o.value).replace('.', ',')}% ${o.title || ''}`
  }
  if (o.type === 'fixed' && o.value != null) {
    return `R$ ${formatCurrency(o.value)} ${o.title || ''}`
  }

  // Legacy support - check for older data structures
  if (o.data && o.data.taxrate != null) return `${String(o.data.taxrate).replace('.', ',')}% ${o.title || ''}`
  if (o.data && o.data.taxamount != null) return `R$ ${formatCurrency(o.data.taxamount)} ${o.title || ''}`
  if (o.amount != null) return `R$ ${formatCurrency(o.amount)} ${o.title || ''}`
  if (o.fixed === true) {
    // fixed amount may be provided in value or amount
    if (o.value != null) return `R$ ${formatCurrency(o.value)} ${o.title || ''}`
    return o.title || String(o)
  }

  // handle common server formats: value may contain R$ or % as string
  if (o.value && typeof o.value === 'string') {
    const v = o.value.trim()
    if (v.indexOf('R$') !== -1) {
      // extract numeric part
      const num = v.replace('R$', '').replace('.', '').replace(',', '.')
      return `R$ ${formatCurrency(num)} ${o.title || ''}`
    }
    if (v.indexOf('%') !== -1) {
      const num = v.replace('%', '').replace(',', '.')
      return `${String(num).replace('.', ',')}% ${o.title || ''}`
    }
  }

  // fallback: if value is a string with a pipe like 'slug|0.49' keep previous behavior
  if (o.value && typeof o.value === 'string' && o.value.indexOf('|') !== -1) {
    return `${o.value.split('|').pop()?.replace('.', ',')}% ${o.title || ''}`
  }

  // if value is numeric, treat as percent by default
  if (o.value != null && !isNaN(Number(o.value))) return `${String(o.value).replace('.', ',')}% ${o.title || ''}`

  // last resort: use title or toString
  return o.title || String(o)
}

function displaySubtext(o: any) {
  if (o.data && o.data.taxname) return o.data.taxname
  if (o.title) return o.title
  return ''
}

function formatCurrency(v: any) {
  const n = Number(String(v).replace(',', '.'))
  if (isNaN(n)) return String(v)
  // format with 2 decimals and comma as decimal separator
  return n.toFixed(2).replace('.', ',')
}
</script>

<style scoped>
/* tiny adjustments to visually match bootstrap-select like layout */
.check-mark { margin-right: 6px }
</style>
