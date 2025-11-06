<template>
  <AppLayout>
    <Head title="Pagamentos" />
    
    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Pagamentos</h1>
        <Link :href="route('admin.payments.create')" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded">
          Novo Pagamento
        </Link>
      </div>

      <!-- Filters -->
      <div class="bg-neutral-800 p-4 rounded-lg mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <div>
            <label class="block text-sm text-neutral-300 mb-2">Buscar</label>
            <input 
              v-model="filters.q" 
              @input="debouncedSearch"
              type="text" 
              placeholder="ID, transação, nota..." 
              class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
            />
          </div>
          
          <div>
            <label class="block text-sm text-neutral-300 mb-2">Método de Pagamento</label>
            <select v-model="filters.paymentmethod" @change="applyFilters" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
              <option value="">Todos</option>
              <option value="pix">PIX</option>
              <option value="cartao">Cartão</option>
              <option value="boleto">Boleto</option>
              <option value="transferencia">Transferência</option>
              <option value="dinheiro">Dinheiro</option>
            </select>
          </div>

          <div>
            <label class="block text-sm text-neutral-300 mb-2">Data Início</label>
            <input 
              v-model="filters.dateStart" 
              @change="applyFilters"
              type="date" 
              class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
            />
          </div>

          <div>
            <label class="block text-sm text-neutral-300 mb-2">Data Fim</label>
            <input 
              v-model="filters.dateEnd" 
              @change="applyFilters"
              type="date" 
              class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"
            />
          </div>
        </div>

        <div class="flex justify-between items-center mt-4">
          <div class="flex gap-2">
            <button @click="clearFilters" class="px-3 py-1 text-sm bg-neutral-700 hover:bg-neutral-600 text-white rounded">
              Limpar Filtros
            </button>
          </div>
          
          <div class="text-sm text-neutral-400">
            <span class="font-medium text-neutral-200">{{ statistics.totalCount }}</span> pagamentos totalizando 
            <span class="font-medium text-green-400">{{ formatCurrency(statistics.totalValue) }}</span>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-neutral-800 rounded-lg overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-neutral-900">
              <tr>
                <th class="px-4 py-3 text-left text-sm font-medium text-neutral-300">ID</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-neutral-300">Fatura</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-neutral-300">Pagador</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-neutral-300">Valor</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-neutral-300">Método</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-neutral-300">Data</th>
                <th class="px-4 py-3 text-left text-sm font-medium text-neutral-300">Ações</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-neutral-700">
              <tr 
                v-for="payment in payments.data" 
                :key="payment.id"
                @click="goToEdit(payment)"
                class="hover:bg-neutral-700 cursor-pointer"
              >
                <td class="px-4 py-3 text-sm text-neutral-100">
                  #{{ payment.id }}
                </td>
                <td class="px-4 py-3 text-sm text-neutral-100">
                  <div>
                    <div class="font-medium">Fatura #{{ payment.invoice?.id }}</div>
                    <div class="text-xs text-neutral-400">{{ payment.invoice?.hash }}</div>
                  </div>
                </td>
                <td class="px-4 py-3 text-sm text-neutral-100">
                  <div v-if="payment.payer_company">
                    <div class="font-medium">{{ payment.payer_company.name }}</div>
                    <div class="text-xs text-neutral-400">Empresa</div>
                  </div>
                  <div v-else-if="payment.payer_user">
                    <div class="font-medium">{{ payment.payer_user.name || payment.payer_user.email }}</div>
                    <div class="text-xs text-neutral-400">Usuário</div>
                  </div>
                  <div v-else class="text-neutral-500">-</div>
                </td>
                <td class="px-4 py-3 text-sm font-medium text-green-400">
                  {{ formatCurrency(payment.value) }}
                </td>
                <td class="px-4 py-3 text-sm text-neutral-100">
                  <span 
                    :class="getPaymentMethodClass(payment.paymentmethod)"
                    class="px-2 py-1 rounded text-xs font-medium"
                  >
                    {{ getPaymentMethodLabel(payment.paymentmethod) }}
                  </span>
                </td>
                <td class="px-4 py-3 text-sm text-neutral-100">
                  <div>
                    <div>{{ formatDate(payment.date) }}</div>
                    <div class="text-xs text-neutral-400">
                      Reg: {{ formatDate(payment.daterecorded) }}
                    </div>
                  </div>
                </td>
                <td class="px-4 py-3 text-sm">
                  <div class="flex items-center gap-2">
                    <button 
                      @click.stop="viewReceipt(payment)"
                      class="text-blue-400 hover:text-blue-300 text-xs"
                      title="Ver Comprovante"
                    >
                      Ver
                    </button>
                    <button 
                      @click.stop="editPayment(payment)"
                      class="text-yellow-400 hover:text-yellow-300 text-xs"
                      title="Editar"
                    >
                      Editar
                    </button>
                    <button 
                      @click.stop="deletePayment(payment)"
                      class="text-red-400 hover:text-red-300 text-xs"
                      title="Excluir"
                    >
                      Excluir
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Empty State -->
        <div v-if="!payments.data.length" class="text-center py-12">
          <div class="text-neutral-400 mb-4">
            <svg class="mx-auto h-12 w-12 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <h3 class="text-lg font-medium">Nenhum pagamento encontrado</h3>
            <p class="text-sm mt-1">Não há pagamentos que correspondam aos filtros aplicados.</p>
          </div>
          <Link :href="route('admin.payments.create')" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded">
            Criar Primeiro Pagamento
          </Link>
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="payments.data.length" class="mt-6">
        <div class="flex items-center justify-between">
          <div class="text-sm text-neutral-400">
            Mostrando {{ payments.from }} a {{ payments.to }} de {{ payments.total }} pagamentos
          </div>
          
          <div class="flex items-center gap-2">
            <Link 
              v-if="payments.prev_page_url"
              :href="payments.prev_page_url"
              class="px-3 py-2 text-sm bg-neutral-700 hover:bg-neutral-600 text-white rounded"
            >
              Anterior
            </Link>
            
            <span class="px-3 py-2 text-sm text-neutral-400">
              Página {{ payments.current_page }} de {{ payments.last_page }}
            </span>
            
            <Link 
              v-if="payments.next_page_url"
              :href="payments.next_page_url"
              class="px-3 py-2 text-sm bg-neutral-700 hover:bg-neutral-600 text-white rounded"
            >
              Próxima
            </Link>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref, reactive, defineAsyncComponent } from 'vue'

