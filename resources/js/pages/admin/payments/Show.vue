<template>
  <AppLayout>
    <Head :title="`Pagamento #${payment.id}`" />
    
    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Pagamento #{{ payment.id }}</h1>
        <div class="flex gap-2">
          <button 
            @click="viewReceipt" 
            class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded"
          >
            Ver Comprovante
          </button>
          <Link :href="route('admin.payments.edit', payment.id)" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded">
            Editar
          </Link>
          <button 
            @click="deletePayment" 
            class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded"
          >
            Excluir
          </button>
          <Link :href="route('admin.payments.index')" class="px-4 py-2 bg-neutral-600 hover:bg-neutral-700 text-white rounded">
            Voltar
          </Link>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Payment Details - Left Column -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Payment Information -->
          <div class="bg-neutral-800 p-6 rounded-lg">
            <h2 class="text-xl font-semibold text-neutral-100 mb-4">Informações do Pagamento</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Valor</label>
                  <div class="text-2xl font-bold text-green-400">{{ formatCurrency(payment.value) }}</div>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Método de Pagamento</label>
                  <span class="inline-flex px-3 py-1 rounded-full text-sm font-medium" :class="getPaymentMethodClass(payment.paymentmethod)">
                    {{ getPaymentMethodLabel(payment.paymentmethod) }}
                  </span>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Modo de Pagamento</label>
                  <div class="text-neutral-100">{{ payment.paymentmode || '-' }}</div>
                </div>
              </div>
              
              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Data do Pagamento</label>
                  <div class="text-neutral-100">{{ formatDate(payment.date) }}</div>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-neutral-300">ID da Transação</label>
                  <div class="text-neutral-100 font-mono text-sm">{{ payment.transactionid || '-' }}</div>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Status</label>
                  <span class="inline-flex px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                    Confirmado
                  </span>
                </div>
              </div>
            </div>
            
            <div v-if="payment.note" class="mt-6">
              <label class="block text-sm font-medium text-neutral-300 mb-2">Observações</label>
              <div class="bg-neutral-900 p-3 rounded text-neutral-100">{{ payment.note }}</div>
            </div>
          </div>

          <!-- Invoice Information -->
          <div v-if="payment.invoice" class="bg-neutral-800 p-6 rounded-lg">
            <h2 class="text-xl font-semibold text-neutral-100 mb-4">Fatura Relacionada</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Número da Fatura</label>
                  <Link :href="route('admin.invoices.show', payment.invoice.id)" class="text-blue-400 hover:text-blue-300 text-lg font-medium">
                    #{{ payment.invoice.id }}
                  </Link>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Hash da Fatura</label>
                  <div class="text-neutral-100 font-mono text-sm">{{ payment.invoice.hash }}</div>
                </div>
                
                <div v-if="payment.invoice.company">
                  <label class="block text-sm font-medium text-neutral-300">Empresa</label>
                  <div class="text-neutral-100">{{ payment.invoice.company.name }}</div>
                </div>
              </div>
              
              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Total da Fatura</label>
                  <div class="text-lg font-semibold text-neutral-100">{{ formatCurrency(payment.invoice.total) }}</div>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Valor Pago</label>
                  <div class="text-lg font-semibold text-green-400">{{ formatCurrency(payment.invoice.paid_amount || 0) }}</div>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-neutral-300">Saldo Devedor</label>
                  <div class="text-lg font-semibold" :class="getBalanceClass(payment.invoice.total - (payment.invoice.paid_amount || 0))">
                    {{ formatCurrency((payment.invoice.total || 0) - (payment.invoice.paid_amount || 0)) }}
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Payer Information -->
          <div class="bg-neutral-800 p-6 rounded-lg">
            <h2 class="text-xl font-semibold text-neutral-100 mb-4">Informações do Pagador</h2>
            
            <div v-if="payment.payer_company || payment.payer_user" class="space-y-4">
              <div v-if="payment.payer_company">
                <label class="block text-sm font-medium text-neutral-300">Empresa Pagadora</label>
                <div class="text-lg text-neutral-100">{{ payment.payer_company.name }}</div>
                <div v-if="payment.payer_company.email" class="text-sm text-neutral-400">{{ payment.payer_company.email }}</div>
              </div>
              
              <div v-if="payment.payer_user">
                <label class="block text-sm font-medium text-neutral-300">Usuário Pagador</label>
                <div class="text-lg text-neutral-100">{{ payment.payer_user.name || payment.payer_user.email }}</div>
                <div class="text-sm text-neutral-400">{{ payment.payer_user.email }}</div>
              </div>
            </div>
            
            <div v-else class="text-neutral-400 italic">
              Nenhuma informação do pagador disponível
            </div>
          </div>
        </div>

        <!-- Summary and Actions - Right Column -->
        <div class="space-y-6">
          <!-- Payment Summary -->
          <div class="bg-neutral-800 p-6 rounded-lg">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Resumo</h2>
            
            <div class="space-y-3">
              <div class="flex justify-between">
                <span class="text-neutral-300">ID do Pagamento:</span>
                <span class="text-neutral-100 font-medium">#{{ payment.id }}</span>
              </div>
              
              <div class="flex justify-between">
                <span class="text-neutral-300">Valor:</span>
                <span class="text-neutral-100 font-bold">{{ formatCurrency(payment.value) }}</span>
              </div>
              
              <div class="flex justify-between">
                <span class="text-neutral-300">Método:</span>
                <span class="text-neutral-100">{{ getPaymentMethodLabel(payment.paymentmethod) }}</span>
              </div>
              
              <div class="flex justify-between">
                <span class="text-neutral-300">Data:</span>
                <span class="text-neutral-100">{{ formatDate(payment.date) }}</span>
              </div>
              
              <div v-if="payment.invoice" class="flex justify-between border-t border-neutral-700 pt-3">
                <span class="text-neutral-300">Fatura:</span>
                <span class="text-neutral-100">#{{ payment.invoice.id }}</span>
              </div>
            </div>
          </div>

          <!-- Timestamps -->
          <div class="bg-neutral-800 p-6 rounded-lg">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Histórico</h2>
            
            <div class="space-y-3 text-sm">
              <div>
                <span class="text-neutral-300">Registrado em:</span>
                <div class="text-neutral-100">{{ formatDateTime(payment.daterecorded) }}</div>
              </div>
              
              <div>
                <span class="text-neutral-300">Criado em:</span>
                <div class="text-neutral-100">{{ formatDateTime(payment.created_at) }}</div>
              </div>
              
              <div v-if="payment.updated_at !== payment.created_at">
                <span class="text-neutral-300">Atualizado em:</span>
                <div class="text-neutral-100">{{ formatDateTime(payment.updated_at) }}</div>
              </div>
            </div>
          </div>

          <!-- Quick Actions -->
          <div class="bg-neutral-800 p-6 rounded-lg">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Ações Rápidas</h2>
            
            <div class="space-y-3">
              <button 
                @click="viewReceipt" 
                class="w-full px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded text-left"
              >
                📄 Ver Comprovante
              </button>
              
              <Link 
                :href="route('admin.payments.edit', payment.id)" 
                class="block w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded text-center"
              >
                ✏️ Editar Pagamento
              </Link>
              
              <button 
                @click="printReceipt" 
                class="w-full px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded text-left"
              >
                🖨️ Imprimir Comprovante
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Delete Confirmation Modal -->
    <div v-if="showDeleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-neutral-800 p-6 rounded-lg max-w-md w-full mx-4">
        <h3 class="text-lg font-bold text-neutral-100 mb-4">Confirmar Exclusão</h3>
        <p class="text-neutral-300 mb-6">
          Tem certeza que deseja excluir este pagamento? Esta ação não pode ser desfeita.
        </p>
        <div class="flex justify-end gap-3">
          <button 
            @click="showDeleteModal = false"
            class="px-4 py-2 bg-neutral-600 hover:bg-neutral-700 text-white rounded"
          >
            Cancelar
          </button>
          <button 
            @click="confirmDelete"
            :disabled="deleting"
            class="px-4 py-2 bg-red-600 hover:bg-red-700 disabled:opacity-50 text-white rounded"
          >
            {{ deleting ? 'Excluindo...' : 'Excluir' }}
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref, defineAsyncComponent } from 'vue'

