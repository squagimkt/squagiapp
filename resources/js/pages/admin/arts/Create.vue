<template>
  <AppLayout>
    <Head title="Nova Solicitação de Arte" />

    <section class="px-8 md:px-12 pt-6 md:pt-8 pb-4 md:pb-6">
      <h1 class="text-2xl font-bold text-neutral-100 mb-6">Nova Solicitação de Arte</h1>

      <form @submit.prevent="submit" class="bg-neutral-800 rounded-lg p-6 md:p-8">
        <!-- Empresa -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Empresa <span class="text-red-500">*</span>
          </label>
          <select 
            v-model="form.company_id"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          >
            <option value="">Selecione uma empresa...</option>
            <option v-for="company in companies" :key="company.id" :value="company.id">
              {{ company.name }}
            </option>
          </select>
          <span v-if="form.errors.company_id" class="text-red-500 text-sm mt-2">{{ form.errors.company_id }}</span>
        </div>

        <!-- Status Inicial -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Status Inicial <span class="text-red-500">*</span>
          </label>
          <select 
            v-model="form.status"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          >
            <option value="pending" selected>Pendente</option>
            <option value="waiting_payment">Aguardando Pagamento</option>
          </select>
          <span v-if="form.errors.status" class="text-red-500 text-sm mt-2">{{ form.errors.status }}</span>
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
            <option value="low" selected>Baixa</option>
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
            <option value="">Selecione o tipo...</option>
            <option value="feed">Feed</option>
            <option value="story">Story</option>
            <option value="feed_story">Feed / Story</option>
            <option value="personalizado">Personalizado</option>
          </select>
          <span v-if="form.errors.type" class="text-red-500 text-sm mt-2">{{ form.errors.type }}</span>
        </div>

        <!-- Modelos (apenas para Personalizado) -->
        <div v-if="form.type === 'personalizado'" class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Modelos <span class="text-red-500">*</span>
          </label>
          <select 
            v-model="selectedModel"
            @change="applyModelValues"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
          >
            <option value="">Selecione um modelo...</option>
            <option v-for="model in service_art_models" :key="model.id" :value="model.id">
              {{ model.title }}
            </option>
          </select>
          
          <!-- Aviso informativo sobre os modelos -->
          <p v-if="showModelWarning" class="mt-3 text-sm text-neutral-400">
            Os tamanhos sugeridos são baseados nas solicitações mais pedidas e podem variar conforme a plataforma ou equipamento. <span class="text-red-500 font-medium">A confirmação das dimensões corretas é de responsabilidade do cliente</span> antes de finalizar a solicitação.
          </p>
        </div>

        <!-- Dimensões -->
        <div v-if="form.type === 'personalizado'" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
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

        <!-- Descrição -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Descrição
          </label>
          
          <!-- Text Input with Microphone Icon Inside (hidden when recording or has audio) -->
          <div v-if="!audioRecording && !form.description_audio" class="mb-4">
            <!-- Textarea Container -->
            <div class="relative">
              <textarea
                v-model="form.description"
                placeholder="Descreva os requisitos e detalhes da arte..."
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
              <audio controls class="flex-1 h-8">
                <source :src="audioFilePreview" type="audio/webm" />
              </audio>
              <button
                type="button"
                @click="discardAudio"
                class="p-2 text-neutral-400 hover:text-neutral-100 transition flex-shrink-0"
                title="Limpar áudio"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
          </div>

          <span v-if="form.errors.description" class="text-red-500 text-sm mt-2">{{ form.errors.description }}</span>
        </div>

        <!-- Legendada postagem -->
        <div v-if="form.type === 'feed' || form.type === 'feed_story'" class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Legendada postagem
          </label>
          <textarea 
            v-model="form.feed_description"
            placeholder="Legenda que será publicada nas redes sociais."
            class="w-full px-4 py-3 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:border-blue-500 resize-none"
            rows="3"
          />
          <span v-if="form.errors.feed_description" class="text-red-500 text-sm mt-2">{{ form.errors.feed_description }}</span>
        </div>

        <!-- Arquivo de Referência -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Arquivo de Referência
          </label>
          <div class="flex items-center justify-center w-full">
            <label class="flex flex-col w-full h-32 border-2 border-dashed border-neutral-600 rounded-lg cursor-pointer hover:bg-neutral-700 transition-colors">
              <div class="flex flex-col items-center justify-center pt-7">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 text-neutral-400 mb-2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33A3 3 0 0116.5 19.5H6.75Z" />
                </svg>
                <p class="text-sm text-neutral-400">Clique para fazer upload</p>
              </div>
              <input 
                v-show="false"
                type="file"
                @change="handleFileUpload"
                accept="image/*,video/*,.pdf,.psd"
              />
            </label>
          </div>
          <span v-if="fileSelected" class="text-green-500 text-sm mt-2">{{ fileSelected }}</span>
          <span v-if="form.errors.reference_file" class="text-red-500 text-sm mt-2">{{ form.errors.reference_file }}</span>
        </div>

        <!-- Botões -->
        <div class="flex gap-3 justify-end">
          <Link 
            href="/admin/arts"
            class="px-6 py-2 rounded bg-neutral-700 text-neutral-100 hover:bg-neutral-600 transition-colors"
          >
            Cancelar
          </Link>
          <button 
            type="submit"
            :disabled="form.processing"
            class="px-6 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ form.processing ? 'Criando...' : 'Criar' }}
          </button>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { reactive, ref, computed, watch, nextTick } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  companies: any[]
  service_art_models: any[]
}>()

