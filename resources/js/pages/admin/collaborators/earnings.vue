<template>
  <AppLayout>

    <Head :title="`Ganhos — ${user?.first_name || ''} ${user?.last_name || ''}`" />

    <CollaboratorLayout :collaborator="user" current="earnings">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Ganhos do Colaborador</h1>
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
            <!-- New item button -->
            <button @click="showAddModal = true"
              class="px-4 py-2 bg-white rounded text-neutral-900 hover:bg-neutral-100">
              Novo
            </button>
          </div>
        </div>

        <!-- Analytics (hidden by default, shown when clicking the blue icon) -->
        <div v-if="showAnalytics" class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
          <div class="bg-neutral-900 p-4 rounded">
            <div class="text-sm text-neutral-400">Total</div>
            <div class="text-2xl font-bold text-neutral-100">{{ analytics.total }}</div>
            <div class="text-sm text-neutral-400 mt-1">R$ {{ formatMoney(analytics.totalValue) }}</div>
          </div>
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

        <!-- Filters (match Expenses layout: left page size + search, right status + date range) -->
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
                <th class="px-4 py-3 text-left">Valor</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-left">Data</th>
                <th class="px-4 py-3 text-center">Ações</th>
              </tr>
            </thead>
            <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
              <tr v-for="payment in paymentsData" :key="payment.id" class="hover:bg-neutral-800">
                <td class="px-4 py-3">
                  <input type="checkbox" :value="payment.id" v-model="selectedPayments"
                    :disabled="payment.status !== 'pending'" class="cursor-pointer disabled:opacity-50" />
                </td>
                <td class="px-4 py-3">{{ payment.id }}</td>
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
                <td class="px-4 py-3 text-center">
                  <div class="relative inline-block text-left">
                    <button @click.stop="toggleMenu(payment, $event)"
                      class="px-2 py-1 rounded hover:bg-neutral-600 focus:outline-none" title="Ações">
                      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                        class="w-5 h-5 text-neutral-300">
                        <path
                          d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" />
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="!paymentsData || paymentsData.length === 0">
                <td colspan="6" class="px-4 py-8 text-center text-neutral-500">
                  Nenhum ganho encontrado
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="paymentsMeta.last_page > 1" class="mt-4 flex justify-center">
          <div class="flex flex-col items-center gap-3">
            <!-- Controles de navegação -->
            <div class="flex items-center gap-2">
              <!-- Botão Anterior -->
              <button @click="goToPage(paymentsMeta.current_page - 1)" :disabled="paymentsMeta.current_page === 1"
                class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600 disabled:border-neutral-700"
                :class="paymentsMeta.current_page === 1
                  ? 'text-neutral-500'
                  : 'text-neutral-300 hover:bg-neutral-700'" title="Anterior">
                «
              </button>

              <!-- Números das páginas -->
              <div class="flex gap-2">
                <button v-for="page in paginationPages" :key="page" @click="goToPage(page)"
                  class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium" :class="page === paymentsMeta.current_page
                    ? 'bg-blue-600 text-white'
                    : 'bg-transparent border border-neutral-600 text-neutral-300 hover:bg-neutral-700'">
                  {{ page }}
                </button>
              </div>

              <!-- Botão Próximo -->
              <button @click="goToPage(paymentsMeta.current_page + 1)"
                :disabled="paymentsMeta.current_page === paymentsMeta.last_page"
                class="w-8 h-8 flex items-center justify-center rounded text-sm disabled:opacity-30 disabled:cursor-not-allowed bg-transparent border border-neutral-600 disabled:border-neutral-700"
                :class="paymentsMeta.current_page === paymentsMeta.last_page
                  ? 'text-neutral-500'
                  : 'text-neutral-300 hover:bg-neutral-700'" title="Próximo">
                »
              </button>
            </div>

            <!-- Texto centralizado abaixo -->
            <div class="text-xs md:text-sm text-neutral-300 text-center">
              Mostrando {{ paymentsMeta.from || 0 }}-{{ paymentsMeta.to || 0 }} de {{ paymentsMeta.total }} registros
            </div>
          </div>
        </div>

        <!-- Modal Request Payment -->
        <div v-if="showRequestModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
          @click.self="showRequestModal = false">
          <div class="bg-neutral-900 p-6 rounded w-full max-w-md">
            <h2 class="text-xl font-bold text-white mb-4">Solicitar Ganhos</h2>
            <form @submit.prevent="submitRequestPayment" class="space-y-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Empresa</label>
                <select v-model="requestForm.company_id" required
                  class="w-full p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700">
                  <option value="">Selecione uma empresa...</option>
                  <option v-for="company in companies" :key="company.id" :value="company.id">
                    {{ company.name }}
                  </option>
                </select>
              </div>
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

        <!-- Modal Add/Edit (no overlay) -->
        <div v-if="showAddModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[70]"
          @click.self="closeModal">
          <div class="bg-neutral-900 p-6 rounded w-full max-w-md">
            <h2 class="text-xl font-bold text-white mb-4">{{ editingPayment ? 'Editar' : 'Novo' }} Ganho</h2>
            <form @submit.prevent="savePayment" class="space-y-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Valor (R$)</label>
                <input v-model="form.value" type="number" step="0.01" min="0.01" required
                  class="w-full p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" />
              </div>
              <div v-if="editingPayment">
                <label class="block text-sm text-neutral-300 mb-1">Status</label>
                <select v-model="form.status"
                  class="w-full p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700">
                  <option value="pending">Pendente</option>
                  <option value="requested">Solicitado</option>
                  <option value="received">Recebido</option>
                  <option value="cancelled">Cancelado</option>
                </select>
              </div>
              <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700">
                  Salvar
                </button>
                <button type="button" @click="closeModal"
                  class="flex-1 px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600">
                  Cancelar
                </button>
              </div>
            </form>
          </div>
        </div>
      </section>

      <!-- Menu de ações (teleport) -->
      <Teleport to="body">
        <div v-if="openMenuId" ref="menuRef"
          class="absolute z-50 mt-2 w-36 rounded-md shadow-lg bg-neutral-800 border border-neutral-700 focus:outline-none"
          :style="{ top: menuTop + 'px', left: menuLeft + 'px' }">
          <div class="py-1" role="menu" aria-orientation="vertical">
            <button @click="editPayment(currentPayment); closeMenu()"
              class="w-full text-left px-4 py-2 text-sm text-neutral-200 hover:bg-neutral-700 flex items-center gap-2"
              role="menuitem">
              Editar
            </button>
            <button @click="deletePayment(currentPayment.id); closeMenu()"
              class="w-full text-left px-4 py-2 text-sm text-red-400 hover:bg-neutral-700 flex items-center gap-2"
              role="menuitem">
              Deletar
            </button>
          </div>
        </div>
      </Teleport>
    </CollaboratorLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import CollaboratorLayout from '@/components/CollaboratorLayout.vue'
