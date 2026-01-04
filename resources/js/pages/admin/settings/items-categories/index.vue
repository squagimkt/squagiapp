<template>
  <AppLayout>
  <Head title="Categoria de Serviços" />

    <section class="p-4 md:p-6 max-w-4xl">
  <h1 class="text-2xl font-bold text-neutral-100 mb-4">Categoria de Serviços</h1>

      <form @submit.prevent="createGroup" class="space-y-3 bg-neutral-900 p-4 rounded border border-neutral-800">
        <div>
          <label class="block text-sm text-neutral-300">Nome</label>
          <input v-model="form.name" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required maxlength="191" />
        </div>
        <div>
          <label class="block text-sm text-neutral-300">Descrição (opcional)</label>
          <textarea v-model="form.description" rows="3" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100"></textarea>
        </div>
        <div class="flex gap-2">
          <button type="submit" :disabled="processingAdd" class="px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">Adicionar</button>
          <button type="button" @click="resetForm" class="px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Limpar</button>
        </div>
      </form>

      <div class="mt-6 overflow-hidden rounded-md border border-neutral-700">
        <table class="min-w-full divide-y divide-neutral-700">
          <thead class="bg-neutral-800 text-neutral-200">
            <tr>
              <th class="px-4 py-3 text-left">Nome</th>
              <th class="px-4 py-3 text-left">Descrição</th>
              <th class="px-4 py-3 text-left">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
            <tr v-for="g in items" :key="g.id" class="hover:bg-neutral-800">
              <td class="px-4 py-3">{{ g.name }}</td>
              <td class="px-4 py-3 text-neutral-300">{{ g.description || '—' }}</td>
              <td class="px-4 py-3 space-x-2">
                <button @click="askDelete(g)" class="px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700 cursor-pointer">Excluir</button>
              </td>
            </tr>
            <tr v-if="!items.length">
              <td colspan="3" class="px-4 py-4 text-neutral-400">Nenhuma categoria cadastrada.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md bg-neutral-900 p-4 rounded" v-click-outside="closeDeleteModal">
          <div class="flex items-center justify-between mb-3">
            <div class="text-lg font-bold">Excluir categoria</div>
            <button @click="closeDeleteModal" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
          </div>
          <div class="text-neutral-200">
            Tem certeza que deseja excluir a categoria <span class="font-semibold">{{ deleteTarget?.name }}</span>?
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
const form = reactive<{ name: string; description: string | null }>({ name: '', description: null })
const processingAdd = ref(false)
const idempotency_key = ref<string>('')

// UUID v4 Generator
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = (Math.random() * 16) | 0
    return ((c === 'x' ? r : (r & 0x3) | 0x8).toString(16))
  })
}

function resetForm() { form.name = ''; form.description = null }

async function reload() {
  try { const res = await fetch('/admin/items_categories/json', { headers: { Accept: 'application/json' } }); items.value = await res.json() } catch (e) { console.error(e) }
}

async function createGroup() {
  if (processingAdd.value === true) return
  if (!form.name) return
  processingAdd.value = true
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
  }
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const res = await fetch('/admin/items_categories', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body: JSON.stringify({ ...form, idempotency_key: idempotency_key.value }) })
    const data = await res.json().catch(() => null)
    if (res.ok) { toast.success('Categoria criada'); resetForm(); idempotency_key.value = ''; processingAdd.value = false; await reload() } else { idempotency_key.value = generateUUID(); processingAdd.value = false; toast.error(data?.message || 'Erro ao criar categoria') }
  } catch (e) { idempotency_key.value = generateUUID(); processingAdd.value = false; console.error(e); toast.error('Erro ao criar categoria') }
}

const showDeleteModal = ref(false)
const deleteTarget = ref<any | null>(null)
function askDelete(t: any) { deleteTarget.value = t; showDeleteModal.value = true }
function closeDeleteModal() { showDeleteModal.value = false; deleteTarget.value = null }

async function performDelete() {
  if (!deleteTarget.value) return
  const id = deleteTarget.value.id
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
  const res = await fetch(`/admin/items_categories/${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } })
    if (res.ok) { toast.success('Categoria excluída'); closeDeleteModal(); await reload() } else { const data = await res.json().catch(() => null); toast.error(data?.message || 'Não foi possível excluir a categoria') }
  } catch (e) { console.error(e); toast.error('Não foi possível excluir a categoria') }
}

onMounted(() => { reload() })
</script>
