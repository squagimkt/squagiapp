<template>
  <AppLayout>
    <Head :title="`Histórico — ${lead.first_name} ${lead.last_name}`" />
    <LeadLayout :lead="lead" :invoices="invoices" current="historical" @delete="deleteLead">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Histórico de Atividades</h1>
          <div v-if="lead.converted" class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-green-900/30 border border-green-500 text-green-400 rounded text-xs sm:text-sm font-medium">
            ✓ Lead convertido
          </div>
        </div>

        <!-- Timeline View -->
        <div v-if="events.length > 0" class="space-y-4 sm:space-y-6">
          <div v-for="(event, index) in events" :key="`${event.type}-${event.id}`" :class="`rounded-lg p-3 sm:p-4 border-l-4 bg-neutral-800 border-neutral-700 ${getCardBorderColor(event.action)}`">
            <!-- Special layout for reminders -->
            <div v-if="event.category === 'reminder'" class="space-y-3">
              <div>
                <h3 class="text-xs sm:text-sm font-semibold text-white break-words">
                  {{ getTitleAction(event.title, event) }}
                  <span class="text-white text-xs ml-2 font-normal">
                    - {{ event.category ? translateCategory(event.category) : 'Atividade' }}
                  </span>
                </h3>
              </div>
              <div class="space-y-1">
                <p v-if="event.description" class="text-xs sm:text-sm text-neutral-200">
                  {{ cleanReminderDescription(event.description) }}
                </p>
                <p v-if="event.reminder_datetime" class="text-xs text-blue-300 font-medium">
                  Para: {{ formatReminderDateTime(event.reminder_datetime) }}
                </p>
              </div>
              <div class="text-xs text-neutral-500 border-t border-neutral-700 pt-2">
                <p>Por: <span class="text-neutral-400 font-medium">{{ event.user }}</span> - {{ formatDateTime(event.timestamp) }}</p>
              </div>
            </div>

            <!-- Default layout for other events -->
            <div v-else class="space-y-3">
              <div>
                <h3 class="text-xs sm:text-sm font-semibold text-white break-words">
                  {{ getTitleAction(event.title, event) }}
                  <span class="text-white text-xs ml-2 font-normal">
                    - {{ event.category ? translateCategory(event.category) : 'Atividade' }}
                  </span>
                </h3>
              </div>

              <!-- Description/Details -->
              <div v-if="event.description" class="space-y-2">
                <p class="text-xs sm:text-sm text-neutral-200 break-words whitespace-pre-wrap">
                  {{ cleanActivityDescription(event.description) }}
                </p>
              </div>

              <!-- Date, time and User info -->
              <div class="text-xs text-neutral-500 border-t border-neutral-700 pt-2">
                <p>Por: <span class="text-neutral-400 font-medium">{{ event.user }}</span> - {{ formatDateTime(event.timestamp) }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Empty state -->
        <div v-else class="text-center py-8 sm:py-12 md:py-16 px-2 sm:px-4" :style="{ background: '#1a1a1a', border: '1px solid #3a3a3a', borderRadius: '0.5rem' }">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-10 h-10 sm:w-12 sm:h-12 md:w-16 md:h-16 text-neutral-600 mx-auto mb-3 sm:mb-4">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5-10.5v18c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V3.5c0-1.1.9-2 2-2h15c1.1 0 2 .9 2 2z" />
          </svg>
          <h3 class="text-sm sm:text-base md:text-lg font-medium text-neutral-300 mb-1 sm:mb-2">Sem histórico</h3>
          <p class="text-xs sm:text-sm text-neutral-500">Nenhuma atividade registrada ainda</p>
        </div>

        <!-- Delete Confirmation Dialog -->
        <div v-if="showDeleteConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
          <div class="bg-neutral-800 border border-neutral-700 rounded p-6 w-full max-w-sm">
            <h3 class="text-lg font-semibold text-white mb-4">Confirmar Exclusão</h3>
            <p v-if="!lead.converted" class="text-neutral-300 mb-6">Tem certeza que deseja deletar este lead? Todas as estimativas, faturas, lembretes e notas serão deletadas. Esta ação não pode ser desfeita.</p>
            <p v-else class="text-neutral-300 mb-6">Este lead foi convertido em cliente e não pode ser deletado.</p>
            <div class="flex gap-2 justify-end">
              <button @click="showDeleteConfirm = false" class="px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600">
                Fechar
              </button>
              <button v-if="!lead.converted" @click="confirmDelete" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                Deletar
              </button>
            </div>
          </div>
        </div>
      </section>
    </LeadLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { defineAsyncComponent, ref } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const LeadLayout = defineAsyncComponent(() => import('@/components/LeadLayout.vue'))

const props = defineProps<{
  lead: any
  events: any[]
  invoices?: any[]
}>()

const showDeleteConfirm = ref(false)

function formatDateTime(datetime: string): string {
  if (!datetime) return '-'
  try {
    const d = new Date(datetime)
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yyyy = d.getFullYear()
    const hh = String(d.getHours()).padStart(2, '0')
    const min = String(d.getMinutes()).padStart(2, '0')
    return `${dd}/${mm}/${yyyy} às ${hh}:${min}`
  } catch (e) {
    return '-'
  }
}

function formatReminderDateTime(datetime: string): string {
  if (!datetime) return '-'
  try {
    const d = new Date(datetime)
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yyyy = d.getFullYear()
    const hh = String(d.getHours()).padStart(2, '0')
    const min = String(d.getMinutes()).padStart(2, '0')
    return `${dd}/${mm}/${yyyy} às ${hh}:${min}`
  } catch (e) {
    return '-'
  }
}

function getCardBorderColor(action: string): string {
  const colors: Record<string, string> = {
    'created': 'border-l-green-600',
    'updated': 'border-l-blue-600',
    'deleted': 'border-l-red-600',
    'status_changed': 'border-l-purple-600',
  }
  return colors[action] || 'border-l-neutral-700'
}

function cleanTitle(title: string): string {
  if (!title) return ''
  // Remove patterns like "Nota criada:", "Lembrete atualizado:", "Fatura deletada:", etc
  return title.replace(/\s*(criado|criada|atualizado|atualizada|deletado|deletada|criados|criadas|atualizados|atualizadas|deletados|deletadas):\s*/gi, '').trim()
}

function getTitleAction(title: string, event?: any): string {
  if (!title) return 'Atualizado'
  
  // For estimates and invoices: check if it's a status change action
  if ((event?.category === 'estimate' || event?.category === 'invoice')) {
    // If action is status_changed, detect the new status from description
    if (event?.action === 'status_changed') {
      // Check if description contains "Aceito"
      if (event?.description && event.description.includes('Aceito')) {
        return 'Aceito'
      }
      // Check if description contains "Rejeitado"
      if (event?.description && event.description.includes('Rejeitado')) {
        return 'Rejeitado'
      }
      // Fallback para status_changed
      return 'Atualizado'
    }
    
    // Also support old format: check if it's an updated action with status change
    if (event?.action === 'updated') {
      // Check if description contains "Aceito"
      if (event?.description && event.description.includes('Aceito')) {
        return 'Aceito'
      }
      
      // Check if description contains status change to "accepted" in the field change format
      if (event?.description && /depois:\s*Aceito/i.test(event.description)) {
        return 'Aceito'
      }
      
      // Check if description contains status change to "rejected"
      if (event?.description && /depois:\s*Rejeitado/i.test(event.description)) {
        return 'Rejeitado'
      }
    }
  }
  
  // Extract action from title  
  const match = title.match(/\b(criado|criada|atualizado|atualizada|deletado|deletada|lembrado|lembrada)\b/i)
  
  if (match && match[1]) {
    const action = match[1].toLowerCase()
    
    // For reminders: only show "Enviado" if sent=1 AND the description mentions "lembrado"
    // This ensures only the actual "sent" event shows "Enviado", not previous events of the same reminder
    if (event?.category === 'reminder') {
      const sentValue = event?.sent
      const isSent = sentValue === 1 || sentValue === '1' || sentValue === true
      const descriptionMentionsReminded = event?.description && /\blembrado\b/i.test(event.description)
      
      if (isSent && (action.includes('lembrado') || descriptionMentionsReminded)) {
        return 'Enviado'
      }
    }
    
    // Normalize variations to singular capitalized form
    if (action.includes('criado')) return 'Criado'
    if (action.includes('atualizado')) return 'Atualizado'
    if (action.includes('deletado')) return 'Deletado'
  }
  
  return ''
}

function cleanReminderDescription(description: string): string {
  if (!description) return ''
  // Remove patterns like "Lembrete criado: text | Para: date" -> "text"
  let cleaned = description
  // Remove the prefix like "Lembrete criado:" or "Lembrete atualizado:"
  cleaned = cleaned.replace(/^[^:]*:\s*/, '')
  // Remove the suffix like " | Para: 13/02/2026 15:15"
  cleaned = cleaned.replace(/\s*\|\s*Para:.*$/, '')
  return cleaned.trim()
}

function cleanActivityDescription(description: string): string {
  if (!description) return ''
  
  // Remove prefixes like "Nota criada:", "Nota atualizada:", etc
  let cleaned = description
  cleaned = cleaned.replace(/^([A-Z][a-záéíóú]*)\s+(criado|criada|atualizado|atualizada|deletado|deletada):\s*/i, '')
  
  // Pattern 1: Backend new format with "Field alterado:\nAntes: X\nDepois: Y"
  // This is the new format from backend - just return as is
  if (cleaned.includes('alterado:') && cleaned.includes('Antes:') && cleaned.includes('Depois:')) {
    return translateStatusValues(cleaned)
  }
  
  // Pattern 2: Old backend format with "Antes: X\nDepois: Y (Field)"
  if (cleaned.includes('Antes:') && cleaned.includes('Depois:')) {
    return translateStatusValues(cleaned)
  }
  
  // Pattern 3: "Thalita Motocas > Thalita Motoca (Sobrenome alterado)"
  const pattern1 = /^(.+?)\s*>\s*(.+?)\s*\(([^)]+)\)$/
  let match = cleaned.match(pattern1)
  
  if (match) {
    const before = match[1].trim()
    const after = match[2].trim()
    const fieldName = match[3].trim()
    return `${fieldName}\nAntes: ${before}\nDepois: ${after}`
  }
  
  // Pattern 4: "Thalita Motocas (Sobrenome alterado)" - only old value and field
  const pattern2 = /^(.+?)\s*\(([^)]+)\)$/
  match = cleaned.match(pattern2)
  
  if (match) {
    const value = match[1].trim()
    const fieldName = match[2].trim()
    return `${fieldName}\nValor: ${value}`
  }
  
  return cleaned.trim()
}

