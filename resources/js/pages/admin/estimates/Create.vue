<template>
  <AppLayout>

    <Head :title="isEdit ? 'Editar Orçamento' : 'Criar Orçamento'" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">{{ isEdit ? 'Editar Orçamento' : 'Novo Orçamento' }}</h1>
        <div ref="createRoot" class="relative inline-flex">
          <button @click="submit()" :disabled="processing"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-l-md">{{ isEdit ? 'Atualizar' : 'Criar'
            }}</button>
          <button @click.prevent="createDropdownOpen = !createDropdownOpen" :aria-expanded="createDropdownOpen"
            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-r-md border-l border-blue-700">
            <span class="inline-block transform" :class="{ 'rotate-180': createDropdownOpen }">▾</span>
          </button>

          <div v-if="createDropdownOpen"
            class="absolute right-0 top-full mt-2 w-56 bg-white rounded shadow z-50 overflow-hidden">
            <ul class="text-sm text-neutral-800">
              <li>
                <button @click.prevent="submit(true)" class="w-full text-left px-4 py-2 hover:bg-neutral-100">{{ isEdit
                  ? 'Atualizar e gera fatura' : 'Criar e gera fatura' }}</button>
              </li>
            </ul>
          </div>
        </div>
      </div>


      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-sm text-neutral-300">Cliente / Lead (Destinatário)</label>
                <div class="relative" ref="companyRoot">
                  <button type="button" @click="openCompanyDropdown"
                    class="w-full text-left px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 flex items-center justify-between">
                    <span class="truncate">{{ companySearch || 'Busque por Cliente ou Lead...' }}</span>
                    <span class="ml-2">▾</span>
                  </button>

                  <div v-if="companyDropdownOpen"
                    class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow max-h-64 overflow-auto">
                    <div class="p-2">
                      <input id="company-search-input" v-model="companySearch" @input="onCompanySearch"
                        placeholder="Digite o nome..."
                        class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                    </div>
                    <ul class="max-h-40 overflow-auto">
                      <li v-if="companyLoading" class="px-3 py-2 text-neutral-400">Buscando...</li>
                      <li v-else-if="!companySuggestions.length" class="px-3 py-2 text-neutral-400">Nenhum registro
                        encontrado</li>
                      <li v-for="c in companySuggestions" :key="c.type + c.id" @click="selectCompany(c)"
                        class="px-3 py-2 hover:bg-neutral-700 cursor-pointer text-neutral-100 border-b border-neutral-700/50 last:border-0">
                        <div class="flex justify-between items-center">
                          <span>{{ c.name }}</span>
                          <span class="text-xs px-2 py-0.5 rounded font-medium"
                            :class="c.type === 'lead' ? 'bg-blue-900 text-blue-200' : 'bg-green-900 text-green-200'">
                            {{ c.type === 'lead' ? 'LEAD' : 'CLIENTE' }}
                          </span>
                        </div>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Tipo</label>
                <select v-model="form.type"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="Avulso">Avulso</option>
                  <option value="50/50">50/50</option>
                  <option value="Assinatura">Assinatura</option>
                  <option value="Parcelamento">Parcelamento</option>
                </select>
              </div>
            </div>
            <!-- merged metadata: dates, recurrence and discount inside same panel -->
            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-sm text-neutral-300">Data do Orçamento</label>
                <input v-model="form.invoice_date" type="date"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Data de Vencimento <span
                    class="text-red-400">*</span></label>
                <input v-model="form.due_date" :min="minDue" type="date"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" required />
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Orçamento recorrente?</label>
                <select v-model="form.recurrence_period"
                  :disabled="form.type === 'Avulso' || form.type === '50/50'"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed">
                  <option value="none">Não</option>
                  <option value="semanal">Semanal</option>
                  <option value="quinzenal">Quinzenal</option>
                  <option value="mensal">Mensal</option>
                  <option value="bimestral">Bimestral</option>
                  <option value="trimestral">Trimestral</option>
                  <option value="semestral">Semestral</option>
                  <option value="anual">Anual</option>
                </select>

                <div v-if="form.recurrence_period !== 'none'" class="mt-2 space-y-2">
                  <label v-if="form.type !== 'Parcelamento' && form.type !== 'Assinatura'" class="inline-flex items-center gap-2 text-sm text-neutral-300">
                    <input type="checkbox" v-model="form.infinite_recurrence" /> <span>Recorrência infinita</span>
                  </label>
                  <div v-if="!form.infinite_recurrence">
                    <label class="text-sm text-neutral-300">Total de ciclos</label>
                    <input type="number" v-model.number="form.total_cycles" min="2" step="1" inputmode="numeric"
                      @input="form.total_cycles = Math.max(2, Math.round(form.total_cycles || 2))"
                      @change="form.total_cycles = Math.max(2, Math.round(form.total_cycles || 2))"
                      @keydown.up="$event.preventDefault(); form.total_cycles = Math.max(2, (form.total_cycles || 2) + 1)"
                      @keydown.down="$event.preventDefault(); form.total_cycles = Math.max(2, (form.total_cycles || 2) - 1)"
                      class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                  </div>
                </div>
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Agente de Venda</label>
                <div>
                  <select v-model="form.agent_id"
                    class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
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
            <label class="block text-sm text-neutral-300">Desconto</label>
            <div class="flex flex-col gap-2">
              <select v-model="form.discount_type"
                class="w-full px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700">
                <option value="none">Sem desconto</option>
                <option value="percent">% Percentual</option>
                <option value="fixed">R$ Valor</option>
                <option value="coupon">Cupom</option>
              </select>

              <input v-if="form.discount_type === 'percent' || form.discount_type === 'fixed'"
                v-model.number="form.discount_value" :placeholder="form.discount_type === 'percent' ? '0,00 %' : '0,00'"
                type="number" step="0.01" min="0"
                class="w-full px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" />

              <div v-if="form.discount_type === 'coupon'" class="mt-2">
                <label class="text-xs text-neutral-400">Cupom (ativos e válidos)</label>
                <div class="relative" ref="couponRoot">
                  <input type="text" v-model="couponSearch" @focus="couponDropdownOpen = true"
                    placeholder="Digite o código do cupom"
                    class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" />
                  <div v-if="couponDropdownOpen"
                    class="absolute z-50 mt-1 w-full bg-neutral-900 border border-neutral-700 rounded shadow max-h-48 overflow-auto">
                    <ul class="p-1">
                      <li v-if="!couponSuggestions.length" class="px-3 py-2 text-neutral-400">Nenhum cupom encontrado
                      </li>
                      <li v-for="c in couponSuggestions" :key="c.id" @click="selectCoupon(c)"
                        class="px-3 py-2 hover:bg-neutral-800 cursor-pointer text-neutral-100">
                        <div class="font-medium">{{ c.code }} <span class="text-xs text-neutral-400">{{ c.title || ''
                            }}</span></div>
                        <div class="text-xs text-neutral-400">{{ c.value ? (c.type === 'percent' ?
                          (String(c.value).replace('.', ',') + '%') : ('R$ ' + formatCurrency(c.value))) : '' }}</div>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>

              <div class="mt-3 text-sm text-neutral-200">
                <div class="flex justify-between">
                  <div>Subtotal</div>
                  <div>{{ formatCurrency(displayTotals.subtotal) }}</div>
                </div>
                <div class="flex justify-between mt-1">
                  <div>Impostos</div>
                  <div>{{ formatCurrency(displayTotals.totalTax) }}</div>
                </div>
                <div class="flex justify-between mt-1">
                  <div>Desconto</div>
                  <div class="text-rose-400">- {{ formatCurrency(displayTotals.discountAmount) }}</div>
                </div>
                <div class="border-t border-neutral-700 mt-2 pt-2 flex justify-between font-semibold">
                  <div>Total</div>
                  <div>{{ formatCurrency(displayTotals.total) }}</div>
                </div>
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
                <select v-model="selectedMasterItem" @change="prefillEditor"
                  class="max-w-xs w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="">Adicionar Item</option>
                  <option v-for="it in itemsList" :key="it.id" :value="it.id">{{ it.name }} {{ it.value ?
                    `(${String(it.value).replace('.', ',')})` : '' }}</option>
                </select>
              </div>
            </div>

            <div class="mt-3 bg-neutral-900 p-3 rounded">
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-11 gap-2 items-center">
                <input v-model="editorItem.name" placeholder="Descrição"
                  class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                <input v-model="editorItem.description" placeholder="Descrição longa"
                  class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
                  <input v-model.number="editorItem.unit" type="number" min="1" step="1" inputmode="numeric"
                    @input="editorItem.unit = Math.max(1, Math.round(editorItem.unit || 1))"
                    @change="editorItem.unit = Math.max(1, Math.round(editorItem.unit || 1))"
                    @keydown.up="$event.preventDefault(); editorItem.unit = Math.max(1, (editorItem.unit || 1) + 1)"
                    @keydown.down="$event.preventDefault(); editorItem.unit = Math.max(1, (editorItem.unit || 1) - 1)"
                    class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10"
                    placeholder="Qtd" />
                </div>
                <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
                  <input v-model="editorItem.value" placeholder="0,00"
                    class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10" />
                </div>
                <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-2">
                  <MultiTaxSelect v-model="editorItem.tax_id" :options="taxaList" placeholder="Sem Taxa" />
                </div>
                <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-1 flex items-center justify-center">
                  <button @click.prevent="confirmAddEditorItem"
                    class="w-full md:w-10 h-10 flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white rounded">✓</button>
                </div>
              </div>
            </div>
          </div>
          <label class="block text-sm text-neutral-300 mb-2">Itens</label>
          <div class="space-y-2">
            <div v-for="(it, idx) in items" :key="idx" class="bg-neutral-900 p-2 rounded flex items-center gap-2"
              draggable="true" @dragstart="onDragStart($event, idx)" @dragover.prevent="onDragOver($event, idx)"
              @drop.prevent="onDrop($event, idx)" @dragend="onDragEnd"
              :class="{ 'ring-2 ring-blue-500': dragOverIndex === idx }">
              <!-- drag handle -->
              <div
                class="flex-shrink-0 w-6 flex items-center justify-center text-neutral-400 cursor-grab hover:cursor-move select-none"
                title="Arrastar para reordenar">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                  stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01" />
                </svg>
              </div>

              <div class="flex-1 w-full">
                <ItemRow :item="it" :taxaList="taxaList" @update="(v) => updateItem(idx, v)"
                  @remove="() => removeItem(idx)" />
              </div>
            </div>
          </div>
        </div>
      </div>
      <!-- Notes: Admin and Client (full width, stacked) - placed below items panel -->
      <div class="mt-4">
        <div class="bg-neutral-800 p-4 rounded-lg w-full space-y-4">
          <div>
            <label class="block text-sm text-neutral-300 mb-2">Nota da Admin</label>
            <textarea v-model="form.admin_note" rows="4"
              class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
              placeholder="Observações internas (visível apenas para admins)"></textarea>
          </div>

          <div>
            <label class="block text-sm text-neutral-300 mb-2">Nota do Cliente</label>
            <textarea v-model="form.client_note" rows="4"
              class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
              placeholder="Mensagem para o cliente (aparece na fatura)"></textarea>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { ref, reactive, computed, watch, onMounted, nextTick, onUnmounted, defineProps } from 'vue'
