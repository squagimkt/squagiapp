<template>
  <AppLayout>
    <Head title="Leads" />

    <section class="p-4 md:p-6">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold text-neutral-100">Leads</h1>
        <div class="flex gap-2">
          <Link href="/admin/leads/kanban" title="Modo Kanban" class="p-2 rounded bg-blue-600 text-white hover:bg-blue-700 cursor-pointer transition">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125Z" />
            </svg>
          </Link>
          <button @click="openCreate()" class="px-3 py-2 rounded bg-white text-black hover:bg-neutral-100 border border-neutral-200">Novo</button>
        </div>
      </div>

      <div class="flex flex-col sm:flex-row gap-3 mb-4 items-stretch sm:items-center">
        <div class="flex items-center gap-3 flex-1">
          <select v-model.number="filters.perPage" @change="search(true)" class="px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700">
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
          </select>

          <input v-model="filters.q" @input="debouncedSearch" placeholder="Pesquisar" class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border" :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }" />
        </div>

        <div class="flex items-center gap-3">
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

      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Nome</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Email</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">WhatsApp</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Etapa</th>
                <th class="px-4 py-3 text-center text-sm font-semibold text-neutral-300">Ações</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <tr v-for="l in leads.data" :key="l.id">
                <td class="px-4 py-3 text-neutral-100">{{ l.first_name }} {{ l.last_name }}</td>
                <td class="px-4 py-3 text-neutral-300">{{ l.email || '-' }}</td>
                <td class="px-4 py-3 text-neutral-300">{{ l.whatsapp || '-' }}</td>
                <td class="px-4 py-3 text-neutral-300">{{ l.stage?.name }}</td>
                <td class="px-4 py-3 text-center">
                  <button @click="editLead(l)" class="px-2 py-1 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Editar</button>
                  <button @click="removeLead(l)" class="ml-2 px-2 py-1 rounded bg-red-700 text-white hover:bg-red-600">Excluir</button>
                </td>
              </tr>
              <tr v-if="!leads.data || leads.data.length===0">
                <td colspan="5" class="px-4 py-6 text-center text-neutral-400">Nenhum lead encontrado</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div v-if="leads.last_page>1" class="mt-4 flex justify-center">
        <div class="flex gap-2">
          <button @click="changePage(leads.current_page-1)" :disabled="leads.current_page===1" class="px-3 py-1 rounded border border-neutral-700 text-neutral-300 disabled:opacity-50">«</button>
          <button v-for="p in pages" :key="p" @click="changePage(p)" class="px-3 py-1 rounded border border-neutral-700" :class="p===leads.current_page ? 'bg-blue-600 text-white' : 'text-neutral-300 hover:bg-neutral-700'">{{ p }}</button>
          <button @click="changePage(leads.current_page+1)" :disabled="leads.current_page===leads.last_page" class="px-3 py-1 rounded border border-neutral-700 text-neutral-300 disabled:opacity-50">»</button>
        </div>
      </div>
    </section>

    <!-- Modal simples de criar/editar -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-neutral-800 border border-neutral-700 rounded p-4 w-full max-w-lg" @click.stop>
        <h3 class="text-lg font-semibold text-neutral-100 mb-3">{{ editing ? 'Editar Lead' : 'Novo Lead' }}</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <input v-model="form.first_name" placeholder="Nome" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
          <input v-model="form.last_name" placeholder="Sobrenome" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
          <input v-model="form.email" placeholder="Email" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 md:col-span-2" />
          <input v-model="form.whatsapp" placeholder="WhatsApp" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 md:col-span-2" />
          <select v-model="form.stage_id" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 md:col-span-2">
            <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>

          <select v-model="form.source_id" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 md:col-span-2">
            <option v-for="src in (props.sources || [])" :key="src.id" :value="src.id">{{ src.name }}</option>
          </select>
          <textarea v-model="form.notes" rows="3" placeholder="Notas" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 md:col-span-2"></textarea>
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
import { Head, Link, router } from '@inertiajs/vue3'
import { defineAsyncComponent, ref, computed } from 'vue'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const props = defineProps<{ leads: any, stages: any[], sources?: any[], filters: any }>()
const filters = ref({ q: props.filters?.q || '', stage_id: props.filters?.stage_id || '', source_id: props.filters?.source_id || '', perPage: props.filters?.perPage || 10 })

let timer: number | undefined
function debouncedSearch() { if (timer) clearTimeout(timer); timer = window.setTimeout(() => search(true), 200) }
function search(immediate = false) {
  const query = { q: filters.value.q || undefined, stage_id: filters.value.stage_id || undefined, source_id: filters.value.source_id || undefined, perPage: filters.value.perPage || 10 }
  router.get('/admin/leads', query, { preserveState: false, preserveScroll: true, replace: true })
}
function changePage(p: number){ router.get('/admin/leads', { q: filters.value.q || undefined, stage_id: filters.value.stage_id || undefined, source_id: filters.value.source_id || undefined, perPage: filters.value.perPage || 10, page: p }, { preserveState: false, preserveScroll: true, replace: true }) }
const pages = computed(() => {
  const total = props.leads.last_page || 1; const cur = props.leads.current_page || 1; const out: number[] = []; const max=5; let start=Math.max(1, cur-Math.floor(max/2)); const end=Math.min(total, start+max-1); if(end-start<max-1){ start=Math.max(1, end-max+1)}; for(let i=start;i<=end;i++){ out.push(i)}; return out
})

const showModal = ref(false)
const editing = ref(false)
const currentId = ref<number | null>(null)
const form = ref({ first_name: '', last_name: '', email: '', whatsapp: '', stage_id: (props.stages?.[0]?.id ?? null), source_id: (props.sources?.[0]?.id ?? null), notes: '' })

function openCreate(){ editing.value=false; currentId.value=null; form.value = { first_name: '', last_name: '', email: '', whatsapp: '', stage_id: (props.stages?.[0]?.id ?? null), source_id: (props.sources?.[0]?.id ?? null), notes: '' }; showModal.value=true }
function editLead(l:any){ editing.value=true; currentId.value=l.id; form.value={ first_name: l.first_name||'', last_name: l.last_name||'', email: l.email||'', whatsapp: l.whatsapp||'', stage_id: l.stage_id, source_id: l.source_id || null, notes: l.notes||'' }; showModal.value=true }
function closeModal(){ showModal.value=false }
async function save(){
  const payload = { ...form.value }
  if (editing.value && currentId.value){
    router.patch(`/admin/leads/${currentId.value}`, payload, { preserveScroll: true, onSuccess: () => { showModal.value=false } })
  } else {
    router.post('/admin/leads', payload, { preserveScroll: true, onSuccess: () => { showModal.value=false } })
  }
}
function removeLead(l:any){ if(confirm('Excluir este lead?')) router.delete(`/admin/leads/${l.id}`, { preserveScroll: true }) }
</script>
