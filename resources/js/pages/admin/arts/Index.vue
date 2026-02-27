<template>
  <AppLayout>
    <Head title="Solicitações de Arte" />

    <section class="px-8 md:px-12 pt-6 md:pt-8 pb-4 md:pb-6">
      <div class="flex items-center justify-between mb-5">
        <h1 class="text-2xl font-bold text-neutral-100">Arte</h1>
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
          <Link 
            href="/admin/arts/create" 
            class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors"
          >
            Novo
          </Link>
        </div>
      </div>

      <!-- Estatísticas -->
      <div v-show="showStatistics" class="mb-6">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Total</h3>
            <p class="text-2xl font-bold text-neutral-100">{{ statistics.total }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Pendente</h3>
            <p class="text-2xl font-bold text-yellow-500">{{ statistics.pending + statistics.waiting_payment }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Andamento</h3>
            <p class="text-2xl font-bold text-blue-500">{{ statistics.in_progress }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Aguardando Revisão</h3>
            <p class="text-2xl font-bold text-purple-500">{{ statistics.awaiting_review }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Rejeitado</h3>
            <p class="text-2xl font-bold text-red-500">{{ statistics.rejected }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Concluídas</h3>
            <p class="text-2xl font-bold text-green-500">{{ statistics.completed }}</p>
          </div>
        </div>
      </div>

      <!-- Filtros -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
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
          </select>

          <input 
            v-model="filters.q"
            @keyup.enter="search"
            placeholder="Pesquisar" 
            class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border" 
            :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }"
          />
        </div>

        <div class="flex gap-3 w-full sm:w-auto">
          <select 
            v-model="filters.status"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] flex-1 sm:flex-none"
            style="background: #262626; color: #818081; border-color: #3a3a3a;"
            @change="search"
          >
            <option value="">Todos os status</option>
            <option value="pending">Pendente</option>
            <option value="waiting_payment">Aguard. Pg</option>
            <option value="in_progress">Andamento</option>
            <option value="awaiting_review">Aguardando Revisão</option>
            <option value="rejected">Rejeitado</option>
            <option value="completed">Concluído</option>
            <option value="canceled">Cancelado</option>
          </select>

          <select 
            v-model="filters.priority"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] flex-1 sm:flex-none"
            style="background: #262626; color: #818081; border-color: #3a3a3a;"
            @change="search"
          >
            <option value="">Todas as prioridades</option>
            <option value="low">Baixa</option>
            <option value="medium">Média</option>
            <option value="high">Alta</option>
            <option value="urgent">Urgente</option>
          </select>
        </div>
      </div>

      <!-- Tabela com agrupamento por status -->
      <div v-if="artsData.data && artsData.data.length > 0" class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">ID</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Título</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Empresa</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Designer</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Tipo</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Prioridade</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Status</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-center text-xs md:text-sm font-semibold text-neutral-300">Concluído</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <!-- Renderizar grupos de status -->
              <template v-for="group in groupedArts" :key="group.status">
                <!-- Items do grupo -->
                <tr v-for="art in group.items" :key="art.id" class="hover:bg-neutral-700 cursor-pointer" @click="goToView(art.service_id)">
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">#{{ art.service_id }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ art.title || '-' }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ art.service?.company?.name || '-' }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ getCollaboratorName(art.service?.collaborator) || 'Não atribuído' }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ getTypeLabel(art.type) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                    <span :class="getPriorityClass(art.priority || 'low')">
                      {{ getPriorityLabel(art.priority || 'low') }}
                    </span>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                    <span :class="getStatusClass(art.status)">
                      {{ getStatusLabel(art.status) }}
                    </span>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDate(art.created_at) }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-center">
                    {{ art.service?.completed_at ? formatDate(art.service.completed_at) : '-' }}
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Empty State -->
      <div v-else class="text-center py-12" :style="{ background: '#1a1a1a', border: '1px solid #3a3a3a', borderRadius: '0.5rem' }">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-neutral-600 mx-auto mb-4">
          <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
        </svg>
        <h3 class="text-lg font-medium text-neutral-300 mb-2">Nenhuma solicitação encontrada</h3>
        <p class="text-neutral-500">Não há solicitações de arte com os filtros aplicados.</p>
      </div>

      <!-- Paginação -->
      <div v-if="metaSafe.last_page > 1" class="mt-4 flex justify-center">
        <PaginationControl 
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
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, watch, defineAsyncComponent } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

// Import components
const PaginationControl = defineAsyncComponent(() => import('@/components/PaginationControl.vue'))

const page = usePage()

