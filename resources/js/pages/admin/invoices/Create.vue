<template>
  <AppLayout>
    <Head title="Criar Fatura" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Nova Fatura</h1>
        <div ref="createRoot" class="relative inline-flex">
          <button @click="submit()" :disabled="processing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-l-md">Criar</button>
          <button @click.prevent="createDropdownOpen = !createDropdownOpen" :aria-expanded="createDropdownOpen" class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-r-md border-l border-blue-700">
            <span class="inline-block transform" :class="{'rotate-180': createDropdownOpen}">▾</span>
          </button>

          <div v-if="createDropdownOpen" class="absolute right-0 top-full mt-2 w-56 bg-white rounded shadow z-50 overflow-hidden">
            <ul class="text-sm text-neutral-800">
              <li>
                <button @click.prevent="submit(true)" class="w-full text-left px-4 py-2 hover:bg-neutral-100">Criar e registra pagamento</button>
              </li>
              <!-- add more options here later if needed -->
            </ul>
          </div>
        </div>
      </div>
      

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
              <div class="bg-neutral-800 p-4 rounded-lg">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label class="block text-sm text-neutral-300">Empresa emissora</label>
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
                  </div>

                  <div>
                    <label class="block text-sm text-neutral-300">Tipo</label>
                    <select v-model="form.type" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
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
                <label class="block text-sm text-neutral-300">Data da Fatura</label>
                <input v-model="form.invoice_date" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Data de Vencimento <span class="text-red-400">*</span></label>
                <input v-model="form.due_date" :min="minDue" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" required />
              </div>

              <div v-if="form.type !== '50/50'">
                <label class="block text-sm text-neutral-300">Fatura recorrente?</label>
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

              <!-- Serviço (apenas para 50/50) -->
              <div v-if="form.type === '50/50'">
                <label class="block text-sm text-neutral-300">Serviço <span class="text-red-400">*</span></label>
                <div v-if="!form.company_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-400 border border-neutral-700 flex items-center">
                  <span class="text-sm">Selecione uma empresa emissora primeiro</span>
                </div>
                <select 
                  v-else
                  v-model="form.service_id" 
                  :disabled="loadingServices"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed">
                  <option value="">Selecione um serviço</option>
                  <option v-for="s in availableServices" :key="s.id" :value="s.id">
                    {{ formatServiceOption(s) }}
                  </option>
                </select>
                <p v-if="loadingServices" class="text-xs text-blue-400 mt-1">Carregando serviços...</p>
                <p v-else-if="!availableServices.length && form.company_id" class="text-xs text-orange-400 mt-1">Nenhum serviço encontrado para esta empresa</p>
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
            <label class="block text-sm text-neutral-300">Desconto</label>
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
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-11 gap-2 items-end">
                <input v-model="editorItem.name" placeholder="Descrição" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                <input v-model="editorItem.description" placeholder="Descrição longa" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
                  <input v-model.number="editorItem.unit" type="number" min="1" step="1" inputmode="numeric"
                    @input="editorItem.unit = Math.max(1, Math.round(editorItem.unit || 1))"
                    @change="editorItem.unit = Math.max(1, Math.round(editorItem.unit || 1))"
                    @keydown.up="$event.preventDefault(); editorItem.unit = Math.max(1, (editorItem.unit || 1) + 1)"
                    @keydown.down="$event.preventDefault(); editorItem.unit = Math.max(1, (editorItem.unit || 1) - 1)"
                    class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10" placeholder="Qtd" />
                </div>
                <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
                  <input v-model="editorItem.value" placeholder="0,00" class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10" />
                </div>
                <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-2">
                  <MultiTaxSelect v-model="editorItem.tax_id" :options="taxaList" placeholder="Sem Taxa" />
                </div>
                  <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-1 flex items-center justify-center">
                    <button @click.prevent="confirmAddEditorItem" class="w-full sm:w-10 h-10 flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white rounded">✓</button>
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
          </div>
        </div>
      </div>
      <!-- Notes: Admin and Client (full width, stacked) - placed below items panel -->
      <div class="mt-4">
        <div class="bg-neutral-800 p-4 rounded-lg w-full space-y-4">
          <div>
            <label class="block text-sm text-neutral-300 mb-2">Nota da Admin</label>
            <textarea v-model="form.admin_note" rows="4" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" placeholder="Observações internas (visível apenas para admins)"></textarea>
          </div>

          <div>
            <label class="block text-sm text-neutral-300 mb-2">Nota do Cliente</label>
            <textarea v-model="form.client_note" rows="4" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" placeholder="Mensagem para o cliente (aparece na fatura)"></textarea>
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
// InvoiceTotals replaced by inline totals block to show discount effects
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
  // notas de texto livre
  admin_note: '' as string | null,
  client_note: '' as string | null,
  service_id: null as number | null,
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
    // UNLESS it's Parcelamento type (which should stay false)
    if (form.type !== 'Parcelamento') {
      form.infinite_recurrence = true
    }
  }
})

