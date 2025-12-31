<template>
  <div class="relative" ref="pickerRef">
    
    <!-- Seção de presets -->
    <div class="flex items-center gap-2 w-full mb-3 flex-wrap">
      <button 
        @click="setPreset('today')"
        :class="isPresetActive('today') ? 'bg-blue-600 text-white' : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'"
        class="px-3 py-1.5 rounded text-xs font-medium transition-colors">
        Hoje
      </button>
      <button 
        @click="setPreset('week')"
        :class="isPresetActive('week') ? 'bg-blue-600 text-white' : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'"
        class="px-3 py-1.5 rounded text-xs font-medium transition-colors">
        Esta Semana
      </button>
      <button 
        @click="setPreset('month')"
        :class="isPresetActive('month') ? 'bg-blue-600 text-white' : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'"
        class="px-3 py-1.5 rounded text-xs font-medium transition-colors">
        Este Mês
      </button>
      <button 
        @click="setPreset('year')"
        :class="isPresetActive('year') ? 'bg-blue-600 text-white' : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'"
        class="px-3 py-1.5 rounded text-xs font-medium transition-colors">
        Este Ano
      </button>
      <button 
        @click="setPreset('last30days')"
        :class="isPresetActive('last30days') ? 'bg-blue-600 text-white' : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'"
        class="px-3 py-1.5 rounded text-xs font-medium transition-colors">
        Últimos 30 dias
      </button>
      <button 
        @click="setPreset('custom')"
        :class="isPresetActive('custom') ? 'bg-blue-600 text-white' : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'"
        class="px-3 py-1.5 rounded text-xs font-medium transition-colors">
        Personalizado
      </button>
    </div>
    
    <div class="flex items-center gap-2 w-full">
      
      <div class="relative w-full sm:w-auto flex-1">
        <input v-model="localDateStart" type="text" placeholder="Data inicial"
          class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 [color-scheme:dark] w-full"
          @click="showCalendar = true" 
          @blur="$emit('update:modelDateStart', localDateStart)" />
        <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 text-neutral-100 pointer-events-none"
          viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="M8 7V3M16 7V3M3 11h18M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2z" />
        </svg>
      </div>

      <div class="relative w-full sm:w-auto flex-1">
        <input v-model="localDateEnd" type="text" placeholder="Data Final"
          class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 [color-scheme:dark] w-full"
          @click="showCalendar = true" 
          @blur="$emit('update:modelDateEnd', localDateEnd)" />
        <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-5 h-5 text-neutral-100 pointer-events-none"
          viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" xmlns="http://www.w3.org/2000/svg">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="M8 7V3M16 7V3M3 11h18M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2z" />
        </svg>
      </div>

    </div>
    <div v-if="showCalendar"
      class="absolute top-full mt-2 bg-neutral-800 border border-neutral-700 rounded-lg shadow-xl z-50 p-4 min-w-[280px] sm:min-w-[320px] max-w-[calc(100vw-2rem)] left-0 right-0 sm:left-auto sm:right-0">
      
      <div class="flex items-center justify-between mb-4">
          <button @click="previousMonth" class="p-1 hover:bg-neutral-700 rounded">
            <svg class="w-5 h-5 text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
          </button>
          <div class="text-neutral-100 font-semibold">
            {{ currentMonthName }} de {{ currentYear }}
          </div>
          <button @click="nextMonth" class="p-1 hover:bg-neutral-700 rounded">
            <svg class="w-5 h-5 text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
          </button>
      </div>

      <div class="grid grid-cols-7 gap-1 mb-2">
        <div v-for="day in ['D', 'S', 'T', 'Q', 'Q', 'S', 'S']" :key="day"
          class="text-center text-xs text-neutral-400 font-semibold py-1">
          {{ day }}
        </div>
      </div>

      <div class="grid grid-cols-7 gap-1 mb-4">
        <button v-for="(day, index) in calendarDays" :key="index" @click="selectDate(day)" :disabled="!day.isCurrentMonth"
          class="aspect-square flex items-center justify-center text-sm rounded transition-colors"
          :class="getDayClass(day)">
          {{ day.day }}
        </button>
      </div>

      <div class="flex items-center justify-between gap-2 pt-3 border-t border-neutral-700">
        <button @click="clearDates" class="px-4 py-2 text-sm text-neutral-300 hover:text-neutral-100 transition-colors">
          Limpar
        </button>
        <div class="flex gap-2">
          <button @click="today" class="px-4 py-2 text-sm text-neutral-300 hover:text-neutral-100 transition-colors">
            Hoje
          </button>
          <button @click="applyFilter"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded transition-colors font-semibold">
            Filtrar
          </button>
        </div>
      </div>

    </div>
    </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'

