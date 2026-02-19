<template>
  <AppLayout>

    <Head title="Orçamentos" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Orçamentos</h1>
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

          <button @click="goToCreate" class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded">Novo</button>
        </div>
      </div>

      <div v-show="showStatistics" class="mb-6">
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Total de Orçamentos</h3>
            <p class="text-2xl font-bold text-neutral-100">{{ statistics.total }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Pendentes</h3>
            <p class="text-2xl font-bold text-yellow-500">{{ statistics.pending }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Aceitos</h3>
            <p class="text-2xl font-bold text-green-500">{{ statistics.accepted }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Recusados</h3>
            <p class="text-2xl font-bold text-red-500">{{ statistics.rejected || 0 }}</p>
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
            <h3 class="text-sm text-neutral-400 mb-1">Valor Aceito</h3>
            <p class="text-xl font-bold text-green-500">{{ formatCurrency(statistics.accepted_value) }}</p>
          </div>
        </div>
      </div>

      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
        <div class="w-full sm:flex sm:items-center gap-3 sm:flex-1">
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
            <option value="accepted">Aceito</option>
            <option value="rejected">Recusado</option>
            <option value="expired">Expirado</option>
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
              <template v-if="estimates.data && estimates.data.length > 0">
                <tr v-for="est in estimates.data" :key="est.id" class="hover:bg-neutral-700 cursor-pointer"
                  @click="goToEdit(est.id)">
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">{{ est.id }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDateShort(est.date)
                  }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{
                    formatDateShort(est.duedate) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm"><span
                      :class="getStatusClass(getComputedStatus(est))">{{ getStatusLabel(getComputedStatus(est))
                      }}</span></td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">{{
                    est.type || '—' }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">{{
                    getClientName(est) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-right font-semibold text-neutral-100">{{
                    formatCurrency(est.total) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-center">
                    <div v-if="est.status !== 'rejected' && est.status !== 'canceled'" class="relative inline-block text-left">
                      <button @click.stop="toggleMenu(est, $event)"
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
                <td colspan="8" class="px-4 py-8 text-center text-neutral-400">Nenhum orçamento encontrado</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      
      <!-- Paginação - Desabilitada quando perPage é 0 (Todos) -->
      <PaginationControl 
        v-if="filters.perPage >= 0"
        :meta="{ 
          current_page: metaSafe.current_page,
          last_page: metaSafe.last_page,
          total: metaSafe.total,
          per_page: metaSafe.per_page,
          from: metaSafe.from,
          to: metaSafe.to
        }" 
        @pagechange="changePage"
      />

      <teleport to="body">
        <div v-show="openMenuId !== null" class="fixed inset-0 z-[60]" @click="closeMenu">
          <div @click.stop ref="menuRef"
            class="absolute w-44 origin-top-right rounded-md bg-neutral-800 border border-neutral-700 shadow-lg"
            :style="{ top: menuTop + 'px', left: menuLeft + 'px' }">
            <div class="py-1">
              <button v-if="currentEstimate" @click.prevent="goToView(currentEstimate.hash); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Ver</button>
              <button v-if="currentEstimate" @click.prevent="goToEdit(currentEstimate.id); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Editar</button>
              <button v-if="currentEstimate && !currentEstimate.invoice_id && getComputedStatus(currentEstimate) !== 'accepted'" @click.prevent="generateInvoice(currentEstimate.id); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-green-300 hover:bg-green-700/30">Gerar Fatura</button>
              <button v-if="currentEstimate && currentEstimate.invoice_id" @click.prevent="goToInvoice(currentEstimate.invoice_id); closeMenu()"
                class="block w-full text-left px-4 py-2 text-sm text-blue-300 hover:bg-blue-700/30">Ver Fatura</button>
              <button v-if="currentEstimate" @click.prevent="confirmDelete(currentEstimate.id); closeMenu()"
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
import { useToast } from 'vue-toastification'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const DateRangePicker = defineAsyncComponent(() => import('@/components/DateRangePicker.vue'))
const PaginationControl = defineAsyncComponent(() => import('@/components/PaginationControl.vue'))

const page = usePage()
const toast = useToast()

const DEFAULT_META = { current_page: 1, last_page: 1, total: 0, per_page: 10, from: 0, to: 0 }

// Helper para formatar data em YYYY-MM-DD
function formatDate(date: Date): string {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

// Defensive estimates computed: normalize several possible paginator shapes
const estimates = computed(() => {
  const p = (page.props as any).estimates
  const meta = { ...DEFAULT_META }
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

// MODIFICADO: Versão simplificada que NÃO força datas por padrão.
// Isso resolve o problema de orçamentos antigos sumirem na carga inicial.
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
const filters = ref(getDefaultFilters(initFilters))

// NOVO: Flag para rastrear se o filtro padrão foi aplicado no estado, mas ainda não na URL
const defaultFilterApplied = ref(filters.value.dateStart !== '' && filters.value.dateEnd !== '' && !((page.props as any).filters?.dateStart || (page.props as any).filters?.dateEnd));

watch(() => (page.props as any).filters, (nf) => { if (nf) filters.value = getDefaultFilters(nf) }, { immediate: true })

let searchTimer: number | undefined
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

  // Envia datas, mesmo vazias, para o backend saber que o filtro está limpo
  data.dateStart = f.dateStart || ''
  data.dateEnd = f.dateEnd || ''

  return data
}

function search(...args: any[]) {
  const immediate = args[0] === true;
  if (searchTimer) window.clearTimeout(searchTimer);
  const run = () => router.get('/admin/estimates', { ...buildQuery(), page: 1 }, {
    preserveState: false,
    preserveScroll: true,
    replace: true
  });
  if (immediate) return run(); searchTimer = window.setTimeout(run, 200)
}

let lastSearchTime = 0

function handleSearchEnter() {
  if (searchTimer) window.clearTimeout(searchTimer)
  lastSearchTime = Date.now()
  router.get('/admin/estimates', { ...buildQuery(), page: 1 }, {
    preserveState: false,
    preserveScroll: true,
    replace: true
  });
}

function handleSearchBlur() {
  const timeSinceLastSearch = Date.now() - lastSearchTime
  if (timeSinceLastSearch > 300) {
    if (searchTimer) window.clearTimeout(searchTimer)
    router.get('/admin/estimates', { ...buildQuery(), page: 1 }, {
      preserveState: false,
      preserveScroll: true,
      replace: true
    });
  }
}

function changePage(pageNum: number) {
  const lastPage = metaSafe.value.last_page || 1;
  const page = Math.max(1, Math.min(pageNum, lastPage));
  router.get('/admin/estimates', { ...buildQuery(), page }, {
    preserveState: false,
    preserveScroll: true,
    replace: true
  });
}
// Log navigation attempts for easier debugging in browser

function goToCreate() { router.visit('/admin/estimates/create') }
function goToEdit(id: number) { router.visit(`/admin/estimates/${id}/edit`) }
function goToView(hash: string) { if (hash) { window.open(`/estimates/${hash}`, '_blank') } }
function goToInvoice(invoiceId: number) { router.visit(`/admin/invoices/${invoiceId}/edit`) }

async function generateInvoice(estimateId: number) {
  // Se for um lead, abre a página pública (Ver) igual ao botão Ver
  const estimate = estimates.value.data?.find((e: any) => e.id === estimateId)
  if (estimate && estimate.lead_id && !estimate.company_id) {
    // É um lead - abrir página pública em nova aba (mesma função do Ver)
    goToView(estimate.hash)
    return
  }

  try {
    const response = await fetch(`/admin/estimates/${estimateId}/generate-invoice`, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        'Content-Type': 'application/json'
      }
    })

    if (response.ok) {
      const data = await response.json()
      if (data.success) {
        toast.success('Fatura gerada com sucesso!')
        // Recarregar a página para atualizar a lista com o novo status (Aceito) e invoice_id
        setTimeout(() => {
          changePage(metaSafe.value.current_page || 1)
        }, 500)
      } else {
        toast.error(data.error || 'Erro ao gerar fatura')
      }
    } else {
      const error = await response.json()
      toast.error(error.error || 'Erro ao gerar fatura')
    }
  } catch (error: any) {
    toast.error('Erro ao gerar fatura: ' + error.message)
  }
}

// menu state
const openMenuId = ref<number | null>(null)
const currentEstimate = ref<any | null>(null)
const menuTop = ref(0)
const menuLeft = ref(0)
const menuRef = ref<HTMLElement | null>(null)
const MENU_WIDTH = 176

// Statistics toggle and data (match invoices layout)
const showStatistics = ref(false)
const statistics = computed(() => {
  const stats = (page.props as any).statistics || {
    total: 0,
    pending: 0,
    accepted: 0,
    rejected: 0,
    total_value: 0,
    pending_value: 0,
    accepted_value: 0
  }
  return stats
})

function positionMenu(rect: DOMRect) { const dropdownOffset = 4; let top = rect.bottom + window.scrollY + dropdownOffset; let left = rect.right + window.scrollX - MENU_WIDTH; const minLeft = window.scrollX + 4; const maxLeft = window.scrollX + window.innerWidth - MENU_WIDTH - 4; left = Math.min(Math.max(left, minLeft), maxLeft); const el = menuRef.value; const height = el?.offsetHeight || 200; if (top + height > window.scrollY + window.innerHeight) { top = rect.top + window.scrollY - height - dropdownOffset; if (top < window.scrollY + 4) top = Math.min(rect.bottom + window.scrollY + dropdownOffset, window.scrollY + window.innerHeight - height - 4) } menuLeft.value = left; menuTop.value = top }

function toggleMenu(est: any, e: MouseEvent) { if (openMenuId.value === est.id) { closeMenu(); return } currentEstimate.value = est; openMenuId.value = est.id; const target = e.currentTarget as HTMLElement; const rect = target.getBoundingClientRect(); nextTick(() => positionMenu(rect)) }
function closeMenu() { openMenuId.value = null; currentEstimate.value = null }

const onKeyDown = (ev: KeyboardEvent) => { if (ev.key === 'Escape') closeMenu() }
const onWindowChange = () => { if (openMenuId.value !== null) closeMenu() }

onMounted(() => {
  document.addEventListener('keydown', onKeyDown)
  window.addEventListener('scroll', onWindowChange, true)
  window.addEventListener('resize', onWindowChange)

  // Lógica para persistir o filtro padrão na URL na primeira carga
  const isDefaultSetInMemory = filters.value.dateStart !== '' && filters.value.dateEnd !== ''
  const isNotSetInUrl = !((page.props as any).filters?.dateStart || (page.props as any).filters?.dateEnd)

  if (isDefaultSetInMemory && isNotSetInUrl) {
    console.log('[DEBUG ONMOUNTED] Persistindo filtro padrão na URL.');
    search(true) // Chamada imediata para atualizar a URL com as datas padrão
  }

  // Garantir que o valor inicial esteja correto como string
  if (!filters.value.perPage) {
    filters.value.perPage = '25'
  }
})

onBeforeUnmount(() => { document.removeEventListener('keydown', onKeyDown); window.removeEventListener('scroll', onWindowChange, true); window.removeEventListener('resize', onWindowChange) })

function confirmDelete(id: number) { if (confirm('Tem certeza que deseja excluir este orçamento?')) { router.delete(`/admin/estimates/${id}`, { preserveScroll: true, onSuccess: () => { changePage(metaSafe.value.current_page || 1) } }) } }

function getStatusClass(status: string): string {
  const classes: Record<string, string> = {
    // English (current DB values)
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'accepted': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'rejected': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'expired': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
    'canceled': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
    // Portuguese variants (for backward compatibility)
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'aceito': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'recusado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'expirado': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
    'cancelado': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
    // Capitalized variants
    'Pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'Accepted': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'Rejected': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'Expired': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
    'Canceled': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400'
  }

  // Normalize undefined/null
  if (!status) return 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'

  return classes[status] || classes[status.toLowerCase()] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

function getStatusLabel(status: string): string {
  const labels: Record<string, string> = {
    // English (current DB values)
    'pending': 'Pendente',
    'accepted': 'Aceito',
    'rejected': 'Recusado',
    'expired': 'Expirado',
    'canceled': 'Cancelado',
    // Portuguese variants (backward compatibility)
    'pendente': 'Pendente',
    'aceito': 'Aceito',
    'recusado': 'Recusado',
    'expirado': 'Expirado',
    'cancelado': 'Cancelado',
    // Capitalized variants
    'Pending': 'Pendente',
    'Accepted': 'Aceito',
    'Rejected': 'Recusado',
    'Expired': 'Expirado',
    'Canceled': 'Cancelado',
    'Pendente': 'Pendente',
    'Aceito': 'Aceito',
    'Recusado': 'Recusado',
    'Expirado': 'Expirado',
    'Cancelado': 'Cancelado'
  }

  if (!status) return '-'

  return labels[status] || labels[status.toLowerCase()] || status
}

function getComputedStatus(est: any): string {
  // Status no BD agora é em inglês: 'pending', 'accepted', 'rejected', 'expired', 'canceled'
  // Normaliza para sempre retornar em inglês minúsculo
  const s = est?.status
  if (!s) return 'pending'

  const lower = String(s).toLowerCase().trim()

  // Normaliza valores antigos em português para inglês
  const map: Record<string, string> = {
    'pending': 'pending',
    'accepted': 'accepted',
    'rejected': 'rejected',
    'expired': 'expired',
    'canceled': 'canceled',
    // Compatibilidade com valores antigos em português
    'pendente': 'pending',
    'aceito': 'accepted',
    'recusado': 'rejected',
    'expirado': 'expired',
    'cancelado': 'canceled'
  }

  return map[lower] || 'pending'
}

// Safe meta wrapper to avoid undefined fields when backend returns different shapes
const metaSafe = computed(() => {
  const m = estimates.value.meta || {} as any
  return {
    current_page: m.current_page ?? m.currentPage ?? DEFAULT_META.current_page,
    last_page: m.last_page ?? m.lastPage ?? DEFAULT_META.last_page,
    per_page: m.per_page ?? m.perPage ?? DEFAULT_META.per_page,
    total: m.total ?? DEFAULT_META.total,
    from: m.from ?? DEFAULT_META.from,
    to: m.to ?? DEFAULT_META.to,
  }
})

// Display meta: normalize edge cases (requested page > last_page, use backend from/to)
const metaDisplay = computed(() => {
  const m = metaSafe.value
  const perPage = Number(m.per_page) || DEFAULT_META.per_page
  const total = Number(m.total) || 0
  const lastPage = Math.max(1, Number(m.last_page) || Math.ceil(total / perPage) || 1)
  const current = Math.min(Math.max(1, Number(m.current_page) || 1), lastPage)

  // Prefer backend values, only calculate if missing
  let from = Number(m.from) || 0
  let to = Number(m.to) || 0

  if (from === 0 && to === 0 && total > 0) {
    from = ((current - 1) * perPage) + 1
    to = Math.min(current * perPage, total)
  }

  return {
    current_page: current,
    last_page: lastPage,
    per_page: perPage,
    total: total,
    from: from,
    to: to,
  }
})

// Debug logging in development to inspect props/meta when navigation occurs
if (typeof import.meta !== 'undefined' && !import.meta.env?.PROD) {
  watch(() => (page.props as any).estimates, (val) => {
    try { console.debug('[estimates] page.props.estimates changed', val) } catch (e) { }
  })
  watch(metaSafe, (m) => {
    try { console.debug('[estimates] metaSafe', m) } catch (e) { }
  })

  // Always-on debugging (in case prod flag is set during local testing)
  watch(() => (page.props as any).estimates, (val) => { try { console.info('[estimates][always] page.props.estimates', val) } catch (e) { } }, { immediate: true })
  watch(metaSafe, (m) => { try { console.info('[estimates][always] metaSafe', m) } catch (e) { } }, { immediate: true })
}


function formatCurrency(value: number) { try { return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(value || 0)) } catch (e) { return String(value) } }
function formatDateShort(date: string | null | undefined) { if (!date) return '-'; try { const d = new Date(date); if (isNaN(d.getTime())) return '-'; const dd = String(d.getDate()).padStart(2, '0'); const mm = String(d.getMonth() + 1).padStart(2, '0'); const yy = String(d.getFullYear()).slice(-2); return `${dd}/${mm}/${yy}` } catch (e) { return '-' } }

function getClientName(est: any): string {
  // 1. Se tiver empresa (Cliente já cadastrado), mostra o nome da empresa
  if (est.company?.name) {
    return est.company.name
  }

  // 2. Se for Lead, monta o nome completo
  if (est.lead) {
    const firstName = est.lead.first_name || ''
    const lastName = est.lead.last_name || ''
    const fullName = `${firstName} ${lastName}`.trim()

    // Retorna nome completo, ou email, ou ID se não tiver nada
    return fullName || est.lead.email || `Lead #${est.lead.id}`
  }

  // 3. Se não tiver nada
  return '-'
}

</script>