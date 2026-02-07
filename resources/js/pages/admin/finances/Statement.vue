<template>
  <AppLayout>
    <Head title="Financial Statement" />
    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Extrato</h1>
        <div class="flex gap-3">
          <button @click="showStatistics = !showStatistics"
            class="px-4 py-2 rounded cursor-pointer flex items-center justify-center transition-colors"
            :class="showStatistics ? 'bg-white hover:bg-neutral-100 text-black' : 'bg-blue-600 hover:bg-blue-700 text-white'"
            title="Mostrar/Ocultar Estatísticas">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
              stroke="currentColor" class="w-5 h-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
            </svg>
          </button>
        </div>
      </div>

      <!-- Statistics -->
      <div v-show="showStatistics" class="mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Total de Transações</h3>
            <p class="text-2xl font-bold text-neutral-100">{{ statistics.totalCount }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Faturas</h3>
            <p class="text-2xl font-bold text-blue-500">{{ statistics.incomeCount }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Despesas</h3>
            <p class="text-2xl font-bold text-red-500">{{ statistics.expenseCount }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Total de Renda</h3>
            <p class="text-xl font-bold text-green-500">{{ formatCurrency(summary.totalIncome) }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Total de Despesas</h3>
            <p class="text-xl font-bold text-red-500">{{ formatCurrency(summary.totalExpense) }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Saldo</h3>
            <p :class="['text-xl font-bold', summary.balance >= 0 ? 'text-green-500' : 'text-red-500']">
              {{ formatCurrency(summary.balance) }}
            </p>
          </div>
        </div>
      </div>

      <!-- Filters -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
        <div class="w-full flex flex-col sm:flex-row sm:items-center gap-3 sm:flex-1">
          <select v-model="filters.perPage" @change="applyFilters"
            class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
            :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }">
            <option value="10">10</option>
            <option value="25" selected>25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="0">Todos</option>
          </select>

          <div class="relative w-full sm:flex-1">
            <input v-model="filters.q" @keyup.enter="applyFilters" placeholder="Buscar"
              class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border"
              :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }" />
          </div>
        </div>

        <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <select v-model="filters.type"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="applyFilters">
            <option value="">Todos os Tipos</option>
            <option value="invoice">Fatura</option>
            <option value="expense">Despesa</option>
          </select>

          <DateRangePicker v-model:model-date-start="filters.dateStart" v-model:model-date-end="filters.dateEnd"
            @apply="applyFilters" />
        </div>
      </div>

      <!-- Statement Table -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">ID
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Tipo
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-right text-xs md:text-sm font-semibold text-neutral-300">Valor
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <template v-if="statements.length > 0">
                <tr v-for="item in statements" :key="`${item.type}-${item.id}`" 
                  class="hover:bg-neutral-700">
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">#{{ item.id }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDate(item.date)
                  }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                    <span :class="getTypeClass(item.type)">{{ getTypeLabel(item.type) }}</span>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-right font-semibold" 
                    :class="item.type === 'invoice' ? 'text-green-400' : 'text-red-400'">
                    {{ item.type === 'invoice' ? '+' : '-' }}{{ formatCurrency(item.amount) }}</td>
                </tr>
              </template>
              <tr v-else>
                <td colspan="4" class="px-4 py-8 text-center text-neutral-400">Nenhuma transação encontrada</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="meta.last_page > 1 && parseInt(filters.perPage) > 0" class="mt-4 flex justify-center">
        <PaginationControl :meta="meta" @pagechange="changePage" />
      </div>
    </section>
  </AppLayout>
</template>

<script setup>
import AppLayout from '@/layouts/AppLayout.vue'
import DateRangePicker from '@/components/DateRangePicker.vue'
import { Head, usePage } from '@inertiajs/vue3'
import { ref, computed, onMounted, defineAsyncComponent } from 'vue'

const page = usePage()
const PaginationControl = defineAsyncComponent(() => import('@/components/PaginationControl.vue'))

const statements = ref([])
const loading = ref(false)
const showStatistics = ref(false)
const meta = ref({
  current_page: 1,
  last_page: 1,
  per_page: 25,
  total: 0,
})

const route = useRoute()

const filters = ref({
  q: '',
  perPage: '25',
  type: '',
  dateStart: new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0],
  dateEnd: new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0).toISOString().split('T')[0],
  page: 1,
})

