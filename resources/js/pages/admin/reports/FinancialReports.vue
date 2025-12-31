<template>
  <AppLayout>
    <Head title="Relatórios Financeiros" />
    <section class="p-4 md:p-6">
      <!-- Error Message -->
      <div v-if="error" class="bg-red-900 border-l-4 border-red-600 p-4 mb-6 rounded">
        <div class="flex">
          <div class="flex-shrink-0">
            <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
          </div>
          <div class="ml-3">
            <p class="text-sm text-red-200">{{ error }}</p>
          </div>
        </div>
      </div>

      <!-- Header -->
      <div v-if="!error" class="mb-6">
        <div class="flex flex-col gap-6">
          <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
            <div>
              <h1 class="text-3xl font-bold text-neutral-100">Relatórios Financeiros</h1>
              <p class="mt-1 text-sm text-neutral-400">Análise completa de receitas, despesas e performance</p>
            </div>
            <div class="w-full md:w-auto">
              <DateRangePicker 
                :model-date-start="filters.start_date" 
                :model-date-end="filters.end_date"
                @update:model-date-start="filters.start_date = $event"
                @update:model-date-end="filters.end_date = $event"
                @apply="applyFilters"
              />
            </div>
          </div>

          <!-- Filtros Predefinidos -->
          <div class="flex flex-wrap gap-2">
            <button
              @click="setDateFilter('today')"
              :class="[
                'px-4 py-2 rounded-lg font-medium text-sm transition-colors',
                activeFilter === 'today'
                  ? 'bg-blue-600 text-white'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Hoje
            </button>
            <button
              @click="setDateFilter('week')"
              :class="[
                'px-4 py-2 rounded-lg font-medium text-sm transition-colors',
                activeFilter === 'week'
                  ? 'bg-blue-600 text-white'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Esta Semana
            </button>
            <button
              @click="setDateFilter('month')"
              :class="[
                'px-4 py-2 rounded-lg font-medium text-sm transition-colors',
                activeFilter === 'month'
                  ? 'bg-blue-600 text-white'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Este Mês
            </button>
            <button
              @click="setDateFilter('bimonthly')"
              :class="[
                'px-4 py-2 rounded-lg font-medium text-sm transition-colors',
                activeFilter === 'bimonthly'
                  ? 'bg-blue-600 text-white'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Bimestral
            </button>
            <button
              @click="setDateFilter('quarter')"
              :class="[
                'px-4 py-2 rounded-lg font-medium text-sm transition-colors',
                activeFilter === 'quarter'
                  ? 'bg-blue-600 text-white'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Trimestral
            </button>
            <button
              @click="setDateFilter('year')"
              :class="[
                'px-4 py-2 rounded-lg font-medium text-sm transition-colors',
                activeFilter === 'year'
                  ? 'bg-blue-600 text-white'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Este Ano
            </button>
            <button
              @click="setDateFilter('custom')"
              :class="[
                'px-4 py-2 rounded-lg font-medium text-sm transition-colors',
                activeFilter === 'custom'
                  ? 'bg-blue-600 text-white'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              Personalizado
            </button>
          </div>
        </div>
      </div>

      <!-- KPIs Cards -->
      <div v-if="!error" class="mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <!-- Receita Total -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-neutral-400 text-sm font-medium">Receita Total</p>
                <p class="text-3xl font-bold text-green-500 mt-2">
                  {{ formatCurrency(kpis.totalRevenue) }}
                </p>
              </div>
              <div class="bg-green-900 bg-opacity-50 rounded-full p-3">
                <svg class="w-6 h-6 text-green-500" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                </svg>
              </div>
            </div>
            <p class="text-xs text-neutral-500 mt-4">Período selecionado</p>
          </div>

          <!-- Despesa Total -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-neutral-400 text-sm font-medium">Despesa Total</p>
                <p class="text-3xl font-bold text-red-500 mt-2">
                  {{ formatCurrency(kpis.totalExpense) }}
                </p>
              </div>
              <div class="bg-red-900 bg-opacity-50 rounded-full p-3">
                <svg class="w-6 h-6 text-red-500" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/>
                </svg>
              </div>
            </div>
            <p class="text-xs text-neutral-500 mt-4">Período selecionado</p>
          </div>

          <!-- Lucro Líquido -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-neutral-400 text-sm font-medium">Lucro Líquido</p>
                <p class="text-3xl font-bold" :class="kpis.profit >= 0 ? 'text-green-500' : 'text-red-500'" >
                  {{ formatCurrency(kpis.profit) }}
                </p>
              </div>
              <div :class="kpis.profit >= 0 ? 'bg-green-900 bg-opacity-50' : 'bg-red-900 bg-opacity-50'" class="rounded-full p-3">
                <svg :class="kpis.profit >= 0 ? 'text-green-500' : 'text-red-500'" class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                </svg>
              </div>
            </div>
            <p class="text-xs text-neutral-500 mt-4">
              <span :class="kpis.profitMarginPercent >= 0 ? 'text-green-500' : 'text-red-500'" class="font-semibold">
                {{ kpis.profitMarginPercent }}%
              </span>
              de margem
            </p>
          </div>

          <!-- Ticket Médio -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-neutral-400 text-sm font-medium">Ticket Médio</p>
                <p class="text-3xl font-bold text-blue-500 mt-2">
                  {{ formatCurrency(kpis.averageInvoice) }}
                </p>
              </div>
              <div class="bg-blue-900 bg-opacity-50 rounded-full p-3">
                <svg class="w-6 h-6 text-blue-500" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm3.5-9c.83 0 1.5-.67 1.5-1.5S16.33 8 15.5 8 14 8.67 14 9.5s.67 1.5 1.5 1.5zm-7 0c.83 0 1.5-.67 1.5-1.5S9.33 8 8.5 8 7 8.67 7 9.5 7.67 11 8.5 11zm3.5 6.5c2.33 0 4.31-1.46 5.11-3.5H6.89c.8 2.04 2.78 3.5 5.11 3.5z"/>
                </svg>
              </div>
            </div>
            <p class="text-xs text-neutral-500 mt-4">{{ kpis.invoiceCount }} faturas</p>
          </div>
        </div>

        <!-- Mais KPIs -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
          <!-- Faturado vs Recebido -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <h3 class="text-sm font-medium text-neutral-100">Faturado vs Recebido</h3>
            <div class="mt-4 space-y-2">
              <div>
                <p class="text-xs text-neutral-400">Faturado</p>
                <p class="text-lg font-semibold text-neutral-100">{{ formatCurrency(kpis.totalRevenue) }}</p>
              </div>
              <div>
                <p class="text-xs text-neutral-400">Recebido</p>
                <p class="text-lg font-semibold text-green-500">{{ formatCurrency(kpis.paidInvoices) }}</p>
              </div>
              <div class="border-t border-neutral-700 pt-2">
                <p class="text-xs text-neutral-400">Pendente</p>
                <p class="text-lg font-semibold text-yellow-500">{{ formatCurrency(kpis.pendingValue) }}</p>
              </div>
            </div>
          </div>

          <!-- Taxa de Conversão -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <h3 class="text-sm font-medium text-neutral-100">Taxa de Conversão</h3>
            <div class="mt-4 space-y-2">
              <div class="flex items-center justify-between">
                <p class="text-xs text-neutral-400">Total de Leads</p>
                <p class="text-lg font-semibold text-neutral-100">{{ leadConversion.totalLeads }}</p>
              </div>
              <div class="flex items-center justify-between">
                <p class="text-xs text-neutral-400">Convertidos</p>
                <p class="text-lg font-semibold text-green-500">{{ leadConversion.convertedLeads }}</p>
              </div>
              <div class="border-t border-neutral-700 pt-2">
                <p class="text-xs text-neutral-400">Taxa</p>
                <p class="text-lg font-semibold text-blue-500">{{ leadConversion.conversionRate }}%</p>
              </div>
            </div>
          </div>

          <!-- Orçamentos Aprovados -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <h3 class="text-sm font-medium text-neutral-100">Orçamentos Aprovados</h3>
            <div class="mt-4 space-y-2">
              <p class="text-2xl font-bold text-indigo-500">{{ formatCurrency(kpis.approvedEstimates) }}</p>
              <p class="text-xs text-neutral-400">Potencial de receita futura</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Gráficos -->
      <div v-if="!error" class="mb-6">
        <!-- Comparativo Mensal: Receita vs Despesa vs Margem -->
        <div class="bg-neutral-800 rounded-lg p-6 mb-6 border border-neutral-700">
          <h3 class="text-lg font-semibold text-neutral-100 mb-4">Comparativo Mensal: Receita, Despesa e Margem</h3>
          <div class="h-96">
            <ECharts 
              ref="monthlyChart"
              :option="monthlyChartOption"
              :autoresize="true"
            />
          </div>
        </div>

        <!-- Tendência de Receita vs Despesa -->
        <div class="bg-neutral-800 rounded-lg p-6 mb-6 border border-neutral-700">
          <h3 class="text-lg font-semibold text-neutral-100 mb-4">Tendência: Receita vs Despesa</h3>
          <div class="h-96">
            <ECharts 
              ref="trendChart"
              :option="trendChartOption"
              :autoresize="true"
            />
          </div>
        </div>

        <!-- Fluxo de Caixa -->
        <div class="bg-neutral-800 rounded-lg p-6 mb-6 border border-neutral-700">
          <h3 class="text-lg font-semibold text-neutral-100 mb-4">Fluxo de Caixa Mensal</h3>
          <div class="h-80">
            <ECharts 
              ref="cashFlowChart"
              :option="cashFlowChartOption"
              :autoresize="true"
            />
          </div>
        </div>

        <!-- Comparação Anual: Receita, Despesa e Ganho -->
        <div v-if="yearComparison && yearComparison.length > 0" class="bg-neutral-800 rounded-lg p-6 mb-6 border border-neutral-700">
          <h3 class="text-lg font-semibold text-neutral-100 mb-4">Comparação Anual: Receita, Despesa e Ganho</h3>
          <div class="h-96">
            <ECharts 
              ref="yearComparisonChart"
              :option="yearComparisonChartOption"
              :autoresize="true"
            />
          </div>
          
          <!-- Tabela de Comparação Anual -->
          <div class="mt-6 overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-neutral-900 border-b border-neutral-700">
                <tr>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Ano</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Receita</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Despesa</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Ganho Líquido</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Margem</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-neutral-700">
                <tr v-for="year in yearComparison" :key="year.year" class="hover:bg-neutral-700">
                  <td class="px-6 py-4 font-semibold text-neutral-100">{{ year.year }}</td>
                  <td class="px-6 py-4">
                    <span class="text-green-500 font-medium">{{ formatCurrency(year.revenue) }}</span>
                  </td>
                  <td class="px-6 py-4">
                    <span class="text-red-500 font-medium">{{ formatCurrency(year.expense) }}</span>
                  </td>
                  <td class="px-6 py-4">
                    <span :class="year.profit >= 0 ? 'text-green-500' : 'text-red-500'" class="font-medium">
                      {{ formatCurrency(year.profit) }}
                    </span>
                  </td>
                  <td class="px-6 py-4">
                    <span :class="year.revenue > 0 && (year.profit / year.revenue) * 100 >= 20 ? 'text-green-500' : 'text-yellow-500'" class="font-medium">
                      {{ year.revenue > 0 ? ((year.profit / year.revenue) * 100).toFixed(2) : 0 }}%
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <!-- Distribuição de Despesas -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <h3 class="text-lg font-semibold text-neutral-100 mb-4">Distribuição de Despesas por Categoria</h3>
            <div class="h-80">
              <ECharts 
                ref="expenseChart"
                :option="expenseChartOption"
                :autoresize="true"
              />
            </div>
          </div>

          <!-- Top Clientes -->
          <div class="bg-neutral-800 rounded-lg p-6 border border-neutral-700">
            <h3 class="text-lg font-semibold text-neutral-100 mb-4">Top 10 Clientes</h3>
            <div class="h-80">
              <ECharts 
                ref="topClientsChart"
                :option="topClientsChartOption"
                :autoresize="true"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- Tabelas -->
      <div v-if="!error" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- Faturas Recentes -->
          <div class="bg-neutral-800 rounded-lg overflow-hidden border border-neutral-700">
            <div class="p-6 border-b border-neutral-700">
              <h3 class="text-lg font-semibold text-neutral-100">Faturas Recentes</h3>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead class="bg-neutral-900 border-b border-neutral-700">
                  <tr>
                    <th class="px-6 py-3 text-left font-medium text-neutral-100">Cliente</th>
                    <th class="px-6 py-3 text-left font-medium text-neutral-100">Total</th>
                    <th class="px-6 py-3 text-left font-medium text-neutral-100">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-neutral-700">
                  <tr v-for="invoice in recentInvoices" :key="invoice.id" class="hover:bg-neutral-700">
                    <td class="px-6 py-4">
                      <a :href="`/admin/invoices/${invoice.hash}/edit`" class="text-blue-500 hover:text-blue-400 font-medium">
                        {{ invoice.client }}
                      </a>
                    </td>
                    <td class="px-6 py-4 font-semibold text-neutral-100">{{ formatCurrency(invoice.total) }}</td>
                    <td class="px-6 py-4">
                      <span :class="getStatusColor(invoice.status)" class="px-2 py-1 rounded-full text-xs font-medium">
                        {{ formatStatus(invoice.status) }}
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Despesas Recentes -->
          <div class="bg-neutral-800 rounded-lg overflow-hidden border border-neutral-700">
            <div class="p-6 border-b border-neutral-700">
              <h3 class="text-lg font-semibold text-neutral-100">Despesas Recentes</h3>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-sm">
                <thead class="bg-neutral-900 border-b border-neutral-700">
                  <tr>
                    <th class="px-6 py-3 text-left font-medium text-neutral-100">Categoria</th>
                    <th class="px-6 py-3 text-left font-medium text-neutral-100">Valor</th>
                    <th class="px-6 py-3 text-left font-medium text-neutral-100">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-neutral-700">
                  <tr v-for="expense in recentExpenses" :key="expense.id" class="hover:bg-neutral-700">
                    <td class="px-6 py-4">
                      <div>
                        <p class="font-medium text-neutral-100">{{ expense.category }}</p>
                        <p class="text-neutral-400 text-xs">{{ expense.description }}</p>
                      </div>
                    </td>
                    <td class="px-6 py-4 font-semibold text-neutral-100">{{ formatCurrency(expense.value) }}</td>
                    <td class="px-6 py-4">
                      <span :class="getStatusColor(expense.status)" class="px-2 py-1 rounded-full text-xs font-medium">
                        {{ formatStatus(expense.status) }}
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Faturas Pendentes -->
        <div class="bg-neutral-800 rounded-lg overflow-hidden border border-neutral-700">
          <div class="p-6 border-b border-neutral-700">
            <h3 class="text-lg font-semibold text-neutral-100">
              Faturas Pendentes de Pagamento
              <span v-if="pendingInvoices.length > 0" class="ml-2 text-red-500 text-lg font-bold">
                ({{ pendingInvoices.length }})
              </span>
            </h3>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-neutral-900 border-b border-neutral-700">
                <tr>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Cliente</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Total</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Pago</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Pendente</th>
                  <th class="px-6 py-3 text-left font-medium text-neutral-100">Vencimento</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-neutral-700">
                <tr v-for="invoice in pendingInvoices" :key="invoice.id" class="hover:bg-neutral-700" :class="invoice.days_overdue > 0 ? 'bg-red-900 bg-opacity-20' : ''">
                  <td class="px-6 py-4">
                    <a :href="`/admin/invoices/${invoice.hash}/edit`" class="text-blue-500 hover:text-blue-400 font-medium">
                      {{ invoice.client }}
                    </a>
                  </td>
                  <td class="px-6 py-4 font-semibold text-neutral-100">{{ formatCurrency(invoice.total) }}</td>
                  <td class="px-6 py-4 text-green-500 font-semibold">{{ formatCurrency(invoice.paid) }}</td>
                  <td class="px-6 py-4 text-red-500 font-semibold">{{ formatCurrency(invoice.pending) }}</td>
                  <td class="px-6 py-4">
                    <div>
                      <p class="font-medium text-neutral-100">{{ invoice.due_date }}</p>
                      <p v-if="invoice.days_overdue > 0" class="text-red-500 text-xs font-semibold">
                        Atrasado {{ invoice.days_overdue }}d
                      </p>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import ECharts from '@/Components/ECharts.vue';
