<template>
  <AppLayout>
    <Head :title="`Orçamento #${estimate.id}`" />

    <section class="p-4 md:p-6 max-w-4xl">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Orçamento #{{ estimate.id }}</h1>
        <div class="flex gap-2">
          <a :href="`/estimates/${estimate.hash}`" target="_blank" class="px-3 py-2 bg-white rounded">Ver público</a>
          <button @click="goToEdit" class="px-3 py-2 bg-blue-600 text-white rounded">Editar</button>
        </div>
      </div>

      <div class="bg-neutral-800 p-4 rounded-lg space-y-3">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <div class="text-sm text-neutral-400">Status</div>
            <div class="text-neutral-100 font-semibold">{{ estimate.status }}</div>
          </div>
          <div>
            <div class="text-sm text-neutral-400">Total</div>
            <div class="text-neutral-100 font-semibold">{{ formatCurrency(estimate.total) }}</div>
          </div>
        </div>

        <div>
          <div class="text-sm text-neutral-400">Itens</div>
          <ul class="mt-2 space-y-2">
            <li v-for="(it, idx) in estimate.items || []" :key="idx" class="bg-neutral-900 p-3 rounded">
              <div class="flex justify-between">
                <div class="font-medium text-neutral-100">{{ it.name || it.description }}</div>
                <div class="text-neutral-200">{{ it.unit || it.quantity }} x {{ formatCurrency(it.value || it.unit_value) }}</div>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { defineAsyncComponent } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const page = usePage()
const props = page.props as any
const estimate = props.estimate || {}

function goToEdit(){ if (estimate && estimate.id) router.visit(`/admin/estimates/${estimate.id}/edit`) }
function formatCurrency(v:any){ try { return new Intl.NumberFormat('pt-BR',{ style:'currency', currency:'BRL' }).format(Number(v||0)) } catch(e){ return String(v) } }
</script>
