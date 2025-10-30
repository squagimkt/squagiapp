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
        <div>
          <span :class="expense?.is_overdue ? overdueClass : getStatusClass(expense?.status || '')">
            {{ expense?.is_overdue ? 'Atrasado' : getStatusLabel(expense?.status || '') }}
          </span>
        </div>
        <div class="flex gap-2 items-center">
          <!-- Botão Pagamento - só aparece se houver valor pendente -->
          <button 
            v-if="hasPendingValue" 
            @click="showPaymentModal = true" 
            class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded flex items-center gap-2"
          >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Pagamento</span>
          </button>
          
          <!-- Menu de ações (kebab menu) -->
          <div class="relative">
            <button @click="showActionsMenu = !showActionsMenu" class="p-2 hover:bg-neutral-700 rounded" title="Mais opções">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6 text-neutral-300">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 12.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 18.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5Z" />
              </svg>
            </button>
            
            <!-- Dropdown menu -->
            <div v-if="showActionsMenu" class="absolute right-0 mt-2 w-48 bg-neutral-800 rounded shadow-lg border border-neutral-700 z-10">
              <button @click="goToEdit(); showActionsMenu = false" class="w-full px-4 py-2 text-left text-neutral-200 hover:bg-neutral-700 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                </svg>
                <span>Editar</span>
              </button>
              <button @click="confirmDelete(); showActionsMenu = false" class="w-full px-4 py-2 text-left text-red-400 hover:bg-neutral-700 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                </svg>
                <span>Excluir</span>
              </button>
            </div>
          </div>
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

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Edit form -->
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-neutral-800 p-4 rounded">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Título</label>
                <input v-model="expenseForm.name" type="text" readonly class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p v-if="errors.name" class="text-red-400 text-sm mt-1">{{ errors.name }}</p>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Categoria</label>
                <select v-model="expenseForm.category_id" disabled class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <p v-if="errors.category_id" class="text-red-400 text-sm mt-1">{{ errors.category_id }}</p>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Tipo</label>
                <select v-model="expenseForm.type" disabled class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="fixa">Fixa</option>
                  <option value="variável">Variável</option>
                </select>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Status</label>
                <select v-model="expenseForm.status" disabled class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="pendente">Pendente</option>
                  <option value="pago">Pago</option>
                  <option value="cancelado">Cancelado</option>
                  <option value="reembolso">Reembolso</option>
                </select>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Data de Vencimento</label>
                <input v-model="expenseForm.payment_limit_date" type="date" readonly class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Valor</label>
                <input v-model="expenseForm.value" type="text" inputmode="decimal" readonly class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p class="text-xs text-neutral-400 mt-1">Use vírgula para decimais (ex.: 50,50)</p>
              </div>
              <div class="md:col-span-2">
                <label class="block text-sm text-neutral-300 mb-1">Comentário</label>
                <textarea v-model="expenseForm.comment" rows="3" readonly class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"></textarea>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Código/Referência</label>
                <input v-model="expenseForm.code" type="text" readonly class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Arquivo</label>
                <input @change="onExpenseFileChange" type="file" accept=".pdf,.jpg,.jpeg,.png" disabled class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <div v-if="expense?.file_url" class="text-xs mt-1">
                  <a :href="expense?.file_url" target="_blank" class="text-blue-400 hover:underline">Abrir arquivo atual</a>
                </div>
              </div>
              <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm text-neutral-300 mb-1">Usuário</label>
                  <select v-model="expenseForm.user_id" disabled class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                    <option :value="undefined">—</option>
                    <option v-for="u in users" :key="u.id" :value="u.id">{{ u.first_name }} {{ u.last_name || '' }}</option>
                  </select>
                </div>
                <div>
                  <label class="block text-sm text-neutral-300 mb-1">Empresa</label>
                  <select v-model="expenseForm.company_id" disabled class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                    <option :value="undefined">—</option>
                    <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                  </select>
                </div>
              </div>
              <p v-if="errors.error" class="text-red-400 text-sm">{{ errors.error }}</p>
            </div>
          </div>
        </div>

        <!-- Boleto e Payments -->
        <div class="space-y-6">
          <!-- Boleto -->
          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-neutral-200 font-semibold mb-3">Boleto</h3>
            <div v-if="!expense?.file_url" class="text-neutral-400 text-sm">
              Nenhum boleto anexado.
            </div>
            <div v-else class="space-y-3">
              <!-- Preview do boleto clicável -->
              <div
                v-if="isPDF(expense?.file_url)"
                @click="openBoleto"
                role="button"
                title="Abrir boleto em nova aba"
                class="rounded overflow-hidden cursor-pointer"
              >
                <iframe :src="expense?.file_url" class="w-full h-40 bg-white pointer-events-none"></iframe>
              </div>
              <div
                v-else
                @click="openBoleto"
                role="button"
                title="Abrir boleto em nova aba"
                class="rounded overflow-hidden cursor-pointer"
              >
                <img :src="expense?.file_url" alt="Preview do boleto" class="w-full h-40 object-cover object-top pointer-events-none rounded-none" />
              </div>
            </div>
          </div>

          <!-- Pagamentos -->
          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-neutral-200 font-semibold mb-3">Pagamentos</h3>
            <div v-if="(expense?.payments || []).length === 0" class="text-neutral-400 text-sm">Nenhum pagamento anexado.</div>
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
                      <div v-if="p.file_url" class="rounded overflow-hidden cursor-pointer w-28 h-16" @click="openPaymentFile(p.file_url)" title="Abrir comprovante em nova aba">
                        <iframe v-if="isPDF(p.file_url)" :src="p.file_url" class="w-full h-full bg-white pointer-events-none"></iframe>
                        <img v-else :src="p.file_url" alt="Comprovante" class="w-full h-full object-cover object-top pointer-events-none" />
                      </div>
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

    <!-- Modal Novo Pagamento -->
    <Teleport to="body">
      <div v-if="showPaymentModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" @click.self="showPaymentModal = false">
        <div class="bg-neutral-800 rounded-lg shadow-xl max-w-md w-full p-6">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold text-neutral-100">Novo Pagamento</h3>
            <button @click="showPaymentModal = false" class="text-neutral-400 hover:text-neutral-200">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <div class="space-y-4">
            <div>
              <label class="block text-sm text-neutral-300 mb-1">Data *</label>
              <input v-model="paymentForm.date" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none" />
              <p v-if="pErrors.date" class="text-red-400 text-sm mt-1">{{ pErrors.date }}</p>
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">Valor (R$) *</label>
              <input v-model="paymentForm.value" type="text" inputmode="decimal" placeholder="0,00" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none" />
              <p v-if="pErrors.value" class="text-red-400 text-sm mt-1">{{ pErrors.value }}</p>
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">Método de Pagamento</label>
              <select v-model="paymentForm.payment_method" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none cursor-pointer">
                <option :value="undefined">Selecione...</option>
                <option value="pix">PIX</option>
                <option value="ted">TED</option>
                <option value="boleto">Boleto</option>
                <option value="cartao_credito">Cartão de Crédito</option>
                <option value="cartao_debito">Cartão de Débito</option>
                <option value="dinheiro">Dinheiro</option>
              </select>
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">ID Transação</label>
              <input v-model="paymentForm.transaction_id" type="text" placeholder="Código da transação" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none" />
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">Comprovante (PDF ou Imagem)</label>
              <input @change="onPaymentFileChange" type="file" accept=".pdf,.jpg,.jpeg,.png" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none cursor-pointer" />
              <p class="text-xs text-neutral-400 mt-1">Máximo 15MB</p>
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">Comentário</label>
              <textarea v-model="paymentForm.comment" rows="3" placeholder="Observações sobre o pagamento" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none"></textarea>
            </div>

            <div v-if="pErrors.error" class="text-red-400 text-sm">{{ pErrors.error }}</div>

            <div class="flex gap-3 justify-end pt-4">
              <button @click="showPaymentModal = false" type="button" class="px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-white rounded">
                Cancelar
              </button>
              <button @click="submitPayment" :disabled="paymentForm.processing" class="px-4 py-2 bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white rounded flex items-center gap-2">
                <svg v-if="paymentForm.processing" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span>{{ paymentForm.processing ? 'Adicionando...' : 'Adicionar Pagamento' }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>

<script setup lang="ts">
// @ts-ignore
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, watch, onMounted, onBeforeUnmount } from 'vue'
import type { Expense, ExpenseCategory, User, Company, ValidationErrors } from '@/types'

