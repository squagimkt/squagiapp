<template>
  <AppLayout>
    <Head title="Detalhes do Registro" />
    
    <section class="p-4 md:p-6">
      <!-- Header -->
      <div class="flex justify-between items-start mb-6">
        <div>
          <h1 class="text-2xl font-bold text-neutral-100">Detalhes do Registro</h1>
          <p class="mt-2 text-neutral-400">{{ log.description }}</p>
        </div>
        <button @click="goBack" class="px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-100 rounded transition-colors">
          ← Voltar
        </button>
      </div>

      <!-- Main Info Card -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-6 border-b border-neutral-700">
          <div>
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Ação</p>
            <span class="inline-block px-3 py-1 rounded text-sm font-medium" :class="getActionBadgeClass(log.action)">
              {{ formatAction(log.action) }}
            </span>
          </div>

          <div>
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Tipo de Usuário</p>
            <span class="inline-block px-3 py-1 rounded text-sm font-medium" :class="getUserTypeBadgeClass(log.user_type)">
              {{ getUserTypeLabel(log.user_type) }}
            </span>
          </div>

          <div>
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Usuário</p>
            <p class="text-neutral-100">
              <span v-if="log.user && log.user.first_name">{{ log.user.first_name }} {{ log.user.last_name || '' }}</span>
              <span v-else-if="log.user_name">{{ log.user_name }}</span>
              <span v-else>Sistema (Automático)</span>
            </p>
            <p v-if="log.user && log.user.email" class="text-xs text-neutral-400 mt-1">{{ log.user.email }}</p>
          </div>

          <div>
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Categoria</p>
            <p class="text-neutral-100">{{ formatCategory(log.category) }}</p>
          </div>

          <div>
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Modelo Afetado</p>
            <p class="text-neutral-100">{{ log.model_type }} <span class="text-neutral-400">(ID: {{ log.model_id }})</span></p>
          </div>

          <div>
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Data e Hora</p>
            <p class="text-neutral-100">{{ formatDate(log.created_at) }}</p>
          </div>

          <div v-if="log.ip_address">
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Endereço IP</p>
            <p class="text-neutral-100 font-mono">{{ log.ip_address }}</p>
          </div>

          <div v-if="log.company_id">
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Empresa</p>
            <p class="text-neutral-100">{{ log.company?.name || 'N/A' }}</p>
          </div>
        </div>

        <!-- Description -->
        <div class="p-6 border-b border-neutral-700">
          <p class="text-xs font-semibold text-neutral-400 uppercase mb-3">Descrição Completa</p>
          <p class="text-neutral-300 whitespace-pre-wrap">{{ log.description }}</p>
        </div>
      </div>

      <!-- Changes Section -->
      <div v-if="log.changes && log.changes.length > 0" class="bg-neutral-800 rounded-lg overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-neutral-700 bg-neutral-700">
          <h2 class="text-lg font-bold text-neutral-100">Alterações de Campo</h2>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-4 py-3 text-left text-xs font-medium text-neutral-300">Campo</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-neutral-300">Valor Anterior</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-neutral-300">Novo Valor</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <tr v-for="change in log.changes" :key="change.id" class="hover:bg-neutral-700">
                <td class="px-4 py-3 font-mono text-sm text-neutral-100">{{ change.field_name }}</td>
                <td class="px-4 py-3">
                  <span class="inline-block px-3 py-1 bg-red-500/20 text-red-300 rounded text-sm font-mono">
                    {{ change.old_value || '(vazio)' }}
                  </span>
                </td>
                <td class="px-4 py-3">
                  <span class="inline-block px-3 py-1 bg-green-500/20 text-green-300 rounded text-sm font-mono">
                    {{ change.new_value || '(vazio)' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Metadata Section -->
      <div v-if="log.meta && log.meta.length > 0" class="bg-neutral-800 rounded-lg overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-neutral-700 bg-neutral-700">
          <h2 class="text-lg font-bold text-neutral-100">Metadados</h2>
        </div>
        <div class="p-6">
          <div v-for="meta in log.meta" :key="meta.id" class="flex justify-between py-3 border-b border-neutral-700 last:border-0">
            <span class="font-medium text-neutral-300">{{ meta.key }}:</span>
            <span class="text-neutral-400 font-mono">{{ meta.value }}</span>
          </div>
        </div>
      </div>

      <!-- Related Actions Section -->
      <div v-if="log.related_id" class="bg-neutral-800 rounded-lg overflow-hidden p-6">
        <h2 class="text-lg font-bold text-neutral-100 mb-3">Ação Relacionada</h2>
        <p class="text-neutral-400 mb-4">
          Esta ação está relacionada ao registro {{ log.related_type }} (ID: {{ log.related_id }})
        </p>
        <button @click="goToRelated(log.related_id)" 
          class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded transition-colors">
          Ver ação relacionada
        </button>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { defineAsyncComponent } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const page = usePage()

const log = (page.props as any).log || {}

function formatAction(action: string): string {
  const actions: Record<string, string> = {
    'created': 'Criado',
    'updated': 'Atualizado',
    'deleted': 'Deletado',
    'viewed': 'Visualizado',
    'sent': 'Enviado',
    'imported': 'Importado',
    'exported': 'Exportado'
  }
  return actions[action] || action
}

function formatCategory(category: string): string {
  const categories: Record<string, string> = {
    'financial': 'Financeiro',
    'lead': 'Lead',
    'system': 'Sistema',
    'notification': 'Notificação',
    'user': 'Usuário',
    'company': 'Empresa',
    'security': 'Segurança',
    'integration': 'Integração'
  }
  return categories[category] || category
}

function getActionBadgeClass(action: string): string {
  const classes: Record<string, string> = {
    'created': 'bg-green-500/20 text-green-300',
    'updated': 'bg-blue-500/20 text-blue-300',
    'deleted': 'bg-red-500/20 text-red-300',
    'viewed': 'bg-purple-500/20 text-purple-300',
    'sent': 'bg-orange-500/20 text-orange-300',
    'imported': 'bg-indigo-500/20 text-indigo-300',
    'exported': 'bg-pink-500/20 text-pink-300'
  }
  return classes[action] || 'bg-gray-500/20 text-gray-300'
}

function getUserTypeLabel(userType: string): string {
  const labels: Record<string, string> = {
    'user': 'Usuário',
    'system': 'Sistema',
    'webhook': 'Webhook'
  }
  return labels[userType] || userType
}

function getUserTypeBadgeClass(userType: string): string {
  const classes: Record<string, string> = {
    'user': 'bg-blue-500/20 text-blue-300',
    'system': 'bg-gray-500/20 text-gray-300',
    'webhook': 'bg-purple-500/20 text-purple-300'
  }
  return classes[userType] || 'bg-gray-500/20 text-gray-300'
}

function formatDate(date: string): string {
  return new Date(date).toLocaleString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit'
  })
}

function goBack() {
  router.get(route('logs.index'))
}

function goToRelated(relatedId: number) {
  router.get(route('logs.show', relatedId))
}
</script>