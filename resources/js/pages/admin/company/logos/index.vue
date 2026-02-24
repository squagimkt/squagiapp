<template>
  <AppLayout>
    <Head :title="`Logotipo — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="logos">
      <section class="px-3 sm:px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-5">
          <h1 class="text-base sm:text-lg md:text-xl font-semibold text-white mb-1 pt-1">Logotipo</h1>
        </div>

        <!-- Form -->
        <form @submit.prevent="submitForm" class="bg-neutral-900 border border-neutral-800 rounded-lg p-4 md:p-6">
          <div class="space-y-6">
            <!-- Favicon -->
            <div>
              <label class="block mb-3">
                <span class="text-sm font-medium text-neutral-300">Favicon</span>
                <span class="text-xs text-neutral-500 ml-1">(PNG, JPEG, JPG, WEBP, SVG - 512x512px)</span>
              </label>
              
              <div v-if="currentLogos.favicon" class="mb-4 p-4 bg-neutral-800 rounded border border-neutral-700">
                <div class="flex items-start gap-3">
                  <div class="flex-1 min-w-0">
                    <div v-if="isImage(currentLogos.favicon)">
                      <img 
                        :src="`/storage/${currentLogos.favicon}`" 
                        alt="Favicon"
                        class="max-h-40 max-w-xs object-contain rounded cursor-pointer hover:opacity-80 transition-opacity"
                        @click="openImageInNewTab(currentLogos.favicon)"
                        title="Clique para abrir em nova aba"
                      />
                    </div>
                    <div v-else class="flex items-center gap-2">
                      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6 text-neutral-400">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a4.125 4.125 0 00-4.125-4.125H5.625A4.125 4.125 0 001.5 11.625v2.625M19.5 14.25A4.125 4.125 0 0015.375 18.375H5.625A4.125 4.125 0 001.5 14.25m16.5 0h.375a4.125 4.125 0 014.125 4.125V21a2.25 2.25 0 01-2.25 2.25h-15A2.25 2.25 0 012.25 21v-5.375a4.125 4.125 0 014.125-4.125H7.5" />
                      </svg>
                      <span class="text-sm text-neutral-300 cursor-pointer hover:underline" @click="openImageInNewTab(currentLogos.favicon)">
                        {{ currentLogos.favicon.split('/').pop() }}
                      </span>
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="deleteImage('favicon')"
                    class="p-2 text-neutral-400 hover:text-red-400 transition-colors flex-shrink-0"
                    title="Remover arquivo"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>
              </div>

              <input
                v-if="!currentLogos.favicon"
                type="file"
                @change="handleFileChange('favicon', $event)"
                accept="image/png,image/jpeg,image/jpg,image/webp,image/svg+xml"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-400 text-sm file:mr-3 file:py-1 file:px-2 file:rounded file:border file:border-neutral-600 file:text-xs file:font-medium file:bg-neutral-700 file:text-neutral-300 hover:file:bg-neutral-600 transition-colors"
              />
            </div>

            <!-- Colorida -->
            <div>
              <label class="block mb-3">
                <span class="text-sm font-medium text-neutral-300">Oficial</span>
                <span class="text-xs text-neutral-500 ml-1">(PNG, JPEG, JPG, WEBP)</span>
              </label>
              
              <div v-if="currentLogos.colored" class="mb-4 p-4 bg-neutral-800 rounded border border-neutral-700">
                <div class="flex items-start gap-3">
                  <div class="flex-1 min-w-0">
                    <img 
                      :src="`/storage/${currentLogos.colored}`" 
                      alt="Logo Colorida"
                      class="max-h-40 max-w-xs object-contain rounded cursor-pointer hover:opacity-80 transition-opacity"
                      @click="openImageInNewTab(currentLogos.colored)"
                      title="Clique para abrir em nova aba"
                    />
                  </div>
                  <button
                    type="button"
                    @click="deleteImage('colored')"
                    class="p-2 text-neutral-400 hover:text-red-400 transition-colors flex-shrink-0"
                    title="Remover imagem"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>
              </div>

              <input
                v-if="!currentLogos.colored"
                type="file"
                @change="handleFileChange('colored', $event)"
                accept="image/png,image/jpeg,image/jpg,image/webp"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-400 text-sm file:mr-3 file:py-1 file:px-2 file:rounded file:border file:border-neutral-600 file:text-xs file:font-medium file:bg-neutral-700 file:text-neutral-300 hover:file:bg-neutral-600 transition-colors"
              />
            </div>

            <!-- Branca -->
            <div>
              <label class="block mb-3">
                <span class="text-sm font-medium text-neutral-300">Branco</span>
                <span class="text-xs text-neutral-500 ml-1">(PNG, JPEG, JPG, WEBP)</span>
              </label>
              
              <div v-if="currentLogos.white" class="mb-4 p-4 bg-neutral-800 rounded border border-neutral-700">
                <div class="flex items-start gap-3">
                  <div class="flex-1 min-w-0">
                    <img 
                      :src="`/storage/${currentLogos.white}`" 
                      alt="Logo Branca"
                      class="max-h-40 max-w-xs object-contain rounded cursor-pointer hover:opacity-80 transition-opacity"
                      @click="openImageInNewTab(currentLogos.white)"
                      title="Clique para abrir em nova aba"
                    />
                  </div>
                  <button
                    type="button"
                    @click="deleteImage('white')"
                    class="p-2 text-neutral-400 hover:text-red-400 transition-colors flex-shrink-0"
                    title="Remover imagem"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>
              </div>

              <input
                v-if="!currentLogos.white"
                type="file"
                @change="handleFileChange('white', $event)"
                accept="image/png,image/jpeg,image/jpg,image/webp"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-400 text-sm file:mr-3 file:py-1 file:px-2 file:rounded file:border file:border-neutral-600 file:text-xs file:font-medium file:bg-neutral-700 file:text-neutral-300 hover:file:bg-neutral-600 transition-colors"
              />
            </div>

            <!-- Preto e Branco -->
            <div>
              <label class="block mb-3">
                <span class="text-sm font-medium text-neutral-300">Preto e Branco</span>
                <span class="text-xs text-neutral-500 ml-1">(PNG, JPEG, JPG, WEBP)</span>
              </label>
              
              <div v-if="currentLogos.black_white" class="mb-4 p-4 bg-neutral-800 rounded border border-neutral-700">
                <div class="flex items-start gap-3">
                  <div class="flex-1 min-w-0">
                    <img 
                      :src="`/storage/${currentLogos.black_white}`" 
                      alt="Logo Preto e Branco"
                      class="max-h-40 max-w-xs object-contain rounded cursor-pointer hover:opacity-80 transition-opacity"
                      @click="openImageInNewTab(currentLogos.black_white)"
                      title="Clique para abrir em nova aba"
                    />
                  </div>
                  <button
                    type="button"
                    @click="deleteImage('black_white')"
                    class="p-2 text-neutral-400 hover:text-red-400 transition-colors flex-shrink-0"
                    title="Remover imagem"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>
              </div>

              <input
                v-if="!currentLogos.black_white"
                type="file"
                @change="handleFileChange('black_white', $event)"
                accept="image/png,image/jpeg,image/jpg,image/webp"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-400 text-sm file:mr-3 file:py-1 file:px-2 file:rounded file:border file:border-neutral-600 file:text-xs file:font-medium file:bg-neutral-700 file:text-neutral-300 hover:file:bg-neutral-600 transition-colors"
              />
            </div>

            <!-- Identidade de Logo -->
            <div>
              <label class="block mb-3">
                <span class="text-sm font-medium text-neutral-300">Identidade</span>
                <span class="text-xs text-neutral-500 ml-1">(PDF, PNG, JPEG, JPG, WEBP)</span>
              </label>
              
              <div v-if="currentLogos.brand_identity" class="mb-4 p-4 bg-neutral-800 rounded border border-neutral-700">
                <div class="flex items-start gap-3">
                  <div class="flex-1 min-w-0">
                    <div v-if="isImage(currentLogos.brand_identity)">
                      <img 
                        :src="`/storage/${currentLogos.brand_identity}`" 
                        alt="Identidade Logo"
                        class="max-h-40 max-w-xs object-contain rounded cursor-pointer hover:opacity-80 transition-opacity"
                        @click="openImageInNewTab(currentLogos.brand_identity)"
                        title="Clique para abrir em nova aba"
                      />
                    </div>
                    <div v-else class="flex items-center gap-3">
                      <span class="text-sm text-blue-400 cursor-pointer hover:underline font-medium" @click="openImageInNewTab(currentLogos.brand_identity)">
                        PDF
                      </span>
                      <span class="text-sm text-blue-400 cursor-pointer hover:underline" @click="openImageInNewTab(currentLogos.brand_identity)">
                        {{ currentLogos.brand_identity.split('/').pop() }}
                      </span>
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="deleteImage('brand_identity')"
                    class="p-2 text-neutral-400 hover:text-red-400 transition-colors flex-shrink-0"
                    title="Remover arquivo"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>
              </div>

              <input
                v-if="!currentLogos.brand_identity"
                type="file"
                @change="handleFileChange('brand_identity', $event)"
                accept="application/pdf,image/png,image/jpeg,image/jpg,image/webp"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-400 text-sm file:mr-3 file:py-1 file:px-2 file:rounded file:border file:border-neutral-600 file:text-xs file:font-medium file:bg-neutral-700 file:text-neutral-300 hover:file:bg-neutral-600 transition-colors"
              />
            </div>

            <!-- Vetorizada -->
            <div>
              <label class="block mb-3">
                <span class="text-sm font-medium text-neutral-300">Vetorizada</span>
                <span class="text-xs text-neutral-500 ml-1">(PDF)</span>
              </label>
              
              <div v-if="currentLogos.vectorized" class="mb-4 p-4 bg-neutral-800 rounded border border-neutral-700">
                <div class="flex items-start gap-3">
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-3">
                      <span class="text-sm text-blue-400 cursor-pointer hover:underline font-medium" @click="openImageInNewTab(currentLogos.vectorized)">
                        PDF
                      </span>
                      <span class="text-sm text-blue-400 cursor-pointer hover:underline" @click="openImageInNewTab(currentLogos.vectorized)">
                        {{ currentLogos.vectorized.split('/').pop() }}
                      </span>
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="deleteImage('vectorized')"
                    class="p-2 text-neutral-400 hover:text-red-400 transition-colors flex-shrink-0"
                    title="Remover arquivo"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>
              </div>

              <input
                v-if="!currentLogos.vectorized"
                type="file"
                @change="handleFileChange('vectorized', $event)"
                accept="application/pdf"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-400 text-sm file:mr-3 file:py-1 file:px-2 file:rounded file:border file:border-neutral-600 file:text-xs file:font-medium file:bg-neutral-700 file:text-neutral-300 hover:file:bg-neutral-600 transition-colors"
              />
            </div>

            <!-- Arquivo Logo -->
            <div>
              <label class="block mb-3">
                <span class="text-sm font-medium text-neutral-300">Arquivo</span>
                <span class="text-xs text-neutral-500 ml-1">(CDR, PSD, AI)</span>
              </label>
              
              <div v-if="currentLogos.logo_file" class="mb-4 p-4 bg-neutral-800 rounded border border-neutral-700">
                <div class="flex items-start gap-3">
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-3">
                      <span class="text-sm text-blue-400 cursor-pointer hover:underline font-medium" @click="openImageInNewTab(currentLogos.logo_file)">
                        {{ currentLogos.logo_file.split('.').pop().toUpperCase() }}
                      </span>
                      <span class="text-sm text-blue-400 cursor-pointer hover:underline" @click="openImageInNewTab(currentLogos.logo_file)">
                        {{ currentLogos.logo_file.split('/').pop() }}
                      </span>
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="deleteImage('logo_file')"
                    class="p-2 text-neutral-400 hover:text-red-400 transition-colors flex-shrink-0"
                    title="Remover arquivo"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>
              </div>

              <input
                v-if="!currentLogos.logo_file"
                type="file"
                @change="handleFileChange('logo_file', $event)"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-400 text-sm file:mr-3 file:py-1 file:px-2 file:rounded file:border file:border-neutral-600 file:text-xs file:font-medium file:bg-neutral-700 file:text-neutral-300 hover:file:bg-neutral-600 transition-colors"
              />
            </div>
          </div>

          <!-- Buttons -->
          <div class="flex gap-3 mt-8 pt-6 border-t border-neutral-800">
            <button
              type="submit"
              :disabled="loading || filesList.length === 0"
              class="px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {{ loading ? 'Salvando...' : 'Salvar' }}
            </button>
          </div>
        </form>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'
