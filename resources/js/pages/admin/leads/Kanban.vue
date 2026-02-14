<template>
  <AppLayout>
    <Head title="Leads" />

    <section class="p-3 md:p-6">
      <!-- Header with Title and Desktop Menu -->
      <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-3 mb-4 md:mb-6">
        <h1 class="text-xl md:text-2xl font-bold text-neutral-100">Leads</h1>
        <!-- Desktop Menu -->
        <div class="hidden md:flex gap-2 items-center">
          <input v-model="searchQuery" @input="filterLeads" placeholder="Pesquisar..." class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 focus:outline-none focus:border-blue-600 text-sm w-48" />
          <select v-model.number="sourceFilter" class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 focus:outline-none focus:border-blue-600 text-sm">
            <option :value="null">Todas as fontes</option>
            <option v-for="src in (props.sources || [])" :key="src.id" :value="src.id">{{ src.name }}</option>
          </select>
          <Link href="/admin/leads" title="Modo Lista" class="p-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 cursor-pointer transition flex-shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
            </svg>
          </Link>
          <button @click="openCreateModal()" class="px-3 py-2 rounded bg-green-600 text-white hover:bg-green-700">Novo Lead</button>
        </div>
      </div>

      <!-- Mobile View: Cards with Pagination -->
      <div class="block md:hidden">
        <!-- Mobile Filters -->
        <div class="flex flex-col gap-2 items-stretch mb-4">
          <input v-model="searchQuery" @input="filterLeads" placeholder="Pesquisar..." class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 focus:outline-none focus:border-blue-600 text-sm" />
          <select v-model.number="stageFilter" class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 focus:outline-none focus:border-blue-600 text-sm">
            <option :value="null">Todas as etapas</option>
            <option v-for="s in props.stages" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
          <select v-model.number="sourceFilter" class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 focus:outline-none focus:border-blue-600 text-sm">
            <option :value="null">Todas as fontes</option>
            <option v-for="src in (props.sources || [])" :key="src.id" :value="src.id">{{ src.name }}</option>
          </select>
          <div class="flex gap-2">
            <Link href="/admin/leads" title="Modo Lista" class="hidden flex-1 p-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 cursor-pointer transition text-center">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5 inline">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
              </svg>
            </Link>
            <button @click="openCreateModal()" class="w-full px-3 py-2 rounded bg-green-600 text-white hover:bg-green-700 text-sm">Novo Lead</button>
          </div>
        </div>
        <div class="space-y-3">
          <div v-for="lead in paginatedLeads" :key="lead.id" class="bg-neutral-800 border border-neutral-700 rounded p-3 cursor-pointer hover:border-blue-600 transition" @click="editLead(lead)">
            <h3 class="text-neutral-100 font-semibold text-sm truncate mb-2">{{ lead.first_name }} {{ lead.last_name }}</h3>
            <div class="space-y-1 text-xs">
              <p v-if="lead.email" class="text-neutral-300 truncate cursor-pointer hover:text-blue-400" @click.stop="copyToClipboard(lead.email)">{{ lead.email }}</p>
              <p v-if="lead.phone" class="text-neutral-300 truncate cursor-pointer hover:text-blue-400" @click.stop="copyToClipboard(lead.phone)">{{ lead.phone }}</p>
              <p class="text-neutral-400">Etapa: {{ getStageNameById(lead.stage_id) }}</p>
              <p v-if="lead.source?.name" class="text-neutral-400">Fonte: {{ lead.source.name }}</p>
              <p v-if="lead.created_at" class="text-neutral-500">Criado: {{ formatDateShort(lead.created_at) }}</p>
            </div>
          </div>
          <div v-if="paginatedLeads.length === 0" class="text-center py-8 text-neutral-400">
            Nenhum lead encontrado
          </div>
        </div>
        <!-- Pagination -->
        <div v-if="totalPages > 1" class="flex items-center justify-between mt-6 gap-2">
          <button @click="currentPage--" :disabled="currentPage === 1" class="px-3 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 disabled:opacity-50 text-sm">
            Anterior
          </button>
          <div class="text-neutral-300 text-sm">
            Página {{ currentPage }} de {{ totalPages }}
          </div>
          <button @click="currentPage++" :disabled="currentPage === totalPages" class="px-3 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 disabled:opacity-50 text-sm">
            Próxima
          </button>
        </div>
      </div>

      <!-- Desktop View: Kanban -->
      <div class="hidden md:block h-[80vh]">
        <div class="overflow-x-auto bg-neutral-900 rounded h-full flex flex-col">
        <div class="flex gap-3 md:gap-4 p-3 md:p-4 h-full" :style="{ minWidth: filteredStages.length * 290 + 'px' }">
          <div v-for="s in filteredStages" :key="s.id" class="flex-shrink-0 w-72 md:w-80 bg-neutral-800 border border-neutral-700 rounded flex flex-col">
            <!-- Stage Header -->
            <div class="px-3 md:px-4 py-2 md:py-3 border-b border-neutral-700" :style="{ backgroundColor: s.color || '#374151' }">
              <div class="flex items-center justify-between gap-2">
                <h2 class="text-white font-semibold text-xs md:text-sm truncate">{{ s.name }}</h2>
              </div>
              <div class="text-white text-xs mt-1">{{ s.totalLeads }} leads</div>
            </div>

            <!-- Cards Container -->
            <div class="flex-1 overflow-y-auto p-2 md:p-3 space-y-2 md:space-y-3" @dragover.prevent @drop="onDrop(s, $event)">
              <div 
                v-for="l in s.leads || []" 
                :key="l.id" 
                :class="[
                  'bg-neutral-700 border border-neutral-600 rounded p-2 md:p-3 text-xs md:text-sm transition',
                  l.converted 
                    ? 'opacity-60 cursor-not-allowed border-green-600 bg-green-900/20' 
                    : 'cursor-move hover:bg-neutral-650 hover:border-neutral-500'
                ]"
                :draggable="!l.converted" 
                @dragstart="onDrag(l)"
              >
                <div class="flex items-start justify-between gap-2 mb-1 md:mb-2">
                  <div class="flex-1">
                    <div class="text-neutral-100 font-medium text-xs md:text-sm truncate cursor-pointer hover:text-blue-400" @click="editLead(l)">{{ l.first_name }} {{ l.last_name }}</div>
                  </div>
                  <div v-if="l.converted" class="flex-shrink-0 px-1.5 py-0.5 rounded bg-green-900/50 text-green-400 text-xs whitespace-nowrap">
                    ✓ Convertido
                  </div>
                </div>
                <div class="mb-1 md:mb-2">
                  <div v-if="l.email" class="text-neutral-400 text-xs truncate cursor-pointer hover:text-neutral-300 transition mt-0.5 md:mt-1" @click="copyToClipboard(l.email)" title="Clique para copiar">{{ l.email }}</div>
                  <div v-if="l.phone" class="text-neutral-400 text-xs truncate cursor-pointer hover:text-neutral-300 transition mt-0.5 md:mt-1" @click="copyToClipboard(l.phone)" title="Clique para copiar">{{ l.phone }}</div>
                  <div v-if="l.source?.name" class="text-neutral-400 text-xs mt-0.5 md:mt-1 truncate">Fonte: {{ l.source.name }}</div>
                  <div v-if="l.created_at" class="text-neutral-500 text-xs mt-1 md:mt-2">Criado: {{ formatDateShort(l.created_at) }}</div>
                </div>
              </div>

              <div v-if="!s.leads || s.leads.length===0" class="text-neutral-500 text-sm text-center py-6">
                Nenhum lead
              </div>
            </div>

            <!-- Load More Button -->
            <div v-if="s.hasMore" class="px-2 md:px-3 py-2 md:py-3 border-t border-neutral-700">
              <button 
                @click="loadMoreLeads(s)" 
                class="w-full px-3 py-2 text-xs rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 transition"
              >
                Carregar mais
              </button>
            </div>
          </div>
        </div>
      </div>
      </div>

    <!-- Modal: Etapas -->
    <div v-if="showStageModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="bg-neutral-800 border border-neutral-700 rounded p-4 w-full max-w-md md:max-w-lg" @click.stop>
        <h3 class="text-lg font-semibold text-neutral-100 mb-3">Gerenciar Etapas</h3>
        <div class="space-y-2">
          <div v-for="s in localStages" :key="s.id" class="flex items-center gap-2">
            <input v-model="s.name" class="flex-1 px-2 py-1 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
            <input v-model.number="s.position" type="number" min="1" class="w-24 px-2 py-1 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
          </div>
          <div class="flex items-center gap-2 mt-2">
            <input v-model="newStageName" placeholder="Nova etapa" class="flex-1 px-2 py-1 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
            <button @click="addStage()" class="px-3 py-1 rounded bg-blue-600 text-white hover:bg-blue-700">Adicionar</button>
          </div>
        </div>
        <div class="mt-4 flex justify-end gap-2">
          <button @click="showStageModal=false" class="px-3 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Fechar</button>
          <button @click="saveStages()" class="px-3 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Salvar</button>
        </div>
      </div>
    </div>

    <!-- Modal: Novo Lead -->
    <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="bg-neutral-800 border border-neutral-700 rounded p-4 w-full max-w-md md:max-w-lg max-h-[90vh] overflow-y-auto" @click.stop>
        <h3 class="text-lg md:text-xl font-semibold text-neutral-100 mb-3">Novo Lead</h3>
        
        <!-- Erros de validação -->
        <div v-if="Object.keys(formErrors).length > 0" class="mb-4 p-3 bg-red-900/20 border border-red-600/30 rounded">
          <ul class="space-y-1">
            <li v-for="(messages, field) in formErrors" :key="field" class="text-sm text-red-400">
              <strong>{{ field }}:</strong> {{ Array.isArray(messages) ? messages[0] : messages }}
            </li>
          </ul>
        </div>

        <!-- Alerta de duplicatas -->
        <div v-if="duplicateConflicts && Object.keys(duplicateConflicts).length > 0" class="mb-4 p-3 bg-red-950 border border-red-700 rounded">
          <div class="text-sm font-semibold text-red-400 mb-2">Conflitos Encontrados:</div>
          <div v-for="(conflicts, fieldName) in duplicateConflicts" :key="fieldName" class="mb-3 last:mb-0">
            <div class="text-xs text-red-300 mb-1">
              <strong>{{ fieldName === 'email' ? 'Email' : 'Telefone' }}:</strong>
            </div>
            <div v-for="(conflict, idx) in conflicts" :key="idx" class="text-xs text-red-200 ml-2 mb-1 flex items-center justify-between">
              <span>
                <span class="font-semibold">{{ conflict.name }}</span>
                <span class="text-red-400 mx-1">-</span>
                <span class="italic text-red-300">({{ conflict.type === 'user' ? 'usuário' : conflict.type === 'company' ? 'empresa' : 'lead' }})</span>
              </span>
              <a :href="conflict.url" class="ml-2 text-blue-400 hover:text-blue-300 underline" target="_blank">Ver</a>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 md:gap-3">
          <div>
            <input v-model="formCreate.first_name" @input="formatName('first_name', $event)" placeholder="Nome" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border text-sm" :class="formErrors.first_name ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="formErrors.first_name" class="text-xs text-red-400 mt-1">{{ Array.isArray(formErrors.first_name) ? formErrors.first_name[0] : formErrors.first_name }}</p>
          </div>
          <div>
            <input v-model="formCreate.last_name" @input="formatName('last_name', $event)" placeholder="Sobrenome" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border text-sm" :class="formErrors.last_name ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="formErrors.last_name" class="text-xs text-red-400 mt-1">{{ Array.isArray(formErrors.last_name) ? formErrors.last_name[0] : formErrors.last_name }}</p>
          </div>
          <div class="md:col-span-2">
            <input v-model="formCreate.email" placeholder="Email" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border text-sm" :class="formErrors.email ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="formErrors.email" class="text-xs text-red-400 mt-1">{{ Array.isArray(formErrors.email) ? formErrors.email[0] : formErrors.email }}</p>
          </div>
          <div class="md:col-span-2">
            <input v-model="formCreate.phone" placeholder="Telefone" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border text-sm" :class="formErrors.phone ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="formErrors.phone" class="text-xs text-red-400 mt-1">{{ Array.isArray(formErrors.phone) ? formErrors.phone[0] : formErrors.phone }}</p>
          </div>
          <div class="md:col-span-2">
            <select v-model.number="formCreate.stage_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border text-sm" :class="formErrors.stage_id ? 'border-red-600' : 'border-neutral-700'">
              <option v-for="s in localStages" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <p v-if="formErrors.stage_id" class="text-xs text-red-400 mt-1">{{ Array.isArray(formErrors.stage_id) ? formErrors.stage_id[0] : formErrors.stage_id }}</p>
          </div>

          <div class="md:col-span-2">
            <select v-model.number="formCreate.source_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border text-sm" :class="formErrors.source_id ? 'border-red-600' : 'border-neutral-700'">
              <option :value="null">Fonte do Lead</option>
              <option v-for="src in (props.sources || [])" :key="src.id" :value="src.id">{{ src.name }}</option>
            </select>
            <p v-if="formErrors.source_id" class="text-xs text-red-400 mt-1">{{ Array.isArray(formErrors.source_id) ? formErrors.source_id[0] : formErrors.source_id }}</p>
          </div>

          <div class="md:col-span-2">
            <input v-model="formCreate.lead_cost" type="text" inputmode="decimal" placeholder="Custo de aquisição do lead" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border text-sm" :class="formErrors.lead_cost ? 'border-red-600' : 'border-neutral-700'" />
            <p v-if="formErrors.lead_cost" class="text-xs text-red-400 mt-1">{{ Array.isArray(formErrors.lead_cost) ? formErrors.lead_cost[0] : formErrors.lead_cost }}</p>
          </div>
        </div>
        <div class="mt-4 flex flex-col md:flex-row justify-end gap-2">
          <button @click="showCreateModal=false" class="px-3 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 text-sm order-2 md:order-1">Cancelar</button>
          <button @click="createLead" class="px-3 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 text-sm order-1 md:order-2">Salvar</button>
        </div>
      </div>
    </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { defineAsyncComponent, ref, computed } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const props = defineProps<{ stages: any[], sources?: any[] }>()
