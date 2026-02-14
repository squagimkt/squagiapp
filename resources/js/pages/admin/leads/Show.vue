<template>
  <AppLayout>
    <Head :title="`Lead — ${lead.first_name} ${lead.last_name}`" />

    <LeadLayout :lead="lead" :invoices="invoices" current="show" @delete="deleteLead">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Dados do Lead</h1>
          <div v-if="lead.converted" class="px-4 py-2 bg-green-900/30 border border-green-500 text-green-400 rounded text-xs sm:text-sm font-medium">
            ✓ Lead convertido
          </div>
        </div>

        <!-- Duplicate Conflicts Alert -->
        <div v-if="Object.keys(duplicateConflicts).length > 0" class="mb-4 p-4 bg-red-950 border border-red-700 rounded">
          <h3 class="text-red-400 font-semibold mb-2">⚠️ Conflito de Dados Duplicados</h3>
          <div v-if="duplicateConflicts.email" class="mb-2 text-sm text-red-300">
            <strong>E-mail:</strong> Este e-mail já está registrado em
            <span v-if="duplicateConflicts.email.type === 'user'">usuários</span>
            <span v-else-if="duplicateConflicts.email.type === 'company'">empresas</span>
            <span v-else>leads</span>
            -
            <a v-if="duplicateConflicts.email.type === 'user'" :href="duplicateConflicts.email.url" target="_blank" class="text-blue-400 underline">
              {{ duplicateConflicts.email.name }}
            </a>
            <a v-else-if="duplicateConflicts.email.type === 'company'" :href="duplicateConflicts.email.url" target="_blank" class="text-blue-400 underline">
              {{ duplicateConflicts.email.name }}
            </a>
            <a v-else :href="duplicateConflicts.email.url" target="_blank" class="text-blue-400 underline">
              {{ duplicateConflicts.email.name }}
            </a>
          </div>
          <div v-if="duplicateConflicts.phone" class="text-sm text-red-300">
            <strong>Telefone:</strong> Este telefone já está registrado em
            <span v-if="duplicateConflicts.phone.type === 'user'">usuários</span>
            <span v-else-if="duplicateConflicts.phone.type === 'company'">empresas</span>
            <span v-else>leads</span>
            -
            <a v-if="duplicateConflicts.phone.type === 'user'" :href="duplicateConflicts.phone.url" target="_blank" class="text-blue-400 underline">
              {{ duplicateConflicts.phone.name }}
            </a>
            <a v-else-if="duplicateConflicts.phone.type === 'company'" :href="duplicateConflicts.phone.url" target="_blank" class="text-blue-400 underline">
              {{ duplicateConflicts.phone.name }}
            </a>
            <a v-else :href="duplicateConflicts.phone.url" target="_blank" class="text-blue-400 underline">
              {{ duplicateConflicts.phone.name }}
            </a>
          </div>
        </div>

        <form @submit.prevent="saveLead" class="bg-neutral-900 p-4 rounded space-y-4">
          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Primeiro Nome</span>
              <input 
                v-model="form.first_name" 
                @input="formatName('first_name', $event)"
                type="text" 
                :disabled="lead.converted"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
                required
              />
              <span v-if="errors?.first_name" class="text-red-500 text-xs mt-1">{{ errors.first_name[0] }}</span>
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Sobrenome</span>
              <input 
                v-model="form.last_name" 
                @input="formatName('last_name', $event)"
                type="text" 
                :disabled="lead.converted"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
              />
              <span v-if="errors?.last_name" class="text-red-500 text-xs mt-1">{{ errors.last_name[0] }}</span>
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">E-mail</span>
              <input 
                v-model="form.email" 
                type="email" 
                :disabled="lead.converted"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
              />
              <span v-if="errors?.email" class="text-red-500 text-xs mt-1">{{ errors.email[0] }}</span>
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Telefone</span>
              <input 
                v-model="form.phone" 
                type="tel" 
                :disabled="lead.converted"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
              />
              <span v-if="errors?.phone" class="text-red-500 text-xs mt-1">{{ errors.phone[0] }}</span>
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Etapa</span>
              <select v-model="form.stage_id" :disabled="lead.converted" class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed">
                <option value="">Selecione uma etapa</option>
                <option v-for="stage in stages" :key="stage.id" :value="stage.id">
                  {{ stage.name }}
                </option>
              </select>
              <span v-if="errors?.stage_id" class="text-red-500 text-xs mt-1">{{ errors.stage_id[0] }}</span>
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Fonte</span>
              <select 
                :value="form.source_id" 
                @input="form.source_id = $event.target.value ? Number($event.target.value) : null"
                :disabled="lead.converted"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <option :value="null">Selecione uma fonte</option>
                <option v-for="source in (props.sources || [])" :key="source.id" :value="source.id">
                  {{ source.name }}
                </option>
              </select>
              <span v-if="errors?.source_id" class="text-red-500 text-xs mt-1">{{ errors.source_id[0] }}</span>
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Valor</span>
              <input 
                v-model="form.lead_cost" 
                type="text" 
                inputmode="decimal" 
                placeholder="Custo de aquisição do lead"
                :disabled="lead.converted"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
              />
              <span v-if="errors?.lead_cost" class="text-red-500 text-xs mt-1">{{ errors.lead_cost[0] }}</span>
            </label>
          </div>

          <div v-if="lead.created_at" class="text-neutral-400 text-xs pt-2">
            Criado: {{ formatDate(lead.created_at) }}
          </div>

          <div v-if="!lead.converted" class="flex gap-2 pt-4">
            <button 
              type="submit"
              class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition"
            >
              Salvar
            </button>
          </div>
        </form>

        <!-- Delete Confirmation Dialog -->
        <div v-if="showDeleteConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
          <div class="bg-neutral-800 border border-neutral-700 rounded p-6 w-full max-w-sm">
            <h3 class="text-lg font-semibold text-white mb-4">Confirmar Exclusão</h3>
            <p v-if="!lead.converted" class="text-neutral-300 mb-6">Tem certeza que deseja deletar este lead? Esta ação não pode ser desfeita.</p>
            <p v-else class="text-neutral-300 mb-6">Este lead foi convertido em cliente e não pode ser deletado.</p>
            <div class="flex gap-2 justify-end">
              <button @click="showDeleteConfirm = false" class="px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600">
                Fechar
              </button>
              <button v-if="!lead.converted" @click="confirmDelete" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                Deletar
              </button>
            </div>
          </div>
        </div>
      </section>
    </LeadLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { defineAsyncComponent, ref, watch, onMounted, computed } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const page = usePage()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const LeadLayout = defineAsyncComponent(() => import('@/components/LeadLayout.vue'))

