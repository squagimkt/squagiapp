<template>
  <AppLayout>
    <Head :title="`Editar Pagamento #${payment.id}`" />
    
    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Editar Pagamento #{{ payment.id }}</h1>
      </div>

      <form @submit.prevent="submit" class="w-full max-w-4xl">
        <!-- Single Block Layout -->
        <div class="bg-neutral-800 p-4 sm:p-6 rounded-lg">
          
          <div class="grid grid-cols-1 gap-6">
            <!-- Left Column -->
            <div class="space-y-6">
              <!-- Invoice Info -->
              <div v-if="currentInvoice" class="bg-neutral-900 p-4 rounded mb-4">
                <h4 class="text-sm font-medium text-neutral-200 mb-3">Fatura Selecionada</h4>
                <div class="space-y-2 text-sm">
                  <div class="flex justify-between">
                    <span class="text-neutral-400">ID:</span>
                    <Link 
                      :href="route('admin.invoices.edit', currentInvoice.id)"
                      class="text-neutral-100 hover:text-neutral-300 cursor-pointer underline"
                    >
                      #{{ currentInvoice.id }}
                    </Link>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-neutral-400">Empresa:</span>
                    <span class="text-neutral-100">{{ currentInvoice.company?.name || 'Carregando...' }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-neutral-400">Total da Fatura:</span>
                    <span class="font-medium text-neutral-100">{{ formatCurrency(currentInvoice.total) }}</span>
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
                <select 
                  v-model="form.payer_user_id" 
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
                >
                  <option value="">Selecione o usuário...</option>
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
                    @input="onValueChange"
                    :class="[
                      'w-full px-3 py-2 rounded text-neutral-100 border',
                      valueValidation.isValid 
                        ? 'bg-neutral-900 border-neutral-700' 
                        : 'bg-red-900/20 border-red-500'
                    ]"
                    required 
                  />
                  <div v-if="currentInvoice" class="text-xs text-neutral-400 mt-1">
                    <div v-if="!valueValidation.isValid" class="text-red-400 font-medium mb-1">
                      ❌ {{ valueValidation.message }}
                    </div>
                    <div v-else class="text-neutral-400">
                      Valor máximo: {{ formatCurrency(getMaxPaymentValue()) }}
                    </div>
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

          <!-- Submit Button -->
          <div class="mt-8 flex justify-end gap-4">
            <Link :href="route('admin.payments.index')" class="px-6 py-2 bg-neutral-600 hover:bg-neutral-700 text-white rounded">
              Cancelar
            </Link>
            <button 
              type="submit" 
              :disabled="processing || !valueValidation.isValid"
              class="px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded"
            >
              {{ processing ? 'Salvando...' : 'Atualizar Pagamento' }}
            </button>
          </div>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref, reactive, nextTick, onMounted, onUnmounted, defineAsyncComponent, computed } from 'vue'

// Import AppLayout component async
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

// Define route function
const route = (name: string, params?: any) => {
  const routes: Record<string, string> = {
    'admin.payments.index': '/admin/payments',
    'admin.payments.update': `/admin/payments/${params}`,
    'admin.invoices.edit': `/admin/invoices/${params}/edit`,
    'public.receipts.show': `/receipts/${params}`
  }
  return routes[name] || name
}

// Get props from backend - adapted for edit
const { payment } = defineProps<{
  payment: any
}>()

const processing = ref(false)

// Validation state
const valueValidation = ref({ isValid: true, message: '' })