const props = defineProps<{
  arts: any
  filters: any
  companies: any[]
  statistics: any
}>()

const DEFAULT_ARTS_META = { current_page: 1, last_page: 1, total: 0, per_page: 25, from: 0, to: 0 }

// Defensive arts computed: normalize several possible paginator shapes
const artsData = computed(() => {
  const p = (page.props as any).arts
  const meta = { ...DEFAULT_ARTS_META }
  let data: any[] = []

  if (!p) return { data, meta }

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

  if (Array.isArray(p)) {
    data = p
    return { data, meta }
  }

  return { data, meta }
})

const metaSafe = computed(() => artsData.value.meta || DEFAULT_ARTS_META)

const showStatistics = ref(false)

// Group arts by status
const groupedArts = computed(() => {
  const groups: Record<string, any> = {}
  const statusOrder = ['rejected', 'pending', 'in_progress', 'awaiting_review', 'waiting_payment', 'completed', 'canceled']
  
  artsData.value.data.forEach(art => {
    const status = art.status || 'pending'
    if (!groups[status]) {
      groups[status] = { status, items: [] }
    }
    groups[status].items.push(art)
  })

  return statusOrder.map(s => groups[s]).filter(g => g)
})

// Local filters ref
const showSearch = ref(false)
const filters = ref({
  q: props.filters.q || '',
  status: props.filters.status || '',
  priority: props.filters.priority || '',
  perPage: props.filters.perPage || '25',
})

const search = () => {
  router.get('/admin/arts', filters.value, { preserveScroll: true })
}

const changePage = (page: number) => {
  const newFilters = {
    ...filters.value,
    page,
  }
  router.get('/admin/arts', newFilters, { preserveScroll: true })
}

const goToView = (serviceId: string) => {
  router.visit(`/admin/arts/${serviceId}`)
}

const getStatusLabel = (status: string) => {
  const labels = {
    pending: 'Pendente',
    in_progress: 'Em Andamento',
    awaiting_review: 'Aguardando Revisão',
    rejected: 'Reprovado',
    completed: 'Concluído',
    canceled: 'Cancelado',
    waiting_payment: 'Aguardando Pagamento',
  }
  return labels[status as keyof typeof labels] || status
}

const getStatusClass = (status: string) => {
  const classes = {
    pending: 'px-2 py-1 bg-yellow-900 text-yellow-200 rounded',
    in_progress: 'px-2 py-1 bg-blue-900 text-blue-200 rounded',
    awaiting_review: 'px-2 py-1 bg-purple-900 text-purple-200 rounded',
    rejected: 'px-2 py-1 bg-red-900 text-red-200 rounded',
    completed: 'px-2 py-1 bg-green-900 text-green-200 rounded',
    canceled: 'px-2 py-1 bg-gray-900 text-gray-200 rounded',
    waiting_payment: 'px-2 py-1 bg-orange-900 text-orange-200 rounded',
  }
  return classes[status as keyof typeof classes] || 'px-2 py-1 bg-neutral-700 text-neutral-200 rounded'
}

const getPriorityLabel = (priority: string) => {
  const labels = {
    low: 'Baixa',
    medium: 'Média',
    high: 'Alta',
    urgent: 'Urgente',
  }
  return labels[priority as keyof typeof labels] || priority
}

const getPriorityClass = (priority: string) => {
  const classes = {
    low: 'px-2 py-1 bg-blue-900 text-blue-200 rounded',
    medium: 'px-2 py-1 bg-green-900 text-green-200 rounded',
    high: 'px-2 py-1 bg-orange-900 text-orange-200 rounded',
    urgent: 'px-2 py-1 bg-red-900 text-red-200 rounded',
  }
  return classes[priority as keyof typeof classes] || 'px-2 py-1 bg-neutral-700 text-neutral-200 rounded'
}

const getTypeLabel = (type: string) => {
  const labels = {
    feed: 'Feed',
    story: 'Story',
    feed_story: 'Feed e Story',
    custom: 'Customizado',
  }
  return labels[type as keyof typeof labels] || type
}

const getCollaboratorName = (collaborator: any) => {
  if (!collaborator) return null
  return `${collaborator.first_name || ''} ${collaborator.last_name || ''}`.trim()
}

const formatDate = (date: string) => {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('pt-BR')
}

// Watch for filter changes from parent
watch(() => props.filters, (newFilters) => {
  filters.value = {
    q: newFilters.q || '',
    status: newFilters.status || '',
    priority: newFilters.priority || '',
    perPage: newFilters.perPage || '25',
  }
}, { deep: true })
</script>
