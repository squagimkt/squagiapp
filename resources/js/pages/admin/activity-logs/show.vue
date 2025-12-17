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
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Categoria</p>
            <p class="text-neutral-100">{{ formatCategory(log.category) }}</p>
          </div>

          <div>
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Modelo Afetado</p>
            <p class="text-neutral-100">{{ log.model_type }} <span class="text-neutral-400">(ID: {{ log.model_id }})</span></p>
            
            <!-- Se for operação de User, mostrar detalhes -->
            <div v-if="isUserOperation" class="mt-3 pt-3 border-t border-neutral-700">
              <div class="grid grid-cols-1 gap-2 text-xs">
                <div>
                  <span class="text-neutral-400">Nome:</span>
                  <span class="text-neutral-100 ml-2 font-medium">{{ getMetaValue('user_name') || getMetaValue('created_user_name') || getMetaValue('deleted_name') || '—' }}</span>
                </div>
                <div>
                  <span class="text-neutral-400">Email:</span>
                  <span class="text-neutral-100 ml-2 font-mono">{{ getMetaValue('user_email') || getMetaValue('created_email') || getMetaValue('deleted_email') || '—' }}</span>
                </div>
                <div>
                  <span class="text-neutral-400">WhatsApp:</span>
                  <span class="text-neutral-100 ml-2 font-mono">{{ getMetaValue('user_phone') || getMetaValue('created_phone') || getMetaValue('deleted_phone') || '—' }}</span>
                </div>
                <div>
                  <span class="text-neutral-400">ID:</span>
                  <span class="text-neutral-100 ml-2 font-bold">{{ getMetaValue('user_id') || getMetaValue('created_user_id') || getMetaValue('deleted_id') || log.model_id }}</span>
                </div>
              </div>
            </div>
          </div>

          <div>
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Data e Hora</p>
            <p class="text-neutral-100">{{ formatDate(log.created_at) }}</p>
          </div>

          <div v-if="log.ip_address">
            <p class="text-xs font-semibold text-neutral-400 uppercase mb-2">Endereço IP</p>
            <p class="text-neutral-100 font-mono text-sm">{{ log.ip_address }}</p>
          </div>
        </div>
      </div>

      <!-- Description -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden mb-6 p-6 border-b border-neutral-700">
        <p class="text-xs font-semibold text-neutral-400 uppercase mb-3">Descrição</p>
        <p class="text-neutral-300 whitespace-pre-wrap">{{ log.description }}</p>
      </div>

      <!-- Quem Realizou a Operação -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden mb-6 p-6 border border-blue-500/30">
        <h2 class="text-lg font-bold text-blue-300 mb-4">👤 Realizou a Operação</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-neutral-700/50 p-4 rounded">
            <p class="text-xs text-neutral-400 uppercase mb-2">Nome</p>
            <p class="text-neutral-100 font-medium">
              <span v-if="log.user && log.user.first_name">{{ log.user.first_name }} {{ log.user.last_name || '' }}</span>
              <span v-else-if="log.user_name">{{ log.user_name }}</span>
              <span v-else class="text-neutral-400">Sistema (Automático)</span>
            </p>
          </div>
          <div class="bg-neutral-700/50 p-4 rounded">
            <p class="text-xs text-neutral-400 uppercase mb-2">Email</p>
            <p class="text-neutral-100 font-mono text-sm">
              {{ log.user?.email || '—' }}
            </p>
          </div>
          <div class="bg-neutral-700/50 p-4 rounded">
            <p class="text-xs text-neutral-400 uppercase mb-2">WhatsApp</p>
            <p class="text-neutral-100 font-mono text-sm">
              {{ log.user?.phone || '—' }}
            </p>
          </div>
          <div class="bg-neutral-700/50 p-4 rounded">
            <p class="text-xs text-neutral-400 uppercase mb-2">ID Usuário</p>
            <p class="text-neutral-100 font-mono text-sm font-bold">
              {{ log.user_id || 'N/A' }}
            </p>
          </div>
        </div>
      </div>

      <!-- O QUE FOI CRIADO/ATUALIZADO/DELETADO -->
      <div v-if="hasContextualInfo" class="bg-neutral-800 rounded-lg overflow-hidden mb-6 p-6 border border-purple-500/30">
        <h2 class="text-lg font-bold text-purple-300 mb-4">📋 O que foi {{ formatAction(log.action).toLowerCase() }}</h2>
        <div class="space-y-6">
          
          <!-- CREATE/UPDATE/DELETE de Usuário -->
          <div v-if="isUserOperation" class="border-l-4 pl-4" :class="getBorderColorForAction(log.action)">
            <h3 class="font-semibold mb-3" :class="getTextColorForAction(log.action)">
              {{ getOperationIcon(log.action, 'User') }} Usuário
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
              <div class="bg-neutral-700/50 p-3 rounded">
                <p class="text-xs text-neutral-400 uppercase mb-1">Nome Completo</p>
                <p class="text-neutral-100 font-medium text-sm">
                  {{ getMetaValue('user_name') || getMetaValue('created_user_name') || getMetaValue('deleted_name') || '—' }}
                </p>
              </div>
              <div class="bg-neutral-700/50 p-3 rounded">
                <p class="text-xs text-neutral-400 uppercase mb-1">Email</p>
                <p class="text-neutral-100 font-mono text-xs">
                  {{ getMetaValue('user_email') || getMetaValue('created_email') || getMetaValue('deleted_email') || '—' }}
                </p>
              </div>
              <div class="bg-neutral-700/50 p-3 rounded">
                <p class="text-xs text-neutral-400 uppercase mb-1">WhatsApp</p>
                <p class="text-neutral-100 font-mono text-xs">
                  {{ getMetaValue('user_phone') || getMetaValue('created_phone') || getMetaValue('deleted_phone') || '—' }}
                </p>
              </div>
              <div class="bg-neutral-700/50 p-3 rounded">
                <p class="text-xs text-neutral-400 uppercase mb-1">ID Usuário</p>
                <p class="text-neutral-100 font-bold text-sm">{{ getMetaValue('user_id') || getMetaValue('created_user_id') || getMetaValue('deleted_id') || log.model_id }}</p>
              </div>
            </div>
          </div>

          <!-- CREATE/UPDATE/DELETE de Invoice (Fatura) -->
          <div v-if="isInvoiceOperation" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="border-l-4 border-green-500 pl-4">
              <h3 class="text-green-300 font-semibold mb-3">💰 Fatura</h3>
              <div class="space-y-2">
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">ID Fatura</p>
                  <p class="text-neutral-100 font-bold">{{ log.model_id }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Valor</p>
                  <p class="text-green-300 font-bold text-lg">{{ getMetaValue('invoice_value') || getChangeValue('total', 'invoice_value') || '—' }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Vencimento</p>
                  <p class="text-neutral-100">{{ getMetaValue('invoice_duedate') || getChangeValue('duedate', 'invoice_duedate') || '—' }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Status</p>
                  <p class="text-neutral-100">{{ getMetaValue('invoice_status') || getChangeValue('status', 'invoice_status') || '—' }}</p>
                </div>
              </div>
            </div>
            <div class="border-l-4 border-blue-500 pl-4">
              <h3 class="text-blue-300 font-semibold mb-3">👥 Cliente/Destinatário</h3>
              <div class="grid grid-cols-2 gap-3">
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Nome</p>
                  <p class="text-neutral-100 font-medium text-sm">{{ getMetaValue('client_name') || '—' }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Email</p>
                  <p class="text-neutral-100 font-mono text-xs">{{ getMetaValue('client_email') || '—' }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">WhatsApp</p>
                  <p class="text-neutral-100 font-mono text-xs">{{ getMetaValue('client_phone') || '—' }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">ID Cliente</p>
                  <p class="text-neutral-100 font-bold">{{ getMetaValue('client_id') || '—' }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- CREATE/UPDATE/DELETE de Expense (Despesa) -->
          <div v-if="isExpenseOperation" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="border-l-4 border-orange-500 pl-4">
              <h3 class="text-orange-300 font-semibold mb-3">💳 Despesa</h3>
              <div class="space-y-2">
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">ID Despesa</p>
                  <p class="text-neutral-100 font-bold">{{ log.model_id }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Valor</p>
                  <p class="text-orange-300 font-bold text-lg">{{ getMetaValue('expense_value') || getChangeValue('value', 'expense_value') || '—' }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Data</p>
                  <p class="text-neutral-100">{{ getMetaValue('expense_date') || getChangeValue('date', 'expense_date') || '—' }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Categoria</p>
                  <p class="text-neutral-100">{{ getMetaValue('expense_category') || '—' }}</p>
                </div>
              </div>
            </div>
            <div class="border-l-4 border-yellow-500 pl-4">
              <h3 class="text-yellow-300 font-semibold mb-3">📝 Detalhes Adicionais</h3>
              <div class="space-y-2">
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Descrição</p>
                  <p class="text-neutral-100 text-sm">{{ getMetaValue('expense_description') || '—' }}</p>
                </div>
                <div class="bg-neutral-700/50 p-3 rounded">
                  <p class="text-xs text-neutral-400 uppercase mb-1">Status Pagamento</p>
                  <p class="text-neutral-100">{{ getMetaValue('expense_payment_status') || '—' }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- CREATE/UPDATE/DELETE de Lead (Cliente Potencial) -->
          <div v-if="isLeadOperation" class="border-l-4 border-pink-500 pl-4">
            <h3 class="text-pink-300 font-semibold mb-3">🎯 Cliente Potencial (Lead)</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
              <div class="bg-neutral-700/50 p-3 rounded">
                <p class="text-xs text-neutral-400 uppercase mb-1">Nome</p>
                <p class="text-neutral-100 font-medium text-sm">{{ getMetaValue('lead_name') || '—' }}</p>
              </div>
              <div class="bg-neutral-700/50 p-3 rounded">
                <p class="text-xs text-neutral-400 uppercase mb-1">Email</p>
                <p class="text-neutral-100 font-mono text-xs">{{ getMetaValue('lead_email') || '—' }}</p>
              </div>
              <div class="bg-neutral-700/50 p-3 rounded">
                <p class="text-xs text-neutral-400 uppercase mb-1">WhatsApp</p>
                <p class="text-neutral-100 font-mono text-xs">{{ getMetaValue('lead_phone') || '—' }}</p>
              </div>
              <div class="bg-neutral-700/50 p-3 rounded">
                <p class="text-xs text-neutral-400 uppercase mb-1">ID Lead</p>
                <p class="text-neutral-100 font-bold text-sm">{{ log.model_id }}</p>
              </div>
              <div class="bg-neutral-700/50 p-3 rounded col-span-2">
                <p class="text-xs text-neutral-400 uppercase mb-1">Estágio</p>
                <p class="text-neutral-100">{{ getMetaValue('lead_stage') || '—' }}</p>
              </div>
              <div class="bg-neutral-700/50 p-3 rounded col-span-2">
                <p class="text-xs text-neutral-400 uppercase mb-1">Fonte</p>
                <p class="text-neutral-100">{{ getMetaValue('lead_source') || '—' }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Changes Section -->
      <div v-if="log.changes && log.changes.length > 0" class="bg-neutral-800 rounded-lg overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-neutral-700 bg-neutral-700">
          <h2 class="text-lg font-bold text-neutral-100">🔄 Alterações</h2>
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
              <tr v-for="change in (log.changes || [])" :key="change.id" class="hover:bg-neutral-700">
                <td class="px-4 py-3 font-semibold text-sm text-neutral-100">{{ formatFieldName(change.field_name) }}</td>
                <td class="px-4 py-3">
                  <span class="inline-block px-3 py-1 bg-red-500/20 text-red-300 rounded text-sm">
                    {{ formatFieldValue(change.field_name, change.old_value) || '(vazio)' }}
                  </span>
                </td>
                <td class="px-4 py-3">
                  <span class="inline-block px-3 py-1 bg-green-500/20 text-green-300 rounded text-sm">
                    {{ formatFieldValue(change.field_name, change.new_value) || '(vazio)' }}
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
          <h2 class="text-lg font-bold text-neutral-100">📦 Metadados</h2>
        </div>
        <div class="p-6">
          <div v-for="meta in log.meta" :key="meta.id" class="flex justify-between py-3 border-b border-neutral-700 last:border-0">
            <span class="font-medium text-neutral-300">{{ formatMetaKey(meta.key) }}:</span>
            <span class="text-neutral-400 font-mono text-sm">{{ formatMetaValue(meta.key, meta.value) }}</span>
          </div>
        </div>
      </div>

      <!-- Related Actions Section -->
      <div v-if="log.related_id" class="bg-neutral-800 rounded-lg overflow-hidden p-6">
        <h2 class="text-lg font-bold text-neutral-100 mb-3">🔗 Ação Relacionada</h2>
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
import { defineAsyncComponent, computed } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const page = usePage()

const log = (page.props as any).log || {}

// Computed properties para detectar tipo de operação
const isUserOperation = computed(() => log.model_type === 'User' && (log.action === 'create' || log.action === 'update' || log.action === 'delete'))
const isInvoiceOperation = computed(() => log.model_type === 'Invoice' && (log.action === 'create' || log.action === 'update' || log.action === 'delete'))
const isExpenseOperation = computed(() => log.model_type === 'Expense' && (log.action === 'create' || log.action === 'update' || log.action === 'delete'))
const isLeadOperation = computed(() => log.model_type === 'Lead' && (log.action === 'create' || log.action === 'update' || log.action === 'delete'))
const hasContextualInfo = computed(() => isUserOperation.value || isInvoiceOperation.value || isExpenseOperation.value || isLeadOperation.value)

// Obter valor de meta
function getMetaValue(key: string): string {
  const metaArray = log.meta || []
  if (!metaArray || metaArray.length === 0) return ''
  const meta = metaArray.find((m: any) => m.key === key)
  return meta ? meta.value : ''
}

// Obter valor de changes
function getChangeValue(fieldName: string, fallbackKey: string): string {
  const changesArray = log.changes || []
  if (!changesArray || changesArray.length === 0) return ''
  const change = changesArray.find((c: any) => c.field_name === fieldName)
  return change ? change.new_value : getMetaValue(fallbackKey)
}

// Obter cor da borda por ação
function getBorderColorForAction(action: string): string {
  return {
    'create': 'border-green-500',
    'update': 'border-blue-500',
    'delete': 'border-red-500'
  }[action] || 'border-gray-500'
}

// Obter cor do texto por ação
function getTextColorForAction(action: string): string {
  return {
    'create': 'text-green-300',
    'update': 'text-blue-300',
    'delete': 'text-red-300'
  }[action] || 'text-gray-300'
}

// Obter icon e label por ação e modelo
function getOperationIcon(action: string, model: string): string {
  const icons = {
    'create': '✅',
    'update': '📝',
    'delete': '❌'
  }
  return icons[action] || '•'
}

function formatAction(action: string): string {
  const actions: Record<string, string> = {
    'created': 'Criado',
    'create': 'Criado',
    'updated': 'Atualizado',
    'update': 'Atualizado',
    'deleted': 'Deletado',
    'delete': 'Deletado',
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
    'integration': 'Integração',
    'usuarios': 'Usuários',
    'faturas': 'Faturas',
    'despesas': 'Despesas',
    'orcamentos': 'Orçamentos',
    'clientes': 'Clientes'
  }
  return categories[category] || category
}

function getActionBadgeClass(action: string): string {
  const classes: Record<string, string> = {
    'created': 'bg-green-500/20 text-green-300',
    'create': 'bg-green-500/20 text-green-300',
    'updated': 'bg-blue-500/20 text-blue-300',
    'update': 'bg-blue-500/20 text-blue-300',
    'deleted': 'bg-red-500/20 text-red-300',
    'delete': 'bg-red-500/20 text-red-300',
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
  router.visit('/admin/logs')
}

function goToRelated(relatedId: number) {
  router.visit(`/admin/logs/${relatedId}/view`)
}

function formatFieldName(fieldName: string): string {
  const fieldLabels: Record<string, string> = {
    // User fields
    'name': 'Nome',
    'first_name': 'Primeiro Nome',
    'last_name': 'Último Nome',
    'email': 'Email',
    'phone': 'Telefone',
    'whatsapp': 'WhatsApp',
    'password': 'Senha',
    'active': 'Ativo',
    'status': 'Status',
    'role': 'Função',
    
    // Invoice fields
    'invoice_number': 'Número da Nota',
    'description': 'Descrição',
    'value': 'Valor',
    'amount': 'Valor',
    'duedate': 'Data de Vencimento',
    'paid_date': 'Data de Pagamento',
    'client_id': 'ID do Cliente',
    'client_name': 'Nome do Cliente',
    'client_email': 'Email do Cliente',
    'client_phone': 'Telefone do Cliente',
    'payment_status': 'Status de Pagamento',
    'payment_method': 'Método de Pagamento',
    'notes': 'Notas',
    'observation': 'Observação',
    
    // Expense fields
    'expense_date': 'Data do Gasto',
    'category': 'Categoria',
    'payment_type': 'Tipo de Pagamento',
    'supplier': 'Fornecedor',
    'document_number': 'Número do Documento',
    
    // Lead fields
    'stage': 'Etapa',
    'source': 'Fonte',
    'company': 'Empresa',
    'position': 'Cargo',
    'notes_lead': 'Notas do Lead',
    
    // Estimate fields
    'validity': 'Validade',
    'valid_until': 'Válido até',
    'total_value': 'Valor Total',
    'items_count': 'Quantidade de Itens',
    
    // System fields
    'created_at': 'Criado em',
    'updated_at': 'Atualizado em',
    'deleted_at': 'Deletado em',
    'ip_address': 'Endereço IP',
    'user_agent': 'Navegador',
    
    // Common fields
    'is_active': 'Ativo',
    'is_deleted': 'Deletado',
    'notification_email': 'Notificação por Email',
    'notification_sms': 'Notificação por SMS',
    'notification_whatsapp': 'Notificação por WhatsApp'
  }
  
  return fieldLabels[fieldName] || fieldName.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
}

function formatFieldValue(fieldName: string, value: any): string {
  if (value === null || value === undefined || value === '') {
    return '(vazio)'
  }

  // Boolean/Binary fields (0/1)
  const booleanFields = [
    'active', 'is_active', 'is_deleted', 'enabled', 'disabled',
    'notification_email', 'notification_sms', 'notification_whatsapp'
  ]
  
  if (booleanFields.includes(fieldName)) {
    return value == 1 || value === true || value === 'true' || value === '1' ? 'Ativo' : 'Desativo'
  }

  // Status fields - vary by context
  if (fieldName === 'status') {
    const statusMap: Record<string, Record<string, string>> = {
      // Invoice status
      'pending': 'Pendente',
      'paid': 'Pago',
      'overdue': 'Vencido',
      'cancelled': 'Cancelado',
      'partially_paid': 'Pago Parcialmente',
      '1': 'Ativo',
      '0': 'Desativo',
      'ativo': 'Ativo',
      'desativo': 'Desativo',
      'true': 'Ativo',
      'false': 'Desativo'
    }
    
    const stringValue = String(value).toLowerCase()
    return statusMap[stringValue] || stringValue
  }

  // Payment Status fields
  if (fieldName === 'payment_status') {
    const paymentStatusMap: Record<string, string> = {
      'pending': 'Pendente',
      'paid': 'Pago',
      'overdue': 'Vencido',
      'cancelled': 'Cancelado',
      'partial': 'Parcialmente Pago',
      'refunded': 'Reembolsado'
    }
    
    const stringValue = String(value).toLowerCase()
    return paymentStatusMap[stringValue] || stringValue
  }

  // Stage fields (Leads)
  if (fieldName === 'stage') {
    const stageMap: Record<string, string> = {
      'lead': 'Lead',
      'prospect': 'Prospect',
      'qualified': 'Qualificado',
      'proposal': 'Proposta',
      'negotiation': 'Negociação',
      'closed_won': 'Ganhado',
      'closed_lost': 'Perdido'
    }
    
    const stringValue = String(value).toLowerCase()
    return stageMap[stringValue] || stringValue
  }

  // Source fields (Leads)
  if (fieldName === 'source') {
    const sourceMap: Record<string, string> = {
      'website': 'Website',
      'referral': 'Indicação',
      'email': 'Email',
      'phone': 'Telefone',
      'social_media': 'Redes Sociais',
      'event': 'Evento',
      'advertisement': 'Publicidade',
      'direct': 'Direto'
    }
    
    const stringValue = String(value).toLowerCase()
    return sourceMap[stringValue] || stringValue
  }

  // Date fields - format if looks like a date
  if (fieldName.includes('date') || fieldName.includes('_at')) {
    try {
      const date = new Date(value)
      if (!isNaN(date.getTime())) {
        return formatDate(value)
      }
    } catch (e) {
      // Not a valid date, continue
    }
  }

  // Numeric currency fields - format as R$
  if ((fieldName === 'value' || fieldName === 'amount' || fieldName === 'total_value') && !isNaN(value)) {
    const numValue = parseFloat(value)
    return new Intl.NumberFormat('pt-BR', {
      style: 'currency',
      currency: 'BRL'
    }).format(numValue)
  }

  // Default: return as string
  return String(value)
}

function formatMetaKey(key: string): string {
  const metaKeyLabels: Record<string, string> = {
    // User metadata
    'user_id': 'ID do Usuário',
    'user_name': 'Nome',
    'user_email': 'Email',
    'user_phone': 'WhatsApp',
    'created_user_id': 'ID do Usuário',
    'created_user_name': 'Nome',
    'created_email': 'Email',
    'created_phone': 'WhatsApp',
    'deleted_id': 'ID do Usuário',
    'deleted_name': 'Nome',
    'deleted_email': 'Email',
    'deleted_phone': 'WhatsApp',
    
    // Invoice metadata
    'invoice_value': 'Valor',
    'invoice_duedate': 'Vencimento',
    'invoice_status': 'Status',
    'invoice_company_id': 'ID da Empresa',
    'invoice_company_name': 'Empresa',
    'client_id': 'ID do Cliente',
    'client_name': 'Nome do Cliente',
    'client_email': 'Email do Cliente',
    'client_phone': 'Telefone do Cliente',
    
    // Expense metadata
    'expense_value': 'Valor',
    'expense_date': 'Data',
    'expense_category': 'Categoria',
    'expense_description': 'Descrição',
    'expense_payment_status': 'Status do Pagamento',
    
    // Lead metadata
    'lead_name': 'Nome',
    'lead_email': 'Email',
    'lead_phone': 'WhatsApp',
    'lead_stage': 'Etapa',
    'lead_source': 'Fonte',
    
    // Estimate metadata
    'estimate_value': 'Valor',
    'estimate_validity': 'Validade',
    'estimate_status': 'Status',
  }
  
  return metaKeyLabels[key] || key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())
}

function formatMetaValue(key: string, value: any): string {
  if (value === null || value === undefined || value === '') {
    return '(vazio)'
  }

  // Status fields - translate common status values
  if (key.includes('status')) {
    const statusMap: Record<string, string> = {
      'pending': 'Pendente',
      'paid': 'Pago',
      'overdue': 'Vencido',
      'cancelled': 'Cancelado',
      'partially_paid': 'Pago Parcialmente',
      'draft': 'Rascunho',
      'sent': 'Enviado',
      'approved': 'Aprovado',
      'rejected': 'Rejeitado',
      'completed': 'Completo',
      'ativo': 'Ativo',
      'desativo': 'Desativo',
      'active': 'Ativo',
      'inactive': 'Desativo'
    }
    
    const stringValue = String(value).toLowerCase()
    return statusMap[stringValue] || value
  }

  // Default: return as string
  return String(value)
}
</script>
