<template>
  <AppLayout>
    <Head title="Solicitações de Logo" />

    <section class="px-8 md:px-12 pt-6 md:pt-8 pb-4 md:pb-6">
      <div class="flex items-center justify-between mb-5">
        <h1 class="text-2xl font-bold text-neutral-100">Logotipo</h1>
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
            href="/admin/logos/create" 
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
            <h3 class="text-sm text-neutral-400 mb-1">Pendentes</h3>
            <p class="text-2xl font-bold text-yellow-500">{{ statistics.pending }}</p>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-sm text-neutral-400 mb-1">Aguard. Pg</h3>
            <p class="text-2xl font-bold text-orange-500">{{ statistics.waiting_payment }}</p>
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
      <div v-if="logosData.data && logosData.data.length > 0" class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">ID</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Serviço</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Empresa</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Designer</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Prioridade</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Status</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Data</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-center text-xs md:text-sm font-semibold text-neutral-300">Concluído</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <!-- Renderizar grupos de status -->
              <template v-for="group in groupedLogos" :key="group.status">
                <!-- Items do grupo -->
                <tr v-for="logo in group.items" :key="logo.id" class="hover:bg-neutral-700 cursor-pointer" @click="goToView(logo.service_id)">
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">#{{ logo.service_id }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ getServiceType(logo.type || 'development') }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ logo.service?.company?.name || '-' }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ logo.service?.collaborator?.name || 'Não atribuído' }}</td>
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
        <p class="text-neutral-500">Não há solicitações de logo com os filtros aplicados.</p>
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
  logos: any
  filters: any
  companies: any[]
  statistics: any
}>()

console.log('Logos index component - props received:', {
  logos: props.logos,
  filters: props.filters,
  companies: props.companies,
})

const DEFAULT_LOGOS_META = { current_page: 1, last_page: 1, total: 0, per_page: 25, from: 0, to: 0 }

// Defensive logos computed: normalize several possible paginator shapes
const logosData = computed(() => {
  const p = (page.props as any).logos
  const meta = { ...DEFAULT_LOGOS_META }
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
  const m = logosData.value.meta || {} as any
  return {
    current_page: m.current_page ?? m.currentPage ?? DEFAULT_LOGOS_META.current_page,
    last_page: m.last_page ?? m.lastPage ?? DEFAULT_LOGOS_META.last_page,
    per_page: m.per_page ?? m.perPage ?? DEFAULT_LOGOS_META.per_page,
    total: m.total ?? DEFAULT_LOGOS_META.total,
    from: m.from ?? DEFAULT_LOGOS_META.from,
    to: m.to ?? DEFAULT_LOGOS_META.to,
  }
})

const showStatistics = ref(false)
const filters = ref({
  ...props.filters,
  status: props.filters?.status || '',
  priority: props.filters?.priority || '',
})

// Watch for props changes
watch(() => props.logos, (newVal) => {
  console.log('Logos prop changed:', newVal)
}, { deep: true })

const statistics = computed(() => {
  // Use statistics from props if available, otherwise calculate from current page data
  if (props.statistics) {
    return {
      total: props.statistics.total || 0,
      pending: props.statistics.pending || 0,
      waiting_payment: props.statistics.waiting_payment || 0,
      in_progress: props.statistics.in_progress || 0,
      awaiting_review: props.statistics.awaiting_review || 0,
      rejected: props.statistics.rejected || 0,
      completed: props.statistics.completed || 0,
    }
  }

  // Fallback to calculating from current page (should not happen with new backend)
  const data = logosData.value.data || []
  console.log('Computing statistics from page data:', data)
  return {
    total: logosData.value.meta.total || 0,
    pending: data.filter((s: any) => s.status === 'pending').length,
    waiting_payment: data.filter((s: any) => s.status === 'waiting_payment').length,
    in_progress: data.filter((s: any) => s.status === 'in_progress').length,
    awaiting_review: data.filter((s: any) => s.status === 'awaiting_review').length,
    rejected: data.filter((s: any) => s.status === 'rejected').length,
    completed: data.filter((s: any) => s.status === 'completed').length,
    canceled: data.filter((s: any) => s.status === 'canceled').length,
  }
})

