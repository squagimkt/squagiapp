<template>
  <div class="min-h-screen bg-neutral-950">
    <Head :title="`Orçamento - ${estimate.id}`" />
    
    <!-- Popup Modal para aceitar orçamento com dados -->
    <Teleport to="body" v-if="showAcceptPopup">
      <div class="fixed inset-0 bg-black/50 flex items-end sm:items-center justify-center z-[9999] p-0 sm:p-4" @click.self="showAcceptPopup = false">
        <!-- Modal Container com scroll responsivo -->
        <div class="bg-neutral-900 rounded-t-lg sm:rounded-lg w-full sm:max-w-lg border border-neutral-800 shadow-xl max-h-screen sm:max-h-[90vh] flex flex-col">
          <!-- Header fixo -->
          <div class="p-4 sm:p-6 border-b border-neutral-800 flex-shrink-0">
            <h3 class="text-lg sm:text-xl font-bold text-white">Aceitar Orçamento</h3>
            <p class="text-neutral-400 text-xs sm:text-sm mt-1">Preencha seus dados para continuar</p>
          </div>

          <!-- Conteúdo com scroll -->
          <form @submit.prevent="submitAcceptance" class="overflow-y-auto flex-1">
            <div class="p-4 sm:p-6 space-y-3 sm:space-y-4">
              <!-- First Name -->
              <div>
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Primeiro Nome *</label>
                <input
                  v-model="formData.first_name"
                  type="text"
                  required
                  class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
                  placeholder="João"
                />
              </div>

              <!-- Last Name -->
              <div>
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Sobrenome *</label>
                <input
                  v-model="formData.last_name"
                  type="text"
                  required
                  class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
                  placeholder="Silva"
                />
              </div>

              <!-- Email -->
              <div>
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Email *</label>
                <input
                  v-model="formData.email"
                  type="email"
                  required
                  class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
                  placeholder="seu@email.com"
                />
              </div>

              <!-- Phone -->
              <div>
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Telefone *</label>
                <input
                  :value="formData.phone"
                  @input="(e: any) => formData.phone = e.target.value"
                  type="tel"
                  required
                  class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
                  placeholder="(11) 99999-9999"
                />
              </div>

              <!-- Divider -->
              <div class="h-px bg-neutral-700 my-2 sm:my-3"></div>

              <!-- Company Name -->
              <div>
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Razão Social *</label>
                <input
                  v-model="formData.company_name"
                  type="text"
                  required
                  class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
                  placeholder="Sua Empresa Ltda"
                />
              </div>

              <!-- Company Document -->
              <div>
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">CNPJ / CPF *</label>
                <input
                  v-model="formData.company_document"
                  type="text"
                  required
                  maxlength="18"
                  class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
                  placeholder="00.000.000/0000-00"
                />
              </div>

              <!-- Company Email -->
              <div>
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Email da Empresa *</label>
                <input
                  v-model="formData.company_email"
                  type="email"
                  required
                  class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
                  placeholder="empresa@email.com"
                />
              </div>

              <!-- Company Phone -->
              <div>
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Telefone da Empresa *</label>
                <input
                  v-model="formData.company_phone"
                  type="tel"
                  required
                  class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white placeholder-neutral-500 focus:border-blue-500 focus:outline-none"
                  placeholder="(31) 3000-0000"
                />
              </div>

              <!-- Company Niche -->
              <div>
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Ramo de Atividade *</label>
                <select
                  v-model="formData.company_niche"
                  required
                  class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white focus:border-blue-500 focus:outline-none"
                >
                  <option value="">Selecione um ramo</option>
                  <option value="Alimentos">Alimentos</option>
                  <option value="Bebidas">Bebidas</option>
                  <option value="Automotiva">Automotiva</option>
                  <option value="Casas / Decoração / Móveis">Casas / Decoração / Móveis</option>
                  <option value="Celebridades/Figura Publica">Celebridades/Figura Publica</option>
                  <option value="Comunicação">Comunicação</option>
                  <option value="Comunidade">Comunidade</option>
                  <option value="Educação">Educação</option>
                  <option value="Eletrônicos">Eletrônicos</option>
                  <option value="Entretenimento">Entretenimento</option>
                  <option value="Esporte">Esporte</option>
                  <option value="Finanças">Finanças</option>
                  <option value="Industria/Empresa">Industria/Empresa</option>
                  <option value="Lugares e Locais">Lugares e Locais</option>
                  <option value="Midia/Comunicação">Midia/Comunicação</option>
                  <option value="Moda/Luxo/Beleza">Moda/Luxo/Beleza</option>
                  <option value="Participação Social">Participação Social</option>
                  <option value="Pet">Pet</option>
                  <option value="Saúde/Higiene">Saúde/Higiene</option>
                  <option value="Serviços Gerais">Serviços Gerais</option>
                  <option value="Tecnologia">Tecnologia</option>
                  <option value="Viagens/Hotelaria">Viagens/Hotelaria</option>
                  <option value="Outros">Outros</option>
                </select>
              </div>

              <!-- Company State (Dropdown) -->
              <div ref="stateWrapper" class="relative">
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Estado *</label>
                <input type="hidden" :value="formData.company_state" required />
                <div @click.stop="toggleStateDropdown" class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white cursor-pointer flex items-center justify-between" :class="{ 'border-red-600': !formData.company_state }">
                  <span v-if="formData.company_state">{{ formData.company_state }}</span>
                  <span v-else class="text-neutral-500">Selecione o estado</span>
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                  </svg>
                </div>
                <div v-if="openState" class="absolute z-[9999] bottom-full mb-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow-lg max-h-48 overflow-y-auto">
                  <input 
                    ref="stateInput"
                    v-model="stateSearch" 
                    @click.stop 
                    placeholder="Digite para filtrar" 
                    class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 text-neutral-100 border-b border-neutral-700 text-xs sm:text-sm rounded-t sticky top-0" 
                  />
                  <ul class="text-xs sm:text-sm">
                    <li v-for="s in filteredStates" :key="s" @click="selectState(s)" class="px-2 sm:px-3 py-1.5 sm:py-2 hover:bg-neutral-700 cursor-pointer text-white" :class="{ 'bg-neutral-700': formData.company_state === s }">{{ s }}</li>
                    <li v-if="!filteredStates.length" class="px-3 py-2 text-neutral-500">Nenhum estado encontrado</li>
                  </ul>
                </div>
              </div>

              <!-- Company City (Dropdown) -->
              <div ref="cityWrapper" class="relative">
                <label class="block text-xs sm:text-sm font-medium text-neutral-300 mb-1 sm:mb-2">Cidade *</label>
                <input type="hidden" :value="formData.company_city" required />
                <div @click.stop="toggleCityDropdown" class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 border border-neutral-700 rounded text-sm sm:text-base text-white cursor-pointer flex items-center justify-between" :class="{ 'opacity-50 cursor-not-allowed': !cities.length, 'border-red-600': !formData.company_city }">
                  <span v-if="formData.company_city">{{ formData.company_city }}</span>
                  <span v-else class="text-neutral-500">{{ cities.length ? 'Selecione a cidade' : 'Selecione um estado primeiro' }}</span>
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                  </svg>
                </div>
                <div v-if="openCity && cities.length" class="absolute z-[9999] bottom-full mb-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow-lg max-h-48 overflow-y-auto">
                  <input 
                    ref="cityInput"
                    v-model="citySearch" 
                    @click.stop 
                    placeholder="Digite para filtrar" 
                    class="w-full px-2 sm:px-3 py-1.5 sm:py-2 bg-neutral-800 text-neutral-100 border-b border-neutral-700 text-xs sm:text-sm rounded-t sticky top-0" 
                  />
                  <ul class="text-xs sm:text-sm">
                    <li v-for="c in filteredCities" :key="c" @click="selectCity(c)" class="px-2 sm:px-3 py-1.5 sm:py-2 hover:bg-neutral-700 cursor-pointer text-white" :class="{ 'bg-neutral-700': formData.company_city === c }">{{ c }}</li>
                    <li v-if="!filteredCities.length" class="px-3 py-2 text-neutral-500">Nenhuma cidade encontrada</li>
                  </ul>
                </div>
              </div>

              <!-- Error Message -->
              <div v-if="errorMessage" class="bg-red-900/20 border border-red-600/30 rounded p-2 sm:p-3 mt-3 sm:mt-4">
                <p class="text-red-400 text-xs sm:text-sm">{{ errorMessage }}</p>
              </div>
            </div>
          </form>

          <!-- Footer fixo com botões -->
          <div class="border-t border-neutral-800 bg-neutral-800/50 p-4 sm:p-6 flex gap-3 flex-shrink-0">
            <button
              type="button"
              @click="showAcceptPopup = false"
              :disabled="submitting"
              class="flex-1 px-3 sm:px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-xs sm:text-sm text-white rounded transition-colors disabled:opacity-50"
            >
              Cancelar
            </button>
            <button
              type="button"
              @click="submitAcceptance"
              :disabled="submitting"
              class="flex-1 px-3 sm:px-4 py-2 bg-green-600 hover:bg-green-700 text-xs sm:text-sm text-white rounded transition-colors disabled:opacity-50 font-medium"
            >
              {{ submitting ? 'Processando...' : 'Aceitar' }}
            </button>
          </div>
        </div>
      </div>
    </Teleport>
    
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
               - Show 'Fatura' if invoice exists or is paid
               - Show 'Aceitar' only if status is pending
          -->
          <template v-if="estimate.invoice_id || isInvoicePaid()">
            <button @click.prevent="goToInvoice" class="px-4 py-2 text-white rounded transition-colors bg-green-600 hover:bg-green-700">
              Fatura
            </button>
          </template>
          <template v-else-if="isPending()">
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
            <div class="text-white font-semibold">{{ getClientName(estimate) }}</div>
            
            <div class="mt-4 space-y-1 text-sm">
              <div class="text-neutral-400">Data do Orçamento: <span class="text-white">{{ formatDate(estimate.date) }}</span></div>
              <div class="text-neutral-400">Data de Validade: <span class="text-white">{{ formatDate(estimate.duedate) }}</span></div>
              <div class="text-neutral-400">Tipo: <span class="text-white inline-flex items-center gap-2">
                {{ getEstimateType(estimate) }}
                <span class="relative group cursor-help">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-neutral-500 hover:text-neutral-300 transition-colors" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                  </svg>
                  <!-- Tooltip -->
                  <div class="invisible group-hover:visible absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 px-3 py-2 bg-neutral-700 text-neutral-100 text-xs rounded whitespace-nowrap shadow-lg z-50">
                    {{ getEstimateTypeDescription(estimate) }}
                    <div class="absolute top-full left-1/2 transform -translate-x-1/2 border-4 border-transparent border-t-neutral-700"></div>
                  </div>
                </span>
              </span></div>
              <div v-if="estimate.user" class="text-neutral-400">Vendedor: <span class="text-white">{{ estimate.user.name }}</span></div>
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

      <!-- Client Note Section -->
      <div v-if="estimate.client_note" class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
        <h3 class="text-lg font-semibold text-white mb-3">Nota</h3>
        <div class="text-neutral-300 whitespace-pre-wrap">{{ estimate.client_note }}</div>
      </div>

      <!-- Comprador removido conforme solicitado -->

      <!-- Accept Section - Only show if status is pending -->
      <div v-if="isPending()" class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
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

      <!-- Canceled Section -->
      <div v-else-if="isCanceled()" class="bg-neutral-900 border border-red-800/30 rounded-lg p-6">
        <div class="text-center">
          <p class="text-lg font-semibold text-red-400">Este orçamento foi cancelado</p>
          <p class="text-neutral-400 text-sm mt-2">Não é possível aceitar um orçamento cancelado.</p>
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