// Import AppLayout component async
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

// Define route function
const route = (name: string, params?: any) => {
  const routes: Record<string, string> = {
    'admin.payments.index': '/admin/payments',
    'admin.payments.create': '/admin/payments/create',
    'admin.payments.edit': `/admin/payments/${params}`,
    'admin.payments.destroy': `/admin/payments/${params}`,
    'public.receipts.show': `/receipts/${params}`
  }
  return routes[name] || name
}

const { payments, filters: initialFilters, statistics } = defineProps<{
  payments: any
  filters: any
  statistics: any
}>()

const filters = reactive({ ...initialFilters })

let searchTimeout: number | undefined

function debouncedSearch() {
  if (searchTimeout) clearTimeout(searchTimeout)
  searchTimeout = window.setTimeout(() => {
    applyFilters()
  }, 300)
}

function applyFilters() {
  router.get(route('admin.payments.index'), filters, {
    preserveState: true,
    preserveScroll: true,
  })
}

function clearFilters() {
  Object.keys(filters).forEach(key => {
    if (key !== 'perPage') {
      filters[key] = ''
    }
  })
  applyFilters()
}

function goToEdit(payment: any) {
  router.visit(route('admin.payments.edit', payment.id))
}

function editPayment(payment: any) {
  router.visit(route('admin.payments.edit', payment.id))
}

function viewReceipt(payment: any) {
  const url = route('public.receipts.show', payment.id)
  window.open(url, '_blank')
}

function deletePayment(payment: any) {
  if (confirm('Tem certeza que deseja excluir este pagamento?')) {
    router.delete(route('admin.payments.destroy', payment.id), {
      onSuccess: () => {
        // Success message will be shown by backend
      }
    })
  }
}

function formatCurrency(value: any) {
  const num = Number(value) || 0
  return num.toLocaleString('pt-BR', {
    style: 'currency',
    currency: 'BRL'
  })
}

function formatDate(date: any) {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('pt-BR')
}

function getPaymentMethodLabel(method: string) {
  const labels: Record<string, string> = {
    'pix': 'PIX',
    'cartao': 'Cartão',
    'boleto': 'Boleto',
    'transferencia': 'Transferência',
    'dinheiro': 'Dinheiro'
  }
  return labels[method] || method || '-'
}

function getPaymentMethodClass(method: string) {
  const classes: Record<string, string> = {
    'pix': 'bg-green-900/50 text-green-400',
    'cartao': 'bg-blue-900/50 text-blue-400',
    'boleto': 'bg-orange-900/50 text-orange-400',
    'transferencia': 'bg-purple-900/50 text-purple-400',
    'dinheiro': 'bg-gray-900/50 text-gray-400'
  }
  return classes[method] || 'bg-neutral-700 text-neutral-300'
}
</script>