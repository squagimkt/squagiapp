<template>
  <div v-if="service" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
    <h3 class="font-semibold text-neutral-100 mb-4">Histórico de Rejeições</h3>

    <!-- Comments List -->
    <div v-if="comments.length > 0" class="space-y-4 mb-6 max-h-96 overflow-y-auto">
      <div
        v-for="comment in comments"
        :key="comment.id"
        class="bg-neutral-700 rounded-lg p-4 border-l-4 border-red-500"
      >
        <!-- Header with user and date -->
        <div class="flex items-start justify-between mb-2">
          <div>
            <p class="text-neutral-100 font-medium text-sm">{{ comment.user?.name || 'Admin' }}</p>
            <p class="text-neutral-400 text-xs">{{ formatDate(comment.created_at) }}</p>
          </div>
        </div>

        <!-- Comment Text or Audio -->
        <div v-if="comment.comment_text" class="text-neutral-100 text-sm leading-relaxed">
          {{ comment.comment_text }}
        </div>
        <div v-if="comment.audio_path" class="flex items-center gap-2 mt-2">
          <svg
            xmlns="http://www.w3.org/2000/svg"
            fill="currentColor"
            viewBox="0 0 24 24"
            class="w-5 h-5 text-red-400"
          >
            <path
              d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5h4V7h2v5h4l-5 5z"
            />
          </svg>
          <audio controls class="h-8 flex-1">
            <source :src="`/storage/${comment.audio_path}`" type="audio/webm" />
            Seu navegador não suporta reprodução de áudio.
          </audio>
        </div>
      </div>
    </div>

    <div v-else class="text-neutral-400 text-sm italic mb-6">
      Nenhuma rejeição ainda
    </div>

    <!-- Rejection Form -->
    <div v-if="showRejectionForm" class="border-t border-neutral-700 pt-6">
      <h4 class="font-medium text-neutral-100 mb-4">Rejeitar Serviço</h4>

      <!-- Text Input -->
      <div class="mb-4">
        <textarea
          v-model="rejectionForm.comment_text"
          placeholder="Justifique a rejeição..."
          class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm placeholder-neutral-500 focus:outline-none focus:border-red-500 resize-none"
          rows="3"
          :disabled="rejectionForm.audio_file !== null"
        ></textarea>
        <p v-if="rejectionForm.comment_text" class="text-neutral-400 text-xs mt-1">
          {{ rejectionForm.comment_text.length }} / 5000 caracteres
        </p>
      </div>

      <!-- Audio Recorder -->
      <div class="flex items-center gap-2 mb-4">
        <button
          @click="toggleRecording"
          :class="[
            'px-3 py-2 rounded text-sm font-medium transition flex items-center gap-2',
            isRecording
              ? 'bg-red-600 hover:bg-red-700 text-white'
              : 'bg-neutral-700 hover:bg-neutral-600 text-neutral-100',
            rejectionForm.comment_text && 'opacity-50 cursor-not-allowed'
          ]"
          :disabled="!!rejectionForm.comment_text"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            fill="currentColor"
            viewBox="0 0 24 24"
            class="w-4 h-4"
          >
            <path
              d="M12 14c1.66 0 3-1.34 3-3V5c0-1.66-1.34-3-3-3S9 3.34 9 5v6c0 1.66 1.34 3 3 3z"
            />
            <path d="M17 16.91c-1.48 1.46-3.51 2.36-5.77 2.36-2.26 0-4.29-.9-5.77-2.36l-1.1 1.1c1.86 1.86 4.41 3 7.07 3s5.21-1.14 7.07-3l-1.1-1.1zM20 9h-1.7c0 .74-.16 1.43-.43 2.05l1.44 1.44c.6-1.23.93-2.6.93-4.05z"
            />
          </svg>
          {{ isRecording ? 'Gravando...' : 'Gravar Áudio' }}
        </button>

        <!-- Clear Audio Button -->
        <button
          v-if="rejectionForm.audio_file"
          @click="clearAudio"
          class="px-2 py-2 text-neutral-400 hover:text-neutral-100 transition"
          title="Limpar áudio"
        >
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Audio Preview -->
      <div v-if="rejectionForm.audio_file" class="mb-4">
        <audio controls class="w-full">
          <source :src="rejectionForm.audioPreview" type="audio/webm" />
        </audio>
      </div>

      <!-- Buttons -->
      <div class="flex gap-2">
        <button
          @click="submitRejection"
          :disabled="isSubmitting || (!rejectionForm.comment_text && !rejectionForm.audio_file)"
          class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
        >
          {{ isSubmitting ? 'Enviando...' : 'Enviar Rejeição' }}
        </button>
        <button
          @click="closeForm"
          :disabled="isSubmitting"
          class="px-4 py-2 bg-neutral-600 hover:bg-neutral-700 text-neutral-100 font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
        >
          Voltar
        </button>
      </div>
    </div>

    <!-- Show Rejection Form Button -->
    <button
      v-else
      @click="showRejectionForm = true"
      class="w-full px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded text-sm transition"
    >
      Reprovar Serviço
    </button>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps<{
  service: any
  comments: any[]
}>()

const emit = defineEmits<{
  close: []
}>()

const showRejectionForm = ref(false)
const isRecording = ref(false)
const isSubmitting = ref(false)
let mediaRecorder: MediaRecorder | null = null
let audioChunks: Blob[] = []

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

const toggleRecording = async () => {
  if (isRecording.value) {
    stopRecording()
  } else {
    startRecording()
  }
}

const startRecording = async () => {
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    mediaRecorder = new MediaRecorder(stream, { mimeType: 'audio/webm' })
    audioChunks = []

    mediaRecorder.ondataavailable = (event) => {
      audioChunks.push(event.data)
    }

    mediaRecorder.onstop = () => {
      const audioBlob = new Blob(audioChunks, { type: 'audio/webm' })
      rejectionForm.value.audio_file = audioBlob
      rejectionForm.value.audioPreview = URL.createObjectURL(audioBlob)
      stream.getTracks().forEach(track => track.stop())
    }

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
    await router.post(`/admin/logos/${props.service.id}/reject`, formData as any, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
      preserveState: true,
      preserveScroll: true,
    })
    emit('close')
  } catch (error) {
    console.error('Error submitting rejection:', error)
  } finally {
    isSubmitting.value = false
  }
}

const closeForm = () => {
  showRejectionForm.value = false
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