import ItemRow from '@/components/invoice/ItemRow.vue'
import MultiTaxSelect from '@/components/ui/MultiTaxSelect.vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const processing = ref(false)
// 🔐 Idempotency key: gerado uma vez, mantido para retry, descartado em sucesso
const idempotency_key = ref<string>('')

const page = usePage()

// 🔐 Helper: Gerar UUID v4 para idempotency_key
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
    const r = (Math.random() * 16) | 0
    const v = c === 'x' ? r : (r & 0x3) | 0x8
    return v.toString(16)
  })
}

// Accept optional initial estimate when reused for editing
const props = defineProps<{ initialEstimate?: any; initialLeadId?: number | null }>()
const initialEstimate = props.initialEstimate || null
const isEdit = computed(() => !!initialEstimate)

// Form fields (reuse invoice-style fields for full parity)
const form = reactive({
  company_id: null as number | null,
  lead_id: props.initialLeadId || null as number | null,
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
  admin_note: '' as string | null,
  client_note: '' as string | null,
})

// If editing, populate form from initialEstimate
if (initialEstimate) {
  form.company_id = initialEstimate.company_id ?? null
  form.lead_id = initialEstimate.lead_id ?? null
  form.type = initialEstimate.type || form.type
  form.invoice_date = initialEstimate.date || form.invoice_date
  form.due_date = initialEstimate.duedate || form.due_date
  form.is_recurring = !!initialEstimate.is_recurring
  form.recurrence_period = initialEstimate.recurrence_period || form.recurrence_period
  form.infinite_recurrence = !!initialEstimate.infinite_recurrence
  form.total_cycles = initialEstimate.total_cycles ?? form.total_cycles
  form.discount_type = initialEstimate.discount_type || form.discount_type
  form.discount_value = initialEstimate.discount_value ?? form.discount_value
  form.coupon_id = initialEstimate.coupon_id ?? form.coupon_id
  form.agent_id = initialEstimate.agent_id ?? form.agent_id
  form.admin_note = initialEstimate.admin_note ?? form.admin_note
  form.client_note = initialEstimate.client_note ?? form.client_note
  // items will be handled below
}

