<template>
  <AppLayout>
    <Head :title="`Logotipo (Debug) — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="logos">
      <section class="px-3 sm:px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <h1 class="text-xl font-semibold text-white mb-6">Debug de Upload - Teste de PDF</h1>

        <!-- Status -->
        <div class="bg-neutral-900 border border-neutral-800 rounded-lg p-6 mb-6">
          <div class="mb-4">
            <p class="text-neutral-400 text-sm">Estado Atual:</p>
            <pre class="bg-neutral-800 p-3 rounded text-xs text-white mt-2 max-h-40 overflow-auto">{{ status }}</pre>
          </div>
          
          <div v-if="selectedFile" class="mb-4">
            <p class="text-neutral-400 text-sm">Arquivo Selecionado:</p>
            <ul class="text-xs text-neutral-300 mt-2 ml-4">
              <li>Nome: {{ selectedFile.name }}</li>
              <li>Tamanho: {{ formatBytes(selectedFile.size) }}</li>
              <li>Tipo: {{ selectedFile.type }}</li>
              <li>Extensão: {{ getExtension(selectedFile.name) }}</li>
            </ul>
          </div>

          <div v-if="responseData" class="mb-4">
            <p class="text-neutral-400 text-sm">Resposta do Servidor:</p>
            <pre class="bg-neutral-800 p-3 rounded text-xs text-white mt-2 max-h-40 overflow-auto">{{ JSON.stringify(responseData, null, 2) }}</pre>
          </div>
        </div>

        <!-- Form -->
        <form class="bg-neutral-900 border border-neutral-800 rounded-lg p-6">
          <div class="space-y-4">
            <!-- Debug Test -->
            <div>
              <label class="block mb-3">
                <span class="text-sm font-medium text-neutral-300">Teste Manual - Selecione um PDF</span>
              </label>
              
              <input
                ref="fileInput"
                type="file"
                @change="onFileSelected"
                accept="application/pdf,.pdf"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-400 text-sm"
              />
              
              <div class="mt-4 text-xs text-neutral-500">
                <p>No console (F12), você verá logs ainda durante a seleção</p>
              </div>
            </div>

            <!-- Manual Test Button -->
            <div>
              <button
                type="button"
                @click="testUpload"
                :disabled="!selectedFile || loading"
                class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ loading ? 'Enviando...' : 'Enviar PDF' }}
              </button>
            </div>

            <!-- Debug Test Buttons -->
            <div class="mt-4 pt-4 border-t border-neutral-700 space-y-2">
              <p class="text-xs text-neutral-500 mb-2">Testes de Debug:</p>
              <button type="button" @click="testConsoleLog" class="block w-full px-3 py-1 bg-neutral-800 hover:bg-neutral-700 text-xs text-neutral-300 rounded">
                1. Testar console.log
              </button>
              <button type="button" @click="testFileInput" class="block w-full px-3 py-1 bg-neutral-800 hover:bg-neutral-700 text-xs text-neutral-300 rounded">
                2. Testar evento de arquivo
              </button>
              <button type="button" @click="testFormData" class="block w-full px-3 py-1 bg-neutral-800 hover:bg-neutral-700 text-xs text-neutral-300 rounded">
                3. Testar FormData
              </button>
            </div>
          </div>
        </form>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'
import AppLayout from '@/Layouts/AppLayout.vue'
import CompanyLayout from '@/Components/CompanyLayout.vue'
import axios from 'axios'

const toast = useToast()
const page = usePage()

const props = defineProps({
  company: {
    type: Object,
    required: true,
  },
})

const fileInput = ref(null)
const selectedFile = ref(null)
const loading = ref(false)
const status = ref('Preparado para teste')
const responseData = ref(null)

const log = (message, data = null) => {
  const timestamp = new Date().toLocaleTimeString()
  const message_with_time = `[${timestamp}] ${message}`
  
  console.log(message_with_time, data || '')
  status.value += `\n${message_with_time}`
  
  if (data) {
    console.log(data)
    status.value += `\n${JSON.stringify(data, null, 2)}`
  }
}

