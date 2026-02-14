<template>
  <AppLayout>
    <Head :title="`Editar Nota`" />
    <LeadLayout v-if="lead" :lead="lead" current="notes">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Editar Nota</h1>
          <Link 
            :href="`/admin/leads/${lead.id}/notes`"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600 transition no-underline text-center text-xs sm:text-sm font-medium flex-shrink-0"
          >
            ← Voltar
          </Link>
        </div>

        <div class="bg-neutral-900 p-2 sm:p-3 md:p-6 rounded border border-neutral-700 w-full overflow-x-hidden">
          <form @submit.prevent="updateNote" class="space-y-4 w-full">
            <div class="w-full">
              <label class="block w-full">
                <span class="text-xs sm:text-sm text-neutral-400">Descrição</span>
                <textarea 
                  v-model="form.description"
                  class="mt-1 w-full px-2 sm:px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white text-xs sm:text-sm box-border"
                  placeholder="Escreva sua nota..."
                  rows="6"
                  required
                />
              </label>
            </div>

            <div class="text-xs text-neutral-400">
              Atualizado em: {{ formatDateTime(note.updated_at) }}
            </div>

            <div class="flex flex-col sm:flex-row gap-2 pt-4 w-full">
              <button 
                type="submit" 
                :disabled="processing"
                class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-900 disabled:opacity-60 disabled:cursor-not-allowed text-white rounded transition text-xs sm:text-sm font-medium"
              >
                {{ processing ? 'Salvando...' : 'Atualizar' }}
              </button>
              <button 
                type="button" 
                @click="deleteNote" 
                :disabled="processing"
                class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-red-600 hover:bg-red-700 disabled:bg-red-900 disabled:opacity-60 disabled:cursor-not-allowed text-white rounded transition text-xs sm:text-sm font-medium"
              >
                {{ processing ? 'Deletando...' : 'Deletar' }}
              </button>
            </div>
          </form>
        </div>
        </section>
    </LeadLayout>
    <CompanyLayout v-else-if="company" :company="company" current="notes">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Editar Nota</h1>
          <Link 
            :href="`/admin/companies/${company.id}/notes`"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600 transition no-underline text-center text-xs sm:text-sm font-medium flex-shrink-0"
          >
            ← Voltar
          </Link>
        </div>

        <div class="bg-neutral-900 p-2 sm:p-3 md:p-6 rounded border border-neutral-700 w-full overflow-x-hidden">
          <form @submit.prevent="updateNote" class="space-y-4 w-full">
            <div class="w-full">
              <label class="block w-full">
                <span class="text-xs sm:text-sm text-neutral-400">Descrição</span>
                <textarea 
                  v-model="form.description"
                  class="mt-1 w-full px-2 sm:px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white text-xs sm:text-sm box-border"
                  placeholder="Escreva sua nota..."
                  rows="6"
                  required
                />
              </label>
            </div>

            <div class="text-xs text-neutral-400">
              Atualizado em: {{ formatDateTime(note.updated_at) }}
            </div>

            <div class="flex flex-col sm:flex-row gap-2 pt-4 w-full">
              <button 
                type="submit" 
                :disabled="processing"
                class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-900 disabled:opacity-60 disabled:cursor-not-allowed text-white rounded transition text-xs sm:text-sm font-medium"
              >
                {{ processing ? 'Salvando...' : 'Atualizar' }}
              </button>
              <button 
                type="button" 
                @click="deleteNote" 
                :disabled="processing"
                class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-red-600 hover:bg-red-700 disabled:bg-red-900 disabled:opacity-60 disabled:cursor-not-allowed text-white rounded transition text-xs sm:text-sm font-medium"
              >
                {{ processing ? 'Deletando...' : 'Deletar' }}
              </button>
            </div>
          </form>
        </div>
        </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router, Link } from '@inertiajs/vue3'
import { defineAsyncComponent, ref } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const LeadLayout = defineAsyncComponent(() => import('@/components/LeadLayout.vue'))
const CompanyLayout = defineAsyncComponent(() => import('@/components/CompanyLayout.vue'))

const props = defineProps<{
  lead?: any
  company?: any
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
      const backUrl = props.lead 
        ? `/admin/leads/${props.lead.id}/notes`
        : `/admin/companies/${props.company.id}/notes`
      router.visit(backUrl)
      idempotency_key_update.value = '' // Reset para próxima ação
    },
    onError: () => {
      toast.error('Erro ao atualizar nota')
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

    // Usar fetch em vez de router.delete para receber JSON
    fetch(`/admin/notes/${props.note.id}`, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify({
        idempotency_key: idempotency_key_delete.value,
      })
    })
      .then((response) => {
        if (!response.ok) throw new Error('Erro ao deletar nota')
        return response.json()
      })
      .then((data) => {
        toast.success('Nota deletada com sucesso!')
        const backUrl = props.lead 
          ? `/admin/leads/${props.lead.id}/notes`
          : `/admin/companies/${props.company.id}/notes`
        // Redirecionar usando window.location após delay para garantir que a toast apareça
        setTimeout(() => {
          window.location.href = backUrl
        }, 500)
      })
      .catch((error) => {
        console.error('Erro ao deletar nota:', error)
        toast.error('Erro ao deletar nota')
        processing.value = false
      })
  }
}
</script>
