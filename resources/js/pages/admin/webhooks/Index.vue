<template>
  <AppLayout>
    <Head title="Webhook do Sistema" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">⚡ Webhook do Sistema</h1>
        <p class="text-sm text-neutral-400">Configuração única para todas as notificações globais</p>
      </div>

      <!-- Alert de Status -->
      <div v-if="webhook.status === 'inactive'" class="mb-6 p-4 rounded-lg bg-orange-500/10 border border-orange-500/30 flex items-start gap-3">
        <span class="text-orange-400 text-lg">⚠️</span>
        <div>
          <h3 class="text-orange-300 font-semibold">Webhook Inativo</h3>
          <p class="text-sm text-orange-200">Configure a URL e ative o webhook para começar a receber notificações.</p>
        </div>
      </div>

      <div v-if="webhook.status === 'active'" class="mb-6 p-4 rounded-lg bg-green-500/10 border border-green-500/30 flex items-start gap-3">
        <span class="text-green-400 text-lg">✅</span>
        <div>
          <h3 class="text-green-300 font-semibold">Webhook Ativo</h3>
          <p class="text-sm text-green-200">Seu webhook está recebendo notificações do sistema.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Form -->
        <div class="lg:col-span-2">
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <form @submit.prevent="submitForm" class="space-y-6">
              <!-- URL do Webhook -->
              <div>
                <label class="block text-sm font-semibold text-neutral-100 mb-2">
                  🔗 URL do Webhook
                </label>
                <input
                  v-model.trim="form.url"
                  type="url"
                  placeholder="https://seu-dominio.com/webhook"
                  class="w-full px-4 py-2 rounded-lg border bg-neutral-900 text-neutral-100 border-neutral-700 focus:border-blue-500 focus:outline-none"
                  :disabled="isSubmitting"
                />
                <p class="text-xs text-neutral-400 mt-2">
                  ℹ️ Esta URL receberá todas as notificações do sistema em formato JSON via POST
                </p>
              </div>

              <!-- Status -->
              <div>
                <label class="block text-sm font-semibold text-neutral-100 mb-2">
                  📊 Status
                </label>
                <select
                  v-model="form.status"
                  class="w-full px-4 py-2 rounded-lg border bg-neutral-900 text-neutral-100 border-neutral-700 focus:border-blue-500 focus:outline-none"
                  :disabled="isSubmitting"
                >
                  <option value="active">✅ Ativo</option>
                  <option value="inactive">❌ Inativo</option>
                </select>
              </div>

              <!-- Configurações Avançadas -->
              <details class="group">
                <summary class="cursor-pointer font-semibold text-neutral-300 hover:text-neutral-100 transition">
                  ⚙️ Configurações Avançadas
                </summary>
                <div class="mt-4 space-y-4 p-4 rounded-lg bg-neutral-900">
                  <!-- Max Retries -->
                  <div>
                    <label class="block text-sm font-medium text-neutral-100 mb-2">
                      Tentativas de Reenvio (máx)
                    </label>
                    <input
                      v-model.number="form.max_retries"
                      type="number"
                      min="1"
                      max="10"
                      class="w-full px-4 py-2 rounded-lg border bg-neutral-800 text-neutral-100 border-neutral-700 focus:border-blue-500 focus:outline-none"
                      :disabled="isSubmitting"
                    />
                  </div>

                  <!-- Retry Delay -->
                  <div>
                    <label class="block text-sm font-medium text-neutral-100 mb-2">
                      Intervalo entre Tentativas (segundos)
                    </label>
                    <input
                      v-model.number="form.retry_delay"
                      type="number"
                      min="60"
                      max="3600"
                      step="60"
                      class="w-full px-4 py-2 rounded-lg border bg-neutral-800 text-neutral-100 border-neutral-700 focus:border-blue-500 focus:outline-none"
                      :disabled="isSubmitting"
                    />
                  </div>

                  <!-- Custom Headers -->
                  <div>
                    <label class="block text-sm font-medium text-neutral-100 mb-2">
                      Headers Customizados (JSON)
                    </label>
                    <textarea
                      v-model="headersInput"
                      rows="4"
                      placeholder='{"Authorization": "Bearer token", "X-Custom": "value"}'
                      class="w-full px-4 py-2 rounded-lg border bg-neutral-800 text-neutral-100 border-neutral-700 focus:border-blue-500 focus:outline-none font-mono text-xs"
                      :disabled="isSubmitting"
                    />
                    <p v-if="headersError" class="text-xs text-red-400 mt-1">{{ headersError }}</p>
                  </div>
                </div>
              </details>

              <!-- Botão de Envio -->
              <div class="flex gap-3">
                <button
                  type="submit"
                  :disabled="isSubmitting || !form.url"
                  class="flex-1 px-6 py-2 rounded-lg font-semibold transition bg-blue-600 hover:bg-blue-700 text-white disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  {{ isSubmitting ? '💾 Salvando...' : '💾 Salvar Configurações' }}
                </button>
              </div>

              <!-- Mensagens -->
              <div v-if="successMessage" class="p-4 rounded-lg bg-green-500/10 border border-green-500/30 text-green-300 text-sm">
                ✅ {{ successMessage }}
              </div>
              <div v-if="errorMessage" class="p-4 rounded-lg bg-red-500/10 border border-red-500/30 text-red-300 text-sm">
                ❌ {{ errorMessage }}
              </div>
            </form>
          </div>
        </div>

        <!-- Sidebar com Actions -->
        <div class="lg:col-span-1">
          <!-- Card de Informações -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700 mb-6">
            <h3 class="font-semibold text-neutral-100 mb-4">ℹ️ Informações</h3>
            
            <!-- Estatísticas -->
            <div class="space-y-2 text-sm">
              <div class="flex justify-between">
                <span class="text-neutral-400">Total Entregue:</span>
                <span class="text-neutral-100 font-medium">{{ webhook?.total_delivered || 0 }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-neutral-400">Total Falhas:</span>
                <span class="text-neutral-100 font-medium">{{ webhook?.total_failed || 0 }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-neutral-400">Última Atividade:</span>
                <span class="text-                <?php
                $invoices = Invoice::where('duedate', '<=', $sevenDaysLater)
                    ->where('status', '!=', 'Pago')
                    ->get();neutral-100 font-medium">{{ webhook?.updated_at ? formatDate(webhook.updated_at) : 'N/A' }}</span>
              </div>
            </div>
          </div>

          <!-- Ações -->
          <div class="space-y-3">
            <button
              @click="testWebhook"
              :disabled="!webhook.url || isSubmitting"
              class="w-full px-4 py-2 rounded-lg font-semibold transition bg-orange-600 hover:bg-orange-700 text-white disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
            >
              🧪 {{ testingWebhook ? 'Testando...' : 'Teste Rápido' }}
            </button>

            <div class="grid grid-cols-2 gap-2">
              <button
                @click="sendExpiringInvoices"
                :disabled="isSubmitting"
                class="px-3 py-2 rounded-lg font-semibold transition bg-blue-600 hover:bg-blue-700 text-white disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-1"
                title="Enviar webhook com faturas vencendo em 7 dias ou vencidas"
              >
                📋 {{ sendingInvoices ? 'Enviando...' : 'Faturas' }}
              </button>

              <button
                @click="sendExpiringEstimates"
                :disabled="isSubmitting"
                class="px-3 py-2 rounded-lg font-semibold transition bg-purple-600 hover:bg-purple-700 text-white disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-1"
                title="Enviar webhook com orçamentos vencendo em 3 dias ou vencidos"
              >
                📊 {{ sendingEstimates ? 'Enviando...' : 'Orçamentos' }}
              </button>
            </div>

            <button
              @click="testReminders"
              :disabled="!webhook.url || isSubmitting"
              class="w-full px-4 py-2 rounded-lg font-semibold transition bg-green-600 hover:bg-green-700 text-white disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
              title="Enviar webhook de teste com lembretes"
            >
              🔔 {{ testingReminders ? 'Testando...' : 'Teste Lembretes' }}
            </button>

            <button
              v-if="logs.length > 0"
              @click="showLogs = !showLogs"
              class="w-full px-4 py-2 rounded-lg font-semibold transition bg-neutral-700 hover:bg-neutral-600 text-white flex items-center justify-center gap-2"
            >
              📜 {{ showLogs ? 'Ocultar Logs' : `Ver Últimos Logs (${logs.length})` }}
            </button>

            <!-- Teste Response -->
            <div v-if="testResponse" class="mt-3 p-3 rounded-lg bg-neutral-900 border border-neutral-700">
              <p class="text-xs font-semibold text-neutral-300 mb-2">Resposta do Teste:</p>
              <pre class="text-xs text-neutral-400 overflow-auto max-h-32">{{ JSON.stringify(testResponse, null, 2) }}</pre>
            </div>
          </div>

          <!-- Logs Recentes -->
          <div v-if="showLogs && logs.length > 0" class="mt-6 bg-neutral-800 rounded-lg p-4 border border-neutral-700">
            <h4 class="font-semibold text-neutral-100 mb-3">📋 Últimas Entregas ({{ logs.length }})</h4>
            <div class="space-y-2 max-h-96 overflow-y-auto">
              <div
                v-for="log in logs"
                :key="log.id"
                class="text-xs p-3 rounded bg-neutral-900 border cursor-pointer hover:border-neutral-500 transition"
                :class="log.status === 'delivered' ? 'border-green-500/30 text-green-300' : 'border-red-500/30 text-red-300'"
                @click="selectedLog = selectedLog?.id === log.id ? null : log"
              >
                <div class="flex justify-between items-start">
                  <div class="flex-1">
                    <div class="font-medium">{{ log.event_type }}</div>
                    <div class="text-neutral-500 text-xs mt-1">{{ formatDate(log.created_at) }}</div>
                  </div>
                  <span v-if="log.status === 'delivered'" class="text-green-400 font-semibold">✅ OK</span>
                  <span v-else class="text-red-400 font-semibold">❌ ERRO</span>
                </div>

                <!-- Detalhes expandidos -->
                <div v-if="selectedLog?.id === log.id" class="mt-2 pt-2 border-t border-neutral-700">
                  <div class="space-y-1 text-xs">
                    <div><strong>Status:</strong> {{ log.status }}</div>
                    <div v-if="log.http_code"><strong>HTTP Code:</strong> {{ log.http_code }}</div>
                    <div v-if="log.attempt"><strong>Tentativa:</strong> {{ log.attempt }}</div>
                    <div v-if="log.error_message" class="text-red-300"><strong>Erro:</strong> {{ log.error_message }}</div>
                    <div v-if="log.response" class="mt-2">
                      <strong>Resposta:</strong>
                      <pre class="bg-neutral-950 p-2 rounded mt-1 overflow-auto max-h-24 text-neutral-400">{{ typeof log.response === 'string' ? log.response : JSON.stringify(log.response, null, 2) }}</pre>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, defineAsyncComponent, onMounted, watchEffect } from 'vue'
import { Head, usePage, router } from '@inertiajs/vue3'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const page = usePage()

// Initialize from props - use computed getter to always get current props
const webhook = computed(() => {
  const wh = (page.props as any).webhook
  return wh && typeof wh === 'object' && Object.keys(wh).length > 0 ? wh : {}
})
const logs = computed(() => (page.props as any).logs || [])

// Initialize form with safe defaults
const form = ref({
  url: '',
  status: 'inactive',
  max_retries: 3,
  retry_delay: 300,
  headers: {},
})

const parseHeaders = (h) => {
  if (!h) return {}
  if (typeof h === 'string') return JSON.parse(h)
  return h
}

const headersInput = ref('{}')
const headersError = ref('')
const isSubmitting = ref(false)
const testingWebhook = ref(false)
const testingReminders = ref(false)
const sendingInvoices = ref(false)
const sendingEstimates = ref(false)
const showLogs = ref(false)
const successMessage = ref('')
const errorMessage = ref((page.props as any).error || '')
const testResponse = ref(null)
const selectedLog = ref(null)

// Watch for webhook changes and update form
watchEffect(() => {
  const wh = webhook.value
  if (wh?.id) {
    form.value = {
      url: wh.url || '',
      status: wh.status || 'inactive',
      max_retries: wh.max_retries || 3,
      retry_delay: wh.retry_delay || 300,
      headers: (typeof wh.headers === 'string' ? JSON.parse(wh.headers || '{}') : (wh.headers || {})),
    }
    
    // Update headers input
    headersInput.value = JSON.stringify(form.value.headers, null, 2)
  }
})

// Debug logging
onMounted(() => {
  console.log('=== Webhook Page Loaded ===')
  console.log('Webhook object:', webhook.value)
  console.log('Webhook ID:', webhook.value?.id)
  console.log('Webhook name:', webhook.value?.name)
  console.log('Webhook url:', webhook.value?.url)
  console.log('Page props:', (page.props as any))
  console.log('Page props keys:', Object.keys((page.props as any)))
  if ((page.props as any).error) {
    console.error('❌ ERRO DO SERVIDOR:', (page.props as any).error)
  }
  
  if (!webhook.value?.id) {
    console.warn('⚠️ Webhook ID não encontrado. Webhook object vazio ou nulo.')
    console.warn('Webhook props completo:', JSON.stringify((page.props as any).webhook, null, 2))
    
    if (errorMessage.value) {
      console.error('Mensagem de erro do backend:', errorMessage.value)
    }
  } else {
    console.log('✅ Webhook carregado com sucesso!', webhook.value.id)
  }
})

// Validar JSON dos headers
function validateHeaders() {
  if (!headersInput.value.trim()) {
    form.value.headers = {}
    return true
  }
  try {
    form.value.headers = JSON.parse(headersInput.value)
    headersError.value = ''
    return true
  } catch (e) {
    headersError.value = 'JSON inválido'
    return false
  }
}

async function submitForm() {
  // Validar URL
  if (!form.value.url || !form.value.url.trim()) {
    errorMessage.value = 'Configure a URL do webhook'
    return
  }

  if (!validateHeaders()) return

  // Validar webhook ID
  if (!webhook.value?.id) {
    errorMessage.value = 'Erro: Webhook não foi carregado corretamente. Recarregue a página.'
    console.error('❌ Webhook ID inválido:', webhook.value)
    return
  }

  isSubmitting.value = true
  successMessage.value = ''
  errorMessage.value = ''

  try {
    const csrfToken = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement
    const webhookId = webhook.value.id
    const url = `/admin/webhooks/${webhookId}`
    
    console.log('🔧 Enviando PATCH para:', url)
    console.log('📦 Webhook ID:', webhookId)

    const response = await fetch(url, {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken?.content || '',
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        url: form.value.url,
        status: form.value.status,
        max_retries: form.value.max_retries,
        retry_delay: form.value.retry_delay,
        headers: form.value.headers,
      }),
    })

    console.log('📡 Response status:', response.status)
    console.log('📡 Response headers:', response.headers)

    const text = await response.text()
    console.log('📡 Response text:', text.substring(0, 200))

    let data
    try {
      data = JSON.parse(text)
    } catch (e) {
      console.error('❌ Erro ao parsear JSON:', e)
      console.error('Resposta recebida:', text)
      throw new Error(`Erro ao parsear resposta: ${text.substring(0, 100)}`)
    }

    if (!response.ok) {
      throw new Error(data.message || data.errors ? JSON.stringify(data.errors) : `Erro HTTP ${response.status}`)
    }

    successMessage.value = 'Webhook configurado com sucesso!'
    setTimeout(() => window.location.reload(), 1500)
  } catch (error: any) {
    console.error('❌ Erro completo:', error)
    errorMessage.value = error.message || 'Erro ao salvar configurações'
  } finally {
    isSubmitting.value = false
  }
}

