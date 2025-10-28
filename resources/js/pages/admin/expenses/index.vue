<template>
  <AppLayout>
    <Head title="Despesas" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Despesas</h1>
        <button 
          @click="goToCreate" 
          class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded cursor-pointer"
        >
          Nova Despesa
        </button>
      </div>

      <!-- Estatísticas -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-neutral-800 p-4 rounded-lg">
          <h3 class="text-sm text-neutral-400 mb-1">Total de Despesas</h3>
          <p class="text-2xl font-bold text-neutral-100">{{ statistics.total }}</p>
        </div>
        <div class="bg-neutral-800 p-4 rounded-lg">
          <h3 class="text-sm text-neutral-400 mb-1">Pendentes</h3>
          <p class="text-2xl font-bold text-yellow-500">{{ statistics.pending }}</p>
        </div>
        <div class="bg-neutral-800 p-4 rounded-lg">
          <h3 class="text-sm text-neutral-400 mb-1">Pagas</h3>
          <p class="text-2xl font-bold text-green-500">{{ statistics.paid }}</p>
        </div>
        <div class="bg-neutral-800 p-4 rounded-lg">
          <h3 class="text-sm text-neutral-400 mb-1">Atrasadas</h3>
          <p class="text-2xl font-bold text-red-500">{{ statistics.overdue }}</p>
        </div>
      </div>

      <!-- Valores -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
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

      <!-- Filtros -->
      <div class="bg-neutral-800 p-4 rounded-lg mb-4">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
          <input 
            v-model="filters.q"
            type="text"
            placeholder="Buscar..."
            class="p-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600"
            @input="search"
          />
          
          <select 
            v-model="filters.status"
            class="p-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600"
            @change="search"
          >
            <option value="">Todos os Status</option>
            <option value="pendente">Pendente</option>
            <option value="pago">Pago</option>
            <option value="cancelado">Cancelado</option>
            <option value="reembolso">Reembolso</option>
          </select>

          <select 
            v-model="filters.type"
            class="p-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600"
            @change="search"
          >
            <option value="">Todos os Tipos</option>
            <option value="fixa">Fixa</option>
            <option value="variável">Variável</option>
          </select>

          <input 
            v-model="filters.dateStart"
            type="date"
            class="p-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600"
            @change="search"
          />

          <input 
            v-model="filters.dateEnd"
            type="date"
            class="p-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600"
            @change="search"
          />
        </div>
      </div>

      <!-- Tabela de Despesas -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Data</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Título</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Status</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Tipo</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Categoria</th>
                <th class="px-4 py-3 text-right text-sm font-semibold text-neutral-300">Valor</th>
                <th class="px-4 py-3 text-center text-sm font-semibold text-neutral-300">Ações</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <tr 
                v-for="expense in expenses.data" 
                :key="expense.id"
                class="hover:bg-neutral-700 cursor-pointer"
                @click="goToView(expense.id)"
              >
                <td class="px-4 py-3 text-sm text-neutral-300">
                  {{ expense.payment_limit_date_formatted || '-' }}
                </td>
                <td class="px-4 py-3 text-sm text-neutral-100">
                  {{ expense.name }}
                </td>
                <td class="px-4 py-3 text-sm">
                  <span :class="getStatusClass(expense.status)">
                    {{ getStatusLabel(expense.status) }}
                  </span>
                </td>
                <td class="px-4 py-3 text-sm text-neutral-300">
                  {{ expense.type }}
                </td>
                <td class="px-4 py-3 text-sm text-neutral-300">
                  {{ expense.category?.name || '-' }}
                </td>
                <td class="px-4 py-3 text-sm text-right font-semibold text-neutral-100">
                  {{ expense.value_formatted }}
                </td>
                <td class="px-4 py-3 text-sm text-center">
                  <button 
                    @click.stop="goToView(expense.id)"
                    class="text-blue-400 hover:text-blue-300"
                  >
                    Ver
                  </button>
                </td>
              </tr>
              <tr v-if="expenses.data.length === 0">
                <td colspan="7" class="px-4 py-8 text-center text-neutral-400">
                  Nenhuma despesa encontrada
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Paginação -->
        <div v-if="expenses.meta.last_page > 1" class="px-4 py-3 bg-neutral-700 flex justify-between items-center">
          <div class="text-sm text-neutral-300">
            Mostrando {{ expenses.meta.from }} a {{ expenses.meta.to }} de {{ expenses.meta.total }} despesas
          </div>
          <div class="flex gap-2">
            <button 
              v-for="page in pages" 
              :key="page"
              @click="changePage(page)"
              class="px-3 py-1 rounded text-sm"
              :class="page === expenses.meta.current_page 
                ? 'bg-blue-600 text-white' 
                : 'bg-neutral-600 text-neutral-300 hover:bg-neutral-500'"
            >
              {{ page }}
            </button>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import type { Expense, ExpenseStatistics, PaginatedResponse } from '@/types'

const page = usePage()
const props = page.props as any

const expenses = ref<PaginatedResponse<Expense>>(props.expenses || { data: [], meta: { current_page: 1, last_page: 1, total: 0, per_page: 10, from: 0, to: 0 } })
const statistics = ref<ExpenseStatistics>(props.statistics || { total: 0, pending: 0, paid: 0, overdue: 0, total_value: 0, pending_value: 0, paid_value: 0, month_total: 0, month_paid: 0 })

const filters = ref({
  q: props.filters?.q || '',
  status: props.filters?.status || '',
  type: props.filters?.type || '',
  dateStart: props.filters?.dateStart || '',
  dateEnd: props.filters?.dateEnd || '',
  perPage: props.filters?.perPage || 10,
})

const pages = computed(() => {
  const total = expenses.value.meta.last_page
  const current = expenses.value.meta.current_page
  const pages = []
  
  for (let i = 1; i <= total; i++) {
    if (i === 1 || i === total || (i >= current - 2 && i <= current + 2)) {
      pages.push(i)
    }
  }
  
  return pages
})

function search() {
  router.get('/admin/expenses', filters.value, {
    preserveState: true,
    preserveScroll: true,
  })
}

function changePage(page: number) {
  router.get('/admin/expenses', { ...filters.value, page }, {
    preserveState: true,
    preserveScroll: true,
  })
}

function goToCreate() {
  router.visit('/admin/expenses/create')
}

function goToView(id: number) {
  router.visit(`/admin/expenses/${id}/view`)
}

function getStatusClass(status: string): string {
  const classes = {
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'reembolso': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
  }
  return classes[status as keyof typeof classes] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

function getStatusLabel(status: string): string {
  const labels = {
    'pendente': 'Pendente',
    'pago': 'Pago',
    'cancelado': 'Cancelado',
    'reembolso': 'Reembolso',
  }
  return labels[status as keyof typeof labels] || status
}

function formatCurrency(value: number): string {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value)
}
</script>
