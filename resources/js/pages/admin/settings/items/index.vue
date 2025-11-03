<template>
  <AppLayout>
  <Head title="Serviços" />

    <section class="p-4 md:p-6 max-w-4xl">
  <h1 class="text-2xl font-bold text-neutral-100 mb-4">Serviços</h1>

      <form @submit.prevent="createItem" class="space-y-3 bg-neutral-900 p-4 rounded border border-neutral-800">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Nome</label>
            <input v-model="form.name" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required maxlength="191" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Categoria (opcional)</label>
            <select v-model="form.group_invoice_id" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
              <option :value="null">— Nenhum —</option>
              <option v-for="g in groups" :key="g.id" :value="g.id">{{ g.name }}</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Unidade</label>
            <input v-model="form.unit" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Valor</label>
            <!-- Accept BR format with comma; we'll normalize before sending -->
            <input v-model="form.value" type="text" inputmode="decimal" placeholder="0,00" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Ativo</label>
            <select v-model="form.active" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
              <option :value="true">Sim</option>
              <option :value="false">Não</option>
            </select>
          </div>
        </div>

        <div>
          <label class="block text-sm text-neutral-300">Descrição (opcional)</label>
          <textarea v-model="form.description" rows="2" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100"></textarea>
        </div>

        <div class="flex gap-2">
          <button type="submit" class="px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 cursor-pointer">{{ editingId ? 'Salvar' : 'Adicionar' }}</button>
          <button v-if="editingId" type="button" @click="cancelEdit" class="px-4 py-2 bg-yellow-600 rounded text-white hover:bg-yellow-700 cursor-pointer">Cancelar</button>
          <button v-else type="button" @click="resetForm" class="px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Limpar</button>
        </div>
      </form>

      <div class="mt-4 mb-2 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <select v-model="pageSize" aria-label="Mostrar" class="p-2 h-10 rounded bg-neutral-800 text-neutral-100 w-16">
            <option :value="10">10</option>
            <option :value="25">25</option>
            <option :value="50">50</option>
            <option :value="100">100</option>
            <option :value="0">Todos</option>
          </select>

          <input v-model="search" placeholder="Pesquisar" aria-label="Pesquisar serviço" class="w-48 p-2 h-10 rounded bg-neutral-800 text-neutral-100" />
        </div>

        <div class="flex items-center gap-3">
          <select v-model="filterCategory" class="p-2 h-10 rounded bg-neutral-800 text-neutral-100">
            <option :value="null">Todas categorias</option>
            <option v-for="g in groups" :key="g.id" :value="g.id">{{ g.name }}</option>
          </select>

          <select v-model="filterStatus" class="p-2 h-10 rounded bg-neutral-800 text-neutral-100">
            <option :value="null">Todos status</option>
            <option :value="true">Ativos</option>
            <option :value="false">Inativos</option>
          </select>
        </div>
      </div>

      <div class="mt-2 overflow-visible rounded-md border border-neutral-700">
        <table class="min-w-full divide-y divide-neutral-700">
          <thead class="bg-neutral-800 text-neutral-200">
            <tr>
              <th class="px-4 py-3 text-left">Nome</th>
              <th class="px-4 py-3 text-left">Categoria</th>
              <th class="px-4 py-3 text-left">Valor</th>
              <th class="px-4 py-3 text-left">Status</th>
              <th class="px-4 py-3 text-left">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
            <tr v-for="it in items" :key="it.id" class="hover:bg-neutral-800">
              <td class="px-4 py-3">{{ it.name }}</td>
              <td class="px-4 py-3 text-neutral-300">{{ it.group?.name || '—' }}</td>
              <td class="px-4 py-3">{{ formatCurrency(it.value) }}</td>
              <td class="px-4 py-3">
                <button
                  :aria-pressed="it.active"
                  :disabled="(updating[it.id] === true)"
                  @click.prevent="toggleActive(it)"
                  class="relative inline-flex items-center h-6 rounded-full transition-colors focus:outline-none"
                  :class="it.active ? 'w-12 bg-green-500' : 'w-12 bg-neutral-700'"
                  title="Ativar / Desativar serviço"
                >
                  <span :class="it.active ? 'translate-x-6' : 'translate-x-0'" class="inline-block w-5 h-5 bg-white rounded-full transform transition-transform"></span>
                </button>
              </td>
              <td class="px-4 py-3">
                <div class="relative inline-block">
                  <button @click.prevent="toggleMenu(it.id)" class="p-1 rounded hover:bg-neutral-800">
                    <!-- vertical three dots -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-neutral-100" viewBox="0 0 20 20" fill="currentColor">
                      <path d="M10 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4z" />
                    </svg>
                  </button>
                  <div v-if="activeMenuId === it.id" class="absolute right-0 mt-2 w-40 bg-neutral-900 border border-neutral-700 rounded shadow z-50">
                    <button @click.prevent="startEdit(it); closeMenu()" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Editar</button>
                    <button @click.prevent="askDelete(it); closeMenu()" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Excluir</button>
                  </div>
                </div>
              </td>
            </tr>
            <tr v-if="!items.length">
              <td colspan="5" class="px-4 py-4 text-neutral-400">Nenhum serviço cadastrado.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md bg-neutral-900 p-4 rounded" v-click-outside="closeDeleteModal">
          <div class="flex items-center justify-between mb-3">
            <div class="text-lg font-bold">Excluir item</div>
            <button @click="closeDeleteModal" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
          </div>
          <div class="text-neutral-200">
            Tem certeza que deseja excluir o item <span class="font-semibold">{{ deleteTarget?.name }}</span>?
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
import { ref, reactive, onMounted, watch } from 'vue'
import { useToast } from 'vue-toastification'

  const toast = useToast()
