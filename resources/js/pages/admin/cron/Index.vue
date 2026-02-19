<template>
  <AppLayout>
    <Head title="Agendador de Tarefas (Cron)" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Cron Job</h1>
        <button
          @click="runCronManually"
          :disabled="isRunning"
          class="bg-white hover:bg-neutral-100 text-black rounded-md py-2 px-4 text-sm font-medium cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <span v-if="isRunning">Executando...</span>
          <span v-else>Rodar Cron</span>
        </button>
      </div>

      <!-- Main Layout with Sidebar -->
      <div class="flex items-start gap-6">
        <!-- Sidebar Menu -->
        <aside class="hidden md:flex flex-col w-56 self-start flex-shrink-0">
          <div class="bg-[#121212] border-r border-neutral-800/50 p-3 rounded-sm">
            <nav class="flex flex-col space-y-0.5">
              <button
                @click="activeTab = 'configuracao'"
                :class="[
                  'px-2.5 py-2 rounded text-sm text-left transition-colors w-full',
                  activeTab === 'configuracao'
                    ? 'bg-neutral-900 text-white'
                    : 'text-neutral-300 hover:bg-neutral-800'
                ]"
              >
                Configuração
              </button>
              <button
                @click="activeTab = 'tarefas'"
                :class="[
                  'px-2.5 py-2 rounded text-sm text-left transition-colors w-full',
                  activeTab === 'tarefas'
                    ? 'bg-neutral-900 text-white'
                    : 'text-neutral-300 hover:bg-neutral-800'
                ]"
              >
                Tarefas
              </button>
              <button
                @click="activeTab = 'logs'"
                :class="[
                  'px-2.5 py-2 rounded text-sm text-left transition-colors w-full',
                  activeTab === 'logs'
                    ? 'bg-neutral-900 text-white'
                    : 'text-neutral-300 hover:bg-neutral-800'
                ]"
              >
                Logs
              </button>
            </nav>
          </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1">

          <!-- Aba: Configuração -->
          <div v-show="activeTab === 'configuracao'" class="bg-neutral-800 rounded-lg p-6 border border-neutral-700 mb-6">
            <h3 class="font-semibold text-neutral-100 mb-4">🖥️ Configuração do Servidor</h3>
            <p class="text-sm text-neutral-400 mb-4">Adicione esta linha ao crontab do seu servidor:</p>
            
            <div class="relative">
              <div class="bg-neutral-900 border border-neutral-700 rounded-lg p-4 font-mono text-xs text-neutral-300 overflow-x-auto">
                {{ cronCommand }}
              </div>
              <button
                @click="copyCronCommand"
                class="absolute top-2 right-2 px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded text-xs font-semibold transition"
                title="Copiar para clipboard"
              >
                {{ copySuccess ? '✅ Copiado!' : '📋 Copiar' }}
              </button>
            </div>
            
            <div class="mt-4 p-3 rounded-lg bg-neutral-900 text-xs text-neutral-300">
              <p class="font-semibold text-neutral-100 mb-2">📝 Instruções:</p>
              <ol class="space-y-1 list-decimal list-inside">
                <li>Execute <code class="bg-neutral-800 px-2 py-1 rounded">crontab -e</code> no terminal</li>
                <li>Cole a linha acima</li>
                <li>Salve e feche o editor</li>
                <li>Confirme com <code class="bg-neutral-800 px-2 py-1 rounded">crontab -l</code></li>
              </ol>
            </div>
          </div>

          <!-- Aba: Tarefas -->
          <div v-show="activeTab === 'tarefas'" class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <h3 class="font-semibold text-neutral-100 mb-4">📋 Tarefas Configuradas</h3>
            
            <div class="space-y-3">
              <!-- Despesas Recorrentes -->
              <div class="p-3 rounded-lg bg-neutral-900 border border-neutral-700">
                <div class="flex items-start justify-between">
                  <div>
                    <p class="font-semibold text-neutral-100">💰 Gerar Despesas Recorrentes</p>
                    <p class="text-xs text-neutral-400 mt-1">Executa diariamente às 02:00</p>
                    <p class="text-xs text-neutral-500 mt-1 font-mono">Command: expenses:generate-recurring</p>
                  </div>
                  <span class="px-2 py-1 bg-green-500/20 text-green-400 rounded text-xs font-semibold">Ativo</span>
                </div>
              </div>

              <!-- Faturas Recorrentes -->
              <div class="p-3 rounded-lg bg-neutral-900 border border-neutral-700">
                <div class="flex items-start justify-between">
                  <div>
                    <p class="font-semibold text-neutral-100">📄 Gerar Faturas Recorrentes</p>
                    <p class="text-xs text-neutral-400 mt-1">Executa a cada 15 minutos</p>
                    <p class="text-xs text-neutral-500 mt-1 font-mono">Command: invoices:generate-recurring</p>
                  </div>
                  <span class="px-2 py-1 bg-green-500/20 text-green-400 rounded text-xs font-semibold">Ativo</span>
                </div>
              </div>

              <!-- Links Expirados Asaas -->
              <div class="p-3 rounded-lg bg-neutral-900 border border-neutral-700">
                <div class="flex items-start justify-between">
                  <div>
                    <p class="font-semibold text-neutral-100">🔗 Cancelar Links Expirados (Asaas)</p>
                    <p class="text-xs text-neutral-400 mt-1">Executa a cada 15 minutos</p>
                    <p class="text-xs text-neutral-500 mt-1 font-mono">Command: asaas:cancel-expired-links</p>
                  </div>
                  <span class="px-2 py-1 bg-green-500/20 text-green-400 rounded text-xs font-semibold">Ativo</span>
                </div>
              </div>

              <!-- Orçamentos Vencidos -->
              <div class="p-3 rounded-lg bg-neutral-900 border border-neutral-700">
                <div class="flex items-start justify-between">
                  <div>
                    <p class="font-semibold text-neutral-100">📊 Atualizar Orçamentos Vencidos</p>
                    <p class="text-xs text-neutral-400 mt-1">Executa a cada 15 minutos</p>
                    <p class="text-xs text-neutral-500 mt-1 font-mono">Job: UpdateExpiredEstimates</p>
                  </div>
                  <span class="px-2 py-1 bg-green-500/20 text-green-400 rounded text-xs font-semibold">Ativo</span>
                </div>
              </div>

              <!-- Webhooks -->
              <div class="p-3 rounded-lg bg-neutral-900 border border-neutral-700">
                <div class="flex items-start justify-between">
                  <div>
                    <p class="font-semibold text-neutral-100">⚡ Enviar Webhooks</p>
                    <p class="text-xs text-neutral-400 mt-1">Executa diariamente às 10:00 (SP)</p>
                    <p class="text-xs text-neutral-500 mt-1 font-mono">Commands: webhook:send-expiring-*</p>
                  </div>
                  <span class="px-2 py-1 bg-green-500/20 text-green-400 rounded text-xs font-semibold">Ativo</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Aba: Logs -->
          <div v-show="activeTab === 'logs'" class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <div class="flex items-center justify-between mb-4">
              <h3 class="font-semibold text-neutral-100">📜 Últimos Logs do Cron</h3>
              <button
                @click="clearLogs"
                :disabled="isClearing"
                class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded text-xs font-semibold transition disabled:opacity-50"
              >
                {{ isClearing ? '⏳ Limpando...' : '🗑️ Limpar Logs' }}
              </button>
            </div>
            
            <div v-if="cronLogs.length > 0" class="space-y-2 max-h-96 overflow-y-auto">
              <div v-for="(log, idx) in cronLogs" :key="idx" class="text-xs bg-neutral-900 p-2 rounded border border-neutral-700 font-mono text-neutral-300 hover:bg-neutral-850 transition">
                <span class="text-neutral-500">{{ log }}</span>
              </div>
            </div>
            <div v-else class="text-center py-8 text-neutral-400">
              <p class="text-sm">Nenhum log de cron disponível</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'
