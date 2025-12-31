
<template>
  <AppLayout>
    <Head title="Empresas" />

    <section class="p-4 md:p-6">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Empresas</h1>

      <CompaniesDataTable
        :items="companiesData"
        :meta="companiesMeta"
        :initialQuery="query"
        :initialPerPage="perPage"
        @new="goNew"
        @users="goUsers"
        @toggle="onToggle"
        @rowclick="onRowClick"
        @pagechange="onPageChange"
        @search="onSearch"
        @perpage="onPerPageChange"
      />

      <!-- QuickLinkModal removed -->
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import CompaniesDataTable from '@/components/CompaniesDataTable.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'
// QuickLinkModal removed — feature disabled

const page = usePage()
const pageProps = page.props as any
// showQuickLinkModal removed

const companies = ref(pageProps.companies || { data: [], meta: { current_page: 1, last_page: 1, total: 0, per_page: 25 } })
const query = ref(pageProps.q || '')
const perPage = ref(Number(pageProps.perPage) >= 0 ? Number(pageProps.perPage) : 25)
const currentPage = ref(companies.value.meta.current_page)

const companiesData = computed(() => companies.value.data || [])
const companiesMeta = computed(() => ({
  current_page: companies.value.meta.current_page || 1,
  last_page: companies.value.meta.last_page || 1,
  total: companies.value.meta.total || 0,
  per_page: companies.value.meta.per_page || 10,
  from: companies.value.meta.from || 0,
  to: companies.value.meta.to || 0,
}))

watch(() => (page.props as any).companies, (newCompanies) => {
  if (!newCompanies) return
  companies.value = newCompanies
  currentPage.value = companies.value.meta?.current_page || 1
})

watch(() => (page.props as any).q, (newQ) => {
  query.value = newQ || ''
})

function goNew() {
  router.visit('/admin/companies/create')
}

function goUsers() {
  router.visit('/admin/users')
}

async function onToggle(payload: any) {
  const id = payload?.id
  const status = payload?.status ?? null
  if (!id && id !== 0) return

  const url = `/admin/companies/${id}/toggle`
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
    loadCompanies()
  }
}

function onRowClick(payload: any) {
  const id = payload?.id
  if (!id && id !== 0) return
  router.visit(`/admin/companies/${id}/view`)
}

function changePage(pageNumber: number) {
  // Se perPage é 0 (Todos), não permite mudança de página
  if (perPage.value === 0) return
  currentPage.value = pageNumber
  loadCompanies()
}

// QuickLink feature removed

function loadCompanies() {
  router.get(
    '/admin/companies',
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

function onSearch(payload: any) {
  query.value = payload?.q ?? ''
  currentPage.value = 1
  loadCompanies()
}

function onPerPageChange(n: number) {
  const numValue = Number(n)
  perPage.value = numValue >= 0 ? numValue : 25
  currentPage.value = 1
  loadCompanies()
}

function onPageChange(newPage: number) {
  changePage(newPage)
}
</script>

<style scoped>
/* keep page-specific styles minimal */
</style>
