<template>
  <AppLayout>
    <Head title="Relatórios Financeiros" />
    
    <section class="p-4 md:p-6">
      <!-- Header -->
      <div class="mb-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
          <div>
            <h1 class="text-3xl font-bold text-neutral-100">Relatórios Financeiros</h1>
            <p class="mt-1 text-sm text-neutral-400">Análise de receitas e despesas por período</p>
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

      <!-- Erro -->
      <div v-if="error" class="bg-red-900 border-l-4 border-red-600 p-4 mb-6 rounded">
        <p class="text-red-200">{{ error }}</p>
      </div>

      <!-- Cards KPIs -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <!-- Receita Total -->
        <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
          <p class="text-neutral-400 text-sm font-medium">Receita Total</p>
          <p class="text-3xl font-bold text-green-500 mt-2">
            {{ formatCurrency(dados.totalReceita) }}
          </p>
          <p class="text-xs text-neutral-500 mt-4">{{ dados.invoicesCount }} faturas</p>
        </div>

        <!-- Despesa Total -->
        <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
          <p class="text-neutral-400 text-sm font-medium">Despesa Total</p>
          <p class="text-3xl font-bold text-red-500 mt-2">
            {{ formatCurrency(dados.totalDespesa) }}
          </p>
          <p class="text-xs text-neutral-500 mt-4">{{ dados.expensesCount }} despesas</p>
        </div>

        <!-- Lucro Líquido -->
        <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
          <p class="text-neutral-400 text-sm font-medium">Lucro Líquido</p>
          <p :class="dados.lucroLiquido >= 0 ? 'text-green-500' : 'text-red-500'" class="text-3xl font-bold mt-2">
            {{ formatCurrency(dados.lucroLiquido) }}
          </p>
          <p class="text-xs text-neutral-500 mt-4">{{ dados.margemLucro }}% de margem</p>
        </div>

        <!-- Ticket Médio -->
        <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
          <p class="text-neutral-400 text-sm font-medium">Ticket Médio</p>
          <p class="text-3xl font-bold text-blue-500 mt-2">
            {{ formatCurrency(dados.ticketMedio) }}
          </p>
          <p class="text-xs text-neutral-500 mt-4">Valor por fatura</p>
        </div>
      </div>

      <!-- Segunda linha de Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
        <!-- Faturado vs Recebido -->
        <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
          <p class="text-neutral-400 text-sm font-medium mb-4">Faturado vs Recebido</p>
          <div class="space-y-2">
            <div>
              <p class="text-neutral-500 text-xs">Faturado</p>
              <p class="text-2xl font-bold text-green-500">{{ formatCurrency(dados.faturado) }}</p>
            </div>
            <div>
              <p class="text-neutral-500 text-xs">Recebido</p>
              <p class="text-2xl font-bold text-green-400">{{ formatCurrency(dados.recebido) }}</p>
            </div>
            <div class="pt-2 border-t border-neutral-700">
              <p class="text-neutral-500 text-xs">Pendente</p>
              <p class="text-xl font-bold text-yellow-500">{{ formatCurrency(dados.faturado - dados.recebido) }}</p>
            </div>
          </div>
        </div>

        <!-- Taxa de Conversão -->
        <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
          <p class="text-neutral-400 text-sm font-medium mb-4">Taxa de Conversão</p>
          <div class="space-y-2">
            <div>
              <p class="text-neutral-500 text-xs">Total de Leads</p>
              <p class="text-2xl font-bold text-neutral-100">{{ dados.totalLeads }}</p>
            </div>
            <div>
              <p class="text-neutral-500 text-xs">Convertidos</p>
              <p class="text-2xl font-bold text-green-500">{{ dados.convertidosLeads }}</p>
            </div>
            <div class="pt-2 border-t border-neutral-700">
              <p class="text-neutral-500 text-xs">Taxa</p>
              <p class="text-2xl font-bold text-blue-500">{{ dados.taxaConversao }}%</p>
            </div>
          </div>
        </div>

        <!-- Orçamentos Aprovados -->
        <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
          <p class="text-neutral-400 text-sm font-medium mb-4">Orçamentos Aprovados</p>
          <div class="space-y-2">
            <div>
              <p class="text-neutral-500 text-xs">Potencial de receita futura</p>
              <p class="text-3xl font-bold text-blue-500">{{ formatCurrency(dados.orcamentosAprovados) }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Gráfico Comparativo com Filtros de Período -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden border border-neutral-700 mb-8">
        <div class="p-6 border-b border-neutral-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
          <h3 class="text-lg font-semibold text-neutral-100">Comparativo</h3>
          
          <!-- Seletor de Granularidade -->
          <div class="flex gap-2">
            <button
              v-for="option in periodOptions"
              :key="option.value"
              @click="selectedPeriod = option.value"
              :class="[
                'px-3 py-2 rounded text-sm font-medium transition-colors',
                selectedPeriod === option.value
                  ? 'bg-blue-600 text-white'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              {{ option.label }}
            </button>
          </div>
        </div>
        <div class="p-6">
          <div v-if="chartData.categories && chartData.categories.length > 0" style="width: 100%; height: 400px;">
            <v-chart 
              :key="`chart-${selectedPeriod}`"
              :option="chartOptions" 
              autoresize
              style="width: 100%; height: 100%;"
            />
          </div>
          <div v-else class="flex items-center justify-center h-96 text-neutral-400">
            Carregando dados...
          </div>
        </div>
      </div>

      <!-- Tabelas Adicionais -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Faturas Recentes -->
        <div class="bg-neutral-800 rounded-lg overflow-hidden border border-neutral-700">
          <div class="p-6 border-b border-neutral-700">
            <h3 class="text-lg font-semibold text-neutral-100">Faturas Recentes</h3>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-neutral-900 border-b border-neutral-700">
                <tr>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Cliente</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Valor</th>
                  <th class="px-6 py-3 text-center font-medium text-neutral-100">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-neutral-700">
                <tr v-for="invoice in dados.faturas" :key="invoice.id" class="hover:bg-neutral-700">
                  <td class="px-6 py-4 text-neutral-100">{{ invoice.client }}</td>
                  <td class="px-6 py-4 font-semibold text-neutral-100">{{ formatCurrency(invoice.total) }}</td>
                  <td class="px-6 py-4 text-center">
                    <span :class="getStatusColor(invoice.status)" class="px-2 py-1 rounded-full text-xs font-medium">
                      {{ formatStatus(invoice.status) }}
                    </span>
                  </td>
                </tr>
                <tr v-if="dados.faturas.length === 0">
                  <td colspan="3" class="px-6 py-8 text-center text-neutral-400">Nenhuma fatura encontrada</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Despesas Recentes -->
        <div class="bg-neutral-800 rounded-lg overflow-hidden border border-neutral-700">
          <div class="p-6 border-b border-neutral-700">
            <h3 class="text-lg font-semibold text-neutral-100">Despesas Recentes</h3>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-neutral-900 border-b border-neutral-700">
                <tr>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Descrição</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Valor</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Categoria</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-neutral-700">
                <tr v-for="expense in dados.despesas" :key="expense.id" class="hover:bg-neutral-700">
                  <td class="px-6 py-4 text-neutral-100">{{ expense.description }}</td>
                  <td class="px-6 py-4 font-semibold text-red-500">{{ formatCurrency(expense.value) }}</td>
                  <td class="px-6 py-4 text-neutral-400">{{ expense.category_name }}</td>
                </tr>
                <tr v-if="dados.despesas.length === 0">
                  <td colspan="3" class="px-6 py-8 text-center text-neutral-400">Nenhuma despesa encontrada</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </section>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted, computed, watch, nextTick } from 'vue'
