<template>
  <AppLayout>
    <Head :title="`Histórico — ${lead.first_name} ${lead.last_name}`" />
    <LeadLayout :lead="lead" current="historical">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-3 mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white truncate min-w-0">Histórico</h1>
        </div>

        <!-- Timeline View -->
        <div v-if="events.length > 0" class="space-y-0">
          <!-- Timeline line on the left -->
          <div class="relative">
            <!-- Vertical line -->
            <div class="absolute left-4 sm:left-5 top-0 bottom-0 w-0.5 bg-gradient-to-b from-blue-600 to-transparent"></div>

            <!-- Events -->
            <div class="space-y-0">
              <div v-for="(event, index) in events" :key="`${event.type}-${event.id}`" class="relative pb-6 sm:pb-8">
                <!-- Timeline dot -->
                <div class="absolute left-0 sm:left-0.5 top-2 w-9 h-9 sm:w-10 sm:h-10 transform -translate-x-2 sm:-translate-x-2.5">
                  <div class="w-full h-full rounded-full flex items-center justify-center bg-neutral-900 border-2 border-blue-600">
                    <!-- Nota: Ícone de documento com linhas -->
                    <svg v-if="event.type === 'note'" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5 text-blue-400"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                    <!-- Lembrete: Ícone de notificação/sino -->
                    <svg v-else-if="event.type === 'reminder'" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5 text-amber-400"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                    <!-- Orçamento: Ícone de documento com símbolo de moeda -->
                    <svg v-else-if="event.type === 'estimate'" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5 text-green-400"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m3.75 9v7.5m2.25-6.466a9.016 9.016 0 0 0-3.461-.203c-.536.072-.974.478-1.021 1.017a4.559 4.559 0 0 0-.018.402c0 .464.336.844.775.994l2.95 1.012c.44.15.775.53.775.994 0 .136-.006.27-.018.402-.047.539-.485.945-1.021 1.017a9.077 9.077 0 0 1-3.461-.203M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                    <!-- Atividade: Ícone de documento com seta -->
                    <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5 text-purple-400"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m6.75 12-3-3m0 0-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                  </div>
                </div>

                <!-- Content -->
                <div class="ml-16 sm:ml-20">
                  <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-3 sm:p-4 hover:border-neutral-600 transition">
                    <!-- Header: Title and Time -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
                      <h3 class="text-xs sm:text-sm font-semibold text-white break-words flex-1">
                        {{ event.title }}
                        <span v-if="event.type === 'reminder'" class="text-white text-xs ml-2">
                          - {{ event.sent ? 'Notificado' : 'Pendente' }}
                        </span>
                        <span v-else-if="event.type === 'estimate'" class="text-white text-xs ml-2">
                          {{ event.status ? '- ' + translateStatus(event.status) : '' }}
                        </span>
                      </h3>
                      <span class="text-xs text-neutral-500 whitespace-nowrap flex-shrink-0">{{ formatDateTime(event.timestamp) }}</span>
                    </div>

                    <!-- Description/Details -->
                    <div class="mb-3 space-y-2">
                      <!-- Note content -->
                      <p v-if="event.type === 'note'" class="text-xs sm:text-sm text-neutral-200 break-words whitespace-pre-wrap">
                        {{ event.description }}
                      </p>

                      <!-- Reminder content -->
                      <div v-else-if="event.type === 'reminder'" class="space-y-1">
                        <p class="text-xs sm:text-sm text-neutral-200 break-words">{{ event.description }}</p>
                        <p v-if="event.reminder_datetime" class="text-xs text-neutral-400">
                          <span class="font-medium">Programado para:</span> {{ formatDateTime(event.reminder_datetime) }}
                        </p>
                      </div>

                      <!-- Estimate content -->
                      <div v-else-if="event.type === 'estimate'" class="space-y-1">
                        <p class="text-xs sm:text-sm text-neutral-200">
                          <span class="font-medium">Orçamento:</span> ORC-{{ event.id }}
                        </p>
                        <p v-if="event.duedate" class="text-xs text-neutral-400">
                          <span class="font-medium">Vencimento:</span> {{ formatDate(event.duedate) }}
                        </p>
                        <p class="text-xs text-neutral-400">
                          <span class="font-medium">Valor:</span> R$ {{ formatCurrency(event.total) }}
                        </p>
                      </div>

                      <!-- Activity content -->
                      <p v-else-if="event.description" class="text-xs sm:text-sm text-neutral-200 break-words">
                        {{ event.description }}
                      </p>
                    </div>

                    <!-- User info -->
                    <div class="text-xs text-neutral-500 border-t border-neutral-700 pt-2">
                      Por: <span class="text-neutral-400 font-medium">{{ event.user }}</span>
                    </div>
                  </div>
                </div>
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
      </section>
    </LeadLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { defineAsyncComponent } from 'vue'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const LeadLayout = defineAsyncComponent(() => import('@/components/LeadLayout.vue'))

defineProps<{
  lead: any
  events: any[]
}>()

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

function formatDate(date: string): string {
  if (!date) return '-'
  try {
    const d = new Date(date)
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yyyy = d.getFullYear()
    return `${dd}/${mm}/${yyyy}`
  } catch (e) {
    return '-'
  }
}

function formatCurrency(value: number): string {
  if (!value) return '0,00'
  return Number(value).toFixed(2).replace('.', ',')
}

function translateStatus(status: string): string {
  const statusMap: Record<string, string> = {
    pending: 'Pendente',
    accepted: 'Aceito',
    rejected: 'Rejeitado',
    expired: 'Expirado',
    draft: 'Rascunho',
  }
  return statusMap[status] || status
}
</script>