// Estados e cidades
const openState = ref(false)
const openCity = ref(false)
const stateSearch = ref('')
const citySearch = ref('')
const states = ref<string[]>([])
const cities = ref<string[]>([])
const stateInput = ref<HTMLInputElement | null>(null)
const cityInput = ref<HTMLInputElement | null>(null)
const stateWrapper = ref<HTMLElement | null>(null)
const cityWrapper = ref<HTMLElement | null>(null)

const formData = ref({
  // User data
  first_name: estimate.lead?.first_name || '',
  last_name: estimate.lead?.last_name || '',
  email: estimate.lead?.email || '',
  phone: estimate.lead?.phone || '',
  // Company data
  company_name: estimate.lead?.company_name || estimate.company?.name || '',
  company_document: estimate.lead?.company_document || '',
  company_email: estimate.lead?.company_email || estimate.company?.email || '',
  company_phone: estimate.lead?.company_phone || estimate.company?.phone || '',
  company_niche: estimate.lead?.company_niche || '',
  company_state: estimate.lead?.company_state || estimate.company?.state || '',
  company_city: estimate.lead?.company_city || estimate.company?.city || '',
})

const filteredStates = computed(() => {
  const q = stateSearch.value.toLowerCase()
  if (!q) return states.value
  return states.value.filter((s) => s.toLowerCase().includes(q)).slice(0, 50)
})

