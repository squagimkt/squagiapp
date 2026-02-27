<template>
  <AppLayout>
    <Head title="Solicitação de Arte" />

    <section class="px-8 md:px-12 pt-6 md:pt-8 pb-4 md:pb-6">
      <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">{{ art.title }}</h1>
        <div class="flex gap-3">
          <Link 
            v-if="canEdit"
            :href="`/admin/arts/${art.service_id}/edit`"
            class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 transition-colors"
          >
            Editar
          </Link>
          <Link 
            href="/admin/arts"
            class="px-4 py-2 rounded bg-neutral-700 text-neutral-100 hover:bg-neutral-600 transition-colors"
          >
            Voltar
          </Link>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Esquerda - Detalhes Principais -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Informações Básicas -->
          <div class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Informações Básicas</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
              <div>
                <span class="text-sm text-neutral-400">Empresa</span>
                <p class="text-neutral-100 font-medium">{{ art.service?.company?.name }}</p>
              </div>
              <div>
                <span class="text-sm text-neutral-400">Tipo de Arte</span>
                <p class="text-neutral-100 font-medium">{{ getTypeLabel(art.type) }}</p>
              </div>
              <div>
                <span class="text-sm text-neutral-400">Prioridade</span>
                <p>
                  <span :class="getPriorityClass(art.priority)">
                    {{ getPriorityLabel(art.priority) }}
                  </span>
                </p>
              </div>
              <div>
                <span class="text-sm text-neutral-400">Status</span>
                <p>
                  <span :class="getStatusClass(art.status)">
                    {{ getStatusLabel(art.status) }}
                  </span>
                </p>
              </div>
            </div>

            <hr class="border-neutral-700 my-4" />

            <!-- Dimensões -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <span class="text-sm text-neutral-400">Unidade</span>
                <p class="text-neutral-100 font-medium">{{ getUnitLabel(art.unit) }}</p>
              </div>
              <div>
                <span class="text-sm text-neutral-400">Largura</span>
                <p class="text-neutral-100 font-medium">{{ art.width }} {{ art.unit }}</p>
              </div>
              <div>
                <span class="text-sm text-neutral-400">Altura</span>
                <p class="text-neutral-100 font-medium">{{ art.height }} {{ art.unit }}</p>
              </div>
            </div>
          </div>

          <!-- Descrição -->
          <div class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Descrição</h2>
            
            <div class="mb-4">
              <span class="text-sm text-neutral-400">Tipo</span>
              <p class="text-neutral-100 font-medium">{{ art.description_type === 'text' ? 'Texto' : 'Áudio' }}</p>
            </div>

            <p v-if="art.description" class="text-neutral-300 whitespace-pre-wrap">{{ art.description }}</p>
            <p v-else class="text-neutral-500 italic">Nenhuma descrição fornecida</p>
          </div>

          <!-- Arquivo de Referência -->
          <div v-if="art.reference_file" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Arquivo de Referência</h2>
            
            <div class="flex items-center justify-between p-4 bg-neutral-700 rounded">
              <div class="flex items-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6 text-neutral-400">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0013.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12a3.375 3.375 0 013.375 3.375v1.5a3.375 3.375 0 01-3.375 3.375m-7.5-9l-1.573-3.573" />
                </svg>
                <span class="text-neutral-100">{{ getFileName(art.reference_file) }}</span>
              </div>
              <a 
                :href="`/storage/${art.reference_file}`"
                target="_blank"
                class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors text-sm"
              >
                Download
              </a>
            </div>

            <button 
              v-if="canEdit"
              @click="removeRefFile"
              type="button"
              class="mt-3 px-3 py-1 bg-red-600 text-white rounded hover:bg-red-700 transition-colors text-sm"
            >
              Remover arquivo
            </button>
          </div>
        </div>

        <!-- Coluna Direita - Informações de Trabalho -->
        <div class="space-y-6">
          <!-- Data e Criação -->
          <div class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Cronograma</h2>
            
            <div class="space-y-3">
              <div>
                <span class="text-sm text-neutral-400">Criado em</span>
                <p class="text-neutral-100 font-medium">{{ formatDateTime(art.created_at) }}</p>
              </div>
              <div>
                <span class="text-sm text-neutral-400">Atualizado em</span>
                <p class="text-neutral-100 font-medium">{{ formatDateTime(art.updated_at) }}</p>
              </div>
              <div v-if="art.service?.completed_at">
                <span class="text-sm text-neutral-400">Concluído em</span>
                <p class="text-neutral-100 font-medium">{{ formatDateTime(art.service.completed_at) }}</p>
              </div>
            </div>
          </div>

          <!-- Designer Atribuído -->
          <div class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Designer</h2>
            
            <div v-if="art.service?.collaborator" class="flex items-center gap-3 p-3 bg-neutral-700 rounded mb-4">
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

            <button 
              v-if="canAssignCollaborator"
              @click="showAssignForm = !showAssignForm"
              type="button"
              class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors"
            >
              {{ showAssignForm ? 'Cancelar' : 'Atribuir Designer' }}
            </button>

            <!-- Formulário de Atribuição -->
            <div v-if="showAssignForm" class="mt-4">
              <select 
                v-model="selectedCollaborator"
                class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600 mb-3"
              >
                <option value="">Selecione um designer...</option>
                <option v-for="collab in collaborators" :key="collab.id" :value="collab.id">
                  {{ collab.first_name }} {{ collab.last_name }}
                </option>
              </select>
              <button 
                @click="assignCollaborator"
                :disabled="!selectedCollaborator || assigningCollaborator"
                type="button"
                class="w-full px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition-colors disabled:opacity-50"
              >
                {{ assigningCollaborator ? 'Atribuindo...' : 'Confirmar' }}
              </button>
            </div>
          </div>

          <!-- Horas Trabalhadas -->
          <div v-if="totalHoursWorked" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Tempo de Trabalho</h2>
            
            <div class="text-center">
              <p class="text-3xl font-bold text-blue-400">{{ totalHoursWorked }}</p>
              <p class="text-neutral-400 text-sm">horas trabalhadas</p>
            </div>
          </div>

          <!-- Ações Rápidas -->
          <div class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Ações</h2>
            
            <div class="space-y-2">
              <button 
                v-if="art.status !== 'completed'"
                @click="markAsComplete"
                type="button"
                class="w-full px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition-colors text-sm"
              >
                Marcar como Concluído
              </button>
              <button 
                v-if="art.status !== 'rejected' && art.status !== 'completed'"
                @click="rejectArt"
                type="button"
                class="w-full px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition-colors text-sm"
              >
                Rejeitar
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const page = usePage()

