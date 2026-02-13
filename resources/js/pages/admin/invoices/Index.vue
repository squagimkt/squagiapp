<template>
  <AppLayout>

    <Head title="Faturas" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Faturas</h1>
        <div class="flex gap-3">
          <!-- Botão de Gráfico/Estatísticas similar a despesas -->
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

          <button @click="goToCreate" class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded">Nova</button>
        </div>
      </div>

      <!-- Estatísticas (ocultas por padrão) -->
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
            <h3 class="text-sm text-neutral-400 mb-1">Canceladas</h3>
            <p class="text-2xl font-bold text-red-500">{{ statistics.cancelled || 0 }}</p>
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

      <!-- Filtros similares à página de despesas -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
        <div class="w-full flex flex-col sm:flex-row sm:items-center gap-3 sm:flex-1">
          <select v-model="filters.perPage" @change="search"
            class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
            :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }">
            <option value="10">10</option>
            <option value="25" selected>25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="0">Todos</option>
          </select>

          <div class="relative w-full sm:flex-1">
            <input v-model="filters.q" @keyup.enter="handleSearchEnter" @blur="handleSearchBlur" placeholder="Pesquisar"
              class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border"
              :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }" />
          </div>
        </div>

        <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <select v-model="filters.status"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search">
            <option value="">Todos os status</option>
            <option value="pending">Pendente</option>
            <option value="partial">Parcial</option>
            <option value="paid">Pago</option>
            <option value="canceled">Cancelado</option>
          </select>

          <select v-model="filters.type"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search">
            <option value="">Todos os tipos</option>
            <option value="Avulso">Avulso</option>
            <option value="50/50">50/50</option>
            <option value="Assinatura">Assinatura</option>
            <option value="Parcelamento">Parcelamento</option>
          </select>

          <select v-model="filters.client_type"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search">
            <option value="">Todos os clientes</option>
            <option value="lead">Apenas Lead</option>
            <option value="company">Apenas Empresa</option>
          </select>

          <DateRangePicker v-model:model-date-start="filters.dateStart" v-model:model-date-end="filters.dateEnd"
            @apply="search(true)" />
        </div>
      </div>

      <!-- Tabela de Faturas -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">ID
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">
                  Vencimento</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Status
                </th>
                <th
                  class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">
                  Tipo</th>
                <th
                  class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">
                  Cliente</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-right text-xs md:text-sm font-semibold text-neutral-300">Total
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-center text-xs md:text-sm font-semibold text-neutral-300">
                  Ações</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <template v-if="invoices.data && invoices.data.length > 0">
                <tr v-for="inv in invoices.data" :key="inv.id" class="hover:bg-neutral-700 cursor-pointer"
                  @click="goToEdit(inv.id)">
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">{{ inv.id }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDateShort(inv.date)
                  }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{
                    formatDateShort(inv.duedate) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm"><span
                      :class="getStatusClass(inv.status_label || inv.status)">{{ getStatusLabel(inv.status_label || inv.status) }}</span></td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">{{
                    inv.type || '—' }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">{{
                    getClientName(inv) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-right font-semibold text-neutral-100">{{
                    formatCurrency(inv.total) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-center">
                    <div v-if="!isCancelled(inv)" class="relative inline-block text-left">
                      <button @click.stop="toggleMenu(inv, $event)"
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
                <td colspan="8" class="px-4 py-8 text-center text-neutral-400">Nenhuma fatura encontrada</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Paginação - Desabilitada quando perPage é 0 (Todos) -->
      <div v-if="invoices.meta.last_page > 1 && parseInt(filters.perPage) > 0" class="mt-4 flex justify-center">
        <PaginationControl 
          :meta="{ current_page: metaSafe.current_page, last_page: metaSafe.last_page, total: metaSafe.total, per_page: metaSafe.per_page, from: metaSafe.from, to: metaSafe.to }" 
          @pagechange="changePage"
        />
      </div>

      <!-- Teleport actions menu -->
      <teleport to="body">
        <div v-show="openMenuId !== null" class="fixed inset-0 z-[60]" @click="closeMenu">
          <div @click.stop ref="menuRef"
            class="absolute w-44 origin-top-right rounded-md bg-neutral-800 border border-neutral-700 shadow-lg"
            :style="{ top: menuTop + 'px', left: menuLeft + 'px' }">
            <div class="py-1">
              <button v-if="currentInvoice" @click="goToView(currentInvoice.hash); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Ver</button>
              <button v-if="currentInvoice" @click="goToEdit(currentInvoice.id); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Editar</button>
              <button v-if="currentInvoice && canPay(currentInvoice)"
                @click="goToCreatePayment(currentInvoice.id); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-green-300 hover:bg-green-700/30">
                Pagamento
              </button>
              <button v-if="currentInvoice && isSubscription(currentInvoice) && !isCanceledSubscription(currentInvoice)"
                @click="cancelSubscription(currentInvoice.id); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-orange-300 hover:bg-orange-700/30">
                Cancelar Assinatura
              </button>
              <!-- Cancelar: mostra SOMENTE para parcelamentos filhos que podem ser cancelados, NÃO para assinaturas -->
              <button v-if="currentInvoice && canCancel(currentInvoice) && !isCancelled(currentInvoice) && currentInvoice.type === 'Parcelamento'"
                @click="confirmCancel(currentInvoice.id); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-orange-300 hover:bg-orange-700/30">
                Cancelar
              </button>
              <!-- Deletar: mostra se pode deletar (pai, Avulso, 50/50) -->
              <button v-if="currentInvoice && canDelete(currentInvoice)"
                @click="confirmDelete(currentInvoice.id); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-red-300 hover:bg-red-700/30">Deletar</button>
            </div>
          </div>
        </div>
      </teleport>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick, defineAsyncComponent } from 'vue'

