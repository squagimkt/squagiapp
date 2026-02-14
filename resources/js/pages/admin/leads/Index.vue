<template>
  <AppLayout>
    <Head title="Leads" />

    <section class="p-3 md:p-4">
      <!-- Desktop Header -->
      <div class="hidden md:block">
        <!-- Title Row with Kanban and Novo buttons -->
        <div class="flex items-center justify-between gap-3 mb-4">
          <h1 class="text-xl md:text-2xl font-bold text-neutral-100">Leads</h1>
          <div class="flex gap-2 items-center">
            <Link href="/admin/leads/kanban" title="Modo Kanban" class="p-2 rounded bg-blue-600 text-white hover:bg-blue-700 cursor-pointer transition">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125Z" />
              </svg>
            </Link>
            <button @click="openCreate()" class="px-3 py-2 rounded bg-green-600 text-white hover:bg-green-700">Novo Lead</button>
          </div>
        </div>
        
        <!-- Filters Row -->
        <div class="flex items-center justify-between gap-3 mb-4">
          <!-- Left side: Size and Search -->
          <div class="flex gap-2 items-center">
            <select v-model="filters.perPage" @change="search" class="form-select filter-control rounded px-3 py-2 border" :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }">
              <option value="10">10</option>
              <option value="25" selected>25</option>
              <option value="50">50</option>
              <option value="100">100</option>
              <option value="0">Todos</option>
            </select>
            <input v-model="filters.q" @keyup.enter="handleSearchEnter" @blur="handleSearchBlur" placeholder="Pesquisar" class="pl-3 pr-3 py-2 rounded filter-control w-48 border" :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }" />
          </div>
          
          <!-- Right side: Stage and Source -->
          <div class="flex gap-2 items-center">
            <select v-model="filters.stage_id" @change="search(true)" class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700">
              <option :value="''">Todas as etapas</option>
              <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <select v-model="filters.source_id" @change="search(true)" class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700">
              <option :value="''">Todas as fontes</option>
              <option v-for="src in (props.sources || [])" :key="src.id" :value="src.id">{{ src.name }}</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Mobile View: Cards with Filters -->
      <div class="block md:hidden">
        <!-- Mobile Filters -->
        <div class="flex flex-col gap-2 items-stretch mb-4">
          <input v-model="filters.q" @keyup.enter="handleSearchEnter" @blur="handleSearchBlur" placeholder="Pesquisar..." class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 focus:outline-none focus:border-blue-600 text-sm" />
          <select v-model="filters.stage_id" @change="search(true)" class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 focus:outline-none focus:border-blue-600 text-sm">
            <option :value="''">Todas as etapas</option>
            <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
          <select v-model="filters.source_id" @change="search(true)" class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 focus:outline-none focus:border-blue-600 text-sm">
            <option :value="''">Todas as fontes</option>
            <option v-for="src in (props.sources || [])" :key="src.id" :value="src.id">{{ src.name }}</option>
          </select>
          <div class="flex gap-2">
            <Link href="/admin/leads/kanban" title="Modo Kanban" class="hidden flex-1 p-2 rounded bg-blue-600 text-white hover:bg-blue-700 cursor-pointer transition text-center">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5 inline">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125Z" />
              </svg>
            </Link>
            <button @click="openCreate()" class="w-full px-3 py-2 rounded bg-green-600 text-white hover:bg-green-700 text-sm">Novo Lead</button>
          </div>
        </div>
        <!-- Mobile Cards -->
        <div class="space-y-3 mb-4">
          <div v-for="lead in leads.data" :key="lead.id" class="bg-neutral-800 border border-neutral-700 rounded p-3 cursor-pointer hover:border-blue-600 transition" @click="goToShow(lead.id)">
            <h3 class="text-neutral-100 font-semibold text-sm truncate mb-2">{{ lead.first_name }} {{ lead.last_name }}</h3>
            <div class="space-y-1 text-xs">
              <p v-if="lead.email" class="text-neutral-300 truncate cursor-pointer hover:text-blue-400" @click.stop="copyToClipboard(lead.email)">{{ lead.email }}</p>
              <p v-if="lead.phone" class="text-neutral-300 truncate cursor-pointer hover:text-blue-400" @click.stop="copyToClipboard(lead.phone)">{{ lead.phone }}</p>
              <p class="text-neutral-400">Etapa: <span :class="getStageClass(lead.stage?.name)">{{ lead.stage?.name }}</span></p>
              <p v-if="lead.source?.name" class="text-neutral-400">Fonte: {{ lead.source.name }}</p>
              <p class="text-neutral-500">Criado: {{ formatDateShort(lead.created_at) }}</p>
            </div>
          </div>
          <div v-if="!leads.data || leads.data.length === 0" class="text-center py-8 text-neutral-400">
            Nenhum lead encontrado
          </div>
        </div>
        <!-- Mobile Pagination -->
        <PaginationControl 
          :meta="{ 
            current_page: leads.current_page,
            last_page: leads.last_page,
            total: leads.total,
            per_page: parseInt(filters.perPage) > 0 ? parseInt(filters.perPage) : leads.total,
            from: (leads.current_page - 1) * parseInt(filters.perPage) + 1,
            to: Math.min(leads.current_page * parseInt(filters.perPage), leads.total)
          }" 
          @pagechange="changePage"
        />
      </div>

      <!-- Desktop View: Table -->
      <div class="hidden md:block">
        <div class="bg-neutral-800 rounded-lg overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Nome</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Email</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Telefone</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Etapa</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Fonte</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Criado</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <tr v-for="l in leads.data" :key="l.id">
                <td class="px-4 py-3 text-neutral-100"><a @click="goToShow(l.id)" class="cursor-pointer hover:text-blue-400 transition">{{ l.first_name }} {{ l.last_name }}</a></td>
                <td class="px-4 py-3 text-neutral-300" @click="copyToClipboard(l.email)" :class="l.email ? 'cursor-pointer hover:text-neutral-200 transition' : ''">{{ l.email || '-' }}</td>
                <td class="px-4 py-3 text-neutral-300" @click="copyToClipboard(l.phone)" :class="l.phone ? 'cursor-pointer hover:text-neutral-200 transition' : ''">{{ l.phone || '-' }}</td>
                <td class="px-4 py-3"><span :class="getStageClass(l.stage?.name)">{{ l.stage?.name }}</span></td>
                <td class="px-4 py-3 text-neutral-300">{{ l.source?.name || '-' }}</td>
                <td class="px-4 py-3 text-neutral-300 text-xs">{{ formatDateShort(l.created_at) }}</td>
              </tr>
              <tr v-if="!leads.data || leads.data.length===0">
                <td colspan="6" class="px-4 py-6 text-center text-neutral-400">Nenhum lead encontrado</td>
              </tr>
            </tbody>
          </table>
          </div>
        </div>

        <!-- Desktop Pagination -->
        <PaginationControl 
          v-if="parseInt(filters.perPage) > 0"
          :meta="{ 
            current_page: leads.current_page,
            last_page: leads.last_page,
            total: leads.total,
            per_page: parseInt(filters.perPage),
            from: (leads.current_page - 1) * parseInt(filters.perPage) + 1,
            to: Math.min(leads.current_page * parseInt(filters.perPage), leads.total)
          }" 
          @pagechange="changePage"
        />
      </div>
    </section>

    <!-- Modal simples de criar/editar -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-neutral-800 border border-neutral-700 rounded p-4 w-full max-w-lg" @click.stop>
        <h3 class="text-lg font-semibold text-neutral-100 mb-3">{{ editing ? 'Editar Lead' : 'Novo Lead' }}</h3>
        
        <!-- Erros de validação -->
        <div v-if="Object.keys(errors).length > 0" class="mb-4 p-3 bg-red-900/20 border border-red-600/30 rounded">
          <ul class="space-y-1">
            <li v-for="(messages, field) in errors" :key="field" class="text-sm text-red-400">
              <strong>{{ field }}:</strong> {{ Array.isArray(messages) ? messages[0] : messages }}
            </li>
          </ul>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <input v-model="form.first_name" @input="formatName('first_name', $event)" placeholder="Nome" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border" :class="errors.first_name ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="errors.first_name" class="text-xs text-red-400 mt-1">{{ Array.isArray(errors.first_name) ? errors.first_name[0] : errors.first_name }}</p>
          </div>
          <div>
            <input v-model="form.last_name" @input="formatName('last_name', $event)" placeholder="Sobrenome" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border" :class="errors.last_name ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="errors.last_name" class="text-xs text-red-400 mt-1">{{ Array.isArray(errors.last_name) ? errors.last_name[0] : errors.last_name }}</p>
          </div>
          <div class="md:col-span-2">
            <input v-model="form.email" placeholder="Email" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border" :class="errors.email ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="errors.email" class="text-xs text-red-400 mt-1">{{ Array.isArray(errors.email) ? errors.email[0] : errors.email }}</p>
          </div>
          <div class="md:col-span-2">
            <input v-model="form.phone" placeholder="Telefone" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border" :class="errors.phone ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="errors.phone" class="text-xs text-red-400 mt-1">{{ Array.isArray(errors.phone) ? errors.phone[0] : errors.phone }}</p>
          </div>
          <div class="md:col-span-2">
            <select v-model="form.stage_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border" :class="errors.stage_id ? 'border-red-600' : 'border-neutral-700'">
              <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <p v-if="errors.stage_id" class="text-xs text-red-400 mt-1">{{ Array.isArray(errors.stage_id) ? errors.stage_id[0] : errors.stage_id }}</p>
          </div>

          <div class="md:col-span-2">
            <select v-model.number="form.source_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border" :class="errors.source_id ? 'border-red-600' : 'border-neutral-700'">
              <option :value="null">Fonte do Lead</option>
              <option v-for="src in (props.sources || [])" :key="src.id" :value="src.id">{{ src.name }}</option>
            </select>
            <p v-if="errors.source_id" class="text-xs text-red-400 mt-1">{{ Array.isArray(errors.source_id) ? errors.source_id[0] : errors.source_id }}</p>
          </div>

          <div class="md:col-span-2">
            <input v-model="form.lead_cost" type="text" inputmode="decimal" placeholder="Custo de aquisição do lead" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border" :class="errors.lead_cost ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="errors.lead_cost" class="text-xs text-red-400 mt-1">{{ Array.isArray(errors.lead_cost) ? errors.lead_cost[0] : errors.lead_cost }}</p>
          </div>
        </div>
        <div class="mt-4 flex justify-end gap-2">
          <button @click="closeModal" class="px-3 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Cancelar</button>
          <button @click="save" class="px-3 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Salvar</button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { defineAsyncComponent, ref, computed } from 'vue'
