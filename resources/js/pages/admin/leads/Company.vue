<template>
  <AppLayout>
    <Head :title="`Empresa — ${lead.first_name} ${lead.last_name}`" />

    <LeadLayout :lead="lead" :invoices="invoices" current="company" @delete="deleteLead">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Dados da Empresa</h1>
          <div v-if="lead.converted" class="px-4 py-2 bg-green-900/30 border border-green-500 text-green-400 rounded text-xs sm:text-sm font-medium">
            ✓ Lead convertido
          </div>
        </div>

        <!-- Duplicate Conflicts Alert -->
        <div v-if="Object.keys(duplicateConflicts).length > 0" class="mb-4 p-4 bg-red-950 border border-red-700 rounded">
          <h3 class="text-red-400 font-semibold mb-2">⚠️ Conflito de Dados Duplicados</h3>
          <div v-if="duplicateConflicts.company_email" class="mb-2 text-sm text-red-300">
            <strong>E-mail:</strong> Este e-mail já está registrado em
            <span v-if="duplicateConflicts.company_email.type === 'company'">empresas</span>
            <span v-else>leads</span>
            -
            <a :href="duplicateConflicts.company_email.url" target="_blank" class="text-blue-400 underline">
              {{ duplicateConflicts.company_email.name }}
            </a>
          </div>
          <div v-if="duplicateConflicts.company_phone" class="mb-2 text-sm text-red-300">
            <strong>Telefone:</strong> Este telefone já está registrado em
            <span v-if="duplicateConflicts.company_phone.type === 'company'">empresas</span>
            <span v-else>leads</span>
            -
            <a :href="duplicateConflicts.company_phone.url" target="_blank" class="text-blue-400 underline">
              {{ duplicateConflicts.company_phone.name }}
            </a>
          </div>
          <div v-if="duplicateConflicts.company_document" class="text-sm text-red-300">
            <strong>CPF/CNPJ:</strong> Este documento já está registrado em
            <span v-if="duplicateConflicts.company_document.type === 'company'">empresas</span>
            <span v-else>leads</span>
            -
            <a :href="duplicateConflicts.company_document.url" target="_blank" class="text-blue-400 underline">
              {{ duplicateConflicts.company_document.name }}
            </a>
          </div>
        </div>

        <form @submit.prevent="saveCompany" class="bg-neutral-900 p-4 rounded space-y-4">
          <!-- Nome -->
          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Nome</span>
              <input 
                v-model="form.company_name" 
                type="text" 
                :disabled="lead.converted"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
                required
              />
              <span v-if="errors?.company_name" class="text-red-500 text-xs mt-1">{{ errors.company_name[0] }}</span>
            </label>
          </div>

          <!-- Nicho -->
          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Nicho</span>
              <select v-model="form.company_niche" :disabled="lead.converted" class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed">
                <option value="">Selecione um nicho</option>
                <option value="Alimentos">Alimentos</option>
                <option value="Bebidas">Bebidas</option>
                <option value="Automotiva">Automotiva</option>
                <option value="Casas / Decoração / Móveis">Casas / Decoração / Móveis</option>
                <option value="Celebridades/Figura Publica">Celebridades/Figura Publica</option>
                <option value="Comunicação">Comunicação</option>
                <option value="Comunidade">Comunidade</option>
                <option value="Educação">Educação</option>
                <option value="Eletrônicos">Eletrônicos</option>
                <option value="Entretenimento">Entretenimento</option>
                <option value="Esporte">Esporte</option>
                <option value="Finanças">Finanças</option>
                <option value="Industria/Empresa">Industria/Empresa</option>
                <option value="Lugares e Locais">Lugares e Locais</option>
                <option value="Midia/Comunicação">Midia/Comunicação</option>
                <option value="Moda/Luxo/Beleza">Moda/Luxo/Beleza</option>
                <option value="Participação Social">Participação Social</option>
                <option value="Pet">Pet</option>
                <option value="Saúde/Higiene">Saúde/Higiene</option>
                <option value="Serviços Gerais">Serviços Gerais</option>
                <option value="Tecnologia">Tecnologia</option>
                <option value="Viagens/Hotelaria">Viagens/Hotelaria</option>
                <option value="Outros">Outros</option>
              </select>
              <span v-if="errors?.company_niche" class="text-red-500 text-xs mt-1">{{ errors.company_niche[0] }}</span>
            </label>
          </div>

          <!-- E-mail -->
          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">E-mail</span>
              <input 
                v-model="form.company_email" 
                type="email" 
                :disabled="lead.converted"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
              />
              <span v-if="errors?.company_email" class="text-red-500 text-xs mt-1">{{ errors.company_email[0] }}</span>
            </label>
          </div>

          <!-- WhatsApp -->
          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">WhatsApp</span>
              <input 
                v-model="form.company_phone" 
                type="tel" 
                :disabled="lead.converted"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
              />
              <span v-if="errors?.company_phone" class="text-red-500 text-xs mt-1">{{ errors.company_phone[0] }}</span>
            </label>
          </div>

          <!-- CPF / CNPJ -->
          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">CPF / CNPJ</span>
              <input 
                v-model="form.company_document" 
                type="text" 
                :disabled="lead.converted"
                maxlength="18"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed"
                placeholder="000.000.000-00 ou 00.000.000/0000-00"
              />
              <span v-if="errors?.company_document" class="text-red-500 text-xs mt-1">{{ errors.company_document[0] }}</span>
            </label>
          </div>

          <!-- Estado (Dropdown com busca) -->
          <div ref="stateWrapper" class="relative">
            <label class="block">
              <span class="text-sm text-neutral-400">Estado</span>
              <div @click.stop="!lead.converted && toggleStateDropdown()" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 cursor-pointer flex items-center justify-between" :class="{'opacity-50 cursor-not-allowed': lead.converted}">
                <span v-if="form.company_state">{{ form.company_state }}</span>
                <span v-else class="text-neutral-500">Selecione o estado</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
              </div>
              <div v-if="openState" class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded">
                <input 
                  ref="stateInput"
                  v-model="stateSearch" 
                  @click.stop 
                  placeholder="Digite para filtrar estados" 
                  class="w-full p-2 bg-neutral-800 text-neutral-100 border-b border-neutral-700" 
                />
                <ul class="max-h-48 overflow-auto">
                  <li v-for="s in filteredStates" :key="s" @click.stop="selectState(s)" class="px-3 py-2 hover:bg-neutral-700 cursor-pointer" :class="{ 'bg-neutral-700': form.company_state === s }">{{ s }}</li>
                </ul>
              </div>
              <span v-if="errors?.company_state" class="text-red-500 text-xs mt-1">{{ errors.company_state[0] }}</span>
            </label>
          </div>

          <!-- Cidade (Dropdown com busca) -->
          <div ref="cityWrapper" class="relative">
            <label class="block">
              <span class="text-sm text-neutral-400">Cidade</span>
              <div @click.stop="!lead.converted && toggleCityDropdown()" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 cursor-pointer flex items-center justify-between" :class="{ 'opacity-50 cursor-not-allowed': !cities.length || lead.converted }">
                <span v-if="form.company_city">{{ form.company_city }}</span>
                <span v-else class="text-neutral-500">{{ cities.length ? 'Selecione a cidade' : 'Selecione um estado primeiro' }}</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
              </div>
              <div v-if="openCity && cities.length" class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded">
                <input 
                  ref="cityInput"
                  v-model="citySearch" 
                  @click.stop 
                  placeholder="Digite para filtrar cidades" 
                  class="w-full p-2 bg-neutral-800 text-neutral-100 border-b border-neutral-700" 
                />
                <ul class="max-h-48 overflow-auto">
                  <li v-for="c in filteredCities" :key="c" @click.stop="selectCity(c)" class="px-3 py-2 hover:bg-neutral-700 cursor-pointer" :class="{ 'bg-neutral-700': form.company_city === c }">{{ c }}</li>
                </ul>
              </div>
              <span v-if="errors?.company_city" class="text-red-500 text-xs mt-1">{{ errors.company_city[0] }}</span>
            </label>
          </div>

          <!-- Data de criação -->
          <div v-if="lead.created_at" class="text-sm text-neutral-400">
            <span>Criado: </span>
            <span class="text-neutral-300">{{ formatDateShort(lead.created_at) }}</span>
          </div>

          <!-- Footer com botão (apenas quando não convertido) -->
          <div v-if="!lead.converted" class="flex gap-2 pt-4">
            <button type="submit" class="px-4 py-2 bg-white text-black rounded hover:bg-neutral-100 hover:cursor-pointer border border-neutral-700 transition-colors duration-200">
              Salvar
            </button>
          </div>
        </form>

        <!-- Delete Confirmation Dialog -->
        <div v-if="showDeleteConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
          <div class="bg-neutral-800 border border-neutral-700 rounded p-6 w-full max-w-sm">
            <h3 class="text-lg font-semibold text-white mb-4">Confirmar Exclusão</h3>
            <p class="text-neutral-300 mb-6">Tem certeza que deseja deletar este lead? Esta ação não pode ser desfeita.</p>
            <div class="flex gap-2 justify-end">
              <button @click="showDeleteConfirm = false" class="px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600">
                Cancelar
              </button>
              <button @click="confirmDelete" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">
                Deletar
              </button>
            </div>
          </div>
        </div>
      </section>
    </LeadLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { defineAsyncComponent, ref, computed, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const page = usePage()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))
