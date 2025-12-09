<template>
  <AppLayout>
    <Head title="Usuários" />

    <section class="p-4 md:p-6">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Usuários</h1>

      <!-- Filtros movidos para o componente AdminDataTable -->

      <AdminDataTable
        :items="usersData"
        :meta="usersMeta"
        :initialQuery="query"
        :initialPerPage="perPage"
        @new="goNew"
        @companies="goCompanies"
        @toggle="onToggle"
        @rowclick="onRowClick"
        @pagechange="onPageChange"
        @search="onSearch"
        @perpage="onPerPageChange"
      />

      <!-- Paginação gerenciada dentro de AdminDataTable (removido o controle duplicado) -->
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AdminDataTable from '../../../components/AdminDataTable.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'

const page = usePage()
const pageProps = page.props as any

// Reactive state
const users = ref(pageProps.users || { data: [], meta: { current_page: 1, last_page: 1, total: 0, per_page: 10 } })
const query = ref(pageProps.q || '')
const perPage = ref(Number(pageProps.perPage) || 10)
const currentPage = ref(users.value.meta.current_page)

// Computed props for AdminDataTable
const usersData = computed(() => users.value.data || [])
const usersMeta = computed(() => ({
  current_page: users.value.meta.current_page || 1,
  last_page: users.value.meta.last_page || 1,
  total: users.value.meta.total || 0,
  per_page: users.value.meta.per_page || 10,
  from: users.value.meta.from || 0,
  to: users.value.meta.to || 0,
}))

// Keep local users in sync when Inertia updates page props
watch(() => (page.props as any).users, (newUsers) => {
  if (!newUsers) return
  // Normalize shape: server returns { data, meta }
  users.value = newUsers
  // sync current page
  currentPage.value = users.value.meta?.current_page || 1
})

// Actions
function goNew() {
  router.visit('/admin/users/create')
}

function goCompanies() {
  router.visit('/admin/companies')
}

async function onToggle(payload: any) {
  const id = payload?.id
  const status = payload?.status ?? null
  if (!id && id !== 0) return

  const url = `/admin/users/${id}/toggle`
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

  try {
    await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify(status !== null ? { status } : {})
    })
  } finally {
    loadUsers() // refresh list after toggle
  }
}

function onRowClick(payload: any) {
  const id = payload?.id
  if (!id && id !== 0) return
  router.visit(`/admin/users/${id}/view`)
}

// Pagination handlers
// function changePage(pageNumber: number) {
//   currentPage.value = pageNumber
//   loadUsers()
// }

// Fetch users via GET with query params
function loadUsers() {
  router.get(
    '/admin/users',
    {
      q: query.value,
      perPage: perPage.value,
      page: currentPage.value
    },
    {
      preserveState: false,
      preserveScroll: true,
      replace: true
    }
  )
}

// Handlers from AdminDataTable
function onSearch(payload: any) {
    // payload = { q }
    query.value = payload?.q ?? '';
    currentPage.value = 1; // Resetar para a primeira página
    loadUsers();
}

function onPerPageChange(n: number) {
  perPage.value = Number(n) || 10
  currentPage.value = 1
  loadUsers()
}


// Update page when AdminDataTable emits pagechange
// function onPageChange(newPage: number) {
//   changePage(newPage)
// }
function onPageChange(payload: any) { 
  // 1. Atualiza as variáveis com os valores do payload (q, perPage, page)
  currentPage.value = payload.page;
  query.value = payload.q; 
  perPage.value = payload.perPage;
  
  // 2. Chama a busca Inertia
  loadUsers(); 
}
</script>

<style scoped>
/* page-specific dark background tweaks can go here */
</style>
