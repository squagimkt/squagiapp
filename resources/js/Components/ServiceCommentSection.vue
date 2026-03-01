<template>
  <div v-if="service" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
    <h4 class="font-medium text-neutral-100 mb-4">Chat de Rejeição</h4>

    <!-- Text Input with Microphone Icon Inside (hidden when recording or has audio) -->
    <div v-if="!isRecording && !rejectionForm.audio_file" class="mb-4">
      <!-- Textarea Container -->
      <div class="relative">
        <textarea
          v-model="rejectionForm.comment_text"
          placeholder="Justifique a rejeição..."
          class="w-full px-4 py-3 pr-12 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm placeholder-neutral-500 focus:outline-none focus:border-red-500 resize-none"
          rows="3"
        ></textarea>
        
        <!-- Microphone Icon Inside Textarea (only when empty) -->
        <button
          v-if="!rejectionForm.comment_text"
          @click="startRecording"
          title="Gravar Áudio"
          class="absolute right-3 bottom-3 p-2 text-neutral-400 hover:text-neutral-100 transition group"
        >
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z" />
          </svg>
          <!-- Tooltip -->
          <span class="absolute bottom-full right-0 mb-2 px-3 py-1 bg-neutral-900 text-neutral-100 text-xs rounded whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
            Gravar Áudio
          </span>
        </button>
      </div>
      
      <p v-if="rejectionForm.comment_text" class="text-neutral-400 text-xs mt-1">
        {{ rejectionForm.comment_text.length }} / 5000 caracteres
      </p>
    </div>

    <!-- Recording Status -->
    <div v-if="isRecording" class="mb-4 p-3 bg-red-500 bg-opacity-20 border border-red-500 rounded-lg flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="w-3 h-3 bg-red-500 rounded-full animate-pulse"></div>
        <span class="text-red-400 font-mono font-semibold text-lg">{{ formatRecordingTime(recordingTime) }}</span>
      </div>
      <button
        @click="stopRecording"
        class="px-4 py-1 bg-red-600 hover:bg-red-700 text-white font-medium rounded text-sm transition"
      >
        Parar
      </button>
    </div>

    <!-- Audio Preview -->
    <div v-if="rejectionForm.audio_file" class="mb-4">
      <div class="flex items-center gap-3 bg-neutral-700 rounded-lg p-3">
        <audio controls class="flex-1 h-8">
          <source :src="rejectionForm.audioPreview" type="audio/webm" />
        </audio>
        <button
          @click="clearAudio"
          class="p-2 text-neutral-400 hover:text-neutral-100 transition flex-shrink-0"
          title="Limpar áudio"
        >
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Buttons -->
    <div class="flex gap-2">
      <button
        @click="submitRejection"
        :disabled="isSubmitting || (!rejectionForm.comment_text && !rejectionForm.audio_file)"
        class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
      >
        {{ isSubmitting ? 'Enviando...' : 'Enviar' }}
      </button>
      <button
        @click="closeForm"
        :disabled="isSubmitting"
        class="px-4 py-2 bg-neutral-600 hover:bg-neutral-700 text-neutral-100 font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
      >
          Cancelar
        </button>
      </div>
    </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'

const props = defineProps<{
  service: any
  comments: any[]
  rejectRoute?: string
}>()

const emit = defineEmits<{
  close: []
}>()

const isRecording = ref(false)
const isSubmitting = ref(false)
const recordingTime = ref(0)
let mediaRecorder: MediaRecorder | null = null
let audioChunks: Blob[] = []
let recordingInterval: NodeJS.Timeout | null = null

const rejectionForm = ref({
  comment_text: '',
  audio_file: null as Blob | null,
  audioPreview: '',
})

const formatDate = (date: string | null) => {
  if (!date) return '-'
  const dateObj = new Date(date)
  const datePart = dateObj.toLocaleDateString('pt-BR', {
    year: '2-digit',
    month: '2-digit',
    day: '2-digit',
  })
  const timePart = dateObj.toLocaleTimeString('pt-BR', {
    hour: '2-digit',
    minute: '2-digit',
  })
  return `${datePart} - ${timePart}`
}

const formatRecordingTime = (seconds: number) => {
  const mins = Math.floor(seconds / 60)
  const secs = seconds % 60
  return `${mins}:${secs.toString().padStart(2, '0')}`
}

const startRecording = async () => {
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    mediaRecorder = new MediaRecorder(stream, { mimeType: 'audio/webm' })
    audioChunks = []
    recordingTime.value = 0

    mediaRecorder.ondataavailable = (event) => {
      audioChunks.push(event.data)
    }

    mediaRecorder.onstop = () => {
      const audioBlob = new Blob(audioChunks, { type: 'audio/webm' })
      rejectionForm.value.audio_file = audioBlob
      rejectionForm.value.audioPreview = URL.createObjectURL(audioBlob)
      stream.getTracks().forEach(track => track.stop())
      if (recordingInterval) clearInterval(recordingInterval)
    }

    // Start timer
    recordingInterval = setInterval(() => {
      recordingTime.value++
    }, 1000)

    mediaRecorder.start()
    isRecording.value = true
  } catch (error) {
    console.error('Error accessing microphone:', error)
    alert('Não foi possível acessar o microfone. Verifique as permissões.')
  }
}

const stopRecording = () => {
  if (mediaRecorder) {
    mediaRecorder.stop()
    isRecording.value = false
    if (recordingInterval) clearInterval(recordingInterval)
  }
}

const clearAudio = () => {
  rejectionForm.value.audio_file = null
  rejectionForm.value.audioPreview = ''
}

const submitRejection = async () => {
  if (!rejectionForm.value.comment_text && !rejectionForm.value.audio_file) {
    alert('Envie um comentário em texto ou um áudio.')
    return
  }

  isSubmitting.value = true
  const formData = new FormData()

  if (rejectionForm.value.comment_text) {
    formData.append('comment_text', rejectionForm.value.comment_text)
  }

  if (rejectionForm.value.audio_file) {
    formData.append('audio_file', rejectionForm.value.audio_file, 'audio.webm')
  }

  try {
    // Use provided rejectRoute or default to logos endpoint
    const endpoint = props.rejectRoute ?? `/admin/logos/${props.service.id}/reject`
    const response = await fetch(endpoint, {
      method: 'POST',
      body: formData,
      headers: {
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
    })

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`)
    }

    // Reload page after successful rejection to reflect status change
    window.location.reload()
    emit('close')
  } catch (error) {
    console.error('Error submitting rejection:', error)
    alert('Erro ao rejeitar serviço. Tente novamente.')
  } finally {
    isSubmitting.value = false
  }
}

const closeForm = () => {
  rejectionForm.value.comment_text = ''
  rejectionForm.value.audio_file = null
  rejectionForm.value.audioPreview = ''
  emit('close')
}

onUnmounted(() => {
  if (mediaRecorder && mediaRecorder.state === 'recording') {
    mediaRecorder.stop()
  }
})
</script>
