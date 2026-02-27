<template>
  <AppLayout>
    <Head title="Solicitar Logotipo" />

    <section class="p-4 md:p-6">
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Solicitar Logotipo</h1>
        <p class="text-neutral-400 text-sm mt-1">Preencha pelo menos 2 campos do formulário de briefing</p>
      </div>

      <!-- Alerta de erro geral -->
      <div v-if="form.errors && Object.keys(form.errors).length > 0" class="mb-4 p-4 bg-red-900 border border-red-700 rounded text-red-100">
        <p class="font-semibold mb-2">Erro ao criar solicitação:</p>
        <ul class="list-disc list-inside">
          <li v-for="(message, field) in form.errors" :key="field" class="text-sm">
            {{ Array.isArray(message) ? message[0] : message }}
          </li>
        </ul>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <!-- Seção Básica -->
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
          <h2 class="text-lg font-semibold text-neutral-100 mb-4">Informações Básicas</h2>

          <div class="space-y-4">
            <!-- Estabelecimento -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Estabelecimento <span class="text-red-500">*</span>
              </label>
              <select v-model="form.company_id" 
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                :class="{ 'border-red-500': form.errors.company_id }"
              >
                <option value="">Selecione um estabelecimento</option>
                <option v-for="company in companies" :key="company.id" :value="company.id">
                  {{ company.name }}
                </option>
              </select>
              <p v-if="form.errors.company_id" class="text-red-400 text-sm mt-1">{{ form.errors.company_id }}</p>
            </div>

            <!-- Prioridade -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Prioridade <span class="text-red-500">*</span>
              </label>
              <select v-model="form.priority"
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                :class="{ 'border-red-500': form.errors.priority }"
              >
                <option value="">Selecione a prioridade</option>
                <option value="low">Baixa</option>
                <option value="medium">Média</option>
                <option value="high">Alta</option>
                <option value="urgent">Urgente</option>
              </select>
              <p v-if="form.errors.priority" class="text-red-400 text-sm mt-1">{{ form.errors.priority }}</p>
            </div>

            <!-- Status do Serviço -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Status do Serviço <span class="text-red-500">*</span>
              </label>
              <select v-model="form.service_status"
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                :class="{ 'border-red-500': form.errors.service_status }"
              >
                <option value="pending">Pendente</option>
                <option value="waiting_payment">Aguardando Pagamento</option>
              </select>
              <p v-if="form.errors.service_status" class="text-red-400 text-sm mt-1">{{ form.errors.service_status }}</p>
            </div>

            <!-- Tipo de Serviço -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Tipo de Serviço <span class="text-red-500">*</span>
              </label>
              <select v-model="form.type"
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                :class="{ 'border-red-500': form.errors.type }"
              >
                <option value="">Selecione o tipo</option>
                <option value="development">Desenvolver</option>
                <option value="vectorization">Vetorizar</option>
              </select>
              <p v-if="form.errors.type" class="text-red-400 text-sm mt-1">{{ form.errors.type }}</p>
            </div>
          </div>
        </div>

        <!-- Seção Briefing - Apenas para tipo Desenvolvimento -->
        <div v-if="form.type === 'development'" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
          <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing do Logo</h2>
          <p class="text-neutral-400 text-sm mb-4">Preencha pelo menos 2 campos (todos são opcionais, mas mínimo 2 obrigatório)</p>

          <!-- Campo: Elementos do Logo -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quais são os elementos que deverão compor o Logo?
            </label>
            <textarea v-model="form.logo_elements"
              placeholder="Descreva os elementos desejados para o logo..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Produtos e Serviços -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Como você descreveria seus produtos e serviços?
            </label>
            <textarea v-model="form.products_description"
              placeholder="Descreva seus produtos e serviços..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Metas a Longo Prazo -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quais as metas a longo prazo de sua companhia?
            </label>
            <textarea v-model="form.long_term_goals"
              placeholder="Descreva as metas..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Motivo do Logo -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Por quais motivos você busca ter um Logotipo?
            </label>
            <textarea v-model="form.logo_reason"
              placeholder="Explique o motivo..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Sensações e Mensagens -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quais as sensações e mensagens que deverão ser passadas através desse novo logotipo?
            </label>
            <textarea v-model="form.desired_feelings"
              placeholder="Descreva as sensações desejadas..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Principais Concorrentes -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quem são seus principais concorrentes?
            </label>
            <textarea v-model="form.main_competitors"
              placeholder="Liste seus concorrentes..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Diferenciais dos Concorrentes -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quais os diferenciais de seus concorrentes?
            </label>
            <textarea v-model="form.competitors_differentials"
              placeholder="Descreva os diferenciais..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Perfil do Público-Alvo -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Qual o perfil de seu público-alvo?
            </label>
            <textarea v-model="form.target_audience"
              placeholder="Descreva o perfil..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Estilo Preferido -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Tem em mente algum estilo ou algo que queira que esteja presente no Logo?
            </label>
            <textarea v-model="form.preferred_style"
              placeholder="Descreva o estilo preferido..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Preferência de Cores -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Possui alguma preferência de cor?
            </label>
            <textarea v-model="form.preferred_colors"
              placeholder="Liste as cores preferidas..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="2"
            ></textarea>
          </div>

          <!-- Campo: Cores a Evitar -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Existe alguma cor que não gostaria que estivesse presente no Logo?
            </label>
            <textarea v-model="form.colors_to_avoid"
              placeholder="Liste as cores a evitar..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="2"
            ></textarea>
          </div>

          <!-- Campo: Logos Inspiradores -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Cite pelo menos 5 exemplos de Logotipos de outras empresas que mais lhe agradam
            </label>
            <textarea v-model="form.inspiring_logos"
              placeholder="Liste exemplos de logos que inspira..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: O que Chamou Atenção -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Cite o que mais chamou a atenção em cada uma delas
            </label>
            <textarea v-model="form.inspiring_logos_observations"
              placeholder="Descreva o que chamou atenção em cada logo..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Tipografia -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Como deseja que apareça a sua tipografia?
            </label>
            <textarea v-model="form.typography_style"
              placeholder="Descreva a tipografia desejada..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="2"
            ></textarea>
          </div>

          <!-- Campo: Arquivo de Referência -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              {{ form.type === 'vectorization' ? 'Imagem da logo para ser vetorizada' : 'Arquivos de referência (.jpg, .png, .webp, .jpeg, .jpe, .pdf, .cdr, .ai)' }}
              <span class="text-neutral-400 text-xs ml-2">{{ form.type === 'vectorization' ? 'Máximo 1 arquivo, 500MB' : 'Máximo 10 arquivos, 500MB cada' }}</span>
            </label>
            <div class="relative">
              <input 
                type="file"
                multiple
                accept=".jpg,.png,.webp,.jpeg,.jpe,.pdf,.cdr,.ai,image/jpeg,image/png,image/webp,application/pdf"
                @change="handleFileSelection"
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 cursor-pointer file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-700"
              />
            </div>

            <!-- Mensagens de validação -->
            <div v-if="fileValidationErrors.length > 0" class="mt-2 p-2 bg-red-900 border border-red-700 rounded text-red-100 text-sm">
              <ul class="list-disc list-inside">
                <li v-for="(error, idx) in fileValidationErrors" :key="idx">{{ error }}</li>
              </ul>
            </div>

            <!-- Lista de arquivos selecionados -->
            <div v-if="selectedFiles.length > 0" class="mt-3 space-y-2">
              <p class="text-neutral-300 text-sm font-medium">Arquivos selecionados ({{ selectedFiles.length }}/10):</p>
              <ul class="space-y-1">
                <li v-for="(file, idx) in selectedFiles" :key="idx" class="flex items-center justify-between text-sm text-neutral-300 bg-neutral-700 p-2 rounded">
                  <div class="flex items-center flex-1 min-w-0">
                    <div class="flex-1 min-w-0">
                      <p class="truncate">{{ file.name }}</p>
                      <p class="text-xs text-neutral-400">{{ formatFileSize(file.size) }}</p>
                    </div>
                  </div>
                  <button 
                    type="button"
                    @click="removeFile(idx)"
                    class="ml-2 p-1 text-neutral-400 hover:text-red-400 transition-colors"
                    title="Remover arquivo"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                  </button>
                </li>
              </ul>
            </div>
          </div>

          <!-- Erro de validação de campos preenchidos -->
          <p v-if="form.errors.briefing" class="text-red-400 text-sm mt-2">{{ form.errors.briefing }}</p>
        </div>

        <!-- Seção Referência - Apenas para tipo Vetorização -->
        <div v-if="form.type === 'vectorization'" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
          <h2 class="text-lg font-semibold text-neutral-100 mb-4">Imagem para Vetorização</h2>

          <!-- Campo: Arquivo de Referência para Vetorização -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Imagem da logo para ser vetorizada
              <span class="text-neutral-400 text-xs ml-2">Máximo 1 arquivo, 500MB</span>
            </label>
            <div class="relative">
              <input 
                type="file"
                accept=".jpg,.png,.webp,.jpeg,.jpe,.pdf,.cdr,.ai,image/jpeg,image/png,image/webp,application/pdf"
                @change="handleVectorizationFileSelection"
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 cursor-pointer file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-700"
              />
            </div>

            <!-- Mensagens de validação -->
            <div v-if="fileValidationErrors.length > 0" class="mt-2 p-2 bg-red-900 border border-red-700 rounded text-red-100 text-sm">
              <ul class="list-disc list-inside">
                <li v-for="(error, idx) in fileValidationErrors" :key="idx">{{ error }}</li>
              </ul>
            </div>

            <!-- Arquivo selecionado -->
            <div v-if="selectedFiles.length > 0" class="mt-3">
              <p class="text-neutral-300 text-sm font-medium mb-2">Arquivo selecionado:</p>
              <div v-for="(file, idx) in selectedFiles" :key="idx" class="flex items-center justify-between text-sm text-neutral-300 bg-neutral-700 p-2 rounded">
                <div class="flex items-center flex-1 min-w-0">
                  <div class="flex-1 min-w-0">
                    <p class="truncate">{{ file.name }}</p>
                    <p class="text-xs text-neutral-400">{{ formatFileSize(file.size) }}</p>
                  </div>
                </div>
                <button 
                  type="button"
                  @click="removeFile(idx)"
                  class="ml-2 p-1 text-neutral-400 hover:text-red-400 transition-colors"
                  title="Remover arquivo"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Botões de Ação -->
        <div class="flex gap-3">
          <button type="submit" :disabled="submitting"
            class="px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-800 disabled:cursor-not-allowed text-white rounded font-medium"
          >
            {{ submitting ? 'Solicitando...' : 'Solicitar' }}
          </button>
          <Link href="/admin/logos"
            class="px-6 py-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-100 rounded font-medium inline-block"
          >
            Cancelar
          </Link>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import axios from 'axios'
