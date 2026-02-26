<template>
  <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-11 gap-2 items-center">
    <!-- left: short name/description input -->
    <input v-model="local.name" @input="emitUpdate" placeholder="Descrição" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />

    <!-- longer description -->
    <input v-model="local.description" @input="emitUpdate" placeholder="Descrição longa" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />

    <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
      <input v-model.number="local.unit" type="number" min="1" step="1" inputmode="numeric"
        @input="local.unit = Math.max(1, Math.round(local.unit || 1)); emitUpdate()"
        @change="local.unit = Math.max(1, Math.round(local.unit || 1)); emitUpdate()"
        @keydown.up="$event.preventDefault(); local.unit = Math.max(1, (local.unit || 1) + 1); emitUpdate()"
        @keydown.down="$event.preventDefault(); local.unit = Math.max(1, (local.unit || 1) - 1); emitUpdate()"
        class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10" placeholder="Qtd" />
    </div>

    <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
      <input v-model="local.value" @input="formatValueInput" placeholder="0,00" class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10" />
    </div>

    <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-2">
      <MultiTaxSelect v-model="local.tax_id" :options="taxaListProp" placeholder="Sem Taxa" @update:modelValue="emitUpdate" />
    </div>

    <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-1 flex items-center justify-center h-10">
      <button @click.prevent="remove" class="w-full md:w-10 h-10 flex items-center justify-center bg-red-600 hover:bg-red-700 text-white rounded">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H3a1 1 0 100 2h1v9a2 2 0 002 2h6a2 2 0 002-2V6h1a1 1 0 100-2h-2V3a1 1 0 00-1-1H6zm2 4a1 1 0 012 0v7a1 1 0 11-2 0V6zm4 0a1 1 0 10-2 0v7a1 1 0 102 0V6z" clip-rule="evenodd" />
        </svg>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { reactive, watch } from 'vue'
import MultiTaxSelect from '@/components/ui/MultiTaxSelect.vue'

const props = defineProps({
  item: { type: Object, required: true },
  taxaList: { type: Array, required: false, default: () => [] }
})
const emits = defineEmits(['update','remove'])

// Função para converter valor americano para formato brasileiro
function convertToBrazilian(value: string | number): string {
  if (!value) return ''
  const numStr = String(value)
  // Se já está no formato brasileiro, retorna como está
  if (numStr.includes(',') && !numStr.includes('.')) return numStr
  // Converte de formato americano para brasileiro
  return numStr.replace('.', ',')
}

// Initialize local reactive copy and ensure tax_id is array
const local = reactive<any>({ 
  name: '',
  description: '',
  unit: 1,
  value: '0,00',
  tax_id: [],
  ...props.item
})

// Converte valor para formato brasileiro se necessário
if (local.value && typeof local.value === 'string') {
  local.value = convertToBrazilian(local.value)
}

// Ensure tax_id is always an array and handle legacy data
if (!Array.isArray(local.tax_id)) {
  const legacyTaxes = []
  if (local.tax_id) legacyTaxes.push(String(local.tax_id))
  if (local.tax2_id) legacyTaxes.push(String(local.tax2_id))
  if (local.tax) legacyTaxes.push(String(local.tax))
  if (local.tax2) legacyTaxes.push(String(local.tax2))
  if (local.taxes && Array.isArray(local.taxes)) legacyTaxes.push(...local.taxes.map((t: any) => String(t)))
  local.tax_id = legacyTaxes.filter(Boolean)
} else {
  // Ensure all elements in the array are strings
  local.tax_id = local.tax_id.map((t: any) => String(t)).filter(Boolean)
}

// Expose taxaList as a local ref for template
const taxaListProp = props.taxaList as Array<any>

// Force local.unit to always be an integer
watch(() => local.unit, (val) => {
  if (val != null && !Number.isInteger(val)) {
    local.unit = Math.round(val)
  }
}, { immediate: true })

watch(() => props.item, (v) => {
  // When parent updates item, sync local
  Object.assign(local, v)
  
  // Converte valor para formato brasileiro se necessário
  if (local.value && typeof local.value === 'string') {
    local.value = convertToBrazilian(local.value)
  }
  
  // Ensure tax_id is always an array
  if (!Array.isArray(local.tax_id)) {
    const legacyTaxes = []
    if (local.tax_id) legacyTaxes.push(String(local.tax_id))
    if (local.tax2_id) legacyTaxes.push(String(local.tax2_id))
    if (local.tax) legacyTaxes.push(String(local.tax))
    if (local.tax2) legacyTaxes.push(String(local.tax2))
    if (local.taxes && Array.isArray(local.taxes)) legacyTaxes.push(...local.taxes.map((t: any) => String(t)))
    local.tax_id = legacyTaxes.filter(Boolean)
  } else {
    // Ensure all elements in the array are strings
    local.tax_id = local.tax_id.map((t: any) => String(t)).filter(Boolean)
  }
})

function emitUpdate() {
  // Garante que unit seja número válido
  local.unit = Number(local.unit) || 1
  
  // Garante que tax_id seja um array
  if (!Array.isArray(local.tax_id)) {
    local.tax_id = local.tax_id ? [local.tax_id] : []
  }
  
  // Emite o item com a nova estrutura, mas mantém o formato brasileiro na interface
  const out: any = { ...local }
  
  // Converte value para formato americano apenas para envio ao backend
  if (typeof local.value === 'string') {
    out.value = local.value.replace('.', '').replace(',', '.')
  }
  
  // Mantém compatibilidade com campos legacy para o backend processar
  out.tax = Array.isArray(local.tax_id) && local.tax_id.length ? local.tax_id[0] : null
  out.tax2 = Array.isArray(local.tax_id) && local.tax_id.length > 1 ? local.tax_id[1] : null
  out.taxes = local.tax_id // Suporte adicional
  
  emits('update', out)
}

function remove() {
  emits('remove')
}

// Função para formatar o input do valor mantendo o formato brasileiro
function formatValueInput(event: Event) {
  const target = event.target as HTMLInputElement
  let value = target.value
  
  // Remove caracteres não numéricos exceto vírgula
  value = value.replace(/[^\d,]/g, '')
  
  // Garante apenas uma vírgula
  const parts = value.split(',')
  if (parts.length > 2) {
    value = parts[0] + ',' + parts.slice(1).join('')
  }
  
  // Atualiza o valor local mantendo formato brasileiro
  local.value = value
  target.value = value
  
  emitUpdate()
}
</script>
