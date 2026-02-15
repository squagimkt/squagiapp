<template>
  <AppLayout>
    <Head :title="`Faturas — ${lead.first_name} ${lead.last_name}`" />
    <LeadLayout :lead="lead" :invoices="invoices.data || invoices" current="invoices" @delete="deleteLead">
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
            <div v-if="lead.converted" class="px-4 py-2 bg-green-900/30 border border-green-500 text-green-400 rounded text-sm">
              ✓ Lead convertido
            </div>
          </div>
        </div>

        <!-- FATURAS VIEW -->
          <div v-show="showStatistics" class="mb-6">
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
              <div class="bg-neutral-800 p-4 rounded-lg">
                <h3 class="text-sm text-neutral-400 mb-1">Total</h3>
                <p class="text-2xl font-bold text-neutral-100">{{ statistics.total }}</p>
              </div>
              <div class="bg-neutral-800 p-4 rounded-lg">
                <h3 class="text-sm text-neutral-400 mb-1">Pendentes</h3>
                <p class="text-2xl font-bold text-yellow-500">{{ statistics.pending }}</p>
              </div>
              <div class="bg-neutral-800 p-4 rounded-lg">
                <h3 class="text-sm text-neutral-400 mb-1">Pagas</h3>
                <p class="text-2xl font-bold text-green-500">{{ statistics.approved }}</p>
              </div>
              <div class="bg-neutral-800 p-4 rounded-lg">
                <h3 class="text-sm text-neutral-400 mb-1">Recusadas</h3>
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
                <h3 class="text-sm text-neutral-400 mb-1">Valor Pago</h3>
                <p class="text-xl font-bold text-green-500">{{ formatCurrency(statistics.approved_value) }}</p>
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
                <option value="accepted">Paga</option>
                <option value="rejected">Recusada</option>
                <option value="expired">Expirada</option>
                <option value="draft">Rascunho</option>
                <option value="unpaid">Não Paga</option>
                <option value="overdue">Vencida</option>
                <option value="canceled">Cancelada</option>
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
                    <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Validade</th>
                    <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Status</th>
                    <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">Tipo</th>
                    <th class="px-2 py-2 md:px-4 md:py-3 text-right text-xs md:text-sm font-semibold text-neutral-300">Total</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-neutral-700">
                  <template v-if="invoices.data && invoices.data.length > 0">
                    <tr v-for="inv in invoices.data" :key="inv.id" class="hover:bg-neutral-700 cursor-pointer" @click="goToEdit(inv.id)">
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">{{ inv.id }}</td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDateShort(inv.date) }}</td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ inv.duedate_formatted || '-' }}</td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm"><span :class="getStatusClass(inv.status_label || inv.status)">{{ getStatusLabel(inv.status_label || inv.status) }}</span></td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">{{ inv.type || '—' }}</td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-right font-semibold text-neutral-100">{{ formatCurrency(inv.total) }}</td>
                    </tr>
                  </template>
                  <tr v-else>
                    <td colspan="6" class="px-4 py-8 text-center text-neutral-400">Nenhuma fatura encontrada para este lead</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div v-else class="text-center py-12" :style="{ background: '#1a1a1a', border: '1px solid #3a3a3a', borderRadius: '0.5rem' }">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-neutral-600 mx-auto mb-4"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.566.034-1.08.16-1.123.08-1.131.094-1.976 1.057-1.976 2.192V15.75M4.5 6.75h.75m0 0h.008v.008H5.25V6.75Zm0 2.25h.75m0 0h.008v.008H5.25V9Zm0 2.25h.75m0 0h.008v.008H5.25v-.008Z" /></svg>
            <h3 class="text-lg font-medium text-neutral-300 mb-2">Nenhuma fatura encontrada</h3>
            <p class="text-neutral-500">Não há faturas para este lead com os filtros aplicados.</p>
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

        <!-- Delete Confirmation Dialog -->
        <div v-if="showDeleteConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
          <div class="bg-neutral-800 border border-neutral-700 rounded p-6 w-full max-w-sm">
            <h3 class="text-lg font-semibold text-white mb-4">Confirmar Exclusão</h3>
            <p v-if="!lead.converted" class="text-neutral-300 mb-6">Tem certeza que deseja deletar este lead? Todas as estimativas, faturas, lembretes e notas será deletadas. Esta ação não pode ser desfeita.</p>
            <p v-else class="text-neutral-300 mb-6">Este lead foi convertido em cliente e não pode ser deletado.</p>
            <div class="flex gap-2 justify-end">
              <button @click="showDeleteConfirm = false" class="px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600">
                Fechar
              </button>
              <button v-if="!lead.converted" @click="confirmDelete" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                Deletar
              </button>
            </div>
          </div>
        </div>
      </section>
    </LeadLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { usePage, Head, router } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted } from 'vue'
