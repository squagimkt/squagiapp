<template>
  <AppLayout>
    <Head :title="`Solicitação de Logo - ${service?.id || 'Carregando...'}`" />

    <section class="p-4 md:p-6">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-neutral-100">Solicitação de Logo</h1>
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
          <!-- Card: Referências de Arquivo -->
          <div v-if="referenceFiles.length > 0" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">
              {{ service?.type === 'vectorization' ? 'Imagem para Vetorizar' : 'Arquivos de Referência' }}
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div v-for="(file, idx) in referenceFiles" :key="idx" class="bg-neutral-700 rounded-lg overflow-hidden">
                <a :href="`/storage/${file}`" target="_blank" rel="noopener noreferrer" class="block">
                  <div class="aspect-square bg-neutral-900 flex items-center justify-center hover:bg-neutral-800 transition">
                    <div v-if="isImageFile(file)" class="w-full h-full">
                      <img :src="`/storage/${file}`" :alt="`Referência ${idx + 1}`" class="w-full h-full object-cover" />
                    </div>
                    <div v-else class="text-center">
                      <p class="text-neutral-400 text-sm">📄 {{ getFileName(file) }}</p>
                      <p class="text-neutral-500 text-xs mt-1">Clique para baixar</p>
                    </div>
                  </div>
                </a>
              </div>
            </div>
          </div>

          <!-- Card: Informações Técnicas -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Informações Técnicas</h2>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">ID</p>
                <p class="text-neutral-100 font-semibold mt-1">{{ service?.id }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Tipo</p>
                <p class="text-neutral-100 font-semibold mt-1">{{ typeLabels[service?.logo_type] || service?.logo_type }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Status</p>
                <span class="inline-block mt-1 px-3 py-1 rounded-full text-xs font-medium"
                  :class="statusBadgeClass(service?.logo_status)"
                >
                  {{ statusLabels[service?.logo_status] || service?.logo_status }}
                </span>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Prioridade</p>
                <span class="inline-block mt-1 px-3 py-1 rounded-full text-xs font-medium"
                  :class="priorityBadgeClass(service?.priority)"
                >
                  {{ priorityLabels[service?.priority] || service?.priority }}
                </span>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Solicitado em</p>
                <p class="text-neutral-100 font-medium text-sm mt-1">{{ formatDate(service?.created_at) }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Atualizado em</p>
                <p class="text-neutral-100 font-medium text-sm mt-1">{{ formatDate(service?.updated_at) }}</p>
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
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  service: any
  statusLabels: Record<string, string>
  priorityLabels: Record<string, string>
  logoStatuses: Record<string, string>
}>()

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
</script>
