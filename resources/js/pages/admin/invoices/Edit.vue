<template>
  <AppLayout>
    <Head title="Editar Fatura" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Editar Fatura #{{ invoice.id }}</h1>
        <div class="flex gap-3">
          <button @click="goBack" class="px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-white rounded">Voltar</button>
          <button @click="submit" :disabled="processing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded">Salvar</button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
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

          <div class="bg-neutral-800 p-4 rounded-lg">
            <label class="block text-sm text-neutral-300 mb-2">Notas</label>
            <textarea v-model="form.clientnote" rows="4" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"></textarea>
            <p class="text-sm text-neutral-400 mt-2">Notas do cliente</p>
            <textarea v-model="form.adminnote" rows="3" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 mt-2"></textarea>
            <p class="text-sm text-neutral-400 mt-2">Notas internas</p>
          </div>
        </div>

        <div class="space-y-6">
          <InvoiceTotals :subtotal="totals.subtotal" :totalTax="totals.totalTax" :total="totals.total" />

          <div class="bg-neutral-800 p-4 rounded-lg">
            <label class="block text-sm text-neutral-300 mb-2">Status</label>
            <select v-model="form.status" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
              <option value="Pendente">Pendente</option>
              <option value="Pago">Pago</option>
              <option value="Cancelado">Cancelado</option>
            </select>
          </div>
          <div class="bg-neutral-800 p-4 rounded-lg">
            <label class="block text-sm text-neutral-300 mb-2">Registrar pagamento</label>
            <input v-model.number="payment.value" type="number" step="0.01" placeholder="Valor" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 mb-2" />
            <input v-model="payment.payer_company_id" type="number" placeholder="Empresa pagadora (opcional)" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 mb-2" />
            <input v-model="payment.transactionid" type="text" placeholder="Transaction ID (opcional)" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 mb-2" />
            <div class="flex gap-2">
              <button @click.prevent="submitPayment" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded">Registrar</button>
              <button @click.prevent="openPayments" class="px-3 py-2 bg-neutral-700 hover:bg-neutral-600 text-white rounded">Ver pagamentos</button>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { ref, reactive, computed } from 'vue'
import ItemRow from '@/components/invoice/ItemRow.vue'
import InvoiceTotals from '@/components/invoice/InvoiceTotals.vue'
import { useToast } from 'vue-toastification'

const page = usePage()
const props: any = page.props.value
const invoice = props.invoice

const toast = useToast()

const processing = ref(false)

const form = reactive({
  clientnote: invoice.clientnote || '',
  adminnote: invoice.adminnote || '',
  status: invoice.status || 'Pendente',
})

const items = ref(invoice.items.map((i: any) => ({
  name: i.name,
  description: i.description,
  qty: Number(i.qty) || 1,
  unit_value: Number(i.unit_value) || 0,
  tax: i.tax || null,
  tax2: i.tax2 || null,
})))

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
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const payload = {
      clientnote: form.clientnote,
      adminnote: form.adminnote,
      status: form.status,
      items: items.value.map((it: any) => ({ ...it })),
    }
    const res = await fetch(`/admin/invoices/${invoice.id}`, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
      body: JSON.stringify(payload),
    })
    if (res.redirected) {
      window.location.href = res.url
      return
    }
    if (res.ok) {
      toast.success('Fatura salva')
    } else {
      toast.error('Erro ao salvar fatura')
    }
  } catch (e) {
    toast.error('Erro ao salvar fatura')
  }
}

function goBack() {
  router.visit('/admin/invoices')
}

const payment = ref({ value: totals.value.total, payer_company_id: null, transactionid: '' })

async function submitPayment() {
  if (!payment.value || Number(payment.value) <= 0) {
    toast.error('Informe um valor válido')
    return
  }
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  const res = await fetch(`/admin/invoices/${invoice.id}/payments`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
    body: JSON.stringify(payment)
  })
  if (res.redirected) {
    window.location.href = res.url
    return
  }
  if (res.ok) {
    toast.success('Pagamento registrado')
    window.location.reload()
  } else {
    toast.error('Erro ao registrar pagamento')
  }
}

function openPayments() {
  router.visit(`/admin/invoices/${invoice.id}/view`)
}
</script>

