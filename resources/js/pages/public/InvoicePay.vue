<template>
  <div class="min-h-screen bg-neutral-950">

    <Head :title="`Fatura - ${invoice.id}`" />

    <!-- Header -->
    <header
      class="bg-neutral-900 border-b border-neutral-800 p-6 fixed top-0 left-0 right-0 z-50 transition-all duration-300"
      :class="{ 'py-3': !showLogo, 'py-6': showLogo }">
      <div class="max-w-4xl mx-auto space-y-3">
        <!-- Logo row -->
        <div v-show="showLogo" class="flex justify-start transition-all duration-300">
          <img src="/logo.webp" alt="SQUAGI" class="h-8 w-auto">
        </div>

        <!-- Status and Button row -->
        <div class="flex items-center justify-between">
          <span :class="getStatusClass(invoice.status_label || invoice.status)" class="px-2 py-1 rounded text-xs font-medium">
            {{ getStatusLabel(invoice.status_label || invoice.status) }}
          </span>
          <button v-if="!isPaid" @click.prevent="scrollToQrCode" :disabled="processing"
            class="px-4 py-2 text-white rounded transition-colors bg-green-600 hover:bg-green-700">
            {{ processing ? 'Carregando...' : 'Pagar' }}
          </button>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-4xl mx-auto p-6 pt-40 space-y-6">
      <!-- Invoice Header -->
      <div class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
        <div class="flex flex-col lg:flex-row lg:justify-between lg:items-start mb-6 space-y-6 lg:space-y-0">
          <div>
            <h2 class="text-2xl font-bold text-white mb-2">FAT-{{ invoice.id || 'DRAFT' }}</h2>
            <div class="text-blue-400 font-semibold text-lg">SQUAGI LTDA</div>

            <!-- Company Address -->
            <div class="mt-3 text-neutral-400 text-sm space-y-1">
              <div>Belo Horizonte, MG</div>
              <div>(31) 97306-2390</div>
              <div>CNPJ: 30.375.461/0001-00</div>
            </div>
          </div>

          <div class="text-left lg:text-right">
            <div class="text-neutral-400 text-sm mb-2">Faturar para</div>
            <div class="text-white font-semibold">{{ getClientName(invoice) }}</div>
            
            <div class="mt-4 space-y-1 text-sm">
              <div class="text-neutral-400">Data da Fatura: <span class="text-white">{{ formatDate(invoice.date) }}</span></div>
              <div class="text-neutral-400">Data de Vencimento: <span class="text-white">{{ formatDate(invoice.duedate) }}</span></div>
              <div class="text-neutral-400">Tipo: <span class="text-white inline-flex items-center gap-2">
                {{ getInvoiceType() }}
                <span class="relative group cursor-help">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-neutral-500 hover:text-neutral-300 transition-colors" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                  </svg>
                  <!-- Tooltip -->
                  <div class="invisible group-hover:visible absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-3 py-2 bg-neutral-700 text-neutral-100 text-xs rounded whitespace-nowrap shadow-lg z-50">
                    {{ getInvoiceTypeDescription() }}
                    <div class="absolute top-full left-1/2 transform -translate-x-1/2 border-4 border-transparent border-t-neutral-700"></div>
                  </div>
                </span>
              </span></div>
              <div v-if="invoice.user" class="text-neutral-400">Vendedor: <span class="text-white">{{ invoice.user.name }}</span></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Items Table -->
      <div class="bg-neutral-900 border border-neutral-800 rounded-lg overflow-hidden">
        <table class="w-full">
          <thead class="bg-neutral-800">
            <tr>
              <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">#</th>
              <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">Item</th>
              <th class="px-4 py-3 text-center text-neutral-300 text-sm font-medium">Qtd</th>
              <th class="px-4 py-3 text-center text-neutral-300 text-sm font-medium">Valor</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-neutral-800">
            <tr v-for="(item, index) in invoice.items" :key="item.id" class="hover:bg-neutral-800/50">
              <td class="px-4 py-3 text-neutral-400">{{ index + 1 }}</td>
              <td class="px-4 py-3">
                <div class="text-white font-medium">{{ item.name }}</div>
                <div v-if="item.description" class="text-neutral-400 text-sm mt-1">{{ item.description }}</div>
              </td>
              <td class="px-4 py-3 text-center text-white">{{ Math.floor(item.qty || item.unit || 1) }}</td>
              <td class="px-4 py-3 text-center text-white">{{ formatCurrency(item.value) }}</td>
            </tr>
          </tbody>
        </table>

        <!-- Totals -->
        <div class="bg-neutral-800 px-4 py-3">
          <div class="flex justify-end">
            <div class="text-right space-y-2 w-full sm:min-w-[200px] sm:w-auto">
              <div class="flex justify-between text-neutral-300">
                <span>Sub Total</span>
                <span>{{ formatCurrency(invoice.subtotal || calculateSubtotal()) }}</span>
              </div>
              <div v-if="invoice.total_tax && invoice.total_tax > 0" class="flex justify-between text-neutral-300">
                <span>Impostos</span>
                <span>{{ formatCurrency(invoice.total_tax) }}</span>
              </div>
              <div v-if="hasDiscount && invoice.discount > 0" class="flex justify-between text-neutral-300">
                <span>Desconto</span>
                <span>-{{ formatCurrency(invoice.discount) }}</span>
              </div>
              <div class="flex justify-between text-white font-bold text-lg border-t border-neutral-700 pt-2">
                <span>Total</span>
                <span>{{ formatCurrency(invoice.total) }}</span>
              </div>
              <div v-if="invoice.pending_amount && invoice.pending_amount < invoice.total"
                class="flex justify-between text-red-400 font-semibold">
                <span>Valor Devido</span>
                <span>{{ formatCurrency(invoice.pending_amount) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Client Note Section -->
      <div v-if="invoice.clientnote" class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
        <h3 class="text-lg font-semibold text-white mb-3">Nota</h3>
        <div class="text-neutral-300 whitespace-pre-wrap">{{ invoice.clientnote }}</div>
      </div>

      <!-- QR Code Section -->
      <!-- Loading state when generating transparent PIX -->
      <div v-if="loadingTransparentPix && isMercadopagoProvider" class="bg-neutral-900 border border-neutral-800 rounded-lg p-6 mb-6">
        <div class="flex items-center gap-3 justify-center">
          <svg class="animate-spin h-6 w-6 text-blue-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <span class="text-blue-400 font-semibold">Gerando QR Code PIX...</span>
        </div>
      </div>

      <!-- Error message if QR generation failed -->
      <div v-if="pixTransparentError && isMercadopagoProvider" class="bg-neutral-900 border border-neutral-800 rounded-lg p-6 mb-6">
        <div class="bg-red-900/20 border border-red-600/30 rounded-lg p-4 flex gap-4">
          <svg class="flex-shrink-0 w-6 h-6 text-red-400" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
          </svg>
          <div class="flex-1">
            <h4 class="text-red-400 font-semibold mb-1">Erro ao Gerar QR Code</h4>
            <p class="text-red-300 text-sm">{{ pixTransparentError }}</p>
            <p class="text-red-300 text-xs mt-2 opacity-75">Por favor, tente novamente mais tarde ou entre em contato com o suporte.</p>
          </div>
        </div>
      </div>

      <!-- QR Code for Asaas PIX (ONLY if NOT Mercado Pago) -->
      <div v-if="qrCodeImage && qrCodeImage.startsWith('data:') && !isMercadopagoProvider" data-asaas-qr data-qr-section class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
        <h3 class="text-white font-semibold text-lg mb-6">Pagar com PIX</h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- QR Code à Esquerda -->
          <div class="flex flex-col items-center space-y-4">
            <div class="bg-white p-4 rounded-lg">
              <img :src="qrCodeImage" alt="QR Code PIX" class="w-64 h-64 object-contain">
            </div>
            
            <!-- Input para Copiar Código PIX -->
            <div v-if="qrCode" class="w-full">
              <label class="text-neutral-400 text-xs mb-2 block">Código PIX</label>
              <div class="flex gap-2">
                <input 
                  ref="qrCodeInput"
                  type="text" 
                  :value="qrCode" 
                  readonly
                  class="flex-1 px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-xs font-mono"
                >
                <button 
                  @click="copyQrCode"
                  class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded transition-colors font-medium"
                  :class="{ 'bg-green-600 hover:bg-green-700': copiedQr }"
                >
                  {{ copiedQr ? '✓ Copiado' : 'Copiar' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Instruções à Direita -->
          <div class="flex flex-col justify-between">
            <div class="space-y-4">
              <div class="bg-neutral-800 rounded-lg p-4">
                <h4 class="text-white font-semibold mb-3">Como pagar:</h4>
                <ol class="space-y-3 text-neutral-300 text-sm">
                  <li class="flex gap-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-bold">1</span>
                    <span>Abra seu aplicativo de banco ou wallet</span>
                  </li>
                  <li class="flex gap-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-bold">2</span>
                    <span>Selecione a opção de pagar com PIX QR Code</span>
                  </li>
                  <li class="flex gap-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-bold">3</span>
                    <span>Aponte a câmera para o QR Code ou copie e cole o código</span>
                  </li>
                  <li class="flex gap-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-bold">4</span>
                    <span>Confirme os dados e complete o pagamento</span>
                  </li>
                </ol>
              </div>
            </div>

            <!-- Footer com informações -->
            <div class="space-y-3">
              <div class="bg-blue-900/20 border border-blue-600/30 rounded-lg p-3">
                <p class="text-blue-300 text-xs">
                  <span class="font-semibold">Dica:</span> Você também pode copiar o código PIX acima e colar na sua operadora bancária
                </p>
              </div>
              <p class="text-neutral-500 text-xs text-center">
                Conversão de moeda pode aplicar. O pagamento será confirmado automaticamente.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- QR Code for Transparent PIX (generated dynamically) -->
      <div v-if="isMercadopagoProvider" data-pix-transparent-qr data-qr-section class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
        <h3 class="text-white font-semibold text-lg mb-6">Pagar com PIX</h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- QR Code à Esquerda -->
          <div class="flex flex-col items-center space-y-4">
            <div class="bg-white p-4 rounded-lg">
              <img :src="pixTransparentQrImage" alt="QR Code PIX" class="w-64 h-64 object-contain">
            </div>
            
            <!-- Input para Copiar Código PIX -->
            <div class="w-full">
              <label class="text-neutral-400 text-xs mb-2 block">Código PIX</label>
              <div class="flex gap-2">
                <input 
                  ref="qrCodeInput"
                  type="text" 
                  :value="pixTransparentQr || 'Carregando código...'" 
                  readonly
                  class="flex-1 px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-xs font-mono"
                >
                <button 
                  @click="copyQrCode"
                  :disabled="!pixTransparentQr"
                  class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded transition-colors font-medium disabled:opacity-50 disabled:cursor-not-allowed"
                  :class="{ 'bg-green-600 hover:bg-green-700': copiedQr }"
                >
                  {{ copiedQr ? '✓ Copiado' : 'Copiar' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Instruções à Direita -->
          <div class="flex flex-col justify-between">
            <div class="space-y-4">
              <div class="bg-neutral-800 rounded-lg p-4">
                <h4 class="text-white font-semibold mb-3">Como pagar:</h4>
                <ol class="space-y-3 text-neutral-300 text-sm">
                  <li class="flex gap-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-bold">1</span>
                    <span>Abra seu aplicativo de banco ou wallet</span>
                  </li>
                  <li class="flex gap-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-bold">2</span>
                    <span>Selecione a opção de pagar com PIX QR Code</span>
                  </li>
                  <li class="flex gap-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-bold">3</span>
                    <span>Aponte a câmera para o QR Code ou copie e cole o código</span>
                  </li>
                  <li class="flex gap-3">
                    <span class="flex-shrink-0 w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-bold">4</span>
                    <span>Confirme os dados e complete o pagamento</span>
                  </li>
                </ol>
              </div>
            </div>

            <!-- Footer com informações -->
            <div class="space-y-3">
              <div class="bg-blue-900/20 border border-blue-600/30 rounded-lg p-3">
                <p class="text-blue-300 text-xs">
                  <span class="font-semibold">Dica:</span> Você também pode copiar o código PIX acima e colar na sua operadora bancária
                </p>
              </div>
              <p class="text-neutral-500 text-xs text-center">
                Conversão de moeda pode aplicar. O pagamento será confirmado automaticamente.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Payments History Section -->
      <div v-if="invoice.payments && invoice.payments.length > 0"
        class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
        <h3 class="text-white font-semibold text-lg mb-4">Pagamentos Registrados</h3>
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-800">
              <tr>
                <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">Pagamento #</th>
                <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">Modo de Pagamento</th>
                <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">Data</th>
                <th class="px-4 py-3 text-right text-neutral-300 text-sm font-medium">Valor</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-800">
              <tr v-for="payment in invoice.payments" :key="payment.id" class="hover:bg-neutral-800/50">
                <td class="px-4 py-3 text-white">{{ payment.id }}</td>
                <td class="px-4 py-3">
                  <div class="flex items-center space-x-2">
                    <button @click="viewReceipt(payment)"
                      class="w-6 h-6 bg-blue-600 hover:bg-blue-700 rounded flex items-center justify-center transition-colors cursor-pointer"
                      title="Ver comprovante">
                      <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                          d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z"
                          clip-rule="evenodd" />
                      </svg>
                    </button>
                    <span class="text-white">{{ getPaymentMethod(payment.payment_method) }}</span>
                  </div>
                </td>
                <td class="px-4 py-3 text-neutral-300">{{ formatDate(payment.created_at || payment.date) }}</td>
                <td class="px-4 py-3 text-right text-green-400 font-semibold">{{ formatCurrency(Number(payment.value) ||
                  0) }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Payment Summary -->
        <div class="mt-4 pt-4 border-t border-neutral-800">
          <div class="flex justify-between items-center text-sm">
            <span class="text-neutral-400">{{ invoice.payments.length }} Pagamento{{ invoice.payments.length !== 1 ? 's'
              : '' }}:</span>
            <span class="text-green-400 font-semibold">{{ formatCurrency(totalPaid) }}</span>
          </div>
          <div class="flex justify-between items-center text-sm mt-2">
            <span class="text-neutral-400">Valor Total da Fatura:</span>
            <span class="text-white font-semibold">{{ formatCurrency(invoice.total) }}</span>
          </div>
          <div class="flex justify-between items-center text-sm mt-2">
            <span class="text-neutral-400">Saldo Restante:</span>
            <span :class="pendingAmount > 0 ? 'text-red-400' : 'text-green-400'" class="font-semibold">
              {{ formatCurrency(pendingAmount) }}
            </span>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const props = defineProps(['invoice', 'qrCode', 'qrCodeImage', 'qrCodeError'])

const processing = ref(false)
const showLogo = ref(true)
const copiedQr = ref(false)
const qrCodeInput = ref<HTMLInputElement | null>(null)

// PIX Transparente state
const pixTransparentQr = ref<string | null>(null)
const pixTransparentQrImage = ref<string | null>(null)
const pixTransparentError = ref<string | null>(null)
const loadingTransparentPix = ref(false)

// Polling state
const pollingInterval = ref<ReturnType<typeof setInterval> | null>(null)
const isPolling = ref(false)

// Watch pixTransparentQrImage for debug
watch(pixTransparentQrImage, (newVal) => {
  console.log('pixTransparentQrImage updated:', {
    hasValue: !!newVal,
    length: newVal?.length ?? 0,
    preview: newVal?.substring(0, 50) ?? 'null',
    timestamp: new Date().toISOString(),
  })
})

// Extrair valores dos props de forma reativa
const invoice = computed(() => props.invoice)
const qrCode = computed(() => props.qrCode)
const qrCodeImage = computed(() => props.qrCodeImage)
const qrCodeError = computed(() => props.qrCodeError)

// Check if current payment method is Mercado Pago (with transparent PIX)
// Check if invoice has mercadopago record directly - don't depend on qrCodeImage
// which may not be loaded yet on first page render
const isMercadopagoProvider = computed(() => {
  // Primary check: Does invoice have mercadopago relationship?
  const mercadopagoData = invoice.value?.mercadopago?.[0]
  if (mercadopagoData && (mercadopagoData.payment_id || mercadopagoData.order_id)) {
    return true
  }
  
  // Fallback: Check if qrCodeImage is from Mercado Pago
  // (in case mercadopago relationship is not loaded yet)
  if (qrCodeImage.value && qrCodeImage.value.startsWith('data:')) {
    // This could be from either provider, so we only return true
    // if we have other evidence it's Mercado Pago
    return !!pixTransparentQrImage.value
  }
  
  return false
})

// Computed properties para regras condicionais
const hasDiscount = computed(() => {
  return invoice.value?.discount && invoice.value.discount > 0
})

const isPaid = computed(() => {
  const status = invoice.value?.status?.toLowerCase() || ''
  return status === 'pago' || status === 'paid'
})

const isPartiallyPaid = computed(() => {
  if (!invoice.value?.payments || !Array.isArray(invoice.value.payments) || invoice.value.payments.length === 0) {
    return false
  }
  const paid = totalPaid.value
  return paid > 0 && paid < invoice.value.total
})

const totalPaid = computed(() => {
  if (!invoice.value?.payments || !Array.isArray(invoice.value.payments)) return 0

  return invoice.value.payments.reduce((sum: number, payment: any) => {
    // Garantir que o valor seja um número válido
    const paymentValue = Number(payment.value) || 0
    return sum + paymentValue
  }, 0)
})

const pendingAmount = computed(() => {
  const total = invoice.value?.total || 0
  const paid = totalPaid.value
  return Math.max(0, total - paid)
})

// Função para controlar a visibilidade da logo no scroll
function handleScroll() {
  showLogo.value = window.scrollY <= 50
}

// Lifecycle hooks
onMounted(() => {
  window.addEventListener('scroll', handleScroll)
  // Debug: Check QR Code data
  console.log('InvoicePay mounted:', {
    qrCode: qrCode.value,
    qrCodeImage: qrCodeImage.value ? '(base64 image)' : null,
    qrCodeError: qrCodeError.value,
    invoice: invoice.value?.id,
    invoiceTotal: invoice.value?.total,
    isMercadopagoProvider: isMercadopagoProvider.value,
    isPaid: isPaid.value,
  })

  // Gerar PIX Transparente automaticamente para Mercado Pago se não já está pago
  if (isMercadopagoProvider.value && !isPaid.value) {
    console.warn('🔵 Auto-generating Transparent PIX on mount')
    // Pequeno delay para garantir que o DOM está pronto
    setTimeout(() => {
      generateTransparentPix()
    }, 500)
  }

  // 🔄 Start polling for payment status updates
  if (!isPaid.value && invoice.value?.hash) {
    console.log('🔄 Starting payment status polling...')
    isPolling.value = true
    
    // Check immediately on mount
    checkPaymentStatus()
    
    // Then check every 10 seconds
    pollingInterval.value = setInterval(() => {
      checkPaymentStatus()
    }, 10000)
  }
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
  
  // 🛑 Stop polling
  if (pollingInterval.value) {
    clearInterval(pollingInterval.value)
    console.log('🛑 Payment polling stopped')
  }
})

// Helper functions
function formatCurrency(value: number | string | null | undefined): string {
  // Converter para número de forma segura
  let num: number

  if (value === null || value === undefined) {
    num = 0
  } else if (typeof value === 'string') {
    // Remover caracteres não numéricos exceto ponto e vírgula
    const cleanValue = value.replace(/[^\d.,-]/g, '').replace(',', '.')
    num = parseFloat(cleanValue)
  } else {
    num = Number(value)
  }

  // Verificar se é um número válido
  if (isNaN(num)) {
    console.warn('Valor inválido para formatação:', value)
    num = 0
  }

  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  }).format(num)
}

function formatDate(date: string | Date): string {
  if (!date) return '—'
  const d = typeof date === 'string' ? new Date(date) : date
  return d.toLocaleDateString('pt-BR')
}

// Get client name: prefer company if exists, otherwise use lead name
function getClientName(invoice: any): string {
  // Se existe empresa vinculada, mostrar nome da empresa
  if (invoice.company?.name) {
    return invoice.company.name
  }
  // Caso contrário, mostrar nome do lead
  if (invoice.lead?.first_name) {
    const firstName = invoice.lead.first_name || ''
    const lastName = invoice.lead.last_name || ''
    return `${firstName} ${lastName}`.trim() || 'SQUAGI'
  }
  return 'SQUAGI'
}

function getEstimateType(estimate: any): string {
  if (!estimate) return ''
  
  const type = estimate.type || ''
  
  if (estimate.is_recurring && estimate.recurrence_period && estimate.recurrence_period !== 'none') {
    const period = estimate.recurrence_period
    const cycles = estimate.total_cycles || '∞'
    return `${type} (${cycles}x)`
  }
  
  return type || 'Avulso'
}

function getInvoiceType(): string {
  // Try to get type from linked estimate first
  if (invoice.value?.estimate) {
    return getEstimateType(invoice.value.estimate)
  }
  
  // Fall back to invoice type directly
  const type = invoice.value?.type || 'Avulso'
  
  // Add cycles info for Parcelamento
  if (type === 'Parcelamento') {
    // Get total_cycles from current invoice or parent invoice
    const cycles = invoice.value?.total_cycles || invoice.value?.parentInvoice?.total_cycles
    const cycleNumber = invoice.value?.cycle_number || 1
    if (cycles) {
      return `${type} ${cycleNumber}/${cycles}`
    }
  }
  
  return type
}

function getInvoiceTypeDescription(): string {
  // Try to get description from linked estimate first
  if (invoice.value?.estimate) {
    return getEstimateTypeDescription(invoice.value.estimate)
  }
  
  // Fall back to invoice type directly with dynamic period
  const typeValue = invoice.value?.type ? String(invoice.value.type).trim() : 'Avulso'
  
  // Helper function to translate recurrence_period
  const getPeriodLabel = (period: string): string => {
    if (!period) return 'mensalmente'
    const p = String(period).toLowerCase().trim()
    
    // Mapeamento de todos os períodos disponíveis no sistema
    const periodMap: Record<string, string> = {
      // Inglês
      'daily': 'diariamente',
      'weekly': 'semanalmente',
      'biweekly': 'quinzenalmente',
      'monthly': 'mensalmente',
      'bimonthly': 'bimestralmente',
      'quarterly': 'trimestralmente',
      'semiannual': 'semestralmente',
      'yearly': 'anualmente',
      'annual': 'anualmente',
      // Português
      'diário': 'diariamente',
      'semanal': 'semanalmente',
      'quinzenal': 'quinzenalmente',
      'mensal': 'mensalmente',
      'bimestral': 'bimestralmente',
      'trimestral': 'trimestralmente',
      'semestral': 'semestralmente',
      'anual': 'anualmente',
    }
    
    return periodMap[p] || 'mensalmente'
  }
  
  if (typeValue === 'Avulso') {
    return 'Pagamento único'
  }
  
  if (typeValue === '50/50') {
    return '50% para iniciar o serviço e 50% para entregar o serviço'
  }
  
  if (typeValue === 'Assinatura') {
    const period = invoice.value?.recurrence_period || 'mensal'
    const periodLabel = getPeriodLabel(period)
    return `Valor que será cobrado ${periodLabel}`
  }
  
  if (typeValue === 'Parcelamento') {
    const cycles = invoice.value?.total_cycles || 'x'
    const period = invoice.value?.recurrence_period || 'mensal'
    const periodLabel = getPeriodLabel(period)
    return `Valor que será cobrado parcelado de ${cycles} parcelas ${periodLabel}`
  }
  
  return 'Tipo de fatura'
}

function getEstimateTypeDescription(estimate: any): string {
  const typeValue = estimate.type ? String(estimate.type).trim() : ''
  
  // Helper function to translate recurrence_period
  const getPeriodLabel = (period: string): string => {
    if (!period) return 'mensalmente'
    const p = String(period).toLowerCase().trim()
    
    // Mapeamento de todos os períodos disponíveis no sistema
    const periodMap: Record<string, string> = {
      // Inglês
      'daily': 'diariamente',
      'weekly': 'semanalmente',
      'biweekly': 'quinzenalmente',
      'monthly': 'mensalmente',
      'bimonthly': 'bimestralmente',
      'quarterly': 'trimestralmente',
      'semiannual': 'semestralmente',
      'yearly': 'anualmente',
      'annual': 'anualmente',
      // Português
      'diário': 'diariamente',
      'semanal': 'semanalmente',
      'quinzenal': 'quinzenalmente',
      'mensal': 'mensalmente',
      'bimestral': 'bimestralmente',
      'trimestral': 'trimestralmente',
      'semestral': 'semestralmente',
      'anual': 'anualmente',
    }
    
    return periodMap[p] || 'mensalmente'
  }
  
  if (typeValue === 'Avulso') {
    return 'Pagamento único'
  }
  
  if (typeValue === '50/50') {
    return '50% para iniciar o serviço e 50% para entregar o serviço'
  }
  
  if (typeValue === 'Assinatura') {
    const period = estimate.recurrence_period || 'mensal'
    const periodLabel = getPeriodLabel(period)
    return `Valor que será cobrado ${periodLabel}`
  }
  
  if (typeValue === 'Parcelamento') {
    const cycles = estimate.total_cycles || 'x'
    const period = estimate.recurrence_period || 'mensal'
    const periodLabel = getPeriodLabel(period)
    return `Valor que será cobrado parcelado de ${cycles} parcelas ${periodLabel}`
  }
  
  return 'Tipo de orçamento'
}

function calculateSubtotal(): number {
  if (!invoice.value?.items || !Array.isArray(invoice.value.items)) return 0
  return invoice.value.items.reduce((sum: number, item: any) => {
    const qty = item.qty || item.unit || 1
    const value = item.value || 0
    return sum + (qty * value)
  }, 0)
}

function getPaymentMethod(method: string): string {
  const methods: Record<string, string> = {
    'pix': 'PIX',
    'boleto': 'Boleto',
    'credit_card': 'Cartão de Crédito',
    'debit_card': 'Cartão de Débito',
    'bank_transfer': 'Transferência Bancária',
    'cash': 'Dinheiro'
  }
  return methods[method] || method || 'PIX'
}

function viewReceipt(payment: any): void {
  // Navegar para a página do comprovante do pagamento
  window.open(`/receipts/${payment.id}`, '_blank')
}

function getStatusClass(status: string): string {
  // Verifica se é parcialmente pago primeiro
  if (isPartiallyPaid.value && !isPaid.value) {
    return 'bg-blue-600/20 text-blue-400 border border-blue-600/30'
  }

  const statusLower = status?.toLowerCase() || 'pendente'
  const statusMap: Record<string, string> = {
    'pendente': 'bg-yellow-600/20 text-yellow-400 border border-yellow-600/30',
    'pending': 'bg-yellow-600/20 text-yellow-400 border border-yellow-600/30',
    'pago': 'bg-green-600/20 text-green-400 border border-green-600/30',
    'paid': 'bg-green-600/20 text-green-400 border border-green-600/30',
    'cancelado': 'bg-red-600/20 text-red-400 border border-red-600/30',
    'canceled': 'bg-red-600/20 text-red-400 border border-red-600/30',
    'partial': 'bg-blue-600/20 text-blue-400 border border-blue-600/30',
    'parcial': 'bg-blue-600/20 text-blue-400 border border-blue-600/30'
  }
  return statusMap[statusLower] || statusMap['pendente']
}

function getStatusLabel(status: string): string {
  // Verifica se é parcialmente pago primeiro
  if (isPartiallyPaid.value && !isPaid.value) {
    return 'Parcialmente Pago'
  }

  const statusLower = status?.toLowerCase() || 'pendente'
  const statusMap: Record<string, string> = {
    'pendente': 'Pendente',
    'pending': 'Pendente',
    'pago': 'Pago',
    'paid': 'Pago',
    'cancelado': 'Cancelado',
    'canceled': 'Cancelado',
    'partial': 'Parcial',
    'parcial': 'Parcial'
  }
  return statusMap[statusLower] || 'Pendente'
}

// Legacy format function for compatibility
function format(v: number) {
  if (v === null || v === undefined) return '0,00'
  return Number(v).toFixed(2).replace('.', ',')
}

async function scrollToQrCode() {
  // Rolar até a seção de QR Code. Se for Mercado Pago e o PIX transparente ainda
  // não existir, tentamos gerá-lo antes de rolar.
  if (isMercadopagoProvider.value && !isPaid.value && !pixTransparentQrImage.value) {
    try {
      await generateTransparentPix()
    } catch (e) {
      // Ignorar erros de geração ao rolar
      console.warn('Erro ao gerar PIX transparente antes do scroll:', e)
    }
  }

  const qrSection = document.querySelector('[data-qr-section]') || document.querySelector('[data-asaas-qr]') || document.querySelector('[data-pix-transparent-qr]')
  if (qrSection) {
    qrSection.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }
}

function copyQrCode() {
  if (qrCodeInput.value) {
    qrCodeInput.value.select()
    document.execCommand('copy')
    copiedQr.value = true
    toast.success('Código PIX copiado!')
    setTimeout(() => {
      copiedQr.value = false
    }, 2000)
  }
}

// 🔄 Check payment status via API polling
async function checkPaymentStatus() {
  if (!invoice.value?.hash || !isPolling.value) {
    return
  }

  try {
    const response = await fetch(`/api/invoices/${invoice.value.hash}/status`, {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
      },
    })

    if (!response.ok) {
      console.warn('⚠️ Status check failed:', response.status)
      return
    }

    const data = await response.json()

    if (!data.success) {
      console.warn('⚠️ Status check failed:', data)
      return
    }

    console.log('✓ Payment status check:', {
      status: data.status,
      is_paid: data.is_paid,
      paid_amount: data.paid_amount,
      balance_amount: data.balance_amount,
    })

    // ✅ Payment received! Reload page to show updated invoice
    if (data.is_paid && !isPaid.value) {
      console.log('🎉 Payment detected! Reloading page...')
      
      // Show success toast
      toast.success('Pagamento recebido!', {
        timeout: 3000,
      })

      // Stop polling
      if (pollingInterval.value) {
        clearInterval(pollingInterval.value)
      }
      isPolling.value = false

      // Reload page after a short delay
      setTimeout(() => {
        window.location.reload()
      }, 2000)
    }
  } catch (error) {
    console.error('❌ Error checking payment status:', error)
    // Don't stop polling on error, just log it
  }
}

// Generate transparent PIX from Mercado Pago Orders API
async function generateTransparentPix() {
  console.warn('🔵 generateTransparentPix called - START')
  
  if (!invoice.value?.hash) {
    pixTransparentError.value = 'Hash da fatura não encontrado'
    console.warn('❌ invoice.value.hash not found')
    return
  }

  console.warn('✅ invoice hash:', invoice.value.hash)
  loadingTransparentPix.value = true
  pixTransparentError.value = null
  pixTransparentQr.value = null
  pixTransparentQrImage.value = null

  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    console.warn('✅ CSRF token extracted:', token.substring(0, 20) + '...')
    
    const url = `/invoices/${invoice.value.hash}/mercadopago/pix-transparent`
    console.warn('✅ POST URL:', url)
    
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token,
      },
    })

    console.warn('✅ Response received, status:', response.status)

    if (!response.ok) {
      const errorData = await response.json()
      console.error('❌ Response NOT OK:', errorData)
      throw new Error(errorData.error || `HTTP ${response.status}: ${response.statusText}`)
    }

    const data = await response.json()

    console.warn('🔍 Full API Response:', data)

    if (!data.success) {
      console.error('❌ data.success is false:', data)
      throw new Error(data.error || 'Falha ao gerar QR Code')
    }

    console.warn('✅ API returned success')

    // Store QR code image (base64)
    if (data.qr_code_base64) {
      const imageData = 'data:image/png;base64,' + data.qr_code_base64
      console.warn('✅ qr_code_base64 found, length:', data.qr_code_base64.length)
      console.warn('✅ Setting pixTransparentQrImage, data URI length:', imageData.length)
      pixTransparentQrImage.value = imageData
      console.warn('✅ pixTransparentQrImage.value set, current value exists:', !!pixTransparentQrImage.value)
    } else {
      console.error('❌ No qr_code_base64 in response:', Object.keys(data))
    }

    // Store copy-paste code
    if (data.copy_paste_code) {
      pixTransparentQr.value = data.copy_paste_code
      console.warn('✅ copy_paste_code set:', data.copy_paste_code)
    } else {
      console.warn('⚠️ No copy_paste_code in response')
    }

    // Scroll to show the result
    setTimeout(() => {
      const qrSection = document.querySelector('[data-pix-transparent-qr]') as HTMLElement
      console.warn('🔍 Looking for [data-pix-transparent-qr], found:', !!qrSection)
      if (qrSection) {
        console.warn('✅ Scrolling to QR section')
        qrSection.scrollIntoView({ behavior: 'smooth', block: 'center' })
      } else {
        console.error('❌ QR section not found in DOM')
      }
    }, 300)
  } catch (error) {
    const message = error instanceof Error ? error.message : 'Erro desconhecido'
    pixTransparentError.value = `Erro ao gerar PIX Transparente: ${message}`

    console.error('❌ Exception in generateTransparentPix:', {
      error: message,
      invoice_id: invoice.value?.id,
    })
  } finally {
    loadingTransparentPix.value = false
    console.warn('🔴 generateTransparentPix - END')
  }
}
</script>

<style>
/* Custom Scrollbar */
::-webkit-scrollbar {
  width: 12px;
}

::-webkit-scrollbar-track {
  background: #171717;
  /* neutral-900 */
}

::-webkit-scrollbar-thumb {
  background: #404040;
  /* neutral-700 */
  border-radius: 6px;
}

::-webkit-scrollbar-thumb:hover {
  background: #525252;
  /* neutral-600 */
}

/* Firefox */
html {
  scrollbar-width: auto;
  scrollbar-color: #404040 #171717;
}
</style>
