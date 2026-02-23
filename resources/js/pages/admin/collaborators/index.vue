<template>
  <AppLayout>
    <Head title="Colaboradores" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Colaboradores</h1>
        <button @click="onNew" class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded">Novo</button>
      </div>

      <!-- Filtros -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
        <div class="w-full sm:flex sm:items-center gap-3 sm:flex-1">
          <!-- Seletor de página size -->
          <select v-model="filters.perPage" @change="handlePerPageChange"
            class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
            :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }">
            <option value="10">10</option>
            <option value="25" selected>25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="0">Todos</option>
          </select>

          <!-- Input de pesquisa -->
          <div class="relative w-full sm:flex-1">
            <input v-model="filters.q" @keyup.enter="handleSearchEnter" @blur="handleSearchBlur" placeholder="Pesquisar"
              class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border"
              :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }" />
          </div>
        </div>
      </div>

      <!-- Tabela -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">ID</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Nome</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">E-mail</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">WhatsApp</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-left text-xs md:text-sm font-semibold text-neutral-300">Cargo</th>
                <th class="px-2 py-2 md:px-4 md:py-3 text-center text-xs md:text-sm font-semibold text-neutral-300">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <template v-if="usersData.length > 0">
                <tr v-for="user in usersData" :key="user.id" class="hover:bg-neutral-700 cursor-pointer"
                  @click="onRowClick(user)">
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">{{ user.id }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-100">{{ user.first_name }} {{ user.last_name }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ user.email }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm text-neutral-300">{{ user.phone || '—' }}</td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-xs md:text-sm">
                    <span :class="`px-2 py-1 ${getRoleBadgeClass(user.role)} rounded text-xs font-semibold`">
                      {{ getRoleLabel(user.role) }}
                    </span>
                  </td>
                  <td class="px-2 py-2 md:px-4 md:py-3 text-center">
                    <button @click.stop="toggleStatus(user)" class="relative inline-flex h-6 w-11 items-center rounded-full" 
                      :class="user.status ? 'bg-green-600' : 'bg-gray-600'">
                      <span class="inline-block h-4 w-4 transform rounded-full bg-white transition"
                        :class="user.status ? 'translate-x-6' : 'translate-x-1'" />
                    </button>
                  </td>
                </tr>
              </template>
              <tr v-else>
                <td colspan="6" class="px-4 py-8 text-center text-neutral-400">Nenhum colaborador encontrado</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Paginação - Desabilitada quando perPage é 0 (Todos) -->
      <div v-if="usersMeta.last_page > 1 && filterPerPageValue > 0" class="mt-4 flex justify-center">
        <PaginationControl 
          :meta="usersMeta"
          @pagechange="handlePageChange"
        />
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, watch, computed, defineAsyncComponent } from 'vue'

const PaginationControl = defineAsyncComponent(() => import('@/components/PaginationControl.vue'))

const page = usePage()
const pageProps = page.props as any

// Reactive state
const usersData = ref(pageProps.usersData || [])
const usersMeta = ref(pageProps.usersMeta || { 
  current_page: 1, 
  last_page: 1, 
  total: 0, 
  per_page: 25,
  from: 0,
  to: 0
})

// Função para garantir valores padrão corretos
const getDefaultFilters = (serverFilters: any = {}) => {
  const perPageValue = serverFilters.perPage !== undefined && serverFilters.perPage !== null
    ? String(serverFilters.perPage)
    : '25'
  return {
    q: serverFilters.q || '',
    perPage: perPageValue
  }
}

const initFilters = (page.props as any).filters || {}
const filters = ref(getDefaultFilters(initFilters))

// Computed para obter o valor numérico de perPage com tratamento correto de 0
const filterPerPageValue = computed(() => {
  const val = filters.value.perPage
  return val !== undefined && val !== null && val !== ''
    ? parseInt(String(val))
    : 25
})

// Keep local data in sync when Inertia updates page props
watch(
  () => (page.props as any).usersData,
  (newData: any) => {
    if (newData) usersData.value = newData
  },
  { immediate: false }
)

watch(
  () => (page.props as any).usersMeta,
  (newMeta: any) => {
    if (newMeta) {
      usersMeta.value = newMeta
    }
  },
  { immediate: false }
)

