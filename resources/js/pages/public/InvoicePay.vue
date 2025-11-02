<template>
  <AppLayout>
    <Head :title="`Fatura ${invoice.hash}`" />

    <section class="p-6 max-w-3xl mx-auto">
      <h1 class="text-2xl font-bold mb-4">Fatura #{{ invoice.hash }}</h1>

      <div class="bg-neutral-900 p-4 rounded mb-4">
        <div>Empresa: {{ invoice.company?.name || '—' }}</div>
        <div>Cliente: {{ invoice.clientCompany ? invoice.clientCompany.name : '—' }}</div>
        <div>Vencimento: {{ invoice.duedate || '—' }}</div>
        <div class="mt-2">Total: {{ format(invoice.total) }}</div>
      </div>

      <div class="bg-neutral-900 p-4 rounded mb-4">
        <h2 class="font-semibold mb-2">Itens</h2>
        <ul>
          <li v-for="it in invoice.items" :key="it.id" class="py-1 border-b border-neutral-800">
            {{ it.name }} — {{ it.qty }} x {{ format(it.unit_value) }}
          </li>
        </ul>
      </div>

      <div class="bg-neutral-900 p-4 rounded">
        <h2 class="font-semibold mb-2">Pagar</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <input v-model.number="payload.value" type="number" step="0.01" class="p-2 bg-neutral-800 rounded" placeholder="Valor a pagar" />
          <input v-model="payload.payer_company_id" type="number" class="p-2 bg-neutral-800 rounded" placeholder="Empresa pagadora (opcional)" />
        </div>
        <div class="mt-3 flex gap-2">
          <button @click.prevent="pay" :disabled="processing" class="px-4 py-2 bg-green-600 text-white rounded">Pagar (sandbox)</button>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'
import { ref, reactive } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const props = defineProps(['invoice'])
const invoice = props.invoice

const processing = ref(false)
const payload = reactive({ value: Number(invoice.total) || 0, payer_company_id: null as number | null })

function format(v: number) {
  if (v === null || v === undefined) return '0,00'
  return Number(v).toFixed(2).replace('.', ',')
}

async function pay() {
  if (!payload.value || Number(payload.value) <= 0) {
    toast.error('Informe um valor válido')
    return
  }
  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const body = { value: payload.value, payer_company_id: payload.payer_company_id }
    const res = await fetch(`/invoices/${invoice.hash}/pay`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' },
      body: JSON.stringify(body),
    })
    const json = await res.json().catch(() => null)
    if (res.ok && json && json.success) {
      toast.success('Pagamento simulado iniciado')
      window.location.reload()
    } else {
      toast.error(json?.message || 'Erro ao iniciar pagamento')
    }
  } catch (e) {
    console.error(e)
    toast.error('Erro ao iniciar pagamento')
  } finally {
    processing.value = false
  }
}
</script>

