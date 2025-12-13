<template>
  <AppLayout>

    <Head :title="`Despesas — ${user?.first_name || ''} ${user?.last_name || ''}`" />

    <CollaboratorLayout :collaborator="user" current="expenses">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <!-- Header -->
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Despesas</h1>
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
            <button @click="goToCreate"
              class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors">
              Novo
            </button>
          </div>
        </div>

        <!-- Statistics -->
        <div v-show="showStatistics" class="mb-6">
          <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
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

        <!-- Filters -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
          <div class="w-full sm:flex sm:items-center gap-3 sm:flex-1">
            <select v-model="filters.perPage" @change="search"
              class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
              :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }">
              <option value="10">10</option>
              <option value="25">25</option>
              <option value="50">50</option>
              <option value="100">100</option>
            </select>

            <div class="relative w-full sm:flex-1 hidden sm:block">
              <input v-model="filters.q" @input="search" placeholder="Pesquisar"
                class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border"
                :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }" />
            </div>
          </div>

          <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <select v-model="filters.status"
              class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
              style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search">
              <option value="">Todos os status</option>
              <option value="atrasado">Atrasado</option>
              <option value="pendente">Pendente</option>
              <option value="pago">Pago</option>
              <option value="cancelado">Cancelado</option>
              <option value="reembolso">Reembolso</option>
            </select>

            <select v-model="filters.type"
              class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
              style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search">
              <option value="">Todos os tipos</option>
              <option value="fixa">Fixa</option>
              <option value="variável">Variável</option>
            </select>

            <DateRangePicker v-model:model-date-start="filters.dateStart" v-model:model-date-end="filters.dateEnd"
              @apply="search(true)" />
          </div>
        </div>

        <!-- Table -->
        <div class="bg-neutral-800 rounded-lg overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead class="bg-neutral-700">
                <tr>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data
                  </th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">
                    Título</th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">
                    Status</th>
                  <th
                    class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">
                    Tipo</th>
                  <th
                    class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">
                    Categoria</th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-right text-xs md:text-sm font-semibold text-neutral-300">
                    Valor</th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-center text-xs md:text-sm font-semibold text-neutral-300">
                    Ações</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-neutral-700">
                <template v-if="expenses.data && expenses.data.length > 0">
                  <tr v-for="expense in expenses.data" :key="expense.id" class="hover:bg-neutral-700 cursor-pointer"
                    @click="goToView(expense.id)">
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">
                      {{ expense.payment_limit_date_formatted || '-' }}
                    </td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">
                      {{ expense.name }}
                    </td>
                    <!-- <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                      <span :class="expense.is_overdue ? overdueClass : getStatusClass(expense.status)">
                        {{ expense.is_overdue ? 'Atrasado' : getStatusLabel(expense.status) }}
                      </span>
                    </td> -->
                    <td class="px-4 py-3">
                      <span :class="getStatusClass(expense.status)">
                        {{ getStatusLabel(expense.status) }}
                      </span>
                    </td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">
                      {{ expense.type }}
                    </td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">
                      {{ expense.category?.name || '-' }}
                    </td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-right font-semibold text-neutral-100">
                      {{ expense.value_formatted }}
                    </td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-center">
                      <div v-if="expense.status !== 'cancelado'" class="relative inline-block text-left">
                        <button @click.stop="toggleMenu(expense, $event)"
                          class="px-2 py-1 rounded hover:bg-neutral-600 focus:outline-none" title="Ações">
                          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                            class="w-5 h-5 text-neutral-300 transform rotate-90">
                            <path
                              d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM18 10a2 2 0 11-4 0 2 2 0 014 0z" />
                          </svg>
                        </button>
                      </div>
                    </td>
                  </tr>
                </template>
                <tr v-else>
                  <td colspan="7" class="px-4 py-8 text-center text-neutral-400">
                    Nenhuma despesa encontrada para este colaborador
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="expenses.meta.last_page > 1" class="mt-4 flex justify-center">
          <div class="flex flex-col items-center gap-3">
            <div class="flex items-center gap-2">
              <button @click="changePage(expenses.meta.current_page - 1)" :disabled="expenses.meta.current_page === 1"
                class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600 disabled:border-neutral-700"
                :class="expenses.meta.current_page === 1 ? 'text-neutral-500' : 'text-neutral-300 hover:bg-neutral-700'"
                title="Anterior">
                «
              </button>

              <div class="flex gap-2">
                <button v-for="page in paginationPages" :key="page" @click="changePage(page)"
                  class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium"
                  :class="page === expenses.meta.current_page ? 'bg-blue-600 text-white' : 'bg-transparent border border-neutral-600 text-neutral-300 hover:bg-neutral-700'">
                  {{ page }}
                </button>
              </div>

              <button @click="changePage(expenses.meta.current_page + 1)"
                :disabled="expenses.meta.current_page === expenses.meta.last_page"
                class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600 disabled:border-neutral-700"
                :class="expenses.meta.current_page === expenses.meta.last_page ? 'text-neutral-500' : 'text-neutral-300 hover:bg-neutral-700'"
                title="Próximo">
                »
              </button>
            </div>

            <div class="text-xs md:text-sm text-neutral-300 text-center">
              Mostrando {{ expenses.meta.from }}-{{ expenses.meta.to }} de {{ expenses.meta.total }} registros
            </div>
          </div>
        </div>

        <!-- Teleported actions menu -->
        <teleport to="body">
          <div v-show="openMenuId !== null" class="fixed inset-0 z-[60]" @click="closeMenu">
            <div @click.stop ref="menuRef"
              class="absolute w-44 origin-top-right rounded-md bg-neutral-800 border border-neutral-700 shadow-lg"
              :style="{ top: menuTop + 'px', left: menuLeft + 'px' }">
              <div class="py-1">
                <button v-if="currentExpense" @click="goToView(currentExpense.id); closeMenu()"
                  class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Ver</button>
                <button v-if="currentExpense" @click="goToEdit(currentExpense.id); closeMenu()"
                  class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Editar</button>
                <button v-if="currentExpense && canPay(currentExpense)"
                  @click="goToAddPayment(currentExpense.id); closeMenu()"
                  class="block w-full text-left px-4 py-2 text-sm text-green-300 hover:bg-green-700/30">Pagamento</button>
                <button v-if="currentExpense && showReceipt(currentExpense)"
                  @click="openReceipt(currentExpense); closeMenu()"
                  class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Comprovante</button>
                <button v-if="currentExpense" @click="confirmDelete(currentExpense.id); closeMenu()"
                  class="block w-full text-left px-4 py-2 text-sm text-red-300 hover:bg-red-700/30">Deletar</button>
              </div>
            </div>
          </div>
        </teleport>
      </section>
    </CollaboratorLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import CollaboratorLayout from '@/components/CollaboratorLayout.vue'
