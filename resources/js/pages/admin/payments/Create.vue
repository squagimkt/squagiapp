<template>
  <AppLayout>
    <Head title="Novo Pagamento" />
    
    <section class="p-4 md:p-6">
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Novo Pagamento</h1>
      </div>

      <form @submit.prevent="submit" class="w-full max-w-4xl">
        <!-- Single Block Layout -->
        <div class="bg-neutral-800 p-4 sm:p-6 rounded-lg">
          
          <div class="grid grid-cols-1 gap-6">
            <!-- Left Column -->
            <div class="space-y-6">
              <!-- Invoice Info (if from invoice) -->
              <div v-if="selectedInvoice" class="bg-neutral-900 p-4 rounded mb-4">
                <h4 class="text-sm font-medium text-neutral-200 mb-3">Fatura Selecionada</h4>
                <div class="space-y-2 text-sm">
                  <div class="flex justify-between">
                    <span class="text-neutral-400">ID:</span>
                    <Link 
                      :href="route('admin.invoices.edit', selectedInvoice.id)"
                      class="text-neutral-100 hover:text-neutral-300 cursor-pointer underline"
                    >
                      #{{ selectedInvoice.id }}
                    </Link>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-neutral-400">Empresa:</span>
                    <span class="text-neutral-100">{{ selectedInvoice.company?.name || 'Carregando...' }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-neutral-400">Total da Fatura:</span>
                    <span class="font-medium text-neutral-100">{{ formatCurrency(selectedInvoice.total) }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-neutral-400">Pagos (outros):</span>
                    <span class="text-green-400">{{ formatCurrency(calculateOtherPaymentsTotal()) }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-neutral-400">Este Pagamento:</span>
                    <span class="text-blue-400">{{ formatCurrency(Number(form.value) || 0) }}</span>
                  </div>
                  <div class="flex justify-between border-t border-neutral-700 pt-2">
                    <span class="text-neutral-400">Saldo Devedor:</span>
                    <span class="font-bold text-red-400">{{ formatCurrency(getBalanceAmount()) }}</span>
                  </div>
                </div>
              </div>

              <!-- User Selection -->
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Usuário Pagador</label>
                <div v-if="companyUsers.length === 0 && selectedInvoice" class="text-xs text-red-400 mb-2">
                  ⚠️ Nenhum usuário vinculado a esta empresa
                </div>
                <select 
                  v-model="form.payer_user_id" 
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
                >
                  <option value="">{{ companyUsers.length > 0 ? 'Selecione o usuário...' : 'Nenhum usuário disponível' }}</option>
                  <option 
                    v-for="user in companyUsers" 
                    :key="user.id" 
                    :value="user.id"
                  >
                    {{ user.name || user.email }}
                  </option>
                </select>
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

              <!-- Payment Mode -->
              <div v-if="selectedInvoice">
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

          <!-- Submit Button -->
          <div class="mt-8 flex flex-col sm:flex-row sm:justify-end gap-4">
            <Link :href="route('admin.payments.index')" class="order-2 sm:order-1 w-full sm:w-auto px-6 py-2 bg-neutral-600 hover:bg-neutral-700 text-white rounded text-center">
              Cancelar
            </Link>
            <button 
              type="submit" 
              :disabled="processing"
              class="order-1 sm:order-2 w-full sm:w-auto px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded"
            >
              {{ processing ? 'Salvando...' : 'Criar Pagamento' }}
            </button>
          </div>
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
  const routes: Record<string, string | Function> = {
    'admin.payments.index': '/admin/payments',
    'admin.payments.store': '/admin/payments',
    'admin.invoices.edit': (id: any) => `/admin/invoices/${id}/edit`
  }
  const routeValue = routes[name]
  if (typeof routeValue === 'function') {
    return routeValue(params)
  }
  return routeValue || name
}

// Get props from backend
const { invoice, balanceAmount, totalPaid, companyUsers: initialCompanyUsers } = defineProps<{
  invoice?: any
  balanceAmount?: number
  totalPaid?: number
  companyUsers?: Array<any>
}>()

const processing = ref(false)
// 🔐 Idempotency key: gerado uma vez, mantido para retry, descartado em sucesso
const idempotency_key = ref<string>('')

// 🔐 Helper: Gerar UUID v4 para idempotency_key
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
    const r = (Math.random() * 16) | 0
    const v = c === 'x' ? r : (r & 0x3) | 0x8
    return v.toString(16)
  })
}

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

// Company users for select
const companyUsers = ref<Array<any>>(initialCompanyUsers || [])