// Import components
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const DateRangePicker = defineAsyncComponent(() => import('@/components/DateRangePicker.vue'))
const PaginationControl = defineAsyncComponent(() => import('@/components/PaginationControl.vue'))

const page = usePage();

const DEFAULT_INVOICES_META = { current_page: 1, last_page: 1, total: 0, per_page: 10, from: 0, to: 0 }

// Defensive invoices computed: normalize several possible paginator shapes
const invoices = computed(() => {
  const p = (page.props as any).invoices
  const meta = { ...DEFAULT_INVOICES_META }
  let data: any[] = []

  if (!p) return { data, meta }

  // If already shaped like { data, meta }
  if (Array.isArray(p.data)) {
    data = p.data
    const m = p.meta || {}
    meta.current_page = m.current_page ?? m.currentPage ?? p.current_page ?? p.currentPage ?? meta.current_page
    meta.last_page = m.last_page ?? m.lastPage ?? p.last_page ?? p.lastPage ?? meta.last_page
    meta.per_page = m.per_page ?? m.perPage ?? p.per_page ?? p.perPage ?? meta.per_page
    meta.total = m.total ?? p.total ?? meta.total
    meta.from = m.from ?? p.from ?? meta.from
    meta.to = m.to ?? p.to ?? meta.to
    return { data, meta }
  }

  // If `p` itself is an array
  if (Array.isArray(p)) {
    data = p
    return { data, meta }
  }

  // Fallback: try to pull list from common keys
  if (Array.isArray((p as any).results)) {
    data = (p as any).results
  } else if (Array.isArray((p as any).items)) {
    data = (p as any).items
  }

  meta.current_page = p.current_page ?? p.currentPage ?? meta.current_page
  meta.last_page = p.last_page ?? p.lastPage ?? meta.last_page
  meta.per_page = p.per_page ?? p.perPage ?? meta.per_page
  meta.total = p.total ?? meta.total
  meta.from = p.from ?? meta.from
  meta.to = p.to ?? meta.to

  return { data, meta }
})