import { router, Head, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { index as reportsRoute } from '@/routes/admin/reports'
import VChart from 'vue-echarts'
import { use } from 'echarts/core'
import { CanvasRenderer } from 'echarts/renderers'
import { BarChart } from 'echarts/charts'
import {
  TitleComponent,
  TooltipComponent,
  GridComponent,
  LegendComponent,
} from 'echarts/components'

use([CanvasRenderer, BarChart, TitleComponent, TooltipComponent, GridComponent, LegendComponent])

// State
const startDate = ref('')
const endDate = ref('')
const isLoading = ref(false)
const error = ref('')
const selectedPeriod = ref('month')

const periodOptions = [
  { label: 'Dia', value: 'day' },
  { label: 'Semana', value: 'week' },
  { label: 'Mês', value: 'month' },
  { label: 'Ano', value: 'year' }
]

const chartData = ref({
  categories: [],
  receita: [],
  despesa: [],
  liquido: [],
  receitaProjecao: [],
  despesaProjecao: [],
  liquidoProjecao: [],
  series: []
})

const dados = ref({
  totalReceita: 0,
  totalDespesa: 0,
  invoicesCount: 0,
  expensesCount: 0,
  lucroLiquido: 0,
  margemLucro: 0,
  ticketMedio: 0,
  faturas: [],
  despesas: [],
  faturado: 0,
  recebido: 0,
  totalLeads: 0,
  convertidosLeads: 0,
  taxaConversao: 0,
  orcamentosAprovados: 0,
  revenueTrend: []
})

// Computed para opções do gráfico
const chartOptions = computed(() => {
  const options = {
    color: ['#10b981', '#ef4444', '#3b82f6'],
    tooltip: {
      trigger: 'axis',
      backgroundColor: 'rgba(0, 0, 0, 0.7)',
      borderColor: '#4b5563',
      textStyle: {
        color: '#fff'
      },
      formatter: (params) => {
        if (!Array.isArray(params)) return ''
        let result = `<div style="font-weight: bold;">${params[0]?.axisValue || ''}</div>`
        params.forEach(param => {
          result += `<div style="color: ${param.color};">${param.seriesName}: ${formatCurrency(param.value)}</div>`
        })
        return result
      }
    },
    legend: {
      data: selectedPeriod.value === 'month' 
        ? ['Receita', 'Despesa', 'Líquido', 'Receita (Projeção)', 'Despesa (Projeção)', 'Líquido (Projeção)']
        : ['Receita', 'Despesa', 'Líquido'],
      textStyle: {
        color: '#9ca3af'
      },
      top: 'bottom'
    },
    grid: {
      left: '3%',
      right: '4%',
      bottom: '15%',
      top: '10%',
      containLabel: true,
      backgroundColor: 'transparent',
      borderColor: '#4b5563'
    },
    xAxis: {
      type: 'category',
      data: chartData.value.categories || [],
      axisLine: {
        lineStyle: {
          color: '#4b5563'
        }
      },
      axisLabel: {
        color: '#9ca3af',
        fontSize: 12
      }
    },
    yAxis: {
      type: 'value',
      axisLine: {
        lineStyle: {
          color: '#4b5563'
        }
      },
      splitLine: {
        lineStyle: {
          color: '#374151'
        }
      },
      axisLabel: {
        color: '#9ca3af',
        formatter: (value) => {
          if (value >= 1000) {
            return `R$ ${(value / 1000).toFixed(0)}k`
          }
          return `R$ ${value}`
        }
      }
    },
    series: [
      {
        name: 'Receita',
        data: chartData.value.receita || [],
        type: 'bar',
        itemStyle: {
          color: '#10b981'
        }
      },
      {
        name: 'Despesa',
        data: chartData.value.despesa || [],
        type: 'bar',
        itemStyle: {
          color: '#ef4444'
        }
      },
      {
        name: 'Líquido',
        data: chartData.value.liquido || [],
        type: 'bar',
        itemStyle: {
          color: '#3b82f6'
        }
      },
      // ✅ NOVO: Séries de projeção (apenas para gráfico de mês)
      ...(selectedPeriod.value === 'month' && chartData.value.receitaProjecao.some(v => v !== null) ? [{
        name: 'Receita (Projeção)',
        data: chartData.value.receitaProjecao || [],
        type: 'line',
        lineStyle: {
          type: 'dashed',
          color: '#86efac'
        },
        itemStyle: {
          color: '#86efac'
        },
        smooth: true
      }] : []),
      ...(selectedPeriod.value === 'month' && chartData.value.despesaProjecao.some(v => v !== null) ? [{
        name: 'Despesa (Projeção)',
        data: chartData.value.despesaProjecao || [],
        type: 'line',
        lineStyle: {
          type: 'dashed',
          color: '#fca5a5'
        },
        itemStyle: {
          color: '#fca5a5'
        },
        smooth: true
      }] : []),
      ...(selectedPeriod.value === 'month' && chartData.value.liquidoProjecao.some(v => v !== null) ? [{
        name: 'Líquido (Projeção)',
        data: chartData.value.liquidoProjecao || [],
        type: 'line',
        lineStyle: {
          type: 'dashed',
          color: '#93c5fd'
        },
        itemStyle: {
          color: '#93c5fd'
        },
        smooth: true
      }] : [])
    ]
  }
  
  console.log('📊 chartOptions atualizado:', options)
  return options
})

// Watcher para período selecionado
watch(selectedPeriod, () => {
  console.log('🔄 Período alterado para:', selectedPeriod.value)
  aplicarFiltroComPeriodo()
})

// Inicializar com período padrão (semana)
onMounted(() => {
  const agora = new Date()
  // Inicializar com período 'week' por padrão - inputs mostram mês atual
  const primeiroDoMes = new Date(agora.getFullYear(), agora.getMonth(), 1)
  const ultimoDoMes = new Date(agora.getFullYear(), agora.getMonth() + 1, 0)
  
  startDate.value = primeiroDoMes.toISOString().split('T')[0]
  endDate.value = ultimoDoMes.toISOString().split('T')[0]
  selectedPeriod.value = 'week'
  
  // Carregar dados iniciais com as datas padrão
  setTimeout(() => {
    aplicarFiltro()
  }, 100)
})

// Funções
const formatCurrency = (value) => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    minimumFractionDigits: 2,
  }).format(value || 0)
}