// Invoice payments for calculation
const invoicePayments = ref<Array<any>>([])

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
  
  // Recarregar dados atualizados da fatura e pré-preencher valor
  refreshInvoiceData(invoice.id)
  
  // Carregar pagamentos da fatura para cálculos
  loadInvoicePayments(invoice.id)
  
  invoiceSearch.value = `#${invoice.id} - ${invoice.hash}`
  invoiceDropdownOpen.value = false
  
  // Limpar seleção de usuário e carregar usuários da empresa
  userSearch.value = ''
  form.payer_user_id = null
  
  // Carregar usuários da empresa da fatura e atualizar a lista no select
  if (invoice.company?.id) {
    loadCompanyUsersForSelect(invoice.company.id)
  }
}

// Recarregar dados atualizados da fatura
async function refreshInvoiceData(invoiceId: number) {
  try {
    const response = await fetch(`/admin/invoices/${invoiceId}`, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const data = await response.json()
      const updatedInvoice = data.invoice || data
      selectedInvoice.value = updatedInvoice
      
      // Aguardar carregamento dos pagamentos antes de calcular o saldo
      await loadInvoicePayments(invoiceId)
      
      // Pré-preencher o valor com o saldo máximo permitido
      const maxValue = getMaxPaymentValue()
      if (maxValue > 0) {
        form.value = maxValue.toString()
      } else {
        form.value = ''
      }
    }
  } catch (error) {
    console.error('Error refreshing invoice data:', error)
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

// Load company users specifically for the select dropdown
// This function populates companyUsers.value from the API response
async function loadCompanyUsersForSelect(companyId: number) {
  if (!companyId) {
    companyUsers.value = []
    return
  }
  
  try {
    const response = await fetch(`/admin/companies/${companyId}/users?perPage=100`, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const data = await response.json()
      // API returns: { data: [{ id, role, user: {id, name, email, phone} }] }
      // Map to format expected by select: [{ id (user.id), name, email }]
      companyUsers.value = (data.data || []).map((item: any) => ({
        id: item.user.id,
        name: (item.user.name || '').trim() || item.user.email || 'Sem nome',
        email: item.user.email
      }))
      
      console.log(`✅ Loaded ${companyUsers.value.length} company users for company ${companyId}`)
    } else {
      console.warn(`Failed to load company users: ${response.status}`)
      companyUsers.value = []
    }
  } catch (error) {
    console.error('❌ Error loading company users for select:', error)
    companyUsers.value = []
  }
}

function selectUser(user: any) {
  form.payer_user_id = user.id
  userSearch.value = user.name || user.email
  userDropdownOpen.value = false
}

// Carregar pagamentos da fatura
async function loadInvoicePayments(invoiceId: number) {
  try {
    const response = await fetch(`/admin/invoices/${invoiceId}/payments`, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const data = await response.json()
      invoicePayments.value = data.payments || data || []
      console.log('Pagamentos carregados:', invoicePayments.value)
    }
  } catch (error) {
    console.error('Error loading invoice payments:', error)
    invoicePayments.value = []
  }
}

// Payment validation functions
function calculateTotalPaid(): number {
  if (!invoicePayments.value.length) return 0
  
  return invoicePayments.value.reduce((total, payment) => {
    return total + (Number(payment.value) || 0)
  }, 0)
}

function calculateOtherPaymentsTotal(): number {
  if (!invoicePayments.value.length) return 0
  
  // Para criação, todos os pagamentos existentes são "outros pagamentos"
  return invoicePayments.value.reduce((total, payment) => {
    return total + (Number(payment.value) || 0)
  }, 0)
}

// Saldo devedor = Total - Outros pagamentos - Este pagamento
function getBalanceAmount(): number {
  if (!selectedInvoice.value) return 0
  
  const total = selectedInvoice.value.total || 0
  const otherPaymentsTotal = calculateOtherPaymentsTotal()
  const currentPaymentValue = Number(form.value) || 0
  
  // Saldo devedor = Total da fatura - Pagos (outros) - Este pagamento
  return Math.max(0, total - otherPaymentsTotal - currentPaymentValue)
}

// Valor máximo permitido para o pagamento = Total - Outros pagamentos
function getMaxPaymentValue(): number {
  if (!selectedInvoice.value) return 0
  
  const total = selectedInvoice.value.total || 0
  const otherPaymentsTotal = calculateOtherPaymentsTotal()
  
  // Valor máximo = Total da fatura - Pagos (outros)
  return Math.max(0, total - otherPaymentsTotal)
}

// Função para validar se o valor é válido
function validatePaymentValue(newValue: number): { isValid: boolean; message: string } {
  if (!selectedInvoice.value) {
    return { isValid: false, message: 'Selecione uma fatura primeiro' }
  }
  
  if (newValue <= 0) {
    return { isValid: false, message: 'O valor deve ser maior que zero' }
  }
  
  const maxValue = getMaxPaymentValue()
  
  if (maxValue <= 0) {
    return { 
      isValid: false, 
      message: 'Esta fatura já está totalmente paga. Não é possível criar novos pagamentos.'
    }
  }
  
  if (newValue > maxValue) {
    return { 
      isValid: false, 
      message: `O valor máximo permitido é ${formatCurrency(maxValue)} (saldo disponível da fatura).`
    }
  }
  
  return { isValid: true, message: '' }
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
  // 🔒 PROTEÇÃO 1: Bloquear múltiplos cliques
  if (processing.value === true) {
    console.warn('[Payment] Requisição já em andamento - múltiplo clique ignorado')
    return
  }

  if (!selectedInvoice.value) {
    alert('Por favor, selecione uma fatura.')
    return
  }

  const paymentValue = Number(form.value)
  
  // Usar a função de validação robusta
  const validation = validatePaymentValue(paymentValue)
  if (!validation.isValid) {
    alert(validation.message)
    if (getMaxPaymentValue() <= 0) {
      router.visit('/admin/invoices')
    }
    return
  }
  
  if (!form.paymentmethod) {
    alert('Selecione o método de pagamento.')
    return
  }

  // 🔒 PROTEÇÃO 2: Desabilitar botão IMEDIATAMENTE
  processing.value = true

  // 🔐 PROTEÇÃO 3: Gerar idempotency_key UMA VEZ se não existir
  // Se falhar, mantém a mesma chave para retry
  // Se suceder, descarta (vai redirecionar de qualquer forma)
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
    console.log('[Payment] Idempotency key gerada:', idempotency_key.value)
  }
  
  try {
    const response = await fetch(route('admin.payments.store'), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      body: JSON.stringify({
        ...form,
        idempotency_key: idempotency_key.value
      })
    })

    if (response.ok) {
      // 🔒 PROTEÇÃO 4: Se bem-sucedido, NÃO resetar processing
      // O botão permanece desabilitado até o redirecionamento
      router.visit(route('admin.invoices.edit', selectedInvoice.value.id))
    } else {
      // ❌ ERRO na requisição: gerar nova chave para novo retry
      const errorData = await response.json()
      console.log('[Payment] Erro na requisição - gerando nova chave para retry')
      idempotency_key.value = generateUUID()
      console.log('[Payment] Nova idempotency key:', idempotency_key.value)
      alert('Erro ao criar pagamento: ' + (errorData.message || 'Erro desconhecido'))
      processing.value = false
    }
  } catch (error) {
    // ❌ ERRO na execução: gerar nova chave para novo retry
    console.error('[Payment] Erro:', error)
    console.log('[Payment] Erro na execução - gerando nova chave para retry')
    idempotency_key.value = generateUUID()
    console.log('[Payment] Nova idempotency key:', idempotency_key.value)
    alert('Erro ao criar pagamento')
    processing.value = false
  }
}

