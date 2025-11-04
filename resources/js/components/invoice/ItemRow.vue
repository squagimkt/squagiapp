<template>
  <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-start">
    <!-- left: short name/description textarea -->
    <textarea v-model="local.name" @input="emitUpdate" placeholder="Descrição" class="col-span-1 md:col-span-4 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 md:h-20 h-28"></textarea>

    <!-- longer description -->
  <textarea v-model="local.description" @input="emitUpdate" placeholder="Descrição longa" class="col-span-1 md:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 md:h-20 h-28"></textarea>

    <div class="col-span-1 md:col-span-1">
      <input v-model.number="local.qty" @input="emitUpdate" type="number" min="0" step="1" class="w-full px-2 py-1 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-center" />
      <div class="text-xs text-neutral-400 text-center mt-1">Unidade</div>
    </div>

    <div class="col-span-1 md:col-span-1">
      <input v-model="local.unit_value" @input="emitUpdate" placeholder="0,00" class="w-full px-2 py-1 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-right" />
    </div>

    <div class="col-span-1 md:col-span-2">
      <MultiTaxSelect v-model="local.taxes" :options="taxaListProp" placeholder="Sem Taxa" />
    </div>

    <div class="col-span-1 md:col-span-1 flex items-center justify-end">
      <button @click.prevent="remove" class="w-full md:w-10 h-10 flex items-center justify-center bg-red-600 hover:bg-red-700 text-white rounded">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H3a1 1 0 100 2h1v9a2 2 0 002 2h6a2 2 0 002-2V6h1a1 1 0 100-2h-2V3a1 1 0 00-1-1H6zm2 4a1 1 0 012 0v7a1 1 0 11-2 0V6zm4 0a1 1 0 10-2 0v7a1 1 0 102 0V6z" clip-rule="evenodd" />
        </svg>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { reactive, watch, computed } from 'vue'
import MultiTaxSelect from '@/components/ui/MultiTaxSelect.vue'
const props = defineProps({
  item: { type: Object, required: true },
  taxaList: { type: Array, required: false, default: () => [] }
})
const emits = defineEmits(['update','remove'])

// initialize local reactive copy and ensure taxes array exists
const local = reactive<any>({ ...props.item, taxes: Array.isArray((props.item as any).taxes) ? (props.item as any).taxes.slice() : [
  (props.item as any).tax || null,
  (props.item as any).tax2 || null
].filter(Boolean) })

// expose taxaList as a local ref for template
const taxaListProp = props.taxaList as Array<any>

const selectedTaxesLabel = computed(() => {
  try {
    if (!local.taxes || !local.taxes.length) return ''
    return (local.taxes as string[]).map(v => {
      const t = taxaListProp.find(x => String(x.value) === String(v) || String(x.id) === String(v))
      if (t) return `${String(t.value).replace('.', ',')}% ${t.title}`
      return `${String(v).replace('.', ',')}%`
    }).join(', ')
  } catch (e) { return '' }
})

watch(() => props.item, (v) => {
  // when parent updates item, sync local and ensure taxes array present
  Object.assign(local, v)
  const t = (v as any)
  if (Array.isArray(t.taxes)) {
    local.taxes = t.taxes.slice()
  } else {
    local.taxes = [(t.tax || null), (t.tax2 || null)].filter(Boolean)
  }
})

// ensure changes to taxes (from the MultiTaxSelect v-model) are emitted to parent
watch(() => local.taxes, () => {
  emitUpdate()
}, { deep: true })

function emitUpdate() {
  // when emitting, keep backward compatibility: map taxes[0] -> tax, taxes[1] -> tax2
  const out: any = { ...local }
  out.tax = Array.isArray(local.taxes) && local.taxes.length ? local.taxes[0] : null
  out.tax2 = Array.isArray(local.taxes) && local.taxes.length > 1 ? local.taxes[1] : null
  emits('update', out)
}

function remove() {
  emits('remove')
}
</script>