import { useToast } from 'vue-toastification'
import PaginationControl from '@/components/PaginationControl.vue'

const toast = useToast()
const page = usePage()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const props = defineProps<{ leads: any, stages: any[], sources?: any[], filters: any }>()
const filters = ref({ 
  q: props.filters?.q || '', 
  stage_id: props.filters?.stage_id || '', 
  source_id: props.filters?.source_id || '', 
  perPage: props.filters?.perPage !== undefined && props.filters?.perPage !== null 
    ? String(props.filters.perPage)
    : '25'
})

let timer: number | undefined
let enterPressed = false

function buildQuery() {
  const data: Record<string, any> = {}
  const f = filters.value as Record<string, any>
  
  // Converter perPage para número - usar ?? em vez de || para permitir 0
  const perPageNum = f.perPage !== undefined && f.perPage !== null && f.perPage !== '' 
    ? parseInt(f.perPage) 
    : 25
  data.perPage = perPageNum
  if (f.q && String(f.q).trim() !== '') data.q = String(f.q).trim()
  if (f.stage_id && String(f.stage_id).trim() !== '') data.stage_id = String(f.stage_id).trim()
  if (f.source_id && String(f.source_id).trim() !== '') data.source_id = String(f.source_id).trim()
  return data
}

function debouncedSearch() { if (timer) clearTimeout(timer); timer = window.setTimeout(() => search(true), 200) }
function search(immediate = false) {
  if (timer && !immediate) clearTimeout(timer)
  const run = () => {
    router.get('/admin/leads', { ...buildQuery(), page: 1 }, { preserveState: false, preserveScroll: true, replace: true })
  }
  if (immediate) return run()
  timer = window.setTimeout(run, 150)
}

