<template>
  <AppLayout>
    <Head title="Nova Empresa" />

    <section class="p-4 md:p-6 max-w-2xl">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Nova Empresa</h1>

      <form @submit.prevent="submit" class="space-y-4 bg-neutral-900 p-4 rounded">
        <!-- Nome -->
        <div>
          <label class="block text-sm text-neutral-300">Nome</label>
          <input v-model="form.name" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" />
          <div v-if="errors.name" class="text-sm text-red-500 mt-1">{{ errors.name }}</div>
        </div>

        <!-- Nicho -->
        <div>
          <label class="block text-sm text-neutral-300">Nicho</label>
          <select v-model="form.niche" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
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
        </div>

        <!-- E-mail -->
        <div>
          <label class="block text-sm text-neutral-300">E-mail</label>
          <input 
            v-model="form.email" 
            type="email" 
            class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" 
            @input="onEmailInput"
            @blur="onEmailInput"
          />
          <div v-if="errors.email" class="text-sm text-red-500 mt-1">{{ errors.email }}</div>
        </div>

        <!-- Telefone -->
        <div>
          <label class="block text-sm text-neutral-300">WhatsApp</label>
          <input 
            v-model="phoneDisplay" 
            type="tel" 
            class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" 
            placeholder="(11) 99999-9999"
            @input="onPhoneInput"
            @blur="onPhoneInput"
          />
          <div v-if="errors.phone" class="text-sm text-red-500 mt-1">{{ errors.phone }}</div>
        </div>

        <!-- Documento (CPF/CNPJ) -->
        <div>
          <label class="block text-sm text-neutral-300">CPF / CNPJ</label>
          <input
            :value="documentDisplay"
            type="text"
            maxlength="18"
            class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100"
            placeholder="000.000.000-00 ou 00.000.000/0000-00"
            @input="onDocumentInput"
            @blur="onDocumentInput"
          />
          <div v-if="errors.document" class="text-sm text-red-500 mt-1">{{ errors.document }}</div>
        </div>

        <!-- Estado -->
        <div ref="stateWrapper" class="relative">
          <label class="block text-sm text-neutral-300">Estado</label>
          <div @click.stop="toggleStateDropdown" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 cursor-pointer flex items-center justify-between">
            <span v-if="form.state">{{ form.state }}</span>
            <span v-else class="text-neutral-500">Selecione o estado</span>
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
              <li v-for="s in filteredStates" :key="s" @click="selectState(s)" class="px-3 py-2 hover:bg-neutral-700 cursor-pointer" :class="{ 'bg-neutral-700': form.state === s }">{{ s }}</li>
            </ul>
          </div>
        </div>

        <!-- Cidade -->
        <div ref="cityWrapper" class="relative">
          <label class="block text-sm text-neutral-300">Cidade</label>
          <div @click.stop="toggleCityDropdown" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 cursor-pointer flex items-center justify-between" :class="{ 'opacity-50 cursor-not-allowed': !cities.length }">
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
            />
            <ul class="max-h-48 overflow-auto">
              <li v-for="c in filteredCities" :key="c" @click="selectCity(c)" class="px-3 py-2 hover:bg-neutral-700 cursor-pointer" :class="{ 'bg-neutral-700': form.city === c }">{{ c }}</li>
            </ul>
          </div>
        </div>

        <!-- Status -->
        <div class="flex items-center gap-3">
          <label class="flex items-center gap-2 text-sm text-neutral-300">Ativo
            <input type="checkbox" v-model="form.status" class="ml-2" />
          </label>
        </div>

        <!-- Botões -->
        <div class="flex gap-2">
          <button type="submit" :disabled="processing" class="px-4 py-2 bg-blue-600 rounded text-white hover:cursor-pointer hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">Criar</button>
          <button type="button" @click="cancel" class="px-4 py-2 bg-neutral-700 rounded text-white hover:cursor-pointer hover:bg-neutral-600">Voltar</button>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'