import AppLayout from '@/layouts/AppLayout.vue'

const page = usePage()
const toast = useToast()

const isRunning = ref(false)
const isClearing = ref(false)
const copySuccess = ref(false)
const runSuccess = ref('')
const runError = ref('')
const currentTime = ref('')
const activeTab = ref<'configuracao' | 'tarefas' | 'logs'>('configuracao')

const cronCommand = computed(() => (page.props as any).cronCommand || '')
const cronLogs = computed(() => (page.props as any).cronLogs || [])
const logsPath = computed(() => (page.props as any).logsPath || '')

// Atualizar hora atual a cada segundo
onMounted(() => {
  updateTime()
  const interval = setInterval(updateTime, 1000)
  onBeforeUnmount(() => clearInterval(interval))
})

function updateTime() {
  const now = new Date()
  currentTime.value = now.toLocaleString('pt-BR', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit'
  })
}

function copyCronCommand() {
  navigator.clipboard.writeText(cronCommand.value).then(() => {
    copySuccess.value = true
    toast.success('Comando copiado!')
    setTimeout(() => {
      copySuccess.value = false
    }, 2000)
  }).catch(() => {
    toast.error('Erro ao copiar comando')
  })
}

async function runCronManually() {
  isRunning.value = true
  runSuccess.value = ''
  runError.value = ''

  try {
    const response = await fetch('/admin/cron/run', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        'Content-Type': 'application/json'
      }
    })

    const data = await response.json()

    if (data.success) {
      runSuccess.value = `✅ Cron executado com sucesso! (${data.timestamp})`
      toast.success('Cron executado com sucesso!')
      // Recarregar a página após 2 segundos
      setTimeout(() => {
        window.location.reload()
      }, 2000)
    } else {
      runError.value = data.message || 'Erro desconhecido'
      toast.error(runError.value)
    }
  } catch (error: any) {
    runError.value = 'Erro ao executar cron: ' + error.message
    toast.error(runError.value)
  } finally {
    isRunning.value = false
  }
}

async function clearLogs() {
  if (!confirm('Tem certeza que deseja limpar todos os logs do cron?')) {
    return
  }

  isClearing.value = true

  try {
    const response = await fetch('/admin/cron/clear-logs', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        'Content-Type': 'application/json'
      }
    })

    const data = await response.json()

    if (data.success) {
      toast.success('Logs limpos com sucesso!')
      // Recarregar a página
      setTimeout(() => {
        window.location.reload()
      }, 1000)
    } else {
      toast.error(data.message || 'Erro ao limpar logs')
    }
  } catch (error: any) {
    toast.error('Erro ao limpar logs: ' + error.message)
  } finally {
    isClearing.value = false
  }
}
</script>

<style scoped>
/* Customizações para scrollbar dos logs */
::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

::-webkit-scrollbar-track {
  background: #262626;
}

::-webkit-scrollbar-thumb {
  background: #404040;
  border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
  background: #505050;
}
</style>