const formatStatus = (status) => {
  const statuses = {
    pending: 'Pendente',
    partially_paid: 'Parcialmente Paga',
    paid: 'Paga',
    overdue: 'Vencida',
    rejected: 'Rejeitada',
  }
  return statuses[status] || status
}

const getStatusColor = (status) => {
  const colors = {
    pending: 'bg-yellow-900 text-yellow-200',
    partially_paid: 'bg-blue-900 text-blue-200',
    paid: 'bg-green-900 text-green-200',
    overdue: 'bg-red-900 text-red-200',
    rejected: 'bg-red-900 text-red-200',
  }
  return colors[status] || 'bg-gray-900 text-gray-200'
}

// Função para calcular datas baseado no período
const calculateDateRange = (period) => {
  const hoje = new Date()
  let inicio = new Date()
  
  switch(period) {
    case 'day':
      // Mostrar dados apenas do dia atual
      const hojeStr = hoje.toISOString().split('T')[0]
      return {
        start: hojeStr,
        end: hojeStr
      }
    case 'week':
      // Mostrar dados da semana do mês atual (dias da semana atual)
      const primeiroDiaDoMes = new Date(hoje.getFullYear(), hoje.getMonth(), 1)
      const ultimoDiaDoMes = new Date(hoje.getFullYear(), hoje.getMonth() + 1, 0)
      return {
        start: primeiroDiaDoMes.toISOString().split('T')[0],
        end: ultimoDiaDoMes.toISOString().split('T')[0]
      }
    case 'month':
      // Mostrar dados de todos os meses do ano atual (janeiro a dezembro)
      inicio = new Date(hoje.getFullYear(), 0, 1)
      const fimDoAno = new Date(hoje.getFullYear(), 11, 31)
      return {
        start: inicio.toISOString().split('T')[0],
        end: fimDoAno.toISOString().split('T')[0]
      }
    case 'year':
      // Últimos 5 anos + ano atual (6 anos no total)
      inicio = new Date(hoje.getFullYear() - 5, 0, 1)
      return {
        start: inicio.toISOString().split('T')[0],
        end: hoje.toISOString().split('T')[0]
      }
    default:
      return {
        start: startDate.value,
        end: endDate.value
      }
  }
}