const filteredCities = computed(() => {
  const q = citySearch.value.toLowerCase()
  if (!q) return cities.value
  return cities.value.filter((c) => c.toLowerCase().includes(q)).slice(0, 50)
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

function isInvoicePaid(): boolean {
  if (!estimate.invoice) return false
  const status = String(estimate.invoice.status || '').trim().toLowerCase()
  return status === 'paid' || status === 'pago'
}

function isCanceled(): boolean {
  const status = String(estimate.status || '').trim().toLowerCase()
  return status === 'canceled' || status === 'cancelado'
}

function isPending(): boolean {
  const status = String(estimate.status || '').trim().toLowerCase()
  return status === 'pending' || status === 'pendente'
}

function getStatusClass(status: string): string {
  const statusLower = String(status || '').trim().toLowerCase() || 'pending'
  const statusMap: Record<string, string> = {
    // English
    'pending': 'bg-yellow-600/20 text-yellow-400 border border-yellow-600/30',
    'accepted': 'bg-green-600/20 text-green-400 border border-green-600/30',
    'rejected': 'bg-red-600/20 text-red-400 border border-red-600/30',
    'expired': 'bg-gray-600/20 text-gray-300 border border-gray-600/30',
    'canceled': 'bg-red-600/20 text-red-400 border border-red-600/30',
    // Portuguese variants
    'pendente': 'bg-yellow-600/20 text-yellow-400 border border-yellow-600/30',
    'aceito': 'bg-green-600/20 text-green-400 border border-green-600/30',
    'recusado': 'bg-red-600/20 text-red-400 border border-red-600/30',
    'expirado': 'bg-gray-600/20 text-gray-300 border border-gray-600/30',
    'cancelado': 'bg-red-600/20 text-red-400 border border-red-600/30'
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
    'canceled': 'Cancelado',
    'pendente': 'Pendente',
    'aceito': 'Aceito',
    'recusado': 'Recusado',
    'expirado': 'Expirado',
    'cancelado': 'Cancelado'
  }
  return statusMap[statusLower] || 'Pendente'
}

// Função para controlar a visibilidade da logo no scroll
function handleScroll() {
  showLogo.value = window.scrollY <= 50
}

// Check if lead has all required data to skip form
function hasCompleteLeadData(): boolean {
  if (!estimate.lead) return false
  
  const lead = estimate.lead
  return !!(
    lead.first_name?.trim() &&
    lead.last_name?.trim() &&
    lead.email?.trim() &&
    lead.phone?.trim() &&
    lead.company_name?.trim() &&
    lead.company_document?.trim() &&
    lead.company_email?.trim() &&
    lead.company_phone?.trim() &&
    lead.company_niche?.trim() &&
    lead.company_country?.trim() &&
    lead.company_state?.trim() &&
    lead.company_city?.trim()
  )
}

// Auto-accept if lead has all data, otherwise show form
// ✅ NOVO: Se é empresa, não mostra formulário, vai direto para o servidor
async function autoAcceptIfComplete() {
  // ✅ NOVO: Se é uma EMPRESA (tem company_id e não tem lead), gera fatura automaticamente
  if (estimate.company_id && !estimate.lead_id) {
    // É uma empresa - chama o endpoint que vai gerar fatura automaticamente
    processing.value = true
    try {
      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      const res = await fetch(`/estimates/${estimate.hash}/accept`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
      })

      const json = await res.json().catch(() => null)
      
      if (res.ok && json && (json.invoice_hash || json.invoice_id)) {
        toast.success('Fatura gerada! Redirecionando para pagamento...')
        setTimeout(() => {
          window.location.href = `/invoices/${json.invoice_hash || json.invoice_id}`
        }, 500)
      } else {
        toast.error('Erro ao gerar fatura')
        processing.value = false
      }
      return
    } catch (e) {
      toast.error('Erro ao processar: ' + e.message)
      processing.value = false
      return
    }
  }

  if (!hasCompleteLeadData()) {
    // Missing fields - show form for user to complete
    showAcceptPopup.value = true
    preFillFormIfComplete()
    if (states.value.length === 0) {
      await fetchStates('Brazil')
    }
    return
  }

  // All fields complete - check if company already exists
  processing.value = true
  try {
    const lead = estimate.lead
    
    // Check if company with same document/email/phone already exists
    const checkRes = await fetch(`/api/companies/check-exists`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        company_document: lead.company_document,
        company_email: lead.company_email,
        company_phone: lead.company_phone,
      })
    })

    const checkJson = await checkRes.json().catch(() => null)
    
    // If company already exists, show form with error message
    if (checkJson && checkJson.matches && checkJson.matches.length > 0) {
      processing.value = false
      
      // Pre-fill form data
      formData.value = {
        first_name: lead.first_name?.trim() || '',
        last_name: lead.last_name?.trim() || '',
        email: lead.email?.trim() || '',
        phone: lead.phone?.trim() || '',
        company_name: lead.company_name?.trim() || '',
        company_document: lead.company_document?.trim() || '',
        company_email: lead.company_email?.trim() || '',
        company_phone: lead.company_phone?.trim() || '',
        company_niche: lead.company_niche?.trim() || '',
        company_state: lead.company_state?.trim() || '',
        company_city: lead.company_city?.trim() || '',
      }
      
      // Build personalized error message
      const fieldsInConflict = checkJson.matches.map(match => match.label).join(', ')
      const errorMsg = `Já existe uma empresa com estes dados: ${fieldsInConflict}.`
      
      errorMessage.value = errorMsg
      toast.error(errorMsg)
      
      // Show form with error
      showAcceptPopup.value = true
      if (states.value.length === 0) {
        await fetchStates('Brazil')
      }
      return
    }

    // Company doesn't exist - proceed with auto-accept
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    
    const res = await fetch(`/estimates/accept-with-data`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
      body: JSON.stringify({
        estimate_hash: estimate.hash,
        first_name: lead.first_name,
        last_name: lead.last_name || '',
        email: lead.email,
        phone: lead.phone || '',
        company_name: lead.company_name,
        company_document: lead.company_document,
        company_email: lead.company_email || '',
        company_phone: lead.company_phone || '',
        company_niche: lead.company_niche || '',
        company_state: lead.company_state,
        company_city: lead.company_city,
      })
    })

    const json = await res.json().catch(() => null)
    
    if (res.ok && json && json.success) {
      toast.success('Orçamento aceito! Redirecionando para fatura...')
      setTimeout(() => {
        window.location.href = `/invoices/${json.invoice_hash}`
      }, 500)
    } else {
      console.error('Auto-accept failed:', json)
      processing.value = false
      toast.error('Erro ao aceitar orçamento')
    }
  } catch (e) {
    console.error('Error auto-accepting estimate:', e)
    processing.value = false
    toast.error('Erro ao aceitar orçamento')
  }
}

