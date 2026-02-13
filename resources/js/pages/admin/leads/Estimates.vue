<template>
  <AppLayout>
    <Head :title="`Orçamentos — ${lead.first_name} ${lead.last_name}`" />
    <LeadLayout :lead="lead" current="estimates">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Orçamentos</h1>
          <div class="flex gap-3">
            <button @click="showHistory = !showHistory" class="px-4 py-2 rounded cursor-pointer flex items-center justify-center transition-colors" :class="showHistory ? 'bg-white hover:bg-neutral-100 text-black' : 'bg-blue-600 hover:bg-blue-700 text-white'" title="Mostrar/Ocultar Histórico">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5-10.5v10.5m0 0V8.25m0 12v-6m0 0H3.75M9 21H7.5a2.25 2.25 0 0 1-2.25-2.25V5.25A2.25 2.25 0 0 1 7.5 3h9a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21M9 3v12m12 0a2.25 2.25 0 0 1-2.25 2.25M15 21H7.5a2.25 2.25 0 0 1-2.25-2.25" />
              </svg>
            </button>
            <button @click="showStatistics = !showStatistics" v-show="!showHistory" class="px-4 py-2 rounded cursor-pointer flex items-center justify-center transition-colors" :class="showStatistics ? 'bg-white hover:bg-neutral-100 text-black' : 'bg-blue-600 hover:bg-blue-700 text-white'" title="Mostrar/Ocultar Estatísticas">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
              </svg>
            </button>
            <button 
              @click="goToCreate"
              v-show="!showHistory"
              class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors"
            >
              Novo
            </button>
          </div>
        </div>

        <!-- HISTÓRICO VIEW -->
        <div v-if="showHistory">
          <div v-if="timeline.length > 0" class="relative pl-6 sm:pl-8 w-full">
            <!-- Linha vertical -->
            <div class="absolute left-2 sm:left-3 top-0 bottom-0 w-0.5 bg-gradient-to-b from-blue-500 via-blue-400 to-transparent"></div>

            <!-- Eventos -->
            <div class="space-y-4 sm:space-y-5 md:space-y-6">
              <template v-for="(event, index) in timeline" :key="event.id">
                <!-- Ponto da timeline -->
                <div class="flex gap-3 sm:gap-4">
                  <!-- Círculo do timeline -->
                  <div class="flex flex-col items-center">
                    <div
                      :class="[
                        'w-4 h-4 sm:w-5 sm:h-5 rounded-full border-3 flex-shrink-0 -ml-6 sm:-ml-8 mt-1',
                        getEventColor(event.type)
                      ]"
                    ></div>
                  </div>

                  <!-- Conteúdo do evento -->
                  <div class="flex-1 min-w-0">
                    <!-- Data relativa -->
                    <p class="text-xs sm:text-sm text-neutral-400 mb-1 sm:mb-2">{{ formatRelativeDate(event.date) }}</p>

                    <!-- Card do evento -->
                    <div class="p-2 sm:p-3 md:p-4 rounded border border-neutral-700 bg-neutral-900/50 hover:bg-neutral-900 transition w-full overflow-x-hidden">
                      <!-- Cabeçalho do evento -->
                      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-2 mb-2 sm:mb-3">
                        <h3 class="text-sm sm:text-base font-medium text-white break-words flex-1 min-w-0">{{ event.title }}</h3>
                        <span
                          v-if="event.type === 'reminder' && event.status"
                          :class="[
                            'px-2 sm:px-3 py-0.5 sm:py-1 rounded text-xs font-semibold whitespace-nowrap flex-shrink-0',
                            event.status === 'sent'
                              ? 'bg-green-900/30 text-green-300'
                              : 'bg-yellow-900/30 text-yellow-300'
                          ]"
                        >
                          {{ event.status === 'sent' ? 'Enviado' : 'Pendente' }}
                        </span>
                        <span
                          v-else-if="event.type === 'estimate' && event.status"
                          :class="[
                            'px-2 sm:px-3 py-0.5 sm:py-1 rounded text-xs font-semibold whitespace-nowrap flex-shrink-0',
                            getEstimateStatusColor(event.status)
                          ]"
                        >
                          {{ formatEstimateStatus(event.status) }}
                        </span>
                      </div>

                      <!-- Descrição -->
                      <p v-if="event.description" class="text-xs sm:text-sm text-neutral-300 mb-2 sm:mb-3 break-words">{{ event.description }}</p>

                      <!-- Conteúdo específico por tipo -->
                      <div v-if="event.type === 'reminder' && event.reminder_date" class="text-xs sm:text-sm text-neutral-400 mb-2 sm:mb-3">
                        <p class="break-words">📅 Agendado para: {{ formatDateTime(event.reminder_date) }}</p>
                      </div>

                      <div v-if="event.type === 'estimate'" class="text-xs sm:text-sm text-neutral-400 mb-2 sm:mb-3">
                        <p class="break-words">💰 Valor: {{ formatCurrency(event.value) }}</p>
                        <p class="break-words">📝 Orçamento #{{ event.number }}</p>
                      </div>

                      <!-- Usuário que criou -->
                      <div v-if="event.user_name" class="text-xs text-neutral-500 break-words">
                        {{ event.user_name }}
                      </div>
                    </div>
                  </div>
                </div>
              </template>
            </div>
          </div>

          <!-- Mensagem vazia do histórico -->
          <div v-else class="text-center py-6 sm:py-8 md:py-12 px-2 sm:px-4" :style="{ background: '#1a1a1a', border: '1px solid #3a3a3a', borderRadius: '0.5rem' }">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-neutral-600 mx-auto mb-2 sm:mb-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5-10.5v10.5m0 0V8.25m0 12v-6m0 0H3.75M9 21H7.5a2.25 2.25 0 0 1-2.25-2.25V5.25A2.25 2.25 0 0 1 7.5 3h9a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21M9 3v12m12 0a2.25 2.25 0 0 1-2.25 2.25M15 21H7.5a2.25 2.25 0 0 1-2.25-2.25" />
            </svg>
            <h3 class="text-sm sm:text-base md:text-lg font-medium text-neutral-300 mb-1 sm:mb-2">Sem histórico</h3>
            <p class="text-xs sm:text-sm text-neutral-500">Nenhuma atividade registrada para este lead</p>
          </div>
        </div>

        <!-- ORÇAMENTOS VIEW -->
        <template v-else>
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
                <h3 class="text-sm text-neutral-400 mb-1">Aceitos</h3>
                <p class="text-2xl font-bold text-green-500">{{ statistics.approved }}</p>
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
                <option value="accepted">Aceito</option>
                <option value="rejected">Recusado</option>
                <option value="expired">Expirado</option>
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

          <div v-if="estimates.data.length > 0" class="bg-neutral-800 rounded-lg overflow-hidden">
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
                  <template v-if="estimates.data && estimates.data.length > 0">
                    <tr v-for="est in estimates.data" :key="est.id" class="hover:bg-neutral-700 cursor-pointer" @click="goToEdit(est.id)">
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">{{ est.id }}</td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDateShort(est.date) }}</td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ est.duedate_formatted || '-' }}</td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm"><span :class="getStatusClass(est.status_label || est.status)">{{ getStatusLabel(est.status_label || est.status) }}</span></td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">{{ est.type || '—' }}</td>
                      <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-right font-semibold text-neutral-100">{{ formatCurrency(est.total) }}</td>
                    </tr>
                  </template>
                  <tr v-else>
                    <td colspan="6" class="px-4 py-8 text-center text-neutral-400">Nenhum orçamento encontrado para este lead</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div v-else class="text-center py-12" :style="{ background: '#1a1a1a', border: '1px solid #3a3a3a', borderRadius: '0.5rem' }">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-neutral-600 mx-auto mb-4"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.566.034-1.08.16-1.123.08-1.131.094-1.976 1.057-1.976 2.192V15.75M4.5 6.75h.75m0 0h.008v.008H5.25V6.75Zm0 2.25h.75m0 0h.008v.008H5.25V9Zm0 2.25h.75m0 0h.008v.008H5.25v-.008Z" /></svg>
            <h3 class="text-lg font-medium text-neutral-300 mb-2">Nenhum orçamento encontrado</h3>
            <p class="text-neutral-500">Não há orçamentos para este lead com os filtros aplicados.</p>
          </div>

          <!-- Paginação - Desabilitada quando perPage é 0 (Todos) -->
          <div v-if="estimates.meta.last_page > 1 && parseInt(filters.perPage) > 0" class="mt-4 flex justify-center">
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
        </template>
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
  estimates: any
  statistics: any
  filters: any
}>()