const props = defineProps<{
  art: any
  collaborators: any[]
}>()

const showAssignForm = ref(false)
const selectedCollaborator = ref('')
const assigningCollaborator = ref(false)

const canEdit = computed(() => {
  return ['pending', 'waiting_payment', 'in_progress'].includes(props.art.status)
})

const canAssignCollaborator = computed(() => {
  return !props.art.service?.collaborator && ['pending', 'waiting_payment'].includes(props.art.status)
})

const totalHoursWorked = computed(() => {
  if (!props.art.total_hours_worked) return null
  return props.art.total_hours_worked.toFixed(1)
})

const assignCollaborator = async () => {
  if (!selectedCollaborator.value) return

  assigningCollaborator.value = true

  router.post(`/admin/arts/${props.art.service_id}/assign-collaborator`, {
    collaborator_id: selectedCollaborator.value,
  }, {
    onSuccess: () => {
      showAssignForm.value = false
      selectedCollaborator.value = ''
      assigningCollaborator.value = false
    },
    onError: () => {
      assigningCollaborator.value = false
    },
  })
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

const markAsComplete = () => {
  router.patch(`/admin/arts/${props.art.service_id}`, {
    status: 'completed',
  })
}

const rejectArt = () => {
  if (confirm('Tem certeza que deseja rejeitar esta solicitação?')) {
    router.patch(`/admin/arts/${props.art.service_id}`, {
      status: 'rejected',
    })
  }
}

const getStatusLabel = (status: string) => {
  const labels = {
    pending: 'Pendente',
    in_progress: 'Em Andamento',
    awaiting_review: 'Aguardando Revisão',
    rejected: 'Reprovado',
    completed: 'Concluído',
    canceled: 'Cancelado',
    waiting_payment: 'Aguardando Pagamento',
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
    custom: 'Customizado',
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

const getFileName = (path: string) => {
  return path.split('/').pop() || 'Arquivo'
}

const getInitials = (user: any) => {
  if (!user) return '?'
  return `${user.first_name?.[0] || ''}${user.last_name?.[0] || ''}`.toUpperCase()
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

import { computed } from 'vue'
</script>
