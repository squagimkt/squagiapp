<template>
  <AppLayout>
    <Head :title="`Empresa — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="view">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Dados da Empresa</h1>

          <!-- Status switch (opposite side of title) - visible on all sizes including mobile -->
          <div class="flex items-center gap-2 justify-end">
            <label class="inline-flex items-center space-x-2 cursor-pointer" @click.prevent="toggleStatus">
              <input type="checkbox" class="sr-only" :checked="company.status == 1" />
              <span :class="['w-12 h-6 rounded-full transition-colors inline-flex items-center p-0.5', company.status == 1 ? 'bg-green-500' : 'bg-neutral-700']">
                <span :class="['block w-5 h-5 bg-white rounded-full transform transition-transform', company.status == 1 ? 'translate-x-6' : 'translate-x-0']"></span>
              </span>
            </label>
          </div>
        </div>

        <form @submit.prevent="saveCompany" class="bg-neutral-900 p-4 rounded space-y-4">
          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Nome</span>
              <input 
                v-model="form.name" 
                type="text" 
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white"
                required
              />
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Nicho</span>
              <select v-model="form.niche" class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white">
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
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">E-mail</span>
              <input 
                v-model="form.email" 
                type="email" 
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white"
              />
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">WhatsApp</span>
              <input 
                v-model="form.phone" 
                type="tel" 
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white"
              />
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">CPF / CNPJ</span>
              <input
                :value="documentDisplay"
                type="text"
                maxlength="18"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white"
                placeholder="000.000.000-00 ou 00.000.000/0000-00"
                @input="onDocumentInput"
                @blur="onDocumentInput"
              />
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Estado</span>
              <div class="relative" v-click-outside="() => openState = false">
                <div @click.stop="() => { openState = !openState; openCity = false }" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 cursor-pointer flex items-center justify-between">
                  <span v-if="form.state">{{ form.state }}</span>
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
                    v-focus-on-show />
                  <ul class="max-h-48 overflow-auto">
                    <li v-for="s in filteredStates" :key="s" @click.stop="selectState(s)" class="px-3 py-2 hover:bg-neutral-700 cursor-pointer" :class="{ 'bg-neutral-700': form.state === s }">{{ s }}</li>
                  </ul>
                </div>
              </div>
            </label>
          </div>

          <div>
            <label class="block">
              <span class="text-sm text-neutral-400">Cidade</span>
              <div class="relative" v-click-outside="() => openCity = false">
                <div @click.stop="() => { if (cities.length) { openCity = !openCity; openState = false } }" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 cursor-pointer flex items-center justify-between" :class="{ 'opacity-50 cursor-not-allowed': !cities.length }">
                  <span v-if="form.city">{{ form.city }}</span>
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
                    v-focus-on-show />
                  <ul class="max-h-48 overflow-auto">
                    <li v-for="c in filteredCities" :key="c" @click.stop="selectCity(c)" class="px-3 py-2 hover:bg-neutral-700 cursor-pointer" :class="{ 'bg-neutral-700': form.city === c }">{{ c }}</li>
                  </ul>
                </div>
              </div>
            </label>
          </div>

          <div class="flex items-center justify-between mt-6">
            <div class="text-sm text-neutral-400">
              <span>Criado: </span>
              <span class="ml-1 text-neutral-300">{{ formatDate(company.created_at) }}</span>
            </div>

            <button 
              type="submit" 
              class="px-4 py-2 bg-white text-black rounded border border-neutral-700 hover:bg-neutral-100 hover:cursor-pointer transition-colors duration-200"
            >
              Salvar
            </button>
          </div>

        </form>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import CompanyLayout from '@/components/CompanyLayout.vue'
import { Head } from '@inertiajs/vue3'
import { router, usePage } from '@inertiajs/vue3'
import { reactive, ref, onMounted, computed, Directive, nextTick } from 'vue'
import { useToast } from 'vue-toastification'

// Initialize toast
const toast = useToast()

// Tipos para a diretiva
interface ClickOutsideElement extends HTMLElement {
  _clickOutside?: (event: Event) => void
}

interface ClickOutsideBinding {
  value: (event: Event) => void
}

// Refs para os inputs
const stateInput = ref<HTMLInputElement | null>(null)
const cityInput = ref<HTMLInputElement | null>(null)

// Diretiva para auto foco quando elemento é mostrado
const vFocusOnShow: Directive = {
  mounted(el) {
    nextTick(() => {
      el.focus()
    })
  }
}

// Diretiva para fechar ao clicar fora
const vClickOutside: Directive = {
  mounted(el: ClickOutsideElement, binding: ClickOutsideBinding) {
    el._clickOutside = (event: Event) => {
      if (!(el === event.target || el.contains(event.target as Node))) {
        binding.value(event)
      }
    }
    document.body.addEventListener('click', el._clickOutside)
  },
  unmounted(el: ClickOutsideElement) {
    if (el._clickOutside) {
      document.body.removeEventListener('click', el._clickOutside)
    }
  }
}

const page = usePage()
const props = page.props as any
const company = props.company || {}

const form = reactive({
  name: company.name || '',
  niche: company.niche || '',
  email: company.email || '',
  phone: company.phone || '',
  document: company.document || '',
  country: 'Brazil', // Fixed to Brazil
  state: company.state || '',
  city: company.city || '',
})

// Estados e cidades
const states = ref<string[]>([])
const cities = ref<string[]>([])
const loadingStates = ref(false)
const loadingCities = ref(false)

const documentDisplay = ref('')