const localStages = ref(props.stages.map(s => ({ ...s })))
const leadsPerStage = ref<Record<number, number>>({})

// Drag-n-drop
let dragging: any = null
function onDrag(lead:any){ 
  // Prevent dragging converted leads
  if (lead.converted) {
    return
  }
  dragging = lead 
}

// tiny helper to read cookie (for CSRF)
function getCookie(name: string){
  const match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()\[\]\\\/\+^])/g, '\\$1') + '=([^;]*)'))
  return match ? decodeURIComponent(match[1]) : null
}

async function onDrop(stage:any, ev:DragEvent){
  if(!dragging) return
  const lead = dragging
  dragging = null

  // optimistic UI update: move card locally
  const fromStage = localStages.value.find((s:any) => (s.id === lead.stage_id))
  const toStage = localStages.value.find((s:any) => (s.id === stage.id))
  if (fromStage) {
    fromStage.leads = (fromStage.leads || []).filter((l:any) => l.id !== lead.id)
  }
  if (toStage) {
    toStage.leads = toStage.leads || []
    toStage.leads.unshift({ ...lead, stage_id: stage.id })
  }

  // server sync via fetch to avoid Inertia JSON warning
  try {
    const token = getCookie('XSRF-TOKEN')
    await fetch(`/admin/leads/${lead.id}/move`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        ...(token ? { 'X-XSRF-TOKEN': token } : {}),
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({ stage_id: stage.id })
    })
    // no UI reload needed; if you want to ensure consistency, uncomment:
    // router.reload({ only: ['stages'] })
  } catch (e) {
    // rollback on failure
    if (toStage) {
      toStage.leads = (toStage.leads || []).filter((l:any) => l.id !== lead.id)
    }
    if (fromStage) {
      fromStage.leads = fromStage.leads || []
      fromStage.leads.unshift(lead)
    }
    alert('Falha ao mover o lead. Tente novamente.')
  }
}

