<template>
  <AppLayout>
    <Head :title="`Editar: ${expense?.name || ''}`" />

    <section class="p-4 md:p-6">
      <!-- flash handled centrally by AppLayout -->

      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <div>
          <span :class="expense?.is_overdue ? overdueClass : getStatusClass(expense?.status_label || expense?.status || '')">
            {{ expense?.is_overdue ? 'Atrasado' : getStatusLabel(expense?.status_label || expense?.status || '') }}
          </span>
        </div>
        <div class="flex gap-2">
          <button @click="submitExpense" :disabled="expenseForm.processing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded flex items-center gap-2">
            <svg v-if="expenseForm.processing" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span>Salvar</span>
          </button>
          <button @click="goToView" class="px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-white rounded">Cancelar</button>
        </div>
      </div>

      <!-- Top summary -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-neutral-800 p-4 rounded">
          <div class="text-neutral-400 text-sm">Valor total</div>
          <div class="text-neutral-100 text-xl font-semibold">{{ expense?.value_formatted }}</div>
        </div>
        <div class="bg-neutral-800 p-4 rounded">
          <div class="text-neutral-400 text-sm">Pago</div>
          <div class="text-green-400 text-xl font-semibold">{{ expense?.total_paid_formatted }}</div>
        </div>
        <div class="bg-neutral-800 p-4 rounded">
          <div class="text-neutral-400 text-sm">Pendente</div>
          <div class="text-yellow-400 text-xl font-semibold">{{ expense?.pending_value_formatted }}</div>
        </div>
        <div class="bg-neutral-800 p-4 rounded">
          <div class="text-neutral-400 text-sm">Vencimento</div>
          <div class="text-neutral-100 text-xl font-semibold">{{ expense?.payment_limit_date_formatted || '-' }}</div>
        </div>
      </div>

      <!-- Resumo dos totais calculados -->
      <div class="bg-neutral-800 p-4 rounded-lg mb-6">
        <h3 class="text-neutral-100 font-semibold mb-4">Resumo dos Valores</h3>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 text-sm">
          <div class="text-center">
            <div class="text-neutral-400">Subtotal</div>
            <div class="text-neutral-100 font-semibold">R$ {{ calculatedTotals.subtotal.toFixed(2).replace('.', ',') }}</div>
          </div>
          <div class="text-center">
            <div class="text-neutral-400">Impostos</div>
            <div class="text-blue-400 font-semibold">R$ {{ calculatedTotals.totalTax.toFixed(2).replace('.', ',') }}</div>
          </div>
          <div class="text-center">
            <div class="text-neutral-400">Desconto</div>
            <div class="text-red-400 font-semibold">- R$ {{ calculatedTotals.totalDiscount.toFixed(2).replace('.', ',') }}</div>
          </div>
          <div class="text-center">
            <div class="text-neutral-400">Multa/Juros</div>
            <div class="text-orange-400 font-semibold">R$ {{ calculatedTotals.totalFine.toFixed(2).replace('.', ',') }}</div>
          </div>
          <div class="text-center">
            <div class="text-neutral-400">Total Final</div>
            <div class="text-green-400 text-lg font-bold">R$ {{ calculatedTotals.finalTotal.toFixed(2).replace('.', ',') }}</div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna principal -->
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Título</label>
                <input v-model="expenseForm.name" type="text" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p v-if="getFieldError('name')" class="text-red-400 text-sm mt-1">{{ getFieldError('name') }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Categoria</label>
                <select v-model="expenseForm.category_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <p v-if="getFieldError('category_id')" class="text-red-400 text-sm mt-1">{{ getFieldError('category_id') }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Tipo</label>
                <select v-model="expenseForm.type" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option value="fixa">Fixa</option>
                  <option value="variável">Variável</option>
                </select>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Status</label>
                <select v-model="expenseForm.status" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Data de Vencimento</label>
                <input v-model="expenseForm.payment_limit_date" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer" style="color-scheme: dark;" />
                <p v-if="getFieldError('payment_limit_date')" class="text-red-400 text-sm mt-1">{{ getFieldError('payment_limit_date') }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Valor</label>
                <input 
                  v-model="expenseForm.value" 
                  type="text" 
                  inputmode="decimal" 
                  placeholder="0,00" 
                  @blur="validateValue"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                  :class="{ 'border-red-500': valueError }"
                />
                <p v-if="valueError" class="text-red-400 text-sm mt-1">{{ valueError }}</p>
                <p v-else class="text-xs text-neutral-400 mt-1">Use vírgula para decimais (ex.: 50,50)</p>
                <p v-if="getFieldError('value')" class="text-red-400 text-sm mt-1">{{ getFieldError('value') }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Desconto</label>
                <input 
                  v-model="expenseForm.discount_amount" 
                  type="text" 
                  inputmode="decimal" 
                  placeholder="0,00"
                  @blur="validateValue"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                />
                <p v-if="getFieldError('discount_amount')" class="text-red-400 text-sm mt-1">{{ getFieldError('discount_amount') }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Multa/Juros</label>
                <input 
                  v-model="expenseForm.fine_amount" 
                  type="text" 
                  inputmode="decimal" 
                  placeholder="0,00"
                  @blur="validateValue"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                />
                <p v-if="getFieldError('fine_amount')" class="text-red-400 text-sm mt-1">{{ getFieldError('fine_amount') }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Impostos/Taxas</label>
                <input 
                  v-model="expenseForm.tax_amount" 
                  type="text" 
                  inputmode="decimal" 
                  placeholder="0,00"
                  @blur="validateValue"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" 
                />
                <p v-if="getFieldError('tax_amount')" class="text-red-400 text-sm mt-1">{{ getFieldError('tax_amount') }}</p>
              </div>

              <div class="md:col-span-2">
                <label class="block text-sm text-neutral-300 mb-1">Comentário</label>
                <textarea v-model="expenseForm.comment" rows="3" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"></textarea>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Código/Referência</label>
                <input v-model="expenseForm.code" type="text" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Arquivo (PDF/Imagem até 15MB)</label>
                <input @change="onExpenseFileChange" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer" />
                <div v-if="expense?.file_url" class="text-xs mt-1">
                  <a :href="expense?.file_url" target="_blank" class="text-blue-400 hover:underline">Abrir arquivo atual</a>
                </div>
              </div>
            </div>
          </div>

          <!-- Recorrência (apenas quando Tipo = Fixa) -->
          <div v-if="expenseForm.type === 'fixa'" class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-neutral-200 font-semibold mb-3">Recorrência</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Período de recorrência</label>
                <select 
                  v-model="expenseForm.recurrence_period" 
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer"
                >
                  <option value="semanal">Semanal</option>
                  <option value="quinzenal">Quinzenal</option>
                  <option value="mensal">Mensal</option>
                  <option value="bimestral">Bimestral</option>
                  <option value="trimestral">Trimestral</option>
                  <option value="semestral">Semestral</option>
                  <option value="anual">Anual</option>
                </select>
                <p v-if="getFieldError('recurrence_period')" class="text-red-400 text-sm mt-1">{{ getFieldError('recurrence_period') }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Total de parcelas</label>
                <input 
                  v-model.number="expenseForm.total_parcels" 
                  type="number" 
                  min="1" 
                  step="1"
                  :disabled="expenseForm.infinite_recurrence"
                  placeholder="Qtd. de repetições"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed" 
                />
                <p v-if="getFieldError('total_parcels')" class="text-red-400 text-sm mt-1">{{ getFieldError('total_parcels') }}</p>
              </div>

              <div class="flex items-center gap-2 mt-6">
                <input id="infinite_recurrence" v-model="expenseForm.infinite_recurrence" type="checkbox" class="rounded cursor-pointer" />
                <label for="infinite_recurrence" class="text-neutral-300 cursor-pointer">Recorrência infinita</label>
              </div>
            </div>
          </div>
        </div>

        <!-- Coluna lateral -->
        <div class="space-y-6">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-neutral-200 font-semibold mb-3">Cobrança</h3>
            <div class="space-y-3">
              <div class="flex items-center gap-2">
                <input id="billable" v-model="expenseForm.billable" type="checkbox" class="rounded cursor-pointer" />
                <label for="billable" class="text-neutral-300 cursor-pointer">Despesa faturável</label>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Colaborador</label>
                <select v-model="expenseForm.user_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option :value="undefined">Selecione um colaborador...</option>
                  <option v-for="u in users" :key="u.id" :value="u.id">{{ u.first_name }} {{ u.last_name || '' }}</option>
                </select>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Empresa</label>
                <select v-model="expenseForm.company_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option :value="undefined">Selecione uma empresa...</option>
                  <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Serviço</label>
                <select v-model="expenseForm.service_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option :value="undefined">Selecione um Serviço...</option>
                  <option v-for="s in services" :key="s.id" :value="s.id">#{{ s.id }} {{ s.type }}</option>
                </select>
              </div>
            </div>
          </div>

          <div class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-neutral-200 font-semibold mb-3">Lembrete</h3>
            <div class="space-y-3">
              <div class="flex items-center gap-2">
                <input id="due_date_reminder" v-model="expenseForm.due_date_reminder" type="checkbox" class="rounded cursor-pointer" />
                <label for="due_date_reminder" class="text-neutral-300 cursor-pointer">Ativar lembrete de vencimento</label>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Dias de antecedência</label>
                <input v-model.number="expenseForm.reminder_days" type="number" min="0" step="1" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p v-if="getFieldError('reminder_days')" class="text-red-400 text-sm mt-1">{{ getFieldError('reminder_days') }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
// @ts-ignore
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, watch, ref } from 'vue'
import { useToast } from 'vue-toastification'
import type { Expense, ExpenseCategory, User, Company, ValidationErrors } from '@/types'

const page = usePage()
const props = page.props as any
const toast = useToast()

const expense = computed<Expense | undefined>(() => {
  const exp = props.expense?.data || props.expense
  return exp
})
const categories = computed<ExpenseCategory[]>(() => props.categories || [])
const users = computed<User[]>(() => props.users || [])
const companies = computed<Company[]>(() => props.companies || [])
const services = computed(() => props.services || [])

const flashSuccess = computed<string | undefined>(() => (page.props as any)?.flash?.success)

// Estado de validação do valor
const valueError = ref('')

const expenseForm = useForm({
  name: '',
  category_id: undefined as number | undefined,
  type: 'fixa' as 'fixa' | 'variável',
  status: 'pending' as 'pending' | 'paid' | 'canceled' | 'refund',
  payment_limit_date: '',
  value: '',
  comment: '',
  code: '',
  file: null as File | null,
  billable: false as boolean,
  user_id: undefined as number | undefined,
  company_id: undefined as number | undefined,
  service_id: undefined as number | undefined,
  infinite_recurrence: false as boolean,
  recurrence_period: '',
  is_parcel: false as boolean,
  parcel_number: '',
  total_parcels: undefined as number | undefined,
  parent_expense_id: undefined as number | undefined,
  due_date_reminder: false as boolean,
  reminder_days: undefined as number | undefined,
  discount_amount: '',
  fine_amount: '',
  tax_amount: '',
})

// Popula o form quando a expense carrega
watch(expense, (newExpense) => {
  if (newExpense) {
    const data = (newExpense as any).data || newExpense
    
    expenseForm.name = data.name || ''
    expenseForm.category_id = data.category?.id
    expenseForm.type = data.type || 'fixa'
    expenseForm.status = data.status || 'pending'
    expenseForm.payment_limit_date = data.payment_limit_date || ''
    // Formata o valor para BR (vírgula decimal)
    expenseForm.value = formatCurrencyBR(data.value)
    expenseForm.comment = data.comment || ''
    expenseForm.code = data.code || ''
    expenseForm.billable = data.billable || false
    expenseForm.user_id = data.user?.id
    expenseForm.company_id = data.company?.id
    expenseForm.service_id = data.service_id ?? undefined
    expenseForm.infinite_recurrence = data.infinite_recurrence || false
    expenseForm.recurrence_period = data.recurrence_period || 'mensal'
    expenseForm.is_parcel = data.is_parcel || false
    expenseForm.parcel_number = data.parcel_number || ''
    expenseForm.total_parcels = data.total_parcels ?? undefined
    expenseForm.parent_expense_id = data.parent_expense_id ?? undefined
    expenseForm.due_date_reminder = data.due_date_reminder || false
    expenseForm.reminder_days = data.reminder_days ?? undefined
    expenseForm.discount_amount = formatCurrencyBR(data.discount_amount)
    expenseForm.fine_amount = formatCurrencyBR(data.fine_amount)
    expenseForm.tax_amount = formatCurrencyBR(data.tax_amount)
  }
}, { immediate: true })

// Prefira os erros reativos do useForm para feedback imediato; faça fallback para props.errors
const errors = computed<ValidationErrors>(() => {
  const formErrors = (expenseForm.errors || {}) as ValidationErrors
  if (formErrors && Object.keys(formErrors).length > 0) return formErrors
  return (props.errors || {}) as ValidationErrors
})

// Tradução amigável de erros de validação vindos com chaves como "validation.required"
const fieldLabels: Record<string, string> = {
  name: 'Título',
  category_id: 'Categoria',
  type: 'Tipo',
  status: 'Status',
  payment_limit_date: 'Data de Vencimento',
  value: 'Valor',
  comment: 'Comentário',
  code: 'Código/Referência',
  file: 'Arquivo',
  user_id: 'Colaborador',
  company_id: 'Empresa',
  recurrence_period: 'Período de recorrência',
  total_parcels: 'Total de parcelas',
  discount_amount: 'Desconto',
  fine_amount: 'Multa/Juros',
}

function getFieldLabel(field?: string) {
  if (!field) return 'campo'
  return fieldLabels[field] || field.replace(/_/g, ' ')
}

function translateValidationMessage(message: string, field?: string) {
  const label = getFieldLabel(field)

  if (message.startsWith('validation.')) {
    if (message.includes('required')) return `O campo ${label} é obrigatório.`
    if (message.includes('email')) return `Informe um e-mail válido.`
    if (message.includes('numeric')) return `O campo ${label} deve ser numérico.`
    if (message.includes('date')) return `Informe uma data válida.`
    if (message.includes('mimes')) return `Tipo de arquivo inválido para ${label}.`
    if (message.includes('max')) return `O campo ${label} excede o tamanho permitido.`
    if (message.includes('min')) return `O campo ${label} está abaixo do mínimo permitido.`
    return `Há um erro de validação em ${label}.`
  }

  // Já é mensagem legível
  return message
}

function getFieldError(field: string): string | undefined {
  const raw = (errors.value?.[field]) as unknown
  if (!raw) return undefined
  const msg = Array.isArray(raw as any) ? (raw as any)[0] : (raw as any)
  if (typeof msg !== 'string') return undefined
  return translateValidationMessage(msg, field)
}

function onExpenseFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  if (input.files && input.files.length) {
    const f = input.files[0]
    if (f.size > 15 * 1024 * 1024) { alert('Arquivo > 15MB'); input.value = ''; return }
    expenseForm.file = f
  }
}

function validateValue() {
  valueError.value = ''
  
  if (!expenseForm.value) return
  
  // Converte o valor digitado para número
  const valueStr = String(expenseForm.value).replace(/\./g, '').replace(',', '.')
  const newValue = parseFloat(valueStr)
  
  if (isNaN(newValue)) {
    valueError.value = 'Valor inválido'
    return
  }
  
  // Pega o total já pago
  const totalPaid = expense.value?.total_paid || 0
  
  // Calcula o valor total considerando impostos, desconto e multa
  const taxStr = String(expenseForm.tax_amount || '0').replace(/\./g, '').replace(',', '.')
  const discountStr = String(expenseForm.discount_amount || '0').replace(/\./g, '').replace(',', '.')
  const fineStr = String(expenseForm.fine_amount || '0').replace(/\./g, '').replace(',', '.')
  const taxValue = parseFloat(taxStr) || 0
  const discountValue = parseFloat(discountStr) || 0
  const fineValue = parseFloat(fineStr) || 0
  
  const totalValue = newValue + taxValue - discountValue + fineValue
  
  // Se já foi pago algo, o valor total não pode ser menor que o total pago
  if (totalPaid > 0 && totalValue < totalPaid) {
    valueError.value = `O valor total (R$ ${totalValue.toFixed(2).replace('.', ',')}) não pode ser menor que o já pago (${expense.value?.total_paid_formatted})`
  }
}



function submitExpense() {
  // Valida antes de enviar
  validateValue()
  
  if (valueError.value) {
    toast.error(valueError.value)
    return
  }

  // Client-side enforcement of allowed transitions to avoid invalid changes
  const originalStatus = (expense.value?.status || '').toString()
  const desiredStatus = String(expenseForm.status)
  if ((originalStatus === 'pending' || originalStatus === 'pendente') && !['pending', 'canceled'].includes(desiredStatus)) {
    toast.error('Alteração inválida: status Pendente só pode ser alterado para Cancelado.')
    return
  }
  if ((originalStatus === 'paid' || originalStatus === 'pago') && !['paid', 'refund'].includes(desiredStatus)) {
    toast.error('Alteração inválida: status Pago só pode ser alterado para Reembolso.')
    return
  }
  
  expenseForm
    .transform((data) => {
      const base = { ...data } as Record<string, any>

      // Usa POST com override para PATCH para garantir que PHP parse multipart/form-data
      base._method = 'patch'

      // Converte valor 1.234,56 -> 1234.56
      if (typeof base.value === 'string') {
        const onlyDigitsAndComma = base.value.replace(/\./g, '').replace(',', '.')
        base.value = onlyDigitsAndComma
      }

      // Converte desconto 1.234,56 -> 1234.56
      if (typeof base.discount_amount === 'string' && base.discount_amount) {
        const onlyDigitsAndComma = base.discount_amount.replace(/\./g, '').replace(',', '.')
        base.discount_amount = onlyDigitsAndComma
      } else if (!base.discount_amount) {
        base.discount_amount = null
      }

      // Converte multa 1.234,56 -> 1234.56
      if (typeof base.fine_amount === 'string' && base.fine_amount) {
        const onlyDigitsAndComma = base.fine_amount.replace(/\./g, '').replace(',', '.')
        base.fine_amount = onlyDigitsAndComma
      } else if (!base.fine_amount) {
        base.fine_amount = null
      }

      // Converte impostos 1.234,56 -> 1234.56
      if (typeof base.tax_amount === 'string' && base.tax_amount) {
        const onlyDigitsAndComma = base.tax_amount.replace(/\./g, '').replace(',', '.')
        base.tax_amount = onlyDigitsAndComma
      } else if (!base.tax_amount) {
        base.tax_amount = null
      }

      // Normaliza campos opcionais para evitar "undefined"/string vazia quebrando validações no backend
      // IDs opcionais devem ir como null quando não selecionados
      if (base.user_id === undefined) base.user_id = null
      if (base.company_id === undefined) base.company_id = null
  if (base.service_id === undefined) base.service_id = null
      if (base.parent_expense_id === undefined) base.parent_expense_id = null
      if (base.total_parcels === undefined) base.total_parcels = null
      if (base.reminder_days === undefined) base.reminder_days = null
      if (typeof base.recurrence_period === 'string' && base.recurrence_period.trim() === '') base.recurrence_period = null
      if (typeof base.parcel_number === 'string' && base.parcel_number.trim() === '') base.parcel_number = null
      // Se nenhum arquivo foi selecionado, não enviar o campo para evitar issues de FormData
      if (!base.file) delete base.file

      // Regras iguais ao create:
      if (base.type !== 'fixa') {
        const { infinite_recurrence, recurrence_period, total_parcels, ...rest } = base
        return rest
      }

      if (base.infinite_recurrence) {
        const { total_parcels, ...rest } = base
        return rest
      }

      return base
    })
    .post(`/admin/expenses/${expense.value?.id}`, {
    forceFormData: true,
    onSuccess: () => {
      router.visit(`/admin/expenses/${expense.value?.id}/view`)
    },
    onError: (err: Record<string, string | string[]>) => {
      // Feedback rápido: alerta com a primeira mensagem de erro, mapeando o campo correto
      const entries = Object.entries(err)
      if (entries.length) {
        const [field, raw] = entries[0]
        const msg = Array.isArray(raw) ? raw[0] : raw
        if (typeof msg === 'string') {
          alert(translateValidationMessage(msg, field))
        }
      }
    },
  })
}

function goToView() {
  router.visit(`/admin/expenses/${expense.value?.id}/view`)
}

function getStatusClass(status: string): string {
  const statusMap: Record<string, string> = {
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'paid': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'canceled': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'refund': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'reembolso': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'partial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    'parcial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
  }
  return statusMap[status] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const overdueClass = 'px-2 py-1 rounded bg-red-900/60 text-red-300 border border-red-600/40'

function getStatusLabel(status: string): string {
  const statusMap: Record<string, string> = {
    'pending': 'Pendente',
    'pendente': 'Pendente',
    'paid': 'Pago',
    'pago': 'Pago',
    'canceled': 'Cancelado',
    'cancelado': 'Cancelado',
    'refund': 'Reembolso',
    'reembolso': 'Reembolso',
    'partial': 'Parcial',
    'parcial': 'Parcial',
  }
  return statusMap[status] || status
}

// Status options control: only allow certain transitions client-side
const statusOptions = computed(() => {
  const current = (expense.value?.status || '').toString()
  const base = [
    { value: 'pending', label: 'Pendente' },
    { value: 'paid', label: 'Pago' },
    { value: 'canceled', label: 'Cancelado' },
    { value: 'refund', label: 'Reembolso' },
  ]

  // If current is pending, user may only switch to canceled (or keep pending)
  if (current === 'pending' || current === 'pendente') {
    return base.filter(o => o.value === 'pending' || o.value === 'canceled')
  }

  // If current is paid, user may only switch to refund (or keep paid)
  if (current === 'paid' || current === 'pago') {
    return base.filter(o => o.value === 'paid' || o.value === 'refund')
  }

  // Otherwise, allow all options
  return base
})

// Helpers
function formatCurrencyBR(value: number | string | null | undefined): string {
  if (value === null || value === undefined || value === '') return ''
  const num = typeof value === 'number' ? value : Number(String(value).toString().replace(',', '.'))
  if (Number.isNaN(num)) return ''
  return num.toFixed(2).replace('.', ',')
}

// Computed para calcular totais dinamicamente
const calculatedTotals = computed(() => {
  const valueStr = String(expenseForm.value || '0').replace(/\./g, '').replace(',', '.')
  const taxStr = String(expenseForm.tax_amount || '0').replace(/\./g, '').replace(',', '.')
  const discountStr = String(expenseForm.discount_amount || '0').replace(/\./g, '').replace(',', '.')
  const fineStr = String(expenseForm.fine_amount || '0').replace(/\./g, '').replace(',', '.')
  
  const baseValue = parseFloat(valueStr) || 0
  const taxValue = parseFloat(taxStr) || 0
  const discountValue = parseFloat(discountStr) || 0
  const fineValue = parseFloat(fineStr) || 0
  
  const subtotal = baseValue
  const totalTax = taxValue
  const totalDiscount = discountValue
  const totalFine = fineValue
  const finalTotal = baseValue + taxValue - discountValue + fineValue
  
  return {
    subtotal: Number(subtotal.toFixed(2)),
    totalTax: Number(totalTax.toFixed(2)),
    totalDiscount: Number(totalDiscount.toFixed(2)),
    totalFine: Number(totalFine.toFixed(2)),
    finalTotal: Number(Math.max(0, finalTotal).toFixed(2))
  }
})

// Regras iguais ao create ao alternar tipo/recorrência
watch(() => expenseForm.type, (val) => {
  if (val === 'fixa') {
    expenseForm.infinite_recurrence = expenseForm.infinite_recurrence ?? true
    if (expenseForm.infinite_recurrence) {
      expenseForm.total_parcels = undefined
    }
  }
  if (val === 'variável') {
    expenseForm.infinite_recurrence = false
    expenseForm.total_parcels = undefined
  }
})

watch(() => expenseForm.infinite_recurrence, (val) => {
  if (val) {
    expenseForm.total_parcels = undefined
  }
})
</script>
