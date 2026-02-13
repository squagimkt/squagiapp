<template>
  <AppLayout>
    <Head :title="`Notas — ${lead.first_name} ${lead.last_name}`" />
    <LeadLayout :lead="lead" current="notes">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Notas</h1>
          <button 
            @click="showAddNote = !showAddNote"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors text-xs sm:text-sm font-medium flex-shrink-0"
          >
            + Nova Nota
          </button>
        </div>

        <!-- Form para adicionar nova nota -->
        <div v-if="showAddNote" class="mb-4 sm:mb-6 bg-neutral-900 p-2 sm:p-3 md:p-4 rounded border border-neutral-700 w-full overflow-x-hidden">
          <h2 class="text-white font-semibold mb-4 text-xs sm:text-sm md:text-base">Nova Nota</h2>
          <form @submit.prevent="addNote" class="space-y-4 w-full">
            <div class="w-full">
              <label class="block w-full">
                <span class="text-xs sm:text-sm text-neutral-400">Descrição</span>
                <textarea 
                  v-model="newNote.description"
                  class="mt-1 w-full px-2 sm:px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white text-xs sm:text-sm box-border"
                  placeholder="Escreva sua nota..."
                  rows="4"
                  required
                />
              </label>
            </div>

            <div class="flex flex-col sm:flex-row gap-2 pt-2 sm:pt-4 w-full">
              <button type="submit" class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition text-xs sm:text-sm font-medium">
                Salvar
              </button>
              <button type="button" @click="showAddNote = false" class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600 transition text-xs sm:text-sm font-medium">
                Cancelar
              </button>
            </div>
          </form>
        </div>

        <!-- Lista de notas -->
        <div v-if="notes.length > 0" class="space-y-2 sm:space-y-3 md:space-y-4 w-full overflow-x-hidden">
          <template v-for="note in notes" :key="note.id">
            <div 
              @click="selectNote(note)"
              class="p-2 sm:p-3 md:p-4 rounded border transition bg-neutral-800 border-neutral-700 hover:border-neutral-600 hover:bg-neutral-750 cursor-pointer w-full overflow-x-hidden"
            >
              <div class="flex flex-col gap-2 mb-2 sm:mb-3 w-full">
                <p class="text-neutral-100 text-xs sm:text-sm md:text-base break-words w-full whitespace-pre-wrap">{{ note.description }}</p>
                <div v-if="note.task" class="flex items-center gap-2 text-xs">
                  <span class="px-2 py-1 rounded bg-blue-900/30 text-blue-300">📋 {{ note.task.title }}</span>
                </div>
              </div>
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-2 text-xs">
                <span class="text-neutral-400 break-words flex-1 min-w-0">
                  {{ formatDateTime(note.updated_at) }}
                </span>
              </div>
            </div>
          </template>
        </div>

        <!-- Modal de Edição -->
        <div v-if="selectedNote" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
          <div class="bg-neutral-800 border border-neutral-700 rounded p-4 sm:p-6 w-full max-w-sm mx-2 overflow-y-auto max-h-full">
            <h2 class="text-white font-semibold mb-4 text-sm sm:text-base">Editar Nota</h2>
            
            <form @submit.prevent="updateNote" class="space-y-4">
              <div>
                <label class="block">
                  <span class="text-xs sm:text-sm text-neutral-400">Descrição</span>
                  <textarea 
                    v-model="selectedNote.description"
                    class="mt-1 w-full px-2 sm:px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-white text-xs sm:text-sm box-border"
                    placeholder="Escreva sua nota..."
                    rows="4"
                    required
                  />
                </label>
              </div>

              <div class="text-xs text-neutral-400">
                Atualizado em: {{ formatDateTime(selectedNote.updated_at) }}
              </div>

              <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded transition text-xs sm:text-sm font-medium">
                  Atualizar
                </button>
                <button type="button" @click="deleteCurrentNote" class="flex-1 px-3 py-2 bg-red-600 hover:bg-red-700 text-white rounded transition text-xs sm:text-sm font-medium">
                  Deletar
                </button>
                <button type="button" @click="selectedNote = null" class="flex-1 px-3 py-2 bg-neutral-700 hover:bg-neutral-600 text-white rounded transition text-xs sm:text-sm font-medium">
                  Cancelar
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Mensagem vazia -->
        <div v-else class="text-center py-6 sm:py-8 md:py-12 px-2 sm:px-4" :style="{ background: '#1a1a1a', border: '1px solid #3a3a3a', borderRadius: '0.5rem' }">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-neutral-600 mx-auto mb-2 sm:mb-4"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.566.034-1.08.16-1.123.08-1.131.094-1.976 1.057-1.976 2.192V15.75M4.5 6.75h.75m0 0h.008v.008H5.25V6.75Zm0 2.25h.75m0 0h.008v.008H5.25V9Zm0 2.25h.75m0 0h.008v.008H5.25v-.008Z" /></svg>
          <h3 class="text-sm sm:text-base md:text-lg font-medium text-neutral-300 mb-1 sm:mb-2">Sem notas</h3>
          <p class="text-xs sm:text-sm text-neutral-500">Crie uma nova nota para acompanhar este lead</p>
        </div>
      </section>
    </LeadLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3'
import { defineAsyncComponent, ref, onMounted } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const page = usePage()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const LeadLayout = defineAsyncComponent(() => import('@/components/LeadLayout.vue'))

const props = defineProps<{
  lead: any
  notes?: any[]
}>()

const showAddNote = ref(false)
const notes = ref<any[]>(props.notes || [])
const selectedNote = ref<any>(null)

const newNote = ref({
  description: ''
})

onMounted(() => {
  notes.value = props.notes || []
})

function addNote() {
  if (!newNote.value.description.trim()) {
    toast.error('Descrição é obrigatória')
    return
  }

  router.post(`/admin/leads/${props.lead.id}/notes`, {
    description: newNote.value.description,
  }, {
    onSuccess: (page) => {
      toast.success('Nota adicionada com sucesso!')
      
      // Atualizar a lista de notas com os dados do servidor
      if (page.props.notes) {
        notes.value = page.props.notes
      }
      
      // Reset form
      newNote.value = {
        description: ''
      }
      showAddNote.value = false
    },
    onError: () => {
      toast.error('Erro ao adicionar nota')
    }
  })
}

function selectNote(note: any) {
  selectedNote.value = { ...note }
}

function updateNote() {
  if (!selectedNote.value?.description.trim()) {
    toast.error('Descrição é obrigatória')
    return
  }

  router.put(`/admin/notes/${selectedNote.value.id}`, {
    description: selectedNote.value.description,
  }, {
    onSuccess: (page) => {
      toast.success('Nota atualizada com sucesso!')
      
      if (page.props.notes) {
        notes.value = page.props.notes
      }
      
      selectedNote.value = null
    },
    onError: () => {
      toast.error('Erro ao atualizar nota')
    }
  })
}

function deleteCurrentNote() {
  if (selectedNote.value && confirm('Tem certeza que deseja deletar esta nota?')) {
    router.delete(`/admin/notes/${selectedNote.value.id}`, {
      onSuccess: () => {
        toast.success('Nota deletada com sucesso!')
        notes.value = notes.value.filter(n => n.id !== selectedNote.value.id)
        selectedNote.value = null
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
