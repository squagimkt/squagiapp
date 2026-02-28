<template>
  <AppLayout>
    <Head title="Editar Arte" />

    <section class="px-8 md:px-12 pt-6 md:pt-8 pb-4 md:pb-6">
      <h1 class="text-2xl font-bold text-neutral-100 mb-6">Editar Arte</h1>

      <form @submit.prevent="submit" class="bg-neutral-800 rounded-lg p-6 md:p-8">
        <!-- Empresa -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Empresa <span class="text-red-500">*</span>
          </label>
          <p class="text-neutral-100">{{ art.service?.company?.name }}</p>
          <p class="text-neutral-400 text-xs mt-1">Não é possível alterar a empresa após criação</p>
        </div>

        <!-- Status Inicial -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Status <span class="text-red-500">*</span>
          </label>
          <p class="text-neutral-100">{{ getStatusLabel(form.status) }}</p>
          <p class="text-neutral-400 text-xs mt-1">Não é possível alterar o status após criação</p>
        </div>

        <!-- Prioridade -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Prioridade <span class="text-red-500">*</span>
          </label>
          <select 
            v-model="form.priority"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          >
            <option value="low">Baixa</option>
            <option value="medium">Média</option>
            <option value="high">Alta</option>
            <option value="urgent">Urgente</option>
          </select>
          <span v-if="form.errors.priority" class="text-red-500 text-sm mt-2">{{ form.errors.priority }}</span>
        </div>

        <!-- Título -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Título <span class="text-red-500">*</span>
          </label>
          <input 
            v-model="form.title"
            type="text"
            placeholder="Ex: Arte para Instagram"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          />
          <span v-if="form.errors.title" class="text-red-500 text-sm mt-2">{{ form.errors.title }}</span>
        </div>

        <!-- Tipo de Arte -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Tipo <span class="text-red-500">*</span>
          </label>
          <select 
            v-model="form.type"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          >
            <option value="feed">Feed</option>
            <option value="story">Story</option>
            <option value="feed_story">Feed / Story</option>
            <option value="custom">Personalizado</option>
          </select>
          <span v-if="form.errors.type" class="text-red-500 text-sm mt-2">{{ form.errors.type }}</span>
        </div>

        <!-- Dimensões (apenas para Personalizado) -->
        <div v-if="form.type === 'custom'" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Unidade <span class="text-red-500">*</span>
            </label>
            <select 
              v-model="form.unit"
              class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
              required
            >
              <option value="">Selecione...</option>
              <option value="pixels">Pixels</option>
              <option value="inches">Polegadas</option>
              <option value="millimeters">Milímetros</option>
              <option value="centimeters">Centímetros</option>
              <option value="meters">Metros</option>
            </select>
            <span v-if="form.errors.unit" class="text-red-500 text-sm mt-2">{{ form.errors.unit }}</span>
          </div>

          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Largura <span class="text-red-500">*</span>
            </label>
            <input 
              v-model="form.width"
              type="number"
              placeholder="Ex: 1080"
              class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
              required
            />
            <span v-if="form.errors.width" class="text-red-500 text-sm mt-2">{{ form.errors.width }}</span>
          </div>

          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Altura <span class="text-red-500">*</span>
            </label>
            <input 
              v-model="form.height"
              type="number"
              placeholder="Ex: 1080"
              class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
              required
            />
            <span v-if="form.errors.height" class="text-red-500 text-sm mt-2">{{ form.errors.height }}</span>
          </div>
        </div>

        <!-- Checkbox Impressão Gráfica (apenas para Personalizado) -->
        <div v-if="form.type === 'custom'" class="mb-6">
          <label class="flex items-start gap-3 cursor-pointer">
            <input 
              v-model="form.for_graphic_printing"
              type="checkbox"
              class="mt-1 w-4 h-4 rounded border-neutral-600 text-blue-600 focus:ring-blue-600 cursor-pointer"
            />
            <span class="text-sm text-neutral-300">
              Esta arte será enviada para uma gráfica? Se sim, marque esta opção. Artes destinadas à impressão gráfica precisam ser desenvolvidas em <span class="font-medium text-blue-400">CMYK</span> — sem essa informação, as cores podem sair diferentes na impressão final.
            </span>
          </label>
        </div>

        <!-- Quantidade de artes (sempre aparece quando personalizado) -->
        <div v-if="form.type === 'custom'" class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Quantidade de artes <span class="text-red-500">*</span>
          </label>
          <input 
            v-model="form.art_quantity"
            type="number"
            placeholder="Ex: 1"
            min="1"
            step="1"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          />
          <span v-if="form.errors.art_quantity" class="text-red-500 text-sm mt-2">{{ form.errors.art_quantity }}</span>
        </div>

        <!-- Tipo de impressão (aparece quando checkbox está marcado) -->
        <div v-if="form.type === 'custom' && form.for_graphic_printing" class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Tipo de impressão <span class="text-red-500">*</span>
          </label>
          <select 
            v-model="form.printing_type"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          >
            <option value="">Selecione...</option>
            <option v-for="option in printingTypeOptions" :key="option.value" :value="option.value">
              {{ option.label }}
            </option>
          </select>
          <span v-if="form.errors.printing_type" class="text-red-500 text-sm mt-2">{{ form.errors.printing_type }}</span>
        </div>

        <!-- Descrição -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Descrição
          </label>
          
          <!-- Text Input with Microphone Icon Inside (hidden when recording or has audio) -->
          <div v-if="!audioRecording && !form.description_audio && !audioFile" class="mb-4">
            <!-- Textarea Container -->
            <div class="relative">
              <textarea
                v-model="form.description"
                placeholder="Descreva o que deseja para a arte. Se houver múltiplas páginas ou elementos, detalhe cada um separadamente. Você pode também gravar um áudio clicando no ícone do microfone ao lado."
                class="w-full px-4 py-3 pr-12 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm placeholder-neutral-500 focus:outline-none focus:border-blue-500 resize-none"
                rows="4"
              ></textarea>
              
              <!-- Microphone Icon Inside Textarea (only when empty) -->
              <button
                v-if="!form.description"
                type="button"
                @click="startAudioRecording"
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
            
            <p v-if="form.description" class="text-neutral-400 text-xs mt-1">
              {{ form.description.length }} / 5000 caracteres
            </p>
          </div>

          <!-- Recording Status -->
          <div v-if="audioRecording" class="p-3 bg-red-500 bg-opacity-20 border border-red-500 rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-3">
              <div class="w-3 h-3 bg-red-500 rounded-full animate-pulse"></div>
              <span class="text-red-400 font-mono font-semibold text-lg">{{ formatRecordingTime(recordingTime) }}</span>
            </div>
            <button
              type="button"
              @click="stopAudioRecording"
              class="px-4 py-1 bg-red-600 hover:bg-red-700 text-white font-medium rounded text-sm transition"
            >
              Parar
            </button>
          </div>

          <!-- Audio Preview -->
          <div v-if="audioFile">
            <div class="flex items-center gap-3 bg-neutral-700 rounded-lg p-3">
              <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24" class="w-5 h-5 text-green-500 flex-shrink-0">
                <path d="M12 22C6.477 22 2 17.523 2 12S6.477 2 12 2s10 4.477 10 10-4.477 10-10 10zm0-2a8 8 0 100-16 8 8 0 000 16zM9 9.5a1.5 1.5 0 110 3 1.5 1.5 0 010-3zm6 0a1.5 1.5 0 110 3 1.5 1.5 0 010-3z" />
              </svg>
              <div class="flex-1 min-w-0">
                <p class="text-neutral-100 text-sm">{{ audioFilePreview.split('/').pop() || 'áudio.webm' }}</p>
                <p class="text-neutral-400 text-xs">Áudio pronto para envio</p>
              </div>
              <button
                type="button"
                @click="discardAudio"
                class="p-2 text-neutral-400 hover:text-neutral-100 transition flex-shrink-0"
                title="Remover áudio"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
          </div>

          <span v-if="form.errors.description" class="text-red-500 text-sm mt-2">{{ form.errors.description }}</span>
        </div>

        <!-- Legenda de Postagem -->
        <div v-if="form.type === 'feed' || form.type === 'feed_story'" class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Legenda de Postagem
          </label>
          <textarea 
            v-model="form.feed_description"
            placeholder="Descreva a legenda que será usada na postagem..."
            rows="3"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
          />
          <span v-if="form.errors.feed_description" class="text-red-500 text-sm mt-2">{{ form.errors.feed_description }}</span>
        </div>

        <!-- Arquivo de Referência -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Arquivo de Referência
          </label>
          <p class="text-neutral-400 text-xs mb-3">Envie até 10 imagens para referência (máximo 50MB cada)</p>
          
          <!-- Upload area -->
          <div v-if="referenceFiles.length < 10" class="flex items-center justify-center w-full mb-4">
            <label class="flex flex-col w-full h-32 border-2 border-dashed border-neutral-600 rounded-lg cursor-pointer hover:bg-neutral-700 transition-colors">
              <div class="flex flex-col items-center justify-center pt-7">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 text-neutral-400 mb-2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33A3 3 0 0116.5 19.5H6.75Z" />
                </svg>
                <p class="text-sm text-neutral-400">Clique para fazer upload ({{ referenceFiles.length }}/10)</p>
              </div>
              <input 
                v-show="false"
                type="file"
                multiple
                @change="handleFileUpload"
                accept="image/*"
              />
            </label>
          </div>

          <!-- List of uploaded files -->
          <div v-if="referenceFiles.length > 0" class="space-y-2 mb-4">
            <div v-for="(file, index) in referenceFiles" :key="index" class="flex items-center justify-between bg-neutral-700 rounded-lg p-3">
              <div class="flex items-center gap-2 flex-1 min-w-0">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 text-green-500 flex-shrink-0">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="min-w-0 flex-1">
                  <p class="text-neutral-100 text-sm truncate">{{ file.name }}</p>
                  <p v-if="!file.isExisting" class="text-neutral-400 text-xs">{{ (file.size / 1024 / 1024).toFixed(2) }} MB</p>
                  <p v-else class="text-neutral-400 text-xs">Arquivo existente</p>
                </div>
              </div>
              <button
                type="button"
                @click="removeReferenceFile(index)"
                class="p-2 text-neutral-400 hover:text-neutral-100 transition flex-shrink-0"
                title="Remover arquivo"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
            
            <!-- Clear all button -->
            <button
              v-if="referenceFiles.length > 0"
              type="button"
              @click="clearAllReferenceFiles"
              class="w-full mt-3 px-4 py-2 text-sm text-red-400 hover:text-red-300 border border-red-500 border-opacity-30 hover:bg-red-500 hover:bg-opacity-10 rounded transition"
            >
              Limpar tudo
            </button>
          </div>

          <span v-if="form.errors.reference_files" class="text-red-500 text-sm mt-2">{{ form.errors.reference_files }}</span>
        </div>

        <!-- Botões -->
        <div class="flex gap-3 justify-end">
          <Link 
            :href="`/admin/arts/${art.service_id}`"
            class="px-6 py-2 rounded bg-neutral-700 text-neutral-100 hover:bg-neutral-600 transition-colors"
          >
            Cancelar
          </Link>
          <button 
            type="submit"
            :disabled="isSubmitting"
            class="px-6 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ isSubmitting ? 'Salvando...' : 'Salvar' }}
          </button>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  art: any
}>()

