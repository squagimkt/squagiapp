<template>
  <AppLayout>
    <Head title="Configuração de Meio de Pagamentos" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Meio de Pagamentos</h1>
      </div>

      <div class="flex gap-6">
        <!-- Menu Lateral -->
        <aside class="w-48 flex-shrink-0">
          <nav class="space-y-2">
            <button
              @click="activeTab = 'general'"
              :class="[
                'w-full px-4 py-3 text-left rounded transition-colors',
                activeTab === 'general'
                  ? 'bg-blue-600 text-white font-semibold'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Geral
            </button>
            <button
              @click="activeTab = 'mercadopago'"
              :class="[
                'w-full px-4 py-3 text-left rounded transition-colors',
                activeTab === 'mercadopago'
                  ? 'bg-blue-600 text-white font-semibold'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Mercado Pago
            </button>
            <button
              @click="activeTab = 'asaas'"
              :class="[
                'w-full px-4 py-3 text-left rounded transition-colors',
                activeTab === 'asaas'
                  ? 'bg-blue-600 text-white font-semibold'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Asaas
            </button>

            <!-- Divider -->
            <div class="border-t border-neutral-700 my-2"></div>

            <!-- Collaborators Payments Settings -->
            <Link
              href="/admin/settings/collaborators-payments"
              class="block w-full px-4 py-3 text-left rounded transition-colors bg-neutral-700 text-neutral-300 hover:bg-neutral-600"
            >
              Ganhos de Colaboradores
            </Link>
          </nav>
        </aside>

        <!-- Conteúdo -->
        <main class="flex-1">
          <!-- Aba Geral -->
          <div v-if="activeTab === 'general'" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-xl font-bold text-neutral-100 mb-4">Configurações Gerais</h2>
            <div class="space-y-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Meio de Pagamento Padrão</label>
                <select 
                  v-model="generalSettings.default_payment_method"
                  class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded"
                >
                  <option value="mercadopago">Mercado Pago</option>
                  <option value="asaas">Asaas</option>
                </select>
                <p class="text-xs text-neutral-400 mt-1">
                  Este será o meio de pagamento padrão para novas transações
                </p>
              </div>

              <!-- Status da Configuração -->
              <div class="bg-neutral-700/50 p-4 rounded border border-neutral-600">
                <p class="text-sm text-neutral-300">
                  <strong>Meio padrão ativo:</strong>
                  <span :class="[
                    'inline-block ml-2 px-2 py-1 rounded text-xs font-medium',
                    generalSettings.default_payment_method === 'mercadopago' && mercadopagoConfig.is_active && mercadopagoConfig.has_api_key
                      || generalSettings.default_payment_method === 'asaas' && asaasConfig.is_active && asaasConfig.has_api_key
                          ? 'bg-green-500/20 text-green-300'
                          : 'bg-yellow-500/20 text-yellow-300'
                  ]">
                    {{ generalSettings.default_payment_method === 'mercadopago' ? 'Mercado Pago' : 'Asaas' }}
                  </span>
                </p>
              </div>

              <!-- Erros e Mensagens -->
              <div v-if="general.errorMessage" class="bg-red-500/20 border border-red-500 text-red-300 px-4 py-3 rounded">
                {{ general.errorMessage }}
              </div>
              <div v-if="general.successMessage" class="bg-green-500/20 border border-green-500 text-green-300 px-4 py-3 rounded">
                {{ general.successMessage }}
              </div>

              <div class="pt-4">
                <button 
                  @click="saveGeneralSettings"
                  :disabled="general.isSaving || isLoading"
                  :class="[
                    'px-4 py-2 rounded text-white',
                    general.isSaving || isLoading
                      ? 'bg-gray-600 cursor-not-allowed'
                      : 'bg-blue-600 hover:bg-blue-700'
                  ]"
                >
                  {{ general.isSaving ? 'Salvando...' : 'Salvar Configurações' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Aba Mercado Pago -->
          <div v-if="activeTab === 'mercadopago'" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-xl font-bold text-neutral-100 mb-4">Configuração Mercado Pago</h2>
            
            <!-- Info Alert -->
            <div class="mb-4 bg-blue-500/20 border border-blue-500 text-blue-300 px-4 py-3 rounded">
              ℹ️ <strong>Modo Produção:</strong> Configurar suas credenciais de produção do Mercado Pago abaixo.
            </div>

            <div class="space-y-6">
              <!-- CREDENCIAIS DE PRODUÇÃO -->
              <div class="bg-neutral-700/30 p-4 rounded border border-green-500/30">
                <h3 class="text-lg font-bold text-green-400 mb-4">🟢 Credenciais de Produção</h3>
                
                <!-- Prod Public Key -->
                <div class="mb-4">
                  <label class="block text-sm text-neutral-300 mb-2">
                    Public Key (Produção)
                    <span v-if="mercadopagoConfig.has_secret_key" class="text-green-400 text-xs ml-2">✓ Salvo</span>
                  </label>
                  <input
                    v-model="mercadopagoForm.secret_key"
                    type="text"
                    :placeholder="mercadopagoConfig.secret_key_preview || 'Sua Public Key do Mercado Pago (Produção)'"
                    class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded"
                  />
                  <p class="text-xs text-neutral-400 mt-1">
                    {{ mercadopagoConfig.has_secret_key ? '✓ Deixe em branco para manter o valor atual' : 'Obrigatório para usar Mercado Pago' }}
                  </p>
                </div>

                <!-- Prod Access Token -->
                <div>
                  <label class="block text-sm text-neutral-300 mb-2">
                    Access Token (Produção)
                    <span v-if="mercadopagoConfig.has_api_key" class="text-green-400 text-xs ml-2">✓ Salvo</span>
                  </label>
                  <input
                    v-model="mercadopagoForm.api_key"
                    type="text"
                    :placeholder="mercadopagoConfig.api_key_preview || 'Seu Access Token do Mercado Pago (Produção - secret)'"
                    class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded"
                  />
                  <p class="text-xs text-neutral-400 mt-1">
                    {{ mercadopagoConfig.has_api_key ? '✓ Deixe em branco para manter o valor atual' : 'Obrigatório para usar Mercado Pago' }}
                  </p>
                </div>
              </div>

              <!-- Webhook URL (Auto-generated) -->
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Webhook URL (Gerado Automaticamente)</label>
                <div class="bg-neutral-700/50 p-3 rounded border border-neutral-600">
                  <code class="text-xs text-neutral-300 break-all">{{ mercadopagoWebhookUrl }}</code>
                  <button 
                    @click="copyMercadopagoWebhookUrl"
                    class="ml-2 text-blue-400 hover:text-blue-300 text-xs"
                  >
                    Copiar
                  </button>
                </div>
                <p class="text-xs text-neutral-400 mt-1">
                  Esta URL será usada para receber notificações do Mercado Pago. Configure nos webhooks do seu painel Mercado Pago.
                </p>
              </div>

              <!-- Erros e Mensagens (Mercado Pago) -->
              <div v-if="mercadopago.errorMessage" class="bg-red-500/20 border border-red-500 text-red-300 px-4 py-3 rounded">
                {{ mercadopago.errorMessage }}
              </div>
              <div v-if="mercadopago.successMessage" class="bg-green-500/20 border border-green-500 text-green-300 px-4 py-3 rounded">
                {{ mercadopago.successMessage }}
              </div>

              <!-- Botões de Ação -->
              <div class="pt-4 flex gap-2">
                <button 
                  @click="saveMercadopagoConfig"
                  :disabled="mercadopago.isSaving || isLoading"
                  :class="[
                    'px-4 py-2 rounded text-white',
                    mercadopago.isSaving || isLoading
                      ? 'bg-gray-600 cursor-not-allowed'
                      : 'bg-blue-600 hover:bg-blue-700'
                  ]"
                >
                  {{ mercadopago.isSaving ? 'Salvando...' : 'Salvar Configurações' }}
                </button>
                <button 
                  @click="testMercadopagoConnection"
                  :disabled="!mercadopagoConfig.has_api_key || mercadopago.isTesting || isLoading || isProduction"
                  :class="[
                    'px-4 py-2 rounded text-white',
                    !mercadopagoConfig.has_api_key || mercadopago.isTesting || isLoading || isProduction
                      ? 'bg-gray-600 cursor-not-allowed'
                      : 'bg-neutral-700 hover:bg-neutral-600'
                  ]"
                  :title="isProduction ? 'Testes não estão disponíveis em produção' : ''"
                >
                  {{ mercadopago.isTesting ? 'Testando...' : 'Testar Conexão' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Aba Asaas -->
          <div v-if="activeTab === 'asaas'" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-xl font-bold text-neutral-100 mb-4">Configuração Asaas</h2>
            
            <!-- Info Alert -->
            <div class="mb-4 bg-blue-500/20 border border-blue-500 text-blue-300 px-4 py-3 rounded">
              ℹ️ <strong>Modo Produção:</strong> Configurar suas credenciais de produção do Asaas abaixo.
            </div>

            <div class="space-y-6">
              <!-- CREDENCIAIS DE PRODUÇÃO -->
              <div class="bg-neutral-700/30 p-4 rounded border border-green-500/30">
                <h3 class="text-lg font-bold text-green-400 mb-4">🟢 Credenciais de Produção</h3>
                
                <!-- Prod API Key -->
                <div>
                  <label class="block text-sm text-neutral-300 mb-2">
                    API Key (Produção)
                    <span v-if="asaasConfig.has_api_key" class="text-green-400 text-xs ml-2">✓ Salvo</span>
                  </label>
                  <input
                    v-model="asaasForm.api_key"
                    type="text"
                    :placeholder="asaasConfig.api_key_preview || 'Sua chave de API do Asaas (Produção)'"
                    class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded"
                  />
                  <p class="text-xs text-neutral-400 mt-1">
                    Encontre em: <a href="https://app.asaas.com/settings/account" target="_blank" class="text-blue-400 hover:underline">Configurações da Conta</a> | {{ asaasConfig.has_api_key ? '✓ Deixe em branco para manter' : 'Obrigatório' }}
                  </p>
                </div>
              </div>

              <!-- Webhook URL (Auto-generated) -->
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Webhook URL (Gerado Automaticamente)</label>
                <div class="bg-neutral-700/50 p-3 rounded border border-neutral-600">
                  <code class="text-xs text-neutral-300 break-all">{{ webhookUrl }}</code>
                  <button 
                    @click="copyWebhookUrl"
                    class="ml-2 text-blue-400 hover:text-blue-300 text-xs"
                  >
                    Copiar
                  </button>
                </div>
                <p class="text-xs text-neutral-400 mt-1">
                  Esta URL será usada para receber notificações do Asaas
                </p>
              </div>

              <!-- Erros e Mensagens -->
              <div v-if="errorMessage" class="bg-red-500/20 border border-red-500 text-red-300 px-4 py-3 rounded">
                {{ errorMessage }}
              </div>
              <div v-if="successMessage" class="bg-green-500/20 border border-green-500 text-green-300 px-4 py-3 rounded">
                {{ successMessage }}
              </div>

              <!-- Botões de Ação -->
              <div class="pt-4 flex gap-2">
                <button 
                  @click="saveAsaasConfig"
                  :disabled="isSaving || isLoading"
                  :class="[
                    'px-4 py-2 rounded text-white',
                    isSaving || isLoading
                      ? 'bg-gray-600 cursor-not-allowed'
                      : 'bg-blue-600 hover:bg-blue-700'
                  ]"
                >
                  {{ isSaving ? 'Salvando...' : 'Salvar Configurações' }}
                </button>
                <button 
                  @click="testAsaasConnection"
                  :disabled="!asaasConfig.has_api_key || isTesting || isLoading || isProduction"
                  :class="[
                    'px-4 py-2 rounded text-white',
                    !asaasConfig.has_api_key || isTesting || isLoading || isProduction
                      ? 'bg-gray-600 cursor-not-allowed'
                      : 'bg-neutral-700 hover:bg-neutral-600'
                  ]"
                  :title="isProduction ? 'Testes não estão disponíveis em produção' : ''"
                >
                  {{ isTesting ? 'Testando...' : 'Testar Conexão' }}
                </button>
              </div>
            </div>
          </div>
        </main>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { Head, usePage, Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const page = usePage()
const activeTab = ref('general')

// Production check
const isProduction = computed(() => page.props.env === 'production')

// Asaas Configuration
const asaasForm = ref({
  api_key: '',
})

const asaasConfig = ref({
  is_active: false,
  has_api_key: false,
  api_key_preview: null,
})

// Mercado Pago Configuration
const mercadopagoForm = ref({
  api_key: '',
  secret_key: '',
})

const mercadopagoConfig = ref({
  is_active: false,
  has_api_key: false,
  has_secret_key: false,
  api_key_preview: null,
  secret_key_preview: null,
})

// General Settings
const generalSettings = ref({
  default_payment_method: 'mercadopago',
})

const general = ref({
  isSaving: false,
  errorMessage: '',
  successMessage: '',
})

// Loading states
const isLoading = ref(true)
const isSaving = ref(false)
const isTesting = ref(false)

// Messages
const successMessage = ref('')
const errorMessage = ref('')
const warningMessage = ref('')

// Mercado Pago messages (separate instance)
const mercadopago = ref({
  isSaving: false,
  isTesting: false,
  errorMessage: '',
  successMessage: '',
  warningMessage: '',
})

// Webhook URL (gerado automaticamente)
const webhookUrl = computed(() => {
  const origin = window.location.origin
  return `${origin}/webhooks/asaas`
})

const mercadopagoWebhookUrl = computed(() => {
  const origin = window.location.origin
  return `${origin}/webhooks/mercadopago`
})

/**
 * Carregar configurações gerais
 */
async function loadGeneralSettings() {
  try {
    const response = await fetch('/admin/api/payment-settings/general')
    const data = await response.json()

    if (data.success && data.data) {
      generalSettings.value = data.data
    }
  } catch (error) {
    console.error('Erro ao carregar configurações gerais:', error)
  }
}

/**
 * Salvar configurações gerais
 */
async function saveGeneralSettings() {
  try {
    general.value.isSaving = true
    general.value.errorMessage = ''
    general.value.successMessage = ''

    const response = await fetch('/admin/api/payment-settings/general', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify({
        default_payment_method: generalSettings.value.default_payment_method,
      }),
    })

    const data = await response.json()

    if (data.success) {
      general.value.successMessage = '✓ Configurações gerais salvas com sucesso!'
      await loadGeneralSettings()
    } else {
      general.value.errorMessage = data.message || 'Erro ao salvar configurações'
    }
  } catch (error) {
    console.error('Erro ao salvar:', error)
    general.value.errorMessage = 'Erro ao salvar configurações'
  } finally {
    general.value.isSaving = false
  }
}

