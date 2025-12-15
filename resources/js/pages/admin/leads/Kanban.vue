<template>
  <AppLayout>
    <Head title="Leads - Kanban" />

    <section class="p-4 md:p-6">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold text-neutral-100">Leads - Kanban</h1>
        <div class="flex gap-2">
          <Link href="/admin/leads" title="Modo Lista" class="p-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 cursor-pointer transition">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
            </svg>
          </Link>
          <button @click="openStageModal()" class="px-3 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Gerir Etapas</button>
          <button @click="openCreate()" class="px-3 py-2 rounded bg-green-600 text-white hover:bg-green-700">Novo Lead</button>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
        <div v-for="s in localStages" :key="s.id" class="bg-neutral-800 border border-neutral-700 rounded p-3">
          <div class="flex items-center justify-between mb-3">
            <div class="text-neutral-100 font-semibold">{{ s.name }}</div>
            <button @click="removeStage(s)" class="text-red-400 hover:text-red-300" title="Remover etapa">×</button>
          </div>
          <div class="space-y-2" @dragover.prevent @drop="onDrop(s, $event)">
            <div v-for="l in s.leads || []" :key="l.id" class="bg-neutral-900 border border-neutral-700 rounded p-3 cursor-move" draggable="true" @dragstart="onDrag(l)">
              <div class="text-neutral-100 font-medium">{{ l.first_name }} {{ l.last_name }}</div>
              <div class="text-neutral-400 text-sm">{{ l.email || '-' }}</div>
              <div class="text-neutral-400 text-sm">{{ l.whatsapp || '-' }}</div>
              <div class="mt-2 flex justify-end">
                <button @click="editLead(l)" class="px-2 py-1 text-xs rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Editar</button>
                <button @click="removeLead(l)" class="ml-2 px-2 py-1 text-xs rounded bg-red-700 text-white hover:bg-red-600">Excluir</button>
              </div>
            </div>
            <div v-if="!s.leads || s.leads.length===0" class="text-neutral-500 text-sm">Sem leads</div>
          </div>
        </div>
      </div>
    </section>

    <!-- Modal: Etapas -->
    <div v-if="showStageModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-neutral-800 border border-neutral-700 rounded p-4 w-full max-w-lg" @click.stop>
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

    <!-- Modal: Lead -->
    <div v-if="showLeadModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-neutral-800 border border-neutral-700 rounded p-4 w-full max-w-lg" @click.stop>
        <h3 class="text-lg font-semibold text-neutral-100 mb-3">{{ editing ? 'Editar Lead' : 'Novo Lead' }}</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <input v-model="form.first_name" placeholder="Nome" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
          <input v-model="form.last_name" placeholder="Sobrenome" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
          <input v-model="form.email" placeholder="Email" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 md:col-span-2" :class="errors.email ? 'border-red-600' : 'border-neutral-700'" />
          <input v-model="form.whatsapp" placeholder="WhatsApp" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 md:col-span-2" :class="errors.whatsapp ? 'border-red-600' : 'border-neutral-700'" />
          <select v-model="form.stage_id" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 md:col-span-2">
            <option v-for="s in localStages" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
          <textarea v-model="form.notes" rows="3" placeholder="Notas" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 md:col-span-2"></textarea>
        </div>
        <div class="mt-4 flex justify-end gap-2">
          <button @click="showLeadModal=false" class="px-3 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Cancelar</button>
          <button @click="saveLead()" class="px-3 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Salvar</button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { defineAsyncComponent, ref } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const props = defineProps<{ stages: any[] }>()
const localStages = ref(props.stages.map(s => ({ ...s })))

// Drag-n-drop
let dragging: any = null
function onDrag(lead:any){ dragging = lead }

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
function openStageModal(){ showStageModal.value = true }
function addStage(){ if(!newStageName.value.trim()) return; router.post('/admin/leads/stages', { name: newStageName.value.trim() }, { preserveScroll: true, onSuccess: () => { newStageName.value=''; } }) }
function saveStages(){ const payload = { stages: localStages.value.map((s:any, idx:number)=>({ id: s.id, position: s.position || idx+1 })) }; router.post('/admin/leads/stages/reorder', payload, { preserveScroll: true, onSuccess: () => { showStageModal.value=false } }) }
function removeStage(s:any){ if(confirm('Remover esta etapa? (certifique-se de mover/remover os leads)')) router.delete(`/admin/leads/stages/${s.id}`) }

// Lead modal
const showLeadModal = ref(false)
const editing = ref(false)
const currentId = ref<number|null>(null)
const errors = ref<Record<string, string[]>>({})
const form = ref({ first_name:'', last_name:'', email:'', whatsapp:'', stage_id: (localStages.value?.[0]?.id ?? null), notes:'' })
function openCreate(){ editing.value=false; currentId.value=null; errors.value={}; form.value={ first_name:'', last_name:'', email:'', whatsapp:'', stage_id: (localStages.value?.[0]?.id ?? null), notes:'' }; showLeadModal.value=true }
function editLead(l:any){ editing.value=true; currentId.value=l.id; errors.value={}; form.value={ first_name:l.first_name||'', last_name:l.last_name||'', email:l.email||'', whatsapp:l.whatsapp||'', stage_id:l.stage_id, notes:l.notes||'' }; showLeadModal.value=true }
function saveLead(){ const payload = { ...form.value }; if (editing.value && currentId.value){ router.patch(`/admin/leads/${currentId.value}`, payload, { preserveScroll: true, onSuccess: ()=>{ showLeadModal.value=false; errors.value={}; toast.success('Lead atualizado com sucesso!') }, onError: (err)=>{ errors.value=err; const firstError = Object.values(err)[0]; if (firstError){ toast.error(Array.isArray(firstError) ? firstError[0] : firstError) } } }) } else { router.post('/admin/leads', payload, { preserveScroll: true, onSuccess: ()=>{ showLeadModal.value=false; errors.value={}; toast.success('Lead criado com sucesso!') }, onError: (err)=>{ errors.value=err; const firstError = Object.values(err)[0]; if (firstError){ toast.error(Array.isArray(firstError) ? firstError[0] : firstError) } } }) } }
function removeLead(l:any){ if(confirm('Excluir este lead?')) router.delete(`/admin/leads/${l.id}`, { preserveScroll: true, onSuccess: () => toast.success('Lead excluído com sucesso!') }) }
</script>
