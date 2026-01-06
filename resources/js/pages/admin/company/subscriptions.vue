<template>
  <AppLayout>
    <Head :title="`Assinaturas — ${company.name || '—'}`" />
    <CompanyLayout :company="company" current="subscriptions">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Assinaturas Ativas</h1>
          <div class="flex gap-3">
            <button @click="showStatistics = !showStatistics" class="px-4 py-2 rounded cursor-pointer flex items-center justify-center transition-colors" :class="showStatistics ? 'bg-white hover:bg-neutral-100 text-black' : 'bg-blue-600 hover:bg-blue-700 text-white'" title="Mostrar/Ocultar Estatísticas">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Statistics -->
        <div v-show="showStatistics" class="mb-6">
          <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-sm text-neutral-400 mb-1">Total de Assinaturas</h3>
              <p class="text-2xl font-bold text-neutral-100">{{ statistics.total }}</p>
            </div>
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-sm text-neutral-400 mb-1">Ativas</h3>
              <p class="text-2xl font-bold text-green-500">{{ statistics.active }}</p>
            </div>
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-sm text-neutral-400 mb-1">Pendentes</h3>
              <p class="text-2xl font-bold text-yellow-500">{{ statistics.pending }}</p>
            </div>
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-sm text-neutral-400 mb-1">Pagas</h3>
              <p class="text-2xl font-bold text-green-400">{{ statistics.paid }}</p>
            </div>
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-sm text-neutral-400 mb-1">Valor Total</h3>
              <p class="text-xl font-bold text-neutral-100">{{ formatCurrency(statistics.total_value) }}</p>
            </div>
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-sm text-neutral-400 mb-1">Valor Pendente</h3>
              <p class="text-xl font-bold text-yellow-500">{{ formatCurrency(statistics.pending_value) }}</p>
            </div>
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-sm text-neutral-400 mb-1">Valor Pago</h3>
              <p class="text-xl font-bold text-green-500">{{ formatCurrency(statistics.paid_value) }}</p>
            </div>
          </div>
        </div>

        <!-- Empty state -->
        <div v-if="subscriptions.length === 0" class="text-center py-12">
          <p class="text-neutral-400">Nenhuma assinatura ativa encontrada.</p>
        </div>

        <!-- Table -->
        <div v-else class="overflow-x-auto bg-neutral-800 rounded-lg">
          <table class="w-full">
            <thead class="bg-neutral-900">
              <tr>
                <th class="px-6 py-3 text-left text-neutral-300 text-sm font-medium">ID</th>
                <th class="px-6 py-3 text-left text-neutral-300 text-sm font-medium">Data Criação</th>
                <th class="px-6 py-3 text-left text-neutral-300 text-sm font-medium">Próx. Vencimento</th>
                <th class="px-6 py-3 text-left text-neutral-300 text-sm font-medium">Período</th>
                <th class="px-6 py-3 text-left text-neutral-300 text-sm font-medium">Status</th>
                <th class="px-6 py-3 text-left text-neutral-300 text-sm font-medium">Ciclos</th>
                <th class="px-6 py-3 text-right text-neutral-300 text-sm font-medium">Valor</th>
                <th class="px-6 py-3 text-right text-neutral-300 text-sm font-medium">Saldo</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <tr 
                v-for="subscription in subscriptions" 
                :key="subscription.id"
                @click="goToInvoice(subscription.id)"
                class="hover:bg-neutral-700 cursor-pointer transition-colors"
              >
                <td class="px-6 py-4 text-neutral-100 font-medium">#{{ subscription.id }}</td>
                <td class="px-6 py-4 text-neutral-300">{{ formatDateTable(subscription.date) }}</td>
                <td class="px-6 py-4 text-neutral-300">{{ subscription.duedate_formatted || '-' }}</td>
                <td class="px-6 py-4 text-neutral-300">
                  <span class="text-xs bg-neutral-700 px-2 py-1 rounded">{{ getPeriodLabel(subscription.recurrence_period) }}</span>
                </td>
                <td class="px-6 py-4">
                  <span :class="getStatusClass(subscription.status)">
                    {{ getStatusLabel(subscription.status) }}
                  </span>
                </td>
                <td class="px-6 py-4 text-neutral-300">{{ subscription.total_cycles !== null ? subscription.child_count + 1 : 'Infinito' }}</td>
                <td class="px-6 py-4 text-right text-neutral-100 font-medium">{{ subscription.total_formatted }}</td>
                <td class="px-6 py-4 text-right" :class="subscription.balance > 0 ? 'text-yellow-500' : 'text-green-400'">{{ subscription.balance_formatted }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { usePage, Head, router } from '@inertiajs/vue3'
import { ref, computed } from 'vue'

// Import AppLayout component
import AppLayout from '@/layouts/AppLayout.vue'
import CompanyLayout from '@/components/CompanyLayout.vue'

const props = defineProps<{
  company: any
  subscriptions: any[]
  statistics: any
}>()

const company = props.company || {}
const subscriptions = props.subscriptions || []
const statistics = props.statistics || {}

const showStatistics = ref(true)

/**
 * Navigate to invoice detail page
 */
function goToInvoice(invoiceId: number) {
  if (invoiceId && !isNaN(invoiceId)) {
    window.location.href = `/admin/invoices/${invoiceId}/edit`
  }
}

/**
 * Format date for table display (DD/MM/YYYY)
 */
function formatDateTable(date: string | null | undefined): string {
  if (!date) return '-'
  try {
    const d = new Date(date)
    if (isNaN(d.getTime())) return '-'
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yyyy = String(d.getFullYear())
    return `${dd}/${mm}/${yyyy}`
  } catch (e) {
    return '-'
  }
}

/**
 * Format currency value
 */
function formatCurrency(value: number | null | undefined): string {
  if (!value) return 'R$ 0,00'
  return 'R$ ' + parseFloat(String(value || 0)).toLocaleString('pt-BR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

/**
 * Get period label
 */
function getPeriodLabel(period: string | null | undefined): string {
  if (!period) return '-'
  const labels: Record<string, string> = {
    'daily': 'Diário',
    'weekly': 'Semanal',
    'monthly': 'Mensal',
    'quarterly': 'Trimestral',
    'semi-annual': 'Semestral',
    'annual': 'Anual',
    'yearly': 'Anual',
  }
  return labels[period] || period
}

/**
 * Get CSS class for status badge
 */
function getStatusClass(status: string | null | undefined): string {
  if (!status) return 'inline-block px-3 py-1 text-xs font-medium rounded text-neutral-300 bg-neutral-700'
  
  const s = String(status).toLowerCase().trim()
  const baseClass = 'inline-block px-3 py-1 text-xs font-medium rounded'
  
  switch (s) {
    case 'paid':
    case 'pago':
      return `${baseClass} text-green-900 bg-green-500`
    case 'pending':
    case 'pendente':
      return `${baseClass} text-yellow-900 bg-yellow-400`
    case 'partial':
    case 'parcial':
      return `${baseClass} text-orange-900 bg-orange-400`
    case 'canceled':
    case 'cancelado':
      return `${baseClass} text-red-900 bg-red-500`
    default:
      return `${baseClass} text-neutral-300 bg-neutral-700`
  }
}

/**
 * Get status label
 */
function getStatusLabel(status: string | null | undefined): string {
  if (!status) return '-'
  
  const s = String(status).toLowerCase().trim()
  const labels: Record<string, string> = {
    'paid': 'Pago',
    'pago': 'Pago',
    'pending': 'Pendente',
    'pendente': 'Pendente',
    'partial': 'Parcial',
    'parcial': 'Parcial',
    'canceled': 'Cancelado',
    'cancelado': 'Cancelado',
  }
  
  return labels[s] || status
}
</script>

<style scoped>
</style>
