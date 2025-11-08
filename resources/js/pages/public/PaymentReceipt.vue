<template>
  <div class="min-h-screen bg-neutral-900 py-8">
    <Head :title="`Comprovante de Pagamento #${payment.id}`" />
    
    <div class="max-w-4xl mx-auto px-4">
      <!-- Receipt Card -->
      <div class="bg-white text-black shadow-2xl rounded-lg overflow-hidden">
        <!-- Receipt Header -->
        <div class="bg-neutral-800 text-white p-6">
          <div class="flex justify-between items-center">
            <div>
              <h2 class="text-xl font-bold">Comprovante de Pagamento</h2>
            </div>
            <div class="text-right">
            </div>
          </div>
        </div>

        <!-- Receipt Body - Single Column Clean Layout -->
        <div class="p-6 space-y-6">
          <!-- Recebedor (SQUAGI) -->
          <div class="text-left">
            <div class="text-sm text-neutral-600 font-semibold">Recebedor</div>
            <div class="mt-2 text-neutral-800 font-bold">SQUAGI LTDA</div>
            <div class="text-neutral-600 text-sm">Belo Horizonte, MG</div>
            <div class="text-neutral-600 text-sm">(31) 97306-2390</div>
            <div class="text-neutral-600 text-sm">CNPJ: 30.375.461/0001-00</div>
          </div>

          <hr class="border-t border-neutral-200" />

          <!-- Payment Information -->
          <div>
            <div class="text-sm text-neutral-600 font-semibold mb-2">Informações do Pagamento</div>
            <div class="space-y-2">
              <div class="flex justify-between">
                <div class="text-neutral-600">Valor Pago</div>
                <div class="font-bold text-green-600">{{ formatCurrency(payment.value) }}</div>
              </div>

              <div class="flex justify-between">
                <div class="text-neutral-600">Método de Pagamento</div>
                <div class="font-medium">{{ getPaymentMethodLabel(payment.paymentmethod) }}</div>
              </div>

              <div v-if="payment.paymentmode" class="flex justify-between">
                <div class="text-neutral-600">Modo</div>
                <div class="font-medium">{{ payment.paymentmode }}</div>
              </div>

              <div class="flex justify-between">
                <div class="text-neutral-600">Data / Hora</div>
                <div class="font-medium">{{ formatDateTime(payment.daterecorded) }}</div>
              </div>

              <div v-if="payment.transactionid" class="flex justify-between">
                <div class="text-neutral-600">ID da Transação</div>
                <div class="font-mono text-sm">{{ payment.transactionid }}</div>
              </div>
            </div>
          </div>

          <hr class="border-t border-neutral-200" />

          <!-- Related Invoice & Payer -->
          <div>
            <div class="text-sm text-neutral-600 font-semibold mb-2">Fatura Relacionada</div>
            <div class="space-y-2">
              <div class="flex justify-between">
                <div class="text-neutral-600">Número da Fatura</div>
                <div class="font-medium">FAT-{{ payment.invoice?.id }}</div>
              </div>

              <div v-if="payment.invoice?.hash" class="flex justify-between">
                <div class="text-neutral-600">Hash</div>
                <div class="font-mono text-sm">{{ payment.invoice.hash }}</div>
              </div>
            </div>

            <div class="mt-4 text-sm text-neutral-600 font-semibold mb-2">Dados do Pagador</div>
            <div class="space-y-2">
              <div v-if="payment.payer_company" class="flex justify-between">
                <div class="text-neutral-600">Empresa</div>
                <div class="font-medium">{{ payment.payer_company.name }}</div>
              </div>

              <div v-if="payment.payer_user" class="flex justify-between">
                <div class="text-neutral-600">Colaborador</div>
                <div class="font-medium">{{ payment.payer_user.name || payment.payer_user.email }}</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Receipt Footer -->
        <div class="bg-neutral-50 p-6 border-t">
          <div class="text-center text-sm text-gray-500 space-y-2">
            <div>Este comprovante foi gerado automaticamente pelo sistema Squagi</div>
            <div>Comprovante gerado em {{ formatDateTime(new Date()) }}</div>
            <div class="font-mono text-xs">Pagamento #{{ payment.id }} | Hash: {{ generateReceiptHash() }}</div>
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
  const d = new Date(date)
  const dateStr = d.toLocaleDateString('pt-BR')
  const timeStr = d.toLocaleTimeString('pt-BR')
  return `${dateStr} | ${timeStr}`
}

function formatDateTimeStacked(date: any) {
  if (!date) return { date: '-', time: '-' }
  const d = new Date(date)
  return {
    date: d.toLocaleDateString('pt-BR'),
    time: d.toLocaleTimeString('pt-BR')
  }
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

function getBalanceAmount(invoice: any) {
  if (invoice.balance_amount !== undefined) return invoice.balance_amount
  return (invoice.total || 0) - (invoice.paid_amount || 0)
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