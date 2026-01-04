<template>
  <AppLayout>
    <Head title="Cupons" />

    <section class="p-4 md:p-6 max-w-4xl">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Cupons</h1>

      <form @submit.prevent="createCoupon" class="space-y-3 bg-neutral-900 p-4 rounded border border-neutral-800">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Código</label>
            <input v-model="form.code" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required maxlength="64" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Tipo</label>
            <select v-model="form.type" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
              <option value="percent">Percentual</option>
              <option value="fixed">Valor fixo</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Valor</label>
            <input v-model="form.value" type="number" step="0.01" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Ativo</label>
            <select v-model="form.active" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
              <option :value="true">Sim</option>
              <option :value="false">Não</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Max. usos (global)</label>
            <input v-model.number="form.max_uses" type="number" min="1" :disabled="!!form.max_uses_per_company" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" placeholder="Ilimitado se vazio" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Max. usos por empresa</label>
            <input v-model.number="form.max_uses_per_company" type="number" min="1" :disabled="!!form.max_uses" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" placeholder="Ilimitado se vazio" />
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Data início</label>
            <input v-model="form.start_date" :min="today" type="date" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Data fim</label>
            <input v-model="form.end_date" required aria-required="true" :min="form.start_date || today" type="date" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" />
          </div>
        </div>

        <div class="flex gap-2">
          <button type="submit" :disabled="processingAdd" class="px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">{{ editingId ? 'Salvar' : 'Adicionar' }}</button>
          <button v-if="editingId" type="button" @click="cancelEdit" class="px-4 py-2 bg-yellow-600 rounded text-white hover:bg-yellow-700 cursor-pointer">Cancelar</button>
          <button v-else type="button" @click="resetForm" class="px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Limpar</button>
        </div>
      </form>

      <div class="mt-4 mb-2 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div class="w-full sm:flex sm:items-center gap-3 sm:flex-1">
          <!-- Seletor de página size -->
          <select v-model="filters.perPage" @change="handlePerPageChange"
            class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
            :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }">
            <option value="10">10</option>
            <option value="25" selected>25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="0">Todos</option>
          </select>

          <!-- Input de pesquisa -->
          <div class="relative w-full sm:flex-1">
            <input v-model="filters.q" @keyup.enter="handleSearchEnter" @blur="handleSearchBlur" placeholder="Pesquisar"
              class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50 border"
              :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }" />
          </div>
        </div>

        <div class="flex items-center gap-2">
          <input v-model="filters.filterStart" type="date" placeholder="Início" aria-label="Data início" class="p-2 h-10 rounded bg-neutral-800 text-neutral-100 date-white-icon" />
          <input v-model="filters.filterEnd" :min="filters.filterStart || today" type="date" placeholder="Fim" aria-label="Data fim" class="p-2 h-10 rounded bg-neutral-800 text-neutral-100 date-white-icon" />
        </div>
      </div>

  <div class="mt-2 overflow-visible rounded-md border border-neutral-700">
        <table class="min-w-full divide-y divide-neutral-700">
          <thead class="bg-neutral-800 text-neutral-200">
            <tr>
              <th class="px-4 py-3 text-left">Código</th>
              <th class="px-4 py-3 text-left">Tipo / Valor</th>
              <th class="px-4 py-3 text-left">Início</th>
              <th class="px-4 py-3 text-left">Fim</th>
              <th class="px-4 py-3 text-left">Status</th>
              <th class="px-4 py-3 text-left">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
            <tr v-for="c in items" :key="c.id" class="hover:bg-neutral-800">
              <td class="px-4 py-3">{{ c.code }}</td>
              <td class="px-4 py-3 text-neutral-300">
                <span v-if="c.type === 'percent'">{{ formatCurrency(c.value) + '%' }}</span>
                <span v-else>{{ 'R$' + formatCurrency(c.value) }}</span>
              </td>
              <td class="px-4 py-3 text-neutral-300">{{ c.start_date ? formatDate(c.start_date) : '—' }}</td>
              <td class="px-4 py-3 text-neutral-300">{{ c.end_date ? formatDate(c.end_date) : '—' }}</td>
              <td class="px-4 py-3">
                <button
                  :aria-pressed="c.active"
                  :disabled="(updating[c.id] === true)"
                  @click.prevent="toggleActive(c)"
                  class="relative inline-flex items-center h-6 rounded-full transition-colors focus:outline-none"
                  :class="c.active ? 'w-12 bg-green-500' : 'w-12 bg-neutral-700'"
                  title="Ativar / Desativar cupom"
                >
                  <span :class="c.active ? 'translate-x-6' : 'translate-x-0'" class="inline-block w-5 h-5 bg-white rounded-full transform transition-transform"></span>
                </button>
              </td>
              <td class="px-4 py-3">
                <div class="relative inline-block">
                  <button @click.prevent="toggleMenu(c.id)" class="p-1 rounded hover:bg-neutral-800">
                    <!-- vertical three dots -->
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-neutral-100" viewBox="0 0 20 20" fill="currentColor">
                      <path d="M10 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4z" />
                    </svg>
                  </button>
                  <div v-if="activeMenuId === c.id" class="absolute right-0 mt-2 w-40 bg-neutral-900 border border-neutral-700 rounded shadow z-50">
                    <button @click.prevent="startEdit(c); closeMenu()" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Editar</button>
                    <button @click.prevent="askDelete(c); closeMenu()" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Excluir</button>
                  </div>
                </div>
              </td>
            </tr>
            <tr v-if="!items.length">
              <td colspan="6" class="px-4 py-4 text-neutral-400">Nenhum cupom cadastrado.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination - Desabilitada quando perPage é 0 (Todos) -->
      <div v-if="totalPages() > 1 && filterPerPageValue > 0" class="mt-4 flex flex-col items-center">
        <div class="inline-flex items-center gap-2 mb-2">
          <button @click.prevent="prevPage" :disabled="currentPage === 1" class="px-3 py-1 bg-neutral-800 rounded text-neutral-200 hover:bg-neutral-700">«</button>
          <template v-for="n in Math.min(5, totalPages())" :key="n">
            <button @click.prevent="goToPage(n)" :class="{'bg-blue-600 text-white': currentPage === n, 'bg-neutral-800 text-neutral-200': currentPage !== n }" class="px-3 py-1 rounded">{{ n }}</button>
          </template>
          <button @click.prevent="nextPage" :disabled="currentPage >= totalPages()" class="px-3 py-1 bg-neutral-800 rounded text-neutral-200 hover:bg-neutral-700">»</button>
        </div>
        <div class="text-neutral-400 text-sm">Mostrando {{ fromIndex || 0 }}-{{ toIndex || 0 }} de {{ total }} registros</div>
      </div>

      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md bg-neutral-900 p-4 rounded" v-click-outside="closeDeleteModal">
          <div class="flex items-center justify-between mb-3">
            <div class="text-lg font-bold">Excluir cupom</div>
            <button @click="closeDeleteModal" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
          </div>
          <div class="text-neutral-200">
            Tem certeza que deseja excluir o cupom <span class="font-semibold">{{ deleteTarget?.code }}</span>?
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
import { ref, reactive, onMounted, watch, computed } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()

