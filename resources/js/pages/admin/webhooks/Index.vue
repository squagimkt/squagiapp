<template>
  <AppLayout>
    <Head title="Webhook" />

    <section class="p-4 md:p-6">
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-100 mb-2">Configuração de Webhook</h1>
        <p class="text-neutral-400 text-sm">Configure um único webhook para receber todas as notificações do sistema</p>
      </div>

      <!-- Card de Configuração -->
      <div class="bg-neutral-800 rounded-lg p-6 max-w-2xl">
        <form @submit.prevent="saveWebhook" class="space-y-6">
          <!-- Status do Webhook -->
          <div class="bg-neutral-700/30 border border-neutral-700 rounded-lg p-4 mb-6">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-neutral-100 font-medium">Status do Webhook</h3>
                <p class="text-neutral-400 text-sm mt-1">
                  {{ webhook.id ? 'Webhook configurado' : 'Nenhum webhook configurado' }}
                </p>
              </div>
              <div v-if="webhook.id" class="flex items-center gap-2">
                <span class="px-3 py-1 rounded text-xs font-medium" :class="getStatusBadgeClass(webhook.status)">
                  {{ formatStatus(webhook.status) }}
                </span>
              </div>
            </div>
            <div v-if="webhook.last_triggered_at" class="mt-3 text-xs text-neutral-400">
              Última ativação: {{ formatDate(webhook.last_triggered_at) }}
            </div>
          </div>

          <!-- URL do Webhook -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">URL do Webhook</label>
            <input 
              v-model="webhookForm.url"
              type="url"
              class="w-full px-4 py-2 bg-neutral-700 border border-neutral-600 rounded-lg text-neutral-100 placeholder-neutral-500 focus:outline-none focus:border-blue-500 transition-colors"
              placeholder="https://seu-servidor.com/webhook/notificacoes"
              required
            />
            <p class="text-xs text-neutral-400 mt-2">
              Esta URL receberá todas as notificações do sistema (pagamentos, leads, faturas, etc)
            </p>
          </div>

          <!-- Eventos que serão enviados -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-3">Eventos que serão notificados</label>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div v-for="event in availableEvents" :key="event.value" class="flex items-center">
                <input 
                  :id="`event-${event.value}`"
                  type="checkbox"
                  :value="event.value"
                  v-model="webhookForm.events"
                  class="w-4 h-4 rounded border-neutral-600 text-blue-600 focus:ring-blue-500"
                />
                <label :for="`event-${event.value}`" class="ml-2 text-sm text-neutral-300 cursor-pointer">
                  {{ event.label }}
                </label>
              </div>
            </div>
          </div>

          <!-- Status -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">Status</label>
            <select 
              v-model="webhookForm.status"
              class="w-full px-4 py-2 bg-neutral-700 border border-neutral-600 rounded-lg text-neutral-100 focus:outline-none focus:border-blue-500 transition-colors"
              required
            >
              <option value="active">Ativo</option>
              <option value="inactive">Inativo</option>
            </select>
          </div>

          <!-- Informações adicionais -->
          <div class="bg-blue-500/10 border border-blue-500/30 rounded-lg p-4">
            <h4 class="text-blue-300 font-medium text-sm mb-2">💡 Informações úteis</h4>
            <ul class="text-xs text-blue-200 space-y-1">
              <li>• A URL deve estar acessível publicamente</li>
              <li>• Os dados serão enviados em formato JSON via POST</li>
              <li>• Cada notificação inclui timestamp e tipo de evento</li>
              <li>• O webhook deve responder com status 200 OK</li>
            </ul>
          </div>

          <!-- Botões de Ação -->
          <div class="flex gap-3 pt-4 border-t border-neutral-700">
            <button 
              type="button"
              v-if="webhook.id"
              @click="testWebhook"
              class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-medium transition-colors"
            >
              Testar Webhook
            </button>
            <button 
              type="submit"
              class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors"
            >
              {{ webhook.id ? 'Atualizar' : 'Criar' }} Webhook
            </button>
            <button 
              type="button"
              v-if="webhook.id"
              @click="deleteWebhook"
              class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium transition-colors"
            >
              Deletar
            </button>
          </div>
        </form>
      </div>

      <!-- Histórico de Disparos -->
      <div v-if="webhook.id" class="mt-8 bg-neutral-800 rounded-lg p-6">
        <h3 class="text-lg font-bold text-neutral-100 mb-4">Histórico de Disparos</h3>
        <div class="space-y-2 text-sm text-neutral-400">
          <div v-if="webhook.last_triggered_at" class="flex items-center justify-between p-3 bg-neutral-700/30 rounded">
            <span>Última ativação:</span>
            <span class="text-neutral-200">{{ formatDate(webhook.last_triggered_at) }}</span>
          </div>
          <div class="flex items-center justify-between p-3 bg-neutral-700/30 rounded">
            <span>Tentativas de Retry:</span>
            <span class="text-neutral-200">{{ webhook.retry_count || 0 }}</span>
          </div>
          <p class="text-xs text-neutral-500 mt-4">
            Os logs detalhados de disparo estão disponíveis em "Registros de Atividade"
          </p>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, defineAsyncComponent, onMounted } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const page = usePage()

