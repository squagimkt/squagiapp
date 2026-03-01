<template>
  <AppLayout>
    <Head :title="`Meus Ganhos`" />

    <section class="px-4 md:px-6 pt-6 pb-4 md:pb-6">
      <div class="flex items-center justify-between mb-5">
        <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Meus Ganhos</h1>
        <div class="flex items-center gap-3">
          <!-- Toggle analytics button -->
          <button @click="toggleAnalytics" :class="[
            'px-3 py-2 rounded flex items-center justify-center transition-colors',
            showAnalytics
              ? 'bg-white text-neutral-900 hover:bg-neutral-100 border border-neutral-300'
              : 'bg-blue-600 text-white hover:bg-blue-700'
          ]" aria-label="Alternar estatísticas" :aria-pressed="showAnalytics">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
              stroke="currentColor" class="w-5 h-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z"></path>
              <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z"></path>
            </svg>
          </button>
        </div>
      </div>

      <!-- Analytics (hidden by default, shown when clicking the blue icon) -->
      <div v-if="showAnalytics" class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-neutral-900 p-4 rounded">
          <div class="text-sm text-neutral-400">Pendentes</div>
          <div class="text-2xl font-bold text-yellow-500">{{ analytics.pending }}</div>
          <div class="text-sm text-neutral-400 mt-1">R$ {{ formatMoney(analytics.pendingValue) }}</div>
        </div>
        <div class="bg-neutral-900 p-4 rounded">
          <div class="text-sm text-neutral-400">Solicitados</div>
          <div class="text-2xl font-bold text-orange-500">{{ analytics.requested }}</div>
          <div class="text-sm text-neutral-400 mt-1">R$ {{ formatMoney(analytics.requestedValue) }}</div>
        </div>
        <div class="bg-neutral-900 p-4 rounded">
          <div class="text-sm text-neutral-400">Recebidos</div>
          <div class="text-2xl font-bold text-green-500">{{ analytics.received }}</div>
          <div class="text-sm text-neutral-400 mt-1">R$ {{ formatMoney(analytics.receivedValue) }}</div>
        </div>
      </div>

      <!-- Request Payment Button -->
      <div v-if="selectedPayments.length > 0" class="mb-4 p-4 bg-blue-900 rounded flex items-center justify-between">
        <span class="text-white">{{ selectedPayments.length }} ganho(s) selecionado(s) - Total: R$ {{
          formatMoney(selectedTotal) }}</span>
        <button @click="requestPayment"
          class="px-4 py-2 bg-white text-blue-900 rounded font-semibold hover:bg-neutral-100">
          Solicitar Ganhos
        </button>
      </div>

      <!-- Filters -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-4">
        <!-- Left: perPage + search -->
        <div class="w-full sm:flex sm:items-center gap-3 sm:flex-1">
          <select v-model="filters.perPage" @change="search(true)"
            class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
            :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }">
            <option value="10">10</option>
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
          </select>

          <div class="relative w-full sm:flex-1 hidden sm:block">
            <input v-model="filters.q" @input="search()" placeholder="Pesquisar por ID"
              class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border"
              :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }" />
          </div>
        </div>

        <!-- Right: status + date range -->
        <div class="w-full sm:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <select v-model="filters.status"
            class="px-3 py-2 pr-8 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 min-w-[160px] w-full sm:w-auto"
            style="background: #262626; color: #818081; border-color: #3a3a3a;" @change="search(true)">
            <option value="">Todos os status</option>
            <option value="pending">Pendentes</option>
            <option value="requested">Solicitados</option>
            <option value="received">Recebidos</option>
            <option value="cancelled">Cancelados</option>
          </select>

          <DateRangePicker v-model:model-date-start="filters.dateStart" v-model:model-date-end="filters.dateEnd"
            @apply="search(true)" />
        </div>
      </div>

      <!-- Table -->
      <div class="overflow-x-auto rounded border border-neutral-800">
        <table class="min-w-full bg-neutral-900 text-sm">
          <thead class="bg-neutral-800 text-neutral-100">
            <tr>
              <th class="px-4 py-3 text-left">
                <input type="checkbox" @change="toggleSelectAll" :checked="allSelected" class="cursor-pointer" />
              </th>
              <th class="px-4 py-3 text-left">ID</th>
              <th class="px-4 py-3 text-left">Serviço</th>
              <th class="px-4 py-3 text-left">Valor</th>
              <th class="px-4 py-3 text-left">Status</th>
              <th class="px-4 py-3 text-left">Data</th>
            </tr>
          </thead>
          <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
            <tr v-for="payment in paymentsData" :key="payment.id" class="hover:bg-neutral-800">
              <td class="px-4 py-3">
                <input type="checkbox" :value="payment.id" v-model="selectedPayments"
                  :disabled="payment.status !== 'pending'" class="cursor-pointer disabled:opacity-50" />
              </td>
              <td class="px-4 py-3">{{ payment.id }}</td>
              <td class="px-4 py-3">
                <span class="bg-neutral-700 px-2 py-1 rounded text-xs font-semibold">
                  #{{ payment.service_id }}
                </span>
              </td>
              <td class="px-4 py-3">R$ {{ formatMoney(payment.value) }}</td>
              <td class="px-4 py-3">
                <!-- Se for 'Solicitado' e tiver expense_id, torna clicável para abrir a despesa -->
                <template v-if="payment.status === 'requested' && payment.expense_id">
                  <button type="button" @click="goToExpense(payment.expense_id)"
                    :class="getStatusClass(payment.status) + ' cursor-pointer'" title="Abrir despesa responsável">
                    {{ getStatusLabel(payment.status) }}
                  </button>
                </template>
                <template v-else>
                  <span :class="getStatusClass(payment.status)">
                    {{ getStatusLabel(payment.status) }}
                  </span>
                </template>
              </td>
              <td class="px-4 py-3">{{ formatDate(payment.created_at) }}</td>
            </tr>
            <tr v-if="!paymentsData || paymentsData.length === 0">
              <td colspan="5" class="px-4 py-8 text-center text-neutral-500">
                Nenhum ganho encontrado
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="paymentsMeta.last_page > 1" class="mt-4 flex justify-center">
        <PaginationControl 
          :meta="{ current_page: paymentsMeta.current_page, last_page: paymentsMeta.last_page, total: paymentsMeta.total, per_page: paymentsMeta.per_page, from: paymentsMeta.from, to: paymentsMeta.to }" 
          @pagechange="goToPage"
        />
      </div>

      <!-- Modal Request Payment -->
      <div v-if="showRequestModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
        @click.self="showRequestModal = false">
        <div class="bg-neutral-900 p-6 rounded w-full max-w-md">
          <h2 class="text-xl font-bold text-white mb-4">Solicitar Ganhos</h2>
          <form @submit.prevent="submitRequestPayment" class="space-y-4">
            <div class="bg-neutral-800 p-3 rounded">
              <div class="text-sm text-neutral-400">Ganhos selecionados: {{ selectedPayments.length }}</div>
              <div class="text-lg font-bold text-white mt-1">Total: R$ {{ formatMoney(selectedTotal) }}</div>
            </div>
            <div class="flex gap-2">
              <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700">
                Confirmar Solicitação
              </button>
              <button type="button" @click="showRequestModal = false"
                class="flex-1 px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600">
                Cancelar
              </button>
            </div>
          </form>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import DateRangePicker from '@/components/DateRangePicker.vue'