onMounted(async () => {
  console.log('=== onMounted ===')
  console.log('invoice prop:', invoice)
  console.log('initialCompanyUsers prop:', initialCompanyUsers)
  
  document.addEventListener('click', handleDocClick)
  
  // Se temos uma fatura vinda do backend, inicializar os dados
  if (invoice) {
    console.log('Invoice found, initializing from invoice...')
    await initializeFromInvoice()
  } else {
    // Se chegou aqui sem uma fatura, provavelmente acessou a URL diretamente
    // Redirecionar para a lista de faturas
    console.log('No invoice found, redirecting...')
    router.visit('/admin/invoices')
  }
})

// Initialize form when creating payment from a specific invoice
async function initializeFromInvoice() {
  if (!invoice) return
  
  selectedInvoice.value = invoice
  form.invoice_id = invoice.id
  form.payer_company_id = invoice.company?.id || null
  
  // Carregar pagamentos existentes
  await loadInvoicePayments(invoice.id)
  
  // Set payment value to remaining balance
  const maxValue = getMaxPaymentValue()
  if (maxValue > 0) {
    form.value = maxValue.toString()
  }
  
  // Set invoice search display
  invoiceSearch.value = `#${invoice.id} - ${invoice.hash}`
}

onUnmounted(() => {
  document.removeEventListener('click', handleDocClick)
})
</script>