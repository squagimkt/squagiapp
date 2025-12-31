<template>
  <AppLayout>
    <Head title="Registros de Atividade" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Registros de Atividade</h1>
      </div>

      <!-- Filtros -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
        <div class="w-full sm:flex sm:items-center gap-3 sm:flex-1">
          <select v-model="filters.perPage" @change="handlePerPageChange"
            class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
            :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }">
            <option value="10">10</option>
            <option value="25" selected>25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="0">Todos</option>
          </select>

          <div class="relative w-full sm:flex-1">
            <input v-model="filters.search" @keyup.enter="handleSearchEnter" @blur="handleSearchBlur" placeholder="Pesquisar ação..."
              class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border"
              :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }" />
          </div>
        </div>

        <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <select v-model="filters.user_type" @change="search"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;">
            <option value="">Tipo de Usuário</option>
            <option value="user">Usuário</option>
            <option value="system">Sistema</option>
            <option value="webhook">Webhook</option>
          </select>

          <select v-model="filters.category" @change="search"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;">
            <option value="">Categoria</option>
            <option value="financial">Financeiro</option>
            <option value="lead">Lead</option>
            <option value="system">Sistema</option>
            <option value="notification">Notificação</option>
            <option value="user">Usuário</option>
            <option value="company">Empresa</option>
            <option value="security">Segurança</option>
            <option value="integration">Integração</option>
          </select>

          <select v-model="filters.action" @change="search"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[140px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;">
            <option value="">Ação</option>
            <option value="created">Criado</option>
            <option value="updated">Atualizado</option>
            <option value="deleted">Deletado</option>
            <option value="viewed">Visualizado</option>
            <option value="sent">Enviado</option>
          </select>
        </div>
      </div>

      <!-- Tabela de Logs -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">
                  Usuário
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">
                  Ação
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden md:table-cell">
                  Tipo de Usuário
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">
                  Descrição
                </th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300 hidden lg:table-cell">
                  Data
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <template v-if="logs.data && logs.data.length > 0">
                <tr v-for="log in logs.data" :key="log.id" class="hover:bg-neutral-700 cursor-pointer" @click="goToDetail(log.id)">
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                    <div class="flex flex-col">
                      <span class="text-neutral-100 font-medium">{{ getUserName(log) }}</span>
                      <span class="text-xs text-neutral-400">{{ log.user?.email }}</span>
                    </div>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                    <span class="px-2 py-1 rounded text-xs font-medium" :class="getActionBadgeClass(log.action)">
                      {{ formatAction(log.action) }}
                    </span>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 hidden md:table-cell">
                    <span :class="getUserTypeBadgeClass(log.user_type)">
                      {{ getUserTypeLabel(log.user_type) }}
                    </span>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300 truncate">
                    {{ log.description }}
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-400 hidden lg:table-cell">
                    {{ formatDate(log.created_at) }}
                  </td>
                </tr>
              </template>
              <tr v-else>
                <td colspan="6" class="px-4 py-8 text-center text-neutral-400">Nenhum registro encontrado</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Paginação - Desabilitada quando perPage é 0 (Todos) -->
      <div v-if="logs.last_page > 1 && filterPerPageValue > 0" class="mt-4 flex justify-center">
        <PaginationControl 
          :meta="{ 
            current_page: logs.current_page, 
            last_page: logs.last_page, 
            total: logs.total, 
            per_page: logs.per_page, 
            from: logs.from, 
            to: logs.to 
          }" 
          @pagechange="changePage"
        />
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, defineAsyncComponent, computed } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const PaginationControl = defineAsyncComponent(() => import('@/components/PaginationControl.vue'))

const page = usePage()
let searchTimer: ReturnType<typeof setTimeout> | undefined
let lastSearchTime = 0

// Inicializar filtros a partir dos dados do servidor
const serverQuery = (page.props as any).query || {}
const filters = ref({
  search: serverQuery.search || '',
  user_type: serverQuery.user_type || '',
  category: serverQuery.category || '',
  action: serverQuery.action || '',
  perPage: String(serverQuery.perPage !== undefined && serverQuery.perPage !== null ? serverQuery.perPage : '25')
})