interface Props {
  modelDateStart?: string
  modelDateEnd?: string
}

interface CalendarDay {
  date: Date
  day: number
  isCurrentMonth: boolean
  isToday: boolean
  isSelected: boolean
  isInRange: boolean
}

const props = defineProps<Props>()
const emit = defineEmits<{
  'update:modelDateStart': [value: string]
  'update:modelDateEnd': [value: string]
  'apply': []
}>()

const showCalendar = ref(false)
const pickerRef = ref<HTMLElement | null>(null)
const currentDate = ref(new Date())
const activePreset = ref<string | null>(null)

// Função para calcular as datas padrão (1 mês atrás até 1 mês à frente)
function getDefaultDates(): { start: string; end: string } {
  const today = new Date()

  // Data inicial: primeiro dia do mês anterior
  const startDate = new Date(today.getFullYear(), today.getMonth() - 1, 1)

  // Data final: último dia do próximo mês
  const endDate = new Date(today.getFullYear(), today.getMonth() + 2, 0) // dia 0 = último dia do mês anterior

  return {
    start: formatDate(startDate),
    end: formatDate(endDate)
  }
}

// Inicializa com as datas padrão se não foram fornecidas
// const defaultDates = getDefaultDates()
// const localDateStart = ref(props.modelDateStart || defaultDates.start) // <--- O ERRO ESTÁ AQUI
// const localDateEnd = ref(props.modelDateEnd || defaultDates.end)     // <--- O ERRO ESTÁ AQUI

const localDateStart = ref(props.modelDateStart || '')
const localDateEnd = ref(props.modelDateEnd || '')

// Sincronizar com as props quando mudam
watch(() => props.modelDateStart, (newVal: string | undefined) => {
  if (newVal) {
    localDateStart.value = newVal
  }
}, { deep: true })

watch(() => props.modelDateEnd, (newVal: string | undefined) => {
  if (newVal) {
    localDateEnd.value = newVal
  }
}, { deep: true })

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})

function handleClickOutside(event: MouseEvent) {
  if (pickerRef.value && !pickerRef.value.contains(event.target as Node)) {
    showCalendar.value = false
  }
}

const currentYear = computed(() => currentDate.value.getFullYear())
const currentMonth = computed(() => currentDate.value.getMonth())
const currentMonthName = computed(() => {
  const months = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
    'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro']
  return months[currentMonth.value]
})

const calendarDays = computed<CalendarDay[]>(() => {
  const year = currentYear.value
  const month = currentMonth.value
  const firstDay = new Date(year, month, 1)
  const lastDay = new Date(year, month + 1, 0)
  const daysInMonth = lastDay.getDate()
  const startingDayOfWeek = firstDay.getDay()

  const days: CalendarDay[] = []
  const today = new Date()
  today.setHours(0, 0, 0, 0)

  // Dias do mês anterior
  const prevMonthLastDay = new Date(year, month, 0).getDate()
  for (let i = startingDayOfWeek - 1; i >= 0; i--) {
    const date = new Date(year, month - 1, prevMonthLastDay - i)
    days.push({
      date,
      day: prevMonthLastDay - i,
      isCurrentMonth: false,
      isToday: false,
      isSelected: false,
      isInRange: false
    })
  }

  // Dias do mês atual
  for (let day = 1; day <= daysInMonth; day++) {
    const date = new Date(year, month, day)
    date.setHours(0, 0, 0, 0)
    const dateStr = formatDate(date)
    const isToday = date.getTime() === today.getTime()
    const isSelected = dateStr === localDateStart.value || dateStr === localDateEnd.value
    const isInRange = isDateInRange(date)

    days.push({
      date,
      day,
      isCurrentMonth: true,
      isToday,
      isSelected,
      isInRange
    })
  }

  // Dias do próximo mês
  const remainingDays = 42 - days.length // 6 semanas
  for (let day = 1; day <= remainingDays; day++) {
    const date = new Date(year, month + 1, day)
    days.push({
      date,
      day,
      isCurrentMonth: false,
      isToday: false,
      isSelected: false,
      isInRange: false
    })
  }

  return days
})