import { router } from '@inertiajs/vue3'
import { reactive, ref, onMounted, computed, nextTick, onBeforeUnmount } from 'vue'

const form = reactive({
  name: '',
  niche: '',
  email: '',
  phone: '',
  document: '',
  country: 'Brazil',
  state: '',
  city: '',
  status: true,
})

const errors = reactive({ name: '', email: '', phone: '', document: '' })
const phoneDisplay = ref('')
const documentDisplay = ref('')
const processing = ref(false)
const idempotency_key = ref<string>('')

// UUID v4 Generator
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = (Math.random() * 16) | 0
    return ((c === 'x' ? r : (r & 0x3) | 0x8).toString(16))
  })
}

// Autofocus refs
const stateInput = ref<HTMLInputElement | null>(null)
const cityInput = ref<HTMLInputElement | null>(null)
const stateWrapper = ref<HTMLElement | null>(null)
const cityWrapper = ref<HTMLElement | null>(null)

// Dropdown
const openState = ref(false)
const openCity = ref(false)
const stateSearch = ref('')
const citySearch = ref('')
const states = ref<string[]>([])
const cities = ref<string[]>([])

const filteredStates = computed(() => {
  const q = stateSearch.value.toLowerCase()
  if (!q) return states.value
  return states.value.filter((s:any) => s.toLowerCase().includes(q)).slice(0, 50)
})

const filteredCities = computed(() => {
  const q = citySearch.value.toLowerCase()
  if (!q) return cities.value
  return cities.value.filter((c:any) => c.toLowerCase().includes(q)).slice(0, 50)
})

// Input handlers
function validateEmail(email: string) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) }
function onEmailInput() { errors.email = !validateEmail(form.email) ? 'E-mail inválido' : '' }

function formatPhone(value: string) {
  let cleaned = value.replace(/\D/g, '')
  if (cleaned.length > 11) cleaned = cleaned.slice(0, 11)
  return cleaned.replace(/^(\d{0,2})(\d{0,5})(\d{0,4}).*/, (_, ddd, part1, part2) =>
      [ddd && `(${ddd}`, ddd && part1 ? `) ${part1}` : part1, part2 && `-${part2}`].filter(Boolean).join('')
  )
}

function onPhoneInput(e: Event) {
  const target = e.target as HTMLInputElement
  let digits = (target.value || '').replace(/\D/g, '')
  if (digits.length > 11) digits = digits.slice(0, 11)
  form.phone = digits
  phoneDisplay.value = formatPhone(digits)
  target.value = phoneDisplay.value
  errors.phone = (digits.length < 10 || digits.length > 11) ? 'O telefone deve ter entre 10 e 11 dígitos' : ''
}

function formatDocument(value: string) {
  // Remove non digits
  let dd = (value || '').replace(/\D/g, '')
  if (dd.length <= 11) {
    // CPF: 000.000.000-00
    dd = dd.slice(0, 11)
    return dd.replace(/^(\d{0,3})(\d{0,3})(\d{0,3})(\d{0,2}).*/, (_:any, a:any, b:any, c:any, d:any) => {
      return [a, b ? `.${b}` : '', c ? `.${c}` : '', d ? `-${d}` : ''].join('')
    })
  }
  // CNPJ: 00.000.000/0000-00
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
  // basic validation: allow empty, CPF(11) or CNPJ(14)
  errors.document = (digits.length && digits.length !== 11 && digits.length !== 14) ? 'Documento deve ter 11 (CPF) ou 14 (CNPJ) dígitos' : ''
}

// Fetch states/cities
onMounted(() => {
  form.country = 'Brazil'
  fetchStates('Brazil')
  documentDisplay.value = formatDocument(form.document)
  document.addEventListener('click', handleClickOutside)
})
onBeforeUnmount(() => document.removeEventListener('click', handleClickOutside))

async function fetchStates(country: string) {
  states.value = cities.value = []
  form.state = form.city = ''
  if (!country) return
  try {
    const res = await fetch('https://countriesnow.space/api/v0.1/countries/states', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ country }) })
    const json = await res.json()
    states.value = json?.data?.states?.map((s:any)=>s.name) || json?.data || json?.states || []
  } catch { states.value = [] }
}