import DateRangePicker from '@/components/DateRangePicker.vue';

const props = defineProps({
  error: String,
  monthlyComparison: Array,
  revenueTrend: Array,
  expenseDistribution: Array,
  topClients: Array,
  topExpenses: Array,
  kpis: Object,
  recentInvoices: Array,
  recentExpenses: Array,
  pendingInvoices: Array,
  leadConversion: Object,
  cashFlow: Array,
  yearComparison: Array,
  filters: Object,
});

const filters = ref({
  start_date: props.filters.start_date,
  end_date: props.filters.end_date,
});

const activeFilter = ref('custom');

// Função para converter datas para formato ISO
const formatDateToISO = (date) => {
  if (!date) return null;
  return new Date(date).toISOString().split('T')[0];
};

// Função para obter data de hoje
const getToday = () => new Date();

// Função para obter primeiro dia da semana
const getWeekStart = () => {
  const now = new Date();
  const day = now.getDay();
  const diff = now.getDate() - day + (day === 0 ? -6 : 1);
  return new Date(now.setDate(diff));
};

// Função para obter primeiro dia do mês
const getMonthStart = () => {
  const now = new Date();
  return new Date(now.getFullYear(), now.getMonth(), 1);
};

// Função para obter primeiro dia do bimestre
const getBimonthlyStart = () => {
  const now = new Date();
  const month = now.getMonth();
  const bimonthStart = Math.floor(month / 2) * 2;
  return new Date(now.getFullYear(), bimonthStart, 1);
};