watch(
  () => (page.props as any).filters,
  (newFilters: any) => {
    if (newFilters) {
      filters.value = getDefaultFilters(newFilters)
    }
  },
  { immediate: true }
)

function onRowClick(user: any) {
  if (!user || !user.id) return
  router.visit(`/admin/collaborators/${user.id}/view`)
}

function onNew() {
  router.visit('/admin/collaborators/create')
}

// Build query params
function buildQuery() {
  const data: Record<string, any> = {}
  const perPageNum = filterPerPageValue.value >= 0 ? filterPerPageValue.value : 25
  data.perPage = perPageNum
  if (filters.value.q && String(filters.value.q).trim() !== '') {
    data.q = String(filters.value.q).trim()
  }
  return data
}

// Search handlers
let searchTimer: number | undefined
let lastSearchTime = 0

function handleSearchEnter() {
  if (searchTimer) window.clearTimeout(searchTimer)
  lastSearchTime = Date.now()
  router.get('/admin/collaborators', { ...buildQuery(), page: 1 }, { preserveState: false, preserveScroll: true, replace: true })
}

function handleSearchBlur() {
  const timeSinceLastSearch = Date.now() - lastSearchTime
  if (timeSinceLastSearch > 300) {
    if (searchTimer) window.clearTimeout(searchTimer)
    router.get('/admin/collaborators', { ...buildQuery(), page: 1 }, { preserveState: false, preserveScroll: true, replace: true })
  }
}

function handlePerPageChange() {
  const perPageNum = filterPerPageValue.value >= 0 ? filterPerPageValue.value : 25
  router.get('/admin/collaborators', { ...buildQuery(), page: 1 }, { preserveState: false, preserveScroll: true, replace: true })
}

function handlePageChange(pageNum: number) {
  router.get('/admin/collaborators', { ...buildQuery(), page: pageNum }, { preserveState: false, preserveScroll: true, replace: true })
}

// Handlers from AdminDataTable (compatibilidade com o componente)
function onSearch(payload: any) {
  filters.value.q = payload?.q ?? ''
  handleSearchEnter()
}

function onPerPageChange(n: number) {
  const perPageNum = n >= 0 ? n : 25
  filters.value.perPage = String(perPageNum)
  handlePerPageChange()
}

function onPageChange(payload: any) {
  const newPage = payload?.page || 1
  if (newPage >= 1 && newPage <= usersMeta.value.last_page) {
    handlePageChange(newPage)
  }
}

function toggleStatus(user: any) {
  const { id, status } = user
  if (!id && id !== 0) return
  
  fetch(`/admin/collaborators/${id}/toggle`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    },
    body: JSON.stringify({ status: status ? 0 : 1 })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      const index = usersData.value.findIndex((u: any) => u.id === id)
      if (index !== -1) {
        usersData.value[index].status = data.status
      }
      console.log('Status atualizado com sucesso!')
    }
  })
  .catch(error => {
    console.error('Erro ao atualizar status:', error)
  })
}

function getRoleLabel(role: string): string {
  switch (role) {
    case 'admin':
      return 'Administrador'
    case 'designer':
      return 'Designer'
    case 'traffic_manager':
      return 'Traffic Manager'
    case 'developer':
      return 'Desenvolvedor'
    case 'developer_wp':
      return 'Desenvolvedor WordPress'
    case 'manager':
      return 'Gerenciador'
    case 'financial':
      return 'Financeiro'
    case 'accounting':
      return 'Contabilidade'
    case 'lawyer':
      return 'Advogado'
    case 'seller':
      return 'Vendedor'
    default:
      return role
  }
}

function getRoleBadgeClass(role: string): string {
  const colors: Record<string, string> = {
    'admin': 'bg-purple-900 text-purple-200',
    'designer': 'bg-blue-900 text-blue-200',
    'traffic_manager': 'bg-cyan-900 text-cyan-200',
    'developer': 'bg-green-900 text-green-200',
    'developer_wp': 'bg-emerald-900 text-emerald-200',
    'manager': 'bg-indigo-900 text-indigo-200',
    'financial': 'bg-rose-900 text-rose-200',
    'accounting': 'bg-orange-900 text-orange-200',
    'lawyer': 'bg-yellow-900 text-yellow-200',
    'seller': 'bg-fuchsia-900 text-fuchsia-200',
  }
  return colors[role] || 'bg-gray-700 text-gray-200'
}
</script>