const toast = useToast()
const referenceFiles = ref<any[]>([])
const existingFilesToKeep = ref<string[]>([])
const audioRecording = ref(false)
const recordingTime = ref(0)
const audioChunks = ref<Blob[]>([])
const audioFile = ref<Blob | null>(null)
const audioFilePreview = ref('')
const isSubmitting = ref(false)
let mediaRecorder: MediaRecorder | null = null
let recordingInterval: NodeJS.Timeout | null = null

// Store initial state to track changes
const initialState = {
  title: props.art?.title || '',
  type: props.art?.type || 'feed',
  unit: props.art?.unit || null,
  width: props.art?.width || '',
  height: props.art?.height || '',
  priority: props.art?.priority || 'medium',
  description_type: props.art?.description_type || 'text',
  description: props.art?.description || '',
  status: props.art?.status || 'pending',
  feed_description: props.art?.description_feed || '',
  for_graphic_printing: props.art?.for_graphic_printing ? Boolean(props.art.for_graphic_printing) : false,
  art_quantity: props.art?.art_quantity || '',
  printing_type: props.art?.printing_type || '',
  reference_files: props.art?.reference_file ? (() => {
    try {
      const parsed = JSON.parse(props.art.reference_file)
      return Array.isArray(parsed) ? parsed : []
    } catch {
      return []
    }
  })() : [],
}