// Função para obter primeiro dia do trimestre
const getQuarterStart = () => {
  const now = new Date();
  const quarter = Math.floor(now.getMonth() / 3);
  return new Date(now.getFullYear(), quarter * 3, 1);
};

// Função para obter primeiro dia do ano
const getYearStart = () => {
  const now = new Date();
  return new Date(now.getFullYear(), 0, 1);
};

// Função para definir filtro de data
const setDateFilter = (filter) => {
  activeFilter.value = filter;
  const today = getToday();
  let startDate, endDate;

  switch (filter) {
    case 'today':
      startDate = today;
      endDate = today;
      break;
    case 'week':
      startDate = getWeekStart();
      endDate = today;
      break;
    case 'month':
      startDate = getMonthStart();
      endDate = today;
      break;
    case 'bimonthly':
      startDate = getBimonthlyStart();
      endDate = today;
      break;
    case 'quarter':
      startDate = getQuarterStart();
      endDate = today;
      break;
    case 'year':
      startDate = getYearStart();
      endDate = today;
      break;
    case 'custom':
      // Para custom, mantém as datas atuais
      return;
  }

  filters.value.start_date = formatDateToISO(startDate);
  filters.value.end_date = formatDateToISO(endDate);
  applyFilters();
};

// Atualizar filters quando os props mudam (após filtrar)
watch(() => props.filters, (newFilters) => {
  filters.value.start_date = newFilters.start_date;
  filters.value.end_date = newFilters.end_date;
}, { deep: true });