// Safe meta wrapper to avoid undefined fields when backend returns different shapes
const metaSafe = computed(() => {
  const m = invoices.value.meta || {} as any
  return {
    current_page: m.current_page ?? m.currentPage ?? DEFAULT_INVOICES_META.current_page,
    last_page: m.last_page ?? m.lastPage ?? DEFAULT_INVOICES_META.last_page,
    per_page: m.per_page ?? m.perPage ?? DEFAULT_INVOICES_META.per_page,
    total: m.total ?? DEFAULT_INVOICES_META.total,
    from: m.from ?? DEFAULT_INVOICES_META.from,
    to: m.to ?? DEFAULT_INVOICES_META.to,
  }
})

// Estatísticas similar ao padrão de despesas
const showStatistics = ref(false)
const statistics = computed(() => {
  const stats = (page.props as any).statistics || {
    total: 0,
    pending: 0,
    paid: 0,
    cancelled: 0,
    total_value: 0,
    pending_value: 0,
    paid_value: 0
  };
  return stats;
})

// Função para garantir valores padrão corretos
const getDefaultFilters = (serverFilters: any = {}) => {
  const perPageValue = serverFilters.perPage !== undefined && serverFilters.perPage !== null 
    ? String(serverFilters.perPage)
    : '25'
  
  return {
    q: serverFilters.q || '',
    status: serverFilters.status || '',
    type: serverFilters.type || '',
    client_type: serverFilters.client_type || '',
    dateStart: serverFilters.dateStart || '',
    dateEnd: serverFilters.dateEnd || '',
    perPage: perPageValue
  }
}

const initFilters = (page.props as any).filters || {}
const filters = ref(getDefaultFilters(initFilters));

watch(() => (page.props as any).filters, (newFilters) => {
  if (newFilters) {
    filters.value = getDefaultFilters(newFilters);
  }
}, { immediate: true });

let searchTimer: number | undefined
let lastSearchTime = 0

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
  if (f.client_type && String(f.client_type).trim() !== '') data.client_type = String(f.client_type).trim()
  if (f.dateStart) data.dateStart = f.dateStart
  if (f.dateEnd) data.dateEnd = f.dateEnd

  return data
}

function search(...args: any[]) {
  const immediate = args[0] === true
  if (searchTimer) window.clearTimeout(searchTimer)
  const run = () => {
    lastSearchTime = Date.now()
    router.get('/admin/invoices', { ...buildQuery(), page: 1 }, { preserveState: false, preserveScroll: true, replace: true })
  }
  if (immediate) return run()
  searchTimer = window.setTimeout(run, 200)
}

// Handler para ENTER: executa a busca imediatamente
function handleSearchEnter() {
  if (searchTimer) window.clearTimeout(searchTimer)
  lastSearchTime = Date.now()
  router.get('/admin/invoices', { ...buildQuery(), page: 1 }, { preserveState: false, preserveScroll: true, replace: true })
}

// Handler para BLUR: executa a busca apenas se não foi feita nos últimos 300ms (ENTER)
function handleSearchBlur() {
  const timeSinceLastSearch = Date.now() - lastSearchTime
  if (timeSinceLastSearch > 300) {
    if (searchTimer) window.clearTimeout(searchTimer)
    router.get('/admin/invoices', { ...buildQuery(), page: 1 }, { preserveState: false, preserveScroll: true, replace: true })
  }
}

function changePage(pageNum: number) {
  router.get('/admin/invoices', { ...buildQuery(), page: pageNum }, { preserveState: false, preserveScroll: true, replace: true })
}

function goToCreate() { router.visit('/admin/invoices/create') }
function goToEdit(id: number) { router.visit(`/admin/invoices/${id}/edit`) }
function goToView(hash: string) {
  if (hash) {
    window.open(`/invoices/${hash}`, '_blank')
  }
}
function goToCreatePayment(invoiceId: number) {
  router.visit(`/admin/payments/${invoiceId}/create`)
}