// Select controls
const openState = ref(false)
const openCity = ref(false)
const stateSearch = ref('')
const citySearch = ref('')

const filteredCities = computed(() => {
  const q = citySearch.value.toLowerCase()
  if (!q) return cities.value
  return cities.value.filter((c:any) => c.toLowerCase().includes(q)).slice(0, 50)
})

const filteredStates = computed(() => {
  const q = stateSearch.value.toLowerCase()
  if (!q) return states.value
  return states.value.filter((s:any) => s.toLowerCase().includes(q)).slice(0, 50)
})

// Set Brazil as fixed country and load its states immediately
onMounted(async () => {
  form.country = 'Brazil' // Fixed to Brazil
  await fetchStates('Brazil')
  if (form.state) {
    await fetchCities('Brazil', form.state)
  }
  documentDisplay.value = formatDocument(form.document)
})

async function fetchStates(country: string) {
  if (!country) { states.value = []; return }
  loadingStates.value = true
  states.value = []
  cities.value = []
  try {
    const res = await fetch('https://countriesnow.space/api/v0.1/countries/states', {
      method: 'POST', 
      headers: { 'Content-Type': 'application/json' }, 
      body: JSON.stringify({ country })
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    const json = await res.json()
    states.value = json?.data?.states?.map((s:any)=>s.name) || json?.data || json?.states || []
  } catch (e) {
    console.error('Error fetching states:', e)
    states.value = []
  } finally { 
    loadingStates.value = false 
  }
}

async function fetchCities(country: string, state: string) {
  if (!country || !state) { cities.value = []; return }
  loadingCities.value = true
  cities.value = []
  try {
    const res = await fetch('https://countriesnow.space/api/v0.1/countries/state/cities', {
      method: 'POST', 
      headers: { 'Content-Type': 'application/json' }, 
      body: JSON.stringify({ country, state })
    })
    if (!res.ok) throw new Error(`HTTP ${res.status}`)
    const json = await res.json()
    if (json?.error) {
      console.error('API Error:', json.error)
      cities.value = []
      return
    }
    cities.value = json?.data || json?.cities || []
  } catch (e) {
    console.error('Error fetching cities:', e)
    cities.value = []
  } finally { 
    loadingCities.value = false 
  }
}

function selectCity(c: string) {
  form.city = c
  citySearch.value = ''
  openCity.value = false
}

function selectState(s: string) {
  form.state = s
  form.city = '' // Zera a cidade quando muda o estado
  stateSearch.value = ''
  openState.value = false
  openCity.value = false // Fecha o dropdown de cidade se estiver aberto
  // Carrega as cidades do estado selecionado
  fetchCities(form.country, form.state)
}

function formatDocument(value: string) {
  let dd = (value || '').replace(/\D/g, '')
  if (dd.length <= 11) {
    dd = dd.slice(0, 11)
    return dd.replace(/^(\d{0,3})(\d{0,3})(\d{0,3})(\d{0,2}).*/, (_:any, a:any, b:any, c:any, d:any) => {
      return [a, b ? `.${b}` : '', c ? `.${c}` : '', d ? `-${d}` : ''].join('')
    })
  }
  dd = dd.slice(0, 14)
  return dd.replace(/^(\d{0,2})(\d{0,3})(\d{0,3})(\d{0,4})(\d{0,2}).*/, (_:any, a:any, b:any, c:any, d:any, e:any) => {
    return [a, b ? `.${b}` : '', c ? `.${c}` : '', d ? `/${d}` : '', e ? `-${e}` : ''].join('')
  })
}

function onDocumentInput(e: Event) {
  const target = e.target as HTMLInputElement
  let digits = (target.value || '').replace(/\D/g, '')
  if (digits.length > 14) digits = digits.slice(0, 14)
  form.document = digits
  documentDisplay.value = formatDocument(digits)
  target.value = documentDisplay.value
}

function saveCompany() {
  // Client-side validation: require document (11 or 14 digits)
  const docDigits = String(form.document || '').replace(/\D/g, '')
  if (!docDigits) {
    toast.error('Documento é obrigatório')
    return
  }
  if (docDigits.length !== 11 && docDigits.length !== 14) {
    toast.error('Documento deve ter 11 (CPF) ou 14 (CNPJ) dígitos')
    return
  }

  // Ensure we send only digits for document
  form.document = docDigits

  router.patch(`/admin/companies/${company.id}`, form, {
    preserveScroll: true,
    preserveState: false,
    onSuccess: () => {
      // Atualiza os dados locais
      Object.assign(company, form)
      toast.success('Empresa atualizada com sucesso!')
    },
    onError: (errors) => {
      const errorMessages = Object.values(errors).flat()
      toast.error(errorMessages.length > 0 
        ? errorMessages[0] 
        : 'Erro ao atualizar empresa. Verifique os dados e tente novamente.'
      )
    }
  })
}
function formatDate(dateString: string) {
  if (!dateString) return '—'
  const date = new Date(dateString)
  const day = String(date.getDate()).padStart(2, '0')
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const year = date.getFullYear()
  return `${day}/${month}/${year}`
}


async function toggleStatus() {
  if (!company || !company.id) return
  const url = `/admin/companies/${company.id}/toggle`
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const res = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify({})
    })
    const json = await res.json()
    if (json && json.success) {
      // Atualiza localmente
      company.status = json.status
      toast.success('Status atualizado')
    } else {
      toast.error('Erro ao atualizar status')
    }
  } catch (e) {
    console.error(e)
    toast.error('Erro ao atualizar status')
  }
}
</script>

<style scoped>
.fixed { z-index: 9999 }
</style>