// Recarregar gráficos quando os dados principais mudam
watch(() => [props.monthlyComparison, props.revenueTrend, props.cashFlow], () => {
  // Forçar recálculo dos gráficos
  if (monthlyChart.value) monthlyChart.value.resizeObserver?.checkSize();
  if (trendChart.value) trendChart.value.resizeObserver?.checkSize();
  if (cashFlowChart.value) cashFlowChart.value.resizeObserver?.checkSize();
}, { deep: true });

const monthlyChart = ref(null);
const trendChart = ref(null);
const cashFlowChart = ref(null);
const expenseChart = ref(null);
const topClientsChart = ref(null);

// Opções dos gráficos
const monthlyChartOption = computed(() => ({
  color: ['#10B981', '#EF4444', '#3B82F6'],
  tooltip: {
    trigger: 'axis',
    axisPointer: { type: 'cross' },
  },
  grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
  xAxis: {
    type: 'category',
    data: props.monthlyComparison.map(m => m.month),
    boundaryGap: false,
  },
  yAxis: { type: 'value' },
  series: [
    {
      name: 'Receita',
      data: props.monthlyComparison.map(m => m.revenue),
      type: 'bar',
      itemStyle: { color: '#10B981' },
    },
    {
      name: 'Despesa',
      data: props.monthlyComparison.map(m => m.expense),
      type: 'bar',
      itemStyle: { color: '#EF4444' },
    },
    {
      name: 'Margem',
      data: props.monthlyComparison.map(m => m.margin),
      type: 'line',
      itemStyle: { color: '#3B82F6' },
      smooth: true,
    },
  ],
}));

