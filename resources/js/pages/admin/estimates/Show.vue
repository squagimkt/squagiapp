<template>
  <AppLayout>
    <Head :title="`Orçamento #${estimate.id}`" />

    <section class="p-4 md:p-6 max-w-4xl">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Orçamento #{{ estimate.id }}</h1>
        <div class="flex gap-2">
          <a :href="`/estimates/${estimate.hash}`" target="_blank" class="px-3 py-2 bg-white rounded">Ver público</a>
          <button @click="goToEdit" class="px-3 py-2 bg-blue-600 text-white rounded">Editar</button>
          <!-- Botão Aceitar ou Fatura -->
          <template v-if="estimate.invoice_id || isAcceptedStatus(estimate.status)">
            <button @click.prevent="goToInvoice" :disabled="processing" class="px-3 py-2 bg-green-600 text-white rounded">
              {{ processing ? 'Processando...' : 'Fatura' }}
            </button>
          </template>
          <template v-else>
            <button @click.prevent="acceptEstimate" :disabled="processing" class="px-3 py-2 bg-green-600 text-white rounded">
              {{ processing ? 'Processando...' : 'Aceitar' }}
            </button>
          </template>
        </div>
      </div>

      <div class="bg-neutral-800 p-4 rounded-lg space-y-3">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <div class="text-sm text-neutral-400">Status</div>
            <div class="text-neutral-100 font-semibold">{{ translateStatus(estimate.status) }}</div>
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
import { defineAsyncComponent, ref } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const page = usePage()
const props = page.props as any
const estimate = props.estimate || {}

function goToEdit(){ if (estimate && estimate.id) router.visit(`/admin/estimates/${estimate.id}/edit`) }
function formatCurrency(v:any){ try { return new Intl.NumberFormat('pt-BR',{ style:'currency', currency:'BRL' }).format(Number(v||0)) } catch(e){ return String(v) } }

// Traduzir status para português (aceita variantes em inglês/português e espaços)
function translateStatus(status: any): string {
  if (!status && status !== 0) return '-'
  const s = String(status).trim().toLowerCase()
  const translations: Record<string, string> = {
    'pending': 'Pendente',
    'pendente': 'Pendente',
    'accepted': 'Aceito',
    'aceito': 'Aceito',
    'rejected': 'Recusado',
    'recusado': 'Recusado',
    'expired': 'Expirado',
    'expirado': 'Expirado'
  }
  return translations[s] || String(status)
}

// Verifica se status é 'accepted' (aceito) em inglês ou português
function isAcceptedStatus(status: any): boolean {
  if (!status && status !== 0) return false
  const s = String(status).trim().toLowerCase()
  return s === 'accepted' || s === 'aceito'
}

// Aceitar orçamento: converter em fatura ou abrir formulário se for lead
const processing = ref(false)

async function acceptEstimate() {
  if (!estimate.id) return
  if (processing.value) return
  processing.value = true
  try {
    // Debug log para verificar os valores
    console.log('=== DEBUG ACCEPT ===')
    console.log('estimate.company_id:', estimate.company_id)
    console.log('estimate.lead_id:', estimate.lead_id)
    console.log('estimate.company:', estimate.company)
    console.log('estimate.lead:', estimate.lead)
    
    // Verifica se é um lead (não tem company_id E tem lead_id)
    if (!estimate.company_id && estimate.lead_id) {
      console.log('→ LEAD DETECTED: Abrindo formulário')
      // É um lead, abre formulário de aceitar com dados
      router.visit(`/admin/estimates/${estimate.id}/accept-form`)
      return
    }

    console.log('→ EMPRESA DETECTED: Gerando fatura automaticamente')
    // É uma empresa, gera fatura automaticamente
    const response = await fetch(`/admin/estimates/${estimate.id}/generate-invoice`, { 
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        'Content-Type': 'application/json'
      }
    })
    const data = await response.json()
    if (data && data.invoice_id) {
      // Atualiza o objeto local para que o botão mude para "Fatura"
      estimate.invoice_id = data.invoice_id
      estimate.invoice_hash = data.invoice_hash || null
      if (data.status) estimate.status = data.status
      // Redireciona para a fatura
      window.location.href = `/admin/invoices/${data.invoice_id}/edit`
      return
    }
  } catch (e) {
    alert('Erro ao aceitar orçamento.')
  } finally {
    processing.value = false
  }
}

// Ir para fatura. Se não existir, tenta gerar via endpoint admin e então redireciona.
async function goToInvoice() {
  if (processing.value) return
  processing.value = true
  
  
  try {
    // Prioriza `invoice.hash` e `invoice_hash` primeiro
    const invoiceHash = (estimate.invoice && estimate.invoice.hash) || estimate.invoice_hash || null
    if (invoiceHash) {
      
      window.location.href = `/invoices/${invoiceHash}`
      return
    }

    // Se tem invoice_id, tenta obter o hash pela API
    const invoiceId = estimate.invoice_id || null
    if (invoiceId) {
      
      try {
        const res = await fetch(`/api/invoices/${invoiceId}/hash`)
        const json = await res.json().catch(() => null)
        
        if (res.ok && json && json.invoice_hash) {
          window.location.href = `/invoices/${json.invoice_hash}`
          return
        }
        
        // Se API falhar mas temos invoice_id, tenta redirecionar diretamente com invoice_id
        if (invoiceId && !isNaN(invoiceId)) {
          window.location.href = `/invoices/${invoiceId}`
          return
        }
      } catch (e) {
        // Fallback: tentar redirecionar com invoice_id mesmo que não seja um UUID
        if (invoiceId) {
          
          window.location.href = `/invoices/${invoiceId}`
          return
        }
      }

      // Se não conseguir obter hash, avisar o usuário
      
      alert('Fatura não disponível publicamente. Atualize a página ou contate o suporte.')
      processing.value = false
      return
    }

    // Se status é accepted (aceito) mas não existe fatura, solicita geração de fatura pelo backend
    if (isAcceptedStatus(estimate.status) && estimate.id) {
      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      const res = await fetch(`/admin/estimates/${estimate.id}/generate-invoice`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, Accept: 'application/json' },
        body: JSON.stringify({})
      })
      const json = await res.json().catch(() => null)
      
      if (res.ok && json && (json.invoice_id || json.invoice_hash)) {
        estimate.invoice_id = json.invoice_id || estimate.invoice_id
        estimate.invoice_hash = json.invoice_hash || estimate.invoice_hash
        
        // Se backend retornou hash público, redireciona
        const newInvoiceHash = json.invoice_hash || estimate.invoice_hash || (estimate.invoice && estimate.invoice.hash) || null
        if (newInvoiceHash) {
          window.location.href = `/invoices/${newInvoiceHash}`
          return
        }

        alert('Fatura criada, mas hash público não foi retornado.')
        processing.value = false
        return
      }
    }

    // Se chegou aqui, não há fatura e não foi possível gerar
    
    alert('Fatura não disponível. Atualize a página ou contate o suporte.')
  } catch (e) {
    
    alert('Erro ao acessar a fatura.')
  } finally {
    processing.value = false
  }
}
</script>