function translateStatusValues(text: string): string {
  if (!text) return ''
  
  const statusTranslations: Record<string, string> = {
    'pending': 'Pendente',
    'accepted': 'Aceito',
    'rejected': 'Rejeitado',
    'draft': 'Rascunho',
    'approved': 'Aprovado',
    'paid': 'Pago',
    'paga': 'Paga',
    'unpaid': 'Não Pago',
    'overdue': 'Vencido',
    'mercadopago': 'Mercado Pago',
    'asaas': 'Asaas',
    'manual': 'Baixa Manual',
    'boleto': 'Boleto',
    'cartao': 'Cartão',
    'pix': 'PIX',
    'deposito': 'Depósito',
    'transferencia': 'Transferência',
    'converted': 'Convertido',
    'true': 'Sim',
    'false': 'Não',
    'full_data_filled': 'Dados Preenchidos',
    'full data filled': 'Dados Preenchidos',
    'full_data_filled alterado': 'Dados Preenchidos alterado',
    'full data filled alterado': 'Dados Preenchidos alterado',
  }
  
  let result = text
  for (const [en, pt] of Object.entries(statusTranslations)) {
    // Replace whole words only
    const regex = new RegExp(`\\b${en}\\b`, 'gi')
    result = result.replace(regex, pt)
  }
  
  return result
}

function translateCategory(category: string): string {
  const categoryMap: Record<string, string> = {
    'note': '📝 Nota',
    'reminder': '🔔 Lembrete',
    'estimate': '📊 Orçamento',
    'invoice': '📄 Fatura',
    'lead': '👤 Lead',
    'company': '🏢 Empresa',
  }
  return categoryMap[category] || category
}

function deleteLead() {
  showDeleteConfirm.value = true
}

function confirmDelete() {
  router.delete(`/admin/leads/${props.lead.id}`, {
    onSuccess: () => {
      toast.success('Lead deletado com sucesso!')
      router.visit('/admin/leads')
    },
    onError: () => {
      toast.error('Erro ao deletar lead')
      showDeleteConfirm.value = false
    }
  })
}
</script>