import { useToast } from 'vue-toastification'

// Import AppLayout component
import AppLayout from '@/layouts/AppLayout.vue'
import LeadLayout from '@/components/LeadLayout.vue'
import DateRangePicker from '@/components/DateRangePicker.vue'

const toast = useToast()
const page = usePage()

const props = defineProps<{
  lead: any
  invoices: any
  statistics: any
  filters: any
}>()

const showDeleteConfirm = ref(false)

const lead = props.lead || {}
const invoices = ref(props.invoices || { data: [], meta: {} })
const statistics = ref(props.statistics || {})

const getDefaultFilters = (serverFilters: any = {}) => {
  const perPageValue = serverFilters.perPage !== undefined && serverFilters.perPage !== null 
    ? String(serverFilters.perPage)
    : '25'
  
  return {
    q: serverFilters.q || '',
    status: serverFilters.status || '',
    type: serverFilters.type || '',
    dateStart: serverFilters.dateStart || '',
    dateEnd: serverFilters.dateEnd || '',
    perPage: perPageValue
  }
}

const initFilters = (page.props as any).filters || {}
const filters = ref(getDefaultFilters(initFilters))

watch(() => (page.props as any).filters, (nf) => { if (nf) filters.value = getDefaultFilters(nf) }, { immediate: true })

const showStatistics = ref(false)
let searchTimeout: any = null

const paginationPages = computed(() => {
  const pages = []
  const start = Math.max(1, invoices.value.meta.current_page - 2)
  const end = Math.min(invoices.value.meta.last_page, invoices.value.meta.current_page + 2)
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  return pages
})

function handleSearchEnter() {
  search()
}

function goToEdit(id: number) {
  window.location.href = `/admin/invoices/${id}/edit`
}

function handleSearchBlur() {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    search()
  }, 300)
}

function buildQuery() {
  const data: Record<string, any> = {}
  const f = filters.value as Record<string, any>

  // Converter perPage para número
  const perPageNum = f.perPage !== undefined && f.perPage !== null && f.perPage !== '' 
    ? parseInt(f.perPage) 
    : 25
  data.perPage = perPageNum
  
  if (f.q && String(f.q).trim() !== '') data.q = String(f.q).trim()
  if (f.status && String(f.status).trim() !== '') data.status = String(f.status).trim()
  if (f.type && String(f.type).trim() !== '') data.type = String(f.type).trim()

  // Envia datas, mesmo vazias
  data.dateStart = f.dateStart || ''
  data.dateEnd = f.dateEnd || ''

  return data
}

function search(resetPage = false) {
  if (resetPage) filters.value.perPage = '25'
  
  router.get(`/admin/leads/${lead.id}/invoices`, { ...buildQuery(), page: resetPage ? 1 : undefined }, {
    preserveScroll: false,
    onSuccess: (page: any) => {
      invoices.value = page.props.invoices
      statistics.value = page.props.statistics
    }
  })
}

function changePage(pageNum: number) {
  router.get(`/admin/leads/${lead.id}/invoices`, { ...buildQuery(), page: pageNum }, {
    preserveScroll: false,
    onSuccess: (page: any) => {
      invoices.value = page.props.invoices
      statistics.value = page.props.statistics
    }
  })
}

function formatDateShort(date: string | null | undefined): string {
  if (!date) return '-'
  try {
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

function formatCurrency(value: number | null | undefined): string {
  if (!value) return 'R$ 0,00'
  return 'R$ ' + parseFloat(String(value || 0)).toLocaleString('pt-BR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

function getStatusClass(status: string | null | undefined): string {
  if (!status) return 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
  
  const s = String(status).toLowerCase().trim()
  const classes: Record<string, string> = {
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'accepted': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'paid': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'rejected': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'expired': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
    'draft': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    'unpaid': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'overdue': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'canceled': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
  }
  return classes[s] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

function getStatusLabel(status: string | null | undefined): string {
  if (!status) return '-'
  
  const s = String(status).toLowerCase().trim()
  const labels: Record<string, string> = {
    'pending': 'Pendente',
    'accepted': 'Paga',
    'paid': 'Paga',
    'rejected': 'Recusada',
    'expired': 'Expirada',
    'draft': 'Rascunho',
    'unpaid': 'Não Paga',
    'overdue': 'Vencida',
    'canceled': 'Cancelada',
  }
  
  return labels[s] || status
}

function deleteLead() {
  showDeleteConfirm.value = true
}

function confirmDelete() {
  router.delete(`/admin/leads/${props.lead.id}`, {
    onSuccess: () => {
      toast.success('Lead deletado com sucesso!')
      router.visit('/admin/leads')
    },
    onError: () => {
      toast.error('Erro ao deletar lead')
      showDeleteConfirm.value = false
    }
  })
}
</script>

<style scoped>
</style>
