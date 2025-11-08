<template>
  <AppLayout>
    <Head :title="`Editar Pagamento #${payment.id}`" />
    
    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Editar Pagamento #{{ payment.id }}</h1>
        <div class="flex gap-2">
          <button 
            @click="viewReceipt" 
            class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded"
          >
            Ver Comprovante
          </button>
          <Link :href="route('admin.payments.index')" class="px-4 py-2 bg-neutral-600 hover:bg-neutral-700 text-white rounded">
            Voltar
          </Link>
        </div>
      </div>

      <form @submit.prevent="submit" class="max-w-4xl">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- Left Column -->
          <div class="space-y-6">
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-lg font-medium text-neutral-100 mb-4">Informações da Fatura</h3>
              
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Fatura <span class="text-red-400">*</span></label>
                <div class="relative" ref="invoiceRoot">
                  <button 
                    type="button" 
                    @click="toggleInvoiceDropdown"
                    class="w-full text-left px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 flex items-center justify-between"
                  >
                    <span class="truncate">{{ invoiceSearch || 'Selecione a fatura...' }}</span>
                    <span class="ml-2">▾</span>
                  </button>

                  <div v-if="invoiceDropdownOpen" class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow max-h-64 overflow-auto">
                    <div class="p-2">
                      <input 
                        id="invoice-search-input"
                        v-model="invoiceSearch" 
                        @input="onInvoiceSearch"
                        placeholder="Digite ID ou hash da fatura"
                        class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
                      />
                    </div>
                    <ul class="max-h-40 overflow-auto">
                      <li v-if="invoiceLoading" class="px-3 py-2 text-neutral-400">Buscando...</li>
                      <li v-else-if="!invoiceSuggestions.length" class="px-3 py-2 text-neutral-400">Nenhuma fatura encontrada</li>
                      <li 
                        v-for="inv in invoiceSuggestions" 
                        :key="inv.id" 
                        @click="selectInvoice(inv)"
                        class="px-3 py-2 hover:bg-neutral-700 cursor-pointer text-neutral-100"
                      >
                        <div class="font-medium">#{{ inv.id }} - {{ inv.hash }}</div>
                        <div class="text-xs text-neutral-400">{{ inv.company?.name }} - {{ formatCurrency(inv.total) }}</div>
                      </li>
                    </ul>
                  </div>
                </div>
                <div v-if="selectedInvoice" class="mt-2 p-3 bg-neutral-900 rounded">
                  <div class="text-sm text-neutral-200">
                    <div class="flex justify-between"><span>Total da Fatura:</span><span class="font-medium">{{ formatCurrency(selectedInvoice.total) }}</span></div>
                    <div class="flex justify-between"><span>Valor Pago:</span><span class="text-green-400">{{ formatCurrency(selectedInvoice.paid_amount || 0) }}</span></div>
                    <div class="flex justify-between"><span>Saldo Devedor:</span><span class="text-red-400">{{ formatCurrency(getInvoiceRemainingBalance()) }}</span></div>
                  </div>
                </div>
              </div>
            </div>

            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-lg font-medium text-neutral-100 mb-4">Informações do Pagamento</h3>
              
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm text-neutral-300 mb-2">Valor <span class="text-red-400">*</span></label>
                  <input 
                    v-model="form.value" 
                    type="number" 
                    step="0.01" 
                    min="0.01"
                    :max="getMaxPaymentValue()"
                    placeholder="0,00"
                    class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                    required 
                  />
                  <div v-if="selectedInvoice" class="text-xs text-neutral-400 mt-1">
                    Valor máximo: {{ formatCurrency(getMaxPaymentValue()) }}
                  </div>
                </div>
                
                <div>
                  <label class="block text-sm text-neutral-300 mb-2">Data do Pagamento <span class="text-red-400">*</span></label>
                  <input 
                    v-model="form.date" 
                    type="date" 
                    class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                    required 
                  />
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                <div>
                  <label class="block text-sm text-neutral-300 mb-2">Método de Pagamento <span class="text-red-400">*</span></label>
                  <select v-model="form.paymentmethod" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" required>
                    <option value="">Selecione...</option>
                    <option value="pix">PIX</option>
                    <option value="cartao">Cartão</option>
                    <option value="boleto">Boleto</option>
                    <option value="transferencia">Transferência</option>
                    <option value="dinheiro">Dinheiro</option>
                  </select>
                </div>

                <div>
                  <label class="block text-sm text-neutral-300 mb-2">Modo de Pagamento</label>
                  <input 
                    v-model="form.paymentmode" 
                    type="text"
                    placeholder="Ex: Cartão de Crédito, PIX..."
                    class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                  />
                </div>
              </div>

              <div class="mt-4">
                <label class="block text-sm text-neutral-300 mb-2">ID da Transação</label>
                <input 
                  v-model="form.transactionid" 
                  type="text"
                  placeholder="ID único da transação"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                />
              </div>

              <div class="mt-4 p-3 bg-neutral-900 rounded">
                <div class="text-sm text-neutral-400">
                  <div>Registrado em: {{ formatDateTime(payment.daterecorded) }}</div>
                  <div>Criado em: {{ formatDateTime(payment.created_at) }}</div>
                  <div v-if="payment.updated_at !== payment.created_at">Atualizado em: {{ formatDateTime(payment.updated_at) }}</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Column -->
          <div class="space-y-6">
            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-lg font-medium text-neutral-100 mb-4">Pagador</h3>
              
              <div class="space-y-4">
                <div>
                  <label class="block text-sm text-neutral-300 mb-2">Empresa Pagadora</label>
                  <div class="relative" ref="companyRoot">
                    <button 
                      type="button" 
                      @click="toggleCompanyDropdown"
                      class="w-full text-left px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 flex items-center justify-between"
                    >
                      <span class="truncate">{{ companySearch || 'Selecione a empresa...' }}</span>
                      <span class="ml-2">▾</span>
                    </button>

                    <div v-if="companyDropdownOpen" class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow max-h-64 overflow-auto">
                      <div class="p-2">
                        <input 
                          id="company-search-input"
                          v-model="companySearch" 
                          @input="onCompanySearch"
                          placeholder="Digite o nome da empresa"
                          class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
                        />
                      </div>
                      <ul class="max-h-40 overflow-auto">
                        <li v-if="companyLoading" class="px-3 py-2 text-neutral-400">Buscando...</li>
                        <li v-else-if="!companySuggestions.length" class="px-3 py-2 text-neutral-400">Nenhuma empresa encontrada</li>
                        <li 
                          v-for="comp in companySuggestions" 
                          :key="comp.id" 
                          @click="selectCompany(comp)"
                          class="px-3 py-2 hover:bg-neutral-700 cursor-pointer text-neutral-100"
                        >
                          {{ comp.name }}
                        </li>
                      </ul>
                    </div>
                  </div>
                </div>

                <div class="text-center text-neutral-400 text-sm">ou</div>

                <div>
                  <label class="block text-sm text-neutral-300 mb-2">Usuário Pagador</label>
                  <div class="relative" ref="userRoot">
                    <button 
                      type="button" 
                      @click="toggleUserDropdown"
                      class="w-full text-left px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 flex items-center justify-between"
                    >
                      <span class="truncate">{{ userSearch || 'Selecione o usuário...' }}</span>
                      <span class="ml-2">▾</span>
                    </button>

                    <div v-if="userDropdownOpen" class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow max-h-64 overflow-auto">
                      <div class="p-2">
                        <input 
                          id="user-search-input"
                          v-model="userSearch" 
                          @input="onUserSearch"
                          placeholder="Digite o nome ou email"
                          class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
                        />
                      </div>
                      <ul class="max-h-40 overflow-auto">
                        <li v-if="userLoading" class="px-3 py-2 text-neutral-400">Buscando...</li>
                        <li v-else-if="!userSuggestions.length" class="px-3 py-2 text-neutral-400">Nenhum usuário encontrado</li>
                        <li 
                          v-for="user in userSuggestions" 
                          :key="user.id" 
                          @click="selectUser(user)"
                          class="px-3 py-2 hover:bg-neutral-700 cursor-pointer text-neutral-100"
                        >
                          <div class="font-medium">{{ user.name || user.email }}</div>
                          <div class="text-xs text-neutral-400">{{ user.email }}</div>
                        </li>
                      </ul>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="bg-neutral-800 p-4 rounded-lg">
              <h3 class="text-lg font-medium text-neutral-100 mb-4">Observações</h3>
              
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Nota</label>
                <textarea 
                  v-model="form.note" 
                  rows="4"
                  placeholder="Observações sobre o pagamento..."
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
                ></textarea>
              </div>
            </div>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="mt-8 flex justify-end gap-4">
          <Link :href="route('admin.payments.index')" class="px-6 py-2 bg-neutral-600 hover:bg-neutral-700 text-white rounded">
            Cancelar
          </Link>
          <button 
            type="submit" 
            :disabled="processing"
            class="px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded"
          >
            {{ processing ? 'Salvando...' : 'Atualizar Pagamento' }}
          </button>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref, reactive, nextTick, onMounted, onUnmounted, defineAsyncComponent } from 'vue'