const items = ref<any[]>([])
const groups = ref<any[]>([])
const form = reactive<any>({ group_invoice_id: null, name: '', description: null, unit: null, value: null, active: true })
const editingId = ref<number | null>(null)
const activeMenuId = ref<number | null>(null)
const updating = ref<any>({})
const pageSize = ref(10)
const search = ref('')
const filterCategory = ref<number | null>(null)
const filterStatus = ref<boolean | null>(null)
const currentPage = ref(1)
const total = ref(0)
const perPage = ref(0)
const fromIndex = ref<number | null>(null)
const toIndex = ref<number | null>(null)

function resetForm() { form.group_invoice_id = null; form.name = ''; form.description = null; form.unit = null; form.value = null; form.active = true; editingId.value = null }

function cancelEdit() { editingId.value = null; resetForm() }

function startEdit(it: any) {
  editingId.value = it.id
  form.group_invoice_id = it.group_invoice_id ?? null
  form.name = it.name || ''
  form.description = it.description ?? null
  form.unit = it.unit ?? null
  // show value as localized BR string to the user (input accepts comma)
  try { form.value = Number(it.value).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) } catch (e) { form.value = it.value }
  form.active = Boolean(it.active)
  // focus top
  const el = document.querySelector('input') as HTMLInputElement | null
  if (el) el.focus()
}

function toggleMenu(id: number) { activeMenuId.value = activeMenuId.value === id ? null : id }
function closeMenu() { activeMenuId.value = null }

