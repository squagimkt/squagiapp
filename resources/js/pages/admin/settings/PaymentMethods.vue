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
                <select class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded">
                  <option>Selecione um meio de pagamento</option>
                  <option>Mercado Pago</option>
                  <option>Asaas</option>
                </select>
              </div>
              <div class="pt-4">
                <button class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                  Salvar Configurações
                </button>
              </div>
            </div>
          </div>

          <!-- Aba Mercado Pago -->
          <div v-if="activeTab === 'mercadopago'" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-xl font-bold text-neutral-100 mb-4">Configuração Mercado Pago</h2>
            <div class="space-y-4">
              <!-- Access Token -->
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Access Token</label>
                <input
                  v-model="mercadopagoForm.api_key"
                  type="password"
                  placeholder="Seu token de acesso do Mercado Pago"
                  class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded"
                />
                <p class="text-xs text-neutral-400 mt-1">
                  Encontre seu token em: <a href="https://www.mercadopago.com.br/developers/panel/app" target="_blank" class="text-blue-400 hover:underline">Painel do Desenvolvedor</a>
                </p>
                <p v-if="mercadopagoConfig.has_api_key && !mercadopagoForm.api_key" class="text-xs text-green-400 mt-1">
                  ✓ Token já está salvo (deixe em branco para manter o atual)
                </p>
              </div>

              <!-- Status e Ativo -->
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm text-neutral-300 mb-2">Ativar Mercado Pago</label>
                  <div class="flex items-center gap-3">
                    <input
                      v-model="mercadopagoForm.is_active"
                      type="checkbox"
                      class="w-4 h-4 rounded"
                    />
                    <span :class="[
                      'text-sm',
                      mercadopagoForm.is_active ? 'text-green-400' : 'text-red-400'
                    ]">
                      {{ mercadopagoForm.is_active ? 'Ativo' : 'Inativo' }}
                    </span>
                  </div>
                </div>

                <div class="bg-neutral-700/50 p-4 rounded border border-neutral-600">
                  <p class="text-sm text-neutral-300">
                    <strong>Status Geral:</strong>
                    <span :class="[
                      'inline-block ml-2 px-2 py-1 rounded text-xs font-medium',
                      mercadopagoConfig.is_active && mercadopagoConfig.has_api_key
                        ? 'bg-green-500/20 text-green-300'
                        : 'bg-red-500/20 text-red-300'
                    ]">
                      {{ mercadopagoConfig.is_active && mercadopagoConfig.has_api_key ? '✓ Configurado' : '✗ Não Configurado' }}
                    </span>
                  </p>
                </div>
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
                  :disabled="!mercadopagoConfig.has_api_key || mercadopago.isTesting || isLoading"
                  :class="[
                    'px-4 py-2 rounded text-white',
                    !mercadopagoConfig.has_api_key || mercadopago.isTesting || isLoading
                      ? 'bg-gray-600 cursor-not-allowed'
                      : 'bg-neutral-700 hover:bg-neutral-600'
                  ]"
                >
                  {{ mercadopago.isTesting ? 'Testando...' : 'Testar Conexão' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Aba Asaas -->
          <div v-if="activeTab === 'asaas'" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-xl font-bold text-neutral-100 mb-4">Configuração Asaas</h2>
            <div class="space-y-4">
              <!-- API Key -->
              <div>
                <label class="block text-sm text-neutral-300 mb-2">API Key</label>
                <input
                  v-model="asaasForm.api_key"
                  type="password"
                  placeholder="Sua chave de API do Asaas"
                  class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded"
                />
                <p class="text-xs text-neutral-400 mt-1">
                  Encontre sua chave em: <a href="https://app.asaas.com/settings/account" target="_blank" class="text-blue-400 hover:underline">Configurações da Conta</a>
                </p>
                <p v-if="asaasConfig.has_api_key && !asaasForm.api_key" class="text-xs text-green-400 mt-1">
                  ✓ Chave já está salva (deixe em branco para manter a atual)
                </p>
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
                  Esta URL será usada para receber notificações de mudanças de status de pagamento do Asaas
                </p>
              </div>

              <!-- Ambiente -->
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Ambiente</label>
                <select v-model="asaasForm.environment" class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded">
                  <option value="sandbox">Sandbox (Testes)</option>
                  <option value="production">Produção</option>
                </select>
                <p class="text-xs text-neutral-400 mt-1">
                  Use Sandbox para testes e Produção para ambiente real
                </p>
              </div>

              <!-- Status e Ativo -->
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm text-neutral-300 mb-2">Ativar Asaas</label>
                  <div class="flex items-center gap-3">
                    <input
                      v-model="asaasForm.is_active"
                      type="checkbox"
                      class="w-4 h-4 rounded"
                    />
                    <span :class="[
                      'text-sm',
                      asaasForm.is_active ? 'text-green-400' : 'text-red-400'
                    ]">
                      {{ asaasForm.is_active ? 'Ativo' : 'Inativo' }}
                    </span>
                  </div>
                </div>

                <div class="bg-neutral-700/50 p-4 rounded border border-neutral-600">
                  <p class="text-sm text-neutral-300">
                    <strong>Status Geral:</strong>
                    <span :class="[
                      'inline-block ml-2 px-2 py-1 rounded text-xs font-medium',
                      asaasConfig.is_active && asaasConfig.has_api_key
                        ? 'bg-green-500/20 text-green-300'
                        : 'bg-red-500/20 text-red-300'
                    ]">
                      {{ asaasConfig.is_active && asaasConfig.has_api_key ? '✓ Configurado' : '✗ Não Configurado' }}
                    </span>
                  </p>
                </div>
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
                  :disabled="!asaasConfig.has_api_key || isTesting || isLoading"
                  :class="[
                    'px-4 py-2 rounded text-white',
                    !asaasConfig.has_api_key || isTesting || isLoading
                      ? 'bg-gray-600 cursor-not-allowed'
                      : 'bg-neutral-700 hover:bg-neutral-600'
                  ]"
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
import { Head, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const page = usePage()
const activeTab = ref('general')

// Asaas Configuration
const asaasForm = ref({
  api_key: '',
  environment: 'sandbox',
  is_active: false,
})

const asaasConfig = ref({
  is_active: false,
  has_api_key: false,
})

// Mercado Pago Configuration
const mercadopagoForm = ref({
  api_key: '',
  is_active: false,
})

const mercadopagoConfig = ref({
  is_active: false,
  has_api_key: false,
})

// Loading states
const isLoading = ref(true)
const isSaving = ref(false)
const isTesting = ref(false)

// Messages
const successMessage = ref('')
const errorMessage = ref('')

// Mercado Pago messages (separate instance)
const mercadopago = ref({
  isSaving: false,
  isTesting: false,
  errorMessage: '',
  successMessage: '',
})

// Webhook URL (gerado automaticamente)
const webhookUrl = computed(() => {
  const origin = window.location.origin
  return `${origin}/webhooks/asaas`
})

/**
 * Carregar configurações do Asaas
 */
async function loadAsaasConfig() {
  try {
    const response = await fetch('/admin/api/payment-methods/asaas')
    const data = await response.json()

    if (data.success && data.data) {
      asaasConfig.value = data.data
      asaasForm.value.environment = data.data.environment || 'sandbox'
      asaasForm.value.is_active = data.data.is_active || false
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
      mercadopagoForm.value.is_active = data.data.is_active || false
      mercadopagoForm.value.api_key = ''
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
      environment: asaasForm.value.environment,
      is_active: asaasForm.value.is_active,
    }

    if (asaasForm.value.api_key) {
      payload.api_key = asaasForm.value.api_key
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
      is_active: mercadopagoForm.value.is_active,
    }

    if (mercadopagoForm.value.api_key) {
      payload.api_key = mercadopagoForm.value.api_key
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

/**
 * Montar e carregar configurações
 */
onMounted(async () => {
  try {
    await Promise.all([
      loadAsaasConfig(),
      loadMercadopagoConfig(),
    ])
  } finally {
    isLoading.value = false
  }
})
</script>