// Manage stages
const showStageModal = ref(false)
const newStageName = ref('')
const showCreateModal = ref(false)
const searchQuery = ref('')
const sourceFilter = ref<number | null>(null)
const stageFilter = ref<number | null>(null)
const currentPage = ref(1)
const itemsPerPage = 10
const formCreate = ref<any>({ first_name: '', last_name: '', email: '', phone: '', stage_id: (props.stages?.[0]?.id ?? null), source_id: null, lead_cost: null })
const formErrors = ref<Record<string, string[]>>({})
const duplicateConflicts = ref<any>({})
const processingValidation = ref(false)

const filteredStages = computed(() => {
  const query = searchQuery.value.toLowerCase().trim()
  const sourceId = sourceFilter.value
  const stageId = stageFilter.value
  
  return localStages.value.map((s: any) => {
    const filtered = (s.leads || []).filter((l: any) => {
      // Filtro por fonte
      if (sourceId !== null && l.source_id !== sourceId) {
        return false
      }
      
      // Filtro por etapa
      if (stageId !== null && l.stage_id !== stageId) {
        return false
      }
      
      // Filtro por busca (nome, email, telefone)
      if (query) {
        const name = `${l.first_name} ${l.last_name}`.toLowerCase()
        const email = (l.email || '').toLowerCase()
        const phone = (l.phone || '').toLowerCase()
        return name.includes(query) || email.includes(query) || phone.includes(query)
      }
      
      return true
    })
    
    // Limitar a exibição aos primeiros N leads
    const displayLimit = leadsPerStage.value[s.id] || 25
    const displayedLeads = filtered.slice(0, displayLimit)
    
    return {
      ...s,
      leads: displayedLeads,
      totalLeads: filtered.length,
      hasMore: filtered.length > displayLimit
    }
  })
})

