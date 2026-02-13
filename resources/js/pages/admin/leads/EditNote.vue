<template>
  <AppLayout>
    <Head :title="`Editar Nota — ${lead.first_name} ${lead.last_name}`" />
    <LeadLayout :lead="lead" current="notes">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <div class="bg-neutral-900 p-4 sm:p-6 rounded border border-neutral-700 w-full overflow-x-hidden">
          <h1 class="text-lg sm:text-xl font-semibold text-white mb-6">Editar Nota</h1>
          
          <form @submit.prevent="updateNote" class="space-y-4">
            <div>
              <label class="block">
                <span class="text-xs sm:text-sm text-neutral-400">Descrição</span>
                <textarea 
                  v-model="form.description"
                  class="mt-1 w-full px-3 sm:px-4 py-2 bg-neutral-800 border border-neutral-700 rounded text-white text-xs sm:text-sm box-border"
                  placeholder="Escreva sua nota..."
                  rows="6"
                  required
                />
                <span v-if="errors?.description" class="text-red-500 text-xs mt-1">{{ errors.description[0] }}</span>
              </label>
            </div>

            <div class="text-xs text-neutral-400">
              Atualizado em: {{ formatDateTime(note.updated_at) }}
            </div>

            <div class="flex gap-2 pt-4">
              <button 
                type="submit" 
                :disabled="processing"
                class="px-4 sm:px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-900 disabled:opacity-60 disabled:cursor-not-allowed text-white rounded transition text-xs sm:text-sm font-medium"
              >
                {{ processing ? 'Salvando...' : 'Atualizar' }}
              </button>
              <button 
                type="button" 
                @click="deleteNote" 
                :disabled="processing"
                class="px-4 sm:px-6 py-2 bg-red-600 hover:bg-red-700 disabled:bg-red-900 disabled:opacity-60 disabled:cursor-not-allowed text-white rounded transition text-xs sm:text-sm font-medium"
              >
                {{ processing ? 'Deletando...' : 'Deletar' }}
              </button>
            </div>
          </form>
        </div>
      </section>
    </LeadLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router, Link, usePage } from '@inertiajs/vue3'
import { defineAsyncComponent, ref } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const page = usePage()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const LeadLayout = defineAsyncComponent(() => import('@/components/LeadLayout.vue'))

const props = defineProps<{
  lead: any
  note: any
  errors?: any
}>()

const form = ref({
  description: props.note.description
})

// 🔐 Proteção contra duplicidade
const processing = ref(false)
const idempotency_key_update = ref<string>('')
const idempotency_key_delete = ref<string>('')

// 🔐 Helper: Gerar UUID v4 para idempotency_key
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
    const r = (Math.random() * 16) | 0
    const v = c === 'x' ? r : (r & 0x3) | 0x8
    return v.toString(16)
  })
}

function updateNote() {
  // 🔒 PROTEÇÃO 1: Bloquear múltiplos cliques
  if (processing.value === true) {
    console.warn('[Note] Requisição já em andamento - múltiplo clique ignorado')
    return
  }

  if (!form.value.description.trim()) {
    toast.error('Descrição é obrigatória')
    return
  }

  // 🔒 PROTEÇÃO 2: Desabilitar botão IMEDIATAMENTE
  processing.value = true

  // 🔐 PROTEÇÃO 3: Gerar idempotency_key UMA VEZ se não existir
  if (!idempotency_key_update.value) {
    idempotency_key_update.value = generateUUID()
    console.log('[Note Update] Idempotency key gerada:', idempotency_key_update.value)
  }

  router.put(`/admin/notes/${props.note.id}`, {
    description: form.value.description,
    idempotency_key: idempotency_key_update.value,
  }, {
    onSuccess: () => {
      toast.success('Nota atualizada com sucesso!')
      idempotency_key_update.value = '' // Reset para próxima ação
    },
    onError: () => {
      toast.error('Erro ao atualizar nota')
    },
    onFinish: () => {
      processing.value = false
    }
  })
}

function deleteNote() {
  // 🔒 PROTEÇÃO 1: Bloquear múltiplos cliques
  if (processing.value === true) {
    console.warn('[Note] Requisição já em andamento - múltiplo clique ignorado')
    return
  }

  if (confirm('Tem certeza que deseja deletar esta nota?')) {
    // 🔒 PROTEÇÃO 2: Desabilitar botão IMEDIATAMENTE
    processing.value = true

    // 🔐 PROTEÇÃO 3: Gerar idempotency_key UMA VEZ se não existir
    if (!idempotency_key_delete.value) {
      idempotency_key_delete.value = generateUUID()
      console.log('[Note Delete] Idempotency key gerada:', idempotency_key_delete.value)
    }

    router.delete(`/admin/notes/${props.note.id}`, {
      idempotency_key: idempotency_key_delete.value,
    }, {
      onError: () => {
        toast.error('Erro ao deletar nota')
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
    return `${dd}/${mm}/${yyyy}`
  } catch (e) {
    return '-'
  }
}
</script>
