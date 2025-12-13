<template>
  <AppLayout>

    <Head title="Despesas" />

    <section class="p-4 md:p-6">
      <!-- flash handled centrally by AppLayout -->

      <!-- Header com título e botões -->
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Despesas</h1>

        <div class="flex gap-3">
          <!-- Botão de Gráfico/Estatísticas -->
          <button @click="showStatistics = !showStatistics"
            class="px-4 py-2 rounded cursor-pointer flex items-center justify-center transition-colors" :class="showStatistics
              ? 'bg-white hover:bg-neutral-100 text-black'
              : 'bg-blue-600 hover:bg-blue-700 text-white'" title="Mostrar/Ocultar Estatísticas">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
              stroke="currentColor" class="w-5 h-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
            </svg>
          </button>

          <!-- Botão Nova Despesa -->
          <button @click="goToCreate"
            class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors">
            Novo
          </button>
        </div>
      </div>

      <!-- Estatísticas (ocultas por padrão) -->
      <div v-show="showStatistics" class="mb-6">
        <!-- Todas as estatísticas em uma única linha -->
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

      <!-- Filtros -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
        <!-- left: select + input (take available space) -->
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

        <!-- Lado Direito: Filtros -->
        <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <!-- Filtro Status -->
          <select v-model="filters.status"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search">
            <option value="">Todos os status</option>
            <option value="atrasado">Atrasado</option>
            <option value="pending">Pendente</option>
            <option value="partial">Parcial</option>
            <option value="paid">Pago</option>
            <option value="canceled">Cancelado</option>
            <option value="refund">Reembolso</option>
          </select>

          <!-- Filtro Tipo -->
          <select v-model="filters.type"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search">
            <option value="">Todos os tipos</option>
            <option value="fixa">Fixa</option>
            <option value="variável">Variável</option>
          </select>

          <!-- Seletor de Período com Calendário Customizado -->
          <DateRangePicker v-model:model-date-start="filters.dateStart" v-model:model-date-end="filters.dateEnd"
            @apply="search(true)" />
        </div>
      </div>

      <!-- Tabela de Despesas -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Título
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Status
                </th>
                <th
                  class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">
                  Tipo</th>
                <th
                  class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">
                  Categoria</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-right text-xs md:text-sm font-semibold text-neutral-300">Valor
                </th>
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
                    <div v-if="expense.client">
                      <div class="font-bold text-white">{{ expense.client?.name }}</div>
                      <div class="text-xs text-neutral-400">{{ expense.name }}</div>
                    </div>

                    <div v-else-if="expense.lead">
                      <div class="font-bold text-yellow-500">{{ expense.lead?.name }} (Lead)</div>
                      <div class="text-xs text-neutral-400">{{ expense.name }}</div>
                    </div>

                    <div v-else>
                      {{ expense.name }}
                    </div>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                    <span :class="expense.is_overdue ? overdueClass : getStatusClass(expense.status_label || expense.status)">
                      {{ expense.is_overdue ? 'Atrasado' : getStatusLabel(expense.status_label || expense.status || '') }}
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
                    <div v-if="expense.status !== 'canceled'" class="relative inline-block text-left">
                      <!-- Trigger: three dots -->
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
                  Nenhuma despesa encontrada
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Paginação (fora da tabela) -->
      <div v-if="expenses.meta.last_page > 1" class="mt-4 flex justify-center">
        <div class="flex flex-col items-center gap-3">
          <!-- Controles de navegação -->
          <div class="flex items-center gap-2">
            <!-- Botão Anterior -->
            <button @click="changePage(expenses.meta.current_page - 1)" :disabled="expenses.meta.current_page === 1"
              class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600 disabled:border-neutral-700"
              :class="expenses.meta.current_page === 1
                ? 'text-neutral-500'
                : 'text-neutral-300 hover:bg-neutral-700'" title="Anterior">
              «
            </button>

            <!-- Números das páginas -->
            <div class="flex gap-2">
              <button v-for="page in paginationPages" :key="page" @click="changePage(page)"
                class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium" :class="page === expenses.meta.current_page
                  ? 'bg-blue-600 text-white'
                  : 'bg-transparent border border-neutral-600 text-neutral-300 hover:bg-neutral-700'">
                {{ page }}
              </button>
            </div>

            <!-- Botão Próximo -->
            <button @click="changePage(expenses.meta.current_page + 1)"
              :disabled="expenses.meta.current_page === expenses.meta.last_page"
              class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600 disabled:border-neutral-700"
              :class="expenses.meta.current_page === expenses.meta.last_page
                ? 'text-neutral-500'
                : 'text-neutral-300 hover:bg-neutral-700'" title="Próximo">
              »
            </button>
          </div>

          <!-- Texto centralizado abaixo -->
          <div class="text-xs md:text-sm text-neutral-300 text-center">
            Mostrando {{ expenses.meta.from }}-{{ expenses.meta.to }} de {{ expenses.meta.total }} registros
          </div>
        </div>
      </div>

      <!-- Teleported actions menu to avoid clipping/scroll issues -->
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
              <button v-if="currentExpense && canDelete(currentExpense)"
                @click="confirmDelete(currentExpense.id); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-red-300 hover:bg-red-700/30">Deletar</button>
            </div>
          </div>
        </div>
      </teleport>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import DateRangePicker from '@/components/DateRangePicker.vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
