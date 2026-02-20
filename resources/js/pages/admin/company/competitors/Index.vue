<template>
  <AppLayout>
    <Head :title="`Concorrentes — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="competitors">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <!-- Header with Title and New Button -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Concorrentes</h1>
          <button
            @click="showModal = true"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors text-xs sm:text-sm font-medium flex-shrink-0"
          >
            Novo
          </button>
        </div>

        <!-- Competitors List -->
        <div class="space-y-2 w-full overflow-x-hidden">
          <div v-if="competitors.length === 0" class="text-center py-12 text-neutral-400">
            <p class="text-lg mb-4">Nenhum concorrente adicionado ainda</p>
            <button
              @click="showModal = true"
              class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded text-sm font-medium transition-colors"
            >
              Adicionar Primeiro Concorrente
            </button>
          </div>

          <div
            v-for="competitor in competitors"
            :key="competitor.id"
            class="bg-neutral-900 border border-neutral-800 rounded-lg p-4 hover:border-neutral-700 transition-colors group"
          >
            <!-- Header with Name and Actions -->
            <div class="flex items-center justify-between mb-3">
              <p class="font-semibold text-base sm:text-lg text-white truncate">
                {{ competitor.name }}
              </p>

              <!-- Edit/Delete Buttons -->
              <div class="flex gap-2 flex-shrink-0">
                <button
                  @click="startEdit(competitor)"
                  class="p-2 sm:px-2 sm:py-1.5 text-neutral-300 hover:text-white transition-colors active:bg-neutral-800 rounded"
                  title="Editar"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                  </svg>
                </button>
                <button
                  @click="deleteCompetitor(competitor.id)"
                  :disabled="loadingDelete[competitor.id]"
                  class="p-2 sm:px-2 sm:py-1.5 text-neutral-300 hover:text-red-400 transition-colors active:bg-neutral-800 rounded disabled:opacity-50 disabled:cursor-not-allowed"
                  title="Deletar"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>
            </div>

            <!-- Social Links Stack -->
            <div class="space-y-3 flex flex-col">
              <!-- Website -->
              <div v-if="competitor.site" class="flex items-center gap-3">
                <a :href="competitor.site" target="_blank" rel="noopener noreferrer" class="flex-shrink-0">
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 text-white hover:text-neutral-200 transition-colors">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
                  </svg>
                </a>
                <div class="flex flex-col">
                  <a :href="competitor.site" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-white hover:text-neutral-200 transition-colors break-all">
                    Site
                  </a>
                  <a :href="competitor.site" target="_blank" rel="noopener noreferrer" class="text-xs text-white hover:text-neutral-200 transition-colors break-all">
                    {{ competitor.site }}
                  </a>
                </div>
              </div>

              <!-- Instagram -->
              <div v-if="competitor.instagram" class="flex items-center gap-3">
                <a :href="competitor.instagram" target="_blank" rel="noopener noreferrer" class="flex-shrink-0">
                  <svg class="w-5 h-5 text-white hover:text-neutral-200 transition-colors" fill="currentColor" viewBox="0 0 24 24">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 18C15.3137 18 18 15.3137 18 12C18 8.68629 15.3137 6 12 6C8.68629 6 6 8.68629 6 12C6 15.3137 8.68629 18 12 18ZM12 16C14.2091 16 16 14.2091 16 12C16 9.79086 14.2091 8 12 8C9.79086 8 8 9.79086 8 12C8 14.2091 9.79086 16 12 16Z"/>
                    <path d="M18 5C17.4477 5 17 5.44772 17 6C17 6.55228 17.4477 7 18 7C18.5523 7 19 6.55228 19 6C19 5.44772 18.5523 5 18 5Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M1.65396 4.27606C1 5.55953 1 7.23969 1 10.6V13.4C1 16.7603 1 18.4405 1.65396 19.7239C2.2292 20.8529 3.14708 21.7708 4.27606 22.346C5.55953 23 7.23969 23 10.6 23H13.4C16.7603 23 18.4405 23 19.7239 22.346C20.8529 21.7708 21.7708 20.8529 22.346 19.7239C23 18.4405 23 16.7603 23 13.4V10.6C23 7.23969 23 5.55953 22.346 4.27606C21.7708 3.14708 20.8529 2.2292 19.7239 1.65396C18.4405 1 16.7603 1 13.4 1H10.6C7.23969 1 5.55953 1 4.27606 1.65396C3.14708 2.2292 2.2292 3.14708 1.65396 4.27606ZM13.4 3H10.6C8.88684 3 7.72225 3.00156 6.82208 3.0751C5.94524 3.14674 5.49684 3.27659 5.18404 3.43597C4.43139 3.81947 3.81947 4.43139 3.43597 5.18404C3.27659 5.49684 3.14674 5.94524 3.0751 6.82208C3.00156 7.72225 3 8.88684 3 10.6V13.4C3 15.1132 3.00156 16.2777 3.0751 17.1779C3.14674 18.0548 3.27659 18.5032 3.43597 18.816C3.81947 19.5686 4.43139 20.1805 5.18404 20.564C5.49684 20.7234 5.94524 20.8533 6.82208 20.9249C7.72225 20.9984 8.88684 21 10.6 21H13.4C15.1132 21 16.2777 20.9984 17.1779 20.9249C18.0548 20.8533 18.5032 20.7234 18.816 20.564C19.5686 20.1805 20.1805 19.5686 20.564 18.816C20.7234 18.5032 20.8533 18.0548 20.9249 17.1779C20.9984 16.2777 21 15.1132 21 13.4V10.6C21 8.88684 20.9984 7.72225 20.9249 6.82208C20.8533 5.94524 20.7234 5.49684 20.564 5.18404C20.1805 4.43139 19.5686 3.81947 18.816 3.43597C18.5032 3.27659 18.0548 3.14674 17.1779 3.0751C16.2777 3.00156 15.1132 3 13.4 3Z"/>
                  </svg>
                </a>
                <div class="flex flex-col">
                  <a :href="competitor.instagram" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-white hover:text-neutral-200 transition-colors break-all">
                    Instagram
                  </a>
                  <a :href="competitor.instagram" target="_blank" rel="noopener noreferrer" class="text-xs text-white hover:text-neutral-200 transition-colors break-all">
                    {{ competitor.instagram }}
                  </a>
                </div>
              </div>

              <!-- YouTube -->
              <div v-if="competitor.youtube" class="flex items-center gap-3">
                <a :href="competitor.youtube" target="_blank" rel="noopener noreferrer" class="flex-shrink-0">
                  <svg class="w-5 h-5 text-white hover:text-neutral-200 transition-colors" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                  </svg>
                </a>
                <div class="flex flex-col">
                  <a :href="competitor.youtube" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-white hover:text-neutral-200 transition-colors break-all">
                    YouTube
                  </a>
                  <a :href="competitor.youtube" target="_blank" rel="noopener noreferrer" class="text-xs text-white hover:text-neutral-200 transition-colors break-all">
                    {{ competitor.youtube }}
                  </a>
                </div>
              </div>

              <!-- TikTok -->
              <div v-if="competitor.tiktok" class="flex items-center gap-3">
                <a :href="competitor.tiktok" target="_blank" rel="noopener noreferrer" class="flex-shrink-0">
                  <svg class="w-5 h-5 text-white hover:text-neutral-200 transition-colors" fill="currentColor" viewBox="0 0 32 32">
                    <path d="M16.656 1.029c1.637-0.025 3.262-0.012 4.886-0.025 0.054 2.031 0.878 3.859 2.189 5.213l-0.002-0.002c1.411 1.271 3.247 2.095 5.271 2.235l0.028 0.002v5.036c-1.912-0.048-3.71-0.489-5.331-1.247l0.082 0.034c-0.784-0.377-1.447-0.764-2.077-1.196l0.052 0.034c-0.012 3.649 0.012 7.298-0.025 10.934-0.103 1.853-0.719 3.543-1.707 4.954l0.020-0.031c-1.652 2.366-4.328 3.919-7.371 4.011l-0.014 0c-0.123 0.006-0.268 0.009-0.414 0.009-1.73 0-3.347-0.482-4.725-1.319l0.040 0.023c-2.508-1.509-4.238-4.091-4.558-7.094l-0.004-0.041c-0.025-0.625-0.037-1.25-0.012-1.862 0.49-4.779 4.494-8.476 9.361-8.476 0.547 0 1.083 0.047 1.604 0.136l-0.056-0.008c0.025 1.849-0.050 3.699-0.050 5.548-0.423-0.153-0.911-0.242-1.42-0.242-1.868 0-3.457 1.194-4.045 2.861l-0.009 0.030c-0.133 0.427-0.21 0.918-0.21 1.426 0 0.206 0.013 0.41 0.037 0.61l-0.002-0.024c0.332 2.046 2.086 3.59 4.201 3.59 0.061 0 0.121-0.001 0.181-0.004l-0.009 0c1.463-0.044 2.733-0.831 3.451-1.994l0.010-0.018c0.267-0.372 0.45-0.822 0.511-1.311l0.001-0.014c0.125-2.237 0.075-4.461 0.087-6.698 0.012-5.036-0.012-10.060 0.025-15.083z"/>
                  </svg>
                </a>
                <div class="flex flex-col">
                  <a :href="competitor.tiktok" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-white hover:text-neutral-200 transition-colors break-all">
                    TikTok
                  </a>
                  <a :href="competitor.tiktok" target="_blank" rel="noopener noreferrer" class="text-xs text-white hover:text-neutral-200 transition-colors break-all">
                    {{ competitor.tiktok }}
                  </a>
                </div>
              </div>
            </div>

            <!-- No links message -->
            <div v-if="!competitor.site && !competitor.instagram && !competitor.youtube && !competitor.tiktok" class="text-xs text-neutral-500 italic">
              Nenhum link adicionado
            </div>
          </div>
        </div>

        <!-- Add/Edit Modal -->
        <div
          v-if="showModal"
          class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4 overflow-y-auto"
          @click.self="closeModal"
        >
          <div
            class="bg-neutral-900 border border-neutral-800 rounded-lg p-6 w-full max-w-2xl my-8"
            @click.stop
          >
            <h2 class="text-lg font-semibold text-white mb-6">
              {{ editingId ? 'Editar Concorrente' : 'Adicionar Novo Concorrente' }}
            </h2>

            <div class="space-y-4">
              <!-- Name -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Nome do Concorrente *
                </label>
                <input
                  v-model="formCompetitor.name"
                  type="text"
                  placeholder="Ex: Empresa XYZ"
                  class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
                />
                <p v-if="errors.name" class="mt-2 text-xs text-red-500">{{ errors.name }}</p>
              </div>

              <!-- Website -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Site (opcional)
                </label>
                <input
                  v-model="formCompetitor.site"
                  type="url"
                  placeholder="https://www.exemplo.com"
                  class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
                />
                <p v-if="errors.site" class="mt-2 text-xs text-red-500">{{ errors.site }}</p>
              </div>

              <!-- Instagram -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Instagram (opcional)
                </label>
                <input
                  v-model="formCompetitor.instagram"
                  type="url"
                  placeholder="https://www.instagram.com/usuario"
                  class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
                />
                <p v-if="errors.instagram" class="mt-2 text-xs text-red-500">{{ errors.instagram }}</p>
              </div>

              <!-- YouTube -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  YouTube (opcional)
                </label>
                <input
                  v-model="formCompetitor.youtube"
                  type="url"
                  placeholder="https://www.youtube.com/@canal"
                  class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
                />
                <p v-if="errors.youtube" class="mt-2 text-xs text-red-500">{{ errors.youtube }}</p>
              </div>

              <!-- TikTok -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  TikTok (opcional)
                </label>
                <input
                  v-model="formCompetitor.tiktok"
                  type="url"
                  placeholder="https://www.tiktok.com/@usuario"
                  class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
                />
                <p v-if="errors.tiktok" class="mt-2 text-xs text-red-500">{{ errors.tiktok }}</p>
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
                @click="saveCompetitor"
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
  competitors: {
    type: Array,
    default: () => [],
  },
})