// Import AppLayout component async
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

// Define route function
const route = (name: string, params?: any) => {
  const routes: Record<string, string> = {
    'admin.payments.index': '/admin/payments',
    'admin.payments.edit': `/admin/payments/${params}/edit`,
    'admin.payments.show': `/admin/payments/${params}`,
    'admin.invoices.show': `/admin/invoices/${params}`,
    'public.receipts.show': `/receipts/${params}`
  }
  return routes[name] || name
}

const { payment } = defineProps<{
  payment: any
}>()

const showDeleteModal = ref(false)
const deleting = ref(false)

// View receipt
function viewReceipt() {
  const url = route('public.receipts.show', payment.id)
  window.open(url, '_blank')
}

// Print receipt
function printReceipt() {
  const url = route('public.receipts.show', payment.id)
  const printWindow = window.open(url, '_blank')
  if (printWindow) {
    printWindow.addEventListener('load', () => {
      printWindow.print()
    })
  }
}

// Delete payment
function deletePayment() {
  showDeleteModal.value = true
}

async function confirmDelete() {
  deleting.value = true
  
  try {
    const response = await fetch(`/admin/payments/${payment.id}`, {
      method: 'DELETE',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      }
    })

    if (response.ok) {
      router.visit(route('admin.payments.index'))
    } else {
      const errorData = await response.json()
      alert('Erro ao excluir pagamento: ' + (errorData.message || 'Erro desconhecido'))
    }
  } catch (error) {
    console.error('Error deleting payment:', error)
    alert('Erro ao excluir pagamento')
  } finally {
    deleting.value = false
    showDeleteModal.value = false
  }
}

// Utility functions
function formatCurrency(value: any) {
  const num = Number(value) || 0
  return num.toLocaleString('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  })
}

function formatDate(date: any) {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('pt-BR')
}

function formatDateTime(date: any) {
  if (!date) return '-'
  return new Date(date).toLocaleString('pt-BR')
}

function getPaymentMethodLabel(method: string) {
  const methods: Record<string, string> = {
    pix: 'PIX',
    cartao: 'Cartão',
    boleto: 'Boleto',
    transferencia: 'Transferência',
    dinheiro: 'Dinheiro'
  }
  return methods[method] || method
}

function getPaymentMethodClass(method: string) {
  const classes: Record<string, string> = {
    pix: 'bg-green-100 text-green-800',
    cartao: 'bg-blue-100 text-blue-800',
    boleto: 'bg-orange-100 text-orange-800',
    transferencia: 'bg-purple-100 text-purple-800',
    dinheiro: 'bg-gray-100 text-gray-800'
  }
  return classes[method] || 'bg-gray-100 text-gray-800'
}

function getBalanceClass(balance: number) {
  if (balance <= 0) return 'text-green-400'
  return 'text-red-400'
}
</script>