async function fetchCities(country: string, state: string) {
  cities.value = []
  form.city = ''
  if (!country || !state) return
  try {
    const res = await fetch('https://countriesnow.space/api/v0.1/countries/state/cities', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ country, state }) })
    const json = await res.json()
    cities.value = json?.data || json?.cities || []
  } catch { cities.value = [] }
}

// Dropdown toggle com autofocus e exclusão mutua
function toggleStateDropdown() {
  openState.value = !openState.value
  if (openState.value) {
    openCity.value = false // fecha cidade
    nextTick(() => stateInput.value?.focus())
  }
}
function toggleCityDropdown() {
  if (!cities.value.length) return
  openCity.value = !openCity.value
  if (openCity.value) {
    openState.value = false // fecha estado
    nextTick(() => cityInput.value?.focus())
  }
}

// Fechar dropdowns ao clicar fora
function handleClickOutside(e: MouseEvent) {
  const target = e.target as Node
  if (stateWrapper.value && !stateWrapper.value.contains(target)) openState.value = false
  if (cityWrapper.value && !cityWrapper.value.contains(target)) openCity.value = false
}

// Seleção
function selectState(s: string) { form.state = s; stateSearch.value = ''; openState.value = false; fetchCities(form.country, s) }
function selectCity(c: string) { form.city = c; citySearch.value = ''; openCity.value = false }

// Submit
async function submit() {
  // Layer 1: Guard clause - block if already processing
  if (processing.value === true) return
  
  errors.name = errors.email = errors.phone = errors.document = ''
  if (!form.name) { errors.name = 'Nome é obrigatório'; return }
  if (!form.document) { errors.document = 'Documento é obrigatório'; return }
  const docDigits = String(form.document || '').replace(/\D/g, '')
  if (docDigits.length !== 11 && docDigits.length !== 14) { errors.document = 'Documento deve ter 11 (CPF) ou 14 (CNPJ) dígitos'; return }
  // ensure we send only digits
  form.document = docDigits
  if (form.email && !validateEmail(form.email)) { errors.email = 'Email inválido'; return }
  const phoneDigits = form.phone.replace(/\D/g, '')
  if (form.phone && (phoneDigits.length < 10 || phoneDigits.length > 11)) { errors.phone = 'Telefone inválido'; return }

  // Layer 2: Disable immediately
  processing.value = true
  
  // Layer 3: Generate UUID once
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
  }

  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const payload = { ...form, idempotency_key: idempotency_key.value }
    const res = await fetch('/admin/companies', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body: JSON.stringify(payload) })
    let data:any = null
    try { data = await res.clone().json() } catch { data = null }
    if (data && (data.id || (data.company && data.company.id))) { router.visit(`/admin/companies/${data.id || data.company.id}/view`); return }
    const locationHeader = res.headers.get('Location') || res.url || ''
    const match = locationHeader.match(/\/admin\/companies\/(\d+)/)
    if (match) { router.visit(`/admin/companies/${match[1]}/view`); return }
    if (res.redirected) { window.location.href = res.url; return }
    if (!res.ok) {
      // Layer 4: On error - regenerate key and re-enable
      idempotency_key.value = generateUUID()
      processing.value = false
      const err = await res.json().catch(()=>null)
      if (err?.errors) for (const [field,msgs] of Object.entries(err.errors)) if(field in errors) errors[field as keyof typeof errors] = Array.isArray(msgs)?msgs[0]:String(msgs)
      else if(err?.message) errors.name = String(err.message)
    } else router.visit('/admin/companies')
  } catch(e) { 
    // Layer 4: On error - regenerate key and re-enable
    idempotency_key.value = generateUUID()
    processing.value = false
    console.error(e) 
  }
}

function cancel() { router.visit('/admin/companies') }
</script>

<style scoped></style>