// Watch form.type to auto-set recurrence when Assinatura/Parcelamento is selected
watch(() => form.type, (newType) => {
  if (newType === 'Assinatura') {
    // Automatically set recurrence to monthly for subscriptions
    form.recurrence_period = 'mensal'
    form.is_recurring = true
    form.infinite_recurrence = true
  } else if (newType === 'Parcelamento') {
    // Automatically set recurrence to monthly with 2 cycles for installments
    form.recurrence_period = 'mensal'
    form.is_recurring = true
    form.infinite_recurrence = false
    form.total_cycles = 2
  } else if (newType === '50/50' || newType === 'Avulso') {
    // Reset recurrence for non-subscription types
    form.recurrence_period = 'none'
    form.is_recurring = false
    form.infinite_recurrence = false
    form.total_cycles = 1
  }
})

// Editor state (definido aqui antes dos watchers que o usam)
const editorItem = reactive({
  item_id: null as number | null,
  name: '',
  description: '',
  unit: 1,
  value: '0,00',
  // array de IDs das taxas
  tax_id: [] as string[],
})

// Force total_cycles to always be an integer
watch(() => form.total_cycles, (val) => {
  if (val != null && !Number.isInteger(val)) {
    form.total_cycles = Math.round(val)
  }
}, { immediate: true })

// Force editorItem.unit to always be an integer
watch(() => editorItem.unit, (val) => {
  if (val != null && !Number.isInteger(val)) {
    editorItem.unit = Math.round(val)
  }
}, { immediate: true })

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
// debug state for agents fetch
const agentsFetchStatus = ref<'idle' | 'ok' | 'error' | 'not-found'>('idle')
const agentsFetchInfo = ref<string>('')
const showAgentsDebug = ref(false)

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
    editorItem.unit = 1
    editorItem.value = '0,00'
    // migrated to editorItem.taxes (array)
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
  // push a shallow copy so editing editorItem afterwards doesn't modify the pushed item
  // maintain compatibility with existing single-tax/two-tax fields by mapping first two selected taxes
  const newItem: any = { ...editorItem }
  newItem.tax = editorItem.tax_id && editorItem.tax_id.length ? editorItem.tax_id[0] : null
  newItem.tax2 = editorItem.tax_id && editorItem.tax_id.length > 1 ? editorItem.tax_id[1] : null
  // also keep tax_id array for new backend processing
  newItem.tax_id = Array.isArray(editorItem.tax_id) ? [...editorItem.tax_id] : []
  items.value.push(newItem)
  // reset master select back to default placeholder
  selectedMasterItem.value = ''
  // reset editor fields to defaults so the add form returns to initial state
  editorItem.item_id = null
  editorItem.name = ''
  editorItem.description = ''
  editorItem.unit = 1
  editorItem.value = '0,00'
  editorItem.tax_id = []
}

