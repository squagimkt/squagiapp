<template>
  <AppLayout>
    <Head title="Colaboradores" />

    <section class="p-4 md:p-6">
      <div class="flex items-center justify-between mb-5">
        <h1 class="text-2xl font-bold text-neutral-100">Colaboradores</h1>
        <button @click="goToCreate" class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors">
          Novo
        </button>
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
      </div>

      <!-- Tabela -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">ID</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Nome</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Email</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Telefone</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Cargo</th>
                <th class="px-4 py-3 text-center text-sm font-semibold text-neutral-300">Ações</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <tr v-for="user in collaborators.data" :key="user.id" class="hover:bg-neutral-700 cursor-pointer" @click="goToView(user.id)">
                <td class="px-4 py-3 text-neutral-100">{{ user.id }}</td>
                <td class="px-4 py-3 text-neutral-100">{{ user.first_name }} {{ user.last_name }}</td>
                <td class="px-4 py-3 text-neutral-300">{{ user.email || '-' }}</td>
                <td class="px-4 py-3 text-neutral-300">{{ user.phone || '-' }}</td>
                <td class="px-4 py-3 text-neutral-300">{{ user.role }}</td>
                <td class="px-4 py-3 text-center">
                  <button @click.stop="editUser(user.id)" class="px-2 py-1 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 mr-2">Editar</button>
                  <button @click.stop="deleteUser(user.id)" class="px-2 py-1 rounded bg-red-700 text-white hover:bg-red-600">Excluir</button>
                </td>
              </tr>
              <tr v-if="!collaborators.data || collaborators.data.length===0">
                <td colspan="6" class="px-4 py-6 text-center text-neutral-400">Nenhum colaborador encontrado</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Paginação - Desabilitada quando perPage é 0 (Todos) -->
      <div v-if="collaborators.meta.last_page > 1 && parseInt(filters.perPage) > 0" class="mt-4 flex justify-center">
        <div class="flex flex-col items-center gap-3">
          <div class="flex items-center gap-2">
            <button @click="changePage(collaborators.meta.current_page - 1)" :disabled="collaborators.meta.current_page === 1" class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600" :class="collaborators.meta.current_page === 1 ? 'text-neutral-500' : 'text-neutral-300 hover:bg-neutral-700'">«</button>
            <div class="flex gap-2">
              <button v-for="page in paginationPages" :key="page" @click="changePage(page)" class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium" :class="page === collaborators.meta.current_page ? 'bg-blue-600 text-white' : 'bg-transparent border border-neutral-600 text-neutral-300 hover:bg-neutral-700'">{{ page }}</button>
            </div>
            <button @click="changePage(collaborators.meta.current_page + 1)" :disabled="collaborators.meta.current_page === collaborators.meta.last_page" class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600" :class="collaborators.meta.current_page === collaborators.meta.last_page ? 'text-neutral-500' : 'text-neutral-300 hover:bg-neutral-700'">»</button>
          </div>
          <div class="text-xs md:text-sm text-neutral-300 text-center">Mostrando {{ collaborators.meta.from }}-{{ collaborators.meta.to }} de {{ collaborators.meta.total }} registros</div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { ref, computed, watch } from 'vue'

const page = usePage()

const collaborators = computed(() => (page.props as any).collaborators || { data: [], meta: { current_page: 1, last_page: 1, total: 0, per_page: 25, from: 0, to: 0 } })

const initFilters = (page.props as any).filters || {}
const filters = ref({
  q: initFilters.q || '',
  perPage: initFilters.perPage !== undefined && initFilters.perPage !== null 
    ? String(initFilters.perPage)
    : '25'
})

watch(() => (page.props as any).filters, (newFilters: any) => {
  if (newFilters) {
    const perPageValue = newFilters.perPage !== undefined && newFilters.perPage !== null 
      ? String(newFilters.perPage)
      : '25'
    filters.value = {
      q: newFilters.q || '',
      perPage: perPageValue
    }
  }
}, { immediate: true })

const paginationPages = computed(() => {
  const total = collaborators.value.meta.last_page
  const current = collaborators.value.meta.current_page
  const pages: number[] = []
  const maxPages = 5
  let start = Math.max(1, current - Math.floor(maxPages / 2))
  const end = Math.min(total, start + maxPages - 1)
  if (end - start < maxPages - 1) {
    start = Math.max(1, end - maxPages + 1)
  }
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  return pages
})

let searchTimer: number | undefined
let enterPressed = false

function buildQuery() {
  const data: Record<string, any> = {}
  const f = filters.value as Record<string, any>

  const perPageNum = f.perPage !== undefined && f.perPage !== null && f.perPage !== '' 
    ? parseInt(f.perPage) 
    : 25
  data.perPage = perPageNum
  if (f.q && String(f.q).trim() !== '') data.q = String(f.q).trim()
  return data
}

function search() {
  if (searchTimer) window.clearTimeout(searchTimer)
  searchTimer = window.setTimeout(() => {
    router.get('/admin/collaborators', { ...buildQuery(), page: 1 }, {
      preserveState: false,
      preserveScroll: true,
      replace: true,
      only: ['collaborators', 'filters']
    })
  }, 150)
}

function handleSearchEnter() {
  enterPressed = true
  if (searchTimer) window.clearTimeout(searchTimer)
  router.get('/admin/collaborators', { ...buildQuery(), page: 1 }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
    only: ['collaborators', 'filters']
  })
}

function handleSearchBlur() {
  if (enterPressed) {
    enterPressed = false
    return
  }
  
  if (searchTimer) window.clearTimeout(searchTimer)
  router.get('/admin/collaborators', { ...buildQuery(), page: 1 }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
    only: ['collaborators', 'filters']
  })
}

function changePage(pageNum: number) {
  router.get('/admin/collaborators', { ...buildQuery(), page: pageNum }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
    only: ['collaborators', 'filters']
  })
}

function goToView(id: number) {
  router.visit(`/admin/collaborators/${id}/view`)
}

function goToCreate() {
  router.visit('/admin/collaborators/create')
}

function editUser(id: number) {
  router.visit(`/admin/collaborators/${id}/view`)
}

function deleteUser(id: number) {
  if (confirm('Tem certeza que deseja excluir este colaborador?')) {
    router.delete(`/admin/collaborators/${id}`, {
      preserveScroll: true,
      onSuccess: () => {
        changePage(collaborators.value.meta.current_page)
      }
    })
  }
}
</script>
