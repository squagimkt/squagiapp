<template>
  <div class="min-h-screen bg-neutral-950">
    <Head :title="`Orçamento - ${estimate.id}`" />
    
    <!-- Popup Modal para aceitar orçamento com dados -->
    <div v-if="showAcceptPopup" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
      <div class="bg-neutral-900 rounded-lg max-w-md w-full border border-neutral-800 shadow-xl">
        <div class="p-6 border-b border-neutral-800">
          <h3 class="text-xl font-bold text-white">Aceitar Orçamento</h3>
          <p class="text-neutral-400 text-sm mt-1">Preencha seus dados para continuar</p>
        </div>

        <form @submit.prevent="submitAcceptance" class="p-6 space-y-4">
          <!-- User Name -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Nome Completo *</label>
            <input
              v-model="formData.user_name"
              type="text"
              required
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="Seu nome"
            />
          </div>

          <!-- User Email -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Email *</label>
            <input
              v-model="formData.user_email"
              type="email"
              required
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="seu@email.com"
            />
          </div>

          <!-- User Phone -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Telefone</label>
            <input
              v-model="formData.user_phone"
              type="tel"
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="(11) 99999-9999"
            />
          </div>

          <!-- Company Name -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Razão Social *</label>
            <input
              v-model="formData.company_name"
              type="text"
              required
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="Sua Empresa Ltda"
            />
          </div>

          <!-- Company Document -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">CNPJ / CPF *</label>
            <input
              v-model="formData.company_document"
              type="text"
              required
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="00.000.000/0000-00"
            />
          </div>

          <!-- Company Email -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Email da Empresa</label>
            <input
              v-model="formData.company_email"
              type="email"
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="empresa@email.com"
            />
          </div>

          <!-- Company Phone -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Telefone da Empresa</label>
            <input
              v-model="formData.company_phone"
              type="tel"
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="(31) 3000-0000"
            />
          </div>

          <!-- Company Address -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Endereço</label>
            <input
              v-model="formData.company_address"
              type="text"
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="Rua, nº, complemento"
            />
          </div>

          <!-- Company City -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Cidade</label>
            <input
              v-model="formData.company_city"
              type="text"
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="Belo Horizonte"
            />
          </div>

          <!-- Company State -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Estado</label>
            <input
              v-model="formData.company_state"
              type="text"
              maxlength="2"
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
              placeholder="MG"
            />
          </div>

          <!-- Error Message -->
          <div v-if="errorMessage" class="bg-red-900/20 border border-red-600/30 rounded p-3">
            <p class="text-red-400 text-sm">{{ errorMessage }}</p>
          </div>

          <!-- Buttons -->
          <div class="flex gap-3 pt-4">
            <button
              type="button"
              @click="showAcceptPopup = false"
              :disabled="submitting"
              class="flex-1 px-4 py-2 bg-neutral-800 hover:bg-neutral-700 text-white rounded transition-colors disabled:opacity-50"
            >
              Cancelar
            </button>
            <button
              type="submit"
              :disabled="submitting"
              class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded transition-colors disabled:opacity-50"
            >
              {{ submitting ? 'Processando...' : 'Aceitar' }}
            </button>
          </div>
        </form>
      </div>
    </div>
    
    <!-- Header -->
    <header class="bg-neutral-900 border-b border-neutral-800 p-6 fixed top-0 left-0 right-0 z-50 transition-all duration-300" :class="{ 'py-3': !showLogo, 'py-6': showLogo }">
      <div class="max-w-4xl mx-auto space-y-3">
        <!-- Logo row -->
        <div v-show="showLogo" class="flex justify-start transition-all duration-300">
          <img src="/logo.webp" alt="SQUAGI" class="h-8 w-auto">
        </div>
        
        <!-- Status and Button row -->
        <div class="flex items-center justify-between">
          <span :class="getStatusClass(estimate.status)" class="px-2 py-1 rounded text-xs font-medium">
            {{ getStatusLabel(estimate.status) }}
          </span>

          <!-- Button behavior:
               - Show 'Fatura' only if invoice exists (use invoice hash)
               - Otherwise show 'Aceitar' so client can accept (server will create invoice)
          -->
          <template v-if="estimate.invoice_id">
            <button @click.prevent="goToInvoice" class="px-4 py-2 text-white rounded transition-colors bg-green-600 hover:bg-green-700">
              Fatura
            </button>
          </template>
          <template v-else>
            <button @click.prevent="accept" :disabled="processing" class="px-4 py-2 text-white rounded transition-colors bg-green-600 hover:bg-green-700">
              {{ processing ? 'Processando...' : 'Aceitar' }}
            </button>
          </template>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-4xl mx-auto p-6 pt-40 space-y-6">
      <!-- Estimate Header -->
      <div class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
        <div class="flex flex-col lg:flex-row lg:justify-between lg:items-start mb-6 space-y-6 lg:space-y-0">
          <div>
            <h2 class="text-2xl font-bold text-white mb-2">ORC-{{ estimate.id || 'DRAFT' }}</h2>
            <div class="text-blue-400 font-semibold text-lg">SQUAGI LTDA</div>
            
            <!-- Company Address -->
            <div class="mt-3 text-neutral-400 text-sm space-y-1">
              <div>Belo Horizonte, MG</div>
              <div>(31) 97306-2390</div>
              <div>CNPJ: 30.375.461/0001-00</div>
            </div>
          </div>
          
          <div class="text-left lg:text-right">
            <div class="text-neutral-400 text-sm mb-2">Orçar para</div>
            <div class="text-white font-semibold">{{ estimate.company?.name || 'SQUAGI' }}</div>
            
            <div class="mt-4 space-y-1 text-sm">
              <div class="text-neutral-400">Data do Orçamento: <span class="text-white">{{ formatDate(estimate.date) }}</span></div>
              <div class="text-neutral-400">Data de Validade: <span class="text-white">{{ formatDate(estimate.duedate) }}</span></div>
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
            <tr v-for="(item, index) in (estimate.estimateItems || estimate.estimate_items || estimate.items || [])" :key="index" class="hover:bg-neutral-800/50">
              <td class="px-4 py-3 text-neutral-400">{{ index + 1 }}</td>
              <td class="px-4 py-3">
                <div class="text-white font-medium">{{ item.name || item.description }}</div>
                <div v-if="item.description" class="text-neutral-400 text-sm mt-1">{{ item.description }}</div>
              </td>
              <td class="px-4 py-3 text-center text-white">{{ Math.floor(item.qty || item.unit || 1) }}</td>
              <td class="px-4 py-3 text-center text-white">{{ formatCurrency(item.value || item.unit_value) }}</td>
            </tr>
          </tbody>
        </table>
        
        <!-- Totals -->
        <div class="bg-neutral-800 px-4 py-3">
          <div class="flex justify-end">
            <div class="text-right space-y-2 w-full sm:min-w-[200px] sm:w-auto">
              <div class="flex justify-between text-neutral-300">
                <span>Sub Total</span>
                <span>{{ formatCurrency(estimate.subtotal || calculateSubtotal()) }}</span>
              </div>
              <div v-if="estimate.total_tax && estimate.total_tax > 0" class="flex justify-between text-neutral-300">
                <span>Impostos</span>
                <span>{{ formatCurrency(estimate.total_tax) }}</span>
              </div>
              <div v-if="hasDiscount && estimate.discount > 0" class="flex justify-between text-neutral-300">
                <span>Desconto</span>
                <span>-{{ formatCurrency(estimate.discount) }}</span>
              </div>
              <div class="flex justify-between text-white font-bold text-lg border-t border-neutral-700 pt-2">
                <span>Total</span>
                <span>{{ formatCurrency(estimate.total) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>


      <!-- Comprador removido conforme solicitado -->

      <!-- Accept Section -->
      <div v-if="!estimate.invoice_id" class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
        <div class="flex justify-between items-center">
          <div class="text-2xl font-bold text-white">
            Total: {{ formatCurrency(estimate.total) }}
          </div>
          <button 
            @click.prevent="accept" 
            :disabled="processing || estimate.invoice_id" 
            class="px-6 py-3 text-white font-semibold rounded transition-colors"
            :class="estimate.invoice_id ? 'bg-gray-600 cursor-not-allowed' : 'bg-green-600 hover:bg-green-700 disabled:bg-green-800'"
          >
            {{ processing ? 'Processando...' : 'Aceitar' }}
          </button>
        </div>
      </div>

    </main>
  </div>
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const props = defineProps(['estimate'])
const estimate = props.estimate

const processing = ref(false)
const showLogo = ref(true)
const showAcceptPopup = ref(false)
const submitting = ref(false)
const errorMessage = ref('')

const formData = ref({
  user_name: estimate.lead?.first_name ? `${estimate.lead.first_name} ${estimate.lead.last_name || ''}`.trim() : '',
  user_email: estimate.lead?.email || '',
  user_phone: estimate.lead?.whatsapp || '',
  company_name: estimate.company?.name || '',
  company_document: '',
  company_email: estimate.company?.email || '',
  company_phone: estimate.company?.phone || '',
  company_address: estimate.company?.address || '',
  company_city: estimate.company?.city || '',
  company_state: estimate.company?.state || '',
})

// Navega para a fatura correspondente
async function goToInvoice() {
  try {
    
    // Use o hash da fatura (invoice.hash) preferencialmente
    const invoiceHash = (estimate.invoice && estimate.invoice.hash) || estimate.invoice_hash || null
    if (invoiceHash) {
      window.location.href = `/invoices/${invoiceHash}`
      return
    }

    // Se não tiver hash mas tiver invoice_id, tenta obter o hash pela API
    const invoiceId = estimate.invoice_id || null
      if (invoiceId) {
      
      try {
        const res = await fetch(`/api/invoices/${invoiceId}/hash`)
        const json = await res.json().catch(() => null)
        
        if (res.ok && json && json.invoice_hash) {
          window.location.href = `/invoices/${json.invoice_hash}`
          return
        }
      } catch (e) {
        
      }

      // Se a API falhar ou não retornar hash, avisar o usuário
      toast.error('Fatura não disponível publicamente. Atualize a página ou contate o suporte.')
      return
    }

    // Se não houver hash e nem invoice_id, informar o usuário
    toast.error('Fatura não disponível. Por favor aceite o orçamento para gerar a fatura.')
  } catch (e) {
    toast.error('Erro ao acessar a fatura.')
  }
}

// Computed properties para regras condicionais
const hasDiscount = computed(() => {
  return estimate.discount && estimate.discount > 0
})

function isAccepted() {
  const s = String(estimate.status || '').trim().toLowerCase()
  return s === 'aceito' || s === 'accepted'
}

function getStatusClass(status: string): string {
  const statusLower = String(status || '').trim().toLowerCase() || 'pending'
  const statusMap: Record<string, string> = {
    // English
    'pending': 'bg-yellow-600/20 text-yellow-400 border border-yellow-600/30',
    'accepted': 'bg-green-600/20 text-green-400 border border-green-600/30',
    'rejected': 'bg-red-600/20 text-red-400 border border-red-600/30',
    'expired': 'bg-gray-600/20 text-gray-300 border border-gray-600/30',
    // Portuguese variants
    'pendente': 'bg-yellow-600/20 text-yellow-400 border border-yellow-600/30',
    'aceito': 'bg-green-600/20 text-green-400 border border-green-600/30',
    'recusado': 'bg-red-600/20 text-red-400 border border-red-600/30',
    'expirado': 'bg-gray-600/20 text-gray-300 border border-gray-600/30'
  }
  return statusMap[statusLower] || statusMap['pending']
}

function getStatusLabel(status: string): string {
  const statusLower = String(status || '').trim().toLowerCase() || 'pending'
  const statusMap: Record<string, string> = {
    'pending': 'Pendente',
    'accepted': 'Aceito',
    'rejected': 'Recusado',
    'expired': 'Expirado',
    'pendente': 'Pendente',
    'aceito': 'Aceito',
    'recusado': 'Recusado',
    'expirado': 'Expirado'
  }
  return statusMap[statusLower] || 'Pendente'
}

// Função para controlar a visibilidade da logo no scroll
function handleScroll() {
  showLogo.value = window.scrollY <= 50
}

// Lifecycle hooks
onMounted(() => {
  window.addEventListener('scroll', handleScroll)
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
})

// Helper functions
function formatCurrency(value: number | string | null | undefined): string {
  let num: number
  if (value === null || value === undefined) {
    num = 0
  } else if (typeof value === 'string') {
    const cleanValue = value.replace(/[^\d.,-]/g, '').replace(',', '.')
    num = parseFloat(cleanValue)
  } else {
    num = Number(value)
  }
  if (isNaN(num)) {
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

function calculateSubtotal(): number {
  if (!estimate.items || !Array.isArray(estimate.items)) return 0
  return estimate.items.reduce((sum: number, item: any) => {
    const qty = item.qty || item.unit || item.quantity || 1
    const value = item.value || item.unit_value || 0
    return sum + (qty * value)
  }, 0)
}

async function accept() {
  if (!estimate || !estimate.hash) return
  showAcceptPopup.value = true
}

async function submitAcceptance() {
  if (!estimate || !estimate.hash) return
  submitting.value = true
  errorMessage.value = ''

  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/estimates/accept-with-data`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
      body: JSON.stringify({
        estimate_hash: estimate.hash,
        user_name: formData.value.user_name,
        user_email: formData.value.user_email,
        user_phone: formData.value.user_phone,
        company_name: formData.value.company_name,
        company_document: formData.value.company_document,
        company_email: formData.value.company_email,
        company_phone: formData.value.company_phone,
        company_address: formData.value.company_address,
        company_city: formData.value.company_city,
        company_state: formData.value.company_state,
      })
    })

    const json = await res.json().catch(() => null)
    if (res.ok && json && json.success) {
      toast.success(json.message || 'Orçamento aceito! Redirecionando para pagamento...')
      window.location.href = `/invoices/${json.invoice_hash}/pay`
      return
    }

    errorMessage.value = json?.error || 'Erro ao aceitar orçamento'
    toast.error(errorMessage.value)
  } catch (e) {
    console.error(e)
    errorMessage.value = 'Erro ao processar solicitação'
    toast.error(errorMessage.value)
  } finally {
    submitting.value = false
  }
}
</script>

<style>
/* Custom Scrollbar */
::-webkit-scrollbar {
  width: 12px;
}

::-webkit-scrollbar-track {
  background: #171717; /* neutral-900 */
}

::-webkit-scrollbar-thumb {
  background: #404040; /* neutral-700 */
  border-radius: 6px;
}

::-webkit-scrollbar-thumb:hover {
  background: #525252; /* neutral-600 */
}

/* Firefox */
html {
  scrollbar-width: auto;
  scrollbar-color: #404040 #171717;
}
</style>