// Testar webhook
async function testWebhook() {
  if (!webhook.value.url) return

  testingWebhook.value = true
  successMessage.value = ''
  errorMessage.value = ''
  testResponse.value = null
  
  try {
    const response = await fetch(`/admin/webhooks/${webhook.value.id}/test`, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': (document.querySelector('[name="csrf-token"]') as HTMLMetaElement)?.content || '',
      },
    })

    const data = await response.json()
    testResponse.value = data.response || data
    
    if (response.ok && data.success) {
      successMessage.value = data.message || 'Webhook testado com sucesso!'
    } else {
      errorMessage.value = data.message || 'Erro ao testar webhook'
    }
  } catch (error: any) {
    errorMessage.value = 'Erro ao testar webhook: ' + error.message
    testResponse.value = { error: error.message }
  } finally {
    testingWebhook.value = false
  }
}

// Testar webhook com lembretes
async function testReminders() {
  if (!webhook.value.url) return

  testingReminders.value = true
  successMessage.value = ''
  errorMessage.value = ''
  testResponse.value = null
  
  try {
    const response = await fetch(`/admin/webhooks/${webhook.value.id}/test-reminders`, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': (document.querySelector('[name="csrf-token"]') as HTMLMetaElement)?.content || '',
      },
    })

    const data = await response.json()
    testResponse.value = data.response || data
    
    if (response.ok && data.success) {
      successMessage.value = data.message || 'Teste de lembretes enviado com sucesso!'
    } else {
      errorMessage.value = data.message || 'Erro ao testar lembretes'
    }
  } catch (error: any) {
    errorMessage.value = 'Erro ao testar lembretes: ' + error.message
    testResponse.value = { error: error.message }
  } finally {
    testingReminders.value = false
  }
}