/**
 * Carregar configurações do Asaas
 */
async function loadAsaasConfig() {
  try {
    const response = await fetch('/admin/api/payment-methods/asaas')
    const data = await response.json()

    if (data.success && data.data) {
      asaasConfig.value = data.data
      // Don't load the actual keys (for security), just clear the form
      asaasForm.value.api_key = ''
    }
  } catch (error) {
    console.error('Erro ao carregar Asaas:', error)
    errorMessage.value = 'Erro ao carregar configurações do Asaas'
  }
}

/**
 * Carregar configurações do Mercado Pago
 */
async function loadMercadopagoConfig() {
  try {
    const response = await fetch('/admin/api/payment-methods/mercadopago')
    const data = await response.json()

    if (data.success && data.data) {
      mercadopagoConfig.value = data.data
      // Don't load the actual keys (for security), just clear the form
      mercadopagoForm.value.api_key = ''
      mercadopagoForm.value.secret_key = ''
    }
  } catch (error) {
    console.error('Erro ao carregar Mercado Pago:', error)
  }
}

/**
 * Salvar configurações do Asaas
 */
async function saveAsaasConfig() {
  try {
    isSaving.value = true
    errorMessage.value = ''
    successMessage.value = ''

    const payload = {
      // Always activate if API key is provided, backend will handle this
      is_active: true,
      // Production credentials
      api_key: asaasForm.value.api_key || '',
    }

    const response = await fetch('/admin/api/payment-methods/asaas', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify(payload),
    })

    const data = await response.json()

    if (data.success) {
      successMessage.value = '✓ Configurações salvas com sucesso!'
      asaasForm.value.api_key = ''
      await loadAsaasConfig()
    } else {
      errorMessage.value = data.message || 'Erro ao salvar configurações'
    }
  } catch (error) {
    console.error('Erro ao salvar:', error)
    errorMessage.value = 'Erro ao salvar configurações'
  } finally {
    isSaving.value = false
  }
}

