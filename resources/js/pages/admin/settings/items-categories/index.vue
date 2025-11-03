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
          <button type="submit" class="px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 cursor-pointer">{{ editingId ? 'Salvar' : 'Adicionar' }}</button>
          <button v-if="editingId" type="button" @click="cancelEdit" class="px-4 py-2 bg-yellow-600 rounded text-white hover:bg-yellow-700 cursor-pointer">Cancelar</button>
          <button v-else type="button" @click="resetForm" class="px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Limpar</button>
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
              <td class="px-4 py-3">
                <div class="relative inline-block">
                  <button @click.prevent="toggleMenu(g.id)" class="p-1 rounded hover:bg-neutral-800">
                    <!-- vertical three dots -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-neutral-100" viewBox="0 0 20 20" fill="currentColor">
                      <path d="M10 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4z" />
                    </svg>
                  </button>
                  <div v-if="activeMenuId === g.id" class="absolute right-0 mt-2 w-40 bg-neutral-900 border border-neutral-700 rounded shadow z-50">
                    <button @click.prevent="startEdit(g); closeMenu()" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Editar</button>
                    <button @click.prevent="askDelete(g); closeMenu()" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Excluir</button>
                  </div>
                </div>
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
const editingId = ref<number | null>(null)
const activeMenuId = ref<number | null>(null)

function resetForm() { form.name = ''; form.description = null; editingId.value = null }

function cancelEdit() { resetForm() }

function startEdit(t: any) {
  form.name = t.name || ''
  form.description = t.description ?? null
  editingId.value = t.id
  // optional: focus the first input
  const el = document.querySelector('input') as HTMLInputElement | null
  if (el) el.focus()
}

function toggleMenu(id: number) {
  activeMenuId.value = activeMenuId.value === id ? null : id
}

function closeMenu() { activeMenuId.value = null }

async function reload() {
  try { const res = await fetch('/admin/items_categories/json', { headers: { Accept: 'application/json' } }); items.value = await res.json() } catch (e) { console.error(e) }
}

async function createGroup() {
  if (!form.name) return
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const url = editingId.value ? `/admin/items_categories/${editingId.value}` : '/admin/items_categories'
    const method = editingId.value ? 'PUT' : 'POST'
    const res = await fetch(url, { method, headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body: JSON.stringify(form) })
    const data = await res.json().catch(() => null)
    if (res.ok) {
      toast.success(editingId.value ? 'Categoria atualizada' : 'Categoria criada')
      resetForm()
      await reload()
    } else {
      toast.error(data?.message || (editingId.value ? 'Erro ao atualizar categoria' : 'Erro ao criar categoria'))
    }
  } catch (e) { console.error(e); toast.error(editingId.value ? 'Erro ao atualizar categoria' : 'Erro ao criar categoria') }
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