import DateRangePicker from '@/components/DateRangePicker.vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { useToast } from 'vue-toastification'

const page = usePage()
const toast = useToast()
const user = computed(() => (page.props as any).user || null)
const expenses = computed(() => (page.props as any).expenses || { data: [], meta: { current_page: 1, last_page: 1, total: 0, per_page: 10, from: 0, to: 0 } })
const statistics = computed(() => (page.props as any).statistics || { total: 0, pending: 0, paid: 0, overdue: 0, total_value: 0, pending_value: 0, paid_value: 0 })

const showStatistics = ref(false)

const initFilters = (page.props as any).filters || {}
const filters = ref({
  q: initFilters.q || '',
  status: initFilters.status || '',
  type: initFilters.type || '',
  dateStart: initFilters.dateStart || '',
  dateEnd: initFilters.dateEnd || '',
  perPage: initFilters.perPage || 10,
})

watch(() => (page.props as any).filters, (newFilters) => {
  if (newFilters) {
    filters.value.q = newFilters.q || ''
    filters.value.status = newFilters.status || ''
    filters.value.type = newFilters.type || ''
    filters.value.dateStart = newFilters.dateStart || ''
    filters.value.dateEnd = newFilters.dateEnd || ''
    filters.value.perPage = newFilters.perPage || 10
  }
}, { immediate: true })

const paginationPages = computed(() => {
  const total = expenses.value.meta.last_page
  const current = expenses.value.meta.current_page
  const pages: number[] = []
  const maxPages = 5
  let start = Math.max(1, current - Math.floor(maxPages / 2))
  const end = Math.min(total, start + maxPages - 1)
  if (end - start < maxPages - 1) {
    start = Math.max(1, end - maxPages + 1)
  }
  for (let i = start; i <= end; i++) pages.push(i)
  return pages
})

let searchTimer: number | undefined

function buildQuery() {
  const data: Record<string, any> = {}
  const f = filters.value as Record<string, any>
  if (f.perPage) data.perPage = f.perPage
  if (f.q && String(f.q).trim() !== '') data.q = String(f.q).trim()
  if (f.status && String(f.status).trim() !== '') data.status = String(f.status).trim()
  if (f.type && String(f.type).trim() !== '') data.type = String(f.type).trim()
  if (f.dateStart) data.dateStart = f.dateStart
  if (f.dateEnd) data.dateEnd = f.dateEnd
  return data
}

function search(...args: any[]) {
  const immediate = args[0] === true
  if (searchTimer) window.clearTimeout(searchTimer)
  const run = () => {
    router.get(`/admin/collaborators/${user.value.id}/expenses`, { ...buildQuery(), page: 1 }, {
      preserveState: false,
      preserveScroll: true,
      replace: true,
      only: ['expenses', 'statistics', 'filters']
    })
  }
  if (immediate) return run()
  searchTimer = window.setTimeout(run, 200)
}

function changePage(pageNumber: number) {
  router.get(`/admin/collaborators/${user.value.id}/expenses`, { ...buildQuery(), page: pageNumber }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
    only: ['expenses', 'statistics', 'filters']
  })
}

