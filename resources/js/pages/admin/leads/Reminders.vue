<template>
  <AppLayout>
    <Head :title="`Lembretes — ${lead.first_name} ${lead.last_name}`" />
    <LeadLayout :lead="lead" :invoices="invoices" current="reminders" @delete="deleteLead">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Lembretes</h1>
          <button 
            v-if="!lead.converted"
            @click="showAddReminder = !showAddReminder"
            :disabled="processing"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-white hover:bg-neutral-100 disabled:bg-neutral-400 disabled:opacity-60 disabled:cursor-not-allowed text-black rounded cursor-pointer transition-colors text-xs sm:text-sm font-medium flex-shrink-0"
          >
            Novo
          </button>
          <div v-else class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-green-900/30 border border-green-500 text-green-400 rounded text-xs sm:text-sm font-medium">
            ✓ Lead convertido
          </div>
        </div>

        <!-- Form para adicionar novo lembrete -->
        <div v-if="showAddReminder && !lead.converted" class="mb-4 sm:mb-6 bg-neutral-900 p-2 sm:p-3 md:p-4 rounded border border-neutral-700 w-full overflow-x-hidden">
          <h2 class="text-white font-semibold mb-4 text-xs sm:text-sm md:text-base">Novo Lembrete</h2>
          <form @submit.prevent="addReminder" class="space-y-4 w-full">
            <div class="w-full">
              <label class="block w-full">
                <span class="text-xs sm:text-sm text-neutral-400">Descrição</span>
                <textarea 
                  v-model="newReminder.description"
                  class="mt-1 w-full px-2 sm:px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white text-xs sm:text-sm box-border"
                  placeholder="Descreva o lembrete..."
                  rows="3"
                  required
                />
              </label>
            </div>

            <div class="w-full">
              <label class="block w-full">
                <span class="text-xs sm:text-sm text-neutral-400">Data e Hora</span>
                <input 
                  v-model="newReminder.reminder_datetime"
                  type="datetime-local" 
                  class="mt-1 w-full px-2 sm:px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white text-xs sm:text-sm box-border"
                  required
                />
              </label>
            </div>

            <div class="flex flex-col sm:flex-row gap-2 pt-2 sm:pt-4 w-full">
              <button 
                type="submit" 
                :disabled="processing"
                class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:bg-blue-900 disabled:opacity-60 disabled:cursor-not-allowed transition text-xs sm:text-sm font-medium"
              >
                {{ processing ? 'Salvando...' : 'Salvar Lembrete' }}
              </button>
              <button 
                type="button" 
                @click="showAddReminder = false"
                :disabled="processing"
                class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600 disabled:opacity-60 disabled:cursor-not-allowed transition text-xs sm:text-sm font-medium"
              >
                Cancelar
              </button>
            </div>
          </form>
        </div>

        <!-- Lista de lembretes -->
        <div v-if="reminders.length > 0" class="space-y-2 sm:space-y-3 md:space-y-4 w-full overflow-x-hidden">
          <template v-for="reminder in reminders" :key="reminder.id">
            <Link
              v-if="!reminder.sent && !lead.converted"
              :href="`/admin/reminders/${reminder.id}/edit`"
              class="block no-underline w-full"
            >
              <div 
                class="p-2 sm:p-3 md:p-4 rounded border transition cursor-pointer hover:shadow-lg bg-neutral-800 border-neutral-700 hover:border-neutral-600 w-full overflow-x-hidden"
              >
                <div class="flex flex-col gap-2 mb-2 sm:mb-3 w-full">
                  <p class="text-neutral-100 text-xs sm:text-sm md:text-base break-words w-full">{{ reminder.description }}</p>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-2 text-xs">
                  <span class="text-neutral-400 break-words flex-1 min-w-0">{{ formatDateTime(reminder.reminder_datetime) }}</span>
                  <span class="px-2 sm:px-3 py-1 rounded text-xs font-semibold bg-neutral-700 text-neutral-300 whitespace-nowrap flex-shrink-0">
                    {{ reminder.sent ? 'Notificado' : 'Pendente' }}
                  </span>
                </div>
              </div>
            </Link>
            <div
              v-else-if="!reminder.sent && lead.converted"
              class="p-2 sm:p-3 md:p-4 rounded border transition cursor-not-allowed opacity-60 bg-neutral-800 border-neutral-700 w-full overflow-x-hidden"
            >
              <div class="flex flex-col gap-2 mb-2 sm:mb-3 w-full">
                <p class="text-neutral-100 text-xs sm:text-sm md:text-base break-words w-full">{{ reminder.description }}</p>
              </div>
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-2 text-xs">
                <span class="text-neutral-400 break-words flex-1 min-w-0">{{ formatDateTime(reminder.reminder_datetime) }}</span>
                <span class="px-2 sm:px-3 py-1 rounded text-xs font-semibold bg-neutral-700 text-neutral-300 whitespace-nowrap flex-shrink-0">
                  {{ reminder.sent ? 'Notificado' : 'Pendente' }}
                </span>
              </div>
            </div>
            <div
              v-else
              class="p-2 sm:p-3 md:p-4 rounded border transition bg-green-900/20 border-green-700 w-full overflow-x-hidden"
            >
              <div class="flex flex-col gap-2 mb-2 sm:mb-3 w-full">
                <p class="text-neutral-100 text-xs sm:text-sm md:text-base break-words w-full">{{ reminder.description }}</p>
              </div>
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-2 text-xs">
                <span class="text-neutral-400 break-words flex-1 min-w-0">{{ formatDateTime(reminder.reminder_datetime) }}</span>
                <span class="px-2 sm:px-3 py-1 rounded text-xs font-semibold bg-green-700 text-green-50 whitespace-nowrap flex-shrink-0">
                  {{ reminder.sent ? 'Notificado' : 'Pendente' }}
                </span>
              </div>
            </div>
          </template>
        </div>

        <!-- Mensagem vazia -->
        <div v-else class="text-center py-6 sm:py-8 md:py-12 px-2 sm:px-4" :style="{ background: '#1a1a1a', border: '1px solid #3a3a3a', borderRadius: '0.5rem' }">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-neutral-600 mx-auto mb-2 sm:mb-4"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 0 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 0 2.688 6.062M9 19.5a3 3 0 1 1 6 0M9 19.5a3 3 0 0 0 6 0" /></svg>
          <h3 class="text-sm sm:text-base md:text-lg font-medium text-neutral-300 mb-1 sm:mb-2">Sem lembretes</h3>
          <p class="text-xs sm:text-sm text-neutral-500">Crie um novo lembrete para acompanhar este lead</p>
        </div>

        <!-- Delete Confirmation Dialog -->
        <div v-if="showDeleteConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
          <div class="bg-neutral-800 border border-neutral-700 rounded p-6 w-full max-w-sm">
            <h3 class="text-lg font-semibold text-white mb-4">Confirmar Exclusão</h3>
            <p v-if="!lead.converted" class="text-neutral-300 mb-6">Tem certeza que deseja deletar este lead? Todas as estimativas, faturas, lembretes e notas serão deletadas. Esta ação não pode ser desfeita.</p>
            <p v-else class="text-neutral-300 mb-6">Este lead foi convertido em cliente e não pode ser deletado.</p>
            <div class="flex gap-2 justify-end">
              <button @click="showDeleteConfirm = false" class="px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600">
                Fechar
              </button>
              <button v-if="!lead.converted" @click="confirmDelete" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                Deletar
              </button>
            </div>
          </div>
        </div>
      </section>
    </LeadLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router, usePage, Link } from '@inertiajs/vue3'
