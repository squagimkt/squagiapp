<template>
  <AppLayout>
    <Head title="Novo Pagamento" />
    
    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Novo Pagamento</h1>
        <Link :href="route('admin.payments.index')" class="px-4 py-2 bg-neutral-600 hover:bg-neutral-700 text-white rounded">
          Voltar
        </Link>
      </div>

      <form @submit.prevent="submit" class="max-w-6xl">
        <!-- Single Block Layout -->
        <div class="bg-neutral-800 p-6 rounded-lg">
          <h3 class="text-xl font-medium text-neutral-100 mb-6">Novo Pagamento</h3>
          
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Left Column -->
            <div class="space-y-6">
              <!-- Invoice Selection -->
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
                        <div class="text-xs text-orange-400">Saldo: {{ formatCurrency((inv.total || 0) - (inv.paid_amount || 0)) }}</div>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>

              <!-- User Selection (only show after invoice is selected) -->
              <div v-if="selectedInvoice">
                <label class="block text-sm text-neutral-300 mb-2">Usuário Pagador</label>
                <div class="relative" ref="userRoot">
                  <button 
                    type="button" 
                    @click="toggleUserDropdown"
                    class="w-full text-left px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 flex items-center justify-between"
                  >
                    <span class="truncate">{{ userSearch || 'Selecione o usuário da empresa...' }}</span>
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

              <!-- Payment Value and Date -->
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm text-neutral-300 mb-2">Valor do Pagamento <span class="text-red-400">*</span></label>
                  <input 
                    v-model="form.value" 
                    type="number" 
                    step="0.01" 
                    :min="0.01"
                    :max="getBalanceAmount()"
                    placeholder="0,00"
                    class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                    required 
                  />
                  <div v-if="selectedInvoice" class="text-xs text-neutral-400 mt-1">
                    Máximo: {{ formatCurrency(getBalanceAmount()) }}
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

              <!-- Payment Method -->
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
            </div>

            <!-- Right Column -->
            <div class="space-y-6">
              <!-- Invoice Details (only show after invoice is selected) -->
              <div v-if="selectedInvoice" class="bg-neutral-900 p-4 rounded">
                <h4 class="text-sm font-medium text-neutral-200 mb-3">Detalhes da Fatura</h4>
                <div class="space-y-2 text-sm">
                  <div class="flex justify-between">
                    <span class="text-neutral-400">Empresa:</span>
                    <span class="text-neutral-100">{{ selectedInvoice.company?.name }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-neutral-400">Total da Fatura:</span>
                    <span class="font-medium text-neutral-100">{{ formatCurrency(selectedInvoice.total) }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-neutral-400">Valor Pago:</span>
                    <span class="text-green-400">{{ formatCurrency(selectedInvoice.paid_amount || 0) }}</span>
                  </div>
                  <div class="flex justify-between border-t border-neutral-700 pt-2">
                    <span class="text-neutral-400">Saldo Devedor:</span>
                    <span class="font-bold text-red-400">{{ formatCurrency(getBalanceAmount()) }}</span>
                  </div>
                </div>
              </div>

              <!-- Payment Mode -->
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Modo de Pagamento</label>
                <input 
                  v-model="form.paymentmode" 
                  type="text"
                  placeholder="Ex: Cartão de Crédito, PIX..."
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                />
              </div>

              <!-- Transaction ID -->
              <div>
                <label class="block text-sm text-neutral-300 mb-2">ID da Transação</label>
                <input 
                  v-model="form.transactionid" 
                  type="text"
                  placeholder="ID único da transação"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                />
              </div>

              <!-- Notes -->
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Observações</label>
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
            {{ processing ? 'Salvando...' : 'Criar Pagamento' }}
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
    'admin.payments.store': '/admin/payments'
  }
  return routes[name] || name
}

const processing = ref(false)

// Form data
const form = reactive({
  invoice_id: null as number | null,
  value: '',
  payer_company_id: null as number | null,
  payer_user_id: null as number | null,
  paymentmode: '',
  paymentmethod: '',
  date: new Date().toISOString().slice(0, 10),
  transactionid: '',
  note: '',
})

// Search states
const invoiceSearch = ref('')
const invoiceDropdownOpen = ref(false)
const invoiceLoading = ref(false)
const invoiceSuggestions = ref<Array<any>>([])
const selectedInvoice = ref<any>(null)
const invoiceRoot = ref<HTMLElement | null>(null)