const page = usePage();

const showStatistics = ref(false);
const expenses = computed(() => (page.props as any).expenses || { data: [], meta: { current_page: 1, last_page: 1, total: 0, per_page: 10, from: 0, to: 0 } });
const statistics = computed(() => (page.props as any).statistics || { total: 0, pending: 0, paid: 0, overdue: 0, total_value: 0, pending_value: 0, paid_value: 0, month_total: 0, month_paid: 0 });

// flash success is shown centrally by AppLayout; no local flash banner here


const initFilters = (page.props as any).filters || {}
const filters = ref({
  q: initFilters.q || '',
  status: initFilters.status || '',
  type: initFilters.type || '',
  dateStart: initFilters.dateStart || '',
  dateEnd: initFilters.dateEnd || '',
  perPage: initFilters.perPage || 10,
});


// Sincroniza filtros com props.filters sempre que a página muda, sem sobrescrever o objeto inteiro
watch(() => (page.props as any).filters, (newFilters) => {
  if (newFilters) {
    Object.keys(filters.value).forEach((key) => {
      if (key in newFilters) {
        // @ts-ignore
        filters.value[key] = newFilters[key] || '';
      }
    });
  }
});


const hasInitialDates = computed(() => (page.props as any).filters?.dateStart && (page.props as any).filters?.dateEnd);

// Se não há datas iniciais do backend, aplica as datas padrão do componente
watch([() => filters.value.dateStart, () => filters.value.dateEnd], ([start, end]) => {
  // Só aplica se as datas mudaram e temos ambas
  if (start && end && !hasInitialDates.value) {
    // Pequeno delay para garantir que o componente está montado
    setTimeout(() => {
      if (filters.value.dateStart && filters.value.dateEnd) {
        search()
      }
    }, 100)
  }
}, { immediate: false })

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

// Páginas para a paginação estilo navegador
const paginationPages = computed(() => {
  const total = expenses.value.meta.last_page
  const current = expenses.value.meta.current_page
  const pages: number[] = []

  // Mostra no máximo 5 páginas
  const maxPages = 5
  let start = Math.max(1, current - Math.floor(maxPages / 2))
  const end = Math.min(total, start + maxPages - 1)

  // Ajusta o início se estiver muito no final
  if (end - start < maxPages - 1) {
    start = Math.max(1, end - maxPages + 1)
  }

  for (let i = start; i <= end; i++) {
    pages.push(i)
  }

  return pages
})

// Debounced search to avoid flooding requests while typing
let searchTimer: number | undefined

function buildQuery() {
  // Remove chaves vazias para não "colar" filtros zerados na URL
  const data: Record<string, any> = {}
  const f = filters.value as Record<string, any>
  // Sempre manter perPage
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
    router.get('/admin/expenses', { ...buildQuery(), page: 1 }, {
      preserveState: false,
      preserveScroll: true,
      replace: true,
    })
  }
  if (immediate) return run()
  // pequeno debounce p/ digitação
  searchTimer = window.setTimeout(run, 200)
}

function changePage(page: number) {
  router.get('/admin/expenses', { ...buildQuery(), page }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
  })
}

function goToCreate() {
  router.visit('/admin/expenses/create')
}

function goToView(id: number) {
  router.visit(`/admin/expenses/${id}/view`)
}

// Actions dropdown (teleport) state
const openMenuId = ref<number | null>(null)
const currentExpense = ref<any | null>(null)
const menuTop = ref(0)
const menuLeft = ref(0)
const menuRef = ref<HTMLElement | null>(null)
const MENU_WIDTH = 176 // w-44

