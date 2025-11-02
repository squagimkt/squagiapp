<template>
  <AppLayout>
    <Head title="Criar Fatura" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Nova Fatura</h1>
        <div>
          <button @click="submit" :disabled="processing" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded">Criar</button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <label class="block text-sm text-neutral-300 mb-2">Empresa emissora</label>
            <input v-model="form.company_id" type="number" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
          </div>

          <div class="bg-neutral-800 p-4 rounded-lg">
            <label class="block text-sm text-neutral-300 mb-2">Itens</label>
            <div class="space-y-2">
              <div v-for="(it, idx) in items" :key="idx" class="bg-neutral-900 p-2 rounded">
                <ItemRow :item="it" @update="(v) => updateItem(idx, v)" @remove="() => removeItem(idx)" />
              </div>
              <div class="mt-2">
                <button @click.prevent="addItem" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded">Adicionar item</button>
              </div>
            </div>
          </div>
        </div>

        <div class="space-y-6">
          <InvoiceTotals :subtotal="totals.subtotal" :totalTax="totals.totalTax" :total="totals.total" />

          <div class="bg-neutral-800 p-4 rounded-lg">
            <label class="block text-sm text-neutral-300 mb-2">Tipo</label>
            <input v-model="form.type" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { ref, reactive, computed } from 'vue'
import ItemRow from '@/components/invoice/ItemRow.vue'
import InvoiceTotals from '@/components/invoice/InvoiceTotals.vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const processing = ref(false)

const form = reactive({ company_id: null as number | null, type: 'Avulso' })

const items = ref<any[]>([])

function addItem() {
  items.value.push({ name: '', description: '', qty: 1, unit_value: 0.0, tax: null, tax2: null })
}

function updateItem(idx: number, payload: any) {
  items.value[idx] = { ...payload }
}

function removeItem(idx: number) {
  items.value.splice(idx, 1)
}

const totals = computed(() => {
  let subtotal = 0
  let totalTax = 0
  for (const it of items.value) {
    const qty = Number(it.qty) || 0
    const unit = Number(String(it.unit_value).replace(',', '.')) || 0
    const line = qty * unit
    subtotal += line
    if (it.tax) totalTax += line * (Number(it.tax) / 100)
    if (it.tax2) totalTax += line * (Number(it.tax2) / 100)
  }
  const total = subtotal + totalTax
  return { subtotal: Number(subtotal.toFixed(2)), totalTax: Number(totalTax.toFixed(2)), total: Number(total.toFixed(2)) }
})

async function submit() {
  if (!form.company_id) {
    toast.error('Informe a empresa emissora')
    return
  }
  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const payload = {
      company_id: form.company_id,
      type: form.type,
      items: items.value.map(it => ({ ...it })),
    }

    const res = await fetch('/admin/invoices', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
      body: JSON.stringify(payload),
    })

    if (res.redirected) {
      window.location.href = res.url
      return
    }

    if (res.ok) {
      toast.success('Fatura criada')
      const data = await res.json().catch(() => null)
      // if backend returns created id or redirects, we already handled redirect; otherwise go to list
      router.visit('/admin/invoices')
    } else {
      toast.error('Erro ao criar fatura')
    }
  } catch (e) {
    toast.error('Erro ao criar fatura')
  } finally {
    processing.value = false
  }
}
</script>