const page = usePage()
const props = page.props as any

// Modal de pagamento
const showPaymentModal = ref(false)

// Menu de ações
const showActionsMenu = ref(false)

// Fecha o menu ao clicar fora
function handleClickOutside(event: MouseEvent) {
  const target = event.target as HTMLElement
  if (showActionsMenu.value && !target.closest('.relative')) {
    showActionsMenu.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
})

// Tenta acessar de diferentes formas
const expenseData = props.expense?.data || props.expense

const expense = computed<Expense | undefined>(() => {
  const exp = props.expense?.data || props.expense
  return exp
})
const categories = computed<ExpenseCategory[]>(() => props.categories || [])
const users = computed<User[]>(() => props.users || [])
const companies = computed<Company[]>(() => props.companies || [])

const flashSuccess = computed<string | undefined>(() => (page.props as any)?.flash?.success)

// Verifica se ainda há valor pendente para pagamento
const hasPendingValue = computed<boolean>(() => {
  const exp = expense.value
  if (!exp) return false
  
  // Se tiver pending_value (valor pendente), verifica se é maior que 0
  if (exp.pending_value !== undefined && exp.pending_value !== null) {
    return Number(exp.pending_value) > 0
  }
  
  // Caso contrário, compara valor total com valor pago
  const totalValue = Number(exp.value || 0)
  const paidValue = Number(exp.total_paid || 0)
  
  return paidValue < totalValue
})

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
    // Se tiver .data, usa .data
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
      showPaymentModal.value = false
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

function goToEdit() {
  router.visit(`/admin/expenses/${expense.value?.id}/edit`)
}

function confirmDelete() {
  if (!confirm('Tem certeza que deseja excluir esta despesa?')) return
  router.delete(`/admin/expenses/${expense.value?.id}`, {
    onSuccess: () => router.visit('/admin/expenses')
  })
}

function openBoleto() {
  const url = expense.value?.file_url
  if (url) window.open(url, '_blank')
}

function openPaymentFile(url?: string) {
  if (url) window.open(url, '_blank')
}

function isPDF(url: string | undefined): boolean {
  if (!url) return false
  return url.toLowerCase().endsWith('.pdf')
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