const LeadLayout = defineAsyncComponent(() => import('@/components/LeadLayout.vue'))

const props = defineProps<{
  lead: any
  invoices?: any[]
}>()

const form = ref({
  company_name: props.lead?.company_name || '',
  company_document: props.lead?.company_document || '',
  company_email: props.lead?.company_email || '',
  company_phone: props.lead?.company_phone || '',
  company_niche: props.lead?.company_niche || '',
  company_country: 'Brazil',
  company_state: props.lead?.company_state || '',
  company_city: props.lead?.company_city || '',
})

const errors = ref<any>({})
const showDeleteConfirm = ref(false)

// Get errors from Inertia page props
const pageErrors = computed(() => page.props.errors || {})
const duplicateConflicts = ref<any>({})
const processingValidation = ref(false)

async function checkCompanyDuplicates(): Promise<boolean> {
  // Only check if we have email, phone, or document
  if (!form.value.company_email && !form.value.company_phone && !form.value.company_document) {
    return true
  }

  duplicateConflicts.value = {}
  processingValidation.value = true

  try {
    const response = await fetch(`/admin/leads/check-company-duplicates`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      },
      body: JSON.stringify({
        company_email: form.value.company_email || null,
        company_phone: form.value.company_phone || null,
        company_document: form.value.company_document || null,
        lead_id: props.lead.id
      })
    })

    const data = await response.json()
    
    if (data.conflicts && Object.keys(data.conflicts).length > 0) {
      duplicateConflicts.value = data.conflicts
      return false
    }

    duplicateConflicts.value = {}
    return true
  } catch (error) {
    console.error('Erro ao verificar duplicatas:', error)
    toast.error('Erro ao verificar dados duplicados')
    return false
  } finally {
    processingValidation.value = false
  }
}