const trendChartOption = computed(() => ({
  color: ['#10B981', '#EF4444', '#3B82F6'],
  tooltip: { trigger: 'axis' },
  grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
  xAxis: {
    type: 'category',
    data: props.revenueTrend.map(t => t.date),
    boundaryGap: false,
  },
  yAxis: { type: 'value' },
  series: [
    {
      name: 'Receita',
      data: props.revenueTrend.map(t => t.revenue),
      type: 'line',
      smooth: true,
      areaStyle: { color: 'rgba(16, 185, 129, 0.2)' },
      itemStyle: { color: '#10B981' },
    },
    {
      name: 'Despesa',
      data: props.revenueTrend.map(t => t.expense),
      type: 'line',
      smooth: true,
      areaStyle: { color: 'rgba(239, 68, 68, 0.2)' },
      itemStyle: { color: '#EF4444' },
    },
    {
      name: 'Lucro',
      data: props.revenueTrend.map(t => t.profit),
      type: 'line',
      smooth: true,
      itemStyle: { color: '#3B82F6' },
    },
  ],
}));

const cashFlowChartOption = computed(() => ({
  color: ['#10B981', '#EF4444'],
  tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
  grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
  xAxis: {
    type: 'category',
    data: props.cashFlow.map(c => c.month),
  },
  yAxis: { type: 'value' },
  series: [
    {
      name: 'Receita',
      data: props.cashFlow.map(c => c.revenue),
      type: 'bar',
      itemStyle: { color: '#10B981' },
    },
    {
      name: 'Despesa',
      data: props.cashFlow.map(c => c.expense),
      type: 'bar',
      itemStyle: { color: '#EF4444' },
    },
  ],
}));