// Aplicar filtro com período
const aplicarFiltroComPeriodo = () => {
  const dateRange = calculateDateRange(selectedPeriod.value)
  startDate.value = dateRange.start
  endDate.value = dateRange.end
  aplicarFiltro()
}

const processarDadosGrafico = async (monthlyData) => {
  console.log('📊 Processando dados do gráfico:', monthlyData)
  
  if (!monthlyData || monthlyData.length === 0) {
    console.warn('⚠️ Sem dados mensais para exibir')
    chartData.value = {
      categories: [],
      receita: [],
      despesa: [],
      liquido: [],
      series: []
    }
    return
  }

  // Reverter dados para garantir ordem cronológica (do mais antigo para o mais recente)
  const sortedData = [...monthlyData].sort((a, b) => {
    const dateA = new Date(a.fullMonth || a.period || a.month)
    const dateB = new Date(b.fullMonth || b.period || b.month)
    return dateA - dateB
  })

  const categories = []
  const receita = []
  const despesa = []
  const liquido = []
  const receitaProjecao = []
  const despesaProjecao = []
  const liquidoProjecao = []

  // ✅ NOVO: Calcular projeção para o próximo mês
  let proximoMesProjecao = null
  if (selectedPeriod.value === 'month' && sortedData.length > 0) {
    const ultimoMes = sortedData[sortedData.length - 1]
    const agora = new Date()
    const diaAtual = agora.getDate()
    const diasDoMesAtual = new Date(agora.getFullYear(), agora.getMonth() + 1, 0).getDate()
    
    let receitaProjetada = 0
    let despesaProjetada = 0
    
    // ✅ OPÇÃO 1: Se tiver dados do ano anterior → usar taxa de crescimento
    if (ultimoMes.previousYearRevenue > 0 || ultimoMes.previousYearExpense > 0) {
      const taxaCrescimento = ultimoMes.growthRate / 100
      receitaProjetada = ultimoMes.previousYearRevenue * (1 + taxaCrescimento)
      despesaProjetada = ultimoMes.previousYearExpense * (1 + taxaCrescimento)
      console.log('📈 Projeção com histórico do ano anterior:', { receitaProjetada, despesaProjetada, taxaCrescimento })
    }
    // ✅ OPÇÃO 2: Se NÃO tiver dados do ano anterior → calcular média do mês atual
    else if (ultimoMes.revenue > 0 || ultimoMes.expense > 0) {
      // Calcular média diária do mês até agora
      const mediaReceita = ultimoMes.revenue / diaAtual
      const mediaDespesa = ultimoMes.expense / diaAtual
      
      // Projetar para o mês completo
      receitaProjetada = mediaReceita * diasDoMesAtual
      despesaProjetada = mediaDespesa * diasDoMesAtual
      
      console.log('📊 Projeção sem histórico (extrapolação):', { 
        mediaReceita, 
        mediaDespesa, 
        diaAtual, 
        diasDoMesAtual, 
        receitaProjetada, 
        despesaProjetada 
      })
    }
    
    if (receitaProjetada > 0 || despesaProjetada > 0) {
      proximoMesProjecao = {
        month: `${ultimoMes.month.split('/')[0]} (Proj.)/`,
        receita: receitaProjetada,
        despesa: despesaProjetada,
        liquido: receitaProjetada - despesaProjetada
      }
    }
  }

  sortedData.forEach((item, index) => {
    // Formatar label baseado no período
    let label = ''
    const period = item.fullMonth || item.period || item.month
    
    if (selectedPeriod.value === 'day') {
      // Formato: "30/12"
      const date = new Date(period)
      label = date.toLocaleDateString('pt-BR', { month: '2-digit', day: '2-digit' })
    } else if (selectedPeriod.value === 'week') {
      // O backend já fornece no formato DD/MM/YY - DD/MM/YY
      label = item.month
    } else if (selectedPeriod.value === 'month') {
      // Formato: "Janeiro/2025" ou "Jan/2025"
      if (item.month && item.month.includes('/')) {
        // Se vem como "Jan/25", converter para "Jan/2025"
        const parts = item.month.split('/')
        if (parts[1] && parts[1].length === 2) {
          const year = '20' + parts[1]
          label = `${parts[0]}/${year}`
        } else {
          label = item.month
        }
      } else {
        const date = new Date(period)
        label = date.toLocaleDateString('pt-BR', { month: 'short', year: 'numeric' }).replace('.', '')
      }
    } else if (selectedPeriod.value === 'year') {
      // Formato: "2025", "2024", "2023", etc.
      // O backend fornece o ano diretamente em item.month
      label = item.month
    }

    categories.push(label)
    receita.push(parseFloat(item.revenue || 0))
    despesa.push(parseFloat(item.expense || 0))
    const liquid = parseFloat(item.revenue || 0) - parseFloat(item.expense || 0)
    liquido.push(liquid)
    
    // ✅ NOVO: Adicionar valores null para manter alinhamento se houver projeção
    if (proximoMesProjecao && selectedPeriod.value === 'month') {
      receitaProjecao.push(null)
      despesaProjecao.push(null)
      liquidoProjecao.push(null)
    }
  })

  // Adicionar projeção ao final
  if (proximoMesProjecao && selectedPeriod.value === 'month') {
    categories.push(proximoMesProjecao.month)
    receita.push(null)
    despesa.push(null)
    liquido.push(null)
    receitaProjecao.push(proximoMesProjecao.receita)
    despesaProjecao.push(proximoMesProjecao.despesa)
    liquidoProjecao.push(proximoMesProjecao.liquido)
  }

  chartData.value = {
    categories,
    receita,
    despesa,
    liquido,
    receitaProjecao,
    despesaProjecao,
    liquidoProjecao,
    series: [
      { name: 'Receita', data: receita },
      { name: 'Despesa', data: despesa },
      { name: 'Líquido', data: liquido }
    ]
  }
  
  console.log('📊 Dados do gráfico processados:', chartData.value)
  
  // Aguardar a próxima atualização do DOM
  await nextTick()
}

