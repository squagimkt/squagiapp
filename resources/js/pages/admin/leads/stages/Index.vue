<template>
  <AppLayout>
    <Head title="Etapas de Leads" />

    <section class="p-4 md:p-6">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold text-neutral-100">Etapas de Leads</h1>
        <div class="flex gap-2">
          <Link href="/admin/leads" class="px-3 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Voltar para Leads</Link>
        </div>
      </div>

      <div class="bg-neutral-800 rounded-lg overflow-hidden p-4">
        <div class="mb-4">
          <form @submit.prevent="addStage">
            <div class="flex gap-2 items-center">
              <input v-model="newName" placeholder="Nome da etapa" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 flex-1" />
              <input v-model.number="newPosition" type="number" min="1" placeholder="Posição" class="w-28 px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              <button type="submit" :disabled="processingAdd" class="px-3 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">Adicionar</button>
            </div>
            <p class="text-sm text-neutral-400 mt-2">Observação: as etapas <strong>Lead</strong> e <strong>Vendido</strong> não podem ser removidas.</p>
          </form>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-700">
              <tr>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">ID</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Nome</th>
                <th class="px-4 py-3 text-left text-sm font-semibold text-neutral-300">Posição</th>
                <th class="px-4 py-3 text-center text-sm font-semibold text-neutral-300">Ações</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <tr v-for="s in stagesLocal" :key="s.id">
                <td class="px-4 py-3 text-neutral-100">{{ s.id }}</td>
                <td class="px-4 py-3 text-neutral-100">{{ s.name }}</td>
                <td class="px-4 py-3 text-neutral-300">{{ s.position || '-' }}</td>
                <td class="px-4 py-3 text-center">
                  <button @click="openEdit(s)" class="px-2 py-1 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Editar</button>
                  <button @click="confirmRemove(s)" class="ml-2 px-2 py-1 rounded bg-red-700 text-white hover:bg-red-600">Excluir</button>
                </td>
              </tr>
              <tr v-if="stagesLocal.length===0">
                <td colspan="4" class="px-4 py-6 text-center text-neutral-400">Nenhuma etapa encontrada</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Edit modal -->
        <div v-if="editing" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
          <div class="bg-neutral-800 border border-neutral-700 rounded p-4 w-full max-w-md" @click.stop>
            <h3 class="text-lg font-semibold text-neutral-100 mb-3">Editar Etapa</h3>
            <div class="grid grid-cols-1 gap-3">
              <input v-model="editForm.name" placeholder="Nome da etapa" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              <input v-model.number="editForm.position" type="number" min="1" placeholder="Posição" class="px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
            </div>
            <div class="mt-4 flex justify-end gap-2">
              <button @click="closeEdit" class="px-3 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Cancelar</button>
              <button @click="saveEdit" class="px-3 py-2 rounded bg-blue-600 text-white hover:bg-blue-700">Salvar</button>
            </div>
          </div>
        </div>

      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { defineAsyncComponent, ref } from 'vue'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const props = defineProps<{ stages: any[] }>()
const stagesLocal = ref(props.stages ? props.stages.map(s => ({ ...s })) : [])

const newName = ref('')
const newPosition = ref<number | null>(null)
const processingAdd = ref(false)
const idempotency_key = ref<string>('')

// UUID v4 Generator
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = (Math.random() * 16) | 0
    return ((c === 'x' ? r : (r & 0x3) | 0x8).toString(16))
  })
}

const editing = ref(false)
const editForm = ref({ id: null as number | null, name: '', position: 1 })

function refreshFromServer(){
  // Reload stages prop via inertia (reload page) to get fresh data; avoid heavy reload in this simple page
  router.get('/admin/leads/stages', {}, { preserveState: false, preserveScroll: true })
}

async function addStage(){
  // Layer 1: Guard clause - block if already processing
  if (processingAdd.value === true) return
  
  const name = (newName.value || '').trim()
  if(!name) return alert('Informe o nome da etapa')
  
  // Layer 2: Disable immediately
  processingAdd.value = true
  
  // Layer 3: Generate UUID once
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
  }
  
  const payload:any = { name, position: newPosition.value || undefined, idempotency_key: idempotency_key.value }
  router.post('/admin/leads/stages', payload, {
    preserveScroll: true,
    onSuccess: () => {
      newName.value = ''
      newPosition.value = null
      idempotency_key.value = '' // reset for next submission
      processingAdd.value = false
      // reload list
      setTimeout(() => refreshFromServer(), 300)
    },
    onError: () => {
      // Layer 4: On error - regenerate key and re-enable
      idempotency_key.value = generateUUID()
      processingAdd.value = false
    }
  })
}

function openEdit(s:any){
  editing.value = true
  editForm.value = { id: s.id, name: s.name, position: s.position || 1 }
}
function closeEdit(){ editing.value = false }
function saveEdit(){
  if(!editForm.value.id) return
  const payload = { name: editForm.value.name, position: editForm.value.position }
  router.patch(`/admin/leads/stages/${editForm.value.id}`, payload, { preserveScroll: true, onSuccess: () => { editing.value = false; setTimeout(() => refreshFromServer(), 300) } })
}

function confirmRemove(s:any){
  const protectedNames = ['lead','vendido']
  if(protectedNames.includes((s.name||'').toLowerCase())){
    return alert('Esta etapa é protegida e não pode ser removida.')
  }
  if(confirm('Remover esta etapa?')){
    router.delete(`/admin/leads/stages/${s.id}`, { preserveScroll: true, onSuccess: () => { setTimeout(() => refreshFromServer(), 300) } })
  }
}
</script>
