<template>
  <AppLayout>
    <Head :title="`Editar Nota — ${lead.first_name} ${lead.last_name}`" />
    <LeadLayout :lead="lead" current="notes">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <div class="mb-4 sm:mb-6">
          <Link href="/admin/leads/kanban" class="text-white hover:text-neutral-300 transition mb-4 inline-block">
            ← Voltar
          </Link>
        </div>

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
              <button type="submit" class="px-4 sm:px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded transition text-xs sm:text-sm font-medium">
                Atualizar
              </button>
              <button type="button" @click="deleteNote" class="px-4 sm:px-6 py-2 bg-red-600 hover:bg-red-700 text-white rounded transition text-xs sm:text-sm font-medium">
                Deletar
              </button>
              <Link href="/admin/leads/kanban" class="px-4 sm:px-6 py-2 bg-neutral-700 hover:bg-neutral-600 text-white rounded transition text-xs sm:text-sm font-medium">
                Cancelar
              </Link>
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

function updateNote() {
  if (!form.value.description.trim()) {
    toast.error('Descrição é obrigatória')
    return
  }

  router.put(`/admin/notes/${props.note.id}`, {
    description: form.value.description,
  }, {
    onSuccess: () => {
      toast.success('Nota atualizada com sucesso!')
      router.visit(`/admin/leads/${props.lead.id}/notes`)
    },
    onError: () => {
      toast.error('Erro ao atualizar nota')
    }
  })
}

function deleteNote() {
  if (confirm('Tem certeza que deseja deletar esta nota?')) {
    router.delete(`/admin/notes/${props.note.id}`, {
      onSuccess: () => {
        toast.success('Nota deletada com sucesso!')
        router.visit(`/admin/leads/${props.lead.id}/notes`)
      },
      onError: () => {
        toast.error('Erro ao deletar nota')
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
</script>