// helper: today's date in YYYY-MM-DD for input[type=date] defaults/mins
function todayISO() {
  const d = new Date()
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

const today = todayISO()

// Filters object
const filters = reactive({
  q: '',
  perPage: '25',
  filterStart: today,
  filterEnd: null as string | null
})

// Computed para obter o valor numérico de perPage com tratamento correto de 0
const filterPerPageValue = computed(() => {
  const val = filters.perPage
  return val !== undefined && val !== null && val !== ''
    ? parseInt(String(val))
    : 25
})

const items = ref<any[]>([])
const form = reactive<any>({ code: '', type: 'percent', value: null, max_uses: null, max_uses_per_company: null, start_date: today, end_date: null, active: true })
const processingAdd = ref(false)
const idempotency_key = ref<string>('')
const currentPage = ref(1)
const total = ref(0)
const perPage = ref(0)
const fromIndex = ref<number | null>(null)
const toIndex = ref<number | null>(null)
const editingId = ref<number | null>(null)
const activeMenuId = ref<number | null>(null)
const updating = ref<any>({})

// UUID v4 Generator
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = (Math.random() * 16) | 0
    return ((c === 'x' ? r : (r & 0x3) | 0x8).toString(16))
  })
}

function resetForm() { form.code = ''; form.type = 'percent'; form.value = null; form.max_uses = null; form.max_uses_per_company = null; form.start_date = today; form.end_date = null; form.active = true }