const aplicarFiltro = async () => {
  if (!startDate.value || !endDate.value) {
    error.value = 'Por favor, selecione ambas as datas'
    return
  }

  isLoading.value = true
  error.value = ''

  try {
    console.log('🔄 Aplicando filtro:', { startDate: startDate.value, endDate: endDate.value, period: selectedPeriod.value })
    
    router.get(
      reportsRoute.url({ query: { 
        start_date: startDate.value, 
        end_date: endDate.value,
        granularity: selectedPeriod.value
      } }),
      {},
      {
        preserveState: true,
        onSuccess: async (page) => {
          console.log('✅ Dados recebidos:', page.props)
          
          // Processar dados recebidos
          const props = page.props
          
          dados.value = {
            totalReceita: props.kpis?.totalRevenue || 0,
            totalDespesa: props.kpis?.totalExpense || 0,
            invoicesCount: props.kpis?.invoiceCount || 0,
            expensesCount: props.kpis?.expenseCount || 0,
            lucroLiquido: (props.kpis?.totalRevenue || 0) - (props.kpis?.totalExpense || 0),
            margemLucro: props.kpis?.profitMarginPercent || 0,
            ticketMedio: props.kpis?.averageInvoice || 0,
            faturas: props.recentInvoices || [],
            despesas: props.recentExpenses || [],
            faturado: props.kpis?.faturado || 0,
            recebido: props.kpis?.recebido || 0,
            totalLeads: props.kpis?.totalLeads || 0,
            convertidosLeads: props.kpis?.convertidosLeads || 0,
            taxaConversao: props.kpis?.taxaConversao || 0,
            orcamentosAprovados: props.kpis?.orcamentosAprovados || 0,
            revenueTrend: props.revenueTrend || []
          }
          
          // Processar dados do gráfico
          if (props.monthlyComparison) {
            await processarDadosGrafico(props.monthlyComparison)
          }
        },
        onError: (errors) => {
          console.error('❌ Erro ao buscar dados:', errors)
          error.value = 'Erro ao carregar dados. Tente novamente.'
        },
        onFinish: () => {
          isLoading.value = false
        }
      }
    )
  } catch (err) {
    console.error('❌ Erro:', err)
    error.value = err.message
    isLoading.value = false
  }
}
</script>