const props = defineProps<{
  lead: any
  stages: any[]
  sources?: any[]
  invoices?: any[]
}>()

const form = ref({
  first_name: props.lead?.first_name || '',
  last_name: props.lead?.last_name || '',
  email: props.lead?.email || '',
  phone: props.lead?.phone || '',
  stage_id: props.lead?.stage_id || null,
  source_id: props.lead?.source_id ? Number(props.lead.source_id) : null,
  lead_cost: props.lead?.lead_cost ? formatDecimalToBrazilian(props.lead.lead_cost) : null
})

// Watch for prop changes to sync form
watch(() => props.lead, (newLead) => {
  if (newLead) {
    const sourceId = newLead.source_id ? Number(newLead.source_id) : null
    console.log('Lead updated:', { leadId: newLead.id, source_id: newLead.source_id, parsedSourceId: sourceId })
    form.value = {
      first_name: newLead.first_name || '',
      last_name: newLead.last_name || '',
      email: newLead.email || '',
      phone: newLead.phone || '',
      stage_id: newLead.stage_id || null,
      source_id: sourceId,
      lead_cost: newLead.lead_cost ? formatDecimalToBrazilian(newLead.lead_cost) : null
    }
  }
}, { deep: true })

// Log initial form state
console.log('Initial form state:', form.value)
console.log('Initial lead props:', props.lead)
console.log('Available sources:', props.sources)

onMounted(() => {
  console.log('Component mounted!')
  console.log('Form value:', form.value)
  console.log('Lead source_id:', props.lead?.source_id)
  console.log('Sources array:', props.sources)
})