const lead = props.lead || {}
const estimates = ref(props.estimates || { data: [], meta: {} })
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
const showHistory = ref(false)
const timeline = ref<any[]>([])
let searchTimeout: any = null

const paginationPages = computed(() => {
  const pages = []
  const start = Math.max(1, estimates.value.meta.current_page - 2)
  const end = Math.min(estimates.value.meta.last_page, estimates.value.meta.current_page + 2)
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  return pages
})

// Carregar timeline quando o componente montar
onMounted(() => {
  loadTimeline()
})

// Função para carregar timeline
function loadTimeline() {
  fetch(`/api/leads/${lead.id}/timeline`)
    .then(res => res.json())
    .then(data => {
      timeline.value = data.timeline || []
    })
    .catch(err => {
      console.error('Erro ao carregar timeline:', err)
      timeline.value = []
    })
}

// Calcular data relativa
function formatRelativeDate(date: string | Date): string {
  const now = new Date()
  const eventDate = new Date(date)
  const diffInMs = now.getTime() - eventDate.getTime()
  const diffInSeconds = Math.floor(diffInMs / 1000)
  const diffInMinutes = Math.floor(diffInSeconds / 60)
  const diffInHours = Math.floor(diffInMinutes / 60)
  const diffInDays = Math.floor(diffInHours / 24)
  const diffInWeeks = Math.floor(diffInDays / 7)
  const diffInMonths = Math.floor(diffInDays / 30)

  if (diffInSeconds < 60) {
    return 'Agora'
  } else if (diffInMinutes < 60) {
    return diffInMinutes === 1 ? '1 minuto atrás' : `${diffInMinutes} minutos atrás`
  } else if (diffInHours < 24) {
    return diffInHours === 1 ? '1 hora atrás' : `${diffInHours} horas atrás`
  } else if (diffInDays < 7) {
    return diffInDays === 1 ? '1 dia atrás' : `${diffInDays} dias atrás`
  } else if (diffInWeeks < 4) {
    return diffInWeeks === 1 ? '1 semana atrás' : `${diffInWeeks} semanas atrás`
  } else if (diffInMonths < 12) {
    return diffInMonths === 1 ? '1 mês atrás' : `${diffInMonths} meses atrás`
  } else {
    return '1 ano ou mais atrás'
  }
}

