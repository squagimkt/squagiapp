<template>
  <AppLayout>
    <Head title="Editar Solicitação de Arte" />

    <section class="px-8 md:px-12 pt-6 md:pt-8 pb-4 md:pb-6">
      <h1 class="text-2xl font-bold text-neutral-100 mb-6">Editar Solicitação de Arte</h1>

      <form @submit.prevent="submit" class="bg-neutral-800 rounded-lg p-6 md:p-8">
        <!-- Título -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Título <span class="text-red-500">*</span>
          </label>
          <input 
            v-model="form.title"
            type="text"
            placeholder="Ex: Logo para Instagram"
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
            <option value="feed_story">Feed e Story</option>
            <option value="custom">Customizado</option>
          </select>
          <span v-if="form.errors.type" class="text-red-500 text-sm mt-2">{{ form.errors.type }}</span>
        </div>

        <!-- Dimensões -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Unidade <span class="text-red-500">*</span>
            </label>
            <select 
              v-model="form.unit"
              class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
              required
            >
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
              step="0.01"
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
              step="0.01"
              placeholder="Ex: 1080"
              class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
              required
            />
            <span v-if="form.errors.height" class="text-red-500 text-sm mt-2">{{ form.errors.height }}</span>
          </div>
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

        <!-- Tipo de Descrição -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Tipo de Descrição <span class="text-red-500">*</span>
          </label>
          <select 
            v-model="form.description_type"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          >
            <option value="text">Texto</option>
            <option value="audio">Áudio</option>
          </select>
          <span v-if="form.errors.description_type" class="text-red-500 text-sm mt-2">{{ form.errors.description_type }}</span>
        </div>

        <!-- Descrição -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Descrição
          </label>
          <textarea 
            v-model="form.description"
            placeholder="Descreva os requisitos e detalhes da arte..."
            rows="5"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
          />
          <span v-if="form.errors.description" class="text-red-500 text-sm mt-2">{{ form.errors.description }}</span>
        </div>

        <!-- Status -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-neutral-300 mb-2">
            Status <span class="text-red-500">*</span>
          </label>
          <select 
            v-model="form.status"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          >
            <option value="pending">Pendente</option>
            <option value="waiting_payment">Pendente</option>
            <option value="in_progress">Em Andamento</option>
            <option value="awaiting_review">Aguardando Revisão</option>
            <option value="rejected">Rejeitado</option>
            <option value="completed">Concluído</option>
            <option value="canceled">Cancelado</option>
          </select>
          <span v-if="form.errors.status" class="text-red-500 text-sm mt-2">{{ form.errors.status }}</span>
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
                  <p class="text-neutral-400 text-xs">{{ (file.size / 1024 / 1024).toFixed(2) }} MB</p>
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
            :disabled="form.processing"
            class="px-6 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ form.processing ? 'Salvando...' : 'Salvar' }}
          </button>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  art: any
}>()

const referenceFiles = ref<File[]>([])

const form = useForm({
  title: props.art.title,
  type: props.art.type,
  unit: props.art.unit,
  width: props.art.width,
  height: props.art.height,
  priority: props.art.priority,
  description_type: props.art.description_type,
  description: props.art.description,
  status: props.art.status,
  reference_files: [] as File[],
})

const handleFileUpload = (event: any) => {
  const files = event.target.files
  if (files) {
    // Verificar limite de 10 arquivos
    if (referenceFiles.value.length + files.length > 10) {
      alert('Máximo de 10 imagens permitidas.')
      return
    }

    // Adicionar novos arquivos
    for (let i = 0; i < files.length; i++) {
      const file = files[i]
      
      // Verificar se é imagem
      if (!file.type.startsWith('image/')) {
        alert(`${file.name} não é uma imagem válida.`)
        continue
      }
      
      // Verificar tamanho (50MB por arquivo)
      const maxSize = 50 * 1024 * 1024
      if (file.size > maxSize) {
        alert(`${file.name} excede o tamanho máximo de 50MB.`)
        continue
      }
      
      referenceFiles.value.push(file)
    }
    
    form.reference_files = referenceFiles.value
  }
}

const removeReferenceFile = (index: number) => {
  referenceFiles.value.splice(index, 1)
  form.reference_files = referenceFiles.value
}

const clearAllReferenceFiles = () => {
  referenceFiles.value = []
  form.reference_files = []
}

const getFileName = (path: string) => {
  return path.split('/').pop() || 'Arquivo'
}

const submit = () => {
  form.patch(`/admin/arts/${props.art.service_id}`, {
    onSuccess: () => {
      referenceFiles.value = []
    },
  })
}
</script>
