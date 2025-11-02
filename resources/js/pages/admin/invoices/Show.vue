<template>
  <AppLayout>
    <Head :title="`Fatura ${invoice.hash}`" />
    <section class="p-4 max-w-3xl">
      <h1 class="text-2xl font-bold">Fatura {{ invoice.hash }}</h1>
      <div class="mt-4 bg-neutral-900 p-4 rounded">
        <div>Emissor: {{ invoice.company?.name }}</div>
        <div>Cliente: {{ invoice.clientCompany?.name || '—' }}</div>
        <div>Total: R$ {{ invoice.total }}</div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'
const props = defineProps(['invoice'])
</script>
