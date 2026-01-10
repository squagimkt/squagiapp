<template>
  <AppLayout>
    <Head :title="`Aceitar Orçamento #${estimate.id}`" />

    <section class="p-4 md:p-6 max-w-2xl">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Aceitar Orçamento #{{ estimate.id }}</h1>
        <button @click="goBack" class="px-3 py-2 bg-neutral-700 text-white rounded">Voltar</button>
      </div>

      <div class="bg-neutral-800 p-6 rounded-lg">
        <h2 class="text-lg font-semibold text-neutral-100 mb-4">Dados do Cliente</h2>
        
        <form @submit.prevent="submitForm" class="space-y-4">
          <!-- Nome Completo -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-1">Nome Completo</label>
            <input 
              v-model="form.name" 
              type="text" 
              required
              class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100"
              placeholder="Nome completo do cliente"
            />
          </div>

          <!-- Email -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-1">Email</label>
            <input 
              v-model="form.email" 
              type="email" 
              required
              class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100"
              placeholder="email@exemplo.com"
            />
          </div>

          <!-- Telefone -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-1">Telefone</label>
            <input 
              v-model="form.phone" 
              type="tel"
              class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100"
              placeholder="(11) 99999-9999"
            />
          </div>

          <!-- Document (CPF) -->
          <div>
            <label class="block text-sm font-medium text-neutral-300 mb-1">CPF</label>
            <input 
              v-model="form.document" 
              type="text"
              class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100"
              placeholder="000.000.000-00"
            />
          </div>

          <!-- Buttons -->
          <div class="flex gap-3 pt-4">
            <button 
              type="submit" 
              :disabled="processing"
              class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 disabled:opacity-50"
            >
              {{ processing ? 'Processando...' : 'Aceitar e Gerar Fatura' }}
            </button>
            <button 
              type="button" 
              @click="goBack"
              class="px-4 py-2 bg-neutral-700 text-white rounded hover:bg-neutral-600"
            >
              Cancelar
            </button>
          </div>
        </form>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { defineAsyncComponent, ref } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const page = usePage()
const props = page.props as any
const estimate = props.estimate || {}
const lead = props.lead || {}
const toast = useToast()

const processing = ref(false)

const form = ref({
  name: lead?.first_name && lead?.last_name ? `${lead.first_name} ${lead.last_name}` : '',
  email: lead?.email || '',
  phone: lead?.phone || '',
  document: lead?.document || ''
})

function goBack() {
  router.visit(`/admin/estimates/${estimate.id}`)
}

async function submitForm() {
  if (processing.value) return
  processing.value = true

  try {
    const response = await fetch(`/admin/estimates/${estimate.id}/accept-with-data`, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(form.value)
    })

    const data = await response.json()

    if (response.ok && data.invoice_id) {
      toast.success('Orçamento aceito e fatura gerada!')
      // Redireciona para a fatura
      setTimeout(() => {
        window.location.href = `/admin/invoices/${data.invoice_id}/edit`
      }, 500)
    } else {
      toast.error(data.message || 'Erro ao aceitar orçamento')
    }
  } catch (error: any) {
    toast.error('Erro ao processar: ' + error.message)
  } finally {
    processing.value = false
  }
}
</script>
