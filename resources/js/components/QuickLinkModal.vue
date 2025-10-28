<template>
  <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center">
    <!-- Overlay -->
    <div class="absolute inset-0 bg-black bg-opacity-50" @click="close"></div>

    <!-- Modal -->
    <div class="relative bg-neutral-900 rounded-lg shadow-xl max-w-lg w-full mx-4" v-click-outside="close">
      <div class="p-6">
        <h2 class="text-xl font-bold text-neutral-100 mb-4">Vincular Usuário à Empresa</h2>

        <form @submit.prevent="submit" class="space-y-4">
          <!-- Usuário -->
          <div>
            <label class="block text-sm text-neutral-300">Usuário</label>
            <div class="relative">
              <input 
                type="text" 
                v-model="userSearch" 
                @input="searchUsers"
                @focus="showUserDropdown = true"
                placeholder="Buscar usuário por nome ou email"
                class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100"
              />
              <!-- Dropdown de usuários -->
              <div v-if="showUserDropdown && filteredUsers.length" 
                   class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow-lg max-h-48 overflow-y-auto">
                <div v-for="user in filteredUsers" 
                     :key="user.id" 
                     @click="selectUser(user)"
                     class="px-4 py-2 hover:bg-neutral-700 cursor-pointer">
                  {{ user.name }} ({{ user.email }})
                </div>
              </div>
            </div>
            <div v-if="errors.user_id" class="text-sm text-red-500 mt-1">{{ errors.user_id }}</div>
          </div>

          <!-- Empresa -->
          <div>
            <label class="block text-sm text-neutral-300">Empresa</label>
            <div class="relative">
              <input 
                type="text" 
                v-model="companySearch" 
                @input="searchCompanies"
                @focus="showCompanyDropdown = true"
                placeholder="Buscar empresa"
                class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100"
              />
              <!-- Dropdown de empresas -->
              <div v-if="showCompanyDropdown && filteredCompanies.length" 
                   class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow-lg max-h-48 overflow-y-auto">
                <div v-for="company in filteredCompanies" 
                     :key="company.id" 
                     @click="selectCompany(company)"
                     class="px-4 py-2 hover:bg-neutral-700 cursor-pointer">
                  {{ company.name }}
                </div>
              </div>
            </div>
            <div v-if="errors.company_id" class="text-sm text-red-500 mt-1">{{ errors.company_id }}</div>
          </div>

          <!-- Papel -->
          <div>
            <label class="block text-sm text-neutral-300">Papel</label>
            <select 
              v-model="form.role" 
              class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100"
            >
              <option value="">Selecione um papel</option>
              <option value="owner">Proprietário</option>
              <option value="member">Colaborador</option>
            </select>
            <div v-if="errors.role" class="text-sm text-red-500 mt-1">{{ errors.role }}</div>
          </div>

          <div class="flex justify-end gap-2 pt-4">
            <button 
              type="button" 
              @click="close" 
              class="px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600"
            >
              Cancelar
            </button>
            <button 
              type="submit" 
              class="px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700"
              :disabled="isLoading"
            >
              {{ isLoading ? 'Vinculando...' : 'Vincular' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, watch, onMounted, onBeforeUnmount } from 'vue'
import { useToast } from 'vue-toastification'

const props = defineProps<{
  open: boolean
}>()

const emit = defineEmits(['close', 'success'])

const toast = useToast()

const userSearch = ref('')
const companySearch = ref('')
const showUserDropdown = ref(false)
const showCompanyDropdown = ref(false)
const filteredUsers = ref<any[]>([])
const filteredCompanies = ref<any[]>([])
const isLoading = ref(false)
const searchTimeout = ref<ReturnType<typeof setTimeout> | null>(null)

const form = reactive({
  user_id: '',
  company_id: '',
  role: ''
})

const errors = reactive({
  user_id: '',
  company_id: '',
  role: ''
})

function close() {
  emit('close')
  resetForm()
}

function resetForm() {
  form.user_id = ''
  form.company_id = ''
  form.role = ''
  userSearch.value = ''
  companySearch.value = ''
  filteredUsers.value = []
  filteredCompanies.value = []
  Object.keys(errors).forEach(key => errors[key as keyof typeof errors] = '')
}

async function searchUsers() {
  if (!userSearch.value) {
    filteredUsers.value = []
    return
  }

  if (searchTimeout.value) {
    clearTimeout(searchTimeout.value)
  }

  searchTimeout.value = setTimeout(async () => {
    try {
      console.log('Iniciando busca de usuários...')
      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      console.log('Token CSRF:', token)
      const url = `/admin/company-users/search-users?q=${encodeURIComponent(userSearch.value)}`
      console.log('URL da busca:', url)
      
      const response = await fetch(url, {
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token
        }
      })
      console.log('Status da resposta:', response.status)
      if (!response.ok) throw new Error('Erro na busca')
      const data = await response.json()
      console.log('Dados recebidos:', data)
      filteredUsers.value = data
    } catch (e) {
      console.error('Error searching users:', e)
      filteredUsers.value = []
    }
  }, 300) // debounce de 300ms
}

async function searchCompanies() {
  if (!companySearch.value) {
    filteredCompanies.value = []
    return
  }

  if (searchTimeout.value) {
    clearTimeout(searchTimeout.value)
  }

  searchTimeout.value = setTimeout(async () => {
    try {
      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      const response = await fetch(`/admin/company-users/search-companies?q=${encodeURIComponent(companySearch.value)}`, {
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token
        }
      })
      if (!response.ok) throw new Error('Erro na busca')
      const data = await response.json()
      filteredCompanies.value = data
    } catch (e) {
      console.error('Error searching companies:', e)
      filteredCompanies.value = []
    }
  }, 300) // debounce de 300ms
}

function selectUser(user: any) {
  form.user_id = user.id
  userSearch.value = `${user.name} (${user.email})`
  showUserDropdown.value = false
  errors.user_id = ''
}

function selectCompany(company: any) {
  form.company_id = company.id
  companySearch.value = company.name
  showCompanyDropdown.value = false
  errors.company_id = ''
}

async function submit() {
  if (isLoading.value) return

  // Reset errors
  Object.keys(errors).forEach(key => errors[key as keyof typeof errors] = '')

  // Validate
  if (!form.user_id) {
    errors.user_id = 'Selecione um usuário'
    return
  }
  if (!form.company_id) {
    errors.company_id = 'Selecione uma empresa'
    return
  }
  if (!form.role) {
    errors.role = 'Selecione um papel'
    return
  }

  isLoading.value = true

  try {
    const response = await fetch('/admin/company-users/quick-link', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify(form)
    })

    const data = await response.json()

    if (!response.ok) {
      if (data.errors) {
        Object.keys(data.errors).forEach(key => {
          if (key in errors) {
            errors[key as keyof typeof errors] = data.errors[key][0]
          }
        })
        return
      }
      throw new Error(data.message || 'Erro ao vincular usuário')
    }

    emit('success')
    close()
  } catch (e: any) {
    console.error('Error linking user:', e)
    toast.error(e.message || 'Erro ao vincular usuário')
  } finally {
    isLoading.value = false
  }
}

// Fecha os dropdowns quando clicar fora
watch(() => props.open, (newValue) => {
  if (!newValue) {
    showUserDropdown.value = false
    showCompanyDropdown.value = false
  }
})

// Event listener para fechar dropdowns quando clicar fora
onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
})

function handleClickOutside(e: Event) {
  const target = e.target as HTMLElement
  if (!target.closest('.relative')) {
    showUserDropdown.value = false
    showCompanyDropdown.value = false
  }
}
</script>