async function reload() {
  try {
    const params = new URLSearchParams()
    if (search.value) params.set('q', search.value)
    if (pageSize.value !== null) params.set('page_size', String(pageSize.value))
    if (currentPage.value) params.set('page', String(currentPage.value))
    if (filterCategory.value) params.set('category', String(filterCategory.value))
    if (filterStatus.value !== null) params.set('status', String(filterStatus.value))

    const url = '/admin/items/json' + (params.toString() ? ('?' + params.toString()) : '')
    const [r1, r2] = await Promise.all([
      fetch(url, { headers: { Accept: 'application/json' } }),
      fetch('/admin/items_categories/json', { headers: { Accept: 'application/json' } }),
    ])
    const j = await r1.json().catch(() => null)
    groups.value = await r2.json()

    if (!j) { items.value = []; total.value = 0; return }
    if (Array.isArray(j)) {
      items.value = j
      total.value = j.length
      perPage.value = pageSize.value === 0 ? j.length : pageSize.value
      fromIndex.value = j.length ? 1 : null
      toIndex.value = j.length ? j.length : null
      currentPage.value = 1
    } else {
      items.value = j.data || []
      const m = j.meta || {}
      total.value = m.total || items.value.length
      perPage.value = m.per_page || (pageSize.value === 0 ? total.value : pageSize.value)
      fromIndex.value = m.from || (items.value.length ? 1 : null)
      toIndex.value = m.to || (items.value.length ? items.value.length : null)
      currentPage.value = m.current_page || currentPage.value
    }
  } catch (e) { console.error(e) }
}

function formatCurrency(value: number | string | null) {
  if (value === null || value === undefined || value === '') return '—'
  const n = Number(value)
  if (isNaN(n)) return String(value)
  return n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

async function createItem() {
  if (!form.name || form.value == null) return
  // Normalize BR currency: allow "1.234,56" or "1234,56" or "1234.56"
  const raw = String(form.value).replace(/\./g, '').replace(',', '.')
  const valueNum = Number(raw)
  if (isNaN(valueNum)) { toast.error('Valor inválido'); return }

  const payload = { ...form, value: valueNum }

  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const url = editingId.value ? `/admin/items/${editingId.value}` : '/admin/items'
    const method = editingId.value ? 'PUT' : 'POST'
    const res = await fetch(url, { method, headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body: JSON.stringify(payload) })
    const data = await res.json().catch(() => null)
    if (res.ok) { toast.success(editingId.value ? 'Serviço atualizado' : 'Serviço criado'); resetForm(); await reload() } else { toast.error(data?.message || (editingId.value ? 'Erro ao atualizar serviço' : 'Erro ao criar serviço')) }
  } catch (e) { console.error(e); toast.error(editingId.value ? 'Erro ao atualizar serviço' : 'Erro ao criar serviço') }
}

async function toggleActive(it: any) {
  if (!it || !it.id) return
  const id = it.id
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  if (updating.value[id]) return
  updating.value[id] = true
  const previous = Boolean(it.active)
  it.active = !previous

  const payload: any = {
    group_invoice_id: it.group_invoice_id ?? null,
    name: it.name,
    description: it.description ?? null,
    unit: it.unit ?? null,
    value: it.value,
    active: it.active,
  }

  try {
    const res = await fetch(`/admin/items/${id}`, { method: 'PUT', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body: JSON.stringify(payload) })
    const data = await res.json().catch(() => null)
    if (res.ok) {
      toast.success(it.active ? 'Serviço ativado' : 'Serviço desativado')
    } else {
      it.active = previous
      toast.error(data?.message || 'Erro ao alterar status do serviço')
    }
  } catch (e) {
    console.error(e)
    it.active = previous
    toast.error('Erro de rede ao alterar status do serviço')
  } finally {
    updating.value[id] = false
  }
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
    const res = await fetch(`/admin/items/${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } })
    if (res.ok) { toast.success('Serviço excluído'); closeDeleteModal(); await reload() } else { const data = await res.json().catch(() => null); toast.error(data?.message || 'Não foi possível excluir o serviço') }
  } catch (e) { console.error(e); toast.error('Não foi possível excluir o serviço') }
}

onMounted(() => { reload() })

watch(search, () => {
  // debounce
  setTimeout(() => { currentPage.value = 1; reload() }, 400)
})

watch(pageSize, () => { currentPage.value = 1; reload() })
watch(filterCategory, () => { currentPage.value = 1; reload() })
watch(filterStatus, () => { currentPage.value = 1; reload() })
</script>
