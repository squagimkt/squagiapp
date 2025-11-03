<template>
  <AppLayout>
    <Head title="Criar Fatura" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Nova Fatura</h1>
        <div>
          <button @click="submit" :disabled="processing" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded">Criar</button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
              <div class="bg-neutral-800 p-4 rounded-lg">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-stretch">
                  <div>
                    <label class="block text-sm text-neutral-300 mb-2">Empresa emissora</label>
                  </div>
                  <div>
                    <label class="block text-sm text-neutral-300 mb-2">Tipo</label>
                  </div>

                  <div class="relative" ref="companyRoot">
                    <button type="button" @click="openCompanyDropdown" class="w-full text-left px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 flex items-center justify-between">
                      <span class="truncate">{{ companySearch || 'Selecione a empresa...' }}</span>
                      <span class="ml-2">▾</span>
                    </button>

                    <div v-if="companyDropdownOpen" class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow max-h-64 overflow-auto">
                      <div class="p-2">
                        <input id="company-search-input" v-model="companySearch" @input="onCompanySearch" placeholder="Selecionar e começar a digitar" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                      </div>
                      <ul class="max-h-40 overflow-auto">
                        <li v-if="companyLoading" class="px-3 py-2 text-neutral-400">Buscando...</li>
                        <li v-else-if="!companySuggestions.length" class="px-3 py-2 text-neutral-400">Nenhuma empresa encontrada</li>
                        <li v-for="c in companySuggestions" :key="c.id" @click="selectCompany(c)" class="px-3 py-2 hover:bg-neutral-700 cursor-pointer text-neutral-100">{{ c.name }}</li>
                      </ul>
                    </div>
                  </div>

                  <div>
                    <select v-model="form.type" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                      <option value="Avulso">Avulso</option>
                      <option value="50/50">50/50</option>
                      <option value="Assinatura">Assinatura</option>
                    </select>
                  </div>
                </div>
            <!-- merged metadata: dates, recurrence and discount inside same panel -->
            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-sm text-neutral-300">Data da Fatura</label>
                <input v-model="form.invoice_date" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Data de Vencimento</label>
                <input v-model="form.due_date" :min="minDue" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Fatura recorrente?</label>
                <select v-model="form.recurrence_period" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="none">Não</option>
                  <option value="weekly">Semanal</option>
                  <option value="biweekly">Quinzenal</option>
                  <option value="monthly">Mensal</option>
                  <option value="bimonthly">Bimestral</option>
                  <option value="quarterly">Trimestral</option>
                  <option value="semiannual">Semestral</option>
                  <option value="yearly">Anual</option>
                </select>

                <div v-if="form.recurrence_period !== 'none'" class="mt-2 space-y-2">
                  <label class="inline-flex items-center gap-2 text-sm text-neutral-300">
                    <input type="checkbox" v-model="form.infinite_recurrence" /> <span>Recorrência infinita</span>
                  </label>
                  <div v-if="!form.infinite_recurrence">
                    <label class="text-sm text-neutral-300">Total de ciclos</label>
                    <input type="number" v-model.number="form.total_cycles" min="1" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                  </div>
                </div>
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Tipo de Desconto</label>
                <select v-model="form.discount_type" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="none">Sem desconto</option>
                  <option value="percent">Percentual (%)</option>
                  <option value="fixed">Valor (R$)</option>
                  <option value="coupon">Aplicar Cupom</option>
                </select>

                <!-- conditional inputs for discount -->
                <div class="mt-2">
                  <div v-if="form.discount_type === 'percent'">
                    <label class="text-xs text-neutral-400">Percentual (%)</label>
                    <input v-model.number="form.discount_value" type="number" step="0.01" min="0" max="100" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" placeholder="0,00" />
                  </div>
                  <div v-else-if="form.discount_type === 'fixed'">
                    <label class="text-xs text-neutral-400">Valor (R$)</label>
                    <input v-model.number="form.discount_value" type="number" step="0.01" min="0" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" placeholder="0,00" />
                  </div>
                  <div v-else-if="form.discount_type === 'coupon'">
                    <label class="text-xs text-neutral-400">Selecione o Cupom</label>
                    <select v-model="form.coupon_id" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700">
                      <option value="">Selecione um cupom</option>
                      <option v-for="c in couponsList" :key="c.id" :value="c.id">{{ c.code }} {{ c.value ? `(${String(c.value).replace('.', ',')}${c.type === 'percent' ? '%' : ''})` : '' }}</option>
                    </select>
                  </div>
                </div>
              </div>
              
              <div>
                <label class="block text-sm text-neutral-300">Agente de Venda</label>
                <select v-model="form.agent_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="">Nenhum</option>
                  <option v-for="a in agentsList" :key="a.id" :value="a.id">{{ a.name || a.email || a.id }}</option>
                </select>
              </div>
            </div>
          </div>

          

          <!-- removed top editor block per request; select moved to bottom items panel -->
        </div>

        <div class="space-y-6">
          <InvoiceTotals :subtotal="totals.subtotal" :totalTax="totals.totalTax" :total="totals.total" />
        </div>
      </div>

      <!-- Full width items panel -->
      <div class="mt-6">
          <div class="bg-neutral-800 p-4 rounded-lg w-full">
          <div class="mb-3">
              <div class="grid grid-cols-3 gap-3 items-center">
              <div class="col-span-1">
                <select v-model="selectedMasterItem" @change="prefillEditor" class="max-w-xs w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="">Adicionar Item</option>
                  <option v-for="it in itemsList" :key="it.id" :value="it.id">{{ it.name }} {{ it.value ? `(${String(it.value).replace('.', ',')})` : '' }}</option>
                </select>
              </div>
              <!-- check moved into editor row -->
            </div>

            <div class="mt-3 bg-neutral-900 p-3 rounded">
              <div class="grid grid-cols-12 gap-2 items-start">
                <textarea v-model="editorItem.name" placeholder="Descrição" class="col-span-4 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-20"></textarea>
                <textarea v-model="editorItem.description" placeholder="Descrição longa" class="col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-20"></textarea>
                <div class="col-span-1">
                  <input v-model.number="editorItem.qty" type="number" min="0" step="1" class="w-full px-2 py-1 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-center" />
                  <div class="text-xs text-neutral-400 text-center mt-1">Unidade</div>
                </div>
                <div class="col-span-1">
                  <input v-model="editorItem.unit_value" placeholder="0,00" class="w-full px-2 py-1 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-right" />
                </div>
                <div class="col-span-2">
                  <MultiTaxSelect v-model="editorItem.taxes" :options="taxaList" placeholder="Sem Taxa" />
                </div>
                  <div class="col-span-1 flex items-center justify-end">
                    <button @click.prevent="confirmAddEditorItem" class="w-10 h-10 flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white rounded">✓</button>
                  </div>
              </div>
            </div>
          </div>
          <label class="block text-sm text-neutral-300 mb-2">Itens</label>
          <div class="space-y-2">
            <div
              v-for="(it, idx) in items"
              :key="idx"
                class="bg-neutral-900 p-2 rounded flex items-start gap-2"
                draggable="true"
                @dragstart="onDragStart($event, idx)"
                @dragover.prevent="onDragOver($event, idx)"
                @drop.prevent="onDrop($event, idx)"
                @dragend="onDragEnd"
              :class="{ 'ring-2 ring-blue-500': dragOverIndex === idx }">
              <!-- drag handle -->
              <div class="w-8 flex items-center justify-center text-neutral-400 cursor-grab hover:cursor-move select-none" title="Arrastar para reordenar">
                <!-- six-dots vertical icon -->
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01" />
                </svg>
              </div>

              <div class="flex-1">
                <ItemRow :item="it" :taxaList="taxaList" @update="(v) => updateItem(idx, v)" @remove="() => removeItem(idx)" />
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { ref, reactive, computed, watch, onMounted, nextTick, onUnmounted } from 'vue'
import ItemRow from '@/components/invoice/ItemRow.vue'
import MultiTaxSelect from '@/components/ui/MultiTaxSelect.vue'
import InvoiceTotals from '@/components/invoice/InvoiceTotals.vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const processing = ref(false)

