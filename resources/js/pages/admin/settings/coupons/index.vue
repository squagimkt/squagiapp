<template>
  <AppLayout>
    <Head title="Cupons" />

    <section class="p-4 md:p-6 max-w-4xl">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Cupons</h1>

      <form @submit.prevent="createCoupon" class="space-y-3 bg-neutral-900 p-4 rounded border border-neutral-800">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Código</label>
            <input v-model="form.code" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required maxlength="64" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Tipo</label>
            <select v-model="form.type" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
              <option value="percent">Percentual</option>
              <option value="fixed">Valor fixo</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Valor</label>
            <input v-model="form.value" type="number" step="0.01" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" required />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Ativo</label>
            <select v-model="form.active" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
              <option :value="true">Sim</option>
              <option :value="false">Não</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div>
            <label class="block text-sm text-neutral-300">Data início</label>
            <input v-model="form.start_date" type="date" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" />
          </div>
          <div>
            <label class="block text-sm text-neutral-300">Data fim</label>
            <input v-model="form.end_date" type="date" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" />
          </div>
        </div>

        <div class="flex gap-2">
          <button type="submit" class="px-4 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 cursor-pointer">Adicionar</button>
          <button type="button" @click="resetForm" class="px-4 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Limpar</button>
        </div>
      </form>

      <div class="mt-6 overflow-hidden rounded-md border border-neutral-700">
        <table class="min-w-full divide-y divide-neutral-700">
          <thead class="bg-neutral-800 text-neutral-200">
            <tr>
              <th class="px-4 py-3 text-left">Código</th>
              <th class="px-4 py-3 text-left">Tipo / Valor</th>
              <th class="px-4 py-3 text-left">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
            <tr v-for="c in items" :key="c.id" class="hover:bg-neutral-800">
              <td class="px-4 py-3">{{ c.code }}</td>
              <td class="px-4 py-3 text-neutral-300">{{ c.type }} — {{ c.value }}</td>
              <td class="px-4 py-3 space-x-2">
                <button @click="askDelete(c)" class="px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700 cursor-pointer">Excluir</button>
              </td>
            </tr>
            <tr v-if="!items.length">
              <td colspan="3" class="px-4 py-4 text-neutral-400">Nenhum cupom cadastrado.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="w-full max-w-md bg-neutral-900 p-4 rounded" v-click-outside="closeDeleteModal">
          <div class="flex items-center justify-between mb-3">
            <div class="text-lg font-bold">Excluir cupom</div>
            <button @click="closeDeleteModal" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
          </div>
          <div class="text-neutral-200">
            Tem certeza que deseja excluir o cupom <span class="font-semibold">{{ deleteTarget?.code }}</span>?
          </div>
          <div class="mt-4 flex justify-end gap-2">
            <button @click="closeDeleteModal" class="px-3 py-2 bg-neutral-700 rounded text-white hover:bg-neutral-600 cursor-pointer">Cancelar</button>
            <button @click="performDelete" class="px-3 py-2 bg-red-600 rounded text-white hover:bg-red-700 cursor-pointer">Excluir</button>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'
import { ref, reactive, onMounted } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const items = ref<any[]>([])
const form = reactive<any>({ code: '', type: 'percent', value: null, start_date: null, end_date: null, active: true })

function resetForm() { form.code = ''; form.type = 'percent'; form.value = null; form.start_date = null; form.end_date = null; form.active = true }

async function reload() {
  try {
    const res = await fetch('/admin/coupons/json', { headers: { Accept: 'application/json' } })
    items.value = await res.json()
  } catch (e) { console.error(e) }
}

async function createCoupon() {
  if (!form.code) return
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const res = await fetch('/admin/coupons', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body: JSON.stringify(form) })
    const data = await res.json().catch(() => null)
    if (res.ok) { toast.success('Cupom criado'); resetForm(); await reload() } else { toast.error(data?.message || 'Erro ao criar cupom') }
  } catch (e) { console.error(e); toast.error('Erro ao criar cupom') }
}

const showDeleteModal = ref(false)
const deleteTarget = ref<any | null>(null)
function askDelete(t: any) { deleteTarget.value = t; showDeleteModal.value = true }
function closeDeleteModal() { showDeleteModal.value = false; deleteTarget.value = null }

async function performDelete() {
  if (!deleteTarget.value) return
  const id = deleteTarget.value.id
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  try {
    const res = await fetch(`/admin/coupons/${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } })
    if (res.ok) { toast.success('Cupom excluído'); closeDeleteModal(); await reload() } else { const data = await res.json().catch(() => null); toast.error(data?.message || 'Não foi possível excluir o cupom') }
  } catch (e) { console.error(e); toast.error('Não foi possível excluir o cupom') }
}

onMounted(() => { reload() })
</script>
