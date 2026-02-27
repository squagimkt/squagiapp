<template>
  <AppLayout>
    <Head :title="`Editar Solicitação de Logo - ${service?.name || 'Carregando...'}`" />

    <section class="p-4 md:p-6">
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Editar Solicitação de Logo</h1>
        <p class="text-neutral-400 text-sm mt-1">ID: {{ service?.id }}</p>
      </div>

      <!-- Alerta de erro geral -->
      <div v-if="Object.keys(assignerForm.errors).length > 0 || Object.keys(statusForm.errors).length > 0" class="mb-4 p-4 bg-red-900 border border-red-700 rounded text-red-100">
        <p class="font-semibold mb-2">Erro ao atualizar:</p>
        <ul class="list-disc list-inside">
          <li v-for="(message, field) in {...assignerForm.errors, ...statusForm.errors}" :key="field" class="text-sm">
            {{ Array.isArray(message) ? message[0] : message }}
          </li>
        </ul>
      </div>

      <!-- Modal de Confirmação de Cancelamento -->
      <div v-if="showCancelModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 w-96">
          <div class="mb-6">
            <h3 class="text-lg font-semibold text-neutral-100 mb-2">Cancelar Solicitação</h3>
            <p class="text-neutral-400 text-sm">Tem certeza que deseja cancelar esta solicitação? <strong>Essa ação não pode ser desfeita.</strong></p>
          </div>

          <div class="flex gap-3">
            <button
              @click="confirmCancel"
              :disabled="isCanceling"
              class="flex-1 px-4 py-2 bg-red-700 hover:bg-red-600 disabled:bg-red-800 disabled:cursor-not-allowed text-white font-medium rounded text-sm transition"
            >
              {{ isCanceling ? 'Cancelando...' : 'Sim, Cancelar' }}
            </button>
            <button
              @click="showCancelModal = false"
              :disabled="isCanceling"
              class="flex-1 px-4 py-2 bg-neutral-700 hover:bg-neutral-600 disabled:bg-neutral-800 disabled:opacity-50 text-neutral-100 font-medium rounded text-sm transition"
            >
              Voltar
            </button>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Esquerda: Informações do Serviço -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Card: Status e Informações Básicas -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Informações da Solicitação</h2>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div>
                <p class="text-neutral-400 text-sm">Status</p>
                <p class="text-neutral-100 font-medium">{{ statusLabels[service?.status] || service?.status }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Prioridade</p>
                <p class="text-neutral-100 font-medium">{{ priorityLabels[service?.priority] || service?.priority }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Tipo</p>
                <p class="text-neutral-100 font-medium">{{ typeLabels[service?.type] || service?.type }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Designer</p>
                <p class="text-neutral-100 font-medium">{{ service?.collaborator?.name || 'Não atribuído' }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Empresa</p>
                <p class="text-neutral-100 font-medium text-sm">{{ service?.company?.name }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Criada em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.created_at) }}</p>
              </div>
            </div>
          </div>

          <!-- Card: Briefing -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing do Logo</h2>

            <div class="space-y-4">
              <div v-if="service?.briefing?.logo_elements">
                <p class="text-neutral-400 text-sm font-medium">Elementos do Logo</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.logo_elements }}</p>
              </div>

              <div v-if="service?.briefing?.products_description">
                <p class="text-neutral-400 text-sm font-medium">Produtos e Serviços</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.products_description }}</p>
              </div>

              <div v-if="service?.briefing?.long_term_goals">
                <p class="text-neutral-400 text-sm font-medium">Metas a Longo Prazo</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.long_term_goals }}</p>
              </div>

              <div v-if="service?.briefing?.logo_reason">
                <p class="text-neutral-400 text-sm font-medium">Motivo do Logo</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.logo_reason }}</p>
              </div>

              <div v-if="service?.briefing?.desired_feelings">
                <p class="text-neutral-400 text-sm font-medium">Sensações e Mensagens</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.desired_feelings }}</p>
              </div>

              <div v-if="service?.briefing?.main_competitors">
                <p class="text-neutral-400 text-sm font-medium">Principais Concorrentes</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.main_competitors }}</p>
              </div>

              <div v-if="service?.briefing?.competitors_differentials">
                <p class="text-neutral-400 text-sm font-medium">Diferenciais dos Concorrentes</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.competitors_differentials }}</p>
              </div>

              <div v-if="service?.briefing?.target_audience">
                <p class="text-neutral-400 text-sm font-medium">Perfil do Público-Alvo</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.target_audience }}</p>
              </div>

              <div v-if="service?.briefing?.preferred_style">
                <p class="text-neutral-400 text-sm font-medium">Estilo Preferido</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.preferred_style }}</p>
              </div>

              <div v-if="service?.briefing?.preferred_colors">
                <p class="text-neutral-400 text-sm font-medium">Preferência de Cores</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.preferred_colors }}</p>
              </div>

              <div v-if="service?.briefing?.colors_to_avoid">
                <p class="text-neutral-400 text-sm font-medium">Cores a Evitar</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.colors_to_avoid }}</p>
              </div>

              <div v-if="service?.briefing?.inspiring_logos">
                <p class="text-neutral-400 text-sm font-medium">Logos Inspiradores</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.inspiring_logos }}</p>
              </div>

              <div v-if="service?.briefing?.inspiring_logos_observations">
                <p class="text-neutral-400 text-sm font-medium">O que Chamou Atenção</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.inspiring_logos_observations }}</p>
              </div>

              <div v-if="service?.briefing?.typography_style">
                <p class="text-neutral-400 text-sm font-medium">Tipografia</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.typography_style }}</p>
              </div>

              <div v-if="service?.briefing?.reference_file_path">
                <p class="text-neutral-400 text-sm font-medium">Arquivo de Referência</p>
                <p class="text-neutral-100 mt-1">{{ service.briefing.reference_file_path }}</p>
              </div>

              <div v-if="!Object.values(service?.briefing || {}).some(v => v)" class="text-neutral-400 italic">
                Nenhum dado de briefing fornecido.
              </div>
            </div>
          </div>
        </div>

        <!-- Coluna Direita: Ações -->
        <div class="space-y-6">
          <!-- Card: Atribuir Designer -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Designer Responsável</h3>

            <form @submit.prevent="assignDesigner" class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Selecione um Designer
                </label>
                <select v-model="assignerForm.collaborator_id"
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                  :class="{ 'border-red-500': assignerForm.errors.collaborator_id }"
                >
                  <option value="">Nenhum</option>
                  <option v-for="collaborator in collaborators" :key="collaborator.id" :value="collaborator.id">
                    {{ collaborator.name }}
                  </option>
                </select>
                <p v-if="assignerForm.errors.collaborator_id" class="text-red-400 text-sm mt-1">
                  {{ assignerForm.errors.collaborator_id }}
                </p>
              </div>

              <button type="submit" :disabled="assignSubmitting"
                class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-800 disabled:cursor-not-allowed text-white rounded font-medium text-sm"
              >
                {{ assignSubmitting ? 'Atribuindo...' : 'Atribuir Designer' }}
              </button>
            </form>
          </div>

          <!-- Card: Mudar Status -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Alterar Status</h3>

            <form @submit.prevent="changeStatus" class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Novo Status
                </label>
                <select v-model="statusForm.logo_status"
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                  :class="{ 'border-red-500': statusForm.errors.logo_status }"
                >
                  <option v-for="(label, value) in logoStatuses" :key="value" :value="value">
                    {{ label }}
                  </option>
                </select>
                <p v-if="statusForm.errors.logo_status" class="text-red-400 text-sm mt-1">
                  {{ statusForm.errors.logo_status }}
                </p>
              </div>

              <button type="submit" :disabled="statusSubmitting"
                class="w-full px-4 py-2 bg-green-600 hover:bg-green-700 disabled:bg-green-800 disabled:cursor-not-allowed text-white rounded font-medium text-sm"
              >
                {{ statusSubmitting ? 'Atualizando...' : 'Atualizar Status' }}
              </button>
            </form>
          </div>

          <!-- Botão Cancelar -->
          <button
            @click="showCancelModal = true"
            :disabled="isCanceling"
            class="block w-full px-4 py-2 bg-red-700 hover:bg-red-600 disabled:bg-red-800 disabled:cursor-not-allowed text-white rounded font-medium text-sm text-center transition"
          >
            ✕ Cancelar Solicitação
          </button>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  service: any
  collaborators: any[]
  statuses: Record<string, string>
  logoStatuses: Record<string, string>
  priorities: Record<string, string>
}>()