// Build query params
function buildQuery() {
  const params = new URLSearchParams()
  if (filters.q) params.set('q', filters.q)
  const perPageNum = filterPerPageValue.value >= 0 ? filterPerPageValue.value : 25
  params.set('page_size', String(perPageNum))
  if (filters.filterStart) params.set('start', filters.filterStart)
  if (filters.filterEnd) params.set('end', filters.filterEnd)
  params.set('page', String(currentPage.value))
  return params.toString()
}

// Search handlers
let searchTimer: number | undefined
let lastSearchTime = 0

function handleSearchEnter() {
  if (searchTimer) window.clearTimeout(searchTimer)
  lastSearchTime = Date.now()
  currentPage.value = 1
  reload()
}

function handleSearchBlur() {
  const timeSinceLastSearch = Date.now() - lastSearchTime
  if (timeSinceLastSearch > 300) {
    if (searchTimer) window.clearTimeout(searchTimer)
    currentPage.value = 1
    reload()
  }
}

function handlePerPageChange() {
  const perPageNum = filterPerPageValue.value >= 0 ? filterPerPageValue.value : 25
  currentPage.value = 1
  reload()
}

async function reload() {
  try {
    const url = '/admin/coupons/json' + (buildQuery() ? ('?' + buildQuery()) : '')
    const res = await fetch(url, { headers: { Accept: 'application/json' } })
    const json = await res.json().catch(() => null)
    if (!json) { items.value = []; return }

    if (Array.isArray(json)) {
      // legacy: returned array
      items.value = json
      total.value = json.length
      perPage.value = filterPerPageValue.value === 0 ? json.length : filterPerPageValue.value
      fromIndex.value = json.length ? 1 : null
      toIndex.value = json.length ? json.length : null
      currentPage.value = 1
    } else {
      items.value = json.data || []
      const m = json.meta || {}
      total.value = m.total || items.value.length
      perPage.value = m.per_page || (filterPerPageValue.value === 0 ? total.value : filterPerPageValue.value)
      fromIndex.value = m.from || (items.value.length ? 1 : null)
      toIndex.value = m.to || (items.value.length ? items.value.length : null)
      currentPage.value = m.current_page || currentPage.value
    }
  } catch (e) { console.error(e) }
}

async function createCoupon() {
  if (processingAdd.value === true) return
  if (!form.code) return
  // require end_date on client-side
  if (!form.end_date) { toast.error('A data fim é obrigatória.'); return }
  processingAdd.value = true
  if (!editingId.value && !idempotency_key.value) {
    idempotency_key.value = generateUUID()
  }
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    let res
    if (editingId.value) {
      res = await fetch(`/admin/coupons/${editingId.value}`, { method: 'PUT', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body: JSON.stringify(form) })
    } else {
      res = await fetch('/admin/coupons', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body: JSON.stringify({ ...form, idempotency_key: idempotency_key.value }) })
    }
    const data = await res.json().catch(() => null)
    if (res.ok) {
      toast.success(editingId.value ? 'Cupom atualizado' : 'Cupom criado')
      resetForm(); editingId.value = null; idempotency_key.value = ''; processingAdd.value = false; await reload()
    } else if (res.status === 422) {
      // Validation errors from Laravel
      idempotency_key.value = generateUUID()
      processingAdd.value = false
      handleValidationErrors(data)
    } else {
      idempotency_key.value = generateUUID()
      processingAdd.value = false
      toast.error(data?.message || 'Erro ao criar cupom')
    }
  } catch (e) { idempotency_key.value = generateUUID(); processingAdd.value = false; console.error(e); toast.error('Erro ao criar cupom') }
}