// Lifecycle hooks
onMounted(() => {
  window.addEventListener('scroll', handleScroll)
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
})

// Pre-fill form if lead has partial data
function preFillFormIfComplete() {
  if (!estimate.lead) return
  
  const lead = estimate.lead
  formData.value = {
    first_name: lead.first_name?.trim() || '',
    last_name: lead.last_name?.trim() || '',
    email: lead.email?.trim() || '',
    phone: lead.phone?.trim() || '',
    company_name: lead.company_name?.trim() || '',
    company_document: lead.company_document?.trim() || '',
    company_email: lead.company_email?.trim() || '',
    company_phone: lead.company_phone?.trim() || '',
    company_niche: lead.company_niche?.trim() || '',
    company_state: lead.company_state?.trim() || '',
    company_city: lead.company_city?.trim() || '',
  }
}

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

// Get client name: prefer company if exists, otherwise use lead name
function getClientName(estimate: any): string {
  // Se existe empresa vinculada, mostrar nome da empresa
  if (estimate.company?.name) {
    return estimate.company.name
  }
  // Caso contrário, mostrar nome do lead
  if (estimate.lead?.first_name) {
    const firstName = estimate.lead.first_name || ''
    const lastName = estimate.lead.last_name || ''
    return `${firstName} ${lastName}`.trim() || 'SQUAGI'
  }
  return 'SQUAGI'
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
  // Check if lead has complete data
  // If yes: auto-accept and redirect
  // If no: show form to complete
  await autoAcceptIfComplete()
}

