<template>
  <AppLayout>
    <Head :title="`Faturas — ${company.name || '—'}`" />
    <CompanyLayout :company="company" current="invoices">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Faturas</h1>
          <div class="flex gap-3">
            <button @click="showStatistics = !showStatistics" class="px-4 py-2 rounded cursor-pointer flex items-center justify-center transition-colors" :class="showStatistics ? 'bg-white hover:bg-neutral-100 text-black' : 'bg-blue-600 hover:bg-blue-700 text-white'" title="Mostrar/Ocultar Estatísticas">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
              </svg>
            </button>
            <button 
              @click="goToCreate" 
              class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors"
            >
              Novo
            </button>
          </div>
        </div>

        <div v-show="showStatistics" class="mb-6">
          <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-sm text-neutral-400 mb-1">Total de Faturas</h3>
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

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
          <!-- left: select + input -->
          <div class="w-full sm:flex sm:items-center gap-3 sm:flex-1">
            <select 
              v-model="filters.perPage"
              @change="search"
              class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
              :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }"
            >
              <option value="10">10</option>
              <option value="25" selected>25</option>
              <option value="50">50</option>
              <option value="100">100</option>
              <option value="0">Todos</option>
            </select>

            <div class="relative w-full sm:flex-1 hidden sm:block">
              <input 
                v-model="filters.q"
                @keyup.enter="handleSearchEnter"
                @blur="handleSearchBlur"
                placeholder="Pesquisar" 
                class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border" 
                :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }"
              />
            </div>
          </div>

          <!-- Lado Direito: Filtros -->
          <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <!-- Filtro Status -->
            <select 
              v-model="filters.status"
              class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
              style="background: #262626; color: #818081; border-color: #3a3a3a;"
              @change="search"
            >
              <option value="">Todos os status</option>
              <option value="pending">Pendente</option>
              <option value="partial">Parcial</option>
              <option value="paid">Pago</option>
              <option value="canceled">Cancelado</option>
            </select>

            <!-- Filtro Tipo -->
            <select 
              v-model="filters.type"
              class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
              style="background: #262626; color: #818081; border-color: #3a3a3a;"
              @change="search"
            >
              <option value="">Todos os tipos</option>
              <option value="Avulso">Avulso</option>
              <option value="50/50">50/50</option>
              <option value="Assinatura">Assinatura</option>
            </select>

            <!-- Seletor de Período com Calendário Customizado -->
            <DateRangePicker
              v-model:model-date-start="filters.dateStart"
              v-model:model-date-end="filters.dateEnd"
              @apply="search(true)"
            />
          </div>
        </div>

        <div v-if="invoices.data.length > 0" class="bg-neutral-800 rounded-lg overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead class="bg-neutral-700">
                <tr>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">ID</th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data</th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Vencimento</th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Status</th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">Tipo</th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-right text-xs md:text-sm font-semibold text-neutral-300">Total</th>
                  <th class="px-2 py-2 md:px-4 md:py-3 text-center text-xs md:text-sm font-semibold text-neutral-300">Ações</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-neutral-700">
                <template v-if="invoices.data && invoices.data.length > 0">
                  <tr v-for="inv in invoices.data" :key="inv.id" class="hover:bg-neutral-700 cursor-pointer" @click="goToEdit(inv.id)">
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">{{ inv.id }}</td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDateShort(inv.date) }}</td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ inv.duedate_formatted || formatDateShort(inv.duedate) || '-' }}</td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm"><span :class="getStatusClass(inv.status_label || inv.status)">{{ getStatusLabel(inv.status_label || inv.status) }}</span></td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">{{ inv.type || '—' }}</td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-right font-semibold text-neutral-100">{{ formatCurrency(inv.total) }}</td>
                    <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-center">
                      <div v-if="inv.status !== 'Cancelado' && inv.status !== 'cancelado'" class="relative inline-block text-left">
                        <button @click.stop="toggleMenu(inv, $event)" class="px-2 py-1 rounded hover:bg-neutral-600 focus:outline-none" title="Ações">
                          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-neutral-300 transform rotate-90">
                            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM18 10a2 2 0 11-4 0 2 2 0 014 0z" />
                          </svg>
                        </button>
                      </div>
                    </td>
                  </tr>
                </template>
                <tr v-else>
                  <td colspan="7" class="px-4 py-8 text-center text-neutral-400">Nenhuma fatura encontrada para esta empresa</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-else class="text-center py-12" :style="{ background: '#1a1a1a', border: '1px solid #3a3a3a', borderRadius: '0.5rem' }">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-neutral-600 mx-auto mb-4"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.566.034-1.08.16-1.123.08-1.131.094-1.976 1.057-1.976 2.192V15.75M4.5 6.75h.75m0 0h.008v.008H5.25V6.75Zm0 2.25h.75m0 0h.008v.008H5.25V9Zm0 2.25h.75m0 0h.008v.008H5.25v-.008Z" /></svg>
          <h3 class="text-lg font-medium text-neutral-300 mb-2">Nenhuma fatura encontrada</h3>
          <p class="text-neutral-500">Não há faturas para esta empresa com os filtros aplicados.</p>
        </div>

        <!-- Paginação - Desabilitada quando perPage é 0 (Todos) -->
        <div v-if="invoices.meta.last_page > 1 && parseInt(filters.perPage) > 0" class="mt-4 flex justify-center">
          <div class="flex flex-col items-center gap-3">
            <div class="flex items-center gap-2">
              <button @click="changePage(invoices.meta.current_page - 1)" :disabled="invoices.meta.current_page === 1" class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600" :class="invoices.meta.current_page === 1 ? 'text-neutral-500' : 'text-neutral-300 hover:bg-neutral-700'">«</button>
              <div class="flex gap-2">
                <button v-for="page in paginationPages" :key="page" @click="changePage(page)" class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium" :class="page === invoices.meta.current_page ? 'bg-blue-600 text-white' : 'bg-transparent border border-neutral-600 text-neutral-300 hover:bg-neutral-700'">{{ page }}</button>
              </div>
              <button @click="changePage(invoices.meta.current_page + 1)" :disabled="invoices.meta.current_page === invoices.meta.last_page" class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600" :class="invoices.meta.current_page === invoices.meta.last_page ? 'text-neutral-500' : 'text-neutral-300 hover:bg-neutral-700'">»</button>
            </div>
            <div class="text-xs md:text-sm text-neutral-300 text-center">Mostrando {{ invoices.meta.from }}-{{ invoices.meta.to }} de {{ invoices.meta.total }} registros</div>
          </div>
        </div>

        <!-- Teleport actions menu -->
        <teleport to="body">
          <div v-show="openMenuId !== null" class="fixed inset-0 z-[60]" @click="closeMenu">
            <div @click.stop ref="menuRef" class="absolute w-44 origin-top-right rounded-md bg-neutral-800 border border-neutral-700 shadow-lg" :style="{ top: menuTop + 'px', left: menuLeft + 'px' }">
              <div class="py-1">
                <button v-if="currentInvoice" @click="goToView(currentInvoice.hash); closeMenu()" class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Ver</button>
                <button v-if="currentInvoice" @click="goToEdit(currentInvoice.id); closeMenu()" class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Editar</button>
                <button 
                  v-if="currentInvoice && canPay(currentInvoice)" 
                  @click="goToCreatePayment(currentInvoice.id); closeMenu()" 
                  class="block w-full text-left px-4 py-2 text-sm text-green-300 hover:bg-green-700/30"
                >
                  Pagamento
                </button>
                <button v-if="currentInvoice && canDelete(currentInvoice)" @click="confirmDelete(currentInvoice.id); closeMenu()" class="block w-full text-left px-4 py-2 text-sm text-red-300 hover:bg-red-700/30">Deletar</button>
              </div>
            </div>
          </div>
        </teleport>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { computed, ref, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import CompanyLayout from '@/components/CompanyLayout.vue'
import DateRangePicker from '@/components/DateRangePicker.vue'
import StatusBadge from '@/components/admin/StatusBadge.vue'

const page = usePage()
const showStatistics = ref(false)

const company = computed(() => (page.props as any).company || {})
const invoices = computed(() => {
  const inv = (page.props as any).invoices || { data: [], meta: { current_page: 1, last_page: 1, total: 0, per_page: 10, from: 0, to: 0 } }
  // Debug: log primeiro item para verificar campos
  if (inv.data && inv.data.length > 0) {
    console.log('Invoice data sample:', inv.data[0])
    console.log('Invoice keys:', Object.keys(inv.data[0]))
  }
  return inv
})
const statistics = computed(() => (page.props as any).statistics || { total: 0, pending: 0, paid: 0, overdue: 0 })

const initFilters = (page.props as any).filters || {}
const filters = ref({
  q: initFilters.q || '',
  status: initFilters.status || '',
  type: initFilters.type || '',
  dateStart: initFilters.dateStart || '',
  dateEnd: initFilters.dateEnd || '',
  perPage: initFilters.perPage !== undefined && initFilters.perPage !== null 
    ? String(initFilters.perPage)
    : '25'
})

watch(() => (page.props as any).filters, (newFilters: any) => {
  if (newFilters) {
    const perPageValue = newFilters.perPage !== undefined && newFilters.perPage !== null 
      ? String(newFilters.perPage)
      : '25'
    filters.value = {
      q: newFilters.q || '',
      status: newFilters.status || '',
      type: newFilters.type || '',
      dateStart: newFilters.dateStart || '',
      dateEnd: newFilters.dateEnd || '',
      perPage: perPageValue
    }
  }
}, { immediate: true })

const paginationPages = computed(() => {
  const total = invoices.value.meta.last_page
  const current = invoices.value.meta.current_page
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

// Actions menu state
const openMenuId = ref<number | null>(null)
const currentInvoice = ref<any | null>(null)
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

function toggleMenu(inv: any, e: MouseEvent) {
  if (openMenuId.value === inv.id) { closeMenu(); return }
  currentInvoice.value = inv
  openMenuId.value = inv.id
  const target = e.currentTarget as HTMLElement
  const rect = target.getBoundingClientRect()
  nextTick(() => positionMenu(rect))
}

function closeMenu() { openMenuId.value = null; currentInvoice.value = null }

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

function getStatusClass(status: string): string {
  const classes: Record<string, string> = {
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'paid': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'canceled': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'partial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    'parcial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
  }
  return classes[status] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

function getStatusLabel(status: string): string {
  const labels: Record<string, string> = { 
    'pending': 'Pendente', 
    'pendente': 'Pendente',
    'paid': 'Pago', 
    'pago': 'Pago',
    'canceled': 'Cancelado',
    'cancelado': 'Cancelado',
    'partial': 'Parcial',
    'parcial': 'Parcial'
  }
  return labels[status] || status
}

function formatCurrency(value: number): string { 
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value) 
}

function formatDateShort(date: string | null | undefined): string {
  if (!date) return '-'
  try {
    // Se já vem formatado (dd/mm/yy ou dd/mm/yyyy), retorna direto
    if (typeof date === 'string' && date.includes('/')) {
      return date
    }
    
    // Tenta fazer parse da data
    const d = new Date(date)
    if (isNaN(d.getTime())) {
      // Se não conseguir fazer parse, tenta extrair a data se estiver em formato ISO
      const match = String(date).match(/(\d{4})-(\d{2})-(\d{2})/)
      if (match) {
        const [, year, month, day] = match
        return `${day}/${month}/${String(year).slice(-2)}`
      }
      return '-'
    }
    
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yy = String(d.getFullYear()).slice(-2)
    return `${dd}/${mm}/${yy}`
  } catch (e) {
    console.error('Error formatting date:', date, e)
    return '-'
  }
}

let searchTimer: number | undefined
let lastSearchTime = 0
let enterPressed = false

function buildQuery() {
  const data: Record<string, any> = {}
  const f = filters.value as Record<string, any>

  // Converter perPage para número - usar ?? em vez de || para permitir 0
  const perPageNum = f.perPage !== undefined && f.perPage !== null && f.perPage !== '' 
    ? parseInt(f.perPage) 
    : 25
  data.perPage = perPageNum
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
    lastSearchTime = Date.now()
    router.get(`/admin/companies/${company.value.id}/invoices`, { ...buildQuery(), page: 1 }, {
      preserveState: false,
      preserveScroll: true,
      replace: true,
      only: ['invoices', 'statistics', 'filters']
    })
  }
  if (immediate) return run()
  searchTimer = window.setTimeout(run, 150)
}

// Handler para ENTER: executa a busca imediatamente
function handleSearchEnter() {
  enterPressed = true
  if (searchTimer) window.clearTimeout(searchTimer)
  lastSearchTime = Date.now()
  router.get(`/admin/companies/${company.value.id}/invoices`, { ...buildQuery(), page: 1 }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
    only: ['invoices', 'statistics', 'filters']
  })
}

// Handler para BLUR: executa a busca apenas se ENTER não foi pressionado
function handleSearchBlur() {
  if (enterPressed) {
    enterPressed = false
    return
  }
  
  if (searchTimer) window.clearTimeout(searchTimer)
  lastSearchTime = Date.now()
  router.get(`/admin/companies/${company.value.id}/invoices`, { ...buildQuery(), page: 1 }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
    only: ['invoices', 'statistics', 'filters']
  })
}

