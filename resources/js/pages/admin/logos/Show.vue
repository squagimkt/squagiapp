<template>
  <AppLayout>
    <Head :title="`Solicitação de Logo - ${service?.id || 'Carregando...'}`" />

    <section class="p-4 md:p-6">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-neutral-100">Solicitação de Logotipo</h1>
          <p class="text-neutral-400 text-sm mt-1">ID: {{ service?.id }}</p>
        </div>
        <Link href="/admin/logos"
          class="px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-100 rounded font-medium text-sm"
        >
          ← Voltar
        </Link>
      </div>

      <!-- Grid principal -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Esquerda: Preview e Informações Técnicas -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Card: Referências de Arquivo - Carrosel -->
          <div v-if="referenceFiles.length > 0" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">
              {{ service?.type === 'vectorization' ? 'Imagem para Vetorizar' : 'Arquivos de Referência' }}
            </h2>
            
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

          <!-- Card: Informações da Empresa -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Empresa</h2>

            <div class="space-y-3">
              <div>
                <p class="text-neutral-400 text-sm">Nome</p>
                <p class="text-neutral-100 font-medium">{{ service?.company?.name }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Documento</p>
                <p class="text-neutral-100 font-medium font-mono">{{ service?.company?.document }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Email</p>
                <p class="text-neutral-100 font-medium">{{ service?.company?.email }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Telefone</p>
                <p class="text-neutral-100 font-medium">{{ service?.company?.phone || '-' }}</p>
              </div>
            </div>
          </div>

          <!-- Card: Briefing do Logo -->
          <div v-if="hasBriefingData" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing do Logo</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Coluna 1 -->
              <div class="space-y-4">
                <div v-if="service?.logo_elements">
                  <p class="text-neutral-400 text-sm font-medium">Elementos do Logo</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.logo_elements }}</p>
                </div>

                <div v-if="service?.products_description">
                  <p class="text-neutral-400 text-sm font-medium">Produtos e Serviços</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.products_description }}</p>
                </div>

                <div v-if="service?.long_term_goals">
                  <p class="text-neutral-400 text-sm font-medium">Metas a Longo Prazo</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.long_term_goals }}</p>
                </div>

                <div v-if="service?.logo_reason">
                  <p class="text-neutral-400 text-sm font-medium">Motivo do Logo</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.logo_reason }}</p>
                </div>

                <div v-if="service?.desired_feelings">
                  <p class="text-neutral-400 text-sm font-medium">Sensações e Mensagens</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.desired_feelings }}</p>
                </div>
              </div>

              <!-- Coluna 2 -->
              <div class="space-y-4">
                <div v-if="service?.main_competitors">
                  <p class="text-neutral-400 text-sm font-medium">Principais Concorrentes</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.main_competitors }}</p>
                </div>

                <div v-if="service?.competitors_differentials">
                  <p class="text-neutral-400 text-sm font-medium">Diferenciais dos Concorrentes</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.competitors_differentials }}</p>
                </div>

                <div v-if="service?.target_audience">
                  <p class="text-neutral-400 text-sm font-medium">Perfil do Público-Alvo</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.target_audience }}</p>
                </div>

                <div v-if="service?.preferred_style">
                  <p class="text-neutral-400 text-sm font-medium">Estilo Preferido</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.preferred_style }}</p>
                </div>

                <div v-if="service?.preferred_colors">
                  <p class="text-neutral-400 text-sm font-medium">Preferência de Cores</p>
                  <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.preferred_colors }}</p>
                </div>
              </div>
            </div>

            <!-- Cores a evitar e Inspiração -->
            <div class="mt-6 pt-6 border-t border-neutral-700 grid grid-cols-1 md:grid-cols-2 gap-6">
              <div v-if="service?.colors_to_avoid">
                <p class="text-neutral-400 text-sm font-medium">Cores a Evitar</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.colors_to_avoid }}</p>
              </div>

              <div v-if="service?.inspiring_logos">
                <p class="text-neutral-400 text-sm font-medium">Logos Inspiradores</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.inspiring_logos }}</p>
              </div>
            </div>

            <!-- Observações e Tipografia -->
            <div v-if="service?.inspiring_logos_observations || service?.typography_style" class="mt-6 pt-6 border-t border-neutral-700 grid grid-cols-1 md:grid-cols-2 gap-6">
              <div v-if="service?.inspiring_logos_observations">
                <p class="text-neutral-400 text-sm font-medium">O que Chamou Atenção</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.inspiring_logos_observations }}</p>
              </div>

              <div v-if="service?.typography_style">
                <p class="text-neutral-400 text-sm font-medium">Tipografia</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.typography_style }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Coluna Direita: Informações do Designer -->
        <div class="space-y-6">
          <!-- Card: Informações Técnicas -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Informações Técnicas</h3>

            <div class="space-y-3">
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">ID</p>
                <p class="text-neutral-100 font-medium">{{ service?.id }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Tipo</p>
                <p class="text-neutral-100 font-medium">{{ typeLabels[service?.logo_type] || service?.logo_type }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Status</p>
                <span :class="['mt-1 inline-block', getStatusClass(service?.logo_status)]">
                  {{ statusLabels[service?.logo_status] || service?.logo_status }}
                </span>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Prioridade</p>
                <span :class="['mt-1 inline-block', getPriorityClass(service?.priority)]">
                  {{ priorityLabels[service?.priority] || service?.priority }}
                </span>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Solicitado em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.created_at) }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Atualizado em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.updated_at) }}</p>
              </div>
            </div>
          </div>

          <!-- Card: Designer Responsável -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Designer Responsável</h3>

            <div v-if="service?.collaborator" class="space-y-3">
              <div>
                <p class="text-neutral-400 text-sm">Nome</p>
                <p class="text-neutral-100 font-medium">{{ service.collaborator.name }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Email</p>
                <p class="text-neutral-100 font-medium text-sm">{{ service.collaborator.email }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Função</p>
                <p class="text-neutral-100 font-medium capitalize">{{ service.collaborator.role }}</p>
              </div>
            </div>

            <div v-else class="text-neutral-400 italic">
              Nenhum designer atribuído
            </div>
          </div>

          <!-- Card: Criador da Solicitação -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Solicitante</h3>

            <div v-if="service?.creator" class="space-y-3">
              <div>
                <p class="text-neutral-400 text-sm">Nome</p>
                <p class="text-neutral-100 font-medium">{{ service.creator.name }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Email</p>
                <p class="text-neutral-100 font-medium text-sm">{{ service.creator.email }}</p>
              </div>
            </div>

            <div v-else class="text-neutral-400 italic">
              Informação não disponível
            </div>
          </div>

          <!-- Card: Ações -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Ações</h3>

            <Link 
              :href="`/admin/logos/${service?.id}/edit`"
              class="block w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded font-medium text-sm text-center mb-3"
            >
              ✎ Editar Solicitação
            </Link>

            <a 
              href="/admin/logos"
              class="block w-full px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-100 rounded font-medium text-sm text-center"
            >
              ← Voltar para Lista
            </a>
          </div>

          <!-- Card: Resumo -->
          <div class="bg-neutral-700 border border-neutral-600 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Resumo</h3>

            <dl class="space-y-2 text-sm">
              <div class="flex justify-between">
                <dt class="text-neutral-400">Tipo:</dt>
                <dd class="text-neutral-100 font-medium">{{ typeLabels[service?.logo_type] || service?.logo_type }}</dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-neutral-400">Status:</dt>
                <dd class="text-neutral-100 font-medium">{{ statusLabels[service?.logo_status] || service?.logo_status }}</dd>
              </div>
              <div class="flex justify-between">
                <dt class="text-neutral-400">Prioridade:</dt>
                <dd class="text-neutral-100 font-medium">{{ priorityLabels[service?.priority] || service?.priority }}</dd>
              </div>
              <div v-if="referenceFiles.length > 0" class="flex justify-between">
                <dt class="text-neutral-400">Arquivos:</dt>
                <dd class="text-neutral-100 font-medium">{{ referenceFiles.length }}</dd>
              </div>
            </dl>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  service: any
  statusLabels: Record<string, string>
  priorityLabels: Record<string, string>
  logoStatuses: Record<string, string>
}>()

const carouselIndex = ref(0)

const typeLabels = {
  development: 'Desenvolver',
  vectorization: 'Vetorizar',
}

const referenceFiles = computed(() => {
  if (!props.service?.reference_file_path) return []
  try {
    const parsed = JSON.parse(props.service.reference_file_path)
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
})

const hasBriefingData = computed(() => {
  const fields = [
    'logo_elements',
    'products_description',
    'long_term_goals',
    'logo_reason',
    'desired_feelings',
    'main_competitors',
    'competitors_differentials',
    'target_audience',
    'preferred_style',
    'preferred_colors',
    'colors_to_avoid',
    'inspiring_logos',
    'inspiring_logos_observations',
    'typography_style',
  ]
  return fields.some(field => props.service?.[field])
})

const statusLabels = computed(() => props.statusLabels || {})
const priorityLabels = computed(() => props.priorityLabels || {})

const formatDate = (date: string | null) => {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('pt-BR', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const isImageFile = (path: string) => {
  const imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.webp', '.svg']
  return imageExtensions.some(ext => path.toLowerCase().endsWith(ext))
}

const getFileName = (path: string) => {
  return path.split('/').pop() || 'arquivo'
}

const getStatusClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    in_progress: 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    awaiting_review: 'px-2 py-1 rounded bg-purple-900/50 text-purple-400',
    rejected: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    completed: 'px-2 py-1 rounded bg-green-900/50 text-green-400',
  }
  return classes[status] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const getPriorityClass = (priority: string) => {
  const classes: Record<string, string> = {
    low: 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    medium: 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    high: 'px-2 py-1 rounded bg-orange-900/50 text-orange-400',
    urgent: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
  }
  return classes[priority] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const statusBadgeClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'bg-yellow-900 text-yellow-200 border border-yellow-700',
    in_progress: 'bg-blue-900 text-blue-200 border border-blue-700',
    awaiting_review: 'bg-orange-900 text-orange-200 border border-orange-700',
    rejected: 'bg-red-900 text-red-200 border border-red-700',
    completed: 'bg-green-900 text-green-200 border border-green-700',
  }
  return classes[status] || 'bg-neutral-700 text-neutral-200'
}

const priorityBadgeClass = (priority: string) => {
  const classes: Record<string, string> = {
    low: 'bg-blue-900 text-blue-200 border border-blue-700',
    medium: 'bg-yellow-900 text-yellow-200 border border-yellow-700',
    high: 'bg-orange-900 text-orange-200 border border-orange-700',
    urgent: 'bg-red-900 text-red-200 border border-red-700',
  }
  return classes[priority] || 'bg-neutral-700 text-neutral-200'
}

// Funções do carrossel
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
</script>