// Formatar data
function formatDate(date: string): string {
  return new Date(date).toLocaleString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}

// Enviar webhook de faturas vencendo
async function sendExpiringInvoices() {
  sendingInvoices.value = true
  successMessage.value = ''
  errorMessage.value = ''

  try {
    const csrfToken = (document.querySelector('[name="csrf-token"]') as HTMLMetaElement)?.content || ''
    
    console.log('🔧 Enviando para:', '/admin/webhooks/send-expiring-invoices')
    console.log('🔐 CSRF Token:', csrfToken ? 'presente' : 'ausente')
    
    const response = await fetch('/admin/webhooks/send-expiring-invoices', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
      },
    })

    console.log('📊 Response status:', response.status)
    console.log('📊 Response statusText:', response.statusText)
    
    const text = await response.text()
    console.log('📊 Response text:', text)
    
    let data
    try {
      data = JSON.parse(text)
    } catch (e) {
      console.error('❌ Erro ao parsear resposta como JSON:', e)
      errorMessage.value = `Erro ao parsear resposta: ${text.substring(0, 200)}`
      return
    }

    console.log('📊 Response data:', data)

    if (response.ok) {
      successMessage.value = `✅ ${data.message || 'Faturas enviadas com sucesso!'} (${data.count || 0} faturas)`
      setTimeout(() => window.location.reload(), 2000)
    } else {
      errorMessage.value = data.message || data.error || 'Erro ao enviar faturas'
    }
  } catch (error: any) {
    console.error('❌ Erro na requisição:', error)
    errorMessage.value = 'Erro ao enviar faturas: ' + error.message
  } finally {
    sendingInvoices.value = false
  }
}