const userSearch = ref('')
const userDropdownOpen = ref(false)
const userLoading = ref(false)
const userSuggestions = ref<Array<any>>([])
const userRoot = ref<HTMLElement | null>(null)

// Search timers
let invoiceSearchTimer: number | undefined
let userSearchTimer: number | undefined

// Invoice search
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
    // Buscar faturas (sem filtro de status por enquanto para debugging)
    const url = search 
      ? `/admin/invoices?q=${encodeURIComponent(search)}&perPage=20` 
      : '/admin/invoices?perPage=20'
    
    console.log('Loading invoices from:', url) // Debug
    
    const response = await fetch(url, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const data = await response.json()
      console.log('Invoices loaded:', data) // Debug
      invoiceSuggestions.value = data.data || []
    } else {
      console.error('Failed to load invoices:', response.status, response.statusText)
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
  
  // Automaticamente definir a empresa pagadora como a empresa emissora da fatura
  form.payer_company_id = invoice.company?.id || null
  
  // Pré-preencher o valor com o saldo devedor
  const balance = (invoice.total || 0) - (invoice.paid_amount || 0)
  form.value = balance.toString()
  
  invoiceSearch.value = `#${invoice.id} - ${invoice.hash}`
  invoiceDropdownOpen.value = false
  
  // Limpar seleção de usuário e carregar usuários da empresa
  userSearch.value = ''
  form.payer_user_id = null
  
  // Carregar usuários da empresa da fatura
  if (invoice.company?.id) {
    loadCompanyUsers(invoice.company.id)
  }
}

// User search
function toggleUserDropdown() {
  if (!selectedInvoice.value) {
    alert('Selecione uma fatura primeiro')
    return
  }
  
  userDropdownOpen.value = !userDropdownOpen.value
  if (userDropdownOpen.value) {
    loadCompanyUsers(selectedInvoice.value.company?.id)
    nextTick(() => {
      const el = document.getElementById('user-search-input')
      if (el) el.focus()
    })
  }
}

function onUserSearch() {
  if (userSearchTimer) clearTimeout(userSearchTimer)
  userSearchTimer = window.setTimeout(() => {
    if (selectedInvoice.value?.company?.id) {
      loadCompanyUsers(selectedInvoice.value.company.id, userSearch.value)
    }
  }, 300)
}

// Load company users (users that belong to the selected invoice company)
async function loadCompanyUsers(companyId: number, search = '') {
  if (!companyId) return
  
  userLoading.value = true
  try {
    const url = search 
      ? `/admin/companies/${companyId}/users?q=${encodeURIComponent(search)}&perPage=20`
      : `/admin/companies/${companyId}/users?perPage=20`
    
    const response = await fetch(url, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const data = await response.json()
      userSuggestions.value = data.data || []
    } else {
      // Fallback to all users if company users endpoint doesn't exist
      await loadUsers(search)
    }
  } catch (error) {
    console.error('Error loading company users:', error)
    // Fallback to all users
    await loadUsers(search)
  } finally {
    userLoading.value = false
  }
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
  userSearch.value = user.name || user.email
  userDropdownOpen.value = false
}

// Utility functions
function getBalanceAmount(): number {
  if (!selectedInvoice.value) return 0
  return (selectedInvoice.value.total || 0) - (selectedInvoice.value.paid_amount || 0)
}

function formatCurrency(value: any) {
  const num = Number(value) || 0
  return num.toLocaleString('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  })
}

// Document click handler
function handleDocClick(ev: MouseEvent) {
  const target = ev.target as Node | null
  
  if (invoiceRoot.value && !invoiceRoot.value.contains(target)) {
    invoiceDropdownOpen.value = false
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
  const maxValue = getBalanceAmount()
  
  if (!paymentValue || paymentValue <= 0) {
    alert('Informe um valor válido')
    return
  }
  
  if (paymentValue > maxValue) {
    alert(`O valor do pagamento não pode ser maior que o saldo devedor (${formatCurrency(maxValue)})`)
    return
  }
  
  if (!form.paymentmethod) {
    alert('Selecione o método de pagamento')
    return
  }

  processing.value = true
  
  try {
    const response = await fetch(route('admin.payments.store'), {
      method: 'POST',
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
      alert('Erro ao criar pagamento: ' + (errorData.message || 'Erro desconhecido'))
    }
  } catch (error) {
    console.error('Error submitting form:', error)
    alert('Erro ao criar pagamento')
  } finally {
    processing.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocClick)
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocClick)
})
</script>