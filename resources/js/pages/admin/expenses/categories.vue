<template>
  <AppLayout>
    <Head title="Categorias de Despesa" />

    <section class="p-4 md:p-6 max-w-4xl">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Categorias de Despesa</h1>

      <!-- Create form -->
      <form @submit.prevent="createCategory" class="space-y-3 bg-neutral-900 p-4 rounded border border-neutral-800">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Nome</label>
            <input v-model="form.name" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required maxlength="100" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Categoria pai (opcional)</label>
            <select v-model="form.category_id" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
              <option :value="null">— Nenhuma (categoria raiz)</option>
              <option v-for="c in parentOptions" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block text-sm text-neutral-300">Descrição (opcional)</label>
          <textarea v-model="form.description" rows="3" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" />
        </div>
        <div class="flex gap-2">
          <button type="submit" :disabled="processingAdd" class="px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">Adicionar</button>
          <button type="button" @click="resetForm" class="px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Limpar</button>
        </div>
      </form>

      <!-- List: Desktop/Tablet -->
      <div class="mt-6 overflow-hidden rounded-md border border-neutral-700 hidden sm:block">
        <table class="min-w-full divide-y divide-neutral-700">
          <thead class="bg-neutral-800 text-neutral-200">
            <tr>
              <th class="px-4 py-3 text-left">Nome</th>
              <th class="px-4 py-3 text-left">Descrição</th>
              <th class="px-4 py-3 text-left">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
            <tr v-for="c in orderedCategories" :key="c.id" class="hover:bg-neutral-800">
              <td class="px-4 py-3">
                <div class="flex items-center" :style="{ paddingLeft: `${(c._depth || 0) * 16}px` }">
                  <span v-if="c._depth" class="text-neutral-500 mr-2">↳</span>
                  <span>{{ c.name }}</span>
                </div>
              </td>
              <td class="px-4 py-3 text-neutral-300">
                <div class="flex items-center gap-2">
                  <span class="block max-w-[360px] overflow-hidden text-ellipsis whitespace-nowrap">{{ c.description || '—' }}</span>
                  <button v-if="c.description" @click="openDescModal(c)" class="cursor-pointer underline">Ver</button>
                </div>
              </td>
              <td class="px-4 py-3 space-x-2">
                <button @click="askDelete(c)" class="px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700 cursor-pointer">Excluir</button>
              </td>
            </tr>
            <tr v-if="!categories.length">
              <td colspan="3" class="px-4 py-4 text-neutral-400">Nenhuma categoria cadastrada.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- List: Mobile (cards) -->
      <div class="sm:hidden mt-6 space-y-3">
        <div v-for="c in orderedCategories" :key="c.id" class="p-4 bg-neutral-900 rounded-lg border border-neutral-800">
          <div class="text-sm text-neutral-400">Nome</div>
          <div class="text-neutral-100 font-medium">
            <span v-if="c._depth" class="text-neutral-500 mr-1">↳</span>
            {{ c.name }}
          </div>
          <div class="mt-2 text-sm text-neutral-400">Descrição</div>
          <div class="text-neutral-300">
            <span class="block overflow-hidden text-ellipsis whitespace-nowrap">{{ c.description || '—' }}</span>
            <button v-if="c.description" @click="openDescModal(c)" class="mt-1 cursor-pointer underline">Ver descrição</button>
          </div>
          <div class="mt-3 flex justify-end">
            <button @click="askDelete(c)" class="px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700 cursor-pointer">Excluir</button>
          </div>
        </div>
        <div v-if="!categories.length" class="text-neutral-400">Nenhuma categoria cadastrada.</div>
      </div>
      
      <!-- Description Modal -->
      <div v-if="showDescModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-lg bg-neutral-900 p-4 rounded mx-4" v-click-outside="closeDescModal">
          <div class="flex items-center justify-between mb-3">
            <div class="text-lg font-bold">Descrição — {{ descModal?.name }}</div>
            <button @click="closeDescModal" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
          </div>
          <div class="text-neutral-200 whitespace-pre-wrap">{{ descModal?.description }}</div>
          <div class="mt-4 text-right">
            <button @click="closeDescModal" class="px-3 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Fechar</button>
          </div>
        </div>
      </div>

      <!-- Delete Confirmation Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md bg-neutral-900 p-4 rounded" v-click-outside="closeDeleteModal">
          <div class="flex items-center justify-between mb-3">
            <div class="text-lg font-bold">Excluir categoria</div>
            <button @click="closeDeleteModal" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
          </div>
          <div class="text-neutral-200">
            Tem certeza que deseja excluir a categoria <span class="font-semibold">{{ deleteTarget?.name }}</span>?
          </div>
          <div class="text-neutral-400 text-sm mt-2">
            Observação: não é possível excluir categorias que possuam despesas vinculadas ou subcategorias.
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
import { ref, reactive, computed, onMounted } from 'vue'
import { useToast } from 'vue-toastification'