const search = () => {
  try {
    const query: Record<string, any> = {}
    const f = filters.value as Record<string, any>

    console.log('Search called with filters:', f)

    // Sempre enviar perPage como número
    query.perPage = parseInt(f.perPage) || 25
    
    // Trimmer e validar q se existir
    if (f.q && String(f.q).trim() !== '') {
      query.q = String(f.q).trim()
    }
    
    if (f.status && String(f.status).trim() !== '') {
      query.status = String(f.status).trim()
    }
    
    if (f.priority && String(f.priority).trim() !== '') {
      query.priority = String(f.priority).trim()
    }

    console.log('Final query object:', query)

    router.get(`/admin/logos`, { ...query, page: 1 }, {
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

    console.log('ChangePage called for page:', pageNum, 'with filters:', f)

    // Sempre enviar perPage como número
    query.perPage = parseInt(f.perPage) || 25
    
    // Trimmer e validar q se existir
    if (f.q && String(f.q).trim() !== '') {
      query.q = String(f.q).trim()
    }
    
    if (f.status && String(f.status).trim() !== '') {
      query.status = String(f.status).trim()
    }
    
    if (f.priority && String(f.priority).trim() !== '') {
      query.priority = String(f.priority).trim()
    }

    console.log('Final query for changePage:', query)

    router.get(`/admin/logos`, { ...query, page: pageNum }, {
      preserveState: false,
      preserveScroll: true,
      replace: true
    })
  } catch (error) {
    console.error('Error in changePage function:', error)
  }
}

const goToEdit = (serviceId: number) => {
  console.log('Going to edit logo:', serviceId)
  router.visit(`/admin/logos/${serviceId}/edit`)
}

const goToView = (serviceId: number) => {
  console.log('Going to view logo:', serviceId)
  router.visit(`/admin/logos/${serviceId}`)
}

const getServiceType = (type: string) => {
  const types: Record<string, string> = {
    development: 'Desenvolver',
    vectorization: 'Vetorizar',
  }
  return types[type] || type
}

const getStatusLabel = (status: string) => {
  const labels: Record<string, string> = {
    pending: 'Pendente',
    waiting_payment: 'Pendente',
    in_progress: 'Andamento',
    awaiting_review: 'Aguardando Revisão',
    rejected: 'Rejeitado',
    completed: 'Concluído',
    canceled: 'Cancelado',
  }
  return labels[status] || status
}

const getStatusClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    waiting_payment: 'px-2 py-1 rounded bg-orange-900/50 text-orange-400',
    in_progress: 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    awaiting_review: 'px-2 py-1 rounded bg-purple-900/50 text-purple-400',
    rejected: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    completed: 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    canceled: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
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

// Ordenação de prioridades para sorting
const priorityOrder = { urgent: 0, high: 1, medium: 2, low: 3 }

// Agrupamento e ordenação por status e prioridade
const groupedLogos = computed(() => {
  const data = logosData.value.data || []
  
  // Define a ordem dos status que queremos exibir
  const statusOrder = ['rejected', 'pending', 'in_progress', 'awaiting_review', 'waiting_payment', 'completed', 'canceled']
  const statusLabels: Record<string, string> = {
    rejected: 'Recusado',
    pending: 'Pendente',
    in_progress: 'Em Andamento',
    awaiting_review: 'Aguardando Revisão',
    waiting_payment: 'Aguardando Pagamento',
    completed: 'Concluído',
    canceled: 'Cancelado',
  }

  const groups: Record<string, any[]> = {}
  statusOrder.forEach(status => {
    groups[status] = data.filter((logo: any) => logo.status === status)
  })

  // Ordenar cada grupo por prioridade
  Object.keys(groups).forEach(status => {
    groups[status].sort((a: any, b: any) => {
      const priorityA = priorityOrder[a.priority as keyof typeof priorityOrder] ?? 4
      const priorityB = priorityOrder[b.priority as keyof typeof priorityOrder] ?? 4
      return priorityA - priorityB
    })
  })

  // Retornar array de grupos com status e label
  return statusOrder
    .filter(status => groups[status].length > 0) // Apenas grupos com items
    .map(status => ({
      status,
      label: statusLabels[status],
      items: groups[status],
    }))
})
</script>
