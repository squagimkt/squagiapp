<template>
  <AppLayout>
    <Head :title="`Cores — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="colors">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <!-- Header with Title and New Button -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Gerenciar Cores</h1>
          <button
            @click="showModal = true"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors text-xs sm:text-sm font-medium flex-shrink-0"
          >
            Nova
          </button>
        </div>

        <!-- Colors List -->
        <div class="space-y-2 w-full overflow-x-hidden">
          <div v-if="colors.length === 0" class="text-center py-12 text-neutral-400">
            <p class="text-lg mb-4">Nenhuma cor adicionada ainda</p>
            <button
              @click="showModal = true"
              class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded text-sm font-medium transition-colors"
            >
              Adicionar Primeira Cor
            </button>
          </div>

          <div
            v-for="color in colors"
            :key="color.id"
            class="bg-neutral-900 border border-neutral-800 rounded-lg p-4 flex items-center gap-4 hover:border-neutral-700 transition-colors group"
          >
            <!-- Color Preview -->
            <div
              class="w-16 h-16 sm:w-20 sm:h-20 rounded-lg border-2 border-neutral-700 flex-shrink-0 cursor-pointer hover:border-neutral-600 transition-colors"
              :style="{ backgroundColor: color.color_code }"
              :title="`${color.color_code} - Clique para copiar`"
              @click="copyColorCode(color.color_code)"
            ></div>

            <!-- Color Code -->
            <div class="flex-1 min-w-0">
              <span
                class="font-mono text-base sm:text-lg text-white cursor-pointer hover:text-neutral-300 transition-colors"
                :title="`${color.color_code} - Clique para copiar`"
                @click="copyColorCode(color.color_code)"
              >
                {{ color.color_code }}
              </span>
            </div>

            <!-- Edit/Delete Buttons -->
            <div class="flex gap-2 flex-shrink-0">
              <button
                @click="startEdit(color)"
                class="p-2 sm:px-2 sm:py-1.5 text-neutral-300 hover:text-white transition-colors active:bg-neutral-800 rounded"
                title="Editar"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                </svg>
              </button>
              <button
                @click="deleteColor(color.id)"
                :disabled="loadingDelete[color.id]"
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
            class="bg-neutral-900 border border-neutral-800 rounded-lg p-6 w-full max-w-sm"
            @click.stop
          >
            <h2 class="text-lg font-semibold text-white mb-6">
              {{ editingId ? 'Editar Cor' : 'Adicionar Nova Cor' }}
            </h2>

            <div class="space-y-6">
              <!-- Color Picker -->
              <div class="flex justify-center">
                <input
                  v-model="formColor.color_code"
                  type="color"
                  class="w-32 h-32 rounded-lg cursor-pointer border-2 border-neutral-700 hover:border-neutral-600 transition-colors"
                />
              </div>

              <!-- Color Code Display -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Código HEX
                </label>
                <input
                  v-model="formColor.color_code"
                  type="text"
                  placeholder="#FF1493"
                  class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors uppercase font-mono text-center"
                />
                <p v-if="errors.color_code" class="mt-2 text-xs text-red-500">{{ errors.color_code }}</p>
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
                @click="saveColor"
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
  colors: {
    type: Array,
    default: () => [],
  },
})

const colors = ref(props.colors)
const showModal = ref(false)
const editingId = ref(null)

const formColor = ref({
  color_code: '#FF1493',
})

const loadingAdd = ref(false)
const loadingEdit = ref(false)
const loadingDelete = ref({})
const errors = ref({})

const startEdit = (color) => {
  editingId.value = color.id
  formColor.value = { ...color }
  errors.value = {}
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  editingId.value = null
  formColor.value = { color_code: '#FF1493' }
  errors.value = {}
}

const saveColor = async () => {
  if (!formColor.value.color_code) {
    errors.value = { color_code: 'O código da cor é obrigatório' }
    return
  }

  if (!isValidHex(formColor.value.color_code)) {
    errors.value = { color_code: 'Código HEX inválido. Use o formato #RRGGBB' }
    return
  }

  errors.value = {}

  try {
    if (editingId.value) {
      // Edit mode
      loadingEdit.value = true

      const response = await fetch(`/admin/companies/${props.company.id}/colors/${editingId.value}`, {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
        },
        body: JSON.stringify(formColor.value),
      })

      if (!response.ok) throw new Error('Erro na requisição')

      const data = await response.json()

      // Atualizar a cor no array local
      const index = colors.value.findIndex(c => c.id === editingId.value)
      if (index !== -1 && data.color) {
        colors.value[index] = data.color
      }

      toast.success('Cor atualizada com sucesso!')
      closeModal()
      loadingEdit.value = false
    } else {
      // Add mode
      loadingAdd.value = true

      const response = await fetch(`/admin/companies/${props.company.id}/colors`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
        },
        body: JSON.stringify(formColor.value),
      })

      if (!response.ok) throw new Error('Erro na requisição')

      const data = await response.json()

      // Adicionar a cor ao array local
      if (data.color) {
        colors.value.push(data.color)
      }

      toast.success('Cor adicionada com sucesso!')
      closeModal()
      loadingAdd.value = false
    }
  } catch (error) {
    errors.value = { color_code: 'Erro ao processar a cor' }
    toast.error(editingId.value ? 'Erro ao atualizar a cor' : 'Erro ao adicionar a cor')
    loadingAdd.value = false
    loadingEdit.value = false
  }
}

const deleteColor = async (colorId) => {
  if (!confirm('Tem certeza que deseja remover esta cor?')) return

  try {
    loadingDelete.value[colorId] = true

    const response = await fetch(`/admin/companies/${props.company.id}/colors/${colorId}`, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
      },
    })

    if (!response.ok) throw new Error('Erro na requisição')

    // Remover a cor do array local
    colors.value = colors.value.filter(c => c.id !== colorId)

    toast.success('Cor removida com sucesso!')
    loadingDelete.value[colorId] = false
  } catch (error) {
    toast.error('Erro ao remover a cor')
    loadingDelete.value[colorId] = false
  }
}

const isValidHex = (hex) => {
  return /^#[0-9A-F]{6}$/i.test(hex)
}

const copyColorCode = async (colorCode) => {
  try {
    await navigator.clipboard.writeText(colorCode)
    toast.success(`${colorCode} copiado!`)
  } catch (error) {
    toast.error('Erro ao copiar código da cor')
  }
}
</script>