// Form data - initialized with existing payment data
const form = reactive({
  invoice_id: payment.invoice_id,
  value: payment.value?.toString() || '',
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
const selectedInvoice = ref<any>(null)
const invoiceRoot = ref<HTMLElement | null>(null)

const userSearch = ref('')
const userDropdownOpen = ref(false)
const userLoading = ref(false)
const userSuggestions = ref<Array<any>>([])
const userRoot = ref<HTMLElement | null>(null)

// Company users for select
const companyUsers = ref<Array<any>>([])

// Invoice payments for calculation
const invoicePayments = ref<Array<any>>([])

// Search timers
let invoiceSearchTimer: number | undefined
let userSearchTimer: number | undefined

// Computed property para garantir acesso aos dados da fatura
const currentInvoice = computed(() => {
  return selectedInvoice.value || payment.invoice
})

// Initialize search fields from existing payment
if (payment.invoice) {
  invoiceSearch.value = `#${payment.invoice.id} - ${payment.invoice.hash}`
  // Também inicializar o selectedInvoice imediatamente se possível
  selectedInvoice.value = payment.invoice
}
if (payment.payer_user) {
  userSearch.value = payment.payer_user.name || payment.payer_user.email
}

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
  
  // Automaticamente definir a empresa pagadora como a empresa emissora da fatura
  form.payer_company_id = invoice.company?.id || null
  
  // Nome da empresa será carregado automaticamente pelo relacionamento
  
  // Recarregar dados atualizados da fatura
  refreshInvoiceData(invoice.id)
  
  invoiceSearch.value = `#${invoice.id} - ${invoice.hash}`
  invoiceDropdownOpen.value = false
  
  // Limpar seleção de usuário e carregar usuários da empresa
  userSearch.value = ''
  form.payer_user_id = null
  
  // Carregar usuários da empresa da fatura
  const companyId = invoice.company?.id || invoice.company_id
  if (companyId) {
    loadCompanyUsers(companyId)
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
      
      // Se a empresa não veio no relacionamento, buscar separadamente
      if (updatedInvoice.company_id && !updatedInvoice.company) {
        await loadCompanyInfo(updatedInvoice.company_id)
      }
      
      // Carregar pagamentos da fatura
      await loadInvoicePayments(invoiceId)
    }
  } catch (error) {
    console.error('Error refreshing invoice data:', error)
  }
}