import DateRangePicker from '@/components/DateRangePicker.vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, computed, watch, onMounted, onBeforeUnmount, Teleport } from 'vue'
import { useToast } from 'vue-toastification'

const page = usePage()
const props = page.props as any
const user = props.user || null
// Use computed props so UI updates automatically after Inertia partial reloads/redirects
const paymentsData = computed(() => (usePage().props as any).paymentsData || [])
const paymentsMeta = computed(() => (usePage().props as any).paymentsMeta || {})
const analytics = computed(() => (usePage().props as any).analytics || {})
const companies = ref(props.companies || [])
const toast = useToast()

const showAddModal = ref(false)
const showRequestModal = ref(false)
const showAnalytics = ref(false)
const editingPayment = ref<any>(null)
const selectedPayments = ref<number[]>([])

// Menu de ações (3-dot menu)
const openMenuId = ref<number | null>(null)
const currentPayment = ref<any>(null)
const menuTop = ref(0)
const menuLeft = ref(0)
const menuRef = ref<HTMLElement | null>(null)

// Filters state (sync with backend like expenses)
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
const form = ref({
  value: '',
  status: 'pending'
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

// Pagination pages (max 5 pages, current centered)
const paginationPages = computed(() => {
  const total = paymentsMeta.value.last_page || 1
  const current = paymentsMeta.value.current_page || 1
  const maxPages = 5

  if (total <= maxPages) {
    return Array.from({ length: total }, (_, i) => i + 1)
  }

  let start = Math.max(1, current - 2)
  const end = Math.min(total, start + maxPages - 1)

  if (end - start < maxPages - 1) {
    start = Math.max(1, end - maxPages + 1)
  }

  return Array.from({ length: end - start + 1 }, (_, i) => start + i)
})

function toggleSelectAll() {
  const pendingPayments = paymentsData.value.filter((p: any) => p.status === 'pending')
  if (allSelected.value) {
    selectedPayments.value = []
  } else {
    selectedPayments.value = pendingPayments.map((p: any) => p.id)
  }
}

function toggleMenu(payment: any, event: MouseEvent) {
  if (openMenuId.value === payment.id) {
    closeMenu()
  } else {
    currentPayment.value = payment
    openMenuId.value = payment.id
    const target = event.currentTarget as HTMLElement
    const rect = target.getBoundingClientRect()
    positionMenu(rect)
  }
}

function closeMenu() {
  openMenuId.value = null
  currentPayment.value = null
}

function positionMenu(rect: DOMRect) {
  const menuWidth = 144 // w-36 = 9rem = 144px
  const menuHeight = 80 // approximate height
  const viewportWidth = window.innerWidth
  const viewportHeight = window.innerHeight

  let top = rect.bottom + window.scrollY
  let left = rect.left + window.scrollX

  // Adjust if menu would go off screen
  if (left + menuWidth > viewportWidth) {
    left = rect.right + window.scrollX - menuWidth
  }

  if (top + menuHeight > viewportHeight + window.scrollY) {
    top = rect.top + window.scrollY - menuHeight
  }

  menuTop.value = top
  menuLeft.value = left
}

function handleClickOutside(event: MouseEvent) {
  if (openMenuId.value && menuRef.value && !menuRef.value.contains(event.target as Node)) {
    closeMenu()
  }
}

function handleEscKey(event: KeyboardEvent) {
  if (event.key === 'Escape' && openMenuId.value) {
    closeMenu()
  }
}

function handleScroll() {
  if (openMenuId.value) {
    closeMenu()
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
  document.addEventListener('keydown', handleEscKey)
  window.addEventListener('scroll', handleScroll, true)
  window.addEventListener('resize', handleScroll)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
  document.removeEventListener('keydown', handleEscKey)
  window.removeEventListener('scroll', handleScroll, true)
  window.removeEventListener('resize', handleScroll)
})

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

function editPayment(payment: any) {
  editingPayment.value = payment
  form.value = {
    value: payment.value,
    status: payment.status
  }
  showAddModal.value = true
}

function closeModal() {
  showAddModal.value = false
  editingPayment.value = null
  form.value = {
    value: '',
    status: 'pending'
  }
}

async function savePayment() {
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

  // Client-side validation: ensure value is numeric and > 0
  const rawValue = String(form.value.value || '')
  const parsed = Number(rawValue.replace(',', '.'))
  if (!isFinite(parsed) || parsed <= 0) {
    toast.error('Valor inválido')
    return
  }
  // ensure the form.value is normalized for submission (store as string)
  form.value.value = String(parsed)

  try {
    if (editingPayment.value) {
      // Update
      const res = await fetch(`/admin/collaborators/${user.id}/earnings/${editingPayment.value.id}`, {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': token
        },
        body: JSON.stringify(form.value)
      })

      // ➡️ Lógica de Sucesso e Erro Melhorada para o fetch (PATCH)
      if (res.ok) {
        toast.success('Ganho atualizado!')

        // 🚀 CORREÇÃO PRINCIPAL: Fecha o modal e limpa o estado
        closeModal()

        router.reload({
          only: ['paymentsData', 'paymentsMeta', 'analytics'],
        })
      } else {
        // Se não for 'ok', tenta ler o erro do corpo da resposta (ex: 422 - Validação)
        const errorData = await res.json()
        const errorMessage = errorData.message || 'Falha na atualização.'

        // Se houver erros detalhados (Laravel 422), use a primeira mensagem de erro
        if (errorData.errors) {
          const firstError = Object.values(errorData.errors)[0] as string[]
          toast.error(firstError[0] || errorMessage)
        } else {
          toast.error(errorMessage)
        }
      }
    } else {
      // Create (Este bloco já estava correto, pois usa o onSuccess do router.post)
      router.post(`/admin/collaborators/${user.id}/earnings`, form.value, {
        onSuccess: () => {
          toast.success('Ganho adicionado!')
          closeModal()
          router.reload({
            only: ['paymentsData', 'paymentsMeta', 'analytics'],
          })
        }
      })
    }
  } catch (error) {
    toast.error('Erro ao salvar')
  }
}

async function deletePayment(id: number) {
  if (!confirm('Tem certeza que deseja deletar este ganho?')) return

  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

  try {
    const res = await fetch(`/admin/collaborators/${user.id}/earnings/${id}`, {
      method: 'DELETE',
      headers: {
        'X-CSRF-TOKEN': token
      }
    })

    const data = await res.json()

    if (data.success) {
      toast.success(data.message)
      router.reload({
        only: ['paymentsData', 'paymentsMeta', 'analytics'],
      })
    } else {
      toast.error(data.message)
    }
  } catch (error) {
    toast.error('Erro ao deletar')
  }
}

async function requestPayment() {
  // Bloqueia solicitação caso o colaborador não tenha PIX configurado
  // Requer: type_pix e pix preenchidos no usuário
  // Suporta ambos nomes de campo: pix_type (modelo atual) e type_pix (legado/UI)
  const pixType = (user && (user.pix_type ?? user.type_pix)) || ''
  const pixKey = (user && user.pix) || ''
  const hasPix = String(pixType).trim() !== '' && String(pixKey).trim() !== ''
  if (!hasPix) {
    toast.error('Você precisa cadastrar um PIX (tipo e chave) antes de solicitar ganhos.')
    return
  }

  // Agora não é mais necessário selecionar empresa.
  // Envia diretamente a solicitação com os IDs selecionados.
  submitRequestPayment()
}

function submitRequestPayment() {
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

  router.post(`/admin/collaborators/${user.id}/earnings/request-payment`, payload, {
    onSuccess: () => {
      toast.success('Ganhos solicitados com sucesso!')
      showRequestModal.value = false
      selectedPayments.value = []
      requestForm.value.company_id = ''
      router.reload({
        only: ['paymentsData', 'paymentsMeta', 'analytics'],
      })
    },
    onError: (errors: any) => {
      const errorMessage = errors.message || 'Erro ao solicitar ganhos'
      toast.error(errorMessage)
    }
  })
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
  router.get(`/admin/collaborators/${user.id}/earnings`, { ...buildQuery(), page: pageNumber }, {
    preserveState: false,
    preserveScroll: true,
    replace: true,
  })
}

let searchTimer: number | undefined
function search(immediate = false) {
  if (searchTimer) window.clearTimeout(searchTimer)
  const run = () => {
    router.get(`/admin/collaborators/${user.id}/earnings`, { ...buildQuery(), page: 1 }, {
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