function handleValidationErrors(json: any) {
  if (!json) { toast.error('Erro de validação'); return }
  // Laravel returns { message: 'The given data was invalid.', errors: { field: ['msg'] } }
  const errs: string[] = []
  if (json.errors && typeof json.errors === 'object') {
    for (const k in json.errors) {
      if (Array.isArray(json.errors[k])) {
        for (const m of json.errors[k]) errs.push(mapValidationMessage(m, k))
      } else {
        errs.push(mapValidationMessage(json.errors[k], k))
      }
    }
  }
  if (!errs.length && json.message) errs.push(json.message)
  if (errs.length) {
    // show first message as toast, and log all in console
    toast.error(errs[0])
    console.warn('Validation errors:', errs)
  } else {
    toast.error('Erro de validação')
  }
}

function mapValidationMessage(msg: any, field: string) {
  const s = String(msg || '')
  // If backend already sent a friendly message, return it
  if (!s.startsWith('validation.')) return s
  // Map some common validation keys to Portuguese messages
  if (s.includes('after_or_equal')) return 'A data fim deve ser igual ou posterior à data de início.'
  if (s.includes('required')) return `O campo ${field.replace('_', ' ')} é obrigatório.`
  if (s.includes('numeric')) return `O campo ${field.replace('_', ' ')} deve ser um número.`
  if (s.includes('date')) return `O campo ${field.replace('_', ' ')} deve ser uma data válida.`
  // fallback: remove "validation." prefix
  return s.replace('validation.', '')
}

