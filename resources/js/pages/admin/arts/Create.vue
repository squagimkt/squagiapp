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
            v-model="form.service_id"
            class="w-full px-4 py-2 rounded bg-neutral-700 text-neutral-100 border border-neutral-600 focus:outline-none focus:ring-2 focus:ring-blue-600"
            required
          >
            <option value="">Selecione uma empresa...</option>
            <option v-for="service in services" :key="service.id" :value="service.id">
              {{ service.company?.name }} - {{ service.name }}
            </option>
          </select>
          <span v-if="form.errors.service_id" class="text-red-500 text-sm mt-2">{{ form.errors.service_id }}</span>
        </div>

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
            <option value="">Selecione o tipo...</option>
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
            <option value="medium" selected>Média</option>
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
            <option value="text" selected>Texto</option>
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

        <!-- Status -->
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
import { reactive, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  services: any[]
}>()

const fileSelected = ref('')

const form = useForm({
  service_id: '',
  title: '',
  type: '',
  unit: '',
  width: '',
  height: '',
  priority: 'medium',
  description_type: 'text',
  description: '',
  reference_file: null as File | null,
  status: 'pending',
})

const handleFileUpload = (event: any) => {
  const file = event.target.files[0]
  if (file) {
    form.reference_file = file
    fileSelected.value = file.name
  }
}

const submit = () => {
  form.post('/admin/arts', {
    onSuccess: () => {
      fileSelected.value = ''
    },
  })
}
</script>
