<template>
  <AppLayout>
    <Head title="Relatórios" />

    <section class="p-4 md:p-6">
      <h1 class="text-2xl font-bold text-neutral-100 mb-6">Relatórios Financeiros</h1>

      <div class="bg-neutral-800 p-8 rounded-lg text-center">
        <div class="text-neutral-400 mb-4">
          <svg class="w-24 h-24 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
          </svg>
        </div>
        <h2 class="text-xl font-semibold text-neutral-100 mb-2">Relatórios em Desenvolvimento</h2>
        <p class="text-neutral-400">
          Esta seção está sendo desenvolvida e em breve terá relatórios detalhados de despesas, receitas e análises financeiras.
        </p>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'
</script>