const form = useForm({
  title: initialState.title,
  type: initialState.type,
  unit: initialState.unit,
  width: initialState.width,
  height: initialState.height,
  priority: initialState.priority,
  description_type: initialState.description_type,
  description: initialState.description,
  status: initialState.status,
  reference_files: [] as File[],
  feed_description: initialState.feed_description,
  for_graphic_printing: initialState.for_graphic_printing,
  art_quantity: initialState.art_quantity,
  printing_type: initialState.printing_type,
  description_audio: null as Blob | null,
  clear_audio: false,
})

onMounted(() => {
  // Load existing reference files
  if (props.art.reference_file) {
    try {
      const parsed = JSON.parse(props.art.reference_file)
      if (Array.isArray(parsed)) {
        referenceFiles.value = parsed.map(path => ({
          name: path.split('/').pop() || path,
          path: path,
          isExisting: true,
        }))
        // Initialize the list of existing files to keep
        existingFilesToKeep.value = parsed
      }
    } catch {
      // If parsing fails, ignore
    }
  }

  // Load existing description and audio
  if (props.art.description) {
    form.description = props.art.description
  }

  if (props.art.description_type) {
    form.description_type = props.art.description_type
  }

  if (props.art.audio_file) {
    audioFilePreview.value = props.art.audio_file
    // Mark that there's an existing audio (but don't load as Blob since it's from server)
    audioFile.value = new Blob([props.art.audio_file], { type: 'audio/webm' })
  }
})

