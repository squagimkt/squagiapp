<template>
  <AppLayout>
    <Head title="Pagamentos" />
    
    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Pagamentos</h1>
        
        <div class="flex gap-3">
          <!-- Botão de Gráfico/Estatísticas -->
          <button 
            @click="showStatistics = !showStatistics" 
            class="px-4 py-2 rounded cursor-pointer flex items-center justify-center transition-colors"
            :class="showStatistics 
              ? 'bg-white hover:bg-neutral-100 text-black' 
              : 'bg-blue-600 hover:bg-blue-700 text-white'"
            title="Mostrar/Ocultar Estatísticas"
          >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
            </svg>
          </button>
        </div>
      </div>

      <!-- Estatísticas (ocultas por padrão) -->
      <div v-show="showStatistics" class="mb-6">
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Total de Pagamentos</h3>
            <p class="text-2xl font-bold text-neutral-100">{{ statistics.totalCount }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">PIX</h3>
            <p class="text-2xl font-bold text-green-500">{{ statistics.pixCount || 0 }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Cartão</h3>
            <p class="text-2xl font-bold text-blue-500">{{ statistics.cardCount || 0 }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Outros</h3>
            <p class="text-2xl font-bold text-neutral-300">{{ statistics.otherCount || 0 }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Valor Total</h3>
            <p class="text-xl font-bold text-green-500">{{ formatCurrency(statistics.totalValue) }}</p>
          </div>
        </div>
      </div>

      <!-- Filtros -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
        <!-- left: select + input -->
        <div class="w-full sm:flex sm:items-center gap-3 sm:flex-1">
        <select 
          v-model="filters.perPage"
          @change="search"
          class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
          :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }"
        >
          <option :value="10">10</option>
          <option :value="25">25</option>
          <option :value="50">50</option>
          <option :value="100">100</option>
        </select>

          <div class="relative w-full sm:flex-1 hidden sm:block">
            <input 
              v-model="filters.q"
              @input="debouncedSearch"
              placeholder="Pesquisar" 
              class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border" 
              :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }"
            />
          </div>
        </div>

        <!-- Lado Direito: Filtros -->
        <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <!-- Filtro Método de Pagamento -->
          <select 
            v-model="filters.paymentmethod"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;"
            @change="search"
          >
            <option value="">Todos os métodos</option>
            <option value="pix">PIX</option>
            <option value="cartao">Cartão</option>
            <option value="boleto">Boleto</option>
            <option value="transferencia">Transferência</option>
            <option value="dinheiro">Dinheiro</option>
          </select>

          <!-- Seletor de Período com Calendário Customizado -->
          <DateRangePicker
            v-model:model-date-start="filters.dateStart"
            v-model:model-date-end="filters.dateEnd"
            @apply="search(true)"
          />
        </div>
      </div>

      <!-- Table -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">ID</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Fatura</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-right text-xs md:text-sm font-semibold text-neutral-300">Valor</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Método</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-center text-xs md:text-sm font-semibold text-neutral-300">Ações</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <template v-if="payments.data && payments.data.length > 0">
                <tr 
                  v-for="payment in payments.data" 
                  :key="payment.id"
                  @click="editPayment(payment)"
                  class="hover:bg-neutral-700 cursor-pointer"
                >
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">
                    #{{ payment.id }}
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">
                    <div v-if="payment.invoice?.id">
                      <Link 
                        :href="`/admin/invoices/${payment.invoice.id}/edit`"
                        @click.stop
                        class="font-medium text-white hover:underline focus:underline"
                        title="Abrir fatura"
                      >
                        Fatura #{{ payment.invoice.id }}
                      </Link>
                    </div>
                    <div v-else class="font-medium text-neutral-400">-</div>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-right font-semibold text-neutral-100">
                    {{ formatCurrency(payment.value) }}
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">
                    <span 
                      :class="getPaymentMethodClass(payment.paymentmethod)"
                      class="px-2 py-1 rounded text-xs font-medium"
                    >
                      {{ getPaymentMethodLabel(payment.paymentmethod) }}
                    </span>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">
                    {{ formatDate(payment.date) }}
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-center">
                    <button 
                      @click.stop="toggleMenu(payment, $event)"
                      class="p-1 text-neutral-400 hover:text-neutral-100 transition-colors"
                      title="Ações"
                    >
                      <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                      </svg>
                    </button>
                  </td>
                </tr>
              </template>
              <tr v-else>
                <td colspan="6" class="px-4 py-8 text-center text-neutral-400">Nenhum pagamento encontrado</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Paginação -->
      <div v-if="payments.last_page && payments.last_page > 1" class="mt-4 flex justify-center">
        <div class="flex flex-col items-center gap-3">
          <!-- Controles de navegação -->
          <div class="flex items-center gap-2">
            <!-- Botão Anterior -->
            <button 
              @click="changePage(payments.current_page - 1)"
              :disabled="payments.current_page === 1"
              class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600 disabled:border-neutral-700"
              :class="payments.current_page === 1 
                ? 'text-neutral-500' 
                : 'text-neutral-300 hover:bg-neutral-700'"
              title="Anterior"
            >
              «
            </button>

            <!-- Números das páginas -->
            <div class="flex gap-2">
              <button 
                v-for="page in paginationPages" 
                :key="page"
                @click="changePage(page)"
                class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium"
                :class="page === payments.current_page 
                  ? 'bg-blue-600 text-white' 
                  : 'bg-transparent border border-neutral-600 text-neutral-300 hover:bg-neutral-700'"
              >
                {{ page }}
              </button>
            </div>

            <!-- Botão Próximo -->
            <button 
              @click="changePage(payments.current_page + 1)"
              :disabled="payments.current_page === payments.last_page"
              class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600 disabled:border-neutral-700"
              :class="payments.current_page === payments.last_page 
                ? 'text-neutral-500' 
                : 'text-neutral-300 hover:bg-neutral-700'"
              title="Próximo"
            >
              »
            </button>
          </div>

          <!-- Texto centralizado abaixo -->
          <div class="text-xs md:text-sm text-neutral-300 text-center">
            Mostrando {{ payments.from }}-{{ payments.to }} de {{ payments.total }} registros
          </div>
        </div>
      </div>
    </section>

  </AppLayout>

  <!-- Menu teleport (sem overlay) -->
  <teleport to="body">
    <div 
      v-if="currentPayment"
      ref="menuRef"
      class="fixed bg-neutral-800 border border-neutral-700 rounded-lg shadow-2xl min-w-[11rem] z-[10000]"
      :style="{ 
        top: menuTop + 'px', 
        left: menuLeft + 'px',
        backgroundColor: '#262626',
        borderColor: '#404040'
      }"
      @click.stop
    >
      <div class="py-1">
        <button 
          @click="viewReceipt(currentPayment)"
          class="w-full px-4 py-2 text-left text-sm text-neutral-300 hover:bg-neutral-700 hover:text-white transition-colors flex items-center gap-2"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
          </svg>
          Ver Comprovante
        </button>
        <button 
          @click="editPayment(currentPayment)"
          class="w-full px-4 py-2 text-left text-sm text-neutral-300 hover:bg-neutral-700 hover:text-white transition-colors flex items-center gap-2"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
          </svg>
          Editar
        </button>
        <hr class="my-1 border-neutral-600" />
        <button 
          @click="deletePayment(currentPayment)"
          class="w-full px-4 py-2 text-left text-sm text-red-400 hover:bg-red-600 hover:text-white transition-colors flex items-center gap-2"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
          </svg>
          Excluir
        </button>
      </div>
    </div>
  </teleport>
</template>

<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted, onUnmounted, defineAsyncComponent, nextTick } from 'vue'

