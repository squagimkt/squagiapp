<template>
  <AppLayout>

    <Head title="Nova Despesa" />

    <section class="p-4 md:p-6">
      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Nova Despesa</h1>
        <div class="flex gap-3">
          <button @click="goBack"
            class="px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-white rounded">Voltar</button>
          <button @click="submit" :disabled="form.processing"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded flex items-center gap-2">
            <svg v-if="form.processing" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg"
              fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span>{{ form.processing ? 'Cadastrando...' : 'Cadastrar' }}</span>
          </button>
        </div>
      </div>

      <!-- Alerta de erro geral (ex: seleção Usuário OU Empresa) -->
      <div v-if="errors.error" class="mb-4 p-3 rounded bg-red-900/40 border border-red-700 text-red-200">
        {{ Array.isArray(errors.error) ? (errors.error[0] || 'Ocorreu um erro.') : errors.error }}
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna principal -->
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Título</label>
                <input v-model="form.name" type="text" required
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p v-if="errors.name" class="text-red-400 text-sm mt-1">{{ errors.name }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Categoria</label>
                <select v-model="form.category_id" required
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option :value="undefined">Selecione...</option>
                  <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <p v-if="errors.category_id" class="text-red-400 text-sm mt-1">{{ errors.category_id }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Tipo</label>
                <select v-model="form.type" required
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option value="fixa">Fixa</option>
                  <option value="variável">Variável</option>
                </select>
                <p v-if="errors.type" class="text-red-400 text-sm mt-1">{{ errors.type }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Status</label>
                <select v-model="form.status" required
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option value="pending">Pendente</option>
                  <option value="paid">Pago</option>
                  <option value="canceled">Cancelado</option>
                  <option value="refund">Reembolso</option>
                </select>
                <p v-if="errors.status" class="text-red-400 text-sm mt-1">{{ errors.status }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Data de Vencimento</label>

                <div class="relative">
                  <input v-model="form.payment_limit_date" type="date" required
                    class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 [color-scheme:dark] cursor-pointer appearance-none date-input-override pr-10"
                    ref="dateInputRef" />

                  <div class="absolute inset-y-0 right-0 pr-3 flex items-center cursor-pointer"
                    @click="dateInputRef?.showPicker ? dateInputRef.showPicker() : dateInputRef?.focus()"
                    title="Abrir calendário">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                      stroke="currentColor" class="w-5 h-5 text-neutral-300">
                      <path stroke-linecap="round" stroke-linejoin="round"
                        d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0h18" />
                    </svg>
                  </div>
                </div>

                <p v-if="errors.payment_limit_date" class="text-red-400 text-sm mt-1">{{ errors.payment_limit_date }}
                </p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Valor</label>
                <input v-model="form.value" type="text" inputmode="decimal" placeholder="0,00" required
                  @blur="validateValue"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
                  :class="{ 'border-red-500': valueError }" />
                <p v-if="valueError" class="text-red-400 text-sm mt-1">{{ valueError }}</p>
                <p v-else class="text-xs text-neutral-400 mt-1">Use vírgula para decimais (ex.: 50,50)</p>
                <p v-if="errors.value" class="text-red-400 text-sm mt-1">{{ errors.value }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Desconto</label>
                <input v-model="form.discount_amount" type="text" inputmode="decimal" placeholder="0,00"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p v-if="errors.discount_amount" class="text-red-400 text-sm mt-1">{{ errors.discount_amount }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Multa/Juros</label>
                <input v-model="form.fine_amount" type="text" inputmode="decimal" placeholder="0,00"
                  @blur="validateFine"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
                  :class="{ 'border-red-500': fineError }" />
                <p v-if="errors.fine_amount" class="text-red-400 text-sm mt-1">{{ errors.fine_amount }}</p>
              </div>

              <div class="md:col-span-2">
                <label class="block text-sm text-neutral-300 mb-1">Comentário</label>
                <textarea v-model="form.comment" rows="3"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"></textarea>
                <p v-if="errors.comment" class="text-red-400 text-sm mt-1">{{ errors.comment }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Código/Referência</label>
                <input v-model="form.code" type="text"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p v-if="errors.code" class="text-red-400 text-sm mt-1">{{ errors.code }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Arquivo (PDF/Imagem até 15MB)</label>
                <input @change="onFileChange" type="file" accept=".pdf,.jpg,.jpeg,.png"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer" />
                <p v-if="errors.file" class="text-red-400 text-sm mt-1">{{ errors.file }}</p>
              </div>
            </div>
          </div>

          <div v-if="form.type === 'fixa'" class="bg-neutral-800 p-4 rounded-lg">
            <h3 class="text-neutral-200 font-semibold mb-3">Recorrência</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Período de recorrência</label>
                <select v-model="form.recurrence_period"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option value="semanal">Semanal</option>
                  <option value="quinzenal">Quinzenal</option>
                  <option value="mensal">Mensal</option>
                  <option value="bimestral">Bimestral</option>
                  <option value="trimestral">Trimestral</option>
                  <option value="semestral">Semestral</option>
                  <option value="anual">Anual</option>
                </select>
                <p v-if="errors.recurrence_period" class="text-red-400 text-sm mt-1">{{ errors.recurrence_period }}</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Total de parcelas</label>
                <input v-model.number="form.total_parcels" type="number" min="1" step="1"
                  :disabled="form.infinite_recurrence" placeholder="Qtd. de repetições"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed" />
                <p v-if="errors.total_parcels" class="text-red-400 text-sm mt-1">{{ errors.total_parcels }}</p>
              </div>

              <div class="flex items-center gap-2 mt-6">
                <input id="infinite_recurrence" v-model="form.infinite_recurrence" type="checkbox"
                  class="rounded cursor-pointer" />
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
                <input id="billable" v-model="form.billable" type="checkbox" class="rounded cursor-pointer" />
                <label for="billable" class="text-neutral-300 cursor-pointer">Despesa faturável</label>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Colaborador</label>
                <select v-model="form.user_id"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option :value="undefined">Selecione um colaborador...</option>
                  <option v-for="u in users" :key="u.id" :value="u.id">{{ u.first_name }} {{ u.last_name || '' }}
                  </option>
                </select>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Empresa</label>
                <select v-model="form.company_id"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
                  <option :value="undefined">Selecione uma empresa...</option>
                  <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Serviço</label>
                <select v-model="form.service_id"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 cursor-pointer">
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
                <input id="due_date_reminder" v-model="form.due_date_reminder" type="checkbox"
                  class="rounded cursor-pointer" />
                <label for="due_date_reminder" class="text-neutral-300 cursor-pointer">Ativar lembrete de
                  vencimento</label>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Dias de antecedência</label>
                <input v-model.number="form.reminder_days" type="number" min="0" step="1"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
                <p v-if="errors.reminder_days" class="text-red-400 text-sm mt-1">{{ errors.reminder_days }}</p>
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
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, watch, ref } from 'vue'
import type { ExpenseCategory, User, Company, ValidationErrors } from '@/types'
const dateInputRef = ref<HTMLInputElement | null>(null);
// 🔐 Idempotency key: gerado uma vez, mantido para retry, descartado em sucesso
const idempotency_key = ref<string>('')

// 🔐 Helper: Gerar UUID v4 para idempotency_key
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
    const r = (Math.random() * 16) | 0
    const v = c === 'x' ? r : (r & 0x3) | 0x8
    return v.toString(16)
  })
}

const page = usePage()
const props = page.props as any

const categories = computed<ExpenseCategory[]>(() => props.categories || [])
const users = computed<User[]>(() => props.users || [])
const companies = computed<Company[]>(() => props.companies || [])
const services = computed(() => props.services || [])

// Estado de validação dos valores
const valueError = ref('')
const fineError = ref('')

// Helper para formatar valores em formato brasileiro
function formatCurrencyBR(value: number | string | null | undefined): string {
  if (value === null || value === undefined || value === '') return ''
  const num = typeof value === 'number' ? value : Number(String(value).toString().replace(',', '.'))
  if (Number.isNaN(num)) return ''
  return num.toFixed(2).replace('.', ',')
}

function validateValue() {
  valueError.value = ''

  if (!form.value) return

  // Converte o valor digitado para número
  const valueStr = String(form.value).replace(/\./g, '').replace(',', '.')
  const newValue = parseFloat(valueStr)

  if (isNaN(newValue)) {
    valueError.value = 'Valor inválido'
    return
  }

  // Não reformatamos o campo aqui (deixe a exibição para o usuário).
  // Apenas validamos que é numérico. A transformação para o formato
  // aceito pelo backend (1234.56) ocorre em `submit()`.
}

function validateFine() {
  fineError.value = ''

  if (!form.fine_amount) return

  // Converte os valores digitados para número
  const fineStr = String(form.fine_amount).replace(/\./g, '').replace(',', '.')
  const fineValue = parseFloat(fineStr)

  const valueStr = String(form.value).replace(/\./g, '').replace(',', '.')
  const expenseValue = parseFloat(valueStr)

  if (isNaN(fineValue)) {
    fineError.value = 'Valor inválido'
    return
  }

  if (isNaN(expenseValue)) {
    fineError.value = 'Defina o valor da despesa primeiro'
    return
  }

  // A multa não pode ser maior que o valor da despesa
  if (fineValue > expenseValue) {
    fineError.value = 'A multa não pode ser maior que o valor da despesa'
  }
}

const form = useForm({
  name: '',
  category_id: undefined as number | undefined,
  type: 'variável',
  status: 'pending',
  payment_limit_date: '',
  value: formatCurrencyBR(''),
  comment: '',
  code: '',
  file: null as File | null,
  // cobranças
  billable: false,
  user_id: undefined as number | undefined,
  company_id: undefined as number | undefined,
  service_id: undefined as number | undefined,
  // recorrência (apenas para tipo "fixa")
  infinite_recurrence: false as boolean,
  recurrence_period: 'mensal',
  total_parcels: undefined as number | undefined,
  // lembretes
  due_date_reminder: false,
  reminder_days: undefined as number | undefined,
  // desconto e multa
  discount_amount: '',
  fine_amount: '',
})

const errors = computed<ValidationErrors>(() => (props.errors || {}) as ValidationErrors)

watch(() => form.type, (val) => {
  // Ao mudar para "fixa", marca recorrência infinita automaticamente
  if (val === 'fixa') {
    form.infinite_recurrence = true
    form.total_parcels = undefined
  }
  // Limpa configurações de recorrência se mudar para variável
  if (val === 'variável') {
    form.infinite_recurrence = false
    form.total_parcels = undefined
  }
})
watch(() => form.infinite_recurrence, (val) => {
  // Limpa total de parcelas quando marcar recorrência infinita
  if (val) {
    form.total_parcels = undefined
  }
})

function onFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  if (input.files && input.files.length > 0) {
    const file = input.files[0]

    // Validação de tipo de arquivo
    const allowedTypes = ['application/pdf', 'image/png', 'image/jpeg', 'image/jpg']
    const allowedExtensions = ['.pdf', '.png', '.jpg', '.jpeg']
    const fileExtension = '.' + file.name.split('.').pop()?.toLowerCase()

    if (!allowedTypes.includes(file.type) && !allowedExtensions.includes(fileExtension)) {
      alert('Formato de arquivo não permitido. Use apenas PDF, PNG, JPG ou JPEG.')
      input.value = ''
      return
    }

    // 15MB limit client-side
    if (file.size > 15 * 1024 * 1024) {
      alert('O arquivo excede o limite de 15MB.')
      input.value = ''
      return
    }

    form.file = file
  }
}

function submit() {
  // 🔒 PROTEÇÃO 1: Bloquear múltiplos cliques
  if (form.processing === true) {
    console.warn('[Expense] Requisição já em andamento - múltiplo clique ignorado')
    return
  }

  // Valida antes de enviar
  validateValue()
  validateFine()

  if (valueError.value || fineError.value) {
    alert(valueError.value || fineError.value)
    return
  }

  // 🔐 PROTEÇÃO 2: Gerar idempotency_key UMA VEZ se não existir
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
    console.log('[Expense] Idempotency key gerada:', idempotency_key.value)
  }

  form
    .transform((data) => {
      const base = { ...data } as Record<string, any>

      // Converte valores no formato BR para string decimal com ponto
      // (ex.: '1.234,56' -> '1234.56'). Fazer isso antes de remover campos
      // relacionados a recorrência para garantir que o backend receba o valor.
      if (typeof base.value === 'string' && base.value) {
        base.value = base.value.replace(/\./g, '').replace(',', '.')
      }

      if (typeof base.discount_amount === 'string' && base.discount_amount) {
        base.discount_amount = base.discount_amount.replace(/\./g, '').replace(',', '.')
      } else if (!base.discount_amount) {
        base.discount_amount = null
      }

      if (typeof base.fine_amount === 'string' && base.fine_amount) {
        base.fine_amount = base.fine_amount.replace(/\./g, '').replace(',', '.')
      } else if (!base.fine_amount) {
        base.fine_amount = null
      }

      // Se não for fixa, removemos totalmente os campos de recorrência
      if (base.type !== 'fixa') {
        const { infinite_recurrence, recurrence_period, total_parcels, ...rest } = base
        return rest
      }

      // Se for fixa e recorrência infinita, não enviar total_parcels
      if (base.infinite_recurrence) {
        const { total_parcels, ...rest } = base
        // Normalize service_id on the returned object as well
        if (rest.service_id === undefined) rest.service_id = null
        return rest
      }


      // Normaliza IDs opcionais para evitar string vazia quebrando validações no backend
      if (base.user_id === undefined) base.user_id = null
      if (base.company_id === undefined) base.company_id = null
      if (base.service_id === undefined) base.service_id = null
      if (base.total_parcels === undefined) base.total_parcels = null
      if (base.reminder_days === undefined) base.reminder_days = null

      // 🔐 Adicionar idempotency_key ao payload
      base.idempotency_key = idempotency_key.value

      return base
    })
    .post('/admin/expenses', {
      forceFormData: true,
      onError: (errs) => {
        // ❌ ERRO na requisição: gerar nova chave para novo retry
        console.log('[Expense] Erro na requisição - gerando nova chave para retry')
        idempotency_key.value = generateUUID()
        console.log('[Expense] Nova idempotency key:', idempotency_key.value)

        // Trata erros específicos de validação
        if (errs?.value) {
          valueError.value = Array.isArray(errs.value) ? errs.value[0] : errs.value
          return
        }
        // Exibe uma mensagem curta para outros erros não renderizados no formulário
        const keys = Object.keys(errs || {})
        if (keys.length && !('error' in errs)) {
          alert('Verifique os campos: ' + keys[0].replaceAll('_', ' '))
        }
      },
      onSuccess: () => {
        // redirecionamento é tratado no backend
      },
    })
}

function goBack() {
  router.visit('/admin/expenses')
}
</script>

<style scoped>
/* Esconde o ícone de calendário nativo (Shadow DOM) */
.date-input-override::-webkit-calendar-picker-indicator {
    opacity: 0; 
    width: 100%; 
    height: 100%;
    cursor: pointer;
    position: absolute; 
    top: 0;
    left: 0;
}
/* Para Firefox, appearance: none; no input já resolve a maioria dos problemas visuais. */
</style>