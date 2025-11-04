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
const usersMeta = ref(pageProps.usersMeta || { current_page: 1, last_page: 1, total: 0, per_page: 10 })
const query = ref(pageProps.q || '')
const perPage = ref(Number(usersMeta.value.per_page) || 10)
const currentPage = ref(usersMeta.value.current_page || 1)

// Keep local data in sync when Inertia updates page props
watch(() => (page.props as any).usersData, (newData) => {
  if (newData) usersData.value = newData
})

watch(() => (page.props as any).usersMeta, (newMeta) => {
  if (newMeta) {
    usersMeta.value = newMeta
    currentPage.value = newMeta.current_page || 1
  }
})

function onRowClick(payload: any) {
  const id = payload?.id
  if (!id && id !== 0) return
  router.visit(`/admin/collaborators/${id}/view`)
}

function onNew() {
  // Open the general user creation form and preselect role=colab so it's easy to create collaborators.
  // The users create page will read the "role" query param and preselect the role if supported.
  router.visit('/admin/users/create?role=colab')
}

// Pagination handlers
function changePage(pageNumber: number) {
  currentPage.value = pageNumber
  loadUsers()
}

// Fetch users via GET with query params
function loadUsers() {
  router.get(
    '/admin/collaborators',
    {
      q: query.value,
      perPage: perPage.value,
      page: currentPage.value
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true
    }
  )
}

// Handlers from AdminDataTable
function onSearch(payload: any) {
  query.value = payload?.q ?? ''
  currentPage.value = 1
  loadUsers()
}

function onPerPageChange(n: number) {
  perPage.value = Number(n) || 10
  currentPage.value = 1
  loadUsers()
}

function onPageChange(newPage: number) {
  changePage(newPage)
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
