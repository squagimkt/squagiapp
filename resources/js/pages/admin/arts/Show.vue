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
              <Link
                v-if="canEdit"
                :href="`/admin/arts/${art.service_id}/edit`"
                class="w-full text-left px-4 py-2 text-neutral-200 hover:bg-neutral-700 transition-colors first:rounded-t-lg"
              >
                Editar
              </Link>
              <button
                @click="markAsComplete"
                v-if="art.status !== 'completed'"
                class="w-full text-left px-4 py-2 text-neutral-200 hover:bg-neutral-700 transition-colors"
              >
                Marcar como Concluído
              </button>
              <button
                @click="rejectArt"
                v-if="art.status !== 'rejected' && art.status !== 'completed'"
                class="w-full text-left px-4 py-2 text-neutral-200 hover:bg-neutral-700 transition-colors last:rounded-b-lg"
              >
                Rejeitar
              </button>
            </div>
          </div>
          <h1 class="text-2xl font-bold text-neutral-100">{{ art.title }}</h1>
        </div>
        <Link href="/admin/arts" class="text-neutral-400 hover:text-neutral-100 transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" class="w-6 h-6">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
          </svg>
        </Link>
      </div>

      <!-- Grid principal -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Esquerda: Preview de Arquivo -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Card: Arquivo de Referência - Carrosel -->
          <div v-if="art.reference_file" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 sticky top-5 z-20">
            <!-- Carrosel Container -->
            <div class="relative group">
              <!-- Arquivo Atual -->
              <div class="bg-neutral-700 rounded-lg overflow-hidden">
                <div class="bg-neutral-900 flex items-center justify-center hover:bg-neutral-800 transition relative" style="height: 70vh;">
                  <div v-if="isImageFile(art.reference_file)" class="flex items-center justify-center w-full h-full select-none">
                    <img 
                      :src="`/storage/${art.reference_file}`" 
                      alt="Arquivo de Referência" 
                      class="max-h-full max-w-full object-contain p-4 pointer-events-none" 
                      @contextmenu.prevent
                      @dragstart.prevent
                    />
                  </div>
                  <div v-else class="text-center py-16">
                    <p class="text-neutral-400 text-sm">📄 {{ getFileName(art.reference_file) }}</p>
                    <p class="text-neutral-500 text-xs mt-1">Arquivo</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Botão Download -->
            <div class="mt-4 flex gap-2">
              <a 
                :href="`/storage/${art.reference_file}`"
                target="_blank"
                class="flex-1 px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors text-center text-sm font-medium"
              >
                Download
              </a>
              <button 
                v-if="canEdit"
                @click="removeRefFile"
                type="button"
                class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition-colors text-sm font-medium"
              >
                Remover
              </button>
            </div>
          </div>

          <!-- Card: Template File -->
          <div v-if="art.template_file" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Arquivo de Template</h3>
            
            <div class="flex items-center justify-between p-4 bg-neutral-700 rounded">
              <div class="flex items-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6 text-neutral-400">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0013.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12a3.375 3.375 0 013.375 3.375v1.5a3.375 3.375 0 01-3.375 3.375m-7.5-9l-1.573-3.573" />
                </svg>
                <span class="text-neutral-100">{{ getFileName(art.template_file) }}</span>
              </div>
              <a 
                :href="`/storage/${art.template_file}`"
                target="_blank"
                class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors text-sm"
              >
                Download
              </a>
            </div>
          </div>
        </div>

        <!-- Coluna Direita: Informações -->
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

          <!-- Card: Dimensões -->
          <div v-if="art.width || art.height" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Dimensões</h3>

            <div class="space-y-3">
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Unidade</p>
                <p class="text-neutral-100 font-medium">{{ getUnitLabel(art.unit) }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Largura</p>
                <p class="text-neutral-100 font-medium">{{ art.width }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Altura</p>
                <p class="text-neutral-100 font-medium">{{ art.height }}</p>
              </div>
              <div v-if="art.art_quantity">
                <p class="text-neutral-400 text-xs font-medium uppercase">Quantidade</p>
                <p class="text-neutral-100 font-medium">{{ art.art_quantity }}</p>
              </div>
              <div v-if="art.printing_type">
                <p class="text-neutral-400 text-xs font-medium uppercase">Tipo de Impressão</p>
                <p class="text-neutral-100 font-medium">{{ art.printing_type }}</p>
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
            <div v-else class="text-neutral-500 italic mb-4">
              Nenhum designer atribuído
            </div>
          </div>

          <!-- Card: Descrição -->
          <div v-if="art.description" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Descrição</h3>
            
            <div class="mb-3">
              <span class="text-xs text-neutral-400 font-medium uppercase">Tipo</span>
              <p class="text-neutral-100 text-sm">{{ art.description_type === 'text' ? 'Texto' : 'Áudio' }}</p>
            </div>

            <p class="text-neutral-300 text-sm whitespace-pre-wrap">{{ art.description }}</p>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  art: any
}>()

const isActionMenuOpen = ref(false)

const canEdit = computed(() => {
  return ['pending', 'waiting_payment', 'in_progress'].includes(props.art.status)
})

const markAsComplete = () => {
  isActionMenuOpen.value = false
  router.patch(`/admin/arts/${props.art.service_id}`, {
    status: 'completed',
  })
}

const rejectArt = () => {
  isActionMenuOpen.value = false
  if (confirm('Tem certeza que deseja rejeitar esta solicitação?')) {
    router.patch(`/admin/arts/${props.art.service_id}`, {
      status: 'rejected',
    })
  }
}

const removeRefFile = () => {
  if (confirm('Tem certeza que deseja remover o arquivo de referência?')) {
    router.delete(`/admin/arts/${props.art.service_id}/reference-file`, {
      onSuccess: () => {
        // File removed successfully
      },
    })
  }
}

const copyToClipboard = (text: string, label: string) => {
  navigator.clipboard.writeText(text)
  alert(`${label} copiado para a área de transferência!`)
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
    pending: 'px-3 py-1 bg-yellow-900 text-yellow-200 rounded',
    in_progress: 'px-3 py-1 bg-blue-900 text-blue-200 rounded',
    awaiting_review: 'px-3 py-1 bg-purple-900 text-purple-200 rounded',
    rejected: 'px-3 py-1 bg-red-900 text-red-200 rounded',
    completed: 'px-3 py-1 bg-green-900 text-green-200 rounded',
    canceled: 'px-3 py-1 bg-gray-900 text-gray-200 rounded',
    waiting_payment: 'px-3 py-1 bg-orange-900 text-orange-200 rounded',
  }
  return classes[status as keyof typeof classes] || 'px-3 py-1 bg-neutral-700 text-neutral-200 rounded'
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
