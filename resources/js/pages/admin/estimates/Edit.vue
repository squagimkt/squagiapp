<template>
  <AppLayout>
    <Head :title="'Editar Orçamento'" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
          <h1 class="text-2xl font-bold text-neutral-100">Editar Orçamento</h1>
        <div ref="createRoot" class="relative inline-flex">
          <button @click="submit()" :disabled="processing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-l-md">Atualizar</button>
          <button @click.prevent="createDropdownOpen = !createDropdownOpen" :aria-expanded="createDropdownOpen" class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-r-md border-l border-blue-700">
            <span class="inline-block transform" :class="{'rotate-180': createDropdownOpen}">▾</span>
          </button>

          <div v-if="createDropdownOpen" class="absolute right-0 top-full mt-2 w-56 bg-white rounded shadow z-50 overflow-hidden">
            <ul class="text-sm text-neutral-800">
              <li>
                <button @click.prevent="viewEstimate()" class="w-full text-left px-4 py-2 hover:bg-neutral-100">Ver orçamento</button>
              </li>
              <li>
                <button @click.prevent="submit(true)" class="w-full text-left px-4 py-2 hover:bg-neutral-100">Atualizar e gera fatura</button>
              </li>
              <li>
                <button @click.prevent="resendWebhook()" :disabled="processing" class="w-full text-left px-4 py-2 hover:bg-neutral-100 disabled:opacity-50">Enviar orçamento</button>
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
                <label class="block text-sm text-neutral-300">Data do Orçamento</label>
                <input v-model="form.invoice_date" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Data de Vencimento <span class="text-red-400">*</span></label>
                <input v-model="form.due_date" :min="minDue" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" required />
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
            </div>

              <div class="mt-3 bg-neutral-900 p-3 rounded">
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-11 gap-2 items-center">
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
                    <button @click.prevent="confirmAddEditorItem" class="w-full md:w-10 h-10 flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white rounded">✓</button>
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
import { useToast } from 'vue-toastification'

const toast = useToast()
const processing = ref(false)

const page = usePage()
const estimate = (page.props as any).estimate || {}

// Form fields (reuse invoice-style fields for full parity)
const form = reactive({
  company_id: estimate.company_id || null,
  lead_id: estimate.lead_id || null,
  type: estimate.type || 'Avulso',
  invoice_date: estimate.date ? String(estimate.date).split('T')[0] : '',
  due_date: estimate.duedate ? String(estimate.duedate).split('T')[0] : '',
  is_recurring: !!estimate.is_recurring,
  recurrence_period: estimate.recurrence_period || 'none',
  infinite_recurrence: !!estimate.infinite_recurrence,
  total_cycles: estimate.total_cycles || 1,
  discount_type: estimate.discount_type || 'none',
  discount_value: estimate.discount_value || null,
  coupon_id: estimate.coupon_id || null,
  agent_id: estimate.collaborator_id || null,
  admin_note: estimate.admin_note || '',
  client_note: estimate.client_note || '',
})

