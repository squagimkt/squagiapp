<template>
  <AppLayout>
    <Head title="Modelos de Arte" />

    <section class="p-4 md:p-6 max-w-4xl">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Modelos de Arte</h1>

      <form @submit.prevent="createModel" class="space-y-3 bg-neutral-900 p-4 rounded border border-neutral-800">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Título</label>
            <input v-model="form.title" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required maxlength="191" placeholder="Ex: Capa Facebook" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Unidade</label>
            <select v-model="form.unit" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
              <option value="">Selecionar...</option>
              <option value="cm">Centímetros (cm)</option>
              <option value="inch">Polegadas (inch)</option>
              <option value="px">Pixels (px)</option>
              <option value="mm">Milímetros (mm)</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Largura</label>
            <input v-model="form.width" type="number" step="0.01" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" placeholder="Ex: 1200" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Altura</label>
            <input v-model="form.height" type="number" step="0.01" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" placeholder="Ex: 630" />
          </div>
        </div>

        <div class="flex gap-2">
          <button type="submit" :disabled="processingAdd" class="px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">{{ editingId ? 'Salvar' : 'Adicionar' }}</button>
          <button v-if="editingId" type="button" @click="cancelEdit" class="px-4 py-2 bg-amber-600 rounded text-white hover:bg-amber-700 cursor-pointer">Cancelar</button>
          <button v-else type="button" @click="resetForm" class="px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Limpar</button>
        </div>
      </form>

      <div class="mt-6 overflow-visible rounded-md border border-neutral-700">
        <table class="min-w-full divide-y divide-neutral-700">
          <thead class="bg-neutral-800 text-neutral-200">
            <tr>
              <th class="px-4 py-3 text-left">Título</th>
              <th class="px-4 py-3 text-left">Dimensões</th>
              <th class="px-4 py-3 text-left">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
            <tr v-for="m in items" :key="m.id" class="hover:bg-neutral-800">
              <td class="px-4 py-3">{{ m.title }}</td>
              <td class="px-4 py-3 text-neutral-300">
                <span v-if="m.width || m.height">
                  {{ formatNumber(m.width) }} x {{ formatNumber(m.height) }} {{ m.unit || '' }}
                </span>
                <span v-else class="text-neutral-500">Sem dimensões</span>
              </td>
              <td class="px-4 py-3">
                <div class="relative inline-block">
                  <button @click.prevent="toggleMenu(m.id)" class="p-1 rounded hover:bg-neutral-800">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-neutral-100" viewBox="0 0 20 20" fill="currentColor">
                      <path d="M10 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4z" />
                    </svg>
                  </button>
                  <div v-if="activeMenuId === m.id" class="absolute right-0 mt-2 w-40 bg-neutral-900 border border-neutral-700 rounded shadow z-50">
                    <button @click.prevent="startEdit(m); closeMenu()" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Editar</button>
                    <button @click.prevent="askDelete(m); closeMenu()" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Excluir</button>
                  </div>
                </div>
              </td>
            </tr>
            <tr v-if="!items.length">
              <td colspan="3" class="px-4 py-4 text-neutral-400">Nenhum modelo cadastrado.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md bg-neutral-900 p-4 rounded" v-click-outside="closeDeleteModal">
          <div class="flex items-center justify-between mb-3">
            <div class="text-lg font-bold">Excluir modelo</div>
            <button @click="closeDeleteModal" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
          </div>
          <div class="text-neutral-200">
            Tem certeza que deseja excluir o modelo <span class="font-semibold">{{ deleteTarget?.title }}</span>?
          </div>
          <div class="mt-4 flex justify-end gap-2">
            <button @click="closeDeleteModal" class="px-3 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Cancelar</button>
            <button @click="performDelete" class="px-3 py-2 bg-red-600 rounded text-white hover:bg-red-700 cursor-pointer">Excluir</button>
          </div>
        </div>
      </div>

    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'
import { ref, reactive, onMounted } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()