import { defineAsyncComponent, ref, onMounted } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const page = usePage()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const LeadLayout = defineAsyncComponent(() => import('@/components/LeadLayout.vue'))

const props = defineProps<{
  lead: any
  reminders?: any[]
  invoices?: any[]
}>()

const showAddReminder = ref(false)
const showDeleteConfirm = ref(false)
const reminders = ref<any[]>(props.reminders || [])

// 🔐 Proteção contra duplicidade
const processing = ref(false)
const idempotency_key = ref<string>('')
const idempotency_key_delete = ref<string>('')

// 🔐 Helper: Gerar UUID v4 para idempotency_key
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
    const r = (Math.random() * 16) | 0
    const v = c === 'x' ? r : (r & 0x3) | 0x8
    return v.toString(16)
  })
}

// Função para obter data/hora atual no formato ISO string sem segundos
function getDefaultDateTime(): string {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  const hours = String(now.getHours()).padStart(2, '0')
  const minutes = String(now.getMinutes()).padStart(2, '0')
  
  return `${year}-${month}-${day}T${hours}:${minutes}`
}

const newReminder = ref({
  description: '',
  reminder_datetime: getDefaultDateTime()
})

onMounted(() => {
  reminders.value = props.reminders || []
})

function addReminder() {
  // 🔒 PROTEÇÃO 1: Bloquear múltiplos cliques
  if (processing.value === true) {
    console.warn('[Reminder] Requisição já em andamento - múltiplo clique ignorado')
    return
  }

  if (!newReminder.value.description || !newReminder.value.reminder_datetime) {
    toast.error('Descrição e data/hora são obrigatórias')
    return
  }

  // 🔒 PROTEÇÃO 2: Desabilitar botão IMEDIATAMENTE
  processing.value = true

  // 🔐 PROTEÇÃO 3: Gerar idempotency_key UMA VEZ se não existir
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
    console.log('[Reminder Create] Idempotency key gerada:', idempotency_key.value)
  }

  router.post(`/admin/leads/${props.lead.id}/reminders`, {
    description: newReminder.value.description,
    reminder_datetime: newReminder.value.reminder_datetime,
    sent: false,
    idempotency_key: idempotency_key.value,
  }, {
    onSuccess: (page) => {
      toast.success('Lembrete adicionado com sucesso!')
      
      // Atualizar a lista de reminders com os dados do servidor
      if (page.props.reminders) {
        reminders.value = page.props.reminders
      }
      
      // Reset form com data/hora atual
      newReminder.value = {
        description: '',
        reminder_datetime: getDefaultDateTime()
      }
      showAddReminder.value = false
      idempotency_key.value = '' // Reset para próxima ação
    },
    onError: () => {
      toast.error('Erro ao adicionar lembrete')
    },
    onFinish: () => {
      processing.value = false
    }
  })
}