const page = usePage()

// Form fields
const form = reactive({
  company_id: null as number | null,
  type: 'Avulso',
  invoice_date: '',
  due_date: '',
  is_recurring: false,
  recurrence_period: 'none',
  infinite_recurrence: false,
  total_cycles: 1,
  discount_type: 'none',
  discount_value: null as number | null,
  coupon_id: null as number | null,
  agent_id: null as number | null,
  // discount_value removed: only discount_type is stored and sent
})

// helper: today's date in YYYY-MM-DD (for date input min)
function formatYMD(d: Date) {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const dd = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${dd}`
}
const todayStr = formatYMD(new Date())
// if invoice_date empty, set to today for convenience
if (!form.invoice_date) form.invoice_date = todayStr

const minDue = computed(() => {
  return form.invoice_date || todayStr
})

// Ensure due_date is never before invoice_date
watch(() => form.invoice_date, (newVal) => {
  if (!newVal) return
  if (form.due_date && form.due_date < newVal) {
    // bump due_date to invoice_date
    form.due_date = newVal
  }
})

// Keep is_recurring in sync with recurrence_period select
watch(() => form.recurrence_period, (val) => {
  form.is_recurring = val !== 'none'
  if (val === 'none') {
    // not recurring: reset recurrence controls
    form.infinite_recurrence = false
    form.total_cycles = 1
  } else {
    // when user selects a recurrence, default to infinite recurrence
    form.infinite_recurrence = true
  }
})

const items = ref<any[]>([])

// drag-and-drop state for reordering items
const dragIndex = ref<number | null>(null)
const dragOverIndex = ref<number | null>(null)

function onDragStart(e: DragEvent, idx: number) {
  dragIndex.value = idx
  try {
    e.dataTransfer?.setData('text/plain', String(idx))
    e.dataTransfer!.effectAllowed = 'move'
  } catch (err) { /* ignore in environments without DataTransfer */ }
}

function onDragOver(e: DragEvent, idx: number) {
  e.preventDefault()
  dragOverIndex.value = idx
}

function onDrop(e: DragEvent, idx: number) {
  e.preventDefault()
  const from = (dragIndex.value !== null) ? dragIndex.value : Number(e.dataTransfer?.getData('text/plain'))
  const to = idx
  if (isNaN(from) || from === to) {
    dragIndex.value = null
    dragOverIndex.value = null
    return
  }
  const moved = items.value.splice(from, 1)[0]
  // compute insertion index in the array after removal: if source was before target, target index shifts left by 1
  const insertAt = (from < to) ? (to - 1) : to
  items.value.splice(insertAt, 0, moved)
  dragIndex.value = null
  dragOverIndex.value = null
}

function onDragEnd() {
  dragIndex.value = null
  dragOverIndex.value = null
}

// lists for master item select and taxe options
const itemsList = ref<Array<any>>([])
const taxaList = ref<Array<any>>([])
const selectedMasterItem = ref<string | number | null>('')
const couponsList = ref<Array<any>>([])
const agentsList = ref<Array<any>>([])

// fixed top editor item (always visible). Selecting a master item pre-fills it; clicking the blue check adds it to the items list.
const editorItem = reactive({
  item_id: null as number | null,
  name: '',
  description: '',
  qty: 1,
  unit_value: '0,00',
  // single select that accepts multiple choices
  taxes: [] as string[],
})

const editorTaxesSummary = computed(() => {
  try {
    if (!editorItem.taxes || !editorItem.taxes.length) return ''
    return editorItem.taxes.map((v: any) => formatTaxLabel(v)).join(', ')
  } catch (e) { return '' }
})

function formatTaxLabel(v: any) {
  try {
    const t = taxaList.value.find((x: any) => String(x.value) === String(v) || String(x.id) === String(v))
    if (!t) return `${String(v).replace('.', ',')}%`
    // prefer explicit type/value from taxa API
    if (t.type === 'percent' && t.value != null) return `${String(t.value).replace('.', ',')}% ${t.title || ''}`
    if (t.type === 'fixed' && t.value != null) return `R$ ${formatCurrency(t.value)} ${t.title || ''}`
    // legacy fields fallback
    if (t.data && t.data.taxrate != null) return `${String(t.data.taxrate).replace('.', ',')}% ${t.title || ''}`
    if (t.data && t.data.taxamount != null) return `R$ ${formatCurrency(t.data.taxamount)} ${t.title || ''}`
    if (t.amount != null) return `R$ ${formatCurrency(t.amount)} ${t.title || ''}`
    if (t.fixed === true) return `R$ ${formatCurrency(t.value || t.amount || 0)} ${t.title || ''}`
    // fallback: treat numeric value as percent, and support value strings with R$ or %
    if (typeof t.value === 'string') {
      const vv = t.value.trim()
      if (vv.indexOf('R$') !== -1) {
        const num = vv.replace('R$', '').replace('.', '').replace(',', '.')
        return `R$ ${formatCurrency(num)} ${t.title || ''}`
      }
      if (vv.indexOf('%') !== -1) {
        const num = vv.replace('%', '').replace(',', '.')
        return `${String(num).replace('.', ',')}% ${t.title || ''}`
      }
    }
    if (t.value != null && !isNaN(Number(t.value))) return `${String(t.value).replace('.', ',')}% ${t.title || ''}`
    return t.title || String(v)
  } catch (e) { return String(v) }
}

function formatCurrency(v: any) {
  const n = Number(String(v).replace(',', '.'))
  if (isNaN(n)) return String(v)
  return n.toFixed(2).replace('.', ',')
}

function prefillEditor() {
  const id = selectedMasterItem.value
  if (!id) {
    // reset editor
    editorItem.item_id = null
    editorItem.name = ''
    editorItem.description = ''
    editorItem.qty = 1
    editorItem.unit_value = '0,00'
    // migrated to editorItem.taxes (array)
    return
  }
  const it = itemsList.value.find((x: any) => String(x.id) === String(id))
  if (!it) return
  editorItem.item_id = it.id
  editorItem.name = it.name || ''
  editorItem.description = it.description || ''
  editorItem.qty = 1
  editorItem.unit_value = it.value != null ? String(it.value).replace('.', ',') : (it.unit != null ? String(it.unit).replace('.', ',') : '0,00')
  editorItem.taxes = []
}

function confirmAddEditorItem() {
  // push a shallow copy so editing editorItem afterwards doesn't modify the pushed item
  // maintain compatibility with existing single-tax/two-tax fields by mapping first two selected taxes
  const newItem: any = { ...editorItem }
  newItem.tax = editorItem.taxes && editorItem.taxes.length ? editorItem.taxes[0] : null
  newItem.tax2 = editorItem.taxes && editorItem.taxes.length > 1 ? editorItem.taxes[1] : null
  // also keep taxes array for future-proofing
  newItem.taxes = Array.isArray(editorItem.taxes) ? [...editorItem.taxes] : []
  items.value.push(newItem)
  // reset master select back to default placeholder
  selectedMasterItem.value = ''
  // reset editor fields to defaults so the add form returns to initial state
  editorItem.item_id = null
  editorItem.name = ''
  editorItem.description = ''
  editorItem.qty = 1
  editorItem.unit_value = '0,00'
  editorItem.taxes = []
}

function addSelectedMasterItem() {
  if (!selectedMasterItem.value) return
  const it = itemsList.value.find((x: any) => String(x.id) === String(selectedMasterItem.value))
  if (!it) return
  items.value.push({
    item_id: it.id,
    name: it.name || '',
    description: it.description || '',
    qty: 1,
    unit_value: it.value != null ? String(it.value).replace('.', ',') : (it.unit != null ? String(it.unit).replace('.', ',') : '0,00'),
    tax: null,
    tax2: null,
  })
  // clear selection after adding
  selectedMasterItem.value = null
}

// Company search state
const companySearch = ref('')
const companySuggestions = ref<Array<{ id: number; name: string }>>([])
const companyDropdownOpen = ref(false)
const companyLoading = ref(false)
let companySearchTimer: number | undefined
const companyRoot = ref<HTMLElement | null>(null)

// If server passed a companies list via props, use it as initial suggestions; otherwise fetch all
const initialCompanies = (page.props as any).companies || []
if (initialCompanies && initialCompanies.length) {
  companySuggestions.value = initialCompanies.map((c: any) => ({ id: c.id, name: c.name }))
}

async function loadAllCompanies() {
  // try to fetch a server endpoint returning all companies; fall back to existing suggestions
  companyLoading.value = true
  try {
    // ask for JSON explicitly so controller returns JSON payload
    const res = await fetch('/admin/companies?perPage=1000', { headers: { Accept: 'application/json' } })
    if (res.ok) {
      const payload = await res.json()
      const list = (payload && payload.data) ? payload.data : payload
      companySuggestions.value = (list || []).map((c: any) => ({ id: c.id, name: c.name }))
    }
  } catch (e) {
    // ignore — we'll keep initialCompanies
  }
  companyLoading.value = false
}

onMounted(() => {
  // always attempt to load full list so user can pick any company
  loadAllCompanies()
  // load master items and taxa for the items UI
  loadItemsList()
  loadTaxaList()
  loadCouponsList()
  loadAgentsList()
})

async function loadItemsList() {
  try {
    const res = await fetch('/admin/items/json', { headers: { Accept: 'application/json' } })
    if (res.ok) itemsList.value = await res.json()
  } catch (e) { /* ignore */ }
}

async function loadTaxaList() {
  try {
    const res = await fetch('/admin/taxa/json', { headers: { Accept: 'application/json' } })
    if (res.ok) taxaList.value = await res.json()
  } catch (e) { /* ignore */ }
}

async function loadCouponsList() {
  try {
    const res = await fetch('/admin/coupons/json', { headers: { Accept: 'application/json' } })
    if (!res.ok) return
    const payload = await res.json().catch(() => null)
    const list = (payload && payload.data) ? payload.data : payload
    couponsList.value = list || []
  } catch (e) { /* ignore */ }
}

async function loadAgentsList() {
  try {
    const res = await fetch('/admin/users/json', { headers: { Accept: 'application/json' } })
    if (!res.ok) return
    const payload = await res.json().catch(() => null)
    const list = (payload && payload.data) ? payload.data : payload
    if (!Array.isArray(list)) return
    // filter by role: accept users with role 'colab' or 'admin' or roles array containing them
    agentsList.value = list.filter((u: any) => {
      if (!u) return false
      if (u.role && (String(u.role) === 'colab' || String(u.role) === 'admin')) return true
      if (Array.isArray(u.roles)) return u.roles.some((r: any) => String(r) === 'colab' || String(r) === 'admin')
      return false
    })
  } catch (e) { /* ignore */ }
}

function onCompanySearch() {
  if (companySearchTimer) window.clearTimeout(companySearchTimer)
  companySearchTimer = window.setTimeout(async () => {
    const q = String(companySearch.value || '').trim()
    if (!q) {
      // if we have initial companies use them, otherwise attempt to load all
      if (initialCompanies && initialCompanies.length) {
        companySuggestions.value = initialCompanies.map((c: any) => ({ id: c.id, name: c.name }))
        return
      }
    }
    try {
      companyLoading.value = true
      const res = await fetch(`/admin/companies?q=${encodeURIComponent(q)}&perPage=50`, { headers: { Accept: 'application/json' } })
      if (res.ok) {
        const payload = await res.json()
        const list = (payload && payload.data) ? payload.data : payload
        companySuggestions.value = (list || []).map((c: any) => ({ id: c.id, name: c.name }))
      }
    } catch (e) {
      // ignore
    } finally {
      companyLoading.value = false
    }
  }, 250)
}

function selectCompany(c: { id: number; name: string }) {
  form.company_id = c.id
  companySearch.value = c.name
  companyDropdownOpen.value = false
}

function openCompanyDropdown() {
  companyDropdownOpen.value = !companyDropdownOpen.value
  if (companyDropdownOpen.value) {
    // ensure suggestions are populated
    if (!companySuggestions.value.length) loadAllCompanies()
    nextTick(() => {
      const el = document.getElementById('company-search-input') as HTMLInputElement | null
      if (el) el.focus()
    })
  }
}

function clearCompany() {
  form.company_id = null
  companySearch.value = ''
  // reset suggestions to available initial list
  if (initialCompanies && initialCompanies.length) {
    companySuggestions.value = initialCompanies.map((c: any) => ({ id: c.id, name: c.name }))
  } else {
    loadAllCompanies()
  }
}

// close dropdown when clicking outside (using component ref)
function handleDocClick(ev: MouseEvent) {
  const target = ev.target as Node | null
  if (!companyRoot.value) return
  if (target && !companyRoot.value.contains(target)) {
    companyDropdownOpen.value = false
  }
}
document.addEventListener('click', handleDocClick)
onUnmounted(() => document.removeEventListener('click', handleDocClick))

function addItem() {
  // if a master item is selected, prefill values; otherwise push an empty item
  if (selectedMasterItem.value) {
    const it = itemsList.value.find((x: any) => String(x.id) === String(selectedMasterItem.value))
    if (it) {
      items.value.push({
        item_id: it.id,
        name: it.name || '',
        description: it.description || '',
        qty: 1,
        unit_value: it.value != null ? String(it.value).replace('.', ',') : (it.unit != null ? String(it.unit).replace('.', ',') : '0,00'),
        tax: null,
        tax2: null,
      })
      // keep selection if user wants to add more; do not auto-clear
      return
    }
  }
  items.value.push({ name: '', description: '', qty: 1, unit_value: '0,00', tax: null, tax2: null })
}

function updateItem(idx: number, payload: any) {
  items.value[idx] = { ...payload }
}

function removeItem(idx: number) {
  items.value.splice(idx, 1)
}

const totals = computed(() => {
  let subtotal = 0
  let totalTax = 0
  for (const it of items.value) {
    const qty = Number(it.qty) || 0
    const unit = Number(String(it.unit_value).replace(',', '.')) || 0
    const line = qty * unit
    subtotal += line
    // compute tax amounts for tax and tax2, supporting percent or fixed amount
    if (it.tax) totalTax += computeTaxAmount(it.tax, line, qty)
    if (it.tax2) totalTax += computeTaxAmount(it.tax2, line, qty)
  }
  const total = subtotal + totalTax
  return { subtotal: Number(subtotal.toFixed(2)), totalTax: Number(totalTax.toFixed(2)), total: Number(total.toFixed(2)) }
})

function computeTaxAmount(tRef: any, lineAmount: number, qty: number) {
  try {
    const t = taxaList.value.find((x: any) => String(x.value) === String(tRef) || String(x.id) === String(tRef))
    // if tax definition found, inspect its fields
    if (t) {
      // prefer explicit type/value from taxa API
      if (t.type === 'percent' && t.value != null) {
        const pct = Number(t.value) || 0
        return lineAmount * (pct / 100)
      }
      if (t.type === 'fixed' && t.value != null) {
        const amt = Number(String(t.value).replace(',', '.')) || 0
        return amt * qty
      }
      // legacy fields fallback
      if (t.data && t.data.taxrate != null) {
        const pct = Number(t.data.taxrate) || 0
        return lineAmount * (pct / 100)
      }
      if (t.data && t.data.taxamount != null) {
        const amt = Number(String(t.data.taxamount).replace(',', '.')) || 0
        return amt * qty
      }
      if (t.amount != null) {
        const amt = Number(String(t.amount).replace(',', '.')) || 0
        return amt * qty
      }
      if (t.fixed === true) {
        const amt = Number(String(t.value || t.amount || 0).replace(',', '.')) || 0
        return amt * qty
      }
      // support value strings with R$ or %
      if (typeof t.value === 'string') {
        const v = t.value.trim()
        if (v.indexOf('R$') !== -1) {
          const num = Number(v.replace('R$', '').replace('.', '').replace(',', '.')) || 0
          return num * qty
        }
        if (v.indexOf('%') !== -1) {
          const num = Number(v.replace('%', '').replace(',', '.')) || 0
          return lineAmount * (num / 100)
        }
      }
      // fallback: if value exists and is numeric, treat as percent
      if (t.value != null && !isNaN(Number(t.value))) {
        const pct = Number(t.value) || 0
        return lineAmount * (pct / 100)
      }
    }
    // if tax definition not found, try parsing tRef as number and treat as percent (backwards compatible)
    if (!isNaN(Number(tRef))) {
      const pct = Number(tRef) || 0
      return lineAmount * (pct / 100)
    }
    return 0
  } catch (e) { return 0 }
}

async function submit() {
  if (!form.company_id) {
    toast.error('Informe a empresa emissora')
    return
  }
  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    // validate dates: due_date must be >= invoice_date
    if (form.due_date && form.invoice_date && form.due_date < form.invoice_date) {
      toast.error('Data de vencimento não pode ser anterior à data da fatura')
      processing.value = false
      return
    }
      const payload = {
        company_id: form.company_id,
        type: form.type,
        invoice_date: form.invoice_date || undefined,
        due_date: form.due_date || undefined,
        is_recurring: form.is_recurring ? 1 : 0,
        recurrence_period: form.recurrence_period,
        infinite_recurrence: form.infinite_recurrence ? 1 : 0,
        total_cycles: form.infinite_recurrence ? null : form.total_cycles,
  discount_type: form.discount_type,
        items: items.value.map(it => ({ ...it })),
      }

    const res = await fetch('/admin/invoices', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
      body: JSON.stringify(payload),
    })

    if (res.redirected) {
      window.location.href = res.url
      return
    }

    if (res.ok) {
      toast.success('Fatura criada')
      const data = await res.json().catch(() => null)
      // if backend returns created id or redirects, we already handled redirect; otherwise go to list
      router.visit('/admin/invoices')
    } else {
      toast.error('Erro ao criar fatura')
    }
  } catch (e) {
    toast.error('Erro ao criar fatura')
  } finally {
    processing.value = false
  }
}
</script>