const items = ref<any[]>([])
const form = reactive<{ title: string; unit: string | null; width: number | null; height: number | null }>(
  { title: '', unit: null, width: null, height: null }
)
const editingId = ref<number | null>(null)
const processingAdd = ref(false)
const idempotency_key = ref<string>('')
const activeMenuId = ref<number | null>(null)

// UUID v4 Generator
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = (Math.random() * 16) | 0
    return ((c === 'x' ? r : (r & 0x3) | 0x8).toString(16))
  })
}

function resetForm() {
  form.title = ''
  form.unit = null
  form.width = null
  form.height = null
}

async function reload() {
  try {
    const res = await fetch('/admin/service-art-models/json', { headers: { Accept: 'application/json' } })
    const data = await res.json()
    items.value = data || []
  } catch (e) {
    console.error(e)
  }
}

async function createModel() {
  if (processingAdd.value === true) return
  if (!form.title) return
  processingAdd.value = true
  if (!editingId.value && !idempotency_key.value) {
    idempotency_key.value = generateUUID()
  }
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    let res
    if (editingId.value) {
      res = await fetch(`/admin/service-art-models/${editingId.value}`, { 
        method: 'PUT', 
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, 
        body: JSON.stringify(form) 
      })
    } else {
      res = await fetch('/admin/service-art-models', { 
        method: 'POST', 
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, 
        body: JSON.stringify({ ...form, idempotency_key: idempotency_key.value }) 
      })
    }
    const data = await res.json().catch(() => null)
    if (res.ok) {
      toast.success(editingId.value ? 'Modelo atualizado' : 'Modelo criado com sucesso')
      resetForm()
      editingId.value = null
      idempotency_key.value = ''
      processingAdd.value = false
      await reload()
    } else if (res.status === 422) {
      idempotency_key.value = generateUUID()
      processingAdd.value = false
      toast.error(data?.message || 'Erro de validação')
    } else {
      idempotency_key.value = generateUUID()
      processingAdd.value = false
      toast.error(data?.message || 'Erro ao criar/atualizar modelo')
    }
  } catch (e) {
    idempotency_key.value = generateUUID()
    processingAdd.value = false
    console.error(e)
    toast.error('Erro ao criar modelo')
  }
}

// Delete modal
const showDeleteModal = ref(false)
const deleteTarget = ref<any | null>(null)
function askDelete(m: any) { deleteTarget.value = m; showDeleteModal.value = true }
function closeDeleteModal() { showDeleteModal.value = false; deleteTarget.value = null }

async function performDelete() {
  if (!deleteTarget.value) return
  const id = deleteTarget.value.id
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const res = await fetch(`/admin/service-art-models/${id}`, { 
      method: 'DELETE', 
      headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } 
    })
    if (res.ok) {
      toast.success('Modelo excluído')
      closeDeleteModal()
      await reload()
    } else {
      const data = await res.json().catch(() => null)
      toast.error(data?.message || 'Não foi possível excluir o modelo')
    }
  } catch (e) {
    console.error(e)
    toast.error('Não foi possível excluir o modelo')
  }
}

onMounted(() => { reload() })

function toggleMenu(id: number) {
  activeMenuId.value = activeMenuId.value === id ? null : id
}

function closeMenu() { activeMenuId.value = null }

function cancelEdit() { editingId.value = null; resetForm() }
function startEdit(m: any) {
  editingId.value = m.id
  form.title = m.title
  form.unit = m.unit ?? null
  form.width = m.width ?? null
  form.height = m.height ?? null
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

// Formata números sem casas decimais desnecessárias
function formatNumber(value: number | null | string): string {
  if (value === null || value === undefined || value === '') return '-'
  const num = Number(value)
  if (isNaN(num)) return String(value)
  
  // Se for um número inteiro, não mostra decimais
  if (Number.isInteger(num)) {
    return String(num)
  }
  
  // Se tiver decimais, mostra até 2 casas
  return num.toFixed(2)
}
</script>