// Enviar webhook de orçamentos vencendo
async function sendExpiringEstimates() {
  sendingEstimates.value = true
  successMessage.value = ''
  errorMessage.value = ''

  try {
    const csrfToken = (document.querySelector('[name="csrf-token"]') as HTMLMetaElement)?.content || ''
    
    console.log('🔧 Enviando para:', '/admin/webhooks/send-expiring-estimates')
    console.log('🔐 CSRF Token:', csrfToken ? 'presente' : 'ausente')
    
    const response = await fetch('/admin/webhooks/send-expiring-estimates', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
      },
    })

    console.log('📊 Response status:', response.status)
    console.log('📊 Response statusText:', response.statusText)
    
    const text = await response.text()
    console.log('📊 Response text:', text)
    
    let data
    try {
      data = JSON.parse(text)
    } catch (e) {
      console.error('❌ Erro ao parsear resposta como JSON:', e)
      errorMessage.value = `Erro ao parsear resposta: ${text.substring(0, 200)}`
      return
    }

    console.log('📊 Response data:', data)

    if (response.ok) {
      successMessage.value = `✅ ${data.message || 'Orçamentos enviados com sucesso!'} (${data.count || 0} orçamentos)`
      setTimeout(() => window.location.reload(), 2000)
    } else {
      errorMessage.value = data.message || data.error || 'Erro ao enviar orçamentos'
    }
  } catch (error: any) {
    console.error('❌ Erro na requisição:', error)
    errorMessage.value = 'Erro ao enviar orçamentos: ' + error.message
  } finally {
    sendingEstimates.value = false
  }
}
</script>