// Get all leads from all stages (for mobile pagination)
const allLeads = computed(() => {
  return localStages.value.flatMap((s: any) => s.leads || [])
})

// Filter all leads for mobile view (flattened, not grouped by stage)
const filteredLeads = computed(() => {
  const query = searchQuery.value.toLowerCase().trim()
  const sourceId = sourceFilter.value
  const stageId = stageFilter.value
  
  return allLeads.value.filter((l: any) => {
    // Filtro por fonte
    if (sourceId !== null && l.source_id !== sourceId) {
      return false
    }
    
    // Filtro por etapa
    if (stageId !== null && l.stage_id !== stageId) {
      return false
    }
    
    // Filtro por busca (nome, email, telefone)
    if (query) {
      const name = `${l.first_name} ${l.last_name}`.toLowerCase()
      const email = (l.email || '').toLowerCase()
      const phone = (l.phone || '').toLowerCase()
      return name.includes(query) || email.includes(query) || phone.includes(query)
    }
    
    return true
  }).sort((a: any, b: any) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime())
})

// Paginated leads for mobile view
const totalPages = computed(() => Math.ceil(filteredLeads.value.length / itemsPerPage))
const paginatedLeads = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage
  const end = start + itemsPerPage
  return filteredLeads.value.slice(start, end)
})

