<template>
  <AppLayout>
    <Head title="Serviços" />

    <section class="px-8 md:px-12 pt-6 md:pt-8 pb-4 md:pb-6">
      <div class="flex items-center justify-between mb-5">
        <h1 class="text-2xl font-bold text-neutral-100">Serviços</h1>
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
        </div>
      </div>

      <!-- Estatísticas -->
      <div v-show="showStatistics" class="mb-6">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Pendentes</h3>
            <p class="text-2xl font-bold text-yellow-500">{{ statistics.pending }}</p>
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
            <h3 class="text-sm text-neutral-400 mb-1">Concluídos</h3>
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
            <option value="rejected">Recusado</option>
            <option value="in_progress">Em Andamento</option>
            <option value="pending">Pendente</option>
            <option value="awaiting_review">Aguardando Revisão</option>
            <option value="completed">Concluído</option>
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

          <select 
            v-model="filters.type"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] flex-1 sm:flex-none"
            style="background: #262626; color: #818081; border-color: #3a3a3a;"
            @change="search"
          >
            <option value="">Todos os serviços</option>
            <option value="logo">Logotipo</option>
            <option value="art">Arte</option>
          </select>
        </div>
      </div>

      <!-- Tabela -->
      <div v-if="servicesData.data && servicesData.data.length > 0" class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">ID</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Serviço</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Tipo</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Empresa</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Prioridade</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Status</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-center text-xs md:text-sm font-semibold text-neutral-300">Concluído</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <tr v-for="logo in servicesData.data" :key="logo.id" class="hover:bg-neutral-700 cursor-pointer" @click="goToView(logo.service_id)">
                <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">#{{ logo.service_id }}</td>
                <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ getServiceTypeLabel(logo.service?.type) }}</td>
                <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ getWorkTypeLabel(logo.type) }}</td>
                <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ logo.service?.company?.name || '-' }}</td>
                <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                  <span :class="getPriorityClass(logo.priority || 'low')">
                    {{ getPriorityLabel(logo.priority || 'low') }}
                  </span>
                </td>
                <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                  <span :class="getStatusClass(logo.status)">
                    {{ getStatusLabel(logo.status) }}
                  </span>
                </td>
                <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ formatDate(logo.created_at) }}</td>
                <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-center">
                  {{ logo.service?.completed_at ? formatDate(logo.service.completed_at) : '-' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Empty State -->
      <div v-else class="text-center py-12" :style="{ background: '#1a1a1a', border: '1px solid #3a3a3a', borderRadius: '0.5rem' }">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-neutral-600 mx-auto mb-4">
          <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
        </svg>
        <h3 class="text-lg font-medium text-neutral-300 mb-2">Nenhum serviço encontrado</h3>
        <p class="text-neutral-500">Não há serviços com os filtros aplicados.</p>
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
  services: any
  filters: any
  statistics: any
}>()

const DEFAULT_SERVICES_META = { current_page: 1, last_page: 1, total: 0, per_page: 25, from: 0, to: 0 }

// Defensive services computed: normalize several possible paginator shapes
const servicesData = computed(() => {
  const p = (page.props as any).services
  const meta = { ...DEFAULT_SERVICES_META }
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
  const m = servicesData.value.meta || {} as any
  return {
    current_page: m.current_page ?? m.currentPage ?? DEFAULT_SERVICES_META.current_page,
    last_page: m.last_page ?? m.lastPage ?? DEFAULT_SERVICES_META.last_page,
    per_page: m.per_page ?? m.perPage ?? DEFAULT_SERVICES_META.per_page,
    total: m.total ?? DEFAULT_SERVICES_META.total,
    from: m.from ?? DEFAULT_SERVICES_META.from,
    to: m.to ?? DEFAULT_SERVICES_META.to,
  }
})

const showStatistics = ref(false)
const filters = ref({
  ...props.filters,
  status: props.filters?.status || '',
  priority: props.filters?.priority || '',
  type: props.filters?.type || '',
})

// Watch for props changes
watch(() => props.services, (newVal) => {
  console.log('Services prop changed:', newVal)
}, { deep: true })

const statistics = computed(() => {
  // Use statistics from props if available, otherwise calculate from current page data
  if (props.statistics) {
    return {
      total: props.statistics.total || 0,
      pending: props.statistics.pending || 0,
      in_progress: props.statistics.in_progress || 0,
      awaiting_review: props.statistics.awaiting_review || 0,
      rejected: props.statistics.rejected || 0,
      completed: props.statistics.completed || 0,
    }
  }

  // Fallback to calculating from current page
  const data = servicesData.value.data || []
  return {
    total: servicesData.value.meta.total || 0,
    pending: data.filter((s: any) => s.status === 'pending').length,
    in_progress: data.filter((s: any) => s.status === 'in_progress').length,
    awaiting_review: data.filter((s: any) => s.status === 'awaiting_review').length,
    rejected: data.filter((s: any) => s.status === 'rejected').length,
    completed: data.filter((s: any) => s.status === 'completed').length,
  }
})

const search = () => {
  try {
    const query: Record<string, any> = {}
    const f = filters.value as Record<string, any>

    query.perPage = parseInt(f.perPage) || 25
    
    if (f.q && String(f.q).trim() !== '') {
      query.q = String(f.q).trim()
    }
    
    if (f.status && String(f.status).trim() !== '') {
      query.status = String(f.status).trim()
    }
    
    if (f.priority && String(f.priority).trim() !== '') {
      query.priority = String(f.priority).trim()
    }

    if (f.type && String(f.type).trim() !== '') {
      query.type = String(f.type).trim()
    }

    router.get(`/colab/services`, { ...query, page: 1 }, {
      preserveState: false,
      preserveScroll: true,
      replace: true
    })
  } catch (error) {
    console.error('Error in search function:', error)
  }
}

const changePage = (pageNum: number) => {
  try {
    const query: Record<string, any> = {}
    const f = filters.value as Record<string, any>

    query.perPage = parseInt(f.perPage) || 25
    
    if (f.q && String(f.q).trim() !== '') {
      query.q = String(f.q).trim()
    }
    
    if (f.status && String(f.status).trim() !== '') {
      query.status = String(f.status).trim()
    }
    
    if (f.priority && String(f.priority).trim() !== '') {
      query.priority = String(f.priority).trim()
    }

    if (f.type && String(f.type).trim() !== '') {
      query.type = String(f.type).trim()
    }

    router.get(`/colab/services`, { ...query, page: pageNum }, {
      preserveState: false,
      preserveScroll: true,
      replace: true
    })
  } catch (error) {
    console.error('Error in changePage function:', error)
  }
}

const goToView = (serviceId: number) => {
  router.visit(`/colab/services/${serviceId}`)
}

const getServiceTypeLabel = (type: string) => {
  const labels: Record<string, string> = {
    art: 'Arte',
    logo: 'Logotipo',
    development: 'Desenvolvimento',
    vectorization: 'Vetorização',
  }
  return labels[type] || type
}

const getWorkTypeLabel = (type: string) => {
  const labels: Record<string, string> = {
    feed: 'Feed',
    story: 'Story',
    feed_story: 'Feed / Story',
    custom: 'Personalizado',
    development: 'Desenvolvimento',
    vectorization: 'Vetorização',
  }
  return labels[type] || type
}

const getStatusLabel = (status: string) => {
  const labels: Record<string, string> = {
    rejected: 'Recusado',
    in_progress: 'Em Andamento',
    pending: 'Pendente',
    awaiting_review: 'Aguardando Revisão',
    completed: 'Concluído',
    waiting_payment: 'Pendente',
    canceled: 'Cancelado',
  }
  return labels[status] || status
}

const getStatusClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    in_progress: 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    awaiting_review: 'px-2 py-1 rounded bg-purple-900/50 text-purple-400',
    rejected: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    completed: 'px-2 py-1 rounded bg-green-900/50 text-green-400',
  }
  return classes[status] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const getPriorityLabel = (priority: string) => {
  const labels: Record<string, string> = {
    low: 'Baixa',
    medium: 'Média',
    high: 'Alta',
    urgent: 'Urgente',
  }
  return labels[priority] || priority
}

const getPriorityClass = (priority: string) => {
  const classes: Record<string, string> = {
    low: 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    medium: 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    high: 'px-2 py-1 rounded bg-orange-900/50 text-orange-400',
    urgent: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
  }
  return classes[priority] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const formatDate = (date: string) => {
  if (!date) return '-'
  try {
    return new Date(date).toLocaleDateString('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
    })
  } catch (e) {
    console.error('Error formatting date:', date, e)
    return '-'
  }
}
</script>