function formatYMD(d: Date) {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const dd = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${dd}`
}
const todayStr = formatYMD(new Date())
if (!form.invoice_date) form.invoice_date = todayStr

const minDue = computed(() => form.invoice_date || todayStr)

watch(() => form.invoice_date, (newVal) => {
  if (!newVal) return
  if (form.due_date && form.due_date < newVal) {
    form.due_date = newVal
  }
})

watch(() => form.recurrence_period, (val) => {
  form.is_recurring = val !== 'none'
  if (val === 'none') {
    form.infinite_recurrence = false
    form.total_cycles = 1
  } else {
    // Não sobrescrever infinite_recurrence se for Parcelamento (já configurado como false)
    if (form.type !== 'Parcelamento') {
      form.infinite_recurrence = true
    }
  }
})

watch(() => form.type, (newType) => {
  if (newType === 'Assinatura') {
    form.recurrence_period = 'mensal'
    form.is_recurring = true
    form.infinite_recurrence = true
  } else if (newType === 'Parcelamento') {
    form.recurrence_period = 'mensal'
    form.is_recurring = true
    form.infinite_recurrence = false
    form.total_cycles = 2
  } else if (newType === '50/50' || newType === 'Avulso') {
    form.recurrence_period = 'none'
    form.is_recurring = false
    form.infinite_recurrence = false
    form.total_cycles = 1
  }
})

// Force total_cycles to always be an integer
watch(() => form.total_cycles, (val) => {
  if (val != null && !Number.isInteger(val)) {
    form.total_cycles = Math.round(val)
  }
}, { immediate: true })

// ✅ DECLARE editorItem BEFORE watchers that use it
const editorItem = reactive({ item_id: null as number | null, name: '', description: '', unit: 1, value: '0,00', tax_id: [] as string[] })

// Force editorItem.unit to always be an integer
watch(() => editorItem.unit, (val) => {
  if (val != null && !Number.isInteger(val)) {
    editorItem.unit = Math.round(val)
  }
}, { immediate: true })

const items = ref<any[]>(initialEstimate && Array.isArray(initialEstimate.items) ? initialEstimate.items.map((it: any) => ({ ...it })) : [])

const dragIndex = ref<number | null>(null)
const dragOverIndex = ref<number | null>(null)

function onDragStart(e: DragEvent, idx: number) {
  dragIndex.value = idx
  try { e.dataTransfer?.setData('text/plain', String(idx)); e.dataTransfer!.effectAllowed = 'move' } catch (err) { }
}
function onDragOver(e: DragEvent, idx: number) { e.preventDefault(); dragOverIndex.value = idx }
function onDrop(e: DragEvent, idx: number) {
  e.preventDefault()
  const from = (dragIndex.value !== null) ? dragIndex.value : Number(e.dataTransfer?.getData('text/plain'))
  const to = idx
  if (isNaN(from) || from === to) { dragIndex.value = null; dragOverIndex.value = null; return }
  const moved = items.value.splice(from, 1)[0]
  const insertAt = (from < to) ? (to - 1) : to
  items.value.splice(insertAt, 0, moved)
  dragIndex.value = null
  dragOverIndex.value = null
}
function onDragEnd() { dragIndex.value = null; dragOverIndex.value = null }

const itemsList = ref<Array<any>>([])
const taxaList = ref<Array<any>>([])
const selectedMasterItem = ref<string | number | null>('')
const couponsList = ref<Array<any>>([])
const agentsList = ref<Array<any>>([])

function prefillEditor() {
  const id = selectedMasterItem.value
  if (!id) { editorItem.item_id = null; editorItem.name = ''; editorItem.description = ''; editorItem.unit = 1; editorItem.value = '0,00'; editorItem.tax_id = []; return }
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
  editorItem.item_id = null; editorItem.name = ''; editorItem.description = ''; editorItem.unit = 1; editorItem.value = '0,00'; editorItem.tax_id = []
}

function addSelectedMasterItem() {
  if (!selectedMasterItem.value) return
  const it = itemsList.value.find((x: any) => String(x.id) === String(selectedMasterItem.value))
  if (!it) return
  items.value.push({ item_id: it.id, name: it.name || '', description: it.description || '', unit: 1, value: it.value != null ? String(it.value).replace('.', ',') : (it.unit != null ? String(it.unit).replace('.', ',') : '0,00'), tax: null, tax2: null })
  selectedMasterItem.value = null
}

const companySearch = ref('')
const companySuggestions = ref<Array<{ type: string; id: number; name: string }>>([])
const companyDropdownOpen = ref(false)
const companyLoading = ref(false)
let companySearchTimer: number | undefined
const companyRoot = ref<HTMLElement | null>(null)
const createRoot = ref<HTMLElement | null>(null)
const createDropdownOpen = ref(false)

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

function selectCoupon(c: any) { form.coupon_id = c ? c.id : null; couponSearch.value = c ? (c.code || String(c.id)) : ''; couponDropdownOpen.value = false }

const initialCompanies = (page.props as any).companies || []
if (initialCompanies && initialCompanies.length) companySuggestions.value = initialCompanies.map((c: any) => ({ type: 'company', id: c.id, name: c.name }))

async function loadAllCompanies() {
  companyLoading.value = true
  console.log('[DEBUG] Iniciando carregamento de companies e leads...')
  try {
    // fetch companies and leads to allow selecting either as client
    const [cRes, lRes] = await Promise.all([
      fetch('/admin/companies?perPage=1000', { headers: { Accept: 'application/json' } }),
      fetch('/admin/leads?perPage=1000', { headers: { Accept: 'application/json' } })
    ])
    
    console.log('[DEBUG] cRes status:', cRes?.status, 'lRes status:', lRes?.status)
    
    const companiesList: any[] = []
    const leadsList: any[] = []
    if (cRes && cRes.ok) {
      const payload = await cRes.json().catch(() => null)
      console.log('[DEBUG] Companies payload:', payload)
      const list = (payload && payload.data) ? payload.data : payload
      companiesList.push(...(list || []))
    }
    if (lRes && lRes.ok) {
      const payload = await lRes.json().catch(() => null)
      console.log('[DEBUG] Leads payload:', payload)
      const list = (payload && payload.data) ? payload.data : payload
      leadsList.push(...(list || []))
    }

    console.log('[DEBUG] Companies count:', companiesList.length, 'Leads count:', leadsList.length)

    // Merge and label leads so user can distinguish
    // Filter leads: only show those WITHOUT company_id (not yet converted to customer) and NOT converted
    const mappedCompanies = companiesList.map((c: any) => ({ type: 'company', id: c.id, name: c.name }))
    const mappedLeads = leadsList
      .filter((l: any) => !l.company_id && !l.converted) // Only leads without company_id and not converted
      .map((l: any) => ({ type: 'lead', id: l.id, name: `${l.first_name || ''} ${l.last_name || ''}`.trim() || (l.email || ('Lead #' + l.id)) }))
    
    console.log('[DEBUG] Mapped Companies:', mappedCompanies.length, 'Mapped Leads:', mappedLeads.length)
    console.log('[DEBUG] Mapped Leads:', mappedLeads)
    
    companySuggestions.value = [...mappedCompanies, ...mappedLeads]
    console.log('[DEBUG] Total suggestions:', companySuggestions.value.length)
  } catch (e) { 
    console.error('[DEBUG] Erro ao carregar companies/leads:', e)
  }
  companyLoading.value = false
}

onMounted(async () => {
  await loadAllCompanies()
  loadItemsList()
  loadTaxaList()
  loadCouponsList()
  loadAgentsList()

  // Handle URL parameters for pre-selecting company or lead
  const params = new URLSearchParams(window.location.search)
  const companyIdFromUrl = params.get('company_id')
  const leadIdFromUrl = params.get('lead_id')

  // Se ambos estiverem presentes, ignora os dois
  if (companyIdFromUrl && leadIdFromUrl) {
    console.warn('Ambos company_id e lead_id presentes na URL - ignorando para evitar conflito')
    return
  }

  // Se houver company_id, seleciona a empresa
  if (companyIdFromUrl) {
    const companyId = Number(companyIdFromUrl)
    const company = companySuggestions.value.find((c: any) => c.type === 'company' && c.id === companyId)
    if (company) {
      selectCompany(company)
    } else {
      console.warn(`Empresa com ID ${companyId} não encontrada na lista`)
    }
  }
  // Se houver lead_id, seleciona o lead
  else if (leadIdFromUrl) {
    const leadId = Number(leadIdFromUrl)
    const lead = companySuggestions.value.find((c: any) => c.type === 'lead' && c.id === leadId)
    if (lead) {
      selectCompany(lead)
    } else {
      console.warn(`Lead com ID ${leadId} não encontrado na lista`)
    }
  }
})

watch(() => form.company_id, (val) => { setTimeout(() => loadAgentsList(), 50) })
onUnmounted(() => { })

async function loadItemsList() { try { const res = await fetch('/admin/items/json', { headers: { Accept: 'application/json' } }); if (res.ok) itemsList.value = await res.json() } catch (e) { } }
async function loadTaxaList() { try { const res = await fetch('/admin/taxa/json', { headers: { Accept: 'application/json' } }); if (res.ok) taxaList.value = await res.json() } catch (e) { } }
async function loadCouponsList() { try { const res = await fetch('/admin/coupons/json', { headers: { Accept: 'application/json' } }); if (!res.ok) return; const payload = await res.json().catch(() => null); const list = (payload && payload.data) ? payload.data : payload; couponsList.value = list || [] } catch (e) { } }

const filteredCoupons = computed(() => {
  const now = new Date()
  return (couponsList.value || []).filter((c: any) => {
    if (!c) return false
    if (c.active === false || c.enabled === false) return false
    if (c.status && String(c.status).toLowerCase() === 'inactive') return false
    const startKeys = ['starts_at', 'start_at', 'valid_from']
    const endKeys = ['expires_at', 'expires', 'valid_until', 'ends_at']
    for (const k of startKeys) { if (c[k]) { const d = new Date(String(c[k])); if (!isNaN(d.getTime()) && d > now) return false } }
    for (const k of endKeys) { if (c[k]) { const d = new Date(String(c[k])); if (!isNaN(d.getTime()) && d < now) return false } }
    if (c.max_uses != null && c.uses != null) { if (Number(c.uses) >= Number(c.max_uses)) return false }
    return true
  })
})

watch(() => form.discount_type, (val) => { if (val === 'coupon') form.discount_value = null; else form.coupon_id = null })

async function loadAgentsList() {
  agentsList.value = []
  try {
    const r = await fetch('/admin/collaborators/json?perPage=1000', { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
    if (r.ok) {
      const payload = await r.json()
      const list = (payload && payload.data) ? payload.data : payload
      agentsList.value = (list || []).map((u: any) => ({ id: u.id, name: (u.first_name || u.name || u.email || u.id) }))
    }
  } catch (e) { agentsList.value = [] }
}

function onCompanySearch() {
  if (companySearchTimer) window.clearTimeout(companySearchTimer)
  companySearchTimer = window.setTimeout(async () => {
    const q = String(companySearch.value || '').trim()
    if (!q) {
      // Se não tem busca, mostra tudo (companies + leads sem company_id)
      if (initialCompanies && initialCompanies.length) { 
        // Se tem initialCompanies, precisa carregar os leads também
        try {
          const lRes = await fetch(`/admin/leads?perPage=1000`, { headers: { Accept: 'application/json' } })
          const leadsList = []
          if (lRes && lRes.ok) {
            const payload = await lRes.json().catch(() => null)
            const list = (payload && payload.data) ? payload.data : payload
            leadsList.push(...(list || []))
          }
          const mappedCompanies = initialCompanies.map((c: any) => ({ type: 'company', id: c.id, name: c.name }))
          const mappedLeads = leadsList
            .filter((l: any) => !l.company_id)
            .map((l: any) => ({ type: 'lead', id: l.id, name: `${l.first_name || ''} ${l.last_name || ''}`.trim() || (l.email || ('Lead #' + l.id)) }))
          companySuggestions.value = [...mappedCompanies, ...mappedLeads]
        } catch (e) {
          companySuggestions.value = initialCompanies.map((c: any) => ({ type: 'company', id: c.id, name: c.name }))
        }
        return 
      }
    }
    try {
      companyLoading.value = true
      // query both companies and leads and merge
      const [cRes, lRes] = await Promise.all([
        fetch(`/admin/companies?q=${encodeURIComponent(q)}&perPage=50`, { headers: { Accept: 'application/json' } }),
        fetch(`/admin/leads?q=${encodeURIComponent(q)}&perPage=50`, { headers: { Accept: 'application/json' } })
      ])
      const companies = []
      const leads = []
      if (cRes && cRes.ok) { const payload = await cRes.json().catch(() => null); const list = (payload && payload.data) ? payload.data : payload; companies.push(...(list || [])) }
      if (lRes && lRes.ok) { const payload = await lRes.json().catch(() => null); const list = (payload && payload.data) ? payload.data : payload; leads.push(...(list || [])) }
      const mappedCompanies = companies.map((c: any) => ({ type: 'company', id: c.id, name: c.name }))
      // Filter leads: only show those WITHOUT company_id (not yet converted to customer)
      const mappedLeads = leads
        .filter((l: any) => !l.company_id) // Only leads without company_id
        .map((l: any) => ({ type: 'lead', id: l.id, name: `${l.first_name || ''} ${l.last_name || ''}`.trim() || (l.email || ('Lead #' + l.id)) }))
      companySuggestions.value = [...mappedCompanies, ...mappedLeads]
    } catch (e) { } finally { companyLoading.value = false }
  }, 250)
}

function selectCompany(c: { type: string; id: number; name: string }) {
  if (!c) return
  if (c.type === 'company') {
    form.company_id = c.id
    form.lead_id = null
  } else {
    form.lead_id = c.id
    form.company_id = null
  }
  companySearch.value = c.name
  companyDropdownOpen.value = false
}
function openCompanyDropdown() { companyDropdownOpen.value = !companyDropdownOpen.value; if (companyDropdownOpen.value) { loadAllCompanies().then(() => { onCompanySearch(); nextTick(() => { const el = document.getElementById('company-search-input') as HTMLInputElement | null; if (el) el.focus() }) }) } }
function clearCompany() { form.company_id = null; form.lead_id = null; companySearch.value = ''; if (initialCompanies && initialCompanies.length) companySuggestions.value = initialCompanies.map((c: any) => ({ type: 'company', id: c.id, name: c.name })); else loadAllCompanies() }

function handleDocClick(ev: MouseEvent) {
  const target = ev.target as Node | null
  if (companyRoot.value) { if (target && !companyRoot.value.contains(target)) companyDropdownOpen.value = false }
  if (couponRoot.value) { if (target && !couponRoot.value.contains(target)) couponDropdownOpen.value = false }
  if (createRoot.value) { if (target && !createRoot.value.contains(target)) createDropdownOpen.value = false }
}
document.addEventListener('click', handleDocClick)
onUnmounted(() => document.removeEventListener('click', handleDocClick))

function addItem() { if (selectedMasterItem.value) { const it = itemsList.value.find((x: any) => String(x.id) === String(selectedMasterItem.value)); if (it) { items.value.push({ item_id: it.id, name: it.name || '', description: it.description || '', unit: 1, value: it.value != null ? String(it.value).replace('.', ',') : (it.unit != null ? String(it.unit).replace('.', ',') : '0,00'), tax: null, tax2: null }); return } } items.value.push({ name: '', description: '', unit: 1, value: '0,00', tax: null, tax2: null }) }

function updateItem(idx: number, payload: any) { items.value[idx] = { ...payload } }
function removeItem(idx: number) { items.value.splice(idx, 1) }

const totals = computed(() => {
  let subtotal = 0
  let totalTax = 0
  for (const it of items.value) {
    const unit = Number(it.unit) || 0
    const unitValue = Number(String(it.value).replace(',', '.')) || 0
    const line = unit * unitValue
    subtotal += line
    let taxesToApply: any[] = []
    if (Array.isArray(it.tax_id) && it.tax_id.length) taxesToApply = it.tax_id.slice()
    else if (Array.isArray(it.taxes) && it.taxes.length) taxesToApply = it.taxes.slice()
    else { if (it.tax) taxesToApply.push(it.tax); if (it.tax2) taxesToApply.push(it.tax2) }
    for (const t of taxesToApply) totalTax += computeTaxAmount(t, line, unit)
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
  if (dtype === 'percent') { const pct = isNaN(dval) ? 0 : dval; discountBase = (baseSubtotal * (pct / 100)) }
  else if (dtype === 'fixed') discountBase = isNaN(dval) ? 0 : dval
  else if (dtype === 'coupon') { const c = couponsList.value.find((x: any) => String(x.id) === String(form.coupon_id)); if (c) { if (c.type === 'percent') { const pct = Number(c.value) || 0; discountBase = baseSubtotal * (pct / 100) } else { discountBase = Number(c.value) || 0 } } }
  if (discountBase < 0) discountBase = 0
  const totalBefore = baseSubtotal + baseTax
  let final = totalBefore - discountBase
  if (final < 0) final = 0
  return { subtotal: Number(baseSubtotal.toFixed(2)), totalTax: Number(baseTax.toFixed(2)), discountAmount: Number(discountBase.toFixed(2)), total: Number(final.toFixed(2)) }
})

function computeTaxAmount(tRef: any, lineAmount: number, unit: number) {
  try {
    let taxObj: any = null
    if (tRef != null && typeof tRef !== 'object') taxObj = taxaList.value.find((x: any) => String(x.value) === String(tRef) || String(x.id) === String(tRef)) || null
    if (!taxObj && typeof tRef === 'string') {
      const s = tRef.trim()
      if (s.indexOf('R$') !== -1) { const num = Number(s.replace('R$', '').replace('.', '').replace(',', '.').replace(/[^0-9.\-]/g, '')) || 0; return num * unit }
      if (s.indexOf('%') !== -1) { const num = Number(s.replace('%', '').replace(',', '.').replace(/[^0-9.\-]/g, '')) || 0; return lineAmount * (num / 100) }
      if (s.indexOf('|') !== -1) { const part = s.split('|').pop() || ''; const num = Number(part.replace(',', '.').replace(/[^0-9.\-]/g, '')); if (!isNaN(num)) return lineAmount * (num / 100) }
      const numGuess = Number(s.replace(',', '.').replace(/[^0-9.\-\.]/g, ''))
      if (!isNaN(numGuess)) return lineAmount * (numGuess / 100)
    }
    if (tRef && typeof tRef === 'object') taxObj = tRef
    if (taxObj) {
      if (taxObj.type && String(taxObj.type).toLowerCase() !== 'percent') {
        const amtPerUnit = Number(String(taxObj.amount ?? taxObj.data?.taxamount ?? taxObj.value ?? 0).replace(',', '.')) || 0
        return amtPerUnit * unit
      }
      if (taxObj.type === 'percent' && taxObj.value != null) return lineAmount * (Number(taxObj.value) / 100)
      if (taxObj.type === 'fixed' && taxObj.value != null) return (Number(String(taxObj.value).replace(',', '.')) || 0) * unit
      if (taxObj.data && taxObj.data.taxrate != null) return lineAmount * (Number(taxObj.data.taxrate) / 100)
      if (taxObj.data && taxObj.data.taxamount != null) return (Number(String(taxObj.data.taxamount).replace(',', '.')) || 0) * unit
      if (taxObj.amount != null) return (Number(String(taxObj.amount).replace(',', '.')) || 0) * unit
      if (taxObj.fixed === true) return (Number(String(taxObj.value || taxObj.amount || 0).replace(',', '.')) || 0) * unit
      if (typeof taxObj.value === 'string') {
        const v = taxObj.value.trim()
        if (v.indexOf('R$') !== -1) { const num = Number(v.replace('R$', '').replace('.', '').replace(',', '.')) || 0; return num * unit }
        if (v.indexOf('%') !== -1) { const num = Number(v.replace('%', '').replace(',', '.')) || 0; return lineAmount * (num / 100) }
      }
      if (taxObj.value != null && !isNaN(Number(taxObj.value))) {
        const raw = Number(String(taxObj.value).replace(',', '.')) || 0
        const titleSuggestsCurrency = false
        const looksLikeFixed = titleSuggestsCurrency || (taxObj.amount != null) || (taxObj.data && taxObj.data.taxamount != null) || (taxObj.fixed === true)
        if (looksLikeFixed) return raw * unit
        return lineAmount * (raw / 100)
      }
    }
    if (!isNaN(Number(tRef))) return lineAmount * (Number(tRef) / 100)
    return 0
  } catch (e) { return 0 }
}

function formatCurrency(v: any) {
  try {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(v || 0))
  } catch (e) {
    return String(v)
  }
}

async function submit(registerPayment: boolean = false) {
  // Validar total_cycles antes de submeter
  if (!form.infinite_recurrence && form.total_cycles != null && form.total_cycles < 2) {
    form.total_cycles = 2
  }

  if (!form.company_id && !form.lead_id) { toast.error('Informe a empresa emissora ou selecione um lead'); return }
  if (!form.due_date) { toast.error('Data de vencimento é obrigatória'); return }
  if (form.type === 'Assinatura' && form.recurrence_period === 'none') { toast.error('Orçamentos do tipo "Assinatura" devem ter recorrência definida'); return }
  
  if (displayTotals.value.total <= 0) { toast.error('Valor total do orçamento deve ser maior que zero'); return }
  
  // 🔒 PROTEÇÃO 1: Bloquear múltiplos cliques
  if (processing.value === true) {
    console.warn('[Estimate] Requisição já em andamento - múltiplo clique ignorado')
    return
  }

  // 🔒 PROTEÇÃO 2: Desabilitar botão IMEDIATAMENTE
  processing.value = true

  // 🔐 PROTEÇÃO 3: Gerar idempotency_key UMA VEZ se não existir
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
    console.log('[Estimate] Idempotency key gerada:', idempotency_key.value)
  }
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    if (form.due_date && form.invoice_date && form.due_date < form.invoice_date) { toast.error('Data de vencimento não pode ser anterior à data do orçamento'); processing.value = false; return }

    // Ensure dates are in YYYY-MM-DD format without any timezone conversion
    // The input type="date" returns YYYY-MM-DD format which is what we need
    const invoice_date = form.invoice_date ? String(form.invoice_date).split('T')[0] : undefined
    const due_date = form.due_date ? String(form.due_date).split('T')[0] : undefined

    // Build payload mapped to EstimateController expected fields
    // Keep dates as-is from input (they are already in YYYY-MM-DD format)
    function brToNumber(v: any): number {
      if (v == null) return 0
      let s = String(v)
      if (s.indexOf('.') !== -1 && s.indexOf(',') !== -1) s = s.replace(/\./g, '').replace(',', '.')
      else if (s.indexOf(',') !== -1) s = s.replace(',', '.')
      const n = Number(s)
      return isNaN(n) ? 0 : n
    }

    const payload: any = {
      company_id: form.company_id,
      lead_id: form.lead_id || null,
      type: form.type,
      date: invoice_date || undefined,
      duedate: due_date || undefined,
      // Backend expects English canonical status values; store/send 'pending'
      status: 'pending',
      is_recurring: form.is_recurring ? 1 : 0,
      recurrence_period: form.recurrence_period,
      infinite_recurrence: form.infinite_recurrence ? 1 : 0,
      total_cycles: form.infinite_recurrence ? null : form.total_cycles,
      // discount fields
      discount_type: form.discount_type,
      discount_value: form.discount_type === 'percent' || form.discount_type === 'fixed' ? Number(form.discount_value || 0) : null,
      coupon_id: form.discount_type === 'coupon' ? form.coupon_id : null,
      agent_id: form.agent_id || null,
      admin_note: form.admin_note || null,
      client_note: form.client_note || null,
      // totals (EstimateController expects subtotal/total_tax/discount/total)
      subtotal: displayTotals.value.subtotal,
      total_tax: displayTotals.value.totalTax,
      discount: displayTotals.value.discountAmount,
      total: displayTotals.value.total,
      register_payment: registerPayment ? 1 : 0,
      idempotency_key: idempotency_key.value,
      items: items.value.map((it: any) => ({
        item_id: it.item_id ?? null,
        name: it.name || '',
        description: it.description || '',
        unit: Number(it.unit) || 1,
        // convert BR format '1.234,56' or '1234,56' to numeric value
        value: brToNumber(it.value),
        tax: it.tax ?? null,
        tax2: it.tax2 ?? null,
        tax_id: Array.isArray(it.tax_id) ? it.tax_id : (it.tax_id ? [it.tax_id] : [])
      })),
    }

    // Se é LEAD e tentou "Criar e Gerar Fatura", vai apenas criar e redirecionar para lista
    // (não pode gerar fatura sem completar cadastro)
    const isLeadTryingToGenerateInvoice = registerPayment && form.lead_id && !form.company_id

    console.log('=== ESTIMATE PAYLOAD ===', payload)
    console.log('Items being sent:', payload.items)

    if (isEdit.value && initialEstimate && initialEstimate.id) {
      // Update existing estimate
      // Preserve existing status if present
      payload.status = initialEstimate.status ?? payload.status
      const res = await fetch(`/admin/estimates/${initialEstimate.id}`, { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(payload) })
      if (res.redirected) { window.location.href = res.url; return }
      if (res.ok) {
        toast.success('Orçamento atualizado')
        const data = await res.json().catch(() => null)
        if (registerPayment && data && data.id && !isLeadTryingToGenerateInvoice) {
          const invoiceRes = await fetch(`/admin/estimates/${data.id}/generate-invoice`, { method: 'POST', headers: { 'X-CSRF-TOKEN': token } })
          if (invoiceRes.redirected) { window.location.href = invoiceRes.url; return }
          if (invoiceRes.ok) {
            toast.success('Fatura gerada com sucesso')
            return
          }
        }
        // Se é lead tentando gerar fatura, mostra mensagem
        if (isLeadTryingToGenerateInvoice) {
          toast.error('Leads precisam completar o cadastro antes de gerar fatura. Use a página pública para completar os dados.')
        }
        router.visit('/admin/estimates')
        return
      } else {
        toast.error('Erro ao atualizar orçamento')
        console.log('[Estimate] Erro na atualização - gerando nova chave para retry')
        idempotency_key.value = generateUUID()
        console.log('[Estimate] Nova idempotency key:', idempotency_key.value)
        processing.value = false
      }
    } else {
      const res = await fetch('/admin/estimates', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(payload) })
      if (res.redirected) { window.location.href = res.url; return }
      if (res.ok) {
        toast.success('Orçamento criado')
        const data = await res.json().catch(() => null)
        if (registerPayment && data && data.id && !isLeadTryingToGenerateInvoice) {
          const invoiceRes = await fetch(`/admin/estimates/${data.id}/generate-invoice`, { method: 'POST', headers: { 'X-CSRF-TOKEN': token } })
          if (invoiceRes.redirected) { window.location.href = invoiceRes.url; return }
          if (invoiceRes.ok) {
            toast.success('Fatura gerada com sucesso')
            return
          }
        }
        // Se é lead tentando gerar fatura, mostra mensagem
        if (isLeadTryingToGenerateInvoice) {
          toast.error('Leads precisam completar o cadastro antes de gerar fatura. Use a página pública para completar os dados.')
        }
        router.visit('/admin/estimates')
        return
      } else {
        toast.error('Erro ao criar orçamento')
        console.log('[Estimate] Erro na requisição - gerando nova chave para retry')
        idempotency_key.value = generateUUID()
        console.log('[Estimate] Nova idempotency key:', idempotency_key.value)
        processing.value = false
      }
    }
  } catch (e) {
    toast.error('Erro ao criar orçamento')
    console.error('[Estimate] Erro:', e)
    console.log('[Estimate] Erro na execução - gerando nova chave para retry')
    idempotency_key.value = generateUUID()
    console.log('[Estimate] Nova idempotency key:', idempotency_key.value)
    processing.value = false
  }
}
</script>