import * as logosRoutes from '@/routes/admin/admin/logos'

const props = defineProps<{
  companies: any[]
  priorities: Record<string, string>
  types: Record<string, string>
}>()

const submitting = ref(false)
const selectedFiles = reactive<File[]>([])
const fileValidationErrors = reactive<string[]>([])

const MAX_FILE_SIZE = 500 * 1024 * 1024 // 500MB em bytes
const MAX_FILES = 10
const ALLOWED_EXTENSIONS = ['jpg', 'png', 'webp', 'jpeg', 'jpe', 'pdf', 'cdr', 'ai']

const form = useForm({
  company_id: '',
  priority: 'low',
  service_status: 'pending',
  type: '',
  logo_elements: '',
  products_description: '',
  long_term_goals: '',
  logo_reason: '',
  desired_feelings: '',
  main_competitors: '',
  competitors_differentials: '',
  target_audience: '',
  preferred_style: '',
  preferred_colors: '',
  colors_to_avoid: '',
  inspiring_logos: '',
  inspiring_logos_observations: '',
  typography_style: '',
})

const formatFileSize = (bytes: number): string => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
}

const getFileExtension = (filename: string): string => {
  return filename.split('.').pop()?.toLowerCase() || ''
}

const handleFileSelection = (event: Event) => {
  const target = event.target as HTMLInputElement
  const files = Array.from(target.files || [])
  
  fileValidationErrors.length = 0

  // Validar quantidade total de arquivos
  if (selectedFiles.length + files.length > MAX_FILES) {
    fileValidationErrors.push(`Máximo de ${MAX_FILES} arquivos permitidos. Você selecionou ${selectedFiles.length + files.length}.`)
    return
  }

  // Validar cada arquivo
  const newFiles: File[] = []
  for (const file of files) {
    const ext = getFileExtension(file.name)

    // Verificar extensão
    if (!ALLOWED_EXTENSIONS.includes(ext)) {
      fileValidationErrors.push(`${file.name}: formato não permitido. Use: ${ALLOWED_EXTENSIONS.join(', ')}`)
      continue
    }

    // Verificar tamanho
    if (file.size > MAX_FILE_SIZE) {
      fileValidationErrors.push(`${file.name}: arquivo excede 500MB (${formatFileSize(file.size)})`)
      continue
    }

    newFiles.push(file)
  }

  // Adicionar arquivos válidos
  if (newFiles.length > 0) {
    selectedFiles.push(...newFiles)
  }

  // Limpar o input para permitir selecionar o mesmo arquivo novamente
  target.value = ''
}