// Import components
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const DateRangePicker = defineAsyncComponent(() => import('@/components/DateRangePicker.vue'))

// Define route function
const route = (name: string, params?: any) => {
  const routes: Record<string, string> = {
    'admin.payments.index': '/admin/payments',
    'admin.payments.edit': `/admin/payments/${params}/edit`,
    'admin.payments.destroy': `/admin/payments/${params}`,
    'public.receipts.show': `/receipts/${params}`
  }
  return routes[name] || name
}

const { payments, filters: initialFilters, statistics } = defineProps<{
  payments: any
  filters: any
  statistics: any
}>()

const page = usePage()
const showStatistics = ref(false)

// Actions menu state
const openMenuId = ref<number | null>(null)
const currentPayment = ref<any | null>(null)
const menuTop = ref(0)
const menuLeft = ref(0)
const menuRef = ref<HTMLElement | null>(null)
const MENU_WIDTH = 176

// Função para garantir valores padrão corretos
const getDefaultFilters = (serverFilters: any = {}) => {
  return {
    q: serverFilters.q || '',
    paymentmethod: serverFilters.paymentmethod || '',
    dateStart: serverFilters.dateStart || '',
    dateEnd: serverFilters.dateEnd || '',
    perPage: parseInt(serverFilters.perPage) || 10
  }
}

const initFilters = (page.props as any).filters || {}
const filters = ref(getDefaultFilters(initFilters));

watch(() => (page.props as any).filters, (newFilters) => {
  if (newFilters) {
    filters.value = getDefaultFilters(newFilters);
  }
}, { immediate: true });

onMounted(() => {
  document.addEventListener('keydown', onKeyDown); 
  // Fecha ao clicar fora do menu (sem overlay visual)
  document.addEventListener('click', onDocumentClick, true);
  window.addEventListener('scroll', onWindowChange, true); 
  window.addEventListener('resize', onWindowChange);
  
  // Garantir que o valor inicial esteja correto
  if (!filters.value.perPage || filters.value.perPage < 1) {
    filters.value.perPage = 10;
  }
})

onUnmounted(() => {
  document.removeEventListener('keydown', onKeyDown);
  document.removeEventListener('click', onDocumentClick, true);
  window.removeEventListener('scroll', onWindowChange, true);
  window.removeEventListener('resize', onWindowChange);
})