// Actions menu state
const openMenuId = ref<number | null>(null)
const currentInvoice = ref<any | null>(null)
const menuTop = ref(0)
const menuLeft = ref(0)
const menuRef = ref<HTMLElement | null>(null)
const MENU_WIDTH = 176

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
  document.addEventListener('keydown', onKeyDown);
  window.addEventListener('scroll', onWindowChange, true);
  window.addEventListener('resize', onWindowChange);

  // Garantir que o valor inicial esteja correto como string
  if (!filters.value.perPage) {
    filters.value.perPage = '25';
  }
})
onBeforeUnmount(() => { document.removeEventListener('keydown', onKeyDown); window.removeEventListener('scroll', onWindowChange, true); window.removeEventListener('resize', onWindowChange) })

function normalizeStatus(input: any): string {
  if (!input && input !== '') return ''
  return String(input).toLowerCase()
}

function canPay(inv: any): boolean {
  const s = normalizeStatus(inv.status_label || inv.status)
  return s === 'pending' || s === 'pendente' || s === 'partial' || s === 'parcial'
}

function canDelete(inv: any): boolean {
  const s = normalizeStatus(inv.status || inv.status_label)
  
  // Não pode deletar faturas canceladas ou pagas
  if (s === 'paid' || s === 'pago' || s === 'canceled' || s === 'cancelado') {
    return false
  }
  
  // Se é filha, não pode deletar (só cancelar)
  if (inv.parent_invoice_id) {
    return false
  }
  
  // Se é parcelamento pai, pode deletar APENAS se todos os filhos estão pendentes
  if (inv.type === 'Parcelamento') {
    // Verifica se todos os filhos estão com status pendente
    if (inv.child_invoices && inv.child_invoices.length > 0) {
      const allChildrenPending = inv.child_invoices.every((child: any) => {
        const childStatus = normalizeStatus(child.status || child.status_label)
        return childStatus === 'pending' || childStatus === 'pendente'
      })
      // Pai também deve estar pendente
      return allChildrenPending && (s === 'pending' || s === 'pendente')
    }
  }
  
  // Para Avulso e 50/50, pode deletar se não estão pagos/cancelados
  if (inv.type === 'Avulso' || inv.type === '50/50') {
    return true
  }
  
  // Para assinatura pai:
  // - Pode deletar SOMENTE se está PENDING (sem filhos paid)
  // - Se tem filhos PAID: não pode deletar (proteção)
  // - Se está PAID: não pode deletar, só pode cancelar filhos
  if (inv.type === 'Assinatura' && !inv.parent_invoice_id) {
    // Não pode deletar se está pago
    if (s === 'paid' || s === 'pago') {
      return false
    }
    
    // Pode deletar se está pendente E (sem filhos OU todos filhos estão cancelados)
    if (s === 'pending' || s === 'pendente') {
      if (!inv.child_invoices || inv.child_invoices.length === 0) {
        // Sem filhos, pode deletar
        return true
      }
      // Com filhos, só pode deletar se TODOS estão cancelados
      const allChildrenCanceled = inv.child_invoices.every((child: any) => {
        const childStatus = normalizeStatus(child.status || child.status_label)
        return childStatus === 'canceled' || childStatus === 'cancelado'
      })
      // Se tem filhos paid, não pode deletar
      const hasAnyPaidChild = inv.child_invoices.some((child: any) => {
        const childStatus = normalizeStatus(child.status || child.status_label)
        return childStatus === 'paid' || childStatus === 'pago'
      })
      return !hasAnyPaidChild && allChildrenCanceled
    }
  }
  
  return false
}

