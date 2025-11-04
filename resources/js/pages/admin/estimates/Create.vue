<template>
  <AppLayout>
    <Head title="Novo Orçamento" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Novo Orçamento</h1>
        <div class="inline-flex">
          <button @click="submit()" :disabled="processing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded">Criar</button>
        </div>
      </div>

      <!-- Reuse invoice create layout but change due_date -> expiry_date -->
      <div class="bg-neutral-800 p-4 rounded-lg max-w-3xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Empresa emissora</label>
            <input v-model="form.company_id" class="w-full mt-1 p-2 rounded bg-neutral-900 text-neutral-100" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Tipo</label>
            <input v-model="form.type" class="w-full mt-1 p-2 rounded bg-neutral-900 text-neutral-100" />
          </div>
        </div>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Data</label>
            <input v-model="form.date" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Data de Expiração</label>
            <input v-model="form.expiry_date" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100" />
          </div>
        </div>

        <div class="mt-4">
          <label class="block text-sm text-neutral-300">Itens</label>
          <textarea v-model="itemsJson" rows="4" class="w-full mt-1 p-2 rounded bg-neutral-900 text-neutral-100" placeholder='JSON de itens (ex: [{"name":"Serviço","qty":1,"unit_value":100}])'></textarea>
        </div>

        <div class="mt-4">
          <label class="block text-sm text-neutral-300">Nota do Cliente</label>
          <textarea v-model="form.client_note" rows="3" class="w-full mt-1 p-2 rounded bg-neutral-900 text-neutral-100"></textarea>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { reactive, ref } from 'vue'

const processing = ref(false)
const form = reactive({
  company_id: null as number | null,
  type: 'Orçamento',
  date: '',
  expiry_date: '',
  admin_note: '',
  client_note: '',
})

const itemsJson = ref('')

async function submit() {
  processing.value = true
  try {
    const payload = { ...form, items: JSON.parse(itemsJson.value || '[]') }
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch('/admin/estimates', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(payload) })
    if (res.redirected) { window.location.href = res.url; return }
    if (res.ok) {
      router.visit('/admin/estimates')
    } else {
      alert('Erro ao criar orçamento')
    }
  } catch (e) { alert('Erro ao criar orçamento') }
  processing.value = false
}
</script>

<style scoped>
.animate-spin-slow { animation: spin 1s linear 1 }
@keyframes spin { from { transform: rotate(0deg) } to { transform: rotate(180deg) } }
</style>
