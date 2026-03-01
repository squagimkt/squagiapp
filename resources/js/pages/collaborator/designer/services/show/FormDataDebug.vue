<template>
  <div class="p-6 bg-neutral-900 text-neutral-100 min-h-screen">
    <h1 class="text-2xl font-bold mb-6">FormData Debug Log</h1>
    
    <div v-if="logData" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
      <p class="text-green-400 font-mono text-sm mb-4">{{ logData.timestamp }}</p>
      
      <div class="mb-4">
        <p class="text-blue-400 font-bold mb-2">Total Files in FormData: {{ logData.filesCount }}</p>
      </div>
      
      <div class="bg-neutral-900 rounded p-4">
        <p class="text-yellow-400 font-mono text-xs mb-2">Files Details:</p>
        <pre class="text-green-300 font-mono text-xs overflow-auto">{{ JSON.stringify(logData.files, null, 2) }}</pre>
      </div>
    </div>
    
    <div v-else class="text-neutral-400">
      <p>Nenhum log de FormData encontrado. Clique em "Enviar" para gerar o log.</p>
    </div>
    
    <button 
      @click="clearLog"
      class="mt-6 px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded text-sm transition"
    >
      Limpar Log
    </button>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'

const logData = ref<any>(null)

onMounted(() => {
  const stored = localStorage.getItem('lastFormDataLog')
  if (stored) {
    logData.value = JSON.parse(stored)
  }
})

const clearLog = () => {
  localStorage.removeItem('lastFormDataLog')
  logData.value = null
}
</script>