function canCancel(inv: any): boolean {
  const s = normalizeStatus(inv.status || inv.status_label)
  
  // Pode cancelar:
  // 1. Filhas (parcelamento/assinatura)
  // 2. OU pai de parcelamento quando algum filho não é pendente
  // 3. OU pai de assinatura quando está PAGO e tem filhos PENDING
  
  if (inv.parent_invoice_id) {
    // É filha - pode cancelar
    return true
  }
  
  // É pai - verifica se é parcelamento com algum filho não pendente
  if (inv.type === 'Parcelamento' && inv.child_invoices && inv.child_invoices.length > 0) {
    // Se algum filho não está pendente, pode cancelar
    const hasNonPendingChild = inv.child_invoices.some((child: any) => {
      const childStatus = normalizeStatus(child.status || child.status_label)
      return childStatus !== 'pending' && childStatus !== 'pendente'
    })
    return hasNonPendingChild
  }
  
  // É pai de assinatura - pode cancelar SOMENTE se está PAGO e tem filhos PENDING
  if (inv.type === 'Assinatura' && !inv.parent_invoice_id) {
    const isPaid = s === 'paid' || s === 'pago'
    if (!isPaid) {
      return false
    }
    
    // Verificar se tem filhos pending
    if (inv.child_invoices && inv.child_invoices.length > 0) {
      const hasPendingChildren = inv.child_invoices.some((child: any) => {
        const childStatus = normalizeStatus(child.status || child.status_label)
        return childStatus === 'pending' || childStatus === 'pendente'
      })
      return hasPendingChildren
    }
  }
  
  return false
}

function isCancelled(inv: any): boolean {
  const s = normalizeStatus(inv.status || inv.status_label)
  return s === 'canceled' || s === 'cancelado'
}

function confirmDelete(id: number) {
  if (confirm('Tem certeza que deseja excluir esta fatura?')) {
    router.delete(`/admin/invoices/${id}`, { 
      preserveScroll: true,
      preserveState: false,
      onSuccess: () => { 
        // Recarrega a página com dados novos
        router.get('/admin/invoices', {}, { preserveState: false, preserveScroll: true })
      }
    })
  }
}

function confirmCancel(id: number) {
  const invoice = currentInvoice.value
  let message = 'Tem certeza que deseja cancelar esta fatura? Nenhuma nova fatura será gerada.'
  
  // Se é pai de parcelamento com filhos não pagos
  if (invoice && invoice.type === 'Parcelamento' && !invoice.parent_invoice_id && invoice.child_invoices) {
    const unpaidChildren = invoice.child_invoices.filter((child: any) => {
      const childStatus = normalizeStatus(child.status || child.status_label)
      return childStatus !== 'pending' && childStatus !== 'pendente'
    })
    if (unpaidChildren.length > 0) {
      message = `Tem certeza? Isso cancelará ${unpaidChildren.length} fatura(s) filha(s) ainda não pagas.`
    }
  }
  
  if (confirm(message)) {
    router.post(`/admin/invoices/${id}/cancel`, {}, { 
      preserveScroll: true,
      preserveState: false,
      onSuccess: () => { 
        // Recarrega a página com dados novos
        router.get('/admin/invoices', {}, { preserveState: false, preserveScroll: true })
      }
    })
  }
}

function isSubscription(inv: any): boolean {
  // Mostra "Cancelar Assinatura" SOMENTE para:
  // - Faturas filhas (com parent_invoice_id)
  // - Que estão PENDENTES
  // NÃO mostra para pai em nenhuma situação
  
  if (inv.type !== 'Assinatura') {
    return false
  }

  // Somente para filhas (child invoices)
  if (!inv.parent_invoice_id) {
    return false
  }

  // Filha: mostra "Cancelar Assinatura" somente se está pendente
  const status = normalizeStatus(inv.status || inv.status_label)
  return status === 'pending' || status === 'pendente'
}

/**
 * Verifica se uma assinatura foi cancelada
 * 
 * Lógica refinada:
 * - Para filha: status = canceled/cancelado indica cancelamento
 * - Para mestre: total_cycles !== null indica que foi completada/cancelada
 */