const competitors = ref(props.competitors)
const showModal = ref(false)
const editingId = ref(null)

const formCompetitor = ref({
  name: '',
  site: '',
  instagram: '',
  youtube: '',
  tiktok: '',
})

const loadingAdd = ref(false)
const loadingEdit = ref(false)
const loadingDelete = ref({})
const errors = ref({})

const startEdit = (competitor) => {
  editingId.value = competitor.id
  formCompetitor.value = { ...competitor }
  errors.value = {}
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  editingId.value = null
  formCompetitor.value = { name: '', site: '', instagram: '', youtube: '', tiktok: '' }
  errors.value = {}
}

const saveCompetitor = async () => {
  if (!formCompetitor.value.name || !formCompetitor.value.name.trim()) {
    errors.value = { name: 'O nome do concorrente é obrigatório' }
    return
  }

  errors.value = {}

  try {
    if (editingId.value) {
      // Edit mode
      loadingEdit.value = true

      const response = await fetch(`/admin/companies/${props.company.id}/competitors/${editingId.value}`, {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
        },
        body: JSON.stringify(formCompetitor.value),
      })

      if (!response.ok) throw new Error('Erro na requisição')

      const data = await response.json()

      // Atualizar no array local
      const index = competitors.value.findIndex(c => c.id === editingId.value)
      if (index !== -1 && data.competitor) {
        competitors.value[index] = data.competitor
      }

      toast.success('Concorrente atualizado com sucesso!')
      closeModal()
      loadingEdit.value = false
    } else {
      // Add mode
      loadingAdd.value = true

      const response = await fetch(`/admin/companies/${props.company.id}/competitors`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
        },
        body: JSON.stringify(formCompetitor.value),
      })

      if (!response.ok) throw new Error('Erro na requisição')

      const data = await response.json()

      // Adicionar ao array local
      if (data.competitor) {
        competitors.value.push(data.competitor)
      }

      toast.success('Concorrente adicionado com sucesso!')
      closeModal()
      loadingAdd.value = false
    }
  } catch (error) {
    errors.value = { name: 'Erro ao processar o concorrente' }
    toast.error(editingId.value ? 'Erro ao atualizar o concorrente' : 'Erro ao adicionar o concorrente')
    loadingAdd.value = false
    loadingEdit.value = false
  }
}

const deleteCompetitor = async (competitorId) => {
  if (!confirm('Tem certeza que deseja remover este concorrente?')) return

  try {
    loadingDelete.value[competitorId] = true

    const response = await fetch(`/admin/companies/${props.company.id}/competitors/${competitorId}`, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
      },
    })

    if (!response.ok) throw new Error('Erro na requisição')

    // Remover do array local
    competitors.value = competitors.value.filter(c => c.id !== competitorId)

    toast.success('Concorrente removido com sucesso!')
    loadingDelete.value[competitorId] = false
  } catch (error) {
    toast.error('Erro ao remover o concorrente')
    loadingDelete.value[competitorId] = false
  }
}
</script>