function formatYMD(d: Date) {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const dd = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${dd}`
}
const todayStr = formatYMD(new Date())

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
    // Sem recorrência
    form.infinite_recurrence = false
    form.total_cycles = 1
  } else {
    // Com recorrência: ajusta baseado no tipo
    if (form.type === 'Parcelamento') {
      // Parcelamento: sempre finito, nunca infinito
      form.infinite_recurrence = false
      if (!form.total_cycles || form.total_cycles < 2) {
        form.total_cycles = 2
      }
    } else if (form.type === 'Assinatura') {
      // Assinatura: sempre infinita
      form.infinite_recurrence = true
      form.total_cycles = null
    } else {
      // Outros tipos (Avulso, 50/50): sem recorrência, deve ser resetado
      form.recurrence_period = 'none'
      form.is_recurring = false
      form.infinite_recurrence = false
      form.total_cycles = 1
    }
  }
})

watch(() => form.type, (newType) => {
  // Reseta completamente as configurações de recorrência baseado no tipo
  if (newType === 'Assinatura') {
    form.recurrence_period = 'mensal'
    form.is_recurring = true
    form.infinite_recurrence = true
    form.total_cycles = null
  } else if (newType === 'Parcelamento') {
    form.recurrence_period = 'mensal'
    form.is_recurring = true
    form.infinite_recurrence = false
    form.total_cycles = 2
  } else if (newType === '50/50' || newType === 'Avulso') {
    // Tipo Avulso e 50/50 não têm recorrência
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

const items = ref<any[]>(
  Array.isArray(estimate.estimate_items) 
    ? estimate.estimate_items.map((it:any)=>({ 
        name: it.name || '',
        description: it.description || '',
        unit: it.unit || 1,
        value: String(it.value || 0).replace('.', ','),
        tax_id: it.tax_id ? [it.tax_id] : (it.tax2_id ? [it.tax_id, it.tax2_id] : []),
        tax: it.tax_id || null,
        tax2: it.tax2_id || null,
      }))
    : Array.isArray(estimate.estimateItems)
    ? estimate.estimateItems.map((it:any)=>({ 
        name: it.name || '',
        description: it.description || '',
        unit: it.unit || 1,
        value: String(it.value || 0).replace('.', ','),
        tax_id: it.tax_id ? [it.tax_id] : (it.tax2_id ? [it.tax_id, it.tax2_id] : []),
        tax: it.tax_id || null,
        tax2: it.tax2_id || null,
      }))
    : []
)

const dragIndex = ref<number | null>(null)
const dragOverIndex = ref<number | null>(null)

function onDragStart(e: DragEvent, idx: number) {
  dragIndex.value = idx
  try { e.dataTransfer?.setData('text/plain', String(idx)); e.dataTransfer!.effectAllowed = 'move' } catch (err) {}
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

const editorItem = reactive({ item_id: null as number | null, name: '', description: '', unit: 1, value: '0,00', tax_id: [] as string[] })

// Force editorItem.unit to always be an integer
watch(() => editorItem.unit, (val) => {
  if (val != null && !Number.isInteger(val)) {
    editorItem.unit = Math.round(val)
  }
}, { immediate: true })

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

// Load company name from estimate
if (estimate.company && estimate.company.name) {
  companySearch.value = estimate.company.name
} else if (estimate.lead && estimate.lead.first_name) {
  companySearch.value = `${estimate.lead.first_name} ${estimate.lead.last_name || ''}`.trim()
}

// Ensure coupon is loaded if present
if (estimate.coupon_id && estimate.coupon) {
  couponSearch.value = estimate.coupon.code || String(estimate.coupon_id)
}

async function loadAllCompanies() {
  companyLoading.value = true
  try {
    // fetch companies and leads to allow selecting either as client
    const [cRes, lRes] = await Promise.all([
      fetch('/admin/companies?perPage=1000', { headers: { Accept: 'application/json' } }),
      fetch('/admin/leads?perPage=1000', { headers: { Accept: 'application/json' } })
    ])
    const companiesList: any[] = []
    const leadsList: any[] = []
    if (cRes && cRes.ok) {
      const payload = await cRes.json().catch(() => null)
      const list = (payload && payload.data) ? payload.data : payload
      companiesList.push(...(list || []))
    }
    if (lRes && lRes.ok) {
      const payload = await lRes.json().catch(() => null)
      const list = (payload && payload.data) ? payload.data : payload
      leadsList.push(...(list || []))
    }

    // Merge and label leads so user can distinguish
    const mappedCompanies = companiesList.map((c: any) => ({ type: 'company', id: c.id, name: c.name }))
    const mappedLeads = leadsList.map((l: any) => ({ type: 'lead', id: l.id, name: `${l.first_name || ''} ${l.last_name || ''}`.trim() || (l.email || ('Lead #' + l.id)) }))
    companySuggestions.value = [...mappedCompanies, ...mappedLeads]
  } catch (e) {}
  companyLoading.value = false
}

onMounted(() => {
  console.log('====== EDIT.VUE DEBUG ======')
  console.log('Estimate object:', estimate)
  console.log('estimate.estimateItems:', estimate.estimateItems)
  console.log('estimate.estimate_items:', estimate.estimate_items)
  console.log('Items ref value:', items.value)
  console.log('Items length:', items.value.length)
  loadAllCompanies()
  loadItemsList()
  loadTaxaList()
  loadCouponsList()
  loadAgentsList()
})

watch(() => form.company_id, (val) => { setTimeout(() => loadAgentsList(), 50) })
onUnmounted(() => {})

async function loadItemsList() { try { const res = await fetch('/admin/items/json', { headers: { Accept: 'application/json' } }); if (res.ok) itemsList.value = await res.json() } catch (e) {} }
async function loadTaxaList() { try { const res = await fetch('/admin/taxa/json', { headers: { Accept: 'application/json' } }); if (res.ok) taxaList.value = await res.json() } catch (e) {} }
async function loadCouponsList() { try { const res = await fetch('/admin/coupons/json', { headers: { Accept: 'application/json' } }); if (!res.ok) return; const payload = await res.json().catch(() => null); const list = (payload && payload.data) ? payload.data : payload; couponsList.value = list || [] } catch (e) {} }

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
      const mappedLeads = leads.map((l: any) => ({ type: 'lead', id: l.id, name: `${l.first_name || ''} ${l.last_name || ''}`.trim() || (l.email || ('Lead #' + l.id)) }))
      companySuggestions.value = [...mappedCompanies, ...mappedLeads]
    } catch (e) {} finally { companyLoading.value = false }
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

function viewEstimate() {
  window.open(`/estimates/${estimate.hash}`, '_blank')
  createDropdownOpen.value = false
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
  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    if (form.due_date && form.invoice_date && form.due_date < form.invoice_date) { toast.error('Data de vencimento não pode ser anterior à data do orçamento'); processing.value = false; return }

    // Ensure dates are in YYYY-MM-DD format without any timezone conversion
    // The input type="date" returns YYYY-MM-DD format which is what we need
    const invoice_date = form.invoice_date ? String(form.invoice_date).split('T')[0] : undefined
    const due_date = form.due_date ? String(form.due_date).split('T')[0] : undefined

    // Build payload mapped to EstimateController expected fields
    // Keep dates as-is from input (they are already in YYYY-MM-DD format)
    
    // Normalizar status para os valores aceitos pelo backend
    const statusMap: Record<string, string> = {
      'pending': 'pendente',
      'pendente': 'pendente',
      'accepted': 'accepted',
      'rejected': 'rejected',
      'expired': 'expired',
    }
    const normalizedStatus = statusMap[String(estimate.status || '').toLowerCase()] || 'pendente'
    
    const payload: any = {
      company_id: form.company_id,
      lead_id: form.lead_id || null,
      type: form.type,
      date: invoice_date || undefined,
      duedate: due_date || undefined,
      status: normalizedStatus,
      // Recurrence: quando recurrence_period = 'none', is_recurring deve ser false
      // Quando tem período definido, is_recurring deve ser true
      is_recurring: form.recurrence_period !== 'none' ? 1 : 0,
      recurrence_period: form.recurrence_period,
      infinite_recurrence: form.recurrence_period !== 'none' ? (form.infinite_recurrence ? 1 : 0) : 0,
      // total_cycles nunca pode ser null no banco (não é nullable)
      // Usar valor padrão 1 quando não aplicável
      total_cycles: form.recurrence_period !== 'none' && !form.infinite_recurrence ? form.total_cycles : 1,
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
      items: items.value.map(it => ({ ...it })),
    }

    // Se é LEAD e tentou "Atualizar e Gerar Fatura", vai apenas atualizar e redirecionar para lista
    // (não pode gerar fatura sem completar cadastro)
    const isLeadTryingToGenerateInvoice = registerPayment && form.lead_id && !form.company_id

    console.log('=== ESTIMATE PAYLOAD (EDIT) ===', payload)
    console.log('Items being sent:', payload.items)

    const res = await fetch(`/admin/estimates/${estimate.id}`, { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(payload) })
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
    } else {
      toast.error('Erro ao atualizar orçamento')
    }
  } catch (e) {
    toast.error('Erro ao atualizar orçamento')
  } finally { processing.value = false }
}

async function resendWebhook() {
  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/admin/estimates/${estimate.id}/resend-webhook`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
      body: JSON.stringify({})
    })
    const data = await res.json().catch(() => ({}))
    if (res.ok && data.success) {
      toast.success(data.message || 'Orçamento enviado com sucesso')
      createDropdownOpen.value = false
    } else {
      toast.error(data.error || 'Erro ao reenviar webhook')
    }
  } catch (error) {
    toast.error('Erro ao reenviar webhook: ' + (error instanceof Error ? error.message : 'Erro desconhecido'))
  } finally {
    processing.value = false
  }
}
</script>
