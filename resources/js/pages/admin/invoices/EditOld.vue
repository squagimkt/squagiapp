<template>
  <AppLayout>
    <Head :title="`Editar Fatura #${invoice.id}`" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Editar Fatura #{{ invoice.id }}</h1>
        <div ref="createRoot" class="relative inline-flex">
          <button @click="submit()" :disabled="processing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-l-md">Salvar</button>
          <button @click.prevent="createDropdownOpen = !createDropdownOpen" :aria-expanded="createDropdownOpen" class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-r-md border-l border-blue-700">
            <span class="inline-block transform" :class="{'rotate-180': createDropdownOpen}">▾</span>
          </button>

          <div v-if="createDropdownOpen" class="absolute right-0 top-full mt-2 w-56 bg-white rounded shadow z-50 overflow-hidden">
            <ul class="text-sm text-neutral-800">
              <li>
                <button @click.prevent="submit(true)" class="w-full text-left px-4 py-2 hover:bg-neutral-100">Salvar e registrar pagamento</button>
              </li>
              <li>
                <button @click.prevent="goBack()" class="w-full text-left px-4 py-2 hover:bg-neutral-100">Voltar</button>
              </li>
            </ul>
          </div>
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
                <label class="block text-sm text-neutral-300">Data de Vencimento <span class="text-red-400">*</span></label>
                <input v-model="form.due_date" :min="minDue" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" required />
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
                <label class="block text-sm text-neutral-300">Agente de Venda</label>
                <div>
                  <select v-model="form.agent_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                    <option value="">Nenhum</option>
                    <option v-for="a in agentsList" :key="a.id" :value="a.id">{{ a.name || a.email || a.id }}</option>
                  </select>
                </div>
              </div>
            </div>
          </div>

          

          <!-- removed top editor block per request; select moved to bottom items panel -->
        </div>

        <div class="space-y-6">
          <!-- Discount controls above totals grouped together -->
          <div class="bg-neutral-900 p-3 rounded mb-2">
            <label class="block text-sm text-neutral-300 mb-2">Desconto</label>
            <div class="flex flex-col gap-2">
              <select v-model="form.discount_type" class="w-full px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700">
                <option value="none">Sem desconto</option>
                <option value="percent">% Percentual</option>
                <option value="fixed">R$ Valor</option>
                <option value="coupon">Cupom</option>
              </select>

              <input v-if="form.discount_type === 'percent' || form.discount_type === 'fixed'" v-model.number="form.discount_value" :placeholder="form.discount_type === 'percent' ? '0,00 %' : '0,00'" type="number" step="0.01" min="0" class="w-full px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" />

              <div v-if="form.discount_type === 'coupon'" class="mt-2">
                <label class="text-xs text-neutral-400">Cupom (ativos e válidos)</label>
                <div class="relative" ref="couponRoot">
                  <input type="text" v-model="couponSearch" @focus="couponDropdownOpen = true" placeholder="Digite o código do cupom" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" />
                  <div v-if="couponDropdownOpen" class="absolute z-50 mt-1 w-full bg-neutral-900 border border-neutral-700 rounded shadow max-h-48 overflow-auto">
                    <ul class="p-1">
                      <li v-if="!couponSuggestions.length" class="px-3 py-2 text-neutral-400">Nenhum cupom encontrado</li>
                      <li v-for="c in couponSuggestions" :key="c.id" @click="selectCoupon(c)" class="px-3 py-2 hover:bg-neutral-800 cursor-pointer text-neutral-100">
                        <div class="font-medium">{{ c.code }} <span class="text-xs text-neutral-400">{{ c.title || '' }}</span></div>
                        <div class="text-xs text-neutral-400">{{ c.value ? (c.type === 'percent' ? (String(c.value).replace('.', ',') + '%') : ('R$ ' + formatCurrency(c.value))) : '' }}</div>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>

              <!-- removed 'Aplicar desconto' option per user request -->

              <div class="mt-3 text-sm text-neutral-200">
                <div class="flex justify-between"><div>Subtotal</div><div>{{ formatCurrency(displayTotals.subtotal) }}</div></div>
                <div class="flex justify-between mt-1"><div>Impostos</div><div>{{ formatCurrency(displayTotals.totalTax) }}</div></div>
                <div class="flex justify-between mt-1"><div>Desconto</div><div class="text-rose-400">- {{ formatCurrency(displayTotals.discountAmount) }}</div></div>
                <div class="border-t border-neutral-700 mt-2 pt-2 flex justify-between font-semibold"><div>Total</div><div>{{ formatCurrency(displayTotals.total) }}</div></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Full width items panel -->
      <div class="mt-6">
          <div class="bg-neutral-800 p-4 rounded-lg w-full">
          <div class="mb-3">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
              <div class="col-span-1">
                <select v-model="selectedMasterItem" @change="prefillEditor" class="max-w-xs w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="">Adicionar Item</option>
                  <option v-for="it in itemsList" :key="it.id" :value="it.id">{{ it.name }} {{ it.value ? `(${String(it.value).replace('.', ',')})` : '' }}</option>
                </select>
              </div>
              <!-- check moved into editor row -->
            </div>

              <div class="mt-3 bg-neutral-900 p-3 rounded">
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-11 gap-2 items-center">
                <input v-model="editorItem.name" placeholder="Descrição" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                <input v-model="editorItem.description" placeholder="Descrição longa" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
                  <input v-model.number="editorItem.unit" type="number" min="0.01" step="0.01" class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-center h-10" placeholder="Qtd" />
                </div>
                <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
                  <input v-model="editorItem.value" placeholder="0,00" class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-right h-10" />
                </div>
                <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-2">
                  <MultiTaxSelect v-model="editorItem.tax_id" :options="taxaList" placeholder="Sem Taxa" />
                </div>
                  <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-1 flex items-center justify-center">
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
                class="bg-neutral-900 p-2 rounded flex items-center gap-2"
                draggable="true"
                @dragstart="onDragStart($event, idx)"
                @dragover.prevent="onDragOver($event, idx)"
                @drop.prevent="onDrop($event, idx)"
                @dragend="onDragEnd"
              :class="{ 'ring-2 ring-blue-500': dragOverIndex === idx }">
              <!-- drag handle -->
              <div class="flex-shrink-0 w-6 flex items-center justify-center text-neutral-400 cursor-grab hover:cursor-move select-none" title="Arrastar para reordenar">
                <!-- six-dots vertical icon -->
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01" />
                </svg>
              </div>

              <div class="flex-1 w-full">
                <ItemRow :item="it" :taxaList="taxaList" @update="(v) => updateItem(idx, v)" @remove="() => removeItem(idx)" />
              </div>
            </div>

            <!-- Empty State -->
            <div v-if="!items.length" class="text-center py-8 text-neutral-400">
              <p>Nenhum item adicionado ainda.</p>
              <p class="text-sm mt-1">Use o seletor acima para adicionar itens à fatura.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Notes: Admin and Client (full width, stacked) - placed below items panel -->
      <div class="mt-4">
        <div class="bg-neutral-800 p-4 rounded-lg space-y-4">
          <div>
            <label class="block text-sm text-neutral-300 mb-2">Nota do Admin</label>
            <textarea v-model="form.admin_note" rows="4" placeholder="Observações internas (visível apenas para admins)" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"></textarea>
          </div>
          
          <div>
            <label class="block text-sm text-neutral-300 mb-2">Nota do Cliente</label>
            <textarea v-model="form.client_note" rows="4" placeholder="Mensagem para o cliente (aparece na fatura)" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"></textarea>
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
import { useToast } from 'vue-toastification'

