<template>
  <div class="p-4 bg-neutral-900 min-h-screen">
    <h1 class="text-2xl font-bold text-white">Test Edit Page</h1>
    <p class="text-white">Invoice ID: {{ invoice?.id || 'N/A' }}</p>
    <p class="text-white">Company ID: {{ invoice?.company_id || 'N/A' }}</p>
    <pre class="text-white text-xs mt-4 bg-neutral-800 p-2 rounded">{{ JSON.stringify(invoice, null, 2) }}</pre>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const invoice = (page.props as any)?.invoice || {}

console.log('Test page - Page props:', page.props)
console.log('Test page - Invoice:', invoice)
</script>