const fileSelected = ref('')
const audioRecording = ref(false)
const audioFile = ref<Blob | null>(null)
const audioFilePreview = ref('')
const recordingTime = ref(0)
const audioChunks = ref<Blob[]>([])
const selectedModel = ref('')
const showModelWarning = ref(false)
let mediaRecorder: MediaRecorder | null = null
let recordingInterval: NodeJS.Timeout | null = null

const form = useForm({
  company_id: '',
  title: '',
  type: '',
  unit: '',
  width: '',
  height: '',
  priority: 'low',
  description: '',
  feed_description: '',
  reference_file: null as File | null,
  status: 'pending',
  description_audio: null as Blob | null,
})

const handleFileUpload = (event: any) => {
  const file = event.target.files[0]
  if (file) {
    form.reference_file = file
    fileSelected.value = file.name
  }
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
}

const formatNumber = (value: any): string => {
  if (!value && value !== 0) return ''
  const num = parseFloat(String(value))
  if (isNaN(num)) return ''
  // Se for inteiro, remove decimais
  return Number.isInteger(num) ? String(num) : String(num)
}

const applyModelValues = async () => {
  if (!selectedModel.value) {
    showModelWarning.value = false
    return
  }
  
  const model = props.service_art_models.find((m: any) => m.id === parseInt(selectedModel.value as string))
  if (model) {
    await nextTick()
    
    // Mapear valores de unit do banco para o select
    const unitMap: any = {
      'px': 'pixels',
      'pixel': 'pixels',
      'pixels': 'pixels',
      'cm': 'centimeters',
      'centimeter': 'centimeters',
      'centimeters': 'centimeters',
      'mm': 'millimeters',
      'millimeter': 'millimeters',
      'millimeters': 'millimeters',
      'in': 'inches',
      'inch': 'inches',
      'inches': 'inches',
      'm': 'meters',
      'meter': 'meters',
      'meters': 'meters',
    }
    
    const rawUnit = String(model.unit || '').toLowerCase().trim()
    const mappedUnit = unitMap[rawUnit] || ''
    
    console.log('Unit mapping:', { raw: rawUnit, mapped: mappedUnit })
    
    form.unit = mappedUnit
    form.width = formatNumber(model.width)
    form.height = formatNumber(model.height)
    
    console.log('✓ Valores aplicados:', { unit: form.unit, width: form.width, height: form.height })
    
    // Mostrar mensagem de aviso
    showModelWarning.value = true
  }
}

// Watch para resetar modelo quando tipo muda
watch(() => form.type, (newType) => {
  if (newType !== 'personalizado') {
    selectedModel.value = ''
    showModelWarning.value = false
  }
})

const submit = () => {
  form.post('/admin/arts', {
    onSuccess: () => {
      fileSelected.value = ''
      audioFile.value = null
      audioFilePreview.value = ''
    },
  })
}
</script>