// Posição igual ao team.vue: menu logo abaixo do mouse, alinhado à direita do botão
function positionMenu(rect: DOMRect) {
  const dropdownOffset = 4;
  let top = rect.bottom + window.scrollY + dropdownOffset;
  let left = rect.right + window.scrollX - MENU_WIDTH;

  // Clamp para não sair da tela
  const minLeft = window.scrollX + 4;
  const maxLeft = window.scrollX + window.innerWidth - MENU_WIDTH - 4;
  left = Math.min(Math.max(left, minLeft), maxLeft);

  // Flip para cima se não couber
  const el = menuRef.value;
  const height = el?.offsetHeight || 200;
  if (top + height > window.scrollY + window.innerHeight) {
    top = rect.top + window.scrollY - height - dropdownOffset;
    if (top < window.scrollY + 4) {
      top = Math.min(rect.bottom + window.scrollY + dropdownOffset, window.scrollY + window.innerHeight - height - 4);
    }
  }

  menuLeft.value = left;
  menuTop.value = top;
}
// ...existing code...

function toggleMenu(expense: any, e: MouseEvent) {
  if (openMenuId.value === expense.id) {
    closeMenu()
    return
  }
  currentExpense.value = expense
  openMenuId.value = expense.id

  const target = e.currentTarget as HTMLElement
  const rect = target.getBoundingClientRect()
  // Position after DOM paints the menu so we can measure height and flip if needed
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
  // Close if user scrolls any container or resizes to avoid misplaced menu
  window.addEventListener('scroll', onWindowChange, true)
  window.addEventListener('resize', onWindowChange)
})
onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeyDown)
  window.removeEventListener('scroll', onWindowChange, true)
  window.removeEventListener('resize', onWindowChange)
})

function canPay(expense: any): boolean {
  return expense.status === 'pending' || !!expense.is_overdue
}
function showReceipt(expense: any): boolean {
  return expense.status === 'paid' || expense.status === 'refund'
}
function canDelete(expense: any): boolean {
  // Evita oferecer deletar quando sabemos que não é permitido
  return expense.status !== 'paid' && !expense.is_parcel && !expense.parent_expense_id
}
function goToAddPayment(id: number) {
  // Vai para a tela de visualização e abre o modal de pagamento
  router.visit(`/admin/expenses/${id}/view?payment=1`)
}
function goToEdit(id: number) {
  router.visit(`/admin/expenses/${id}/edit`)
}
function openReceipt(expense: any) {
  if (expense.file_url) {
    window.open(expense.file_url, '_blank')
  } else {
    router.visit(`/admin/expenses/${expense.id}/view?tab=payments`)
  }
}
function confirmDelete(id: number) {
  if (confirm('Tem certeza que deseja excluir esta despesa?')) {
    router.delete(`/admin/expenses/${id}`,
      {
        preserveScroll: true,
        onSuccess: () => {
          // Recarrega a listagem mantendo filtros e página atuais, com atualização parcial
          changePage(expenses.value.meta.current_page)
        },
        onError: () => {
          // Nada extra aqui: mensagens amigáveis vêm do backend via flash errors
        },
      }
    )
  }
}

function getStatusClass(status: string): string {
  const classes = {
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'partial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    'parcial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    // ➡️ ADICIONAR CLASSE PARA STATUS SOLICITADO
    'requested': 'px-2 py-1 rounded bg-blue-800/50 text-blue-300',
    'solicitada': 'px-2 py-1 rounded bg-blue-800/50 text-blue-300',
    // ➡️ ADICIONAR CLASSE PARA STATUS AGUARDANDO (se necessário, ou use o pending)
    'waiting': 'px-2 py-1 rounded bg-orange-800/50 text-orange-300',
    'aguardando pagamento': 'px-2 py-1 rounded bg-orange-800/50 text-orange-300',

    'paid': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'canceled': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'refund': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'reembolso': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
  }
  return classes[status as keyof typeof classes] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

function getStatusLabel(status: string): string {
  const statusMap: Record<string, string> = {
    'pending': 'Pendente',
    'paid': 'Pago',
    'canceled': 'Cancelado',
    'refund': 'Reembolso',
    'partial': 'Parcial',
    // ➡️ ADICIONAR TRADUÇÕES
    'requested': 'Solicitada',
    'waiting': 'Aguardando Pagamento',

    // Fallback para valores em português também (compatibilidade)
    'pendente': 'Pendente',
    'pago': 'Pago',
    'cancelado': 'Cancelado',
    'reembolso': 'Reembolso',
    'parcial': 'Parcial',
    'solicitada': 'Solicitada',
    'aguardando pagamento': 'Aguardando Pagamento',
  }
  return statusMap[status] || status
}

const overdueClass = 'px-2 py-1 rounded bg-red-900/60 text-red-300 border border-red-600/40'

function formatCurrency(value: number): string {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(value)
}
</script>