let searchTimer: number | undefined

function buildQuery() {
  const data: Record<string, any> = {}
  const f = filters.value as Record<string, any>
  
  // Sempre inclui perPage, garantindo valor padrão
  data.perPage = f.perPage || 10
  if (f.q && String(f.q).trim() !== '') data.q = String(f.q).trim()
  if (f.paymentmethod && String(f.paymentmethod).trim() !== '') data.paymentmethod = String(f.paymentmethod).trim()
  if (f.dateStart) data.dateStart = f.dateStart
  if (f.dateEnd) data.dateEnd = f.dateEnd
  
  return data
}

function debouncedSearch() {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = window.setTimeout(() => {
    search()
  }, 200)
}

function search(...args: any[]) {
  const immediate = args[0] === true
  if (searchTimer) window.clearTimeout(searchTimer)
  
  const run = () => {
    router.get(route('admin.payments.index'), { ...buildQuery(), page: 1 }, {
      preserveState: false,
      preserveScroll: true,
      replace: true,
    })
  }
  
  if (immediate) return run()
  searchTimer = window.setTimeout(run, 200)
}

function changePage(pageNum: number) {
  router.get(route('admin.payments.index'), { ...buildQuery(), page: pageNum }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
  })
}

function clearFilters() {
  filters.value.q = ''
  filters.value.paymentmethod = ''
  filters.value.dateStart = ''
  filters.value.dateEnd = ''
  filters.value.perPage = 10
  search(true)
}

// Páginas para a paginação
const paginationPages = computed(() => {
  const total = payments.last_page || 1
  const current = payments.current_page || 1
  const pages: number[] = []
  
  const maxPages = 5
  let start = Math.max(1, current - Math.floor(maxPages / 2))
  const end = Math.min(total, start + maxPages - 1)
  
  if (end - start < maxPages - 1) {
    start = Math.max(1, end - maxPages + 1)
  }
  
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  
  return pages
})



function positionMenu(rect: DOMRect) {
  const dropdownOffset = 4;
  let top = rect.bottom + window.scrollY + dropdownOffset;
  let left = rect.right + window.scrollX - MENU_WIDTH;
  const minLeft = window.scrollX + 4;
  const maxLeft = window.scrollX + window.innerWidth - MENU_WIDTH - 4;
  left = Math.min(Math.max(left, minLeft), maxLeft);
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

function toggleMenu(payment: any, e: MouseEvent) {
  if (openMenuId.value === payment.id) { closeMenu(); return }
  currentPayment.value = payment
  openMenuId.value = payment.id
  const target = e.currentTarget as HTMLElement
  const rect = target.getBoundingClientRect()
  nextTick(() => positionMenu(rect))
}

function closeMenu() { 
  openMenuId.value = null; 
  currentPayment.value = null 
}

function editPayment(payment: any) {
  closeMenu()
  router.visit(route('admin.payments.edit', payment.id))
}

function viewReceipt(payment: any) {
  const url = route('public.receipts.show', payment.id)
  window.open(url, '_blank')
  closeMenu()
}

function deletePayment(payment: any) {
  if (confirm('Tem certeza que deseja excluir este pagamento?')) {
    router.delete(route('admin.payments.destroy', payment.id), {
      preserveScroll: true,
      onSuccess: () => {
        // Opcional: exibir toast se você tiver um sistema de flash integrado
        // Ex: useToast(page.props.flash.success)
      },
      onError: () => {
        // Poderíamos mostrar um erro se houver
      }
    })
  }
  closeMenu()
}

function formatCurrency(value: any) {
  const num = Number(value) || 0
  return num.toLocaleString('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  })
}

function formatDate(date: any) {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('pt-BR')
}

function getPaymentMethodLabel(method: string) {
  const labels: Record<string, string> = {
    'pix': 'PIX',
    'cartao': 'Cartão',
    'boleto': 'Boleto',
    'transferencia': 'Transferência',
    'dinheiro': 'Dinheiro'
  }
  return labels[method] || method || '-'
}

function getPaymentMethodClass(method: string) {
  const classes: Record<string, string> = {
    'pix': 'bg-green-900/50 text-green-400',
    'cartao': 'bg-blue-900/50 text-blue-400',
    'boleto': 'bg-orange-900/50 text-orange-400',
    'transferencia': 'bg-purple-900/50 text-purple-400',
    'dinheiro': 'bg-gray-900/50 text-gray-400'
  }
  return classes[method] || 'bg-neutral-700 text-neutral-300'
}

const onKeyDown = (ev: KeyboardEvent) => { if (ev.key === 'Escape') closeMenu() }
const onWindowChange = () => { if (openMenuId.value !== null) closeMenu() }
const onDocumentClick = (ev: MouseEvent) => {
  const el = menuRef.value
  if (!el) return
  const target = ev.target as Node | null
  if (openMenuId.value !== null && target && !el.contains(target)) {
    closeMenu()
  }
}
</script>