const printingTypeOptions = computed(() => {
  const quantity = parseInt(form.art_quantity || '0')
  
  if (quantity === 2) {
    return [
      { value: '4x4', label: '4x4 — Frente e verso colorido' },
      { value: '4x1', label: '4x1 — Frente colorida / Verso preto e branco' },
      { value: '4x0', label: '4x0 — Frente colorida / Verso sem impressão' },
      { value: '1x1', label: '1x1 — Frente e verso preto e branco' },
    ]
  } else {
    return [
      { value: '4', label: 'Colorido' },
      { value: '1', label: 'Preto e branco' },
    ]
  }
})

const handleFileUpload = (event: any) => {
  const files = event.target.files
  if (files) {
    if (referenceFiles.value.length + files.length > 10) {
      alert('Máximo de 10 imagens permitidas.')
      return
    }

    for (let i = 0; i < files.length; i++) {
      const file = files[i]
      
      if (!file.type.startsWith('image/')) {
        alert(`${file.name} não é uma imagem válida.`)
        continue
      }
      
      const maxSize = 50 * 1024 * 1024
      if (file.size > maxSize) {
        alert(`${file.name} excede o tamanho máximo de 50MB.`)
        continue
      }
      
      referenceFiles.value.push(file)
    }
    
    // Update form with only new File objects (not existing paths)
    const newFiles = referenceFiles.value.filter(f => !f.isExisting && f instanceof File)
    form.reference_files = newFiles
  }
}

const removeReferenceFile = (index: number) => {
  const file = referenceFiles.value[index]
  
  // If it's an existing file, remove from the keep list
  if (file.isExisting && file.path) {
    existingFilesToKeep.value = existingFilesToKeep.value.filter(path => path !== file.path)
  }
  
  referenceFiles.value.splice(index, 1)
  
  // Update form with only new File objects (not existing paths)
  const newFiles = referenceFiles.value.filter(f => !f.isExisting && f instanceof File)
  form.reference_files = newFiles
}

const clearAllReferenceFiles = () => {
  referenceFiles.value = []
  existingFilesToKeep.value = []
  form.reference_files = []
}

const formatRecordingTime = (seconds: number) => {
  const mins = Math.floor(seconds / 60)
  const secs = seconds % 60
  return `${mins}:${secs.toString().padStart(2, '0')}`
}

const startAudioRecording = async () => {
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    mediaRecorder = new MediaRecorder(stream, { mimeType: 'audio/webm' })
    audioChunks.value = []
    recordingTime.value = 0

    mediaRecorder.ondataavailable = (event) => {
      audioChunks.value.push(event.data)
    }

    mediaRecorder.onstop = () => {
      const audioBlob = new Blob(audioChunks.value, { type: 'audio/webm' })
      audioFile.value = audioBlob
      audioFilePreview.value = URL.createObjectURL(audioBlob)
      form.description_audio = audioBlob
      form.description_type = 'audio'
      form.description = ''
      
      stream.getTracks().forEach(track => track.stop())
      if (recordingInterval) clearInterval(recordingInterval)
    }

    // Start timer
    recordingInterval = setInterval(() => {
      recordingTime.value++
    }, 1000)

    mediaRecorder.start()
    audioRecording.value = true
  } catch (error) {
    console.error('Error accessing microphone:', error)
    alert('Não foi possível acessar o microfone. Verifique as permissões.')
  }
}