// Handler para ENTER: executa a busca imediatamente
function handleSearchEnter() {
  enterPressed = true
  if (timer) clearTimeout(timer)
  router.get('/admin/leads', { ...buildQuery(), page: 1 }, { preserveState: false, preserveScroll: true, replace: true })
}

// Handler para BLUR: executa a busca apenas se ENTER não foi pressionado
function handleSearchBlur() {
  if (enterPressed) {
    enterPressed = false
    return
  }
  
  if (timer) clearTimeout(timer)
  router.get('/admin/leads', { ...buildQuery(), page: 1 }, { preserveState: false, preserveScroll: true, replace: true })
}

function changePage(p: number){ 
  if (p >= 1 && p <= props.leads.last_page) {
    router.get('/admin/leads', { 
      ...buildQuery(),
      page: p 
    }, { preserveState: false, preserveScroll: true, replace: true }) 
  }
}

const showModal = ref(false)
const editing = ref(false)
const currentId = ref<number | null>(null)
const errors = ref<Record<string, string[]>>({})
const form = ref({ first_name: '', last_name: '', email: '', phone: '', stage_id: (props.stages?.[0]?.id ?? null), source_id: null, lead_cost: null })

function openCreate(){ editing.value=false; currentId.value=null; errors.value={}; form.value = { first_name: '', last_name: '', email: '', phone: '', stage_id: (props.stages?.[0]?.id ?? null), source_id: null, lead_cost: null }; showModal.value=true }
function editLead(l:any){ editing.value=true; currentId.value=l.id; errors.value={}; form.value={ first_name: l.first_name||'', last_name: l.last_name||'', email: l.email||'', phone: l.phone||'', stage_id: l.stage_id, source_id: l.source_id || null, lead_cost: l.lead_cost ? formatDecimalToBrazilian(l.lead_cost) : null }; showModal.value=true }
function closeModal(){ showModal.value=false; errors.value={} }