// Helper function to get stage name by ID
const getStageNameById = (stageId: number) => {
  return localStages.value.find((s: any) => s.id === stageId)?.name || 'N/A'
}

function filterLeads() {
  // Reset to first page when filter changes
  currentPage.value = 1
}
function openStageModal(){ showStageModal.value = true }
function addStage(){ if(!newStageName.value.trim()) return; router.post('/admin/leads/stages', { name: newStageName.value.trim() }, { preserveScroll: true, onSuccess: () => { newStageName.value=''; } }) }
function saveStages(){ const payload = { stages: localStages.value.map((s:any, idx:number)=>({ id: s.id, position: s.position || idx+1 })) }; router.post('/admin/leads/stages/reorder', payload, { preserveScroll: true, onSuccess: () => { showStageModal.value=false } }) }
function copyToClipboard(text:string){ if (!text) return; navigator.clipboard.writeText(text).then(() => toast.success('Copiado!')).catch(() => toast.error('Erro ao copiar')) }
function formatDate(date: string): string {
  const created = new Date(date)
  const now = new Date()
  const diffMs = now.getTime() - created.getTime()
  const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24))
  
  if (diffDays === 0) return 'Hoje'
  if (diffDays === 1) return 'Ontem'
  if (diffDays < 7) return `${diffDays} dias atrás`
  if (diffDays < 30) return `${Math.floor(diffDays / 7)} semanas atrás`
  if (diffDays < 365) return `${Math.floor(diffDays / 30)} meses atrás`
  return `${Math.floor(diffDays / 365)} anos atrás`
}
function formatDateShort(date: string): string {
  if (!date) return '-'
  const d = new Date(date)
  const day = String(d.getDate()).padStart(2, '0')
  const month = String(d.getMonth() + 1).padStart(2, '0')
  const year = d.getFullYear()
  return `${day}/${month}/${year}`
}
function loadMoreLeads(stage:any){
  const currentLimit = leadsPerStage.value[stage.id] || 25
  leadsPerStage.value[stage.id] = currentLimit + 25
  toast.success(`Carregando mais ${Math.min(25, stage.totalLeads - currentLimit)} leads...`)
}
function editLead(l:any){ router.visit(`/admin/leads/${l.id}/show`) }
function openCreateModal(){ showCreateModal.value=true; formErrors.value={}; duplicateConflicts.value={}; formCreate.value={ first_name: '', last_name: '', email: '', phone: '', stage_id: (localStages.value?.[0]?.id ?? null), source_id: null, lead_cost: null } }

