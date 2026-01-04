<template>
  <AppLayout>
    <Head title="Fontes de Leads" />

    <section class="p-4 md:p-6 max-w-4xl">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Fontes de Leads</h1>

      <!-- Create form -->
      <div class="bg-neutral-900 rounded-lg border border-neutral-700 overflow-hidden">
        <form @submit.prevent="addSource" class="space-y-3 p-4">
          <div>
            <label class="block text-sm text-neutral-300">Nome</label>
            <input ref="nameInput" v-model.trim="newName" name="name" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required maxlength="120" />
            <p v-if="newNameError" class="text-sm text-red-400 mt-1">{{ newNameError }}</p>
          </div>
          <div class="flex gap-2">
            <button type="submit" :disabled="processingAdd" class="px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">Adicionar</button>
            <button type="button" @click="resetForm" class="px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Limpar</button>
          </div>
        </form>
      </div>

      <!-- List: Desktop/Tablet -->
      <div class="mt-6 overflow-hidden rounded-lg border border-neutral-700 hidden sm:block bg-neutral-900">
        <table class="w-full">
          <thead class="bg-neutral-800 text-neutral-200">
            <tr>
              <th class="px-4 py-3 text-left">Nome</th>
              <th class="px-4 py-3 text-left">Ações</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-neutral-800">
            <tr v-for="s in sourcesLocal" :key="s.id" class="hover:bg-neutral-800">
              <td class="px-4 py-3 text-neutral-100">{{ s.name }}</td>
              <td class="px-4 py-3 space-x-2">
                <button @click="openEdit(s)" class="px-3 py-1 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 cursor-pointer">Editar</button>
                <button @click="askDelete(s)" class="px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700 cursor-pointer">Excluir</button>
              </td>
            </tr>
            <tr v-if="sourcesLocal.length===0">
              <td colspan="2" class="px-4 py-4 text-center text-neutral-400">Nenhuma fonte cadastrada.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- List: Mobile (cards) -->
      <div class="sm:hidden mt-6 space-y-3">
        <div v-for="s in sourcesLocal" :key="s.id" class="p-4 bg-neutral-900 rounded-lg border border-neutral-800">
          <div class="text-sm text-neutral-400">Nome</div>
          <div class="text-neutral-100 font-medium">{{ s.name }}</div>
          <div class="mt-3 flex justify-end gap-2">
            <button @click="openEdit(s)" class="px-3 py-1 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600 cursor-pointer">Editar</button>
            <button @click="askDelete(s)" class="px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700 cursor-pointer">Excluir</button>
          </div>
        </div>
        <div v-if="sourcesLocal.length===0" class="text-neutral-400">Nenhuma fonte cadastrada.</div>
      </div>

      <!-- Edit modal -->
      <div v-if="editing" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md bg-neutral-900 p-4 rounded border border-neutral-700" v-click-outside="closeEdit">
          <div class="flex items-center justify-between mb-3">
            <div class="text-lg font-bold text-neutral-100">Editar Fonte</div>
            <button @click="closeEdit" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
          </div>
          <div class="space-y-3">
            <div>
              <label class="block text-sm text-neutral-300">Nome</label>
              <input v-model.trim="editForm.name" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" maxlength="120" />
            </div>
          </div>
          <div class="mt-4 flex justify-end gap-2">
            <button @click="closeEdit" class="px-3 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Cancelar</button>
            <button @click="saveEdit" class="px-3 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 cursor-pointer">Salvar</button>
          </div>
        </div>
      </div>

      <!-- Delete Confirmation Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md bg-neutral-900 p-4 rounded border border-neutral-700" v-click-outside="closeDeleteModal">
          <div class="flex items-center justify-between mb-3">
            <div class="text-lg font-bold text-neutral-100">Excluir fonte</div>
            <button @click="closeDeleteModal" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
          </div>
          <div class="text-neutral-200">
            Tem certeza que deseja excluir a fonte <span class="font-semibold">{{ deleteTarget?.name }}</span>?
          </div>
          <div class="mt-4 flex justify-end gap-2">
            <button @click="closeDeleteModal" class="px-3 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Cancelar</button>
            <button @click="performDelete" class="px-3 py-2 bg-red-600 rounded text-white hover:bg-red-700 cursor-pointer">Excluir</button>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template><script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { defineAsyncComponent, ref } from 'vue'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const props = defineProps<{ sources: any[] }>()
const sourcesLocal = ref(props.sources ? props.sources.map(s => ({ ...s })) : [])

const newName = ref('')
const newPosition = ref<number | null>(null)
const newNameError = ref<string | null>(null)
const nameInput = ref<HTMLInputElement | null>(null)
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

const showDeleteModal = ref(false)
const deleteTarget = ref<any | null>(null)

function refreshFromServer(){
  router.get('/admin/leads/sources', {}, { preserveState: false, preserveScroll: true })
}

function resetForm(){
  newName.value = ''
  newPosition.value = null
  newNameError.value = null
}

async function addSource(){
  // Layer 1: Guard clause - block if already processing
  if (processingAdd.value === true) return
  
  newNameError.value = null
  const name = (newName.value || '').trim()
  if(!name){
    newNameError.value = 'Informe o nome da fonte'
    setTimeout(() => nameInput.value?.focus(), 50)
    return
  }
  
  // Layer 2: Disable immediately
  processingAdd.value = true
  
  // Layer 3: Generate UUID once
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
  }
  
  const payload:any = { name, idempotency_key: idempotency_key.value }
  router.post('/admin/leads/sources', payload, {
    preserveScroll: true,
    onSuccess: () => {
      resetForm()
      idempotency_key.value = '' // reset for next submission
      processingAdd.value = false
      setTimeout(() => refreshFromServer(), 300)
    },
    onError: (errors:any) => {
      // Layer 4: On error - regenerate key and re-enable
      idempotency_key.value = generateUUID()
      processingAdd.value = false
      if(errors && errors.name){
        newNameError.value = Array.isArray(errors.name) ? errors.name[0] : String(errors.name)
        setTimeout(() => nameInput.value?.focus(), 50)
      }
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
  const payload = { name: editForm.value.name }
  router.patch(`/admin/leads/sources/${editForm.value.id}`, payload, { preserveScroll: true, onSuccess: () => { editing.value = false; setTimeout(() => refreshFromServer(), 300) } })
}

function askDelete(s:any){
  deleteTarget.value = s
  showDeleteModal.value = true
}

function closeDeleteModal(){
  showDeleteModal.value = false
  deleteTarget.value = null
}

function performDelete(){
  if(!deleteTarget.value) return
  router.delete(`/admin/leads/sources/${deleteTarget.value.id}`, { preserveScroll: true, onSuccess: () => { closeDeleteModal(); setTimeout(() => refreshFromServer(), 300) } })
}
</script>