/**
 * Salvar configurações do Mercado Pago
 */
async function saveMercadopagoConfig() {
  try {
    mercadopago.value.isSaving = true
    mercadopago.value.errorMessage = ''
    mercadopago.value.successMessage = ''

    const payload = {
      // Always activate if API key is provided, backend will handle this
      is_active: true,
      // Production credentials
      api_key: mercadopagoForm.value.api_key || '',
      secret_key: mercadopagoForm.value.secret_key || '',
    }

    const response = await fetch('/admin/api/payment-methods/mercadopago', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify(payload),
    })

    const data = await response.json()

    if (data.success) {
      mercadopago.value.successMessage = '✓ Configurações salvas com sucesso!'
      mercadopagoForm.value.api_key = ''
      mercadopagoForm.value.secret_key = ''
      await loadMercadopagoConfig()
    } else {
      mercadopago.value.errorMessage = data.message || 'Erro ao salvar configurações'
    }
  } catch (error) {
    console.error('Erro ao salvar:', error)
    mercadopago.value.errorMessage = 'Erro ao salvar configurações'
  } finally {
    mercadopago.value.isSaving = false
  }
}

/**
 * Testar conexão com Asaas
 */
async function testAsaasConnection() {
  try {
    isTesting.value = true
    errorMessage.value = ''
    successMessage.value = ''
    warningMessage.value = ''

    const response = await fetch('/admin/api/payment-methods/asaas/test', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
    })

    const data = await response.json()

    if (data.success) {
      successMessage.value = '✓ Conexão com Asaas bem-sucedida!'
      if (data.warning) {
        warningMessage.value = data.warning
      }
    } else {
      errorMessage.value = data.message || 'Erro ao conectar com Asaas'
    }
  } catch (error) {
    console.error('Erro ao testar:', error)
    errorMessage.value = 'Erro ao testar conexão'
  } finally {
    isTesting.value = false
  }
}