const removeFile = (index: number) => {
  selectedFiles.splice(index, 1)
}

const handleVectorizationFileSelection = (event: Event) => {
  const target = event.target as HTMLInputElement
  const files = Array.from(target.files || [])
  
  fileValidationErrors.length = 0

  // Para vetorização, apenas 1 arquivo
  if (files.length === 0) {
    return
  }

  if (files.length > 1) {
    fileValidationErrors.push('Para vetorização, selecione apenas 1 arquivo.')
    target.value = ''
    return
  }

  const file = files[0]
  const ext = getFileExtension(file.name)

  // Verificar extensão
  if (!ALLOWED_EXTENSIONS.includes(ext)) {
    fileValidationErrors.push(`${file.name}: formato não permitido. Use: ${ALLOWED_EXTENSIONS.join(', ')}`)
    target.value = ''
    return
  }

  // Verificar tamanho
  if (file.size > MAX_FILE_SIZE) {
    fileValidationErrors.push(`${file.name}: arquivo excede 500MB (${formatFileSize(file.size)})`)
    target.value = ''
    return
  }

  // Limpar lista anterior e adicionar novo arquivo
  selectedFiles.length = 0
  selectedFiles.push(file)

  // Limpar o input
  target.value = ''
}

const submit = () => {
  // Validar campos obrigatórios
  if (!form.company_id) {
    alert('Por favor, selecione um estabelecimento.')
    return
  }

  if (!form.priority) {
    alert('Por favor, selecione uma prioridade.')
    return
  }

  if (!form.type) {
    alert('Por favor, selecione um tipo de serviço.')
    return
  }

  // Se for desenvolvimento, validar briefing
  if (form.type === 'development') {
    // Contar campos de briefing preenchidos
    const briefingFields = [
      form.logo_elements,
      form.products_description,
      form.long_term_goals,
      form.logo_reason,
      form.desired_feelings,
      form.main_competitors,
      form.competitors_differentials,
      form.target_audience,
      form.preferred_style,
      form.preferred_colors,
      form.colors_to_avoid,
      form.inspiring_logos,
      form.inspiring_logos_observations,
      form.typography_style,
    ]

    const filledFields = briefingFields.filter(field => field && field.trim().length > 0).length

    if (filledFields < 2) {
      alert('Por favor, preencha pelo menos 2 campos do briefing.')
      return
    }
  }

  // Se for vetorização, validar que tem arquivo
  if (form.type === 'vectorization') {
    if (selectedFiles.length === 0) {
      alert('Por favor, selecione a imagem para vetorização.')
      return
    }
  }

  submitting.value = true
  
  // Criar FormData para enviar arquivos
  const formData = new FormData()

  // Adicionar campos de texto
  formData.append('company_id', form.company_id)
  formData.append('priority', form.priority)
  formData.append('service_status', form.service_status)
  formData.append('type', form.type)
  formData.append('logo_elements', form.logo_elements)
  formData.append('products_description', form.products_description)
  formData.append('long_term_goals', form.long_term_goals)
  formData.append('logo_reason', form.logo_reason)
  formData.append('desired_feelings', form.desired_feelings)
  formData.append('main_competitors', form.main_competitors)
  formData.append('competitors_differentials', form.competitors_differentials)
  formData.append('target_audience', form.target_audience)
  formData.append('preferred_style', form.preferred_style)
  formData.append('preferred_colors', form.preferred_colors)
  formData.append('colors_to_avoid', form.colors_to_avoid)
  formData.append('inspiring_logos', form.inspiring_logos)
  formData.append('inspiring_logos_observations', form.inspiring_logos_observations)
  formData.append('typography_style', form.typography_style)

  // Adicionar arquivos
  selectedFiles.forEach((file) => {
    formData.append('reference_files[]', file)
  })

  // Obter token CSRF
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  const url = logosRoutes.store.url()
  
  console.log('🚀 Iniciando submissão do formulário')
  console.log('URL:', url)
  console.log('Token CSRF:', token ? 'OK' : 'FALTANDO!')
  console.log('Campos:', {
    company_id: form.company_id,
    priority: form.priority,
    type: form.type,
    files: selectedFiles.length
  })
  
  // Usar axios para enviar FormData diretamente
  axios.post(url, formData, {
    headers: {
      'X-CSRF-TOKEN': token,
      // NÃO incluir Content-Type - deixar o navegador calcular com boundary
    },
    timeout: 600000, // 10 minutos
    onUploadProgress: (progressEvent) => {
      if (progressEvent.total) {
        const percent = Math.round((progressEvent.loaded / progressEvent.total) * 100)
        console.log('📤 Upload progress:', percent + '%')
      }
    }
  })
  .then((response) => {
    submitting.value = false
    
    console.log('✅ Sucesso! Resposta:', response.data)
    
    // Check if response is successful
    if (response.data?.success === true) {
      // Success - redirect
      const redirectUrl = logosRoutes.index.url() + '?success=' + encodeURIComponent('Solicitação de logo criada com sucesso!')
      window.location.href = redirectUrl
    } else {
      // Handle unexpected response structure
      console.error('❌ Resposta inesperada:', response.data)
      alert('Erro inesperado. Verifique o console para detalhes.')
    }
  })
  .catch((error) => {
    submitting.value = false
    
    console.error('❌ Erro completo:', error)
    console.error('Status:', error.response?.status)
    console.error('Dados da resposta:', error.response?.data)
    console.error('Mensagem:', error.message)
    
    // Tratar erros de validação
    if (error.response?.status === 422) {
      form.errors = error.response.data.errors || {}
      console.error('Validation errors:', form.errors)
      alert('Erro de validação. Verifique o console para detalhes.')
    } else if (error.response?.status === 413) {
      alert('Arquivos muito grandes! O total não pode exceder o limite do servidor.')
    } else if (error.code === 'ECONNABORTED') {
      alert('Tempo limite excedido no envio (10 minutos). Tente com menos ou menores arquivos.')
    } else if (!error.response) {
      alert('Erro de conexão. Verifique se o servidor está online e a URL está correta.')
    } else {
      alert('Erro ao criar solicitação: ' + (error.response?.data?.message || error.message || 'Por favor, tente novamente.'))
    }
  })
}
</script>
