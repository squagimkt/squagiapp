<template>
  <AppLayout>
    <Head :title="`Editar: ${expense?.name || ''}`" />

    <section class="p-4 md:p-6">
      <!-- Flash success -->
      <div v-if="flashSuccess" class="fixed top-4 right-4 bg-green-600 text-white px-4 py-2 rounded shadow z-50">
        {{ flashSuccess }}
      </div>

      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <div>
          <span :class="expense?.is_overdue ? overdueClass : getStatusClass(expense?.status || '')">
            {{ expense?.is_overdue ? 'Atrasado' : getStatusLabel(expense?.status || '') }}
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

      <div class="grid grid-cols-1 gap-6">
        <!-- Edit form -->
        <div class="bg-neutral-800 p-4 rounded">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm text-neutral-300 mb-1">Título</label>
              <input v-model="expenseForm.name" type="text" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              <p v-if="errors.name" class="text-red-400 text-sm mt-1">{{ errors.name }}</p>
            </div>
            <div>
              <label class="block text-sm text-neutral-300 mb-1">Categoria</label>
              <select v-model="expenseForm.category_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
              <p v-if="errors.category_id" class="text-red-400 text-sm mt-1">{{ errors.category_id }}</p>
            </div>
            <div>
              <label class="block text-sm text-neutral-300 mb-1">Tipo</label>
              <select v-model="expenseForm.type" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                <option value="fixa">Fixa</option>
                <option value="variável">Variável</option>
              </select>
            </div>
            <div>
              <label class="block text-sm text-neutral-300 mb-1">Status</label>
              <select v-model="expenseForm.status" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                <option value="pendente">Pendente</option>
                <option value="pago">Pago</option>
                <option value="cancelado">Cancelado</option>
                <option value="reembolso">Reembolso</option>
              </select>
            </div>
            <div>
              <label class="block text-sm text-neutral-300 mb-1">Data de Vencimento</label>
              <input v-model="expenseForm.payment_limit_date" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
            </div>
            <div>
              <label class="block text-sm text-neutral-300 mb-1">Valor</label>
              <input v-model="expenseForm.value" type="text" inputmode="decimal" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              <p class="text-xs text-neutral-400 mt-1">Use vírgula para decimais (ex.: 50,50)</p>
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
              <label class="block text-sm text-neutral-300 mb-1">Arquivo</label>
              <input @change="onExpenseFileChange" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              <div v-if="expense?.file_url" class="text-xs mt-1">
                <a :href="expense?.file_url" target="_blank" class="text-blue-400 hover:underline">Abrir arquivo atual</a>
              </div>
            </div>
            <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Usuário</label>
                <select v-model="expenseForm.user_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option :value="undefined">—</option>
                  <option v-for="u in users" :key="u.id" :value="u.id">{{ u.first_name }} {{ u.last_name || '' }}</option>
                </select>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Empresa</label>
                <select v-model="expenseForm.company_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option :value="undefined">—</option>
                  <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
            </div>
            <p v-if="errors.error" class="text-red-400 text-sm">{{ errors.error }}</p>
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
import { computed, watch } from 'vue'
import type { Expense, ExpenseCategory, User, Company, ValidationErrors } from '@/types'

const page = usePage()
const props = page.props as any

const expense = computed<Expense | undefined>(() => {
  const exp = props.expense?.data || props.expense
  return exp
})
const categories = computed<ExpenseCategory[]>(() => props.categories || [])
const users = computed<User[]>(() => props.users || [])
const companies = computed<Company[]>(() => props.companies || [])

const flashSuccess = computed<string | undefined>(() => (page.props as any)?.flash?.success)

const expenseForm = useForm({
  name: '',
  category_id: undefined as number | undefined,
  type: 'fixa' as 'fixa' | 'variável',
  status: 'pendente' as 'pendente' | 'pago' | 'cancelado' | 'reembolso',
  payment_limit_date: '',
  value: '',
  comment: '',
  code: '',
  file: null as File | null,
  billable: false as boolean,
  user_id: undefined as number | undefined,
  company_id: undefined as number | undefined,
  infinite_recurrence: false as boolean,
  recurrence_period: '',
  is_parcel: false as boolean,
  parcel_number: '',
  total_parcels: undefined as number | undefined,
  parent_expense_id: undefined as number | undefined,
  due_date_reminder: false as boolean,
  reminder_days: undefined as number | undefined,
})

// Popula o form quando a expense carrega
watch(expense, (newExpense) => {
  if (newExpense) {
    const data = (newExpense as any).data || newExpense
    
    expenseForm.name = data.name || ''
    expenseForm.category_id = data.category?.id
    expenseForm.type = data.type || 'fixa'
    expenseForm.status = data.status || 'pendente'
    expenseForm.payment_limit_date = data.payment_limit_date || ''
    expenseForm.value = String(data.value ?? '')
    expenseForm.comment = data.comment || ''
    expenseForm.code = data.code || ''
    expenseForm.billable = data.billable || false
    expenseForm.user_id = data.user?.id
    expenseForm.company_id = data.company?.id
    expenseForm.infinite_recurrence = data.infinite_recurrence || false
    expenseForm.recurrence_period = data.recurrence_period || ''
    expenseForm.is_parcel = data.is_parcel || false
    expenseForm.parcel_number = data.parcel_number || ''
    expenseForm.total_parcels = data.total_parcels ?? undefined
    expenseForm.parent_expense_id = data.parent_expense_id ?? undefined
    expenseForm.due_date_reminder = data.due_date_reminder || false
    expenseForm.reminder_days = data.reminder_days ?? undefined
  }
}, { immediate: true })

watch(() => expenseForm.user_id, (v) => { if (v) expenseForm.company_id = undefined })
watch(() => expenseForm.company_id, (v) => { if (v) expenseForm.user_id = undefined })

const errors = computed<ValidationErrors>(() => (props.errors || {}) as ValidationErrors)

function onExpenseFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  if (input.files && input.files.length) {
    const f = input.files[0]
    if (f.size > 15 * 1024 * 1024) { alert('Arquivo > 15MB'); input.value = ''; return }
    expenseForm.file = f
  }
}

function submitExpense() {
  expenseForm.transform((data) => data).patch(`/admin/expenses/${expense.value?.id}`, {
    forceFormData: true,
    onSuccess: () => {
      router.visit(`/admin/expenses/${expense.value?.id}/view`)
    },
  })
}

function goToView() {
  router.visit(`/admin/expenses/${expense.value?.id}/view`)
}

function getStatusClass(status: string): string {
  const classes = {
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'reembolso': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
  }
  return classes[status as keyof typeof classes] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const overdueClass = 'px-2 py-1 rounded bg-red-900/60 text-red-300 border border-red-600/40'

function getStatusLabel(status: string): string {
  const labels = {
    'pendente': 'Pendente',
    'pago': 'Pago',
    'cancelado': 'Cancelado',
    'reembolso': 'Reembolso',
  }
  return labels[status as keyof typeof labels] || status
}
</script>