/**
 * Testar conexão com Mercado Pago
 */
async function testMercadopagoConnection() {
  try {
    mercadopago.value.isTesting = true
    mercadopago.value.errorMessage = ''
    mercadopago.value.successMessage = ''

    const response = await fetch('/admin/api/payment-methods/mercadopago/test', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
    })

    const data = await response.json()

    if (data.success) {
      mercadopago.value.successMessage = '✓ Conexão com Mercado Pago bem-sucedida!'
    } else {
      mercadopago.value.errorMessage = data.message || 'Erro ao conectar com Mercado Pago'
    }
  } catch (error) {
    console.error('Erro ao testar:', error)
    mercadopago.value.errorMessage = 'Erro ao testar conexão'
  } finally {
    mercadopago.value.isTesting = false
  }
}

/**
 * Copiar Webhook URL para clipboard
 */
function copyWebhookUrl() {
  navigator.clipboard.writeText(webhookUrl.value)
  successMessage.value = '✓ URL copiada para área de transferência!'
  setTimeout(() => {
    successMessage.value = ''
  }, 3000)
}

function copyMercadopagoWebhookUrl() {
  navigator.clipboard.writeText(mercadopagoWebhookUrl.value)
  mercadopago.value.successMessage = '✓ Webhook URL copiada para área de transferência!'
  setTimeout(() => {
    mercadopago.value.successMessage = ''
  }, 3000)
}

/**
 * Montar e carregar configurações
 */
onMounted(async () => {
  try {
    await Promise.all([
      loadGeneralSettings(),
      loadAsaasConfig(),
      loadMercadopagoConfig(),
    ])
  } finally {
    isLoading.value = false
  }
})
</script>
