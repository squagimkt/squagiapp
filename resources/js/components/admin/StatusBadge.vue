<template>
  <span :class="getStatusClass">
    {{ getStatusLabel }}
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: String,
    required: true,
  },
  isOverdue: {
    type: Boolean,
    default: false,
  },
})

const getStatusLabel = computed(() => {
  if (props.isOverdue && props.status === 'Pendente') {
    return 'Atrasada'
  }
  
  const statusMap = {
    'Pendente': 'Pendente',
    'Pago': 'Pago',
    'Cancelado': 'Cancelado',
  }
  
  return statusMap[props.status] || props.status
})

const getStatusClass = computed(() => {
  if (props.isOverdue && props.status === 'Pendente') {
    return 'px-2 py-1 rounded bg-red-900/50 text-red-400 text-xs font-medium'
  }
  
  switch (props.status) {
    case 'Pendente':
      return 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400 text-xs font-medium'
    case 'Pago':
      return 'px-2 py-1 rounded bg-green-900/50 text-green-400 text-xs font-medium'
    case 'Cancelado':
      return 'px-2 py-1 rounded bg-red-900/50 text-red-400 text-xs font-medium'
    default:
      return 'px-2 py-1 rounded bg-neutral-700/50 text-neutral-400 text-xs font-medium'
  }
})
</script>