const stopAudioRecording = () => {
  if (mediaRecorder) {
    mediaRecorder.stop()
    audioRecording.value = false
    if (recordingInterval) clearInterval(recordingInterval)
  }
}

const discardAudio = () => {
  audioFile.value = null
  audioFilePreview.value = ''
  form.description_audio = null
  form.clear_audio = true
  form.description = ''
  form.description_type = 'text'
}

const getStatusLabel = (status: string) => {
  const statusMap: Record<string, string> = {
    'pending': 'Pendente',
    'waiting_payment': 'Aguardando Pagamento',
    'in_progress': 'Em Andamento',
    'awaiting_review': 'Aguardando Revisão',
    'rejected': 'Rejeitado',
    'completed': 'Concluído',
    'canceled': 'Cancelado',
  }
  return statusMap[status] || status
}

const getChangedFields = () => {
  const changed: Record<string, any> = {}
  
  // Check each field for changes
  if (form.title !== initialState.title) changed.title = form.title
  if (form.type !== initialState.type) changed.type = form.type
  if (form.unit !== initialState.unit) changed.unit = form.unit
  if (form.width !== initialState.width) changed.width = form.width
  if (form.height !== initialState.height) changed.height = form.height
  if (form.priority !== initialState.priority) changed.priority = form.priority
  if (form.description_type !== initialState.description_type) changed.description_type = form.description_type
  if (form.description !== initialState.description) changed.description = form.description
  if (form.feed_description !== initialState.feed_description) changed.feed_description = form.feed_description
  if (form.for_graphic_printing !== initialState.for_graphic_printing) changed.for_graphic_printing = form.for_graphic_printing
  if (form.art_quantity !== initialState.art_quantity) changed.art_quantity = form.art_quantity
  if (form.printing_type !== initialState.printing_type) changed.printing_type = form.printing_type
  
  // Add audio changes
  if (form.description_audio) changed.description_audio = form.description_audio
  if (form.clear_audio) changed.clear_audio = 1
  
  // Check if reference files changed (new files OR existing files were removed)
  const hasNewFiles = form.reference_files.length > 0
  const existingFilesChanged = JSON.stringify(existingFilesToKeep.value.sort()) !== JSON.stringify(initialState.reference_files.sort())
  
  // If any reference file change occurred, always send both arrays
  if (hasNewFiles || existingFilesChanged) {
    changed.reference_files = form.reference_files
    changed.existing_reference_files = existingFilesToKeep.value
  }
  
  return changed
}

// Watch para resetar printing_type quando quantidade muda
watch(() => form.art_quantity, () => {
  form.printing_type = ''
})

const submit = () => {
  const changedFields = getChangedFields()
  
  // If no changes, just redirect
  if (Object.keys(changedFields).length === 0) {
    window.location.href = `/admin/arts/${props.art.service_id}`
    return
  }
  
  isSubmitting.value = true
  
  // Use Inertia's patch method with transform to send only changed fields
  form.transform((data) => {
    const transformed = new FormData()
    
    // Add only changed fields from changedFields
    Object.entries(changedFields).forEach(([key, value]) => {
      if (key === 'reference_files') {
        // Handle file array - add each file
        const files = value as File[]
        files.forEach((file, index) => {
          transformed.append(`reference_files[${index}]`, file)
        })
      } else if (key === 'existing_reference_files') {
        // Add existing files to keep - send as JSON array
        const existingFiles = value as string[]
        // Send as a JSON string to preserve array structure
        transformed.append('existing_reference_files', JSON.stringify(existingFiles))
      } else if (key === 'description_audio') {
        const blob = value as Blob
        transformed.append('description_audio', blob, 'description.webm')
      } else if (typeof value === 'boolean') {
        transformed.append(key, value ? '1' : '0')
      } else if (value !== null && value !== undefined && value !== '') {
        transformed.append(key, String(value))
      }
    })
    
    return transformed
  }).patch(`/admin/arts/${props.art.service_id}`, {
    forceFormData: true,
    onSuccess: () => {
      // Mostrar notificação
      toast.success('Solicitação de arte atualizada com sucesso!')
      // Inertia vai seguir o redirect automaticamente
    },
    onError: (errors) => {
      console.error('Error:', errors)
      isSubmitting.value = false
      toast.error('Erro ao salvar. Tente novamente.')
    },
    onFinish: () => {
      isSubmitting.value = false
    },
  })
}
</script>