function formatCurrency(value: number | string | null) {
  if (value === null || value === undefined || value === '') return '0,00'
  const n = Number(value)
  if (isNaN(n)) return String(value)
  return n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

function formatDate(dateStr: string | null) {
  if (!dateStr) return '—'
  // Accept 'YYYY-MM-DD' or full ISO 'YYYY-MM-DDTHH:mm:ss'
  try {
    const onlyDate = String(dateStr).split('T')[0]
    const parts = onlyDate.split('-')
    if (parts.length !== 3) return String(dateStr)
    return `${parts[2]}/${parts[1]}/${parts[0]}`
  } catch (e) {
    return String(dateStr)
  }
}

function cancelEdit() {
  editingId.value = null
  resetForm()
}

function startEdit(c: any) {
  // Populate form with coupon data. Normalize dates into YYYY-MM-DD so
  // <input type="date"> accepts and displays them correctly even if the
  // server returned DD/MM/YYYY (display) format.
  function normalizeDateForInput(d: any) {
    if (!d) return null
    const s = String(d)
    // if already ISO YYYY-MM-DD or full ISO, extract date part
    if (/^\d{4}-\d{2}-\d{2}/.test(s)) return s.split('T')[0]
    // if DD/MM/YYYY (common display), convert to YYYY-MM-DD
    if (/^\d{2}\/\d{2}\/\d{4}$/.test(s)) {
      const parts = s.split('/')
      return `${parts[2]}-${parts[1].padStart(2,'0')}-${parts[0].padStart(2,'0')}`
    }
    // attempt Date parse fallback
    const parsed = new Date(s)
    if (isNaN(parsed.getTime())) return null
    const y = parsed.getFullYear()
    const m = String(parsed.getMonth() + 1).padStart(2, '0')
    const day = String(parsed.getDate()).padStart(2, '0')
    return `${y}-${m}-${day}`
  }

  editingId.value = c.id
  form.code = c.code
  form.type = c.type
  form.value = c.value
  form.max_uses = c.max_uses ?? null
  form.max_uses_per_company = c.max_uses_per_company ?? null
  form.start_date = normalizeDateForInput(c.start_date) || today
  form.end_date = normalizeDateForInput(c.end_date)
  form.active = Boolean(c.active)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function toggleMenu(id: number) {
  activeMenuId.value = activeMenuId.value === id ? null : id
}

function closeMenu() { activeMenuId.value = null }

async function toggleActive(c: any) {
  if (!c || !c.id) return
  const id = c.id
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  // prevent double clicks
  if (updating.value[id]) return
  updating.value[id] = true

  const previous = Boolean(c.active)
  // optimistic update
  c.active = !previous

  // build full payload because backend validation requires other fields
  const payload: any = {
    code: c.code,
    type: c.type,
    value: c.value,
    start_date: c.start_date,
    end_date: c.end_date,
    active: c.active,
    max_uses: c.max_uses ?? null,
    max_uses_per_company: c.max_uses_per_company ?? null,
  }

  try {
    const res = await fetch(`/admin/coupons/${id}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' },
      body: JSON.stringify(payload)
    })
    const data = await res.json().catch(() => null)
    if (res.ok) {
      toast.success(c.active ? 'Cupom ativado' : 'Cupom desativado')
      // reflect change is already applied optimistically
    } else if (res.status === 422) {
      // validation error - revert
      c.active = previous
      handleValidationErrors(data)
    } else {
      c.active = previous
      toast.error(data?.message || 'Erro ao alterar status do cupom')
    }
  } catch (e) {
    console.error(e)
    c.active = previous
    toast.error('Erro de rede ao alterar status do cupom')
  } finally {
    updating.value[id] = false
  }
}

// Watch filters for date changes
watch(() => filters.filterStart, () => { currentPage.value = 1; reload() })
watch(() => filters.filterEnd, () => { currentPage.value = 1; reload() })

// Keep max uses fields mutually exclusive: when one is set, clear the other
watch(() => form.max_uses, (v) => {
  if (v !== null && v !== undefined && v !== '') {
    // clear per-company when global limit is defined
    form.max_uses_per_company = null
  }
})
watch(() => form.max_uses_per_company, (v) => {
  if (v !== null && v !== undefined && v !== '') {
    // clear global when per-company limit is defined
    form.max_uses = null
  }
})

function totalPages() {
  if (!perPage.value || perPage.value === 0) return 1
  return Math.max(1, Math.ceil(total.value / perPage.value))
}

function goToPage(n: number) {
  if (n < 1) n = 1
  const last = totalPages()
  if (n > last) n = last
  if (n === currentPage.value) return
  currentPage.value = n
  reload()
}

function prevPage() { if (currentPage.value > 1) { currentPage.value--; reload() } }
function nextPage() { if (currentPage.value < totalPages()) { currentPage.value++; reload() } }

const showDeleteModal = ref(false)
const deleteTarget = ref<any | null>(null)
function askDelete(t: any) { deleteTarget.value = t; showDeleteModal.value = true }
function closeDeleteModal() { showDeleteModal.value = false; deleteTarget.value = null }

async function performDelete() {
  if (!deleteTarget.value) return
  const id = deleteTarget.value.id
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const res = await fetch(`/admin/coupons/${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } })
    if (res.ok) { toast.success('Cupom excluído'); closeDeleteModal(); await reload() } else { const data = await res.json().catch(() => null); toast.error(data?.message || 'Não foi possível excluir o cupom') }
  } catch (e) { console.error(e); toast.error('Não foi possível excluir o cupom') }
}

onMounted(() => { reload() })
</script>

<style scoped>
.date-white-icon::-webkit-calendar-picker-indicator {
  filter: invert(1) brightness(3) !important;
}
.date-white-icon::-webkit-datetime-edit-text { color: #fff }
</style>