const showDeleteConfirm = ref(false)

const errors = computed(() => page.props.errors || {})
const duplicateConflicts = ref<any>({})
const processingValidation = ref(false)

async function checkForDuplicates(): Promise<boolean> {
  // Only check if we have email or phone
  if (!form.value.email && !form.value.phone) {
    return true
  }

  duplicateConflicts.value = {}
  processingValidation.value = true

  try {
    const response = await fetch(`/admin/leads/check-duplicates`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      body: JSON.stringify({
        email: form.value.email || null,
        phone: form.value.phone || null,
        lead_id: props.lead.id
      })
    })

    const data = await response.json()
    
    if (data.conflicts && Object.keys(data.conflicts).length > 0) {
      duplicateConflicts.value = data.conflicts
      return false
    }

    duplicateConflicts.value = {}
    return true
  } catch (error) {
    console.error('Erro ao verificar duplicatas:', error)
    toast.error('Erro ao verificar dados duplicados')
    return false
  } finally {
    processingValidation.value = false
  }
}

function formatName(field: 'first_name' | 'last_name', event: Event) {
  const input = event.target as HTMLInputElement
  // Remove espaços (não permite espaços)
  let value = input.value.replace(/\s+/g, '')
  // Primeira letra maiúscula, resto minúsculo
  value = value.charAt(0).toUpperCase() + value.slice(1).toLowerCase()
  form.value[field] = value
  input.value = value
}

function formatCurrencyToDecimal(value: any): string {
  if (!value && value !== 0) return ''
  const strValue = String(value)
  // Remove espaços
  let cleanValue = strValue.trim()
  // Se a string contém .e , vamos assumir que é 1.234,56 (brasileiro)
  if (cleanValue.includes('.') && cleanValue.includes(',')) {
    cleanValue = cleanValue.replace(/\./g, '').replace(',', '.')
  } else if (cleanValue.includes(',')) {
    // Se tem apenas vírgula, substitui por ponto
    cleanValue = cleanValue.replace(',', '.')
  }
  // Converte para número e valida
  const num = parseFloat(cleanValue)
  return isNaN(num) ? '' : num.toString()
}

function formatDecimalToBrazilian(value: any): string {
  if (!value && value !== 0) return ''
  const strValue = String(value)
  const num = parseFloat(strValue)
  if (isNaN(num)) return ''
  // Converte de 15.00 para 15,00
  return num.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

function formatDate(date: string): string {
  const created = new Date(date)
  const now = new Date()
  const diffMs = now.getTime() - created.getTime()
  const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24))
  
  if (diffDays === 0) return 'Hoje'
  if (diffDays === 1) return 'Ontem'
  if (diffDays < 7) return `${diffDays} dias atrás`
  if (diffDays < 30) return `${Math.floor(diffDays / 7)} semanas atrás`
  if (diffDays < 365) return `${Math.floor(diffDays / 30)} meses atrás`
  return `${Math.floor(diffDays / 365)} anos atrás`
}

async function saveLead() {
  // First check for duplicates
  const isValid = await checkForDuplicates()
  
  if (!isValid) {
    toast.error('Email ou telefone já estão em uso')
    return
  }

  // Prepare payload with formatted values
  const payload = {
    ...form.value,
    lead_cost: form.value.lead_cost ? formatCurrencyToDecimal(form.value.lead_cost) : null
  }

  router.patch(`/admin/leads/${props.lead.id}`, payload, {
    onSuccess: () => {
      duplicateConflicts.value = {}
      toast.success('Lead atualizado com sucesso!')
      // Reload the current page
      router.visit(`/admin/leads/${props.lead.id}/show`)
    },
    onError: () => {
      toast.error('Erro ao atualizar lead')
    }
  })
}

function deleteLead() {
  showDeleteConfirm.value = true
}

function confirmDelete() {
  router.delete(`/admin/leads/${props.lead.id}`, {
    onSuccess: () => {
      toast.success('Lead deletado com sucesso!')
      router.visit('/admin/leads/kanban')
    },
    onError: () => {
      toast.error('Erro ao deletar lead')
      showDeleteConfirm.value = false
    }
  })
}
</script>