function goToView(id: number) { router.visit(`/admin/expenses/${id}/view`) }
function goToCreate() { router.visit('/admin/expenses/create') }

// Actions dropdown state
const openMenuId = ref<number | null>(null)
const currentExpense = ref<any | null>(null)
const menuTop = ref(0)
const menuLeft = ref(0)
const menuRef = ref<HTMLElement | null>(null)
const MENU_WIDTH = 176

function positionMenu(rect: DOMRect) {
  const dropdownOffset = 4
  let top = rect.bottom + window.scrollY + dropdownOffset
  let left = rect.right + window.scrollX - MENU_WIDTH
  const minLeft = window.scrollX + 4
  const maxLeft = window.scrollX + window.innerWidth - MENU_WIDTH - 4
  left = Math.min(Math.max(left, minLeft), maxLeft)
  const el = menuRef.value
  const height = el?.offsetHeight || 200
  if (top + height > window.scrollY + window.innerHeight) {
    top = rect.top + window.scrollY - height - dropdownOffset
    if (top < window.scrollY + 4) {
      top = Math.min(rect.bottom + window.scrollY + dropdownOffset, window.scrollY + window.innerHeight - height - 4)
    }
  }
  menuLeft.value = left
  menuTop.value = top
}

function toggleMenu(expense: any, e: MouseEvent) {
  if (openMenuId.value === expense.id) return closeMenu()
  currentExpense.value = expense
  openMenuId.value = expense.id
  const target = e.currentTarget as HTMLElement
  const rect = target.getBoundingClientRect()
  nextTick(() => positionMenu(rect))
}

function closeMenu() {
  openMenuId.value = null
  currentExpense.value = null
}

const onKeyDown = (ev: KeyboardEvent) => { if (ev.key === 'Escape') closeMenu() }
const onWindowChange = () => { if (openMenuId.value !== null) closeMenu() }

onMounted(() => {
  document.addEventListener('keydown', onKeyDown)
  window.addEventListener('scroll', onWindowChange, true)
  window.addEventListener('resize', onWindowChange)
})

onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeyDown)
  window.removeEventListener('scroll', onWindowChange, true)
  window.removeEventListener('resize', onWindowChange)
})

function canPay(expense: any): boolean {
  // Support both 'pending' and 'requested' as payable states
  const s = expense.status.toLowerCase()
  return s === 'pendente' || s === 'pending' || s === 'requested' || !!expense.is_overdue
}

function showReceipt(expense: any): boolean {
  const s = expense.status.toLowerCase()
  return s === 'pago' || s === 'paid' || s === 'reembolso' || s === 'refund'
}

function goToAddPayment(id: number) { router.visit(`/admin/expenses/${id}/view?payment=1`) }
function goToEdit(id: number) { router.visit(`/admin/expenses/${id}/edit`) }

function openReceipt(expense: any) {
  if (expense.file_url) {
    window.open(expense.file_url, '_blank')
  } else {
    router.visit(`/admin/expenses/${expense.id}/view?tab=payments`)
  }
}

function confirmDelete(id: number) {
  if (!confirm('Tem certeza que deseja excluir esta despesa?')) return
  router.delete(`/admin/expenses/${id}`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Despesa excluída com sucesso!')
      router.get(`/admin/collaborators/${user.value.id}/expenses`, { ...buildQuery(), page: expenses.value.meta.current_page }, {
        preserveState: false,
        preserveScroll: true,
        replace: true,
        only: ['expenses', 'statistics', 'filters']
      })
    }
  })
}

function getStatusClass(status: string): string {
  const classes: Record<string, string> = {
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',

    // ✅ NEW: Requested status class (Blue)
    'requested': 'px-2 py-1 rounded bg-blue-800/50 text-blue-300',
    'solicitada': 'px-2 py-1 rounded bg-blue-800/50 text-blue-300',

    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'paid': 'px-2 py-1 rounded bg-green-900/50 text-green-400',

    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'canceled': 'px-2 py-1 rounded bg-red-900/50 text-red-400',

    'reembolso': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'refund': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    
    'partial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    'parcial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
  }
  return classes[status.toLowerCase()] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

function getStatusLabel(status: string): string {
  const labels: Record<string, string> = {
    'pendente': 'Pendente',
    'pending': 'Pendente',

    // ✅ NEW: Requested status label
    'requested': 'Solicitada',
    'solicitada': 'Solicitada',

    'pago': 'Pago',
    'paid': 'Pago',

    'cancelado': 'Cancelado',
    'canceled': 'Cancelado',

    'reembolso': 'Reembolso',
    'refund': 'Reembolso',
    
    'partial': 'Parcial',
    'parcial': 'Parcial',
  }
  return labels[status.toLowerCase()] || status
}

// Renaming this function to avoid conflict/confusion, or simply removing it since getStatusLabel now covers it
function getExpenseStatusLabel(status: string) {
  return getStatusLabel(status);
}

const overdueClass = 'px-2 py-1 rounded bg-red-900/60 text-red-300 border border-red-600/40'

function formatCurrency(value: number): string {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
}
</script>