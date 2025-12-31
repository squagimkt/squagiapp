<template>
  <AppLayout>
    <Head :title="`Equipe - ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="team">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 mb-3">
          <h1 class="text-lg font-semibold text-white truncate mb-0">Equipe</h1>
          <div class="w-full sm:w-auto flex items-center gap-2">
            <input
              v-model="search"
              @keyup.enter="handleSearchEnter"
              @blur="handleSearchBlur"
              placeholder="Pesquisar"
              class="flex-1 px-3 py-2 rounded border border-neutral-800 bg-neutral-900 text-white"
            />
            <button
              @click="openAdd = true"
              class="px-3 py-2 bg-white text-black rounded border cursor-pointer"
            >
              Adicionar Membro
            </button>
          </div>
        </div>

        <div class="rounded">
          <!-- Desktop / tablet table -->
          <div class="hidden sm:block overflow-hidden rounded-md border border-neutral-700">
            <table class="min-w-full divide-y divide-neutral-700">
              <thead class="bg-neutral-800 text-neutral-200">
                <tr>
                  <th class="px-4 py-3 text-left">Nome</th>
                  <th class="px-4 py-3 text-left">E-mail</th>
                  <th class="px-4 py-3 text-left">WhatsApp</th>
                  <th class="px-4 py-3 text-left">Cargo</th>
                  <th class="px-4 py-3 text-left">Ações</th>
                </tr>
              </thead>
              <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
                <tr v-for="cu in users" :key="cu.id" class="hover:bg-neutral-800">
                  <td class="px-4 py-3 align-top">
                    <a :href="`/admin/users/${cu.user.id}/view`" class="cursor-pointer">
                      {{ cu.user.name }}
                    </a>
                  </td>
                  <td class="px-4 py-3 align-top">{{ cu.user.email }}</td>
                  <td class="px-4 py-3 align-top">{{ formatPhone(cu.user.phone) || '-' }}</td>
                  <td class="px-4 py-3 align-top">{{ getRoleDisplay(cu.role) }}</td>
                  <td class="px-4 py-3 align-top static">
                    <button 
                      @click.stop="toggleActions(cu.id, $event)" 
                      class="three-dots-btn px-2 py-1 rounded text-neutral-200 cursor-pointer" 
                      aria-label="menu"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <circle cx="10" cy="4" r="1.8" />
                        <circle cx="10" cy="10" r="1.8" />
                        <circle cx="10" cy="16" r="1.8" />
                      </svg>
                    </button>
                  </td>
                </tr>
                <tr v-if="!users.length">
                  <td colspan="5" class="px-4 py-4 text-center text-neutral-400">Nenhum membro vinculado.</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Mobile: stacked cards -->
          <div class="sm:hidden space-y-4">
            <div v-for="cu in users" :key="cu.id" class="relative p-4 bg-neutral-900 rounded-lg border border-neutral-800 shadow-sm overflow-hidden">
              <div class="flex justify-between items-start">
                <div class="min-w-0 pr-4">
                  <div class="text-sm text-neutral-300">Nome</div>
                  <div class="text-neutral-100 font-medium truncate">
                    <a :href="`/admin/users/${cu.user.id}/view`" class="cursor-pointer">
                      {{ cu.user.name }}
                    </a>
                  </div>
                  <div class="mt-2 text-sm text-neutral-300">E-mail</div>
                  <div class="text-neutral-100 truncate">{{ cu.user.email }}</div>
                  <div class="mt-2 text-sm text-neutral-300">WhatsApp</div>
                  <div class="text-neutral-100 truncate">{{ formatPhone(cu.user.phone) || '-' }}</div>
                  <div class="mt-2 text-sm text-neutral-300">Cargo</div>
                  <div class="text-neutral-100">{{ getRoleDisplay(cu.role) }}</div>
                </div>
                <div class="ml-3 flex flex-col items-end gap-2">
                  <div class="flex items-center gap-2">
                    <button 
                      @click.stop="toggleActions(cu.id, $event)" 
                      class="three-dots-btn px-2 py-1 rounded text-neutral-200 cursor-pointer" 
                      aria-label="menu"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <circle cx="10" cy="4" r="1.8" />
                        <circle cx="10" cy="10" r="1.8" />
                        <circle cx="10" cy="16" r="1.8" />
                      </svg>
                    </button>
                  </div>
                </div>
              </div>
            </div>
            <div v-if="!users.length" class="text-neutral-400">Nenhum membro vinculado.</div>
          </div>

          <div class="mt-3 text-neutral-400" v-if="meta.total">Mostrando {{ meta.from }}-{{ meta.to }} de {{ meta.total }}</div>
        </div>
      </section>

    </CompanyLayout>
    
    <!-- Dropdown global (renderizado fora da tabela) -->
    <div 
      v-if="activeActions !== null && activeUser" 
      @click.stop 
      v-click-outside="() => { activeActions = null; activeUser = null; }"
      class="fixed z-[100] bg-neutral-800 rounded shadow-xl border border-neutral-700 py-1 min-w-[140px]" 
      :style="dropdownStyle"
    >
      <button @click="editMember(activeUser)" class="w-full px-4 py-2 text-left text-neutral-100 hover:bg-neutral-700 cursor-pointer">Editar</button>
      <button @click="unlink(activeActions)" class="w-full px-4 py-2 text-left text-red-400 hover:bg-neutral-700 cursor-pointer">Desvincular</button>
    </div>
    
    <!-- Modal: Add person -->
    <div v-if="openAdd" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="w-full max-w-lg bg-neutral-900 p-4 rounded" v-click-outside="closeModal">
        <div class="flex items-center justify-between mb-3">
          <div class="text-lg font-bold">{{ editMode ? 'Editar membro' : 'Vincular nova pessoa' }}</div>
          <button
            @click="closeModal"
            aria-label="Fechar"
            class="text-neutral-400 hover:text-white p-1 rounded"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
              <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
            </svg>
          </button>
        </div>

        <!-- Edit Mode -->
        <div v-if="editMode && editingUser" class="p-4 border border-neutral-800 rounded mb-4">
          <div class="text-neutral-100 mb-2">{{ editingUser.user.name }}</div>
          <div class="text-neutral-400 text-sm mb-4">{{ editingUser.user.email }}</div>
          <div class="flex items-center gap-2">
            <select
              v-model="selectedRole[editingUser.user.id]"
              class="p-2 bg-neutral-800 text-neutral-100 rounded"
            >
              <option value="member">Membro</option>
              <option value="owner">Proprietário/Sócio</option>
            </select>
            <button
              @click="handleEdit"
              class="px-3 py-2 bg-green-600 rounded text-white"
            >
              Salvar
            </button>
          </div>
        </div>

        <!-- Add Mode -->
        <div v-else>
          <form @submit.prevent="addMember" class="mb-4">
            <div class="mb-3">
              <label class="block text-neutral-400 mb-1">E-mail do usuário</label>
              <input
                v-model="userEmail"
                type="email"
                required
                placeholder="Digite o e-mail do usuário"
                class="w-full p-2 rounded bg-neutral-800 text-neutral-100"
              />
            </div>
            <div class="mb-3">
              <label class="block text-neutral-400 mb-1">Tipo de membro</label>
              <select
                v-model="userRole"
                required
                class="w-full p-2 bg-neutral-800 text-neutral-100 rounded"
              >
                <option value="">Selecione o tipo</option>
                <option value="member">Membro</option>
                <option value="owner">Proprietário/Sócio</option>
              </select>
            </div>
            <div class="flex justify-end">
              <button
                type="submit"
                :disabled="loading"
                class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded cursor-pointer disabled:opacity-50"
              >
                {{ loading ? 'Adicionando...' : 'Adicionar' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'
import { ref, reactive, onMounted, computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import CompanyLayout from '@/components/CompanyLayout.vue'
import { useToast } from 'vue-toastification'
import formatPhone from '@/lib/phone'

const page = usePage()
const props = page.props as any
const company = props.company || {}
const toast = useToast()

const users = ref<any[]>([])
const meta = reactive({ current_page: 1, last_page: 1, per_page: 10, total: 0, from: 0, to: 0 })
const loading = ref(false)
const serverQuery = (page.props as any).query || {}
const search = ref(serverQuery.search || '')
let searchTimer: ReturnType<typeof setTimeout> | undefined
let lastSearchTime = 0

const openAdd = ref(false)
const userEmail = ref('')
const userRole = ref('')
const activeActions = ref<number | null>(null)
const activeUser = ref<any>(null)
const editMode = ref(false)
const editingUser = ref<any>(null)
const selectedRole = reactive<{[key: string]: string}>({})

// Refs para os botões dos três pontinhos
const dropdownStyle = ref<Record<string, string>>({})

// Calcula posição do dropdown
function calculateDropdownPosition(event: MouseEvent): Record<string, string> {
  const button = event.currentTarget as HTMLElement
  if (!button) {
    console.warn('Botão não encontrado')
    return { top: '0px', left: '0px' }
  }
  
  const rect = button.getBoundingClientRect()
  const dropdownWidth = 140 // largura do dropdown em px
  
  const position = {
    top: `${rect.bottom + 4}px`, // 4px abaixo do botão
    left: `${rect.right - dropdownWidth}px`, // alinhado à direita do botão
  }
  
  console.log('Posição calculada:', position, 'Rect do botão:', rect)
  
  return position
}

// Role display logic
function getRoleDisplay(role: string) {
  if (role === 'member') return 'Membro'
  if (role === 'owner') {
    const ownerCount = users.value.filter(u => u.role === 'owner').length
    return ownerCount > 1 ? 'Sócio' : 'Proprietário'
  }
  return role
}

// Toggle actions dropdown
function toggleActions(id: number, event: MouseEvent) {
  if (activeActions.value === id) {
    activeActions.value = null
    activeUser.value = null
    dropdownStyle.value = {}
  } else {
    activeActions.value = id
    activeUser.value = users.value.find(u => u.id === id)
    dropdownStyle.value = calculateDropdownPosition(event)
  }
}

// Edit member function
function editMember(user: any) {
  editingUser.value = { ...user }
  selectedRole[user.user.id] = user.role
  editMode.value = true
  activeActions.value = null
  openAdd.value = true
}

// Click outside to close dropdowns
function closeDropdowns(event: MouseEvent) {
  const target = event.target as HTMLElement
  if (!target.closest('.actions-dropdown')) {
    activeActions.value = null
  }
}

// Safely parse JSON responses; fallback to text message when response is not JSON
async function parseJsonSafe(res: Response) {
  try {
    return await res.json()
  } catch (e) {
    try {
      const txt = await res.text()
      return { message: txt }
    } catch (_e) {
      return null
    }
  }
}

// Handle edit submission
async function handleEdit() {
  if (!editingUser.value) return
  
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  const res = await fetch(`/admin/companies/${company.id}/users/${editingUser.value.id}`, {
    method: 'PATCH',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': token
    },
    body: JSON.stringify({ role: selectedRole[editingUser.value.user.id] })
  })
  
  if (res.ok) {
    toast.success('Membro atualizado com sucesso')
    openAdd.value = false
    editMode.value = false
    editingUser.value = null
    loadUsers()
  } else {
    const data = await parseJsonSafe(res)
    toast.error(data?.message || 'Erro ao atualizar')
  }
}

// Setup event listener for clicking outside
onMounted(() => {
  document.addEventListener('click', closeDropdowns)
  loadUsers()
})

// Search handlers
function handleSearchEnter() {
  if (searchTimer) window.clearTimeout(searchTimer)
  lastSearchTime = Date.now()
  loadUsers(1)
}

function handleSearchBlur() {
  const timeSinceLastSearch = Date.now() - lastSearchTime
  if (timeSinceLastSearch > 300) {
    if (searchTimer) window.clearTimeout(searchTimer)
    loadUsers(1)
  }
}

async function loadUsers(pageNumber = 1) {
  loading.value = true
  try {
    const q = encodeURIComponent(search.value || '')
    const res = await fetch(`/admin/companies/${company.id}/users/json?q=${q}&page=${pageNumber}&perPage=10`)
    const data = await res.json()
    users.value = data.data || []
    Object.assign(meta, data.meta || {})
  } catch(e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

function closeModal() {
  openAdd.value = false
  editMode.value = false
  editingUser.value = null
  userEmail.value = ''
  userRole.value = ''
  loading.value = false
}

async function unlink(companyUserId: number) {
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  const res = await fetch(`/admin/companies/${company.id}/users/${companyUserId}`, {
    method: 'DELETE',
    headers: {
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': token
    }
  })
  if (res.ok) {
    toast.success('Membro desvinculado com sucesso')
    // close actions dropdown and refresh list
    activeActions.value = null
    loadUsers()
  } else {
    const data = await parseJsonSafe(res)
    toast.error(data?.message || 'Erro ao desvincular membro')
  }
}

// Add member function
async function addMember() {
  if (!userEmail.value || !userRole.value) return
  loading.value = true

  try {
    // First: find the user by email using the admin users search endpoint
    const email = encodeURIComponent(userEmail.value.trim())
    const userSearchRes = await fetch(`/admin/users/search?email=${email}`)
    const userSearchData = await parseJsonSafe(userSearchRes) || {}

    // The users search endpoint may return either singleUser or emailUser
    let userId = null
    if (userSearchData.singleUser) {
      userId = userSearchData.singleUser.id
    } else if (userSearchData.emailUser) {
      userId = userSearchData.emailUser.id
    }

    if (!userId) {
      toast.error('Usuário não encontrado. Verifique o e-mail.')
      return
    }

  // Map frontend role to backend expected role values (store 'member' for collaborators)
  const payloadRole = userRole.value === 'member' ? 'member' : 'owner'

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch('/admin/company-users/quick-link', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token
      },
      body: JSON.stringify({
        user_id: userId,
        company_id: company.id,
        role: payloadRole
      })
    })

    const data = await parseJsonSafe(res)

    if (res.ok) {
      toast.success('Membro adicionado com sucesso')
      closeModal()
      loadUsers()
    } else {
      toast.error(data?.message || 'Erro ao adicionar membro')
    }
  } catch (error) {
    console.error('Erro:', error)
    toast.error('Erro ao processar a requisição')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadUsers()
})
</script>