const props = defineProps<{ categories: Array<any> }>()
const toast = useToast()

const categories = ref<any[]>(props.categories || [])
const form = reactive<{ name: string; description: string | null; category_id: number | null }>({
  name: '',
  description: null,
  category_id: null,
})
const processingAdd = ref(false)
const idempotency_key = ref<string>('')

// UUID v4 Generator
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = (Math.random() * 16) | 0
    return ((c === 'x' ? r : (r & 0x3) | 0x8).toString(16))
  })
}

const parentOptions = computed(() => categories.value)

// Helper: pega ID do pai com fallback (category_id ou parent?.id)
function getParentId(c: any): number | null {
  if (c == null) return null
  if (typeof c.category_id !== 'undefined' && c.category_id !== null) return c.category_id
  if (c.parent && typeof c.parent.id !== 'undefined') return c.parent.id
  return null
}

// Computa uma lista achatada ordenada por hierarquia (pai seguido dos filhos)
const orderedCategories = computed<any[]>(() => {
  const list = Array.isArray(categories.value) ? categories.value.slice() : []
  const byParent = new Map<number | null, any[]>()
  for (const c of list) {
    const pid = getParentId(c)
    const arr = byParent.get(pid) || []
    arr.push(c)
    byParent.set(pid, arr)
  }
  // Ordena alfabeticamente por nome em cada nível
  for (const [k, arr] of byParent) {
    arr.sort((a, b) => String(a.name || '').localeCompare(String(b.name || ''), 'pt-BR'))
    byParent.set(k, arr)
  }
  const result: any[] = []
  const visit = (parentId: number | null, depth: number) => {
    const children = byParent.get(parentId) || []
    for (const c of children) {
      // anota profundidade para identação visual
      const item = { ...c, _depth: depth }
      result.push(item)
      visit(c.id, depth + 1)
    }
  }
  visit(null, 0)
  return result
})

function resetForm() {
  form.name = ''
  form.description = null
  form.category_id = null
}

async function reload() {
  try {
    const res = await fetch('/admin/expenses/categories/json', { headers: { Accept: 'application/json' } })
    const data = await res.json()
    categories.value = data || []
  } catch (e) {
    console.error(e)
  }
}

async function createCategory() {
  if (processingAdd.value === true) return
  if (!form.name) return
  processingAdd.value = true
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
  }
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const res = await fetch('/admin/expenses/categories', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' },
      body: JSON.stringify({ ...form, idempotency_key: idempotency_key.value }),
    })
    const data = await res.json().catch(() => null)
    if (res.ok) {
      toast.success('Categoria criada com sucesso')
      resetForm()
      idempotency_key.value = ''
      processingAdd.value = false
      await reload()
    } else {
      idempotency_key.value = generateUUID()
      processingAdd.value = false
      toast.error(data?.message || 'Erro ao criar categoria')
    }
  } catch (e) {
    idempotency_key.value = generateUUID()
    processingAdd.value = false
    console.error(e)
    toast.error('Erro ao criar categoria')
  }
}

// Delete confirmation modal state and actions
const showDeleteModal = ref(false)
const deleteTarget = ref<any | null>(null)

function askDelete(c: any) {
  deleteTarget.value = c
  showDeleteModal.value = true
}

function closeDeleteModal() {
  showDeleteModal.value = false
  deleteTarget.value = null
}

async function performDelete() {
  if (!deleteTarget.value) return
  const id = deleteTarget.value.id
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const res = await fetch(`/admin/expenses/categories/${id}`, {
      method: 'DELETE',
      headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
    })
    if (res.ok) {
      toast.success('Categoria excluída')
      closeDeleteModal()
      await reload()
    } else {
      const data = await res.json().catch(() => null)
      toast.error(data?.message || 'Não foi possível excluir a categoria')
    }
  } catch (e) {
    console.error(e)
    toast.error('Não foi possível excluir a categoria')
  }
}

onMounted(() => {
  if (!categories.value?.length) reload()
})

// Description modal state
const showDescModal = ref(false)
const descModal = ref<{ name: string; description: string } | null>(null)

function openDescModal(c: any) {
  descModal.value = { name: c.name, description: c.description }
  showDescModal.value = true
}
function closeDescModal() {
  showDescModal.value = false
  descModal.value = null
}
</script>