async function checkForDuplicates(): Promise<boolean> {
  if (!formCreate.value.email && !formCreate.value.phone) {
    return true
  }
  
  processingValidation.value = true
  duplicateConflicts.value = {}
  
  try {
    const token = getCookie('XSRF-TOKEN')
    const response = await fetch('/admin/leads/check-duplicates', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-XSRF-TOKEN': token || '',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify({
        email: formCreate.value.email || null,
        phone: formCreate.value.phone || null,
      })
    })
    
    const data = await response.json()
    
    if (data.conflicts && Object.keys(data.conflicts).length > 0) {
      duplicateConflicts.value = data.conflicts
      return false
    }
    
    return true
  } catch (error) {
    console.error('Erro ao verificar duplicatas:', error)
    return true
  } finally {
    processingValidation.value = false
  }
}

async function createLead() { 
  // Validação customizada
  const validationErrors: Record<string, string> = {}
  
  if (!formCreate.value.first_name || !formCreate.value.first_name.trim()) {
    validationErrors.first_name = 'Primeiro nome é obrigatório'
  }
  
  if (!formCreate.value.stage_id) {
    validationErrors.stage_id = 'Etapa é obrigatória'
  }
  
  if (!formCreate.value.source_id) {
    validationErrors.source_id = 'Fonte é obrigatória'
  }
  
  // Email OU Telefone é obrigatório (pelo menos um)
  if (!formCreate.value.email && !formCreate.value.phone) {
    validationErrors.email = 'Email ou telefone é obrigatório (pelo menos um dos dois)'
  }
  
  if (Object.keys(validationErrors).length > 0) {
    formErrors.value = validationErrors as any
    const firstError = Object.values(validationErrors)[0]
    toast.error(firstError)
    return
  }
  
  // Clear errors if validation passes
  formErrors.value = {}
  duplicateConflicts.value = {}
  
  const isValid = await checkForDuplicates()
  
  if (!isValid) {
    toast.error('Email ou telefone já estão em uso')
    return
  }
  
  const payload = { 
    ...formCreate.value,
    lead_cost: formCreate.value.lead_cost ? formatCurrencyToDecimal(formCreate.value.lead_cost) : null
  }
  router.post('/admin/leads', payload, {
    preserveState: false,
    onSuccess: () => {
      showCreateModal.value = false
      formErrors.value = {}
      duplicateConflicts.value = {}
      formCreate.value = { first_name: '', last_name: '', email: '', phone: '', stage_id: (localStages.value?.[0]?.id ?? null), source_id: null, lead_cost: null }
      toast.success('Lead criado com sucesso!')
    },
    onError: (err: any) => {
      formErrors.value = err
      const firstError = Object.values(err)[0]
      if (firstError) {
        toast.error(Array.isArray(firstError) ? firstError[0] : firstError)
      }
    }
  })
}

function formatName(field: 'first_name' | 'last_name', event: Event) {
  const input = event.target as HTMLInputElement
  // Remove espaços (não permite espaços)
  let value = input.value.replace(/\s+/g, '')
  // Primeira letra maiúscula, resto minúsculo
  value = value.charAt(0).toUpperCase() + value.slice(1).toLowerCase()
  formCreate.value[field] = value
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
</script>

<style scoped>
.overflow-x-auto {
  scrollbar-width: auto;
  scrollbar-color: rgba(107, 114, 128, 0.8) rgba(31, 41, 55, 1);
}

.overflow-x-auto::-webkit-scrollbar {
  height: 24px;
}

.overflow-x-auto::-webkit-scrollbar-track {
  background: rgb(31, 41, 55);
  border-radius: 4px;
}

.overflow-x-auto::-webkit-scrollbar-thumb {
  background: rgba(107, 114, 128, 0.8);
  border-radius: 12px;
}

.overflow-x-auto::-webkit-scrollbar-thumb:hover {
  background: rgba(107, 114, 128, 1);
}
</style>