// Import AppLayout component async
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

// Define route function
const route = (name: string, params?: any) => {
  const routes: Record<string, string> = {
    'admin.payments.index': '/admin/payments',
    'admin.payments.update': `/admin/payments/${params}`,
    'public.receipts.show': `/receipts/${params}`
  }
  return routes[name] || name
}

const { payment } = defineProps<{
  payment: any
}>()

const processing = ref(false)

// Form data
const form = reactive({
  invoice_id: payment.invoice_id,
  value: payment.value || '',
  payer_company_id: payment.payer_company_id,
  payer_user_id: payment.payer_user_id,
  paymentmode: payment.paymentmode || '',
  paymentmethod: payment.paymentmethod || '',
  date: payment.date ? new Date(payment.date).toISOString().slice(0, 10) : '',
  transactionid: payment.transactionid || '',
  note: payment.note || '',
})

// Search states
const invoiceSearch = ref('')
const invoiceDropdownOpen = ref(false)
const invoiceLoading = ref(false)
const invoiceSuggestions = ref<Array<any>>([])
const selectedInvoice = ref<any>(payment.invoice || null)
const invoiceRoot = ref<HTMLElement | null>(null)

const companySearch = ref('')
const companyDropdownOpen = ref(false)
const companyLoading = ref(false)
const companySuggestions = ref<Array<any>>([])
const companyRoot = ref<HTMLElement | null>(null)