// Estados e cidades
const states = ref<string[]>([])
const cities = ref<string[]>([])
const loadingStates = ref(false)
const loadingCities = ref(false)

// Dropdown controls
const openState = ref(false)
const openCity = ref(false)
const stateSearch = ref('')
const citySearch = ref('')
const stateInput = ref<HTMLInputElement | null>(null)
const cityInput = ref<HTMLInputElement | null>(null)
const stateWrapper = ref<HTMLElement | null>(null)
const cityWrapper = ref<HTMLElement | null>(null)

// Filtered states and cities
const filteredStates = computed(() => {
  const q = stateSearch.value.toLowerCase()
  if (!q) return states.value
  return states.value.filter((s: any) => s.toLowerCase().includes(q)).slice(0, 50)
})

const filteredCities = computed(() => {
  const q = citySearch.value.toLowerCase()
  if (!q) return cities.value
  return cities.value.filter((c: any) => c.toLowerCase().includes(q)).slice(0, 50)
})

function formatDateShort(date: string): string {
  if (!date) return ''
  const d = new Date(date)
  const day = String(d.getDate()).padStart(2, '0')
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const year = d.getFullYear()
  return `${day}/${month}/${year}`
}

// Fetch estados
async function fetchStates(country: string) {
  if (!country) {
    states.value = []
    return
  }
  loadingStates.value = true
  states.value = []
  cities.value = []
  try {
    const res = await fetch('https://countriesnow.space/api/v0.1/countries/states', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ country })
    })
    const json = await res.json()
    states.value = json?.data?.states?.map((s: any) => s.name) || json?.data || json?.states || []
  } catch (e) {
    states.value = []
  } finally {
    loadingStates.value = false
  }
}

