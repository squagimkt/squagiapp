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
        <div class="flex-1 max-w-full overflow-hidden">

          <!-- Aba: Configuração -->
          <div v-show="activeTab === 'configuracao'" class="w-full bg-neutral-800 rounded-lg p-6 border border-neutral-700 mb-6">
            <h3 class="font-semibold text-neutral-100 mb-4">🖥️ Configuração do Servidor</h3>
            
            <!-- Opção 1: Via HTTP (Recomendado) -->
            <div class="mb-6">
              <h4 class="font-semibold text-neutral-100 mb-2 text-sm">✅ Opção 1: Via HTTP (Recomendado)</h4>
              <p class="text-sm text-neutral-400 mb-3">Use este comando se você não tem acesso SSH direto ao servidor:</p>
              
              <div class="relative">
                <div class="bg-neutral-900 border border-neutral-700 rounded-lg p-4 font-mono text-xs text-neutral-300 overflow-x-auto">
                  {{ cronCommandUrl }}
                </div>
                <button
                  @click="copyCronCommand(cronCommandUrl)"
                  class="absolute top-2 right-2 p-2 text-neutral-400 hover:text-white transition-colors duration-300"
                  title="Copiar para clipboard"
                >
                  <svg v-if="!copiedUrl" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"></path>
                  </svg>
                  <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 text-green-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                  </svg>
                </button>
              </div>
            </div>

            <!-- Opção 2: Via Shell Direto -->
            <div class="mb-6">
              <h4 class="font-semibold text-neutral-100 mb-2 text-sm">🔧 Opção 2: Via Shell (Se tem acesso SSH)</h4>
              <p class="text-sm text-neutral-400 mb-3">Use este comando se você tem acesso direto via SSH ao servidor:</p>
              
              <div class="relative">
                <div class="bg-neutral-900 border border-neutral-700 rounded-lg p-4 font-mono text-xs text-neutral-300 overflow-x-auto break-words whitespace-normal">
                  {{ cronCommandLocal }}
                </div>
                <button
                  @click="copyCronCommand(cronCommandLocal)"
                  class="absolute top-2 right-2 p-2 text-neutral-400 hover:text-white transition-colors duration-300"
                  title="Copiar para clipboard"
                >
                  <svg v-if="!copiedLocal" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75"></path>
                  </svg>
                  <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 text-green-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                  </svg>
                </button>
              </div>
            </div>
            
            <div class="mt-4 p-3 rounded-lg bg-neutral-900 text-xs text-neutral-300">
              <p class="font-semibold text-neutral-100 mb-2">📝 Como configurar:</p>
              <ol class="space-y-1 list-decimal list-inside">
                <li>Execute <code class="bg-neutral-800 px-2 py-1 rounded">crontab -e</code> no terminal do seu servidor</li>
                <li>Cole uma das linhas acima</li>
                <li>Salve (CTRL+X, depois Y, depois ENTER no nano)</li>
                <li>Confirme com <code class="bg-neutral-800 px-2 py-1 rounded">crontab -l</code></li>
              </ol>
              <p class="text-neutral-400 mt-3">💡 <strong>Nota:</strong> Os logs das execuções serão mantidos no arquivo <code class="bg-neutral-800 px-2 py-1 rounded">laravel.log</code> para auditoria e histórico.</p>
            </div>
          </div>

          <!-- Aba: Tarefas -->
          <div v-show="activeTab === 'tarefas'" class="w-full bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <h3 class="font-semibold text-neutral-100 mb-4">Tarefas Configuradas</h3>
            
            <div class="space-y-3">
              <!-- Despesas Recorrentes -->
              <div class="p-3 rounded-lg bg-neutral-900 border border-neutral-700">
                <div class="flex items-start justify-between">
                  <div>
                    <p class="font-semibold text-neutral-100">Gerar Despesas Recorrentes</p>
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
                    <p class="font-semibold text-neutral-100">Gerar Faturas Recorrentes</p>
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
                    <p class="font-semibold text-neutral-100">Cancelar Links Expirados (Asaas)</p>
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
                    <p class="font-semibold text-neutral-100">Atualizar Orçamentos Vencidos</p>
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
                    <p class="font-semibold text-neutral-100">Enviar Webhooks</p>
                    <p class="text-xs text-neutral-400 mt-1">Executa diariamente às 10:00 (SP)</p>
                    <p class="text-xs text-neutral-500 mt-1 font-mono">Commands: webhook:send-expiring-*</p>
                  </div>
                  <span class="px-2 py-1 bg-green-500/20 text-green-400 rounded text-xs font-semibold">Ativo</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Aba: Logs -->
          <div v-show="activeTab === 'logs'" class="w-full bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <div class="flex items-center justify-between mb-4">
              <h3 class="font-semibold text-neutral-100">Últimos Logs do Cron</h3>
            </div>
            
            <div v-if="cronLogs.length > 0" class="space-y-2 max-h-96 overflow-y-auto overflow-x-hidden">
              <div v-for="(log, idx) in cronLogs" :key="idx" class="text-xs bg-neutral-900 p-2 rounded border border-neutral-700 font-mono text-neutral-300 hover:bg-neutral-850 transition break-words whitespace-normal">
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
const copySuccess = ref(false)
const copiedUrl = ref(false)
const copiedLocal = ref(false)
const runSuccess = ref('')
const runError = ref('')
const currentTime = ref('')
const activeTab = ref<'configuracao' | 'tarefas' | 'logs'>('configuracao')

const cronCommandUrl = computed(() => (page.props as any).cronCommandUrl || '')
const cronCommandLocal = computed(() => (page.props as any).cronCommandLocal || '')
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

function copyCronCommand(command: string) {
  navigator.clipboard.writeText(command).then(() => {
    if (command.includes('wget')) {
      copiedUrl.value = true
      setTimeout(() => {
        copiedUrl.value = false
      }, 2000)
    } else {
      copiedLocal.value = true
      setTimeout(() => {
        copiedLocal.value = false
      }, 2000)
    }
    toast.success('Comando copiado!')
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