function addSelectedMasterItem() {
  if (!selectedMasterItem.value) return
  const it = itemsList.value.find((x: any) => String(x.id) === String(selectedMasterItem.value))
  if (!it) return
  items.value.push({
    item_id: it.id,
    name: it.name || '',
    description: it.description || '',
    unit: 1,
    value: it.value != null ? String(it.value).replace('.', ',') : (it.unit != null ? String(it.unit).replace('.', ',') : '0,00'),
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
const createRoot = ref<HTMLElement | null>(null)
const createDropdownOpen = ref(false)

// coupon select quick-search state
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

onMounted(async () => {
  // load master items and taxa for the items UI
  loadItemsList()
  loadTaxaList()
  loadCouponsList()
  loadAgentsList()
  
  const params = new URLSearchParams(window.location.search)
  const companyIdFromUrl = params.get('company_id')
  
  // always attempt to load full list so user can pick any company
  await loadAllCompanies()
  
  // Se houver company_id, seleciona a empresa
  if (companyIdFromUrl) {
    const companyId = Number(companyIdFromUrl)
    const company = companySuggestions.value.find((c: any) => c.id === companyId)
    if (company) {
      selectCompany(company)
    } else {
      console.warn(`Empresa com ID ${companyId} não encontrada na lista`)
    }
  }
})

// reload agents when company changes so company-scoped users populate
watch(() => form.company_id, (val) => {
  // small delay to allow company selection UX to settle
  setTimeout(() => loadAgentsList(), 50)
})

onUnmounted(() => {
  // nothing to cleanup here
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

// only show coupons that are active and valid (client-side heuristic)
const filteredCoupons = computed(() => {
  const now = new Date()
  return (couponsList.value || []).filter((c: any) => {
    if (!c) return false
    // prefer explicit active/enabled flags
    if (c.active === false || c.enabled === false) return false
    if (c.status && String(c.status).toLowerCase() === 'inactive') return false
    // start/expiry handling
    const startKeys = ['starts_at', 'start_at', 'valid_from']
    const endKeys = ['expires_at', 'expires', 'valid_until', 'ends_at']
    for (const k of startKeys) {
      if (c[k]) {
        const d = new Date(String(c[k]))
        if (!isNaN(d.getTime()) && d > now) return false
      }
    }
    for (const k of endKeys) {
      if (c[k]) {
        const d = new Date(String(c[k]))
        if (!isNaN(d.getTime()) && d < now) return false
      }
    }
    // usage limits
    if (c.max_uses != null && c.uses != null) {
      if (Number(c.uses) >= Number(c.max_uses)) return false
    }
    return true
  })
})

// keep discount value / coupon selection in sync when type changes
watch(() => form.discount_type, (val) => {
  if (val === 'coupon') {
    // clear numeric value
    form.discount_value = null
  } else {
    // clear coupon selection when not coupon
    form.coupon_id = null
  }
})

// Services management for 50/50 invoices
const availableServices = ref<any[]>([])
const loadingServices = ref(false)
const serviceSearchTimer = ref<ReturnType<typeof setTimeout> | null>(null)

async function loadServicesByCompany(companyId: number | null) {
  if (!companyId) {
    availableServices.value = []
    return
  }
  
  loadingServices.value = true
  try {
    const response = await fetch(`/admin/services/json?company_id=${companyId}&status=waiting_payment&exclude_with_invoices=1`)
    if (response.ok) {
      const data = await response.json()
      availableServices.value = Array.isArray(data) ? data : (data.data || [])
    }
  } catch (error) {
    console.error('Erro ao carregar serviços:', error)
    availableServices.value = []
  } finally {
    loadingServices.value = false
  }
}

function getServiceStatusLabel(status: string): string {
  const labels: any = {
    'waiting_payment': 'Aguardando Pagamento',
    'paid': 'Pago',
    'completed': 'Concluído',
    'cancelled': 'Cancelado'
  }
  return labels[status] || status
}

function getServiceTypeLabel(type: string): string {
  const labels: any = {
    'logo': 'Logotipo',
    'development': 'Desenvolvimento',
    'vectorization': 'Vetorização'
  }
  return labels[type] || type
}

function getPriorityLabel(priority: string): string {
  const labels: any = {
    'low': 'Baixa',
    'medium': 'Média',
    'high': 'Alta',
    'urgent': 'Urgente',
    'normal': 'Normal'
  }
  return labels[priority?.toLowerCase()] || priority || 'Normal'
}

function formatServiceOption(service: any): string {
  // Formato: #ID tipo - trabalho (prioridade)
  // Exemplo: #7 logotipo - Vetorização (Baixa)
  const serviceType = getServiceTypeLabel(service.type)
  const workType = service.work_type ? getServiceTypeLabel(service.work_type) : ''
  const priority = getPriorityLabel(service.priority)
  
  if (workType) {
    return `#${service.id} ${serviceType} - ${workType} (${priority})`
  }
  return `#${service.id} ${serviceType} (${priority})`
}

// Watch company_id to load services when it changes
watch(() => form.company_id, (newCompanyId) => {
  if (serviceSearchTimer.value) {
    clearTimeout(serviceSearchTimer.value)
  }
  
  if (newCompanyId) {
    serviceSearchTimer.value = setTimeout(() => {
      loadServicesByCompany(newCompanyId)
    }, 300)
  } else {
    availableServices.value = []
  }
})

async function loadAgentsList() {
  // make status explicit and capture errors for debugging in the browser
  agentsFetchStatus.value = 'idle'
  agentsFetchInfo.value = ''
  const tried: Array<{ url: string; status: number | null; ok: boolean }> = []
  try {
    let res: Response | null = null

    // Agents are global and should not be tied to a selected company.
    // Do not attempt to fetch company-scoped users here; prefer the collaborators JSON endpoint below.

    // Try the explicit JSON collaborators endpoint
    if (!res) {
      try {
        const r = await fetch('/admin/collaborators/json?perPage=1000', { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        tried.push({ url: '/admin/collaborators/json?perPage=1000', status: r.status || null, ok: !!r.ok })
        if (r.ok) res = r
      } catch (err) {
        tried.push({ url: '/admin/collaborators/json?perPage=1000', status: null, ok: false })
      }
    }

    // 3) Additional fallbacks: try the users list (Inertia) which may contain 'users' props, or company search routes
  const fallbacks = ['/admin/collaborators/json', '/admin/users?perPage=1000', '/admin/users', '/admin/collaborators']
    if (!res) {
      for (const f of fallbacks) {
        try {
          const r = await fetch(f, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
          tried.push({ url: f, status: r.status || null, ok: !!r.ok })
          if (r.ok) {
            res = r
            break
          }
        } catch (err) {
          tried.push({ url: f, status: null, ok: false })
        }
      }
    }

    if (!res) {
      agentsFetchStatus.value = 'not-found'
      agentsFetchInfo.value = `Nenhuma resposta válida. Tentativas: ${JSON.stringify(tried)}`
      agentsList.value = []
      return
    }

    // parse response body safely; if JSON parsing fails, capture text preview for debugging
    let payload: any = null
    try {
      payload = await res.json()
    } catch (jsonErr) {
      let preview = ''
      try {
        preview = await res.clone().text()
      } catch (e) {
        preview = ''
      }
      agentsFetchStatus.value = 'not-found'
      agentsFetchInfo.value = `Resposta inválida (status ${res.status}). Preview: ${preview ? preview.slice(0,1000) : '(sem preview)'} - tentativas: ${JSON.stringify(tried)}`
      agentsList.value = []
      return
    }

    // extract candidate array from many possible shapes
    let list: any = null
    if (Array.isArray(payload)) list = payload
    else if (payload.data && Array.isArray(payload.data)) list = payload.data
    else if (payload.usersData && Array.isArray(payload.usersData)) list = payload.usersData
    else if (payload.props && Array.isArray(payload.props.usersData)) list = payload.props.usersData
    else if (payload.props && Array.isArray(payload.props.users)) list = payload.props.users
    else if (payload.page && payload.page.props && Array.isArray(payload.page.props.usersData)) list = payload.page.props.usersData
    else if (payload.page && payload.page.props && Array.isArray(payload.page.props.users)) list = payload.page.props.users
    // nested wrapper (e.g. { usersData: { data: [...] } })
    else if (payload.usersData && payload.usersData.data && Array.isArray(payload.usersData.data)) list = payload.usersData.data
    else {
      // last resort: find the first array anywhere in the payload
      for (const k in payload) {
        if (Array.isArray(payload[k])) {
          list = payload[k]
          break
        }
      }
    }

    if (!list || !Array.isArray(list)) {
      agentsFetchStatus.value = 'not-found'
      agentsFetchInfo.value = `Formato inesperado: ${JSON.stringify(Object.keys(payload)).slice(0, 500)} - tentativas: ${JSON.stringify(tried)}`
      agentsList.value = []
      return
    }

    // normalize entries and extract useful fields. some endpoints return company_user rows with nested user
    const normalized = (list || []).map((u: any) => {
      const nestedUser = u.user || (u.userData || null)
      const first = u.first_name || u.firstName || (nestedUser && nestedUser.first_name) || (nestedUser && nestedUser.name) || ''
      const last = u.last_name || u.lastName || (nestedUser && nestedUser.last_name) || ''
      const role = u.role ?? (nestedUser && nestedUser.role) ?? u.role_name ?? null
      const id = u.id ?? (nestedUser && nestedUser.id) ?? u.user_id ?? u.uid ?? null
      const email = u.email ?? (nestedUser && nestedUser.email) ?? ''
      return { id, first_name: first, last_name: last, email, role, raw: u }
    }).filter((x: any) => x && x.id)

    // prefer explicit collaborator/admin roles (admin/colab) from nested user.role; fallback to returning all normalized entries
    const filtered = normalized.filter((u: any) => {
      try {
        const r = (u.role || '').toString().toLowerCase()
        const collaboratorRoles = ['designer', 'traffic_manager', 'developer', 'developer_wp', 'manager', 'financial', 'accounting', 'lawyer', 'seller', 'admin']
        if (collaboratorRoles.some(role => r.indexOf(role) !== -1)) return true
        // numeric role mapping (rare): treat 1/2 as allowed
        if (!isNaN(Number(u.role))) {
          const n = Number(u.role)
          if (n === 1 || n === 2) return true
        }
        // some endpoints flag is_colab/is_admin
        if (u.raw && (u.raw.is_colab === true || u.raw.is_admin === true)) return true
      } catch (e) { }
      return false
    })

    // Only include users with explicit admin/colab roles. If none found, return an empty list
    agentsList.value = filtered.map((u: any) => ({ id: u.id, name: ((u.first_name || '') + ' ' + (u.last_name || '')).trim() || u.email || String(u.id) }))

    if (!agentsList.value.length) {
      agentsFetchStatus.value = 'not-found'
      agentsFetchInfo.value = `Nenhum usuário com role 'designer' ou 'admin' encontrado (tentativas: ${JSON.stringify(tried)})`
    } else {
      agentsFetchStatus.value = 'ok'
      agentsFetchInfo.value = `Encontrados ${agentsList.value.length} usuários (fonte: ${res.url || 'unknown'})`
    }
  } catch (err: any) {
    agentsFetchStatus.value = 'error'
    agentsFetchInfo.value = `Erro ao carregar: ${String(err && err.message ? err.message : err)}. Tentativas: ${JSON.stringify(tried)}`
    agentsList.value = []
  }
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
  // company dropdown
  if (companyRoot.value) {
    if (target && !companyRoot.value.contains(target)) {
      companyDropdownOpen.value = false
    }
  }
  // coupon dropdown
  if (couponRoot.value) {
    if (target && !couponRoot.value.contains(target)) {
      couponDropdownOpen.value = false
    }
  }
  // create dropdown
  if (createRoot.value) {
    if (target && !createRoot.value.contains(target)) {
      createDropdownOpen.value = false
    }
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
        unit: 1,
        value: it.value != null ? String(it.value).replace('.', ',') : (it.unit != null ? String(it.unit).replace('.', ',') : '0,00'),
        tax: null,
        tax2: null,
      })
      // keep selection if user wants to add more; do not auto-clear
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
    // compute tax amounts: prefer explicit tax_id array, otherwise fallback to tax/tax2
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
  // base values
  const baseSubtotal = totals.value.subtotal
  const baseTax = totals.value.totalTax

  // determine discount amount (base monetary value)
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
        const pct = Number(c.value) || 0
        discountBase = baseSubtotal * (pct / 100)
      } else {
        discountBase = Number(c.value) || 0
      }
    }
  }

  // clamp
  if (discountBase < 0) discountBase = 0

  // apply discount after taxes: taxes are computed on full line amounts and discount only reduces invoice total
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
    // debug: if window.__invoice_debug_enabled is true, print details to console for diagnosis
    try {
      // @ts-ignore
      if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computeTaxAmount start', { tRef, lineAmount, unit })
    } catch (e) { /* ignore */ }
    // Support: tRef can be an object (tax definition) or an id/value (string/number)
    let taxObj: any = null
    // If tRef is not an object (id/value), try to resolve it in taxaList first.
    if (tRef != null && typeof tRef !== 'object') {
      taxObj = taxaList.value.find((x: any) => String(x.value) === String(tRef) || String(x.id) === String(tRef)) || null
    }

    // if we didn't resolve a tax object yet, and tRef is a string literal, try to parse common formats
    if (!taxObj && typeof tRef === 'string') {
      const s = tRef.trim()
      // R$ fixed amount
      if (s.indexOf('R$') !== -1) {
        const num = Number(s.replace('R$', '').replace('.', '').replace(',', '.').replace(/[^0-9.\-]/g, '')) || 0
        return num * unit
      }
      // percent like '2,5%'
      if (s.indexOf('%') !== -1) {
        const num = Number(s.replace('%', '').replace(',', '.').replace(/[^0-9.\-]/g, '')) || 0
        return lineAmount * (num / 100)
      }
      // legacy pipe format 'slug|0.49' -> treat as percent
      if (s.indexOf('|') !== -1) {
        const part = s.split('|').pop() || ''
        const num = Number(part.replace(',', '.').replace(/[^0-9.\-]/g, ''))
        if (!isNaN(num)) return lineAmount * (num / 100)
      }
      // numeric string fallback: treat as percent only if no matching taxObj was found
      const numGuess = Number(s.replace(',', '.').replace(/[^0-9.\-\.]/g, ''))
      if (!isNaN(numGuess)) return lineAmount * (numGuess / 100)
    }

    // if tRef provided as object, use it
    if (tRef && typeof tRef === 'object') {
      taxObj = tRef
    }

    if (taxObj) {
      // If backend provided a type that is explicitly not 'percent', treat as fixed amount per unit.
      // This covers cases where type may be 'fixed' (or localized variants) but other fields are missing.
      if (taxObj.type && String(taxObj.type).toLowerCase() !== 'percent') {
        // prefer explicit amount fields, then value
        const amtPerUnit = Number(String(taxObj.amount ?? taxObj.data?.taxamount ?? taxObj.value ?? 0).replace(',', '.')) || 0
        const amt = amtPerUnit * unit
        try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] treated as fixed by non-percent type', { taxObj, amtPerUnit, unit, amt }) } catch(e){}
        return amt
      }
      // helper: detect if the tax object's title/label suggests a currency/fixed amount
      const titleSuggestsCurrency = (() => {
        try {
          const keys = ['title', 'name', 'label', 'displayName', 'text']
          for (const k of keys) {
            if (taxObj[k] && typeof taxObj[k] === 'string' && taxObj[k].indexOf('R$') !== -1) return true
          }
          // also scan any simple string props for 'R$'
          for (const k in taxObj) {
            if (!Object.prototype.hasOwnProperty.call(taxObj, k)) continue
            const v = taxObj[k]
            if (typeof v === 'string' && v.indexOf('R$') !== -1) return true
          }
        } catch (e) { /* ignore */ }
        return false
      })()

      // If taxObj itself has explicit type/value, honor it
      if (taxObj.type === 'percent' && taxObj.value != null) {
        const pct = Number(taxObj.value) || 0
        const amt = lineAmount * (pct / 100)
        try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computed percent tax', { taxObj, pct, amt }) } catch(e){}
        return amt
      }
      if (taxObj.type === 'fixed' && taxObj.value != null) {
        const amtPerUnit = Number(String(taxObj.value).replace(',', '.')) || 0
        const amt = amtPerUnit * unit
        try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computed fixed tax', { taxObj, amtPerUnit, unit, amt }) } catch(e){}
        return amt
      }

      // legacy fields fallback
      if (taxObj.data && taxObj.data.taxrate != null) {
        const pct = Number(taxObj.data.taxrate) || 0
        const amt = lineAmount * (pct / 100)
        try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computed legacy data.taxrate', { taxObj, pct, amt }) } catch(e){}
        return amt
      }
      if (taxObj.data && taxObj.data.taxamount != null) {
        const amtPerUnit = Number(String(taxObj.data.taxamount).replace(',', '.')) || 0
        const amt = amtPerUnit * unit
        try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computed legacy data.taxamount', { taxObj, amtPerUnit, unit, amt }) } catch(e){}
        return amt
      }
      if (taxObj.amount != null) {
        const amtPerUnit = Number(String(taxObj.amount).replace(',', '.')) || 0
        const amt = amtPerUnit * unit
        try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computed amount field', { taxObj, amtPerUnit, unit, amt }) } catch(e){}
        return amt
      }
      if (taxObj.fixed === true) {
        const amtPerUnit = Number(String(taxObj.value || taxObj.amount || 0).replace(',', '.')) || 0
        const amt = amtPerUnit * unit
        try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computed fixed flag', { taxObj, amtPerUnit, unit, amt }) } catch(e){}
        return amt
      }

      // support value strings with R$ or % on the tax object
      if (typeof taxObj.value === 'string') {
        const v = taxObj.value.trim()
        if (v.indexOf('R$') !== -1) {
          const num = Number(v.replace('R$', '').replace('.', '').replace(',', '.')) || 0
          const amt = num * unit
          try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computed string R$', { taxObj, num, unit, amt }) } catch(e){}
          return amt
        }
        if (v.indexOf('%') !== -1) {
          const num = Number(v.replace('%', '').replace(',', '.')) || 0
          const amt = lineAmount * (num / 100)
          try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computed string %', { taxObj, num, amt }) } catch(e){}
          return amt
        }
      }
      // numeric value fallback: decide percent vs fixed using heuristics
      if (taxObj.value != null && !isNaN(Number(taxObj.value))) {
        const raw = Number(String(taxObj.value).replace(',', '.')) || 0
        // if title/label suggests currency, or legacy-looking amount fields exist, treat as fixed amount per unit
        const looksLikeFixed = titleSuggestsCurrency || (taxObj.amount != null) || (taxObj.data && taxObj.data.taxamount != null) || (taxObj.fixed === true)
        if (looksLikeFixed) {
          const amt = raw * unit
          try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] numeric fallback treated as fixed', { taxObj, raw, unit, amt }) } catch(e){}
          return amt
        }
        // otherwise treat as percent
        const pct = raw || 0
        const amt = lineAmount * (pct / 100)
        try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] numeric fallback treated as percent', { taxObj, raw, pct, amt }) } catch(e){}
        return amt
      }
    }

    // if tax definition not found, try parsing tRef as number and treat as percent (backwards compatible)
    if (!isNaN(Number(tRef))) {
      const pct = Number(tRef) || 0
      const amt = lineAmount * (pct / 100)
      try { if ((window as any).__invoice_debug_enabled) console.debug('[invoice-tax] computed numeric tRef percent', { tRef, pct, amt }) } catch(e){}
      return amt
    }

    return 0
  } catch (e) { return 0 }
}

