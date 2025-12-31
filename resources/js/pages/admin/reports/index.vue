<template>
  <AppLayout>
    <Head title="Relatórios" />

    <section class="p-4 md:p-6">
      <h1 class="text-2xl font-bold text-neutral-100 mb-6">Relatórios Financeiros</h1>

      <FinancialReports 
        v-if="showReports"
        :monthlyComparison="monthlyComparison"
        :revenueTrend="revenueTrend"
        :expenseDistribution="expenseDistribution"
        :topClients="topClients"
        :topExpenses="topExpenses"
        :kpis="kpis"
        :recentInvoices="recentInvoices"
        :recentExpenses="recentExpenses"
        :pendingInvoices="pendingInvoices"
        :leadConversion="leadConversion"
        :cashFlow="cashFlow"
        :yearComparison="yearComparison"
        :filters="filters"
        :error="error"
      />
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import FinancialReports from './FinancialReports.vue'
import { Head } from '@inertiajs/vue3'

defineProps({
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
  error: String,
});

const showReports = true;
</script>