function deleteReminder(id: number) {
  // 🔒 PROTEÇÃO 1: Bloquear múltiplos cliques
  if (processing.value === true) {
    console.warn('[Reminder] Requisição já em andamento - múltiplo clique ignorado')
    return
  }

  if (confirm('Tem certeza que deseja deletar este lembrete?')) {
    // 🔒 PROTEÇÃO 2: Desabilitar botão IMEDIATAMENTE
    processing.value = true

    // 🔐 PROTEÇÃO 3: Gerar idempotency_key UMA VEZ se não existir
    if (!idempotency_key_delete.value) {
      idempotency_key_delete.value = generateUUID()
      console.log('[Reminder Delete] Idempotency key gerada:', idempotency_key_delete.value)
    }

    router.delete(`/admin/reminders/${id}`, {
      idempotency_key: idempotency_key_delete.value,
    }, {
      onSuccess: () => {
        toast.success('Lembrete deletado com sucesso!')
        reminders.value = reminders.value.filter(r => r.id !== id)
        idempotency_key_delete.value = '' // Reset para próxima ação
      },
      onError: () => {
        toast.error('Erro ao deletar lembrete')
      },
      onFinish: () => {
        processing.value = false
      }
    })
  }
}

function formatDateTime(datetime: string): string {
  if (!datetime) return '-'
  try {
    const d = new Date(datetime)
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yyyy = d.getFullYear()
    const hh = String(d.getHours()).padStart(2, '0')
    const min = String(d.getMinutes()).padStart(2, '0')
    return `${dd}/${mm}/${yyyy} às ${hh}:${min}`
  } catch (e) {
    return '-'
  }
}

function deleteLead() {
  showDeleteConfirm.value = true
}

function confirmDelete() {
  router.delete(`/admin/leads/${props.lead.id}`, {
    onSuccess: () => {
      toast.success('Lead deletado com sucesso!')
      router.visit('/admin/leads')
    },
    onError: () => {
      toast.error('Erro ao deletar lead')
      showDeleteConfirm.value = false
    }
  })
}
</script>