function isCanceledSubscription(inv: any): boolean {
  // Se não é assinatura, não pode estar cancelada
  if (inv.type !== 'Assinatura') {
    return false
  }

  const status = normalizeStatus(inv.status || inv.status_label)
  
  // Se é fatura filha (tem parent_invoice_id)
  if (inv.parent_invoice_id) {
    // Filha: verifica se status é cancelado
    return status === 'canceled' || status === 'cancelado'
  }

  // Se é fatura mestre (sem parent_invoice_id)
  // Mestre: verifica se total_cycles foi preenchido (significa que foi cancelada/concluída)
  if (!inv.parent_invoice_id) {
    return inv.total_cycles !== null && inv.total_cycles !== undefined
  }

  return false
}

async function cancelSubscription(invoiceId: number) {
  if (!confirm('Tem certeza que deseja cancelar esta assinatura? Nenhuma nova fatura será gerada.')) {
    return
  }

  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/admin/invoices/${invoiceId}/cancel-subscription`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token
      }
    })

    const data = await res.json()
    if (res.ok && data.success) {
      // Mostrar notificação se disponível
      const msg = data.message || 'Assinatura cancelada com sucesso'
      alert(msg)
      
      // Recarregar a lista após 1 segundo
      setTimeout(() => {
        changePage(invoices.value.meta.current_page)
      }, 1000)
    } else {
      const errorMsg = data.error || data.message || 'Erro ao cancelar assinatura'
      alert(errorMsg)
    }
    closeMenu()
  } catch (error) {
    const msg = error instanceof Error ? error.message : 'Erro desconhecido'
    alert('Erro ao cancelar assinatura: ' + msg)
  }
}

function getStatusClass(status: string): string {
  const s = normalizeStatus(status)
  const classes: Record<string, string> = {
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'paid': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'canceled': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'refund': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'reembolso': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'partial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    'parcial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400'
  }
  return classes[s] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

function getStatusLabel(status: string): string {
  const s = normalizeStatus(status)
  const labels: Record<string, string> = {
    // Status base da Fatura
    'pending': 'Pendente',
    'pendente': 'Pendente',
    'accepted': 'Paga',
    'paid': 'Paga',
    'pago': 'Pago',
    'paga': 'Paga',
    'rejected': 'Recusada',
    'recusada': 'Recusada',
    'expired': 'Expirada',
    'expirada': 'Expirada',
    'canceled': 'Cancelada',
    'cancelada': 'Cancelada',
    'cancelado': 'Cancelado',
    'refund': 'Reembolso',
    'reembolso': 'Reembolso',
    'partial': 'Parcial',
    'parcial': 'Parcial',
    'draft': 'Rascunho',
    'unpaid': 'Não Paga',
    'overdue': 'Vencida',
  }
  return labels[s] || status
}

function formatCurrency(value: number): string { return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value) }

function formatDateShort(date: string | null | undefined): string {
  if (!date) return '-'
  try {
    // Some backends provide 'YYYY-MM-DD' or full ISO strings. Use Date to parse then format dd/mm/yy.
    const d = new Date(date)
    if (isNaN(d.getTime())) return '-'
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yy = String(d.getFullYear()).slice(-2)
    return `${dd}/${mm}/${yy}`
  } catch (e) {
    return '-'
  }
}

// Get client name: prefer company if exists, otherwise use lead name
function getClientName(invoice: any): string {
  // Se existe empresa vinculada, mostrar nome da empresa
  if (invoice.company?.name) {
    return invoice.company.name
  }
  // Caso contrário, mostrar nome do lead
  if (invoice.lead?.first_name) {
    const firstName = invoice.lead.first_name || ''
    const lastName = invoice.lead.last_name || ''
    return `${firstName} ${lastName}`.trim() || '-'
  }
  return '-'
}
</script>