async function save(){
  // Validação customizada
  const validationErrors: Record<string, string> = {}
  
  if (!form.value.first_name || !form.value.first_name.trim()) {
    validationErrors.first_name = 'Primeiro nome é obrigatório'
  }
  
  if (!form.value.stage_id) {
    validationErrors.stage_id = 'Etapa é obrigatória'
  }
  
  if (!form.value.source_id) {
    validationErrors.source_id = 'Fonte é obrigatória'
  }
  
  // Email OU Telefone é obrigatório (pelo menos um)
  if (!form.value.email && !form.value.phone) {
    validationErrors.email = 'Email ou telefone é obrigatório (pelo menos um dos dois)'
  }
  
  if (Object.keys(validationErrors).length > 0) {
    errors.value = validationErrors as any
    const firstError = Object.values(validationErrors)[0]
    toast.error(firstError)
    return
  }
  
  // Clear errors if validation passes
  errors.value = {}
  
  const payload = { 
    ...form.value,
    lead_cost: form.value.lead_cost ? formatCurrencyToDecimal(form.value.lead_cost) : null
  }
  
  if (editing.value && currentId.value){
    router.patch(`/admin/leads/${currentId.value}`, payload, { 
      preserveScroll: true, 
      onSuccess: () => { 
        showModal.value=false
        errors.value={}
        toast.success('Lead atualizado com sucesso!')
      },
      onError: (err) => {
        errors.value = err
        const firstError = Object.values(err)[0]
        if (firstError) {
          toast.error(Array.isArray(firstError) ? firstError[0] : firstError)
        }
      }
    })
  } else {
    router.post('/admin/leads', payload, { 
      preserveState: false,
      onSuccess: () => { 
        showModal.value=false
        errors.value={}
        toast.success('Lead criado com sucesso!')
      },
      onError: (err) => {
        errors.value = err
        const firstError = Object.values(err)[0]
        if (firstError) {
          toast.error(Array.isArray(firstError) ? firstError[0] : firstError)
        }
      }
    })
  }
}

function removeLead(l:any){ if(confirm('Excluir este lead?')) router.delete(`/admin/leads/${l.id}`, { preserveScroll: true, onSuccess: () => toast.success('Lead excluído com sucesso!') }) }

function goToShow(id: number) {
  router.visit(`/admin/leads/${id}/show`)
}

function copyToClipboard(text: string) {
  if (!text) return
  navigator.clipboard.writeText(text).then(() => {
    toast.success('Copiado!')
  }).catch(() => {
    toast.error('Erro ao copiar')
  })
}

function formatDateShort(date: string): string {
  if (!date) return '-'
  const d = new Date(date)
  const day = String(d.getDate()).padStart(2, '0')
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const year = d.getFullYear()
  return `${day}/${month}/${year}`
}

function formatName(field: 'first_name' | 'last_name', event: Event) {
  const input = event.target as HTMLInputElement
  // Remove espaços (não permite espaços)
  let value = input.value.replace(/\s+/g, '')
  // Primeira letra maiúscula, resto minúsculo
  value = value.charAt(0).toUpperCase() + value.slice(1).toLowerCase()
  form.value[field] = value
  input.value = value
}

function formatCurrencyToDecimal(value: any): string {
  if (!value && value !== 0) return ''
  const strValue = String(value)
  // Remove espaços
  let cleanValue = strValue.trim()
  // Se a string contém . e , vamos assumir que é 1.234,56 (brasileiro)
  if (cleanValue.includes('.') && cleanValue.includes(',')) {
    cleanValue = cleanValue.replace(/\./g, '').replace(',', '.')
  } else if (cleanValue.includes(',')) {
    // Se tem apenas vírgula, substitui por ponto
    cleanValue = cleanValue.replace(',', '.')
  }
  // Converte para número e valida
  const num = parseFloat(cleanValue)
  return isNaN(num) ? '' : num.toString()
}

function formatDecimalToBrazilian(value: any): string {
  if (!value && value !== 0) return ''
  const strValue = String(value)
  const num = parseFloat(strValue)
  if (isNaN(num)) return ''
  // Converte de 15.00 para 15,00
  return num.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

function getStageClass(stageName: string | undefined): string {
  if (!stageName) return 'text-neutral-300'
  const name = String(stageName).toLowerCase().trim()
  if (name === 'cliente') {
    return 'px-2 py-1 rounded bg-green-900/50 text-green-400'
  }
  return 'text-neutral-300'
}
</script>
