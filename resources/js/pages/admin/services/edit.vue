<template>
  <AppLayout>
    <Head title="Editar Solicitação de Logo" />

    <section class="p-4 md:p-6">
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Solicitação #{{ service.id }}</h1>
        <p class="text-neutral-400 text-sm mt-1">{{ service.company?.name }}</p>
      </div>

      <!-- Alerta de sucesso -->
      <div v-if="flash.message" class="mb-4 p-4 bg-green-900 border border-green-700 rounded text-green-100">
        {{ flash.message }}
      </div>

      <!-- Alerta de erro -->
      <div v-if="Object.keys(errors).length > 0" class="mb-4 p-4 bg-red-900 border border-red-700 rounded text-red-100">
        <p class="font-semibold mb-2">Erro:</p>
        <ul class="list-disc list-inside">
          <li v-for="(message, field) in errors" :key="field">
            {{ Array.isArray(message) ? message[0] : message }}
          </li>
        </ul>
      </div>

      <!-- Informações do Serviço -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-4">
          <p class="text-neutral-400 text-sm">Status</p>
          <p class="text-lg font-semibold text-neutral-100">{{ getStatusLabel(service.status) }}</p>
        </div>
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-4">
          <p class="text-neutral-400 text-sm">Prioridade</p>
          <p class="text-lg font-semibold" :class="{
            'text-blue-400': service.logo_details?.priority === 'low',
            'text-yellow-400': service.logo_details?.priority === 'medium',
            'text-orange-400': service.logo_details?.priority === 'high',
            'text-red-400': service.logo_details?.priority === 'urgent',
          }">
            {{ getPriorityLabel(service.logo_details?.priority) }}
          </p>
        </div>
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-4">
          <p class="text-neutral-400 text-sm">Criado em</p>
          <p class="text-lg font-semibold text-neutral-100">{{ formatDate(service.created_at) }}</p>
        </div>
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-4">
          <p class="text-neutral-400 text-sm">Designer</p>
          <p class="text-lg font-semibold text-neutral-100">{{ service.collaborator?.name || 'Não atribuído' }}</p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Principal - Briefing -->
        <div class="lg:col-span-2">
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing do Logo</h2>

            <div v-if="service.logo_details" class="space-y-4">
              <div v-if="service.logo_details.logo_elements">
                <h3 class="text-sm font-semibold text-neutral-300">Elementos do Logo</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.logo_elements }}</p>
              </div>

              <div v-if="service.logo_details.products_description">
                <h3 class="text-sm font-semibold text-neutral-300">Produtos e Serviços</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.products_description }}</p>
              </div>

              <div v-if="service.logo_details.long_term_goals">
                <h3 class="text-sm font-semibold text-neutral-300">Metas a Longo Prazo</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.long_term_goals }}</p>
              </div>

              <div v-if="service.logo_details.logo_reason">
                <h3 class="text-sm font-semibold text-neutral-300">Motivo do Logo</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.logo_reason }}</p>
              </div>

              <div v-if="service.logo_details.desired_feelings">
                <h3 class="text-sm font-semibold text-neutral-300">Sensações e Mensagens</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.desired_feelings }}</p>
              </div>

              <div v-if="service.logo_details.main_competitors">
                <h3 class="text-sm font-semibold text-neutral-300">Principais Concorrentes</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.main_competitors }}</p>
              </div>

              <div v-if="service.logo_details.competitors_differentials">
                <h3 class="text-sm font-semibold text-neutral-300">Diferenciais dos Concorrentes</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.competitors_differentials }}</p>
              </div>

              <div v-if="service.logo_details.target_audience">
                <h3 class="text-sm font-semibold text-neutral-300">Público-Alvo</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.target_audience }}</p>
              </div>

              <div v-if="service.logo_details.preferred_style">
                <h3 class="text-sm font-semibold text-neutral-300">Estilo Preferido</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.preferred_style }}</p>
              </div>

              <div v-if="service.logo_details.preferred_colors">
                <h3 class="text-sm font-semibold text-neutral-300">Preferência de Cores</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.preferred_colors }}</p>
              </div>

              <div v-if="service.logo_details.colors_to_avoid">
                <h3 class="text-sm font-semibold text-neutral-300">Cores a Evitar</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.colors_to_avoid }}</p>
              </div>

              <div v-if="service.logo_details.inspiring_logos">
                <h3 class="text-sm font-semibold text-neutral-300">Logos Inspiradores</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.inspiring_logos }}</p>
              </div>

              <div v-if="service.logo_details.inspiring_logos_observations">
                <h3 class="text-sm font-semibold text-neutral-300">O que Chamou Atenção</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.inspiring_logos_observations }}</p>
              </div>

              <div v-if="service.logo_details.typography_style">
                <h3 class="text-sm font-semibold text-neutral-300">Tipografia</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.typography_style }}</p>
              </div>

              <div v-if="service.logo_details.reference_file_path">
                <h3 class="text-sm font-semibold text-neutral-300">Arquivo de Referência</h3>
                <p class="text-neutral-400 mt-1">{{ service.logo_details.reference_file_path }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Coluna Lateral - Ações -->
        <div>
          <!-- Atribuir Designer -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 mb-4">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Atribuir Designer</h2>

            <form @submit.prevent="assignCollaborator" class="space-y-3">
              <select v-model="assignForm.collaborator_id"
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
              >
                <option value="">Selecione um designer</option>
                <option v-for="collab in collaborators" :key="collab.id" :value="collab.id">
                  {{ collab.name }}
                </option>
              </select>

              <button type="submit" :disabled="!assignForm.collaborator_id || assigningDesigner"
                class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-800 disabled:cursor-not-allowed text-white rounded font-medium"
              >
                {{ assigningDesigner ? 'Atribuindo...' : 'Atribuir Designer' }}
              </button>
            </form>
          </div>

          <!-- Mudar Status -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Mudar Status</h2>

            <form @submit.prevent="updateService" class="space-y-3">
              <select v-model="statusForm.status"
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
              >
                <option v-for="(label, value) in statuses" :key="value" :value="value">
                  {{ label }}
                </option>
              </select>

              <button type="submit" :disabled="updatingStatus"
                class="w-full px-4 py-2 bg-green-600 hover:bg-green-700 disabled:bg-green-800 disabled:cursor-not-allowed text-white rounded font-medium"
              >
                {{ updatingStatus ? 'Atualizando...' : 'Atualizar Status' }}
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Voltar -->
      <div class="mt-6">
        <Link href="/admin/services"
          class="text-blue-400 hover:text-blue-300 underline"
        >
          ← Voltar para Solicitações
        </Link>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  service: any
  collaborators: any[]
  statuses: Record<string, string>
  logoStatuses: Record<string, string>
  priorities: Record<string, string>
  flash?: any
  errors?: any
}>()

const flash = ref(props.flash || {})
const errors = ref(props.errors || {})
const assigningDesigner = ref(false)
const updatingStatus = ref(false)

const assignForm = useForm({
  collaborator_id: '',
})

const statusForm = useForm({
  status: props.service.status,
})

const assignCollaborator = () => {
  assigningDesigner.value = true
  assignForm.post(route('admin.services.assign-collaborator', props.service.id), {
    onFinish: () => {
      assigningDesigner.value = false
    }
  })
}

const updateService = () => {
  updatingStatus.value = true
  statusForm.patch(route('admin.services.update', props.service.id), {
    onFinish: () => {
      updatingStatus.value = false
    }
  })
}

const getStatusLabel = (status: string) => {
  const labels: any = {
    pending: 'Pendente',
    in_progress: 'Em Andamento',
    completed: 'Concluído',
  }
  return labels[status] || status
}

const getPriorityLabel = (priority: string) => {
  const labels: any = {
    low: 'Baixa',
    medium: 'Média',
    high: 'Alta',
    urgent: 'Urgente',
  }
  return labels[priority] || priority
}

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}
</script>