function changePage(pageNum: number) {
  router.get(`/admin/companies/${company.value.id}/invoices`, { ...buildQuery(), page: pageNum }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
    only: ['invoices', 'statistics', 'filters']
  })
}

function goToEdit(id: number) {
  router.visit(`/admin/invoices/${id}/edit`)
}

function goToCreate() {
  router.visit('/admin/invoices/create')
}

function goToView(hash: string) {
  if (hash) {
    window.open(`/invoices/${hash}`, '_blank')
  }
}

function goToCreatePayment(invoiceId: number) {
  router.visit(`/admin/payments/${invoiceId}/create`)
}

function canPay(inv: any): boolean {
  const status = String(inv.status_label || inv.status).toLowerCase()
  return status === 'pending' || status === 'pendente' || status === 'partial' || status === 'parcial'
}

function canDelete(inv: any): boolean {
  const status = String(inv.status).toLowerCase()
  return status !== 'paid' && status !== 'pago'
}

function confirmDelete(id: number) {
  if (confirm('Tem certeza que deseja excluir esta fatura?')) {
    router.delete(`/admin/invoices/${id}`, { 
      preserveScroll: true, 
      onSuccess: () => { changePage(invoices.value.meta.current_page) } 
    })
  }
}

function clearFilters() {
  filters.value = { q: '', status: '', type: '', dateStart: '', dateEnd: '', perPage: '25' }
  router.get(`/admin/companies/${company.value.id}/invoices`, {}, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
    only: ['invoices', 'statistics', 'filters']
  })
}
</script>
