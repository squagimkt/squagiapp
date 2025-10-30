<template>
  <AppLayout>
    <Head :title="`Despesa: ${expense?.name || ''}`" />

    <section class="p-4 md:p-6">
      <!-- Flash success -->
      <div v-if="flashSuccess" class="fixed top-4 right-4 bg-green-600 text-white px-4 py-2 rounded shadow z-50">
        {{ flashSuccess }}
      </div>

      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <div class="flex items-center gap-3">
          <button @click="goBack" class="px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-white rounded">Voltar</button>
          <h1 class="text-2xl font-bold text-neutral-100">{{ expense?.name }}</h1>
          <span :class="getStatusClass(expense?.status || '')">{{ getStatusLabel(expense?.status || '') }}</span>
        </div>
        <div class="flex gap-2">
          <button @click="submitExpense" :disabled="expenseForm.processing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded flex items-center gap-2">
            <svg v-if="expenseForm.processing" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span>Salvar alterações</span>
          </button>
          <button @click="confirmDelete" class="px-4 py-2 bg-red-700 hover:bg-red-800 text-white rounded">Excluir</button>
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

      <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Left: Details and Payments -->
        <div class="xl:col-span-2 space-y-6">
          <!-- Informações Gerais -->
          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-lg font-semibold text-neutral-100 mb-4">Informações da Despesa</h3>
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

          <!-- Histórico de Pagamentos -->
          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-lg font-semibold text-neutral-100 mb-4">Histórico de Pagamentos</h3>
            <div v-if="(expense?.payments || []).length === 0" class="text-neutral-400 text-sm">Nenhum pagamento registrado.</div>
            <div v-else class="space-y-3">
              <div v-for="p in expense?.payments" :key="p.id" class="bg-neutral-900 p-3 rounded border border-neutral-700">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                  <div>
                    <div class="text-xs text-neutral-400">Data</div>
                    <div class="text-sm text-neutral-100">{{ p.date_formatted }}</div>
                  </div>
                  <div>
                    <div class="text-xs text-neutral-400">Método</div>
                    <div class="text-sm text-neutral-100">{{ p.payment_method || '-' }}</div>
                  </div>
                  <div>
                    <div class="text-xs text-neutral-400">Valor</div>
                    <div class="text-sm text-neutral-100 font-semibold">{{ p.value_formatted }}</div>
                  </div>
                  <div class="flex items-center justify-between md:justify-end gap-2">
                    <a v-if="p.file_url" :href="p.file_url" target="_blank" class="text-xs text-blue-400 hover:underline">Ver comprovante</a>
                    <button @click="removePayment(p.id)" class="text-xs text-red-400 hover:text-red-300">Remover</button>
                  </div>
                </div>
                <div v-if="p.transaction_id" class="mt-2">
                  <div class="text-xs text-neutral-400">Transação</div>
                  <div class="text-sm text-neutral-100">{{ p.transaction_id }}</div>
                </div>
                <div v-if="p.comment" class="mt-2">
                  <div class="text-xs text-neutral-400">Comentário</div>
                  <div class="text-sm text-neutral-300">{{ p.comment }}</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Novo Pagamento -->
          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-lg font-semibold text-neutral-100 mb-4">Adicionar Pagamento</h3>
            <div class="grid grid-cols-1 gap-3">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Data</label>
                <input v-model="paymentForm.date" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p v-if="pErrors.date" class="text-red-400 text-sm mt-1">{{ pErrors.date }}</p>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Valor</label>
                <input v-model="paymentForm.value" type="text" inputmode="decimal" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p v-if="pErrors.value" class="text-red-400 text-sm mt-1">{{ pErrors.value }}</p>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Método</label>
                <select v-model="paymentForm.payment_method" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option :value="undefined">—</option>
                  <option value="pix">PIX</option>
                  <option value="ted">TED</option>
                  <option value="boleto">Boleto</option>
                  <option value="cartao_credito">Cartão de Crédito</option>
                  <option value="cartao_debito">Cartão de Débito</option>
                  <option value="dinheiro">Dinheiro</option>
                </select>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Transação</label>
                <input v-model="paymentForm.transaction_id" type="text" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Comprovante</label>
                <input @change="onPaymentFileChange" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Comentário</label>
                <textarea v-model="paymentForm.comment" rows="2" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"></textarea>
              </div>
              <div class="flex justify-end">
                <button @click="submitPayment" :disabled="paymentForm.processing" class="px-4 py-2 bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white rounded">Adicionar</button>
              </div>
                            <div v-if="pErrors.error" class="text-red-400 text-sm">{{ pErrors.error }}</div>
            </div>
          </div>

          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-neutral-200 font-semibold mb-3">Pagamentos</h3>
            <div v-if="(expense?.payments || []).length === 0" class="text-neutral-400 text-sm">Nenhum pagamento ainda.</div>
            <div v-else class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead class="bg-neutral-700">
                  <tr>
                    <th class="px-3 py-2 text-left text-neutral-300">Data</th>
                    <th class="px-3 py-2 text-left text-neutral-300">Método</th>
                    <th class="px-3 py-2 text-left text-neutral-300">Transação</th>
                    <th class="px-3 py-2 text-right text-neutral-300">Valor</th>
                    <th class="px-3 py-2 text-left text-neutral-300">Comprovante</th>
                    <th class="px-3 py-2 text-center text-neutral-300">Ações</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-neutral-700">
                  <tr v-for="p in expense?.payments" :key="p.id" class="hover:bg-neutral-700">
                    <td class="px-3 py-2 text-neutral-300">{{ p.date_formatted }}</td>
                    <td class="px-3 py-2 text-neutral-300">{{ p.payment_method || '-' }}</td>
                    <td class="px-3 py-2 text-neutral-300">{{ p.transaction_id || '-' }}</td>
                    <td class="px-3 py-2 text-right text-neutral-100 font-semibold">{{ p.value_formatted }}</td>
                    <td class="px-3 py-2 text-neutral-300">
                      <a v-if="p.file_url" :href="p.file_url" target="_blank" class="text-blue-400 hover:underline">Abrir</a>
                      <span v-else>-</span>
                    </td>
                    <td class="px-3 py-2 text-center">
                      <button @click="removePayment(p.id)" class="text-red-400 hover:text-red-300">Remover</button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
            </div>
          </div>

          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-neutral-200 font-semibold mb-3">Pagamentos</h3>
            <div v-if="(expense?.payments || []).length === 0" class="text-neutral-400 text-sm">Nenhum pagamento ainda.</div>
            <div v-else class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead class="bg-neutral-700">
                  <tr>
                    <th class="px-3 py-2 text-left text-neutral-300">Data</th>
                    <th class="px-3 py-2 text-left text-neutral-300">Método</th>
                    <th class="px-3 py-2 text-left text-neutral-300">Transação</th>
                    <th class="px-3 py-2 text-right text-neutral-300">Valor</th>
                    <th class="px-3 py-2 text-left text-neutral-300">Comprovante</th>
                    <th class="px-3 py-2 text-center text-neutral-300">Ações</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-neutral-700">
                  <tr v-for="p in expense?.payments" :key="p.id" class="hover:bg-neutral-700">
                    <td class="px-3 py-2 text-neutral-300">{{ p.date_formatted }}</td>
                    <td class="px-3 py-2 text-neutral-300">{{ p.payment_method || '-' }}</td>
                    <td class="px-3 py-2 text-neutral-300">{{ p.transaction_id || '-' }}</td>
                    <td class="px-3 py-2 text-right text-neutral-100 font-semibold">{{ p.value_formatted }}</td>
                    <td class="px-3 py-2 text-neutral-300">
                      <a v-if="p.file_url" :href="p.file_url" target="_blank" class="text-blue-400 hover:underline">Abrir</a>
                      <span v-else>-</span>
                    </td>
                    <td class="px-3 py-2 text-center">
                      <button @click="removePayment(p.id)" class="text-red-400 hover:text-red-300">Remover</button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import type { Expense, ExpenseCategory, User, Company, ValidationErrors } from '@/types'