// Fetch cidades
async function fetchCities(country: string, state: string, keepCity: boolean = false) {
  cities.value = []
  if (!keepCity) {
    form.value.company_city = ''
  }
  if (!country || !state) return
  loadingCities.value = true
  try {
    const res = await fetch('https://countriesnow.space/api/v0.1/countries/state/cities', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ country, state })
    })
    const json = await res.json()
    cities.value = json?.data || json?.cities || []
  } catch (e) {
    cities.value = []
  } finally {
    loadingCities.value = false
  }
}

// Dropdown toggles
function toggleStateDropdown() {
  openState.value = !openState.value
  if (openState.value) {
    openCity.value = false
    stateSearch.value = ''
    nextTick(() => stateInput.value?.focus())
  }
}

function toggleCityDropdown() {
  if (!cities.value.length) return
  openCity.value = !openCity.value
  if (openCity.value) {
    openState.value = false
    citySearch.value = ''
    nextTick(() => cityInput.value?.focus())
  }
}

// Select state/city
function selectState(s: string) {
  form.value.company_state = s
  stateSearch.value = ''
  openState.value = false
  openCity.value = false
  fetchCities(form.value.company_country, s)
}

function selectCity(c: string) {
  form.value.company_city = c
  citySearch.value = ''
  openCity.value = false
}

// Close dropdowns when clicking outside
function handleClickOutside(e: MouseEvent) {
  const target = e.target as Node
  if (stateWrapper.value && !stateWrapper.value.contains(target)) openState.value = false
  if (cityWrapper.value && !cityWrapper.value.contains(target)) openCity.value = false
}

// Mount/unmount
onMounted(async () => {
  form.value.company_country = 'Brazil'
  await fetchStates('Brazil')
  if (form.value.company_state) {
    await fetchCities('Brazil', form.value.company_state, true) // true = keep existing city
  }
  document.addEventListener('click', handleClickOutside)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
})

async function saveCompany() {
  // First check for duplicates
  const isValid = await checkCompanyDuplicates()
  
  if (!isValid) {
    toast.error('E-mail, telefone ou documento já estão em uso')
    return
  }

  router.patch(`/admin/leads/${props.lead.id}`, form.value, {
    onSuccess: () => {
      duplicateConflicts.value = {}
      toast.success('Dados da empresa atualizados com sucesso!')
      // Reload the current page
      router.visit(`/admin/leads/${props.lead.id}/company`)
    },
    onError: () => {
      toast.error('Erro ao atualizar dados da empresa')
    }
  })
}

function deleteLead() {
  showDeleteConfirm.value = true
}

function confirmDelete() {
  router.delete(`/admin/leads/${props.lead.id}`, {
    onSuccess: () => {
      toast.success('Lead deletado com sucesso!')
      router.visit('/admin/leads/kanban')
    },
    onError: () => {
      toast.error('Erro ao deletar lead')
    }
  })
}
</script>


