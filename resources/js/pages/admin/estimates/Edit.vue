<template>
  <AppLayout>
    <Head title="Editar Orçamento" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Editar Orçamento</h1>
        <div>
          <button @click="submit" :disabled="processing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded">Salvar</button>
        </div>
      </div>

      <div class="bg-neutral-800 p-4 rounded-lg max-w-3xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Empresa</label>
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
            <label class="block text-sm text-neutral-300">Data de Vencimento</label>
            <input v-model="form.duedate" type="date" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100" />
          </div>
        </div>

        <div class="mt-4">
          <label class="block text-sm text-neutral-300">Itens (JSON)</label>
          <textarea v-model="itemsJson" rows="4" class="w-full mt-1 p-2 rounded bg-neutral-900 text-neutral-100" placeholder='JSON de itens'></textarea>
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
import { defineAsyncComponent } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { reactive, ref, onMounted } from 'vue'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const page = usePage()
const props = page.props as any
const estimate = props.estimate || {}

const processing = ref(false)
const form = reactive({ company_id: estimate.company_id || null, type: estimate.type || 'Orçamento', date: estimate.date || '', duedate: estimate.duedate || '', client_note: estimate.client_note || '' })
const itemsJson = ref(JSON.stringify((estimate.items || []).map((it:any)=>({ name: it.name || it.description || '', unit: it.unit || it.quantity || 1, value: it.value || it.unit_value || 0 })), null, 2))

async function submit(){ processing.value = true; try { const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''; const payload = { ...form, items: JSON.parse(itemsJson.value || '[]') }; const res = await fetch(`/admin/estimates/${estimate.id}`, { method: 'PATCH', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify(payload) }); if (res.redirected) { window.location.href = res.url; return } if (res.ok) { router.visit('/admin/estimates') } else { alert('Erro ao atualizar orçamento') } } catch(e){ alert('Erro ao atualizar orçamento') } processing.value = false }

onMounted(()=>{})
</script>
