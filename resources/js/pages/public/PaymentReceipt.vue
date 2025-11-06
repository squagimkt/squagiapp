<template>
  <div class="min-h-screen bg-neutral-900 py-8">
    <Head :title="`Comprovante de Pagamento #${payment.id}`" />
    
    <div class="max-w-4xl mx-auto px-4">
      <!-- Header -->
      <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-neutral-100 mb-2">Comprovante de Pagamento</h1>
        <p class="text-neutral-400">Número #{{ payment.id }}</p>
      </div>

      <!-- Receipt Card -->
      <div class="bg-white text-black shadow-2xl rounded-lg overflow-hidden">
        <!-- Receipt Header -->
        <div class="bg-neutral-800 text-white p-6">
          <div class="flex justify-between items-start">
            <div>
              <h2 class="text-xl font-bold">Squagi</h2>
              <p class="text-neutral-300 text-sm mt-1">Sistema de Gestão</p>
            </div>
            <div class="text-right">
              <div class="text-2xl font-bold">{{ formatCurrency(payment.value) }}</div>
              <div class="text-sm text-neutral-300">{{ formatDate(payment.date) }}</div>
            </div>
          </div>
        </div>

        <!-- Receipt Body -->
        <div class="p-6 space-y-6">
          <!-- Payment Information -->
          <div>
            <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b border-gray-200 pb-2">
              Informações do Pagamento
            </h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div class="space-y-3">
                <div class="flex justify-between">
                  <span class="text-gray-600">ID do Pagamento:</span>
                  <span class="font-medium">#{{ payment.id }}</span>
                </div>
                
                <div class="flex justify-between">
                  <span class="text-gray-600">Valor:</span>
                  <span class="font-bold text-green-600">{{ formatCurrency(payment.value) }}</span>
                </div>
                
                <div class="flex justify-between">
                  <span class="text-gray-600">Método:</span>
                  <span class="font-medium">{{ getPaymentMethodLabel(payment.paymentmethod) }}</span>
                </div>

                <div v-if="payment.paymentmode" class="flex justify-between">
                  <span class="text-gray-600">Modo:</span>
                  <span class="font-medium">{{ payment.paymentmode }}</span>
                </div>
              </div>
              
              <div class="space-y-3">
                <div class="flex justify-between">
                  <span class="text-gray-600">Data do Pagamento:</span>
                  <span class="font-medium">{{ formatDate(payment.date) }}</span>
                </div>
                
                <div class="flex justify-between">
                  <span class="text-gray-600">Data de Registro:</span>
                  <span class="font-medium">{{ formatDateTime(payment.daterecorded) }}</span>
                </div>

                <div v-if="payment.transactionid" class="flex justify-between">
                  <span class="text-gray-600">ID da Transação:</span>
                  <span class="font-mono text-sm">{{ payment.transactionid }}</span>
                </div>

                <div class="flex justify-between">
                  <span class="text-gray-600">Status:</span>
                  <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    Confirmado
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Invoice Information -->
          <div v-if="payment.invoice">
            <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b border-gray-200 pb-2">
              Fatura Relacionada
            </h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div class="space-y-3">
                <div class="flex justify-between">
                  <span class="text-gray-600">Número da Fatura:</span>
                  <span class="font-medium">#{{ payment.invoice.id }}</span>
                </div>
                
                <div class="flex justify-between">
                  <span class="text-gray-600">Hash:</span>
                  <span class="font-mono text-sm">{{ payment.invoice.hash }}</span>
                </div>

                <div v-if="payment.invoice.company" class="flex justify-between">
                  <span class="text-gray-600">Empresa:</span>
                  <span class="font-medium">{{ payment.invoice.company.name }}</span>
                </div>
              </div>
              
              <div class="space-y-3">
                <div class="flex justify-between">
                  <span class="text-gray-600">Total da Fatura:</span>
                  <span class="font-medium">{{ formatCurrency(payment.invoice.total) }}</span>
                </div>
                
                <div class="flex justify-between">
                  <span class="text-gray-600">Total Pago:</span>
                  <span class="font-medium text-green-600">{{ formatCurrency(payment.invoice.paid_amount || 0) }}</span>
                </div>
                
                <div class="flex justify-between">
                  <span class="text-gray-600">Saldo Devedor:</span>
                  <span class="font-medium" :class="getBalanceClass(payment.invoice.total - (payment.invoice.paid_amount || 0))">
                    {{ formatCurrency((payment.invoice.total || 0) - (payment.invoice.paid_amount || 0)) }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Payer Information -->
          <div v-if="payment.payer_company || payment.payer_user">
            <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b border-gray-200 pb-2">
              Dados do Pagador
            </h3>
            
            <div class="space-y-3">
              <div v-if="payment.payer_company">
                <div class="flex justify-between">
                  <span class="text-gray-600">Empresa:</span>
                  <span class="font-medium">{{ payment.payer_company.name }}</span>
                </div>
                <div v-if="payment.payer_company.email" class="flex justify-between">
                  <span class="text-gray-600">Email:</span>
                  <span class="font-medium">{{ payment.payer_company.email }}</span>
                </div>
              </div>
              
              <div v-if="payment.payer_user">
                <div class="flex justify-between">
                  <span class="text-gray-600">Usuário:</span>
                  <span class="font-medium">{{ payment.payer_user.name || payment.payer_user.email }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600">Email:</span>
                  <span class="font-medium">{{ payment.payer_user.email }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Notes -->
          <div v-if="payment.note">
            <h3 class="text-lg font-semibold mb-4 text-gray-800 border-b border-gray-200 pb-2">
              Observações
            </h3>
            <div class="bg-gray-50 p-3 rounded">
              {{ payment.note }}
            </div>
          </div>

          <!-- Summary Box -->
          <div class="bg-gray-50 p-4 rounded-lg">
            <div class="flex justify-between items-center">
              <span class="text-lg font-semibold text-gray-800">Total Pago:</span>
              <span class="text-2xl font-bold text-green-600">{{ formatCurrency(payment.value) }}</span>
            </div>
          </div>
        </div>

        <!-- Receipt Footer -->
        <div class="bg-neutral-50 p-6 border-t">
          <div class="text-center text-sm text-gray-500 space-y-2">
            <div>Este comprovante foi gerado automaticamente pelo sistema Squagi</div>
            <div>Comprovante gerado em {{ formatDateTime(new Date()) }}</div>
            <div class="font-mono text-xs">ID: {{ payment.id }} | Hash: {{ generateReceiptHash() }}</div>
          </div>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex justify-center gap-4 mt-8">
        <button 
          @click="printReceipt" 
          class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium"
        >
          🖨️ Imprimir Comprovante
        </button>
        
        <button 
          @click="downloadPDF" 
          class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium"
        >
          📄 Baixar PDF
        </button>
        
        <a 
          href="/" 
          class="px-6 py-3 bg-neutral-600 hover:bg-neutral-700 text-white rounded-lg font-medium"
        >
          🏠 Voltar ao Sistema
        </a>
      </div>

      <!-- Security Notice -->
      <div class="mt-8 p-4 bg-amber-50 border border-amber-200 rounded-lg">
        <div class="flex items-start">
          <div class="flex-shrink-0">
            <span class="text-amber-600">⚠️</span>
          </div>
          <div class="ml-3">
            <h3 class="text-sm font-medium text-amber-800">Aviso de Segurança</h3>
            <div class="mt-2 text-sm text-amber-700">
              <p>Este comprovante é válido apenas para fins de comprovação do pagamento realizado. Guarde-o em local seguro e não compartilhe informações sensíveis.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3'

const { payment } = defineProps<{
  payment: any
}>()

// Print receipt
function printReceipt() {
  window.print()
}

// Download PDF (placeholder - would need PDF generation library)
function downloadPDF() {
  // This would typically use a library like jsPDF or call a backend endpoint
  alert('Funcionalidade de download PDF em desenvolvimento')
}

// Generate a simple receipt hash for display
function generateReceiptHash() {
  const timestamp = new Date().getTime()
  const paymentId = payment.id
  return `REC${paymentId}${timestamp.toString().slice(-6)}`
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

function getBalanceClass(balance: number) {
  if (balance <= 0) return 'text-green-600'
  return 'text-red-600'
}
</script>

<style>
@media print {
  body {
    background: white !important;
  }
  
  .no-print {
    display: none !important;
  }
  
  .print-only {
    display: block !important;
  }
}
</style>