async function fetchStates(country: string) {
  states.value = cities.value = []
  formData.value.company_state = formData.value.company_city = ''
  if (!country) return
  try {
    const res = await fetch('https://countriesnow.space/api/v0.1/countries/states', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ country })
    })
    const json = await res.json()
    states.value = json?.data?.states?.map((s: any) => s.name) || json?.data || json?.states || []
  } catch {
    states.value = []
  }
}

async function fetchCities(country: string, state: string) {
  cities.value = []
  formData.value.company_city = ''
  if (!country || !state) return
  try {
    const res = await fetch('https://countriesnow.space/api/v0.1/countries/state/cities', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ country, state })
    })
    const json = await res.json()
    cities.value = json?.data || json?.cities || []
  } catch {
    cities.value = []
  }
}

function toggleStateDropdown() {
  openState.value = !openState.value
  if (openState.value) {
    openCity.value = false
    stateSearch.value = ''
    // Pequeno delay para garantir que o input está visível
    setTimeout(() => stateInput.value?.focus(), 0)
  }
}

function toggleCityDropdown() {
  if (!cities.value.length) return
  openCity.value = !openCity.value
  if (openCity.value) {
    openState.value = false
    citySearch.value = ''
    setTimeout(() => cityInput.value?.focus(), 0)
  }
}

