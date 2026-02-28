<template>
  <AppLayout>
    <Head title="Solicitação de Arte" />

    <section class="p-4 md:p-6">
      <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center gap-0">
          <!-- Menu de Ações -->
          <div class="relative">
            <button
              @click="isActionMenuOpen = !isActionMenuOpen"
              class="text-neutral-400 transition-colors p-2 rounded-lg"
              title="Mais opções"
            >
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 12.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 18.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5Z" />
              </svg>
            </button>
            <!-- Dropdown Menu -->
            <div
              v-if="isActionMenuOpen"
              class="absolute left-0 mt-2 w-48 bg-neutral-800 border border-neutral-700 rounded-lg shadow-lg z-50"
            >
              <button
                @click="handleEditService"
                class="w-full text-left px-4 py-2 text-neutral-200 hover:bg-neutral-700 transition-colors first:rounded-t-lg"
              >
                Editar
              </button>
              <button
                @click="openDesignerModal"
                class="w-full text-left px-4 py-2 text-neutral-200 hover:bg-neutral-700 transition-colors"
              >
                Designar
              </button>
              <button
                @click="cancelService"
                class="w-full text-left px-4 py-2 text-neutral-200 hover:bg-neutral-700 transition-colors last:rounded-b-lg"
              >
                Cancelar
              </button>
            </div>
          </div>
          <h1 class="text-2xl font-bold text-neutral-100">Arte Digital</h1>
        </div>
        <Link href="/admin/arts" class="text-neutral-400 hover:text-neutral-100 transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" class="w-6 h-6">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
          </svg>
        </Link>
      </div>

      <!-- Modal: Designar Designer -->
      <div v-if="showDesignerModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 w-96">
          <h3 class="font-semibold text-neutral-100 mb-4">Escolher Designer</h3>
          
          <div class="mb-6">
            <label class="block text-neutral-400 text-sm font-medium mb-2">Designer</label>
            <select
              v-model="selectedDesigner"
              class="w-full px-4 py-2 bg-neutral-700 border border-neutral-600 text-neutral-100 rounded focus:outline-none focus:border-blue-500"
            >
              <option :value="null">Selecione um designer...</option>
              <option
                v-for="designer in designers"
                :key="designer.id"
                :value="designer.id"
              >
                {{ designer.name }} ({{ designer.email }})
              </option>
            </select>
          </div>

          <div class="flex gap-3">
            <button
              @click="designateDesigner"
              :disabled="!selectedDesigner || isProcessing"
              class="flex-1 px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-100 font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {{ isProcessing ? 'Designando...' : 'Confirmar' }}
            </button>
            <button
              @click="showDesignerModal = false; selectedDesigner = null"
              :disabled="isProcessing"
              class="flex-1 px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-100 font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
            >
              Cancelar
            </button>
          </div>
        </div>
      </div>

      <!-- Modal: Confirmar Cancelamento -->
      <div v-if="showCancelModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 w-96">
          <div class="mb-6">
            <h3 class="text-lg font-semibold text-neutral-100 mb-2">Cancelar Solicitação</h3>
            <p class="text-neutral-400 text-sm">Tem certeza que deseja cancelar esta solicitação? <strong>Essa ação não pode ser desfeita.</strong></p>
          </div>

          <div class="flex gap-3">
            <button
              @click="confirmCancel"
              :disabled="isProcessing"
              class="flex-1 px-4 py-2 bg-red-700 hover:bg-red-600 disabled:bg-red-800 disabled:cursor-not-allowed text-white font-medium rounded text-sm transition"
            >
              {{ isProcessing ? 'Cancelando...' : 'Sim, Cancelar' }}
            </button>
            <button
              @click="showCancelModal = false"
              :disabled="isProcessing"
              class="flex-1 px-4 py-2 bg-neutral-700 hover:bg-neutral-600 disabled:bg-neutral-800 disabled:opacity-50 text-neutral-100 font-medium rounded text-sm transition"
            >
              Voltar
            </button>
          </div>
        </div>
      </div>

      <!-- Grid principal -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Esquerda: Preview de Arquivo (2 colunas) -->
        <div class="lg:col-span-2">
          <!-- Card: Arquivo de Referência - Carrossel -->
          <div v-if="referenceFiles.length > 0" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 sticky top-5 z-20">
            <!-- Carrosel Container -->
            <div class="relative group">
              <!-- Imagem/Arquivo Atual -->
              <div class="bg-neutral-700 rounded-lg overflow-hidden">
                <div class="block">
                  <div class="bg-neutral-900 flex items-center justify-center hover:bg-neutral-800 transition relative" style="height: 70vh;" @contextmenu.prevent>
                    <div v-if="isImageFile(referenceFiles[carouselIndex])" class="flex items-center justify-center w-full h-full select-none">
                      <img 
                        :src="`/storage/${referenceFiles[carouselIndex]}`" 
                        :alt="`Referência ${carouselIndex + 1}`" 
                        class="max-h-full max-w-full object-contain p-4 pointer-events-none" 
                        @contextmenu.prevent
                        @dragstart.prevent
                      />
                    </div>
                    <div v-else class="text-center py-16">
                      <p class="text-neutral-400 text-sm">📄 {{ getFileName(referenceFiles[carouselIndex]) }}</p>
                      <p class="text-neutral-500 text-xs mt-1">Arquivo</p>
                    </div>
                    
                    <!-- Indicador de slide -->
                    <div class="absolute top-4 right-4 bg-neutral-900 bg-opacity-75 px-3 py-1 rounded-full text-neutral-100 text-sm font-medium">
                      {{ carouselIndex + 1 }} / {{ referenceFiles.length }}
                    </div>
                  </div>
                </div>

                <!-- Seta Anterior (Esquerda) -->
                <button
                  v-if="referenceFiles.length > 1 && carouselIndex > 0"
                  @click="previousSlide"
                  class="absolute left-4 top-1/2 -translate-y-1/2 bg-neutral-900 bg-opacity-0 hover:bg-opacity-60 text-white rounded-full p-2 transition duration-300 opacity-0 group-hover:opacity-100"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                  </svg>
                </button>

                <!-- Seta Próxima (Direita) -->
                <button
                  v-if="referenceFiles.length > 1 && carouselIndex < referenceFiles.length - 1"
                  @click="nextSlide"
                  class="absolute right-4 top-1/2 -translate-y-1/2 bg-neutral-900 bg-opacity-0 hover:bg-opacity-60 text-white rounded-full p-2 transition duration-300 opacity-0 group-hover:opacity-100"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5L15.75 12l-7.5 7.5" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Coluna Direita: Informações (1 coluna) -->
        <div class="space-y-6">


          <!-- Card: Informações Técnicas -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Informações Técnicas</h3>

            <div class="space-y-3">
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">ID</p>
                <p class="text-neutral-100 font-medium">#{{ art.service_id }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Tipo</p>
                <p class="text-neutral-100 font-medium">{{ getTypeLabel(art.type) }}</p>
              </div>
              <div v-if="art.for_graphic_printing" class="p-3 bg-blue-900/30 border border-blue-700/50 rounded">
                <p class="text-blue-300 text-sm font-medium">Esta arte será impressa em gráfica.</p>
              </div>
              <div v-if="art.width || art.height">
                <p class="text-neutral-400 text-xs font-medium uppercase">Unidade</p>
                <p class="text-neutral-100 font-medium">{{ getUnitLabel(art.unit) }}</p>
              </div>
              <div v-if="art.width || art.height">
                <p class="text-neutral-400 text-xs font-medium uppercase">Largura</p>
                <p class="text-neutral-100 font-medium">{{ art.width }}</p>
              </div>
              <div v-if="art.width || art.height">
                <p class="text-neutral-400 text-xs font-medium uppercase">Altura</p>
                <p class="text-neutral-100 font-medium">{{ art.height }}</p>
              </div>
              <div v-if="art.art_quantity">
                <p class="text-neutral-400 text-xs font-medium uppercase">Quantidade de Arte (Página)</p>
                <p class="text-neutral-100 font-medium">{{ art.art_quantity }}</p>
              </div>
              <div v-if="art.printing_type">
                <p class="text-neutral-400 text-xs font-medium uppercase">Tipo de Impressão</p>
                <p class="text-neutral-100 font-medium">{{ art.printing_type }}</p>
              </div>
              <div v-if="art.template_file">
                <button
                  @click="downloadTemplate"
                  class="flex items-center gap-2 text-blue-400 hover:text-blue-300 transition-colors"
                  title="Baixar Gabarito"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 13.5 3 3m0 0 3-3m-3 3v-6m1.06-4.19-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                  </svg>
                  <span class="text-sm">Gabarito</span>
                </button>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Status</p>
                <span :class="['mt-1 inline-block', getStatusClass(art.status)]">
                  {{ getStatusLabel(art.status) }}
                </span>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Prioridade</p>
                <span :class="['mt-1 inline-block', getPriorityClass(art.priority)]">
                  {{ getPriorityLabel(art.priority) }}
                </span>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Criado em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDateTime(art.created_at) }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Atualizado em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDateTime(art.updated_at) }}</p>
              </div>
              <div v-if="art.service?.completed_at">
                <p class="text-neutral-400 text-xs font-medium uppercase">Concluído em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDateTime(art.service.completed_at) }}</p>
              </div>
            </div>
          </div>

          <!-- Card: Empresa -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Empresa</h3>

            <div class="space-y-3">
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase mb-1">Nome</p>
                <p class="text-neutral-100">{{ art.service?.company?.name }}</p>
              </div>
              <div v-if="art.service?.company?.email">
                <p class="text-neutral-400 text-xs font-medium uppercase mb-1">Email</p>
                <p class="text-neutral-100 cursor-pointer hover:text-blue-400 transition-colors" @click="copyToClipboard(art.service.company.email, 'Email')" title="Clique para copiar">
                  {{ art.service.company.email }}
                </p>
              </div>
              <div v-if="art.service?.company?.phone">
                <p class="text-neutral-400 text-xs font-medium uppercase mb-1">Telefone</p>
                <p class="text-neutral-100 cursor-pointer hover:text-blue-400 transition-colors" @click="copyToClipboard(art.service.company.phone, 'Telefone')" title="Clique para copiar">
                  {{ art.service.company.phone }}
                </p>
              </div>
            </div>
          </div>


          <!-- Card: Designer -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Designer</h3>
            
            <div v-if="art.service?.collaborator" class="flex items-center gap-3 p-3 bg-neutral-700 rounded">
              <div class="w-10 h-10 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center text-white font-semibold">
                {{ getInitials(art.service.collaborator) }}
              </div>
              <div>
                <p class="text-neutral-100 font-medium">
                  {{ art.service.collaborator.first_name }} {{ art.service.collaborator.last_name }}
                </p>
                <p class="text-xs text-neutral-400">{{ art.service.collaborator.email }}</p>
              </div>
            </div>
            <div v-else class="text-neutral-500 italic">
              Nenhum designer atribuído
            </div>
          </div>

          <!-- Card: Descrição -->
          <div v-if="art.description || art.description_feed || art.audio_file" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Descrição</h3>
            
            <!-- Descrição em Texto -->
            <div v-if="art.description_type === 'text' && art.description" class="mb-4">
              <span class="text-xs text-neutral-400 font-medium uppercase">Descrição</span>
              <p class="text-neutral-300 text-sm whitespace-pre-wrap mt-1">{{ art.description }}</p>
            </div>

            <!-- Descrição em Áudio -->
            <div v-if="art.description_type === 'audio' && art.audio_file" class="mb-4">
              <span class="text-xs text-neutral-400 font-medium uppercase">Descrição (Áudio)</span>
              <div class="mt-3">
                <audio controls class="w-full h-10 mt-2">
                  <source :src="`/storage/${art.audio_file}`" type="audio/webm" />
                  Seu navegador não suporta a tag de áudio.
                </audio>
              </div>
            </div>

            <div v-if="art.description_feed">
              <div class="flex items-center gap-2 mb-1">
                <span class="text-xs text-neutral-400 font-medium uppercase">Legenda do post</span>
                <button
                  @click="copyFeedCaption"
                  type="button"
                  class="p-1 text-neutral-400 hover:text-neutral-200 transition-colors"
                  title="Copiar legenda do post"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                  </svg>
                </button>
              </div>
              <p class="text-neutral-300 text-sm whitespace-pre-wrap mt-1">{{ art.description_feed }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'
import AppLayout from '@/Layouts/AppLayout.vue'

const toast = useToast()

const props = defineProps<{
  art: any
  designers?: Array<{ id: number; name: string; email: string }>
}>()

const isActionMenuOpen = ref(false)
const carouselIndex = ref(0)
const showDesignerModal = ref(false)
const selectedDesigner = ref<number | null>(null)
const showCancelModal = ref(false)
const isProcessing = ref(false)

const canEdit = computed(() => {
  return ['pending', 'waiting_payment', 'in_progress'].includes(props.art.status)
})

// Parse reference files from JSON
const referenceFiles = computed(() => {
  if (!props.art.reference_file) return []
  try {
    const parsed = JSON.parse(props.art.reference_file)
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
})

const markAsComplete = () => {
  isActionMenuOpen.value = false
  router.patch(`/admin/arts/${props.art.service_id}`, {
    status: 'completed',
  })
}

const handleEditService = () => {
  isActionMenuOpen.value = false
  router.visit(`/admin/arts/${props.art.service_id}/edit`)
}

const openDesignerModal = () => {
  isActionMenuOpen.value = false
  showDesignerModal.value = true
}

const cancelService = () => {
  isActionMenuOpen.value = false
  showCancelModal.value = true
}

const confirmCancel = async () => {
  isProcessing.value = true
  try {
    await router.patch(`/admin/arts/${props.art.service_id}`, {
      status: 'canceled',
    }, {
      onSuccess: () => {
        setTimeout(() => {
          router.visit('/admin/arts')
        }, 500)
      },
    })
  } catch (error) {
    console.error('Error canceling service:', error)
    toast.error('Erro ao cancelar solicitação', {
      position: 'top-right',
      timeout: 2000,
    })
  } finally {
    isProcessing.value = false
    showCancelModal.value = false
  }
}

const designateDesigner = async () => {
  if (!selectedDesigner.value) return
  
  isProcessing.value = true
  try {
    await router.patch(`/admin/arts/${props.art.service_id}`, {
      collaborator_id: selectedDesigner.value,
      status: 'in_progress',
    }, {
      onSuccess: () => {
        showDesignerModal.value = false
        selectedDesigner.value = null
        toast.success('Designer atribuído com sucesso!', {
          position: 'top-right',
          timeout: 2000,
        })
      },
    })
  } catch (error) {
    console.error('Error designating designer:', error)
    toast.error('Erro ao atribuir designer', {
      position: 'top-right',
      timeout: 2000,
    })
  } finally {
    isProcessing.value = false
  }
}

const nextSlide = () => {
  if (carouselIndex.value < referenceFiles.value.length - 1) {
    carouselIndex.value++
  }
}

const previousSlide = () => {
  if (carouselIndex.value > 0) {
    carouselIndex.value--
  }
}

const copyFeedCaption = () => {
  if (props.art.description_feed) {
    navigator.clipboard.writeText(props.art.description_feed).then(() => {
      toast.success('Legenda do post copiada!', {
        position: 'top-right',
        timeout: 2000,
      })
    }).catch(() => {
      toast.error('Erro ao copiar!', {
        position: 'top-right',
        timeout: 2000,
      })
    })
  }
}

const copyToClipboard = (text: string, label: string) => {
  navigator.clipboard.writeText(text)
  alert(`${label} copiado para a área de transferência!`)
}

const downloadTemplate = () => {
  if (props.art.template_file) {
    const link = document.createElement('a')
    link.href = `/storage/${props.art.template_file}`
    link.download = 'gabarito.zip'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
  }
}

const isImageFile = (path: string) => {
  const imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']
  const ext = path.split('.').pop()?.toLowerCase()
  return imageExtensions.includes(ext || '')
}

const getFileName = (path: string) => {
  return path.split('/').pop() || 'Arquivo'
}

const getInitials = (user: any) => {
  if (!user) return '?'
  return `${user.first_name?.[0] || ''}${user.last_name?.[0] || ''}`.toUpperCase()
}

const getStatusLabel = (status: string) => {
  const labels = {
    pending: 'Pendente',
    in_progress: 'Em Andamento',
    awaiting_review: 'Aguardando Revisão',
    rejected: 'Reprovado',
    completed: 'Concluído',
    canceled: 'Cancelado',
    waiting_payment: 'Pendente',
  }
  return labels[status as keyof typeof labels] || status
}

const getStatusClass = (status: string) => {
  const classes = {
    pending: 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    waiting_payment: 'px-2 py-1 rounded bg-orange-900/50 text-orange-400',
    in_progress: 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    awaiting_review: 'px-2 py-1 rounded bg-purple-900/50 text-purple-400',
    rejected: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    completed: 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    canceled: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
  }
  return classes[status as keyof typeof classes] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const getPriorityLabel = (priority: string) => {
  const labels = {
    low: 'Baixa',
    medium: 'Média',
    high: 'Alta',
    urgent: 'Urgente',
  }
  return labels[priority as keyof typeof labels] || priority
}

const getPriorityClass = (priority: string) => {
  const classes = {
    low: 'px-3 py-1 bg-blue-900 text-blue-200 rounded',
    medium: 'px-3 py-1 bg-green-900 text-green-200 rounded',
    high: 'px-3 py-1 bg-orange-900 text-orange-200 rounded',
    urgent: 'px-3 py-1 bg-red-900 text-red-200 rounded',
  }
  return classes[priority as keyof typeof classes] || 'px-3 py-1 bg-neutral-700 text-neutral-200 rounded'
}

const getTypeLabel = (type: string) => {
  const labels = {
    feed: 'Feed',
    story: 'Story',
    feed_story: 'Feed e Story',
    custom: 'Personalizado',
  }
  return labels[type as keyof typeof labels] || type
}

const getUnitLabel = (unit: string) => {
  const labels = {
    pixels: 'Pixels',
    inches: 'Polegadas',
    millimeters: 'Milímetros',
    centimeters: 'Centímetros',
    meters: 'Metros',
  }
  return labels[unit as keyof typeof labels] || unit
}

const formatDateTime = (date: string) => {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('pt-BR', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}
</script>