async function submit(registerPayment: boolean = false) {
  // 🔒 PROTEÇÃO 1: Bloquear múltiplos cliques - se já está processando, sair imediatamente
  if (processing.value === true) {
    console.warn('[Invoice] Requisição já em andamento - múltiplo clique ignorado')
    return
  }

  // Ensure minimum 2 cycles for non-infinite recurrence
  if (!form.infinite_recurrence && form.total_cycles != null && form.total_cycles < 2) {
    form.total_cycles = 2
  }

  if (!form.company_id) {
    toast.error('Informe a empresa emissora')
    return
  }
  if (!form.due_date) {
    toast.error('Data de vencimento é obrigatória')
    return
  }
  if (form.type === 'Assinatura' && form.recurrence_period === 'none') {
    toast.error('Faturas do tipo "Assinatura" devem ter recorrência definida')
    return
  }

  if (displayTotals.value.total <= 0) {
    toast.error('Valor total da fatura deve ser maior que zero')
    return
  }

  // 🔒 PROTEÇÃO 2: Desabilitar botão IMEDIATAMENTE (antes da requisição)
  processing.value = true

  // 🔐 PROTEÇÃO 3: Gerar idempotency_key UMA VEZ se não existir
  // Se falhar, mantém a mesma chave para retry
  // Se suceder, descarta (vai redirecionar de qualquer forma)
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
    console.log('[Invoice] Idempotency key gerada:', idempotency_key.value)
  }

  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    // validate dates: due_date must be >= invoice_date
    if (form.due_date && form.invoice_date && form.due_date < form.invoice_date) {
      toast.error('Data de vencimento não pode ser anterior à data da fatura')
      // ⚠️ SÓ resetar em caso de erro de validação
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
        // discount fields
        discount_type: form.discount_type,
        discount_value: form.discount_type === 'percent' || form.discount_type === 'fixed' ? Number(form.discount_value || 0) : null,
        coupon_id: form.discount_type === 'coupon' ? form.coupon_id : null,
  // discount_apply option removed; always apply discount after taxes
        agent_id: form.agent_id || null,
        admin_note: form.admin_note || null,
        client_note: form.client_note || null,
        service_id: form.type === '50/50' ? form.service_id : null,
        register_payment: registerPayment ? 1 : 0,
        idempotency_key: idempotency_key.value,
        items: items.value.map(it => ({ ...it })),
      }

    const res = await fetch('/admin/invoices', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
      body: JSON.stringify(payload),
    })

    if (res.redirected) {
      // 🔒 PROTEÇÃO 3: Se redirecionado (sucesso), NÃO resetar processing
      // O botão permanece desabilitado até a página mudar
      window.location.href = res.url
      return
    }

    if (res.ok) {
      toast.success('Fatura criada')
      const data = await res.json().catch(() => null)
      
      // 🔒 PROTEÇÃO 4: Se bem-sucedido, NÃO resetar processing
      // Mantém botão desabilitado até redirecionamento
      // Se o usuário escolheu criar e registrar pagamento, redireciona direto para a tela de novo pagamento da fatura recém criada
      if (registerPayment && data && data.id) {
        router.visit(`/admin/payments/${data.id}/create`)
        return
      }
      
      // Caso contrário segue fluxo normal para listagem de faturas
      router.visit('/admin/invoices')
      return
    } else {
      // ❌ ERRO na requisição: gerar nova chave para novo retry
      toast.error('Erro ao criar fatura')
      console.log('[Invoice] Erro na requisição - gerando nova chave para retry')
      idempotency_key.value = generateUUID()
      console.log('[Invoice] Nova idempotency key:', idempotency_key.value)
      processing.value = false
    }
  } catch (e) {
    // ❌ ERRO na execução: gerar nova chave para novo retry
    toast.error('Erro ao criar fatura')
    console.error('[Invoice] Erro:', e)
    console.log('[Invoice] Erro na execução - gerando nova chave para retry')
    idempotency_key.value = generateUUID()
    console.log('[Invoice] Nova idempotency key:', idempotency_key.value)
    processing.value = false
  }
}
</script>