import AppLayout from '@/Layouts/AppLayout.vue'
import CompanyLayout from '@/Components/CompanyLayout.vue'
import axios from 'axios'

const toast = useToast()

const props = defineProps({
  company: {
    type: Object,
    required: true,
  },
  logo: {
    type: Object,
    default: () => ({}),
  },
})

const page = usePage()
const loading = ref(false)
const filesList = ref([])

const currentLogos = reactive({
  favicon: props.logo?.favicon || null,
  colored: props.logo?.colored || null,
  white: props.logo?.white || null,
  black_white: props.logo?.black_white || null,
  brand_identity: props.logo?.brand_identity || null,
  vectorized: props.logo?.vectorized || null,
  logo_file: props.logo?.logo_file || null,
})

const handleFileChange = (field, event) => {
  const file = event.target.files[0]
  if (file) {
    // Add to files list for submission
    const index = filesList.value.findIndex(f => f.field === field)
    if (index >= 0) {
      filesList.value[index] = { field, file }
    } else {
      filesList.value.push({ field, file })
    }
  }
}

const isImage = (path) => {
  if (!path) return false
  const imageExtensions = ['png', 'jpg', 'jpeg', 'webp', 'svg']
  const ext = path.split('.').pop().toLowerCase()
  return imageExtensions.includes(ext)
}