const logEvent = (eventName) => {
  log(`EVENT: ${eventName}`)
}

const getExtension = (filename) => {
  return filename.split('.').pop().toLowerCase()
}

const formatBytes = (bytes) => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
}

const onFileSelected = (event) => {
  log('onFileSelected chamado')
  log('event.target.files:', event.target.files)
  
  const file = event.target.files?.[0]
  
  if (!file) {
    log('❌ Nenhum arquivo foi selecionado')
    selectedFile.value = null
    return
  }
  
  log('✅ Arquivo selecionado:')
  log('Detalhes do arquivo:', {
    name: file.name,
    size: file.size,
    type: file.type,
    extension: getExtension(file.name),
  })
  
  selectedFile.value = file
}

const testConsoleLog = () => {
  log('TEST 1: Console.log está funcionando')
  console.log('Este é um teste do console')
}

const testFileInput = () => {
  log('TEST 2: Testando input de arquivo')
  
  if (!fileInput.value) {
    log('❌ fileInput.value está null!')
    return
  }
  
  log('✅ fileInput.value existe:', fileInput.value)
  log('Files array:', fileInput.value.files)
  
  if (fileInput.value.files.length > 0) {
    log('✅ Hay archivos en el input:')
    Array.from(fileInput.value.files).forEach((file, index) => {
      log(`Archivo ${index}:`, {
        name: file.name,
        size: file.size,
        type: file.type,
      })
    })
  } else {
    log('❌ No hay archivos en el input')
  }
}

const testFormData = () => {
  log('TEST 3: Testando FormData')
  
  if (!selectedFile.value) {
    log('❌ Nenhum arquivo selecionado!')
    return
  }
  
  const formData = new FormData()
  formData.append('identidade_logo', selectedFile.value)
  
  log('✅ FormData criado')
  log('Conteúdo do FormData:')
  
  for (let [key, value] of formData.entries()) {
    log(`  ${key}:`, {
      type: value.constructor.name,
      name: value.name || 'N/A',
      size: value.size || 'N/A',
    })
  }
}

const testUpload = async () => {
  if (!selectedFile.value) {
    log('❌ Nenhum arquivo selecionado')
    toast.error('Selecione um arquivo primeiro')
    return
  }

  log('=== INICIANDO UPLOAD ===')
  loading.value = true

  try {
    const formData = new FormData()
    formData.append('identidade_logo', selectedFile.value)

    log('FormData preparado com arquivo:', {
      name: selectedFile.value.name,
      size: selectedFile.value.size,
      type: selectedFile.value.type,
    })

    const url = `/admin/companies/${props.company.id}/logos`
    log(`Enviando POST para: ${url}`)

    const config = {
      headers: {
        'Content-Type': 'multipart/form-data',
        'X-CSRF-TOKEN': page.props.csrf_token,
      },
    }

    log('Headers da requisição:', config.headers)

    const response = await axios.post(url, formData, config)

    log('✅ Resposta recebida com status:', response.status)
    log('Dados da resposta:')
    responseData.value = response.data
    
    if (response.data.success) {
      log('✅ SUCCESS! Upload completado')
      toast.success('Upload realizado com sucesso!')
    }
  } catch (error) {
    log('❌ ERRO NA REQUISIÇÃO')
    log('Error name:', error.name)
    log('Error message:', error.message)
    
    if (error.response) {
      log('Response status:', error.response.status)
      log('Response data:', error.response.data)
      responseData.value = error.response.data
      toast.error(`Erro ${error.response.status}: ${error.response.data.error || 'Erro desconhecido'}`)
    } else {
      log('Erro sem response:', error)
      toast.error('Erro ao enviar arquivo')
    }
  } finally {
    loading.value = false
    log('=== FIM DO UPLOAD ===')
  }
}
</script>