const userSearch = ref('')
const userDropdownOpen = ref(false)
const userLoading = ref(false)
const userSuggestions = ref<Array<any>>([])
const userRoot = ref<HTMLElement | null>(null)

// Initialize search fields
if (payment.invoice) {
  invoiceSearch.value = `#${payment.invoice.id} - ${payment.invoice.hash}`
}
if (payment.payer_company) {
  companySearch.value = payment.payer_company.name
}
if (payment.payer_user) {
  userSearch.value = payment.payer_user.name || payment.payer_user.email
}

// Search timers
let invoiceSearchTimer: number | undefined
let companySearchTimer: number | undefined
let userSearchTimer: number | undefined

// Invoice search functions (same as Create.vue)
function toggleInvoiceDropdown() {
  invoiceDropdownOpen.value = !invoiceDropdownOpen.value
  if (invoiceDropdownOpen.value) {
    loadInvoices()
    nextTick(() => {
      const el = document.getElementById('invoice-search-input')
      if (el) el.focus()
    })
  }
}

function onInvoiceSearch() {
  if (invoiceSearchTimer) clearTimeout(invoiceSearchTimer)
  invoiceSearchTimer = window.setTimeout(() => {
    loadInvoices(invoiceSearch.value)
  }, 300)
}

async function loadInvoices(search = '') {
  invoiceLoading.value = true
  try {
    const url = search 
      ? `/admin/invoices?q=${encodeURIComponent(search)}&perPage=20` 
      : '/admin/invoices?perPage=20'
    
    const response = await fetch(url, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const data = await response.json()
      invoiceSuggestions.value = data.data || []
    }
  } catch (error) {
    console.error('Error loading invoices:', error)
  } finally {
    invoiceLoading.value = false
  }
}

function selectInvoice(invoice: any) {
  form.invoice_id = invoice.id
  selectedInvoice.value = invoice
  invoiceSearch.value = `#${invoice.id} - ${invoice.hash}`
  invoiceDropdownOpen.value = false
  
  // Recarregar dados atualizados da fatura
  refreshInvoiceData(invoice.id)
}

// Recarregar dados atualizados da fatura
async function refreshInvoiceData(invoiceId: number) {
  try {
    const response = await fetch(`/admin/invoices/${invoiceId}`, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const data = await response.json()
      selectedInvoice.value = data.invoice || data
    }
  } catch (error) {
    console.error('Error refreshing invoice data:', error)
  }
}

// Company search functions (same as Create.vue)
function toggleCompanyDropdown() {
  companyDropdownOpen.value = !companyDropdownOpen.value
  if (companyDropdownOpen.value) {
    loadCompanies()
    nextTick(() => {
      const el = document.getElementById('company-search-input')
      if (el) el.focus()
    })
  }
}

function onCompanySearch() {
  if (companySearchTimer) clearTimeout(companySearchTimer)
  companySearchTimer = window.setTimeout(() => {
    loadCompanies(companySearch.value)
  }, 300)
}