// Computed para obter o valor numérico de perPage com tratamento correto de 0
const filterPerPageValue = computed(() => {
  const val = filters.value.perPage
  return val !== undefined && val !== null && val !== ''
    ? parseInt(String(val))
    : 25
})

// Inicializar logs a partir dos dados do servidor
const serverLogs = (page.props as any).logs || {}
const logs = ref({
  data: serverLogs.data || [],
  current_page: serverLogs.current_page || 1,
  last_page: serverLogs.last_page || 1,
  total: serverLogs.total || 0,
  per_page: serverLogs.per_page || 25,
  from: serverLogs.from || 0,
  to: serverLogs.to || 0
})

// Construir query
function buildQuery() {
  const data: Record<string, any> = {}
  const perPageNum = filterPerPageValue.value >= 0 ? filterPerPageValue.value : 25
  data.perPage = perPageNum
  if (filters.value.search?.trim()) data.search = filters.value.search.trim()
  if (filters.value.user_type?.trim()) data.user_type = filters.value.user_type.trim()
  if (filters.value.category?.trim()) data.category = filters.value.category.trim()
  if (filters.value.action?.trim()) data.action = filters.value.action.trim()
  return data
}

// Search handlers
function handleSearchEnter() {
  if (searchTimer) window.clearTimeout(searchTimer)
  lastSearchTime = Date.now()
  search(true)
}

function handleSearchBlur() {
  const timeSinceLastSearch = Date.now() - lastSearchTime
  if (timeSinceLastSearch > 300) {
    if (searchTimer) window.clearTimeout(searchTimer)
    search(true)
  }
}

function handlePerPageChange() {
  const perPageNum = filterPerPageValue.value >= 0 ? filterPerPageValue.value : 25
  search(true)
}

// Função de busca
function search(...args: any[]) {
  const immediate = args[0] === true
  if (searchTimer) window.clearTimeout(searchTimer)
  
  const run = () => {
    router.get('/admin/logs', { ...buildQuery(), page: 1 }, { 
      preserveState: false, 
      preserveScroll: true, 
      replace: true 
    })
  }
  
  if (immediate) return run()
  searchTimer = window.setTimeout(run, 200)
}

// Mudar página
function changePage(pageNum: number) {
  router.get('/admin/logs', { ...buildQuery(), page: pageNum }, { 
    preserveState: false, 
    preserveScroll: true, 
    replace: true 
  })
}

// Formatadores
function formatAction(action: string): string {
  const actions: Record<string, string> = {
    'created': 'Criado',
    'updated': 'Atualizado',
    'deleted': 'Deletado',
    'viewed': 'Visualizado',
    'sent': 'Enviado',
    'imported': 'Importado',
    'exported': 'Exportado'
  }
  return actions[action] || action
}

function getActionBadgeClass(action: string): string {
  const classes: Record<string, string> = {
    'created': 'bg-green-500/20 text-green-300',
    'updated': 'bg-blue-500/20 text-blue-300',
    'deleted': 'bg-red-500/20 text-red-300',
    'viewed': 'bg-purple-500/20 text-purple-300',
    'sent': 'bg-orange-500/20 text-orange-300',
    'imported': 'bg-indigo-500/20 text-indigo-300',
    'exported': 'bg-pink-500/20 text-pink-300'
  }
  return classes[action] || 'bg-gray-500/20 text-gray-300'
}

function getUserTypeLabel(userType: string): string {
  const labels: Record<string, string> = {
    'user': 'Usuário',
    'system': 'Sistema',
    'webhook': 'Webhook'
  }
  return labels[userType] || userType
}

function getUserName(log: any): string {
  if (log.user && log.user.first_name) {
    return `${log.user.first_name} ${log.user.last_name || ''}`.trim()
  }
  return log.user_name || 'Sistema'
}

function getUserTypeBadgeClass(userType: string): string {
  const classes: Record<string, string> = {
    'user': 'text-blue-300',
    'system': 'text-gray-400',
    'webhook': 'text-purple-300'
  }
  return classes[userType] || 'text-gray-400'
}

function formatDate(date: string): string {
  return new Date(date).toLocaleString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

// Ir para detalhe
function goToDetail(logId: number) {
  router.visit(`/admin/logs/${logId}/view`)
}
</script>