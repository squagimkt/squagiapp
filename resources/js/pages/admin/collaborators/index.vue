<template>
  <AppLayout>
    <Head title="Colaboradores" />

    <section class="p-4 md:p-6">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Colaboradores</h1>

      <AdminDataTable
        :items="usersData"
        :meta="usersMeta"
        :initialQuery="query"
        :initialPerPage="perPage"
        :showRole="true"
        @rowclick="onRowClick"
        @new="onNew"
        @pagechange="onPageChange"
        @search="onSearch"
        @perpage="onPerPageChange"
        @toggle="onToggle"
      />
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AdminDataTable from '../../../components/AdminDataTable.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'

const page = usePage()
const pageProps = page.props as any

// Reactive state
const usersData = ref(pageProps.usersData || [])
const usersMeta = ref(pageProps.usersMeta || { 
  current_page: 1, 
  last_page: 1, 
  total: 0, 
  per_page: 10,
  from: 0,
  to: 0
})
const query = ref(pageProps.q || '')
const perPage = ref(pageProps.usersMeta?.per_page || 10)
const currentPage = ref(pageProps.usersMeta?.current_page || 1)

// Keep local data in sync when Inertia updates page props
watch(
  () => (page.props as any).usersData,
  (newData) => {
    if (newData) usersData.value = newData
  },
  { immediate: false }
)

watch(
  () => (page.props as any).usersMeta,
  (newMeta) => {
    if (newMeta) {
      usersMeta.value = newMeta
      perPage.value = newMeta.per_page || 10
      currentPage.value = newMeta.current_page || 1
    }
  },
  { immediate: false }
)

function onRowClick(payload: any) {
  const id = payload?.id
  if (!id && id !== 0) return
  router.visit(`/admin/collaborators/${id}/view`)
}

function onNew() {
  // Navigate to the dedicated collaborators creation page.
  // This opens the page where admins can create a 'colab' or 'admin'.
  router.visit('/admin/collaborators/create')
}

// Pagination and filtering handlers
function loadUsers(page?: number, q?: string, perPage?: number) {
  const params: any = {
    page: page || currentPage.value,
    q: q !== undefined ? q : query.value,
    perPage: perPage || perPage.value
  }
  
  router.get(
    '/admin/collaborators',
    params,
    {
      preserveState: false,
      preserveScroll: true
    }
  )
}

// Handlers from AdminDataTable
function onSearch(payload: any) {
  query.value = payload?.q ?? ''
  currentPage.value = 1
  loadUsers(1, query.value, perPage.value)
}

function onPerPageChange(n: number) {
  perPage.value = Math.max(1, Number(n) || 10)
  currentPage.value = 1
  loadUsers(1, query.value, perPage.value)
}

function onPageChange(payload: any) {
  const newPage = payload?.page || 1
  const q = payload?.q || query.value
  const pp = payload?.perPage || perPage.value
  
  if (newPage >= 1 && newPage <= usersMeta.value.last_page) {
    currentPage.value = newPage
    query.value = q
    perPage.value = pp
    loadUsers(newPage, q, pp)
  }
}

function onToggle(payload: any) {
  const { id, status } = payload
  if (!id && id !== 0) return
  
  fetch(`/admin/collaborators/${id}/toggle`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    },
    body: JSON.stringify({ status })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      // Atualiza o item localmente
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
</script>