// Initialize with query parameters if available
onMounted(() => {
  const params = new URLSearchParams(window.location.search)
  if (params.has('start_date')) {
    filters.value.dateStart = params.get('start_date')
  }
  if (params.has('end_date')) {
    filters.value.dateEnd = params.get('end_date')
  }
  if (params.has('type')) {
    filters.value.type = params.get('type')
  }
  if (params.has('q')) {
    filters.value.q = params.get('q')
  }
  if (params.has('per_page')) {
    filters.value.perPage = params.get('per_page')
  }
  if (params.has('page')) {
    filters.value.page = parseInt(params.get('page'))
  }
  fetchStatement()
})

const summary = computed(() => {
  const totalIncome = statements.value
    .filter(item => item.type === 'invoice')
    .reduce((sum, item) => sum + item.amount, 0)
  
  const totalExpense = statements.value
    .filter(item => item.type === 'expense')
    .reduce((sum, item) => sum + item.amount, 0)

  return {
    totalIncome,
    totalExpense,
    balance: totalIncome - totalExpense,
    incomeCount: statements.value.filter(item => item.type === 'invoice').length,
    expenseCount: statements.value.filter(item => item.type === 'expense').length,
    totalCount: statements.value.length,
  }
})

const statistics = computed(() => {
  return {
    incomeCount: meta.value.total ? statements.value.filter(item => item.type === 'invoice').length : 0,
    expenseCount: meta.value.total ? statements.value.filter(item => item.type === 'expense').length : 0,
    totalCount: meta.value.total || 0,
  }
})

function formatCurrency(value) {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value)
}

function formatDate(dateString) {
  return new Date(dateString).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric'
  })
}

function getTypeLabel(type) {
  return type === 'invoice' ? 'Fatura' : 'Despesa'
}

function getTypeClass(type) {
  if (type === 'invoice') {
    return 'px-2 py-1 bg-blue-900/50 text-blue-400 rounded'
  }
  return 'px-2 py-1 bg-red-900/50 text-red-400 rounded'
}

async function applyFilters() {
  filters.value.page = 1
  await fetchStatement()
}

async function fetchStatement() {
  loading.value = true
  try {
    const params = new URLSearchParams()
    if (filters.value.q) params.append('q', filters.value.q)
    if (filters.value.type) params.append('type', filters.value.type)
    if (filters.value.dateStart) params.append('start_date', filters.value.dateStart)
    if (filters.value.dateEnd) params.append('end_date', filters.value.dateEnd)
    if (parseInt(filters.value.perPage) > 0) {
      params.append('per_page', filters.value.perPage)
      params.append('page', filters.value.page)
    }

    const url = `/admin/finances/statement/json?${params.toString()}`
    console.log('📡 Fetching:', url)
    console.log('📅 Date filters:', { start: filters.value.dateStart, end: filters.value.dateEnd })
    
    const response = await fetch(url, {
      method: 'GET',
      headers: {
        'Accept': 'application/json',
      }
    })
    
    console.log('📊 Response Status:', response.status)
    
    if (!response.ok) {
      console.error('❌ HTTP Error:', response.status, response.statusText)
      throw new Error(`HTTP Error: ${response.status}`)
    }
    
    const data = await response.json()
    console.log('📥 Data received:', data)
    
    if (data.data) {
      statements.value = data.data
      meta.value = {
        current_page: data.current_page || 1,
        last_page: data.last_page || 1,
        per_page: data.per_page || 25,
        total: data.total || 0,
      }
      console.log('✅ Statements loaded:', statements.value.length)
    } else {
      statements.value = data || []
      console.warn('⚠️ No data field in response')
    }
  } catch (error) {
    console.error('❌ Error fetching statement:', error)
    statements.value = []
  } finally {
    loading.value = false
  }
}

function changePage(page) {
  filters.value.page = page
  fetchStatement()
}

function goToInvoice(invoiceId) {
  window.location.href = `/admin/invoices/${invoiceId}`
}
</script>