const expenseChartOption = computed(() => {
  const data = props.expenseDistribution;
  return {
    color: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899'],
    tooltip: { trigger: 'item' },
    series: [
      {
        type: 'pie',
        radius: '75%',
        data: data.map(d => ({ name: d.name, value: d.value })),
        emphasis: {
          itemStyle: {
            shadowBlur: 10,
            shadowOffsetX: 0,
            shadowColor: 'rgba(0, 0, 0, 0.5)',
          },
        },
      },
    ],
  };
});

const topClientsChartOption = computed(() => ({
  color: ['#3B82F6'],
  tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
  grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
  xAxis: { type: 'value' },
  yAxis: {
    type: 'category',
    data: props.topClients.map(c => c.client.substring(0, 15)),
  },
  series: [
    {
      name: 'Faturamento',
      data: props.topClients.map(c => c.total),
      type: 'bar',
      itemStyle: { color: '#3B82F6' },
    },
  ],
}));

const yearComparisonChartOption = computed(() => {
  if (!props.yearComparison || props.yearComparison.length === 0) {
    return {};
  }

  return {
    color: ['#10B981', '#EF4444', '#3B82F6'],
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
    },
    grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
    xAxis: {
      type: 'category',
      data: props.yearComparison.map(y => y.year.toString()),
      boundaryGap: true,
    },
    yAxis: { type: 'value' },
    series: [
      {
        name: 'Receita',
        data: props.yearComparison.map(y => y.revenue),
        type: 'bar',
        itemStyle: { color: '#10B981' },
      },
      {
        name: 'Despesa',
        data: props.yearComparison.map(y => y.expense),
        type: 'bar',
        itemStyle: { color: '#EF4444' },
      },
      {
        name: 'Ganho Líquido',
        data: props.yearComparison.map(y => y.profit),
        type: 'line',
        smooth: true,
        itemStyle: { color: '#3B82F6' },
        yAxisIndex: 0,
      },
    ],
  };
});