const assignSubmitting = ref(false)
const statusSubmitting = ref(false)
const isCanceling = ref(false)
const showCancelModal = ref(false)

const assignerForm = useForm({
  collaborator_id: props.service?.collaborator_id || '',
})

const statusForm = useForm({
  logo_status: props.service?.logo_status || 'pending',
})

const errors = computed(() => ({
  ...assignerForm.errors,
  ...statusForm.errors,
}))

const statusLabels = computed(() => props.statuses || {})
const priorityLabels = computed(() => props.priorities || {})

const typeLabels = {
  development: 'Desenvolver',
  vectorization: 'Vetorizar',
}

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

const assignDesigner = () => {
  assignSubmitting.value = true
  assignerForm.patch(route('admin.logos.assign-collaborator', props.service.id), {
    onFinish: () => {
      assignSubmitting.value = false
    }
  })
}

const changeStatus = () => {
  statusSubmitting.value = true
  statusForm.patch(route('admin.logos.update', props.service.id), {
    onFinish: () => {
      statusSubmitting.value = false
    }
  })
}

const cancelService = async () => {
  isCanceling.value = true
  try {
    await router.patch(`/admin/logos/${props.service.id}`, {
      status: 'canceled'
    }, {
      preserveState: false,
      preserveScroll: false,
    })
  } catch (error) {
    console.error('Erro ao cancelar solicitação:', error)
    isCanceling.value = false
    showCancelModal.value = false
  }
}

const confirmCancel = () => {
  cancelService()
}
</script>