const page = usePage()
const props = page.props as any

const expense = computed<Expense | undefined>(() => props.expense)
const categories = computed<ExpenseCategory[]>(() => props.categories || [])
const users = computed<User[]>(() => props.users || [])
const companies = computed<Company[]>(() => props.companies || [])

const flashSuccess = computed<string | undefined>(() => (page.props as any)?.flash?.success)

const expenseForm = useForm({
  name: expense.value?.name || '',
  category_id: expense.value?.category?.id || undefined as number | undefined,
  type: expense.value?.type || 'fixa',
  status: expense.value?.status || 'pendente',
  payment_limit_date: expense.value?.payment_limit_date || '',
  value: String(expense.value?.value ?? ''),
  comment: expense.value?.comment || '',
  code: expense.value?.code || '',
  file: null as File | null,
  billable: expense.value?.billable || false,
  user_id: expense.value?.user?.id || undefined as number | undefined,
  company_id: expense.value?.company?.id || undefined as number | undefined,
  infinite_recurrence: expense.value?.infinite_recurrence || false,
  recurrence_period: expense.value?.recurrence_period || '',
  is_parcel: expense.value?.is_parcel || false,
  parcel_number: expense.value?.parcel_number || '',
  total_parcels: expense.value?.total_parcels || undefined as number | undefined,
  parent_expense_id: expense.value?.parent_expense_id || undefined as number | undefined,
  due_date_reminder: expense.value?.due_date_reminder || false,
  reminder_days: expense.value?.reminder_days || undefined as number | undefined,
})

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
      router.visit('/admin/expenses')
    },
  })
}

// Payments
const paymentForm = useForm({
  date: '',
  value: '',
  payment_method: undefined as string | undefined,
  transaction_id: '',
  file: null as File | null,
  comment: '',
})

const pErrors = computed<ValidationErrors>(() => (props.errors || {}) as ValidationErrors)

function onPaymentFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  if (input.files && input.files.length) {
    const f = input.files[0]
    if (f.size > 15 * 1024 * 1024) { alert('Arquivo > 15MB'); input.value = ''; return }
    paymentForm.file = f
  }
}

function submitPayment() {
  paymentForm.post(`/admin/expenses/${expense.value?.id}/payments`, {
    forceFormData: true,
    onSuccess: () => {
      router.visit(`/admin/expenses/${expense.value?.id}/view`)
    },
  })
}

function removePayment(id: number) {
  router.delete(`/admin/expenses/${expense.value?.id}/payments/${id}`, {
    onSuccess: () => router.visit(`/admin/expenses/${expense.value?.id}/view`)
  })
}

function goBack() {
  router.visit('/admin/expenses')
}

function confirmDelete() {
  if (!confirm('Tem certeza que deseja excluir esta despesa?')) return
  router.delete(`/admin/expenses/${expense.value?.id}`, {
    onSuccess: () => router.visit('/admin/expenses')
  })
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