function selectState(s: string) {
  formData.value.company_state = s
  stateSearch.value = ''
  openState.value = false
  fetchCities('Brazil', s)
}

function selectCity(c: string) {
  formData.value.company_city = c
  citySearch.value = ''
  openCity.value = false
}

// Fechar dropdowns ao clicar fora
function handleClickOutside(e: MouseEvent) {
  const target = e.target as Node
  if (stateWrapper.value && !stateWrapper.value.contains(target)) openState.value = false
  if (cityWrapper.value && !cityWrapper.value.contains(target)) openCity.value = false
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})

async function checkCompanyExists() {
  try {
    const res = await fetch(`/api/companies/check-exists`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        company_document: formData.value.company_document,
        company_email: formData.value.company_email,
        company_phone: formData.value.company_phone,
      })
    })

    const json = await res.json().catch(() => null)
    if (json && json.matches && json.matches.length > 0) {
      // Build specific message for each field
      const fieldMessages = {
        'company_document': 'Já existe uma empresa com este CPF/CNPJ.',
        'company_email': 'Já existe uma empresa com este email.',
        'company_phone': 'Já existe uma empresa com este telefone.',
      }
      
      let errorMsg = ''
      json.matches.forEach((match, idx) => {
        const fieldMsg = fieldMessages[match.field] || `Já existe uma empresa com este ${match.field}.`
        errorMsg += fieldMsg
        if (idx < json.matches.length - 1) errorMsg += '\n'
      })
      
      errorMessage.value = errorMsg
      toast.error(errorMessage.value)
      return false
    }
    return true
  } catch (e) {
    console.error('Error checking company:', e)
    return true // Continue even if check fails
  }
}