import PaginationControl from '@/components/PaginationControl.vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { useToast } from 'vue-toastification'

const page = usePage()
const props = page.props as any
const paymentsData = computed(() => (usePage().props as any).paymentsData || [])
const paymentsMeta = computed(() => (usePage().props as any).paymentsMeta || {})
const analytics = computed(() => (usePage().props as any).analytics || {})
const toast = useToast()

const showRequestModal = ref(false)
const showAnalytics = ref(false)
const selectedPayments = ref<number[]>([])

// Filters state (sync with backend)
const initFilters = (props.filters || {}) as any
const filters = ref({
  q: initFilters.q || '',
  status: initFilters.status || '',
  dateStart: initFilters.dateStart || '',
  dateEnd: initFilters.dateEnd || '',
  perPage: initFilters.perPage || 10,
})

// Keep filters in sync with server-provided values
watch(() => (usePage().props as any).filters, (newFilters: any) => {
  if (!newFilters) return
  Object.keys(filters.value).forEach((key) => {
    // @ts-ignore
    filters.value[key] = newFilters[key] ?? filters.value[key]
  })
})

const requestForm = ref({
  company_id: ''
})

function toggleAnalytics() {
  showAnalytics.value = !showAnalytics.value
}

const selectedTotal = computed(() => {
  return paymentsData.value
    .filter((p: any) => selectedPayments.value.includes(p.id))
    .reduce((sum: number, p: any) => sum + parseFloat(p.value), 0)
})