// Carregar informações da empresa se não vier no relacionamento
async function loadCompanyInfo(companyId: number) {
  try {
    const response = await fetch(`/admin/companies/${companyId}`, {
      headers: { Accept: 'application/json' }
    })
    
    if (response.ok) {
      const companyData = await response.json()
      const company = companyData.company || companyData
      
      // Adicionar a empresa ao selectedInvoice
      if (selectedInvoice.value) {
        selectedInvoice.value.company = company
      }
    }
  } catch (error) {
    console.error('Error loading company info:', error)
  }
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
      
      // Revalidar após carregar os pagamentos
      onValueChange()
    }
  } catch (error) {
    console.error('Error loading invoice payments:', error)
    invoicePayments.value = []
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
      // API returns: { data: [{ id, role, user: {id, name, email, phone} }] }
      // Map to format expected by select: [{ id (user.id), name, email }]
      const mappedUsers = (data.data || []).map((item: any) => ({
        id: item.user.id,
        name: (item.user.name || '').trim() || item.user.email || 'Sem nome',
        email: item.user.email
      }))
      companyUsers.value = mappedUsers
      userSuggestions.value = mappedUsers
      
      console.log(`✅ Loaded ${mappedUsers.length} company users for company ${companyId}`)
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
      companyUsers.value = data.data || []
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

// Payment validation functions
function calculateTotalPaid(): number {
  if (!invoicePayments.value.length) return 0
  
  return invoicePayments.value.reduce((total, payment) => {
    return total + (Number(payment.value) || 0)
  }, 0)
}

function calculateOtherPaymentsTotal(): number {
  if (!invoicePayments.value.length) return 0
  
  const currentPaymentId = payment.id
  
  // Sum all payments EXCEPT the current one being edited
  return invoicePayments.value
    .filter(p => p.id !== currentPaymentId)
    .reduce((total, payment) => {
      return total + (Number(payment.value) || 0)
    }, 0)
}

// Saldo devedor = Total - Outros pagamentos - Este pagamento
function getBalanceAmount(): number {
  const invoice = selectedInvoice.value || payment.invoice
  if (!invoice) return 0
  
  const total = invoice.total || 0
  const otherPaymentsTotal = calculateOtherPaymentsTotal()
  const currentPaymentValue = Number(form.value) || 0
  
  // Saldo devedor = Total da fatura - Pagos (outros) - Este pagamento
  return Math.max(0, total - otherPaymentsTotal - currentPaymentValue)
}

// Valor máximo permitido para o pagamento = Total - Outros pagamentos
function getMaxPaymentValue(): number {
  const invoice = selectedInvoice.value || payment.invoice
  if (!invoice) return 0
  
  const total = invoice.total || 0
  const otherPaymentsTotal = calculateOtherPaymentsTotal()
  
  // Valor máximo = Total da fatura - Pagos (outros)
  return Math.max(0, total - otherPaymentsTotal)
}

// Função para validar se o valor é válido
function validatePaymentValue(newValue: number): { isValid: boolean; message: string } {
  const invoice = selectedInvoice.value || payment.invoice
  if (!invoice) {
    return { isValid: false, message: 'Fatura não encontrada' }
  }
  
  if (newValue <= 0) {
    return { isValid: false, message: 'O valor deve ser maior que zero' }
  }
  
  const maxValue = getMaxPaymentValue()
  
  if (maxValue <= 0) {
    // Check if we can keep the current value
    const currentValue = Number(payment.value) || 0
    if (newValue <= currentValue) {
      return { isValid: true, message: 'Editando pagamento existente em fatura paga' }
    }
    return { 
      isValid: false, 
      message: 'Esta fatura já está totalmente paga. Você só pode manter ou diminuir o valor atual.'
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

// Validação em tempo real do valor
function onValueChange() {
  const newValue = Number(form.value) || 0
  valueValidation.value = validatePaymentValue(newValue)
}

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

// Função para obter o nome da empresa da fatura
function getInvoiceCompanyName(): string {
  if (!selectedInvoice.value) return '-'
  
  return selectedInvoice.value.company?.name || 'Empresa não informada'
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
  if (!selectedInvoice.value) {
    alert('Por favor, selecione uma fatura.')
    return
  }

  const paymentValue = Number(form.value)
  
  // Usar a função de validação robusta
  const validation = validatePaymentValue(paymentValue)
  if (!validation.isValid) {
    alert(validation.message)
    return
  }
  
  if (!form.paymentmethod) {
    alert('Selecione o método de pagamento.')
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

onMounted(() => {
  document.addEventListener('click', handleDocClick)
  
  // Initialize from existing payment
  if (payment && payment.invoice_id) {
    // Garantir que selectedInvoice tenha os dados da fatura
    selectedInvoice.value = payment.invoice || null
    
    // Log para debug
    console.log('Payment data:', payment)
    console.log('Payment invoice:', payment.invoice)
    console.log('Selected invoice after setting:', selectedInvoice.value)
    
    // Se temos uma fatura, carregar seus pagamentos
    if (selectedInvoice.value) {
      loadInvoicePayments(payment.invoice_id)
    }
    
    // Se a empresa não veio no relacionamento, carregar separadamente
    if (payment.invoice?.company_id && !payment.invoice?.company) {
      console.log('Loading company info for:', payment.invoice.company_id)
      loadCompanyInfo(payment.invoice.company_id)
    }
    
    // Load company users if we have the company
    const companyId = payment.invoice?.company?.id || payment.invoice?.company_id
    if (companyId) {
      console.log('Loading company users for company:', companyId)
      loadCompanyUsers(companyId)
    }
  } else {
    console.log('No payment or invoice_id found:', payment)
  }
  
  // Initialize validation
  onValueChange()
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocClick)
  
  // Clear timeouts
  if (invoiceSearchTimer) clearTimeout(invoiceSearchTimer)
  if (userSearchTimer) clearTimeout(userSearchTimer)
})
</script>