async function submitAcceptance() {
  if (!estimate || !estimate.hash) return
  
  // Validar campos obrigatórios
  if (!formData.value.first_name?.trim()) {
    errorMessage.value = 'Primeiro nome é obrigatório'
    toast.error(errorMessage.value)
    return
  }
  if (!formData.value.email?.trim()) {
    errorMessage.value = 'Email é obrigatório'
    toast.error(errorMessage.value)
    return
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.value.email)) {
    errorMessage.value = 'Email inválido'
    toast.error(errorMessage.value)
    return
  }
  if (!formData.value.company_name?.trim()) {
    errorMessage.value = 'Nome da empresa é obrigatório'
    toast.error(errorMessage.value)
    return
  }
  if (!formData.value.company_document?.trim()) {
    errorMessage.value = 'CNPJ/CPF é obrigatório'
    toast.error(errorMessage.value)
    return
  }
  if (!formData.value.company_state?.trim()) {
    errorMessage.value = 'Estado é obrigatório'
    toast.error(errorMessage.value)
    return
  }
  if (!formData.value.company_city?.trim()) {
    errorMessage.value = 'Cidade é obrigatória'
    toast.error(errorMessage.value)
    return
  }

  submitting.value = true
  errorMessage.value = ''

  // Check if company already exists
  const companyValid = await checkCompanyExists()
  if (!companyValid) {
    submitting.value = false
    return
  }

  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/estimates/accept-with-data`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
      body: JSON.stringify({
        estimate_hash: estimate.hash,
        first_name: formData.value.first_name,
        last_name: formData.value.last_name,
        email: formData.value.email,
        phone: formData.value.phone,
        company_name: formData.value.company_name,
        company_document: formData.value.company_document,
        company_email: formData.value.company_email,
        company_phone: formData.value.company_phone,
        company_niche: formData.value.company_niche,
        company_state: formData.value.company_state,
        company_city: formData.value.company_city,
      })
    })

    const json = await res.json().catch(() => null)
    if (res.ok && json && json.success) {
      toast.success(json.message || 'Orçamento aceito! Redirecionando para fatura...')
      window.location.href = `/invoices/${json.invoice_hash}`
      return
    }

    // Handle company already exists error (422 with matches)
    if (res.status === 422 && json && json.matches && json.matches.length > 0) {
      const fieldsInConflict = json.matches.map(match => match.label).join(', ')
      const errorMsg = `Já existe uma empresa com estes dados: ${fieldsInConflict}.`
      
      errorMessage.value = errorMsg
      toast.error(errorMsg)
    } 
    // Handle validation errors
    else if (res.status === 422 && json && json.errors) {
      const errors = json.errors
      const errorList = Object.keys(errors).map(key => `${key}: ${errors[key][0]}`).join('\n')
      errorMessage.value = `Erro de validação:\n${errorList}`
      toast.error(errorMessage.value)
    } else {
      errorMessage.value = json?.error || json?.message || 'Erro ao aceitar orçamento'
      toast.error(errorMessage.value)
    }
  } catch (e) {
    console.error(e)
    errorMessage.value = 'Erro ao processar solicitação'
    toast.error(errorMessage.value)
  } finally {
    submitting.value = false
  }
}

// Get estimate type with formatting
function getEstimateType(estimate: any): string {
  // Se existe campo 'type' preenchido, usar diretamente
  if (estimate.type) {
    const typeValue = String(estimate.type).trim()
    
    // Se é Parcelamento e tem total_cycles, mostrar a quantidade
    if (typeValue === 'Parcelamento' && estimate.total_cycles && estimate.total_cycles > 0) {
      return `Parcelamento (${estimate.total_cycles}x)`
    }
    
    // Retornar o tipo conforme está armazenado
    return typeValue
  }
  
  // Fallback: se não tiver 'type', deduzir pela recorrência (para compatibilidade)
  const isRecurring = estimate.is_recurring
  const recurrencePeriod = estimate.recurrence_period
  
  // Se não é recorrente, é avulso
  if (!isRecurring || recurrencePeriod === 'none' || !recurrencePeriod) {
    return 'Avulso'
  }
  
  const infiniteRecurrence = estimate.infinite_recurrence
  const totalCycles = estimate.total_cycles
  
  // Assinatura: infinita
  if (infiniteRecurrence) {
    return 'Assinatura'
  }
  
  // Parcelamento: múltiplos ciclos
  if (totalCycles && totalCycles > 0) {
    return `Parcelamento (${totalCycles}x)`
  }
  
  return 'Recorrente'
}

// Get detailed description for tooltip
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