function formatDate(date: Date): string {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

function isDateInRange(date: Date): boolean {
  if (!localDateStart.value || !localDateEnd.value) return false
  const start = new Date(localDateStart.value)
  const end = new Date(localDateEnd.value)
  start.setHours(0, 0, 0, 0)
  end.setHours(0, 0, 0, 0)
  date.setHours(0, 0, 0, 0)
  return date >= start && date <= end
}

function selectDate(day: CalendarDay) {
  if (!day.isCurrentMonth) return

  const dateStr = formatDate(day.date)

  // Se não há data inicial ou já existem ambas, começa nova seleção
  if (!localDateStart.value || (localDateStart.value && localDateEnd.value)) {
    localDateStart.value = dateStr
    localDateEnd.value = ''
  }
  // Se há apenas data inicial, define a final
  else if (localDateStart.value && !localDateEnd.value) {
    const start = new Date(localDateStart.value)
    const selected = new Date(dateStr)

    if (selected < start) {
      localDateEnd.value = localDateStart.value
      localDateStart.value = dateStr
    } else {
      localDateEnd.value = dateStr
    }
  }
}

function getDayClass(day: CalendarDay): string {
  if (!day.isCurrentMonth) {
    return 'text-neutral-600 cursor-not-allowed'
  }

  if (day.isSelected) {
    return 'bg-blue-600 text-white font-semibold'
  }

  if (day.isInRange) {
    return 'bg-blue-600/30 text-neutral-100'
  }

  if (day.isToday) {
    return 'bg-neutral-700 text-neutral-100 font-semibold hover:bg-neutral-600'
  }

  return 'text-neutral-300 hover:bg-neutral-700'
}

function previousMonth() {
  currentDate.value = new Date(currentYear.value, currentMonth.value - 1, 1)
}

function nextMonth() {
  currentDate.value = new Date(currentYear.value, currentMonth.value + 1, 1)
}

function today() {
  const now = new Date()
  localDateStart.value = formatDate(now)
  localDateEnd.value = formatDate(now)
  currentDate.value = now
}

function clearDates() {
  localDateStart.value = ''
  localDateEnd.value = ''
}

function applyFilter() {
  console.log('🔥 Botão Filtrar clicado');
  console.log('📅 Datas selecionadas:', {
    start: localDateStart.value,
    end: localDateEnd.value,
  });
  
  if (!localDateStart.value || !localDateEnd.value) {
    console.warn('❌ Ambas as datas devem ser selecionadas');
    return;
  }
  
  console.log('✅ Emitindo evento @apply');
  emit('update:modelDateStart', localDateStart.value)
  emit('update:modelDateEnd', localDateEnd.value)
  emit('apply')
  showCalendar.value = false
}

function setPreset(preset: string) {
  const now = new Date()
  let start: Date
  let end: Date = new Date(now)
  end.setHours(23, 59, 59, 999)

  switch(preset) {
    case 'today':
      start = new Date(now)
      start.setHours(0, 0, 0, 0)
      break
    case 'week':
      start = new Date(now)
      start.setDate(now.getDate() - now.getDay())
      start.setHours(0, 0, 0, 0)
      break
    case 'month':
      start = new Date(now.getFullYear(), now.getMonth(), 1)
      start.setHours(0, 0, 0, 0)
      break
    case 'year':
      start = new Date(now.getFullYear(), 0, 1)
      start.setHours(0, 0, 0, 0)
      break
    case 'last30days':
      start = new Date(now)
      start.setDate(now.getDate() - 30)
      start.setHours(0, 0, 0, 0)
      break
    case 'custom':
      activePreset.value = 'custom'
      showCalendar.value = true
      return
    default:
      return
  }

  localDateStart.value = formatDate(start)
  localDateEnd.value = formatDate(end)
  activePreset.value = preset
  
  // Aplicar filtro automaticamente
  nextTick(() => {
    emit('update:modelDateStart', localDateStart.value)
    emit('update:modelDateEnd', localDateEnd.value)
    emit('apply')
  })
}

function isPresetActive(preset: string): boolean {
  return activePreset.value === preset
}
</script>

<style scoped>
/* Hide native calendar picker indicator to avoid browser popup */
input[type="date"]::-webkit-calendar-picker-indicator {
  display: none;
}

/* For other engines, try to remove default appearance */
input[type="date"] {
  -webkit-appearance: none;
  appearance: none;
}
</style>
