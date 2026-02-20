<template>
  <AppLayout>
    <Head :title="`Fontes — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="fonts">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <!-- Header with Title and New Button -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Gerenciar Fontes</h1>
          <button
            @click="showModal = true"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors text-xs sm:text-sm font-medium flex-shrink-0"
          >
            Nova
          </button>
        </div>

        <!-- Fonts List -->
        <div class="space-y-2 w-full overflow-x-hidden">
          <div v-if="fonts.length === 0" class="text-center py-12 text-neutral-400">
            <p class="text-lg mb-4">Nenhuma fonte adicionada ainda</p>
            <button
              @click="showModal = true"
              class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded text-sm font-medium transition-colors"
            >
              Adicionar Primeira Fonte
            </button>
          </div>

          <div
            v-for="font in fonts"
            :key="font.id"
            class="bg-neutral-900 border border-neutral-800 rounded-lg p-4 flex items-center gap-4 hover:border-neutral-700 transition-colors group"
          >
            <!-- Font Name -->
            <div class="flex-1 min-w-0">
              <p class="font-semibold text-base sm:text-lg text-white truncate">
                {{ font.name }}
              </p>
              <a
                v-if="font.font_link"
                :href="font.font_link"
                target="_blank"
                rel="noopener noreferrer"
                class="text-xs sm:text-sm text-blue-400 hover:text-blue-300 truncate mt-1 inline-block transition-colors"
              >
                {{ font.font_link }}
              </a>
              <p v-else class="text-xs sm:text-sm text-neutral-500 italic mt-1">
                Sem link definido
              </p>
            </div>

            <!-- Edit/Delete Buttons -->
            <div class="flex gap-2 flex-shrink-0">
              <button
                @click="startEdit(font)"
                class="p-2 sm:px-2 sm:py-1.5 text-neutral-300 hover:text-white transition-colors active:bg-neutral-800 rounded"
                title="Editar"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                </svg>
              </button>
              <button
                @click="deleteFont(font.id)"
                :disabled="loadingDelete[font.id]"
                class="p-2 sm:px-2 sm:py-1.5 text-neutral-300 hover:text-red-400 transition-colors active:bg-neutral-800 rounded disabled:opacity-50 disabled:cursor-not-allowed"
                title="Deletar"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
          </div>
        </div>

        <!-- Add/Edit Modal -->
        <div
          v-if="showModal"
          class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
          @click.self="closeModal"
        >
          <div
            class="bg-neutral-900 border border-neutral-800 rounded-lg p-6 w-full max-w-2xl"
            @click.stop
          >
            <h2 class="text-lg font-semibold text-white mb-6">
              {{ editingId ? 'Editar Fonte' : 'Adicionar Nova Fonte' }}
            </h2>

            <div class="space-y-4">
              <!-- Font Name -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Nome da Fonte *
                </label>
                <input
                  v-model="formFont.name"
                  type="text"
                  placeholder="Ex: Montserrat, Playfair Display"
                  class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
                />
                <p v-if="errors.name" class="mt-2 text-xs text-red-500">{{ errors.name }}</p>
              </div>

              <!-- Font Link -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Link da Fonte (opcional)
                </label>
                <input
                  v-model="formFont.font_link"
                  type="url"
                  placeholder="Ex: https://fonts.googleapis.com/css2?family=Montserrat"
                  class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
                />
                <p v-if="errors.font_link" class="mt-2 text-xs text-red-500">{{ errors.font_link }}</p>
                <p class="mt-1 text-xs text-neutral-400">
                  Cole aqui o link CDN da fonte (Google Fonts, etc). Deixe em branco se não souber o link.
                </p>
              </div>
            </div>

            <!-- Modal Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 mt-8 pt-6 border-t border-neutral-700">
              <button
                @click="closeModal"
                :disabled="loadingAdd || loadingEdit"
                class="w-full sm:flex-1 px-4 py-2 bg-neutral-800 hover:bg-neutral-700 disabled:bg-neutral-900 text-neutral-300 rounded transition-colors text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Cancelar
              </button>
              <button
                @click="saveFont"
                :disabled="loadingAdd || loadingEdit"
                class="w-full sm:flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-900 text-white rounded transition-colors text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ editingId ? (loadingEdit ? 'Salvando...' : 'Salvar') : (loadingAdd ? 'Adicionando...' : 'Adicionar') }}
              </button>
            </div>
          </div>
        </div>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'
import AppLayout from '@/Layouts/AppLayout.vue'
import CompanyLayout from '@/Components/CompanyLayout.vue'

const toast = useToast()

const props = defineProps({
  company: {
    type: Object,
    required: true,
  },
  fonts: {
    type: Array,
    default: () => [],
  },
})

const fonts = ref(props.fonts)
const showModal = ref(false)
const editingId = ref(null)

const formFont = ref({
  name: '',
  font_link: '',
})

const loadingAdd = ref(false)
const loadingEdit = ref(false)
const loadingDelete = ref({})
const errors = ref({})

const startEdit = (font) => {
  editingId.value = font.id
  formFont.value = { ...font }
  errors.value = {}
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  editingId.value = null
  formFont.value = { name: '', font_link: '' }
  errors.value = {}
}

const saveFont = async () => {
  if (!formFont.value.name || !formFont.value.name.trim()) {
    errors.value = { name: 'O nome da fonte é obrigatório' }
    return
  }

  errors.value = {}

  try {
    if (editingId.value) {
      // Edit mode
      loadingEdit.value = true

      const response = await fetch(`/admin/companies/${props.company.id}/fonts/${editingId.value}`, {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
        },
        body: JSON.stringify(formFont.value),
      })

      if (!response.ok) throw new Error('Erro na requisição')

      const data = await response.json()

      // Atualizar a fonte no array local
      const index = fonts.value.findIndex(f => f.id === editingId.value)
      if (index !== -1 && data.font) {
        fonts.value[index] = data.font
      }

      toast.success('Fonte atualizada com sucesso!')
      closeModal()
      loadingEdit.value = false
    } else {
      // Add mode
      loadingAdd.value = true

      const response = await fetch(`/admin/companies/${props.company.id}/fonts`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
        },
        body: JSON.stringify(formFont.value),
      })

      if (!response.ok) throw new Error('Erro na requisição')

      const data = await response.json()

      // Adicionar a fonte ao array local
      if (data.font) {
        fonts.value.push(data.font)
      }

      toast.success('Fonte adicionada com sucesso!')
      closeModal()
      loadingAdd.value = false
    }
  } catch (error) {
    errors.value = { name: 'Erro ao processar a fonte' }
    toast.error(editingId.value ? 'Erro ao atualizar a fonte' : 'Erro ao adicionar a fonte')
    loadingAdd.value = false
    loadingEdit.value = false
  }
}

const deleteFont = async (fontId) => {
  if (!confirm('Tem certeza que deseja remover esta fonte?')) return

  try {
    loadingDelete.value[fontId] = true

    const response = await fetch(`/admin/companies/${props.company.id}/fonts/${fontId}`, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
      },
    })

    if (!response.ok) throw new Error('Erro na requisição')

    // Remover a fonte do array local
    fonts.value = fonts.value.filter(f => f.id !== fontId)

    toast.success('Fonte removida com sucesso!')
    loadingDelete.value[fontId] = false
  } catch (error) {
    toast.error('Erro ao remover a fonte')
    loadingDelete.value[fontId] = false
  }
}
</script>