async function loadCompanies(search = '') {
  companyLoading.value = true
  try {
    const url = search 
      ? `/admin/companies?q=${encodeURIComponent(search)}&perPage=20` 
      : '/admin/companies?perPage=20'
    
    const response = await fetch(url, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const data = await response.json()
      companySuggestions.value = data.data || []
    }
  } catch (error) {
    console.error('Error loading companies:', error)
  } finally {
    companyLoading.value = false
  }
}

function selectCompany(company: any) {
  form.payer_company_id = company.id
  form.payer_user_id = null // Clear user selection
  userSearch.value = ''
  companySearch.value = company.name
  companyDropdownOpen.value = false
}

// User search functions (same as Create.vue)
function toggleUserDropdown() {
  userDropdownOpen.value = !userDropdownOpen.value
  if (userDropdownOpen.value) {
    loadUsers()
    nextTick(() => {
      const el = document.getElementById('user-search-input')
      if (el) el.focus()
    })
  }
}

function onUserSearch() {
  if (userSearchTimer) clearTimeout(userSearchTimer)
  userSearchTimer = window.setTimeout(() => {
    loadUsers(userSearch.value)
  }, 300)
}

async function loadUsers(search = '') {
  userLoading.value = true
  try {
    const url = search 
      ? `/admin/users?q=${encodeURIComponent(search)}&perPage=20` 
      : '/admin/users?perPage=20'
    
    const response = await fetch(url, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const data = await response.json()
      userSuggestions.value = data.data || []
    }
  } catch (error) {
    console.error('Error loading users:', error)
  } finally {
    userLoading.value = false
  }
}

function selectUser(user: any) {
  form.payer_user_id = user.id
  form.payer_company_id = null // Clear company selection
  companySearch.value = ''
  userSearch.value = user.name || user.email
  userDropdownOpen.value = false
}

// Document click handler
function handleDocClick(ev: MouseEvent) {
  const target = ev.target as Node | null
  
  if (invoiceRoot.value && !invoiceRoot.value.contains(target)) {
    invoiceDropdownOpen.value = false
  }
  
  if (companyRoot.value && !companyRoot.value.contains(target)) {
    companyDropdownOpen.value = false
  }
  
  if (userRoot.value && !userRoot.value.contains(target)) {
    userDropdownOpen.value = false
  }
}

// Submit form
async function submit() {
  if (!form.invoice_id) {
    alert('Selecione uma fatura')
    return
  }
  
  const paymentValue = Number(form.value)
  
  if (!paymentValue || paymentValue <= 0) {
    alert('Informe um valor válido maior que zero')
    return
  }
  
  // Validar se o valor não excede o saldo disponível
  const maxValue = getMaxPaymentValue()
  if (paymentValue > maxValue) {
    alert(`O valor do pagamento (${formatCurrency(paymentValue)}) não pode ser maior que o valor disponível (${formatCurrency(maxValue)}).`)
    return
  }
  
  if (!form.paymentmethod) {
    alert('Selecione o método de pagamento')
    return
  }

  processing.value = true
  
  try {
    const response = await fetch(route('admin.payments.update', payment.id), {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      body: JSON.stringify(form)
    })

    if (response.ok) {
      router.visit(route('admin.payments.index'))
    } else {
      const errorData = await response.json()
      alert('Erro ao atualizar pagamento: ' + (errorData.message || 'Erro desconhecido'))
    }
  } catch (error) {
    console.error('Error submitting form:', error)
    alert('Erro ao atualizar pagamento')
  } finally {
    processing.value = false
  }
}

// View receipt
function viewReceipt() {
  const url = route('public.receipts.show', payment.id)
  window.open(url, '_blank')
}

// Payment validation functions
function getInvoiceRemainingBalance(): number {
  if (!selectedInvoice.value) return 0
  
  const total = selectedInvoice.value.total || 0
  const paidAmount = selectedInvoice.value.paid_amount || 0
  
  return total - paidAmount
}

function getMaxPaymentValue(): number {
  // Saldo restante da fatura + valor atual do pagamento (para permitir edição)
  const remainingBalance = getInvoiceRemainingBalance()
  const currentPaymentValue = payment.value || 0
  
  return remainingBalance + currentPaymentValue
}

// Utility functions
function formatCurrency(value: any) {
  const num = Number(value) || 0
  return num.toLocaleString('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  })
}

function formatDateTime(date: any) {
  if (!date) return '-'
  return new Date(date).toLocaleString('pt-BR')
}

onMounted(() => {
  document.addEventListener('click', handleDocClick)
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocClick)
})
</script>