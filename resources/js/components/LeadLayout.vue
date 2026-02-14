<template>
  <div class="max-w-screen-2xl mx-auto">
    <!-- Two-column layout -->
    <div class="flex items-start gap-6">
      <!-- Left column -->
      <aside class="hidden md:flex flex-col w-64 self-start flex-shrink-0">
        <!-- Lead name OUTSIDE the menu background -->
        <h2 class="text-lg font-semibold text-white truncate mb-6 px-2.5 pt-1">
          {{ lead.first_name }} {{ lead.last_name }}
        </h2>

        <!-- Menu with background -->
        <div class="bg-[#121212] border-r border-neutral-800/50 p-3 rounded-sm">
          <nav class="flex flex-col space-y-0.5">
            <Link
              :href="`/admin/leads/${lead.id}/show`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'show'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Dados
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/company`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'company'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Empresa
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/notes`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'notes'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Notas
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/reminders`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'reminders'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Lembretes
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/estimates`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'estimates'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Orçamentos
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/invoices`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'invoices'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Faturas
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/historical`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'historical'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Histórico
            </Link>
            <button
              v-if="!lead.converted"
              @click="handleDelete"
              class="px-2.5 py-2 rounded text-sm text-left transition-colors text-red-400 hover:bg-red-900/30 w-full"
            >
              Deletar
            </button>
          </nav>
        </div>

        <!-- Client Info Card (only for converted leads) -->
        <div v-if="lead.converted" class="bg-[#121212] border-r border-neutral-800/50 p-3 rounded-sm mt-3">
          <div class="space-y-2.5">
            <div class="border-b border-neutral-800/50 pb-2">
              <p class="text-xs text-neutral-500 uppercase tracking-wide">Custo do lead</p>
              <p class="text-sm text-white font-medium">{{ formatCurrency(lead.lead_cost) }}</p>
            </div>
            <div class="border-b border-neutral-800/50 pb-2">
              <p class="text-xs text-neutral-500 uppercase tracking-wide">Venda</p>
              <p class="text-sm text-white font-medium">{{ formatCurrency(totalPaidInvoices) }}</p>
            </div>
            <div class="border-b border-neutral-800/50 pb-2">
              <p class="text-xs text-neutral-500 uppercase tracking-wide">Criado em</p>
              <p class="text-sm text-white font-medium">{{ formatDate(lead.created_at) }}</p>
            </div>
            <div>
              <p class="text-xs text-neutral-500 uppercase tracking-wide">Cliente desde</p>
              <p class="text-sm text-white font-medium">{{ formatDate(lead.updated_at) }}</p>
            </div>
          </div>
        </div>
      </aside>

      <!-- Main content column -->
      <div class="flex-1">
        <!-- Mobile header (only visible on small screens) -->
        <div class="px-2 sm:px-4 md:hidden mb-4 overflow-x-hidden w-full">
          <h2 class="text-base sm:text-lg font-semibold text-white truncate mb-2">
            {{ lead.first_name }} {{ lead.last_name }}
          </h2>

          <nav class="flex flex-col space-y-1 w-full bg-[#121212] border-b border-neutral-800/50 p-2 sm:p-3 rounded-sm">
            <Link
              :href="`/admin/leads/${lead.id}/show`"
              :class="[
                'px-2 sm:px-3 py-1.5 rounded text-xs sm:text-sm transition-colors w-full',
                current === 'show'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white hover:bg-neutral-800'
              ]"
            >
              Dados
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/company`"
              :class="[
                'px-2 sm:px-3 py-1.5 rounded text-xs sm:text-sm transition-colors w-full',
                current === 'company'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white hover:bg-neutral-800'
              ]"
            >
              Empresa
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/notes`"
              :class="[
                'px-2 sm:px-3 py-1.5 rounded text-xs sm:text-sm transition-colors w-full',
                current === 'notes'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white hover:bg-neutral-800'
              ]"
            >
              Notas
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/reminders`"
              :class="[
                'px-2 sm:px-3 py-1.5 rounded text-xs sm:text-sm transition-colors w-full',
                current === 'reminders'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white hover:bg-neutral-800'
              ]"
            >
              Lembretes
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/estimates`"
              :class="[
                'px-2 sm:px-3 py-1.5 rounded text-xs sm:text-sm transition-colors w-full',
                current === 'estimates'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white hover:bg-neutral-800'
              ]"
            >
              Orçamentos
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/invoices`"
              :class="[
                'px-2 sm:px-3 py-1.5 rounded text-xs sm:text-sm transition-colors w-full',
                current === 'invoices'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white hover:bg-neutral-800'
              ]"
            >
              Faturas
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/historical`"
              :class="[
                'px-2 sm:px-3 py-1.5 rounded text-xs sm:text-sm transition-colors w-full',
                current === 'historical'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white hover:bg-neutral-800'
              ]"
            >
              Histórico
            </Link>
            <button
              v-if="!lead.converted"
              @click="handleDelete"
              class="px-2 sm:px-3 py-1.5 rounded text-xs sm:text-sm transition-colors text-red-400 hover:bg-red-900/30 w-full text-left"
            >
              Deletar
            </button>
          </nav>
        </div>

        <!-- Main content -->
        <div class="px-0 md:px-0">
          <slot />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { defineProps, defineEmits, computed, onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps<{
  lead: any
  current?: string
  invoices?: any[]
}>()

const emit = defineEmits<{
  delete: []
}>()

const lead = props.lead || {}
const current = props.current || 'show'
const loadedInvoices = ref<any[]>(props.invoices || [])

// Busca invoices do backend se lead foi convertido e não foram passadas
onMounted(async () => {
  if (lead.converted && (!props.invoices || props.invoices.length === 0)) {
    try {
      const response = await fetch(`/api/leads/${lead.id}/invoices`)
      if (response.ok) {
        const data = await response.json()
        loadedInvoices.value = data.data || data || []
      }
    } catch (error) {
      console.error('Erro ao buscar invoices:', error)
    }
  }
})

// Pega o total da fatura paga (cada lead tem apenas uma fatura com status paid)
const totalPaidInvoices = computed(() => {
  const invoicesToCheck = loadedInvoices.value.length > 0 ? loadedInvoices.value : (props.invoices || [])
  
  if (!invoicesToCheck || invoicesToCheck.length === 0) return 0
  
  // Encontra a primeira fatura com status 'paid'
  const paidInvoice = invoicesToCheck.find((invoice: any) => invoice.status === 'paid')
  
  if (paidInvoice) {
    return parseFloat(paidInvoice.total) || 0
  }
  
  return 0
})

function handleDelete() {
  emit('delete')
}

function formatCurrency(value: any): string {
  if (!value && value !== 0) return 'R$ 0,00'
  const num = parseFloat(String(value))
  if (isNaN(num)) return 'R$ 0,00'
  return 'R$ ' + num.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

function formatDate(date: string): string {
  if (!date) return '-'
  try {
    const d = new Date(date)
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yyyy = d.getFullYear()
    return `${dd}/${mm}/${yyyy}`
  } catch (e) {
    return '-'
  }
}
</script>

<style scoped>
.rounded-sm {
  border-radius: 4px;
}
</style>