// Formatar data/hora completa
function formatDateTime(date: string | Date): string {
  const eventDate = new Date(date)
  return eventDate.toLocaleDateString('pt-BR', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}

// Cor do ponto no timeline conforme tipo
function getEventColor(type: string): string {
  const colors = {
    note: 'border-blue-500 bg-blue-500',
    reminder: 'border-yellow-500 bg-yellow-500',
    estimate: 'border-green-500 bg-green-500',
    activity: 'border-purple-500 bg-purple-500',
  }
  return colors[type as keyof typeof colors] || 'border-neutral-500 bg-neutral-500'
}

// Status do orçamento com cor
function getEstimateStatusColor(status: string): string {
  const colors = {
    draft: 'bg-neutral-900/30 text-neutral-300',
    sent: 'bg-blue-900/30 text-blue-300',
    accepted: 'bg-green-900/30 text-green-300',
    rejected: 'bg-red-900/30 text-red-300',
    expired: 'bg-orange-900/30 text-orange-300',
    converted: 'bg-purple-900/30 text-purple-300',
  }
  return colors[status as keyof typeof colors] || 'bg-neutral-900/30 text-neutral-300'
}

// Formatar nome do status
function formatEstimateStatus(status: string): string {
  const statusMap = {
    draft: 'Rascunho',
    sent: 'Enviado',
    accepted: 'Aceito',
    rejected: 'Rejeitado',
    expired: 'Expirado',
    converted: 'Convertido',
  }
  return statusMap[status as keyof typeof statusMap] || status
}

function goToCreate() {
  window.location.href = `/admin/estimates/create?lead_id=${lead.id}`
}

function goToEdit(id: number) {
  window.location.href = `/admin/estimates/${id}/edit`
}

function handleSearchEnter() {
  search()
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
  
  router.get(`/admin/leads/${lead.id}/estimates`, { ...buildQuery(), page: resetPage ? 1 : undefined }, {
    preserveScroll: false,
    onSuccess: (page: any) => {
      estimates.value = page.props.estimates
      statistics.value = page.props.statistics
    }
  })
}

function changePage(pageNum: number) {
  router.get(`/admin/leads/${lead.id}/estimates`, { ...buildQuery(), page: pageNum }, {
    preserveScroll: false,
    onSuccess: (page: any) => {
      estimates.value = page.props.estimates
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
    'rejected': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'expired': 'px-2 py-1 rounded bg-gray-900/50 text-gray-400',
  }
  return classes[s] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

function getStatusLabel(status: string | null | undefined): string {
  if (!status) return '-'
  
  const s = String(status).toLowerCase().trim()
  const labels: Record<string, string> = {
    'pending': 'Pendente',
    'accepted': 'Aceito',
    'rejected': 'Recusado',
    'expired': 'Expirado',
  }
  
  return labels[s] || status
}
</script>

<style scoped>
</style>