const openImageInNewTab = (path) => {
  if (path) {
    window.open(`/storage/${path}`, '_blank')
  }
}

const deleteImage = async (field) => {
  if (!confirm('Tem certeza que deseja remover este arquivo?')) {
    return
  }

  try {
    loading.value = true
    const response = await axios.post(
      `/admin/companies/${props.company.id}/logos/delete`,
      { field },
      {
        headers: {
          'X-CSRF-TOKEN': page.props.csrf_token,
        },
      }
    )

    if (response.data.success) {
      currentLogos[field] = null
      toast.success('Arquivo removido com sucesso!')
    }
  } catch (error) {
    console.error('Erro ao deletar arquivo:', error)
    toast.error('Erro ao deletar arquivo. Tente novamente.')
  } finally {
    loading.value = false
  }
}

const submitForm = async () => {
  // If no files were added, don't submit
  if (filesList.value.length === 0) {
    toast.warning('Selecione pelo menos um arquivo para enviar.')
    return
  }

  try {
    loading.value = true
    const formData = new FormData()
    
    filesList.value.forEach(({ field, file }) => {
      formData.append(field, file)
    })

    const response = await axios.post(
      `/admin/companies/${props.company.id}/logos`,
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data',
          'X-CSRF-TOKEN': page.props.csrf_token,
        },
      }
    )

    if (response.data.success) {
      toast.success('Logotipos salvos com sucesso!')
      // Reload page to show updated logos
      setTimeout(() => {
        window.location.href = `/admin/companies/${props.company.id}/logos`
      }, 1000)
    }
  } catch (error) {
    // Handle validation errors
    if (error.response?.status === 422) {
      const errorData = error.response.data
      
      // Se for um erro único com campo identificado
      if (errorData.error && errorData.field) {
        toast.error(errorData.error, {
          duration: 5000,
          pauseOnHover: true,
        })
      } else if (errorData.errors) {
        // Se for múltiplos erros de validação
        const errorMessages = Object.entries(errorData.errors)
          .map(([field, messages]) => messages.join(', '))
          .join(' | ')
        toast.error(`Erro: ${errorMessages}`, {
          duration: 5000,
          pauseOnHover: true,
        })
      } else if (errorData.error) {
        toast.error(errorData.error, {
          duration: 5000,
          pauseOnHover: true,
        })
      } else {
        toast.error('Erro de validação. Verifique os arquivos.', {
          duration: 5000,
          pauseOnHover: true,
        })
      }
    } else if (error.response?.data?.error) {
      toast.error(`Erro: ${error.response.data.error}`, {
        duration: 5000,
        pauseOnHover: true,
      })
    } else {
      toast.error('Erro ao salvar logotipos. Verifique os arquivos e tente novamente.', {
        duration: 5000,
        pauseOnHover: true,
      })
    }
  } finally {
    loading.value = false
  }
}
</script>