const applyFilters = () => {
  if (!filters.value.start_date || !filters.value.end_date) {
    console.error('Datas inválidas:', filters.value);
    return;
  }

  console.log('Aplicando filtros:', {
    start_date: filters.value.start_date,
    end_date: filters.value.end_date,
    activeFilter: activeFilter.value,
  });
  
  router.get(route('admin.reports.index'), {
    start_date: filters.value.start_date,
    end_date: filters.value.end_date,
  }, {
    preserveScroll: false,
    replace: false,
    onSuccess: () => {
      // Aguarda um pouco para os componentes atualizarem
      setTimeout(() => {
        if (monthlyChart.value?.chart) monthlyChart.value.chart.resize();
        if (trendChart.value?.chart) trendChart.value.chart.resize();
        if (cashFlowChart.value?.chart) cashFlowChart.value.chart.resize();
        if (expenseChart.value?.chart) expenseChart.value.chart.resize();
        if (topClientsChart.value?.chart) topClientsChart.value.chart.resize();
      }, 100);
    },
  });
};

const formatCurrency = (value) => {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    minimumFractionDigits: 2,
  }).format(value || 0);
};

const formatStatus = (status) => {
  const statuses = {
    pending: 'Pendente',
    partially_paid: 'Parcialmente Paga',
    paid: 'Paga',
    overdue: 'Vencida',
    rejected: 'Rejeitada',
    approved: 'Aprovado',
    pending_approval: 'Aguardando Aprovação',
  };
  return statuses[status] || status;
};

const getStatusColor = (status) => {
  const colors = {
    pending: 'bg-yellow-100 text-yellow-800',
    partially_paid: 'bg-blue-100 text-blue-800',
    paid: 'bg-green-100 text-green-800',
    overdue: 'bg-red-100 text-red-800',
    rejected: 'bg-red-100 text-red-800',
    approved: 'bg-green-100 text-green-800',
    pending_approval: 'bg-yellow-100 text-yellow-800',
  };
  return colors[status] || 'bg-gray-100 text-gray-800';
};

// Sincronizar filtros quando os props mudam
watch(() => props.filters, (newFilters) => {
  filters.value.start_date = newFilters.start_date;
  filters.value.end_date = newFilters.end_date;
}, { deep: true });

// Monitorar mudanças nos dados dos gráficos
watch(() => [props.monthlyComparison, props.revenueTrend, props.cashFlow, props.expenseDistribution, props.topClients, props.yearComparison], () => {
  // Força redimensionamento dos gráficos
  setTimeout(() => {
    if (monthlyChart.value?.chart) {
      monthlyChart.value.chart.setOption(monthlyChartOption.value);
      monthlyChart.value.chart.resize();
    }
    if (trendChart.value?.chart) {
      trendChart.value.chart.setOption(trendChartOption.value);
      trendChart.value.chart.resize();
    }
    if (cashFlowChart.value?.chart) {
      cashFlowChart.value.chart.setOption(cashFlowChartOption.value);
      cashFlowChart.value.chart.resize();
    }
    if (expenseChart.value?.chart) {
      expenseChart.value.chart.setOption(expenseChartOption.value);
      expenseChart.value.chart.resize();
    }
    if (topClientsChart.value?.chart) {
      topClientsChart.value.chart.setOption(topClientsChartOption.value);
      topClientsChart.value.chart.resize();
    }
    if (yearComparisonChart.value?.chart) {
      yearComparisonChart.value.chart.setOption(yearComparisonChartOption.value);
      yearComparisonChart.value.chart.resize();
    }
  }, 100);
}, { deep: true });
</script>