const allSelected = computed(() => {
  const pendingPayments = paymentsData.value.filter((p: any) => p.status === 'pending')
  return pendingPayments.length > 0 && selectedPayments.value.length === pendingPayments.length
})

function toggleSelectAll() {
  const pendingPayments = paymentsData.value.filter((p: any) => p.status === 'pending')
  if (allSelected.value) {
    selectedPayments.value = []
  } else {
    selectedPayments.value = pendingPayments.map((p: any) => p.id)
  }
}

function formatMoney(value: number) {
  return new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value)
}

function formatDate(date: string) {
  return new Date(date).toLocaleDateString('pt-BR')
}

function getStatusLabel(status: string) {
  const labels: any = {
    pending: 'Pendente',
    requested: 'Solicitado',
    received: 'Recebido',
    cancelled: 'Cancelado'
  }
  return labels[status] || status
}

function getStatusClass(status: string) {
  const classes: any = {
    pending: 'px-2 py-1 bg-yellow-900 text-yellow-200 rounded text-xs',
    requested: 'px-2 py-1 bg-orange-900 text-orange-200 rounded text-xs',
    received: 'px-2 py-1 bg-green-900 text-green-200 rounded text-xs',
    cancelled: 'px-2 py-1 bg-red-900 text-red-200 rounded text-xs'
  }
  return classes[status] || 'px-2 py-1 bg-gray-700 text-gray-200 rounded text-xs'
}

async function requestPayment() {
  // Get current user from props
  const currentUser = props.auth?.user
  
  // Bloqueia solicitação caso o colaborador não tenha PIX configurado
  const pixType = (currentUser && (currentUser.pix_type ?? currentUser.type_pix)) || ''
  const pixKey = (currentUser && currentUser.pix) || ''
  const hasPix = String(pixType).trim() !== '' && String(pixKey).trim() !== ''
  if (!hasPix) {
    toast.error('Você precisa cadastrar um PIX (tipo e chave) antes de solicitar ganhos.')
    return
  }

  submitRequestPayment()
}

async function submitRequestPayment() {
  if (selectedPayments.value.length === 0) {
    toast.error('Selecione pelo menos um ganho')
    return
  }

  const payload: any = {
    payment_ids: selectedPayments.value,
  }
  if (requestForm.value.company_id) {
    payload.company_id = requestForm.value.company_id
  }

  try {
    const response = await fetch(`/colab/payments/request`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as any)?.content || '',
      },
      body: JSON.stringify(payload),
    })

    if (!response.ok) {
      const errorData = await response.json()
      throw new Error(errorData.message || 'Erro ao solicitar ganhos')
    }

    const data = await response.json()
    showRequestModal.value = false
    selectedPayments.value = []
    requestForm.value.company_id = ''
    toast.success(data.message || 'Ganhos solicitados com sucesso!')
    router.reload({
      only: ['paymentsData', 'paymentsMeta', 'analytics'],
    })
  } catch (error: any) {
    toast.error(error.message || 'Erro ao solicitar ganhos')
  }
}

function buildQuery() {
  const q: Record<string, any> = {}
  const f = filters.value as Record<string, any>
  if (f.perPage) q.perPage = f.perPage
  if (f.q && String(f.q).trim() !== '') q.q = String(f.q).trim()
  if (f.status && String(f.status).trim() !== '') q.status = String(f.status).trim()
  if (f.dateStart) q.dateStart = f.dateStart
  if (f.dateEnd) q.dateEnd = f.dateEnd
  return q
}

function goToPage(pageNumber: number) {
  router.get(`/colab/payments`, { ...buildQuery(), page: pageNumber }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
  })
}

let searchTimer: number | undefined
function search(immediate = false) {
  if (searchTimer) window.clearTimeout(searchTimer)
  const run = () => {
    router.get(`/colab/payments`, { ...buildQuery(), page: 1 }, {
      preserveState: false,
      preserveScroll: true,
      replace: true,
    })
  }
  if (immediate) return run()
  searchTimer = window.setTimeout(run, 200)
}

function goToExpense(id: number) {
  if (!id) return
  router.visit(`/admin/expenses/${id}/view`)
}
</script>
