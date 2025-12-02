<template>
  <AppLayout>
    <Head title="Orçamentos" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Orçamentos</h1>
        <div class="flex gap-3">
          <button
            @click="showStatistics = !showStatistics"
            class="px-4 py-2 rounded cursor-pointer flex items-center justify-center transition-colors"
            :class="showStatistics ? 'bg-white hover:bg-neutral-100 text-black' : 'bg-blue-600 hover:bg-blue-700 text-white'"
            title="Mostrar/Ocultar Estatísticas"
          >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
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
          <select v-model="filters.perPage" @change="search" class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto">
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
          </select>

          <div class="relative w-full sm:flex-1">
            <input v-model="filters.q" @input="search" placeholder="Pesquisar" class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border" />
          </div>
        </div>

        <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <select v-model="filters.status" class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto" style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search">
            <option value="">Todos os status</option>
            <option value="pendente">Pendente</option>
            <option value="aceito">Aceito</option>
            <option value="recusado">Recusado</option>
            <option value="expirado">Expirado</option>
          </select>

          <select v-model="filters.type" class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto" style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search">
            <option value="">Todos os tipos</option>
            <option value="Avulso">Avulso</option>
            <option value="Recorrente">Recorrente</option>
          </select>

          <DateRangePicker v-model:model-date-start="filters.dateStart" v-model:model-date-end="filters.dateEnd" @apply="search(true)" />
        </div>
      </div>

      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">ID</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Vencimento</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Status</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">Tipo</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">Cliente</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-right text-xs md:text-sm font-semibold text-neutral-300">Total</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-center text-xs md:text-sm font-semibold text-neutral-300">Ações</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <template v-if="estimates.data && estimates.data.length > 0">
                <tr v-for="est in estimates.data" :key="est.id" class="hover:bg-neutral-700 cursor-pointer" @click="goToEdit(est.id)">
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">{{ est.id }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDateShort(est.date) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDateShort(est.duedate) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm"><span :class="getStatusClass(getComputedStatus(est))">{{ getStatusLabel(getComputedStatus(est)) }}</span></td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">{{ est.type || '—' }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">{{ getClientName(est) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-right font-semibold text-neutral-100">{{ formatCurrency(est.total) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-center">
                    <div v-if="est.status !== 'rejected'" class="relative inline-block text-left">
                      <button @click.stop="toggleMenu(est, $event)" class="px-2 py-1 rounded hover:bg-neutral-600 focus:outline-none" title="Ações">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-neutral-300 transform rotate-90">
                          <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM18 10a2 2 0 11-4 0 2 2 0 014 0z" />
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
      <div v-if="estimates.meta && estimates.meta.last_page > 1" class="mt-4 flex justify-center">
        <div class="flex flex-col items-center gap-3">
          <div class="flex items-center gap-2">
            <button @click="changePage(estimates.meta.current_page - 1)" :disabled="estimates.meta.current_page === 1" class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600" :class="estimates.meta.current_page === 1 ? 'text-neutral-500' : 'text-neutral-300 hover:bg-neutral-700'">«</button>
            <div class="flex gap-2">
              <button v-for="page in paginationPages" :key="page" @click="changePage(page)" class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium" :class="page === estimates.meta.current_page ? 'bg-blue-600 text-white' : 'bg-transparent border border-neutral-600 text-neutral-300 hover:bg-neutral-700'">{{ page }}</button>
            </div>
            <button @click="changePage(estimates.meta.current_page + 1)" :disabled="estimates.meta.current_page === estimates.meta.last_page" class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600" :class="estimates.meta.current_page === estimates.meta.last_page ? 'text-neutral-500' : 'text-neutral-300 hover:bg-neutral-700'">»</button>
          </div>
          <div class="text-xs md:text-sm text-neutral-300 text-center">Mostrando {{ estimates.meta.from }}-{{ estimates.meta.to }} de {{ estimates.meta.total }} registros</div>
        </div>
      </div>

      <teleport to="body">
        <div v-show="openMenuId !== null" class="fixed inset-0 z-[60]" @click="closeMenu">
          <div @click.stop ref="menuRef" class="absolute w-44 origin-top-right rounded-md bg-neutral-800 border border-neutral-700 shadow-lg" :style="{ top: menuTop + 'px', left: menuLeft + 'px' }">
            <div class="py-1">
              <button v-if="currentEstimate" @click.prevent="goToView(currentEstimate.hash); closeMenu()" class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Ver</button>
              <button v-if="currentEstimate" @click.prevent="goToEdit(currentEstimate.id); closeMenu()" class="block w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700">Editar</button>
              <button v-if="currentEstimate" @click.prevent="confirmDelete(currentEstimate.id); closeMenu()" class="block w-full text-left px-4 py-2 text-sm text-red-300 hover:bg-red-700/30">Deletar</button>
            </div>
          </div>
        </div>
      </teleport>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted, nextTick, defineAsyncComponent } from 'vue'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const DateRangePicker = defineAsyncComponent(() => import('@/components/DateRangePicker.vue'))

const page = usePage()

const DEFAULT_META = { current_page: 1, last_page: 1, total: 0, per_page: 10, from: 0, to: 0 }

const estimates = computed(() => {
  const p = (page.props as any).estimates
  return {
    data: (p && Array.isArray(p.data) ? p.data : []),
    meta: (p && p.meta) ? p.meta : { ...DEFAULT_META }
  }
})

const getDefaultFilters = (serverFilters: any = {}) => ({ q: serverFilters.q || '', status: serverFilters.status || '', type: serverFilters.type || '', dateStart: serverFilters.dateStart || '', dateEnd: serverFilters.dateEnd || '', perPage: parseInt(serverFilters.perPage) || 10 })

const initFilters = (page.props as any).filters || {}
const filters = ref(getDefaultFilters(initFilters))

watch(() => (page.props as any).filters, (nf) => { if (nf) filters.value = getDefaultFilters(nf) }, { immediate: true })

let searchTimer: number | undefined
function buildQuery() {
  const data: Record<string, any> = {}
  const f = filters.value as Record<string, any>
  
  // Sempre inclui perPage, garantindo valor padrão
  data.perPage = f.perPage || 10
  if (f.q && String(f.q).trim() !== '') data.q = String(f.q).trim()
  if (f.status && String(f.status).trim() !== '') data.status = String(f.status).trim()
  if (f.type && String(f.type).trim() !== '') data.type = String(f.type).trim()
  if (f.dateStart) data.dateStart = f.dateStart
  if (f.dateEnd) data.dateEnd = f.dateEnd
  
  return data
}

function search(...args:any[]){ const immediate = args[0] === true; if (searchTimer) window.clearTimeout(searchTimer); const run = () => router.get('/admin/estimates', { ...buildQuery(), page: 1 }, { preserveState: true, preserveScroll: true, replace: true }); if (immediate) return run(); searchTimer = window.setTimeout(run, 200) }
function changePage(pageNum:number){ router.get('/admin/estimates', { ...buildQuery(), page: pageNum }, { preserveState: true, preserveScroll: true, replace: true }) }

function goToCreate(){ router.visit('/admin/estimates/create') }
function goToEdit(id:number){ router.visit(`/admin/estimates/${id}/edit`) }
function goToView(hash:string){ if (hash) { window.open(`/estimates/${hash}`, '_blank') } }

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

function positionMenu(rect:DOMRect){ const dropdownOffset = 4; let top = rect.bottom + window.scrollY + dropdownOffset; let left = rect.right + window.scrollX - MENU_WIDTH; const minLeft = window.scrollX + 4; const maxLeft = window.scrollX + window.innerWidth - MENU_WIDTH - 4; left = Math.min(Math.max(left, minLeft), maxLeft); const el = menuRef.value; const height = el?.offsetHeight || 200; if (top + height > window.scrollY + window.innerHeight) { top = rect.top + window.scrollY - height - dropdownOffset; if (top < window.scrollY + 4) top = Math.min(rect.bottom + window.scrollY + dropdownOffset, window.scrollY + window.innerHeight - height - 4) } menuLeft.value = left; menuTop.value = top }

function toggleMenu(est:any, e:MouseEvent){ if (openMenuId.value === est.id) { closeMenu(); return } currentEstimate.value = est; openMenuId.value = est.id; const target = e.currentTarget as HTMLElement; const rect = target.getBoundingClientRect(); nextTick(() => positionMenu(rect)) }
function closeMenu(){ openMenuId.value = null; currentEstimate.value = null }

const onKeyDown = (ev:KeyboardEvent) => { if (ev.key === 'Escape') closeMenu() }
onMounted(() => { document.addEventListener('keydown', onKeyDown) })

function confirmDelete(id:number){ if (confirm('Tem certeza que deseja excluir este orçamento?')) { router.delete(`/admin/estimates/${id}`, { preserveScroll: true, onSuccess: () => { changePage(estimates.value.meta.current_page) } }) } }

function getStatusClass(status: string): string {
  const classes: Record<string,string> = {
    // Portuguese (preferred)
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'aceito': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'recusado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'expirado': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
    // capitalized Portuguese variants (in case some code sends them)
    'Pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'Aceito': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'Recusado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'Expirado': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
    // English compatibility (legacy)
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'accepted': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'rejected': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'expired': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400'
  }

  // Normalize undefined/null
  if (!status) return 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'

  return classes[status] || classes[status.toLowerCase()] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

function getStatusLabel(status: string): string {
  const labels: Record<string,string> = {
    // Portuguese (preferred)
    'pendente': 'Pendente',
    'aceito': 'Aceito',
    'recusado': 'Recusado',
    'expirado': 'Expirado',
    // capitalized Portuguese
    'Pendente': 'Pendente',
    'Aceito': 'Aceito',
    'Recusado': 'Recusado',
    'Expirado': 'Expirado',
    // English compatibility
    'pending': 'Pendente',
    'accepted': 'Aceito',
    'rejected': 'Recusado',
    'expired': 'Expirado'
  }

  if (!status) return '-'

  return labels[status] || labels[status.toLowerCase()] || status
}

function getComputedStatus(est: any): string {
  // Normalize status returned from the API/DB to prefer Portuguese keys
  // Stored values should be one of: 'pendente','aceito','recusado','expirado'
  const s = est?.status
  if (!s) return 'pendente'
  // If coming from older code or external sources, map English -> Portuguese
  const map: Record<string,string> = {
    'pending': 'pendente',
    'accepted': 'aceito',
    'rejected': 'recusado',
    'expired': 'expirado',
    'Pendente': 'pendente',
    'Aceito': 'aceito',
    'Recusado': 'recusado',
    'Expirado': 'expirado'
  }
  if (map[s]) return map[s]
  // If already a Portuguese lowercase value, return as-is
  const lower = s.toLowerCase()
  if (['pendente', 'aceito', 'recusado', 'expirado'].includes(lower)) return lower
  return s
}

const paginationPages = computed(() => { const total = estimates.value.meta.last_page || 1; const current = estimates.value.meta.current_page || 1; const pages: number[] = []; const maxPages = 5; let start = Math.max(1, current - Math.floor(maxPages / 2)); const end = Math.min(total, start + maxPages - 1); if (end - start < maxPages - 1) start = Math.max(1, end - maxPages + 1); for (let i = start; i <= end; i++) pages.push(i); return pages })

function formatCurrency(value:number){ try { return new Intl.NumberFormat('pt-BR',{ style:'currency', currency:'BRL' }).format(Number(value||0)) } catch(e){ return String(value) } }
function formatDateShort(date:string|null|undefined){ if (!date) return '-'; try { const d = new Date(date); if (isNaN(d.getTime())) return '-'; const dd = String(d.getDate()).padStart(2,'0'); const mm = String(d.getMonth()+1).padStart(2,'0'); const yy = String(d.getFullYear()).slice(-2); return `${dd}/${mm}/${yy}` } catch(e){ return '-' } }

function getClientName(est: any): string {
  // Prioridade: Company > Lead > "-"
  if (est.company?.name) {
    return est.company.name
  }
  if (est.lead) {
    const firstName = est.lead.first_name || ''
    const lastName = est.lead.last_name || ''
    const fullName = `${firstName} ${lastName}`.trim()
    return fullName || est.lead.email || `Lead #${est.lead.id}`
  }
  return '-'
}

</script>
