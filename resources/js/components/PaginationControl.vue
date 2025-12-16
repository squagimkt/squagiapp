<template>
  <div v-if="meta.last_page > 1" class="mt-6">
    <div class="flex justify-center">
      <div class="flex gap-2">
        <button 
          @click="$emit('pagechange', meta.current_page - 1)" 
          :disabled="meta.current_page === 1" 
          class="px-3 py-1 rounded border border-neutral-700 text-neutral-300 disabled:opacity-50"
        >
          «
        </button>
        
        <button 
          v-if="paginationConfig.showFirstPage" 
          @click="$emit('pagechange', 1)" 
          class="px-3 py-1 rounded border border-neutral-700 text-neutral-300 hover:bg-neutral-700"
        >
          1
        </button>
        
        <span v-if="paginationConfig.showFirstEllipsis" class="px-2 py-1 text-neutral-400">...</span>
        
        <button 
          v-for="p in pages" 
          :key="p" 
          @click="$emit('pagechange', p)" 
          class="px-3 py-1 rounded border border-neutral-700" 
          :class="p === meta.current_page ? 'bg-blue-600 text-white' : 'text-neutral-300 hover:bg-neutral-700'"
        >
          {{ p }}
        </button>
        
        <span v-if="paginationConfig.showLastEllipsis" class="px-2 py-1 text-neutral-400">...</span>
        
        <button 
          v-if="paginationConfig.showLastPage" 
          @click="$emit('pagechange', meta.last_page)" 
          class="px-3 py-1 rounded border border-neutral-700 text-neutral-300 hover:bg-neutral-700"
        >
          {{ meta.last_page }}
        </button>
        
        <button 
          @click="$emit('pagechange', meta.current_page + 1)" 
          :disabled="meta.current_page === meta.last_page" 
          class="px-3 py-1 rounded border border-neutral-700 text-neutral-300 disabled:opacity-50"
        >
          »
        </button>
      </div>
    </div>
    
    <div class="text-sm text-neutral-400 mt-4 text-center">
      Mostrando {{ meta.from || ((meta.current_page - 1) * meta.per_page + 1) }} a {{ meta.to || Math.min(meta.current_page * meta.per_page, meta.total) }} de {{ meta.total }} registros
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps<{
  meta: {
    current_page: number
    last_page: number
    total: number
    per_page: number
    from?: number
    to?: number
  }
}>()

const emit = defineEmits(['pagechange'])

const isMobile = ref(false)

onMounted(() => {
  const checkMobile = () => {
    isMobile.value = window.innerWidth < 768
  }
  checkMobile()
  window.addEventListener('resize', checkMobile)
  onUnmounted(() => window.removeEventListener('resize', checkMobile))
})

const pages = computed(() => {
  const total = props.meta.last_page || 1
  const cur = props.meta.current_page || 1
  const out: number[] = []
  const max = isMobile.value ? 3 : 5
  let start = Math.max(1, cur - Math.floor(max / 2))
  const end = Math.min(total, start + max - 1)
  if (end - start < max - 1) {
    start = Math.max(1, end - max + 1)
  }
  for (let i = start; i <= end; i++) {
    out.push(i)
  }
  return out
})

const paginationConfig = computed(() => {
  const total = props.meta.last_page || 1
  const cur = props.meta.current_page || 1
  const halfway = Math.ceil(total / 2)
  const isFirstHalf = cur <= halfway

  return {
    showFirstPage: !isFirstHalf && cur > 6,
    showFirstEllipsis: !isFirstHalf && cur > 6,
    showLastPage: isFirstHalf && total > 5,
    showLastEllipsis: isFirstHalf && total > 5
  }
})
</script>