const toast = useToast()
const processing = ref(false)

const page = usePage()
const invoice = (page.props as any).invoice || {}

// Form fields - complete like Create.vue
const form = reactive({
  company_id: invoice.company_id || null,
  type: invoice.type || 'Avulso',
  invoice_date: invoice.date ? (new Date(invoice.date)).toISOString().slice(0,10) : '',
  due_date: invoice.duedate ? (new Date(invoice.duedate)).toISOString().slice(0,10) : '',
  is_recurring: invoice.is_recurring || false,
  recurrence_period: invoice.recurrence_period || 'none',
  infinite_recurrence: invoice.infinite_recurrence || false,
  total_cycles: invoice.total_cycles || 1,
  discount_type: invoice.discount_type || 'none',
  discount_value: invoice.discount_value || null as number | null,
  coupon_id: invoice.coupon_id || null,
  agent_id: invoice.addedfrom || null,
  admin_note: invoice.adminnote || '',
  client_note: invoice.clientnote || '',
})

// helper: today's date in YYYY-MM-DD
function formatYMD(d: Date) {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const dd = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${dd}`
}
const todayStr = formatYMD(new Date())

const minDue = computed(() => {
  return form.invoice_date || todayStr
})

// Ensure due_date is never before invoice_date
watch(() => form.invoice_date, (newVal) => {
  if (!newVal) return
  if (form.due_date && form.due_date < newVal) {
    form.due_date = newVal
  }
})

// Keep is_recurring in sync with recurrence_period select
watch(() => form.recurrence_period, (val) => {
  form.is_recurring = val !== 'none'
  if (val === 'none') {
    form.infinite_recurrence = false
    form.total_cycles = 1
  } else {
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
  } catch (err) { /* ignore */ }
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
  const insertAt = (from < to) ? (to - 1) : to
  items.value.splice(insertAt, 0, moved)
  dragIndex.value = null
  dragOverIndex.value = null
}

function onDragEnd() {
  dragIndex.value = null
  dragOverIndex.value = null
}

// Lists and editor state
const itemsList = ref<Array<any>>([])
const taxaList = ref<Array<any>>([])
const selectedMasterItem = ref<string | number | null>('')
const couponsList = ref<Array<any>>([])
const agentsList = ref<Array<any>>([])

// fixed top editor item
const editorItem = reactive({
  item_id: null as number | null,
  name: '',
  description: '',
  unit: 1,
  value: '0,00',
  tax_id: [] as string[],
})

const editorTaxesSummary = computed(() => {
  try {
    if (!editorItem.tax_id || !editorItem.tax_id.length) return ''
    return editorItem.tax_id.map((v: any) => formatTaxLabel(v)).join(', ')
  } catch (e) { return '' }
})

function formatTaxLabel(v: any) {
  try {
    const t = taxaList.value.find((x: any) => String(x.value) === String(v) || String(x.id) === String(v))
    if (!t) return `${String(v).replace('.', ',')}%`
    if (t.type === 'percent' && t.value != null) return `${String(t.value).replace('.', ',')}% ${t.title || ''}`
    if (t.type === 'fixed' && t.value != null) return `R$ ${formatCurrency(t.value)} ${t.title || ''}`
    if (t.data && t.data.taxrate != null) return `${String(t.data.taxrate).replace('.', ',')}% ${t.title || ''}`
    if (t.data && t.data.taxamount != null) return `R$ ${formatCurrency(t.data.taxamount)} ${t.title || ''}`
    if (t.amount != null) return `R$ ${formatCurrency(t.amount)} ${t.title || ''}`
    if (t.fixed === true) return `R$ ${formatCurrency(t.value || t.amount || 0)} ${t.title || ''}`
    if (typeof t.value === 'string') {
      const vv = t.value.trim()
      if (vv.indexOf('R$') !== -1) return `${vv} ${t.title || ''}`
      if (vv.indexOf('%') !== -1) return `${vv} ${t.title || ''}`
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
    editorItem.item_id = null
    editorItem.name = ''
    editorItem.description = ''
    editorItem.unit = 1
    editorItem.value = '0,00'
    editorItem.tax_id = []
    return
  }
  const it = itemsList.value.find((x: any) => String(x.id) === String(id))
  if (!it) return
  editorItem.item_id = it.id
  editorItem.name = it.name || ''
  editorItem.description = it.description || ''
  editorItem.unit = 1
  editorItem.value = it.value != null ? String(it.value).replace('.', ',') : (it.unit != null ? String(it.unit).replace('.', ',') : '0,00')
  editorItem.tax_id = []
}

function confirmAddEditorItem() {
  const newItem: any = { ...editorItem }
  newItem.tax = editorItem.tax_id && editorItem.tax_id.length ? editorItem.tax_id[0] : null
  newItem.tax2 = editorItem.tax_id && editorItem.tax_id.length > 1 ? editorItem.tax_id[1] : null
  newItem.tax_id = Array.isArray(editorItem.tax_id) ? [...editorItem.tax_id] : []
  items.value.push(newItem)
  selectedMasterItem.value = ''
  editorItem.item_id = null
  editorItem.name = ''
  editorItem.description = ''
  editorItem.unit = 1
  editorItem.value = '0,00'
  editorItem.tax_id = []
}

// Company search state
const companySearch = ref('')
const companySuggestions = ref<Array<{ id: number; name: string }>>([])
const companyDropdownOpen = ref(false)
const companyLoading = ref(false)
let companySearchTimer: number | undefined
const companyRoot = ref<HTMLElement | null>(null)
const createRoot = ref<HTMLElement | null>(null)
const createDropdownOpen = ref(false)

// coupon select state
const couponSearch = ref('')
const couponDropdownOpen = ref(false)
const couponRoot = ref<HTMLElement | null>(null)

const couponSuggestions = computed(() => {
  const q = String(couponSearch.value || '').trim().toLowerCase()
  if (!q) return filteredCoupons.value.slice(0, 50)
  return filteredCoupons.value.filter((c: any) => {
    if (!c) return false
    const code = String(c.code || c.id || '').toLowerCase()
    const title = String(c.title || '').toLowerCase()
    return code.indexOf(q) !== -1 || title.indexOf(q) !== -1
  }).slice(0, 50)
})

function selectCoupon(c: any) {
  form.coupon_id = c ? c.id : null
  couponSearch.value = c ? (c.code || String(c.id)) : ''
  couponDropdownOpen.value = false
}

// Initialize with existing invoice data
if (invoice.company) {
  companySearch.value = invoice.company.name || ''
  companySuggestions.value = [{ id: invoice.company.id, name: invoice.company.name }]
}

// Initialize items from invoice
if (invoice.items && Array.isArray(invoice.items)) {
  console.log('Invoice items from backend:', invoice.items)
  items.value = invoice.items.map((i: any) => {
    console.log('Processing item:', i)
    const processedItem = {
      item_id: i.id || i.item_id || null,
      name: i.name || '',
      description: i.description || '',
      unit: Number(i.unit || i.qty) || 1,
      value: i.value != null ? String(i.value).replace('.', ',') : '0,00',
      tax_id: Array.isArray(i.tax_id) ? i.tax_id : (i.tax_id ? [i.tax_id] : []),
    }
    console.log('Processed item:', processedItem)
    return processedItem
  })
  console.log('Final items array:', items.value)
}

// Initialize discount values
if (invoice.discount_type) {
  form.discount_type = invoice.discount_type
  form.discount_value = invoice.discount || null
}

async function loadAllCompanies() {
  companyLoading.value = true
  try {
    const res = await fetch('/admin/companies?perPage=1000', { headers: { Accept: 'application/json' } })
    if (res.ok) {
      const payload = await res.json()
      const list = (payload && payload.data) ? payload.data : payload
      companySuggestions.value = (list || []).map((c: any) => ({ id: c.id, name: c.name }))
    }
  } catch (e) { /* ignore */ }
  companyLoading.value = false
}

async function loadItemsList() {
  try {
    const res = await fetch('/admin/items/json', { headers: { Accept: 'application/json' } })
    if (res.ok) itemsList.value = await res.json()
  } catch (e) { /* ignore */ }
}

async function loadTaxaList() {
  try {
    const res = await fetch('/admin/taxa/json', { headers: { Accept: 'application/json' } })
    if (res.ok) {
      taxaList.value = await res.json()
      console.log('Loaded taxaList:', taxaList.value)
    }
  } catch (e) { 
    console.error('Error loading taxa list:', e)
  }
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
    const res = await fetch('/admin/collaborators/json?perPage=1000', { headers: { Accept: 'application/json' } })
    if (res.ok) {
      const payload = await res.json()
      const list = (payload && payload.data) ? payload.data : payload
      agentsList.value = (list || []).map((u: any) => ({ 
        id: u.id, 
        name: ((u.first_name || '') + ' ' + (u.last_name || '')).trim() || u.email || String(u.id) 
      }))
    }
  } catch (e) { /* ignore */ }
}

// only show coupons that are active and valid
const filteredCoupons = computed(() => {
  const now = new Date()
  return (couponsList.value || []).filter((c: any) => {
    if (!c) return false
    if (c.active === false || c.enabled === false) return false
    if (c.status && String(c.status).toLowerCase() === 'inactive') return false
    if (c.max_uses != null && c.uses != null) {
      if (Number(c.uses) >= Number(c.max_uses)) return false
    }
    return true
  })
})

// keep discount value / coupon selection in sync
watch(() => form.discount_type, (val) => {
  if (val === 'coupon') {
    form.discount_value = null
  } else {
    form.coupon_id = null
  }
})

function onCompanySearch() {
  if (companySearchTimer) window.clearTimeout(companySearchTimer)
  companySearchTimer = window.setTimeout(async () => {
    const q = String(companySearch.value || '').trim()
    if (!q) return
    try {
      companyLoading.value = true
      const res = await fetch(`/admin/companies?q=${encodeURIComponent(q)}&perPage=50`, { headers: { Accept: 'application/json' } })
      if (res.ok) {
        const payload = await res.json()
        const list = (payload && payload.data) ? payload.data : payload
        companySuggestions.value = (list || []).map((c: any) => ({ id: c.id, name: c.name }))
      }
    } catch (e) { /* ignore */ } 
    finally { companyLoading.value = false }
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
  loadAllCompanies()
}

// close dropdown when clicking outside
function handleDocClick(ev: MouseEvent) {
  const target = ev.target as Node | null
  if (companyRoot.value && target && !companyRoot.value.contains(target)) {
    companyDropdownOpen.value = false
  }
  if (couponRoot.value && target && !couponRoot.value.contains(target)) {
    couponDropdownOpen.value = false
  }
  if (createRoot.value && target && !createRoot.value.contains(target)) {
    createDropdownOpen.value = false
  }
}

onMounted(() => {
  loadAllCompanies()
  loadItemsList()
  loadTaxaList()
  loadCouponsList()
  loadAgentsList()
  document.addEventListener('click', handleDocClick)
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocClick)
})

function addItem() {
  if (selectedMasterItem.value) {
    const it = itemsList.value.find((x: any) => String(x.id) === String(selectedMasterItem.value))
    if (it) {
      items.value.push({
        item_id: it.id,
        name: it.name || '',
        description: it.description || '',
        unit: 1,
        value: it.value != null ? String(it.value).replace('.', ',') : '0,00',
        tax: null,
        tax2: null,
      })
      return
    }
  }
  items.value.push({ name: '', description: '', unit: 1, value: '0,00', tax: null, tax2: null })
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
    const unit = Number(it.unit) || 0
    const unitValue = Number(String(it.value).replace(',', '.')) || 0
    const line = unit * unitValue
    subtotal += line
    
    let taxesToApply: any[] = []
    if (Array.isArray(it.tax_id) && it.tax_id.length) {
      taxesToApply = it.tax_id.slice()
    } else if (Array.isArray(it.taxes) && it.taxes.length) {
      taxesToApply = it.taxes.slice()
    } else {
      if (it.tax) taxesToApply.push(it.tax)
      if (it.tax2) taxesToApply.push(it.tax2)
    }
    for (const t of taxesToApply) {
      totalTax += computeTaxAmount(t, line, unit)
    }
  }
  const total = subtotal + totalTax
  return { subtotal: Number(subtotal.toFixed(2)), totalTax: Number(totalTax.toFixed(2)), total: Number(total.toFixed(2)) }
})

const displayTotals = computed(() => {
  const baseSubtotal = totals.value.subtotal
  const baseTax = totals.value.totalTax
  
  let discountBase = 0
  const dtype = form.discount_type
  const dval = Number(form.discount_value || 0)
  if (dtype === 'percent') {
    const pct = isNaN(dval) ? 0 : dval
    discountBase = (baseSubtotal * (pct / 100))
  } else if (dtype === 'fixed') {
    discountBase = isNaN(dval) ? 0 : dval
  } else if (dtype === 'coupon') {
    const c = couponsList.value.find((x: any) => String(x.id) === String(form.coupon_id))
    if (c) {
      if (c.type === 'percent') {
        const pct = Number(c.value || c.discount || 0)
        discountBase = baseSubtotal * (pct / 100)
      } else {
        discountBase = Number(c.value || c.discount || 0)
      }
    }
  }
  
  if (discountBase < 0) discountBase = 0
  
  const totalBefore = baseSubtotal + baseTax
  let final = totalBefore - discountBase
  if (final < 0) final = 0
  return {
    subtotal: Number(baseSubtotal.toFixed(2)),
    totalTax: Number(baseTax.toFixed(2)),
    discountAmount: Number(discountBase.toFixed(2)),
    total: Number(final.toFixed(2)),
  }
})

function computeTaxAmount(tRef: any, lineAmount: number, unit: number) {
  try {
    let taxObj: any = null
    if (tRef != null && typeof tRef !== 'object') {
      taxObj = taxaList.value.find((x: any) => String(x.value) === String(tRef) || String(x.id) === String(tRef)) || null
    }
    
    if (!taxObj && typeof tRef === 'string') {
      const s = tRef.trim()
      if (s.indexOf('R$') !== -1) {
        const amt = Number(s.replace(/[^\d,.-]/g, '').replace(',', '.'))
        return !isNaN(amt) ? amt * unit : 0
      }
      if (s.indexOf('%') !== -1) {
        const pct = Number(s.replace(/[^\d,.-]/g, '').replace(',', '.'))
        return !isNaN(pct) ? lineAmount * (pct / 100) : 0
      }
      if (s.indexOf('|') !== -1) {
        const parts = s.split('|')
        const numPart = Number((parts[1] || '').replace(',', '.'))
        return !isNaN(numPart) ? lineAmount * (numPart / 100) : 0
      }
      const numGuess = Number(s.replace(',', '.').replace(/[^0-9.\-\.]/g, ''))
      if (!isNaN(numGuess)) return lineAmount * (numGuess / 100)
    }
    
    if (tRef && typeof tRef === 'object') {
      taxObj = tRef
    }
    
    if (taxObj) {
      if (taxObj.type && String(taxObj.type).toLowerCase() !== 'percent') {
        const amt = Number(taxObj.value || taxObj.amount || 0)
        return !isNaN(amt) ? amt * unit : 0
      }
      
      if (taxObj.type === 'percent' && taxObj.value != null) {
        const pct = Number(taxObj.value)
        return !isNaN(pct) ? lineAmount * (pct / 100) : 0
      }
      if (taxObj.type === 'fixed' && taxObj.value != null) {
        const amt = Number(taxObj.value)
        return !isNaN(amt) ? amt * unit : 0
      }
      
      if (taxObj.data && taxObj.data.taxrate != null) {
        const pct = Number(taxObj.data.taxrate)
        return !isNaN(pct) ? lineAmount * (pct / 100) : 0
      }
      if (taxObj.data && taxObj.data.taxamount != null) {
        const amt = Number(taxObj.data.taxamount)
        return !isNaN(amt) ? amt * unit : 0
      }
      if (taxObj.amount != null) {
        const amt = Number(taxObj.amount)
        return !isNaN(amt) ? amt * unit : 0
      }
      if (taxObj.fixed === true) {
        const amt = Number(taxObj.value || taxObj.amount || 0)
        return !isNaN(amt) ? amt * unit : 0
      }
      
      if (typeof taxObj.value === 'string') {
        const vv = taxObj.value.trim()
        if (vv.indexOf('R$') !== -1) {
          const amt = Number(vv.replace(/[^\d,.-]/g, '').replace(',', '.'))
          return !isNaN(amt) ? amt * unit : 0
        }
        if (vv.indexOf('%') !== -1) {
          const pct = Number(vv.replace(/[^\d,.-]/g, '').replace(',', '.'))
          return !isNaN(pct) ? lineAmount * (pct / 100) : 0
        }
      }
      if (taxObj.value != null && !isNaN(Number(taxObj.value))) {
        const val = Number(taxObj.value)
        const titleSuggestsCurrency = (taxObj.title || '').toLowerCase().indexOf('r$') !== -1
        if (titleSuggestsCurrency || val >= 1) {
          return val * unit
        } else {
          return lineAmount * (val / 100)
        }
      }
    }
    
    if (!isNaN(Number(tRef))) {
      const pct = Number(tRef) || 0
      return lineAmount * (pct / 100)
    }
    
    return 0
  } catch (e) { return 0 }
}

async function submit(registerPayment: boolean = false) {
  if (!form.company_id) {
    toast.error('Informe a empresa emissora')
    return
  }
  if (!form.due_date) {
    toast.error('Data de vencimento é obrigatória')
    return
  }
  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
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
      is_recurring: form.is_recurring,
      recurrence_period: form.recurrence_period,
      infinite_recurrence: form.infinite_recurrence,
      total_cycles: form.total_cycles,
      discount_type: form.discount_type,
      discount_value: form.discount_value,
      coupon_id: form.coupon_id,
      agent_id: form.agent_id || null,
      admin_note: form.admin_note || null,
      client_note: form.client_note || null,
      register_payment: registerPayment ? 1 : 0,
      items: items.value.map(it => ({ ...it })),
    }
    
    const res = await fetch(`/admin/invoices/${invoice.id}`, { 
      method: 'PATCH', 
      headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': token }, 
      body: JSON.stringify(payload) 
    })
    
    if (res.redirected) { 
      window.location.href = res.url
      return 
    }
    
    if (res.ok) {
      toast.success('Fatura atualizada com sucesso')
      router.visit('/admin/invoices')
    } else {
      toast.error('Erro ao atualizar fatura')
    }
  } catch (e) { 
    toast.error('Erro ao atualizar fatura') 
  } finally { 
    processing.value = false 
  }
}

function goBack() { 
  router.visit('/admin/invoices') 
}
</script>