// Webhook atual
const webhook = ref({
  id: null as number | null,
  url: '',
  status: 'active',
  last_triggered_at: null as string | null,
  retry_count: 0,
  events: [] as string[]
})

// Formulário
const webhookForm = ref({
  url: '',
  status: 'active',
  events: [] as string[]
})

// Eventos disponíveis
const availableEvents = [
  { value: 'payment.created', label: 'Pagamento Criado' },
  { value: 'payment.updated', label: 'Pagamento Atualizado' },
  { value: 'payment.deleted', label: 'Pagamento Deletado' },
  { value: 'invoice.created', label: 'Fatura Criada' },
  { value: 'invoice.updated', label: 'Fatura Atualizada' },
  { value: 'lead.created', label: 'Lead Criado' },
  { value: 'lead.updated', label: 'Lead Atualizado' },
  { value: 'expense.created', label: 'Despesa Criada' },
  { value: 'expense.updated', label: 'Despesa Atualizada' }
]

// Carregar webhook ao inicializar
onMounted(() => {
  const serverWebhook = (page.props as any).webhook
  if (serverWebhook) {
    webhook.value = serverWebhook
    webhookForm.value = {
      url: serverWebhook.url,
      status: serverWebhook.status,
      events: serverWebhook.events || []
    }
  }
})

// Salvar webhook
function saveWebhook() {
  const url = webhook.value.id 
    ? `/admin/webhooks/${webhook.value.id}` 
    : '/admin/webhooks'
  
  router.post(url, webhookForm.value, {
    preserveScroll: true,
    onSuccess: () => {
      location.reload()
    }
  })
}

// Testar webhook
function testWebhook() {
  if (!webhook.value.id) return
  
  router.post(`/admin/webhooks/${webhook.value.id}/test`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      alert('Teste enviado! Verifique sua URL para confirmar o recebimento.')
    }
  })
}

// Deletar webhook
function deleteWebhook() {
  if (!webhook.value.id) return
  
  if (confirm('Tem certeza que deseja deletar este webhook? Você deixará de receber notificações.')) {
    router.delete(`/admin/webhooks/${webhook.value.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        location.reload()
      }
    })
  }
}

// Formatadores
function formatStatus(status: string): string {
  const statuses: Record<string, string> = {
    'active': 'Ativo',
    'inactive': 'Inativo',
    'failed': 'Falha'
  }
  return statuses[status] || status
}

function getStatusBadgeClass(status: string): string {
  const classes: Record<string, string> = {
    'active': 'bg-green-500/20 text-green-300',
    'inactive': 'bg-gray-500/20 text-gray-300',
    'failed': 'bg-red-500/20 text-red-300'
  }
  return classes[status] || 'bg-gray-500/20 text-gray-300'
}

function formatDate(date: string): string {
  return new Date(date).toLocaleString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}
</script>

