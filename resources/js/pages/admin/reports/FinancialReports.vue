<template>
  <AppLayout>
    <Head title="Dashboard Financeiro" />
    
    <section class="p-4 md:p-6">
      <!-- Header -->
      <div class="mb-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
          <div>
            <h1 class="text-3xl font-bold text-neutral-100">Dashboard Financeiro</h1>
            <p class="mt-1 text-sm text-neutral-400">Análise completa de receitas, despesas, leads, orçamentos e assinaturas</p>
          </div>
          
          <!-- Seletor de Período -->
          <div class="flex flex-col sm:flex-row gap-3">
            <div>
              <label class="block text-xs font-medium text-neutral-400 mb-1">Data Inicial</label>
              <input 
                v-model="startDate"
                type="date"
                class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700"
              />
            </div>
            <div>
              <label class="block text-xs font-medium text-neutral-400 mb-1">Data Final</label>
              <input 
                v-model="endDate"
                type="date"
                class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700"
              />
            </div>
            <div class="flex items-end">
              <button
                @click="aplicarFiltro"
                :disabled="isLoading"
                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-600 text-white rounded font-semibold transition-colors"
              >
                {{ isLoading ? 'Carregando...' : 'Filtrar' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- === BASE === -->
      <div class="mb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <!-- Receita Total -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <p class="text-neutral-400 text-sm font-medium">Receita Total</p>
            <p class="text-3xl font-bold text-green-500 mt-2">
              {{ formatCurrency(base.receita_total) }}
            </p>
          </div>

          <!-- Despesa Total -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <p class="text-neutral-400 text-sm font-medium">Despesa Total</p>
            <p class="text-3xl font-bold text-red-500 mt-2">
              {{ formatCurrency(base.despesa_total) }}
            </p>
          </div>

          <!-- Lucro Líquido -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <p class="text-neutral-400 text-sm font-medium">Lucro Líquido</p>
            <p :class="base.lucro_liquido >= 0 ? 'text-green-500' : 'text-red-500'" class="text-3xl font-bold mt-2">
              {{ formatCurrency(base.lucro_liquido) }}
            </p>
          </div>

          <!-- Ticket Médio -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <p class="text-neutral-400 text-sm font-medium">Ticket Médio</p>
            <p class="text-3xl font-bold text-blue-500 mt-2">
              {{ formatCurrency(base.ticket_medio) }}
            </p>
          </div>
        </div>
      </div>

      <!-- === GERAL, LEADS, ORÇAMENTOS, ASSINATURA === -->
      <div class="mb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
          <!-- GERAL CARD -->
          <div class="bg-neutral-800 rounded-lg p-4 border border-neutral-700">
            <h3 class="text-sm font-bold text-neutral-100 mb-4">Geral</h3>
            <div class="space-y-4">
              <!-- Faturado -->
              <div>
                <p class="text-neutral-400 text-xs font-medium">Faturado</p>
                <p class="text-xl font-bold text-blue-500 mt-1">
                  {{ formatCurrency(geral.faturado) }}
                </p>
              </div>

              <!-- Recebido -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Recebido</p>
                <p class="text-xl font-bold text-green-500 mt-1">
                  {{ formatCurrency(geral.recebido) }}
                </p>
              </div>

              <!-- Pendente -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Pendente</p>
                <p class="text-xl font-bold text-yellow-500 mt-1">
                  {{ formatCurrency(geral.pendente) }}
                </p>
              </div>

              <!-- Cancelado -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Cancelado</p>
                <p class="text-xl font-bold text-red-500 mt-1">
                  {{ formatCurrency(geral.cancelado) }}
                </p>
              </div>
            </div>
          </div>

          <!-- LEADS CARD -->
          <div class="bg-neutral-800 rounded-lg p-4 border border-neutral-700">
            <h3 class="text-sm font-bold text-neutral-100 mb-4">Leads</h3>
            <div class="space-y-4">
              <!-- Total de Leads -->
              <div>
                <p class="text-neutral-400 text-xs font-medium">Total de Leads</p>
                <p class="text-xl font-bold text-neutral-100 mt-1">
                  {{ leads.total }}
                </p>
              </div>

              <!-- Convertidos -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Convertidos</p>
                <p class="text-xl font-bold text-green-500 mt-1">
                  {{ leads.convertidos }}
                </p>
              </div>

              <!-- Taxa de Conversão -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Taxa de Conversão</p>
                <p class="text-xl font-bold text-blue-500 mt-1">
                  {{ leads.taxa }}%
                </p>
              </div>
            </div>
          </div>

          <!-- ORÇAMENTOS CARD -->
          <div class="bg-neutral-800 rounded-lg p-4 border border-neutral-700">
            <h3 class="text-sm font-bold text-neutral-100 mb-4">Orçamentos</h3>
            <div class="space-y-4">
              <!-- Total -->
              <div>
                <p class="text-neutral-400 text-xs font-medium">Total</p>
                <p class="text-xl font-bold text-yellow-500 mt-1">
                  {{ orcamentos.total }}
                </p>
              </div>

              <!-- Aceitos -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Aceitos</p>
                <p class="text-xl font-bold text-green-500 mt-1">
                  {{ orcamentos.aceitos }}
                </p>
              </div>

              <!-- Ticket Médio -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Ticket Médio</p>
                <p class="text-xl font-bold text-blue-500 mt-1">
                  {{ formatCurrency(orcamentos.ticket_medio) }}
                </p>
              </div>
            </div>
          </div>

          <!-- ASSINATURA CARD -->
          <div class="bg-neutral-800 rounded-lg p-4 border border-neutral-700">
            <h3 class="text-sm font-bold text-neutral-100 mb-4">Assinatura</h3>
            <div class="space-y-4">
              <!-- Total Ativo -->
              <div>
                <p class="text-neutral-400 text-xs font-medium">Total Ativo</p>
                <p class="text-xl font-bold text-green-500 mt-1">
                  {{ assinatura.total }}
                </p>
              </div>

              <!-- Valor -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Valor</p>
                <p class="text-xl font-bold text-blue-500 mt-1">
                  {{ formatCurrency(assinatura.valor) }}
                </p>
              </div>

              <!-- Ticket Médio -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Ticket Médio</p>
                <p class="text-xl font-bold text-blue-500 mt-1">
                  {{ formatCurrency(assinatura.ticket_medio) }}
                </p>
              </div>

              <!-- Cancelamento -->
              <div class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium">Cancelamento</p>
                <p class="text-xl font-bold text-red-500 mt-1">
                  {{ assinatura.cancelamento }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- === GRÁFICO === -->
      <div class="mb-8">
        <h2 class="text-xl font-bold text-neutral-100 mb-4">Receita, Despesa e Lucro do Mês</h2>
        <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700 min-h-96">
          <canvas ref="chartCanvas" height="80"></canvas>
        </div>
      </div>

      <!-- === FATURAS E DESPESAS RECENTES === -->
      <div class="mb-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <!-- FATURAS RECENTES -->
          <div>
            <h2 class="text-lg font-bold text-neutral-100 mb-4">Faturas Recentes</h2>
            <div class="bg-neutral-800 rounded-lg border border-neutral-700 overflow-hidden">
              <div class="overflow-x-auto">
                <table class="w-full text-sm text-neutral-300">
                  <thead class="bg-neutral-900 text-neutral-100 border-b border-neutral-700">
                    <tr>
                      <th class="px-4 py-3 text-left font-semibold">Cliente</th>
                      <th class="px-4 py-3 text-left font-semibold">Valor</th>
                      <th class="px-4 py-3 text-left font-semibold">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="fatura in recentInvoices" :key="fatura.id" class="border-b border-neutral-700 hover:bg-neutral-700/50 transition-colors">
                      <td class="px-4 py-3 text-neutral-300">{{ fatura.client }}</td>
                      <td class="px-4 py-3 font-semibold text-neutral-100">{{ formatCurrency(fatura.total) }}</td>
                      <td class="px-4 py-3">
                        <span :class="getStatusClass(fatura.status)" class="px-2 py-1 rounded text-xs font-semibold">
                          {{ getStatusLabel(fatura.status) }}
                        </span>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- DESPESAS RECENTES -->
          <div>
            <h2 class="text-lg font-bold text-neutral-100 mb-4">Despesas Recentes</h2>
            <div class="bg-neutral-800 rounded-lg border border-neutral-700 overflow-hidden">
              <div class="overflow-x-auto">
                <table class="w-full text-sm text-neutral-300">
                  <thead class="bg-neutral-900 text-neutral-100 border-b border-neutral-700">
                    <tr>
                      <th class="px-4 py-3 text-left font-semibold">Descrição</th>
                      <th class="px-4 py-3 text-left font-semibold">Valor</th>
                      <th class="px-4 py-3 text-left font-semibold">Categoria</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="despesa in recentExpenses" :key="despesa.id" class="border-b border-neutral-700 hover:bg-neutral-700/50 transition-colors">
                      <td class="px-4 py-3 text-neutral-300">{{ despesa.description }}</td>
                      <td class="px-4 py-3 font-semibold text-neutral-100">{{ formatCurrency(despesa.value) }}</td>
                      <td class="px-4 py-3">{{ despesa.category_name }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import Chart from 'chart.js/auto'

const props = defineProps({
  base: Object,
  geral: Object,
  leads: Object,
  orcamentos: Object,
  assinatura: Object,
  grafico: Array,
  recentInvoices: Array,
  recentExpenses: Array,
  filters: Object,
})

const chartCanvas = ref(null)
let chartInstance = null

const startDate = ref(props.filters?.start_date)
const endDate = ref(props.filters?.end_date)
const isLoading = ref(false)
const page = usePage()

const formatCurrency = (value) => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(value || 0)
}

const getStatusClass = (status) => {
  const classes = {
    'paid': 'bg-green-900 text-green-200',
    'pending': 'bg-yellow-900 text-yellow-200',
    'overdue': 'bg-red-900 text-red-200',
    'canceled': 'bg-gray-900 text-gray-200',
  }
  return classes[status] || 'bg-gray-900 text-gray-200'
}

const getStatusLabel = (status) => {
  const labels = {
    'paid': 'Pago',
    'pending': 'Pendente',
    'overdue': 'Atrasado',
    'canceled': 'Cancelado',
  }
  return labels[status] || status
}

const renderChart = () => {
  if (!chartCanvas.value || !props.grafico) return

  if (chartInstance) {
    chartInstance.destroy()
  }

  const dias = props.grafico.map(d => d.dia)
  const receitas = props.grafico.map(d => d.receita)
  const despesas = props.grafico.map(d => d.despesa)
  const lucros = props.grafico.map(d => d.lucro)

  chartInstance = new Chart(chartCanvas.value, {
    type: 'line',
    data: {
      labels: dias,
      datasets: [
        {
          label: 'Receita',
          data: receitas,
          borderColor: '#10b981',
          backgroundColor: 'rgba(16, 185, 129, 0.1)',
          tension: 0.4,
          pointRadius: 4,
          pointBackgroundColor: '#10b981',
        },
        {
          label: 'Despesa',
          data: despesas,
          borderColor: '#ef4444',
          backgroundColor: 'rgba(239, 68, 68, 0.1)',
          tension: 0.4,
          pointRadius: 4,
          pointBackgroundColor: '#ef4444',
        },
        {
          label: 'Lucro',
          data: lucros,
          borderColor: '#3b82f6',
          backgroundColor: 'rgba(59, 130, 246, 0.1)',
          tension: 0.4,
          pointRadius: 4,
          pointBackgroundColor: '#3b82f6',
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          labels: {
            color: '#d1d5db',
          },
        },
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            color: '#9ca3af',
            callback: function(value) {
              return 'R$ ' + value.toLocaleString('pt-BR')
            }
          },
          grid: {
            color: '#374151',
          }
        },
        x: {
          ticks: {
            color: '#9ca3af',
          },
          grid: {
            color: '#374151',
          }
        }
      }
    }
  })
}

const aplicarFiltro = () => {
  isLoading.value = true
  window.location.href = `/admin/reports?start_date=${startDate.value}&end_date=${endDate.value}`
}

onMounted(() => {
  renderChart()
})

watch(() => props.grafico, () => {
  renderChart()
}, { deep: true })
</script>
