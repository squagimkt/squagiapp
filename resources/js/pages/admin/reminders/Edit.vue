<template>
  <AppLayout>
    <Head :title="`Editar Lembrete — ${lead.first_name} ${lead.last_name}`" />
    <LeadLayout :lead="lead" current="reminders">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Editar Lembrete</h1>
          <Link 
            :href="`/admin/leads/${lead.id}/reminders`"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600 transition no-underline text-center text-xs sm:text-sm font-medium flex-shrink-0"
          >
            ← Voltar
          </Link>
        </div>

        <div class="bg-neutral-900 p-2 sm:p-3 md:p-6 rounded border border-neutral-700 w-full overflow-x-hidden">
          <form @submit.prevent="updateReminder" class="space-y-4 w-full">
            <div class="w-full">
              <label class="block w-full">
                <span class="text-xs sm:text-sm text-neutral-400">Descrição</span>
                <textarea 
                  v-model="form.description"
                  :disabled="reminder.sent"
                  class="mt-1 w-full px-2 sm:px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed text-xs sm:text-sm box-border"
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
                  v-model="form.reminder_datetime"
                  :disabled="reminder.sent"
                  type="datetime-local" 
                  class="mt-1 w-full px-2 sm:px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed text-xs sm:text-sm box-border"
                  required
                />
              </label>
            </div>

            <div v-if="reminder.sent" class="p-2 sm:p-3 md:p-4 bg-green-900/20 border border-green-700 rounded w-full">
              <p class="text-green-300 text-xs sm:text-sm">
                ✓ Este lembrete já foi notificado e não pode ser editado.
              </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-2 pt-2 sm:pt-4 w-full">
              <button 
                v-if="!reminder.sent"
                type="submit" 
                class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition text-xs sm:text-sm font-medium"
              >
                Salvar Alterações
              </button>
              <button 
                type="button"
                @click="deleteReminder"
                class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition text-xs sm:text-sm font-medium sm:ml-auto"
              >
                Deletar Lembrete
              </button>
            </div>
          </form>
        </div>
      </section>
    </LeadLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router, Link } from '@inertiajs/vue3'
import { defineAsyncComponent, ref } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const LeadLayout = defineAsyncComponent(() => import('@/components/LeadLayout.vue'))

const props = defineProps<{
  lead: any
  reminder: any
}>()

const form = ref({
  description: props.reminder.description,
  reminder_datetime: formatDateTimeForInput(props.reminder.reminder_datetime)
})

function formatDateTimeForInput(datetime: string): string {
  if (!datetime) return ''
  try {
    const d = new Date(datetime)
    const year = d.getFullYear()
    const month = String(d.getMonth() + 1).padStart(2, '0')
    const day = String(d.getDate()).padStart(2, '0')
    const hours = String(d.getHours()).padStart(2, '0')
    const minutes = String(d.getMinutes()).padStart(2, '0')
    return `${year}-${month}-${day}T${hours}:${minutes}`
  } catch (e) {
    return ''
  }
}

function updateReminder() {
  if (props.reminder.sent) {
    toast.error('Este lembrete já foi notificado e não pode ser editado')
    return
  }

  if (!form.value.description || !form.value.reminder_datetime) {
    toast.error('Descrição e data/hora são obrigatórias')
    return
  }

  router.put(`/admin/reminders/${props.reminder.id}`, {
    description: form.value.description,
    reminder_datetime: form.value.reminder_datetime
  }, {
    onSuccess: () => {
      toast.success('Lembrete atualizado com sucesso!')
      router.visit(`/admin/leads/${props.lead.id}/reminders`)
    },
    onError: () => {
      toast.error('Erro ao atualizar lembrete')
    }
  })
}

function deleteReminder() {
  if (confirm('Tem certeza que deseja deletar este lembrete?')) {
    router.delete(`/admin/reminders/${props.reminder.id}`, {
      onSuccess: () => {
        toast.success('Lembrete deletado com sucesso!')
        router.visit(`/admin/leads/${props.lead.id}/reminders`)
      },
      onError: () => {
        toast.error('Erro ao deletar lembrete')
      }
    })
  }
}
</script>
