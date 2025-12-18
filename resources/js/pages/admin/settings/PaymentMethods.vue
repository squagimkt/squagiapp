<template>
  <AppLayout>
    <Head title="Configuração de Meio de Pagamentos" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Meio de Pagamentos</h1>
      </div>

      <div class="flex gap-6">
        <!-- Menu Lateral -->
        <aside class="w-48 flex-shrink-0">
          <nav class="space-y-2">
            <button
              @click="activeTab = 'general'"
              :class="[
                'w-full px-4 py-3 text-left rounded transition-colors',
                activeTab === 'general'
                  ? 'bg-blue-600 text-white font-semibold'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              ⚙️ Geral
            </button>
            <button
              @click="activeTab = 'mercadopago'"
              :class="[
                'w-full px-4 py-3 text-left rounded transition-colors',
                activeTab === 'mercadopago'
                  ? 'bg-blue-600 text-white font-semibold'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              💳 Mercado Pago
            </button>
            <button
              @click="activeTab = 'asaas'"
              :class="[
                'w-full px-4 py-3 text-left rounded transition-colors',
                activeTab === 'asaas'
                  ? 'bg-blue-600 text-white font-semibold'
                  : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'
              ]"
            >
              🏦 Asaas
            </button>
          </nav>
        </aside>

        <!-- Conteúdo -->
        <main class="flex-1">
          <!-- Aba Geral -->
          <div v-if="activeTab === 'general'" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-xl font-bold text-neutral-100 mb-4">Configurações Gerais</h2>
            <div class="space-y-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Meio de Pagamento Padrão</label>
                <select class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded">
                  <option>Selecione um meio de pagamento</option>
                  <option>Mercado Pago</option>
                  <option>Asaas</option>
                </select>
              </div>
              <div class="pt-4">
                <button class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                  Salvar Configurações
                </button>
              </div>
            </div>
          </div>

          <!-- Aba Mercado Pago -->
          <div v-if="activeTab === 'mercadopago'" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-xl font-bold text-neutral-100 mb-4">Configuração Mercado Pago</h2>
            <div class="space-y-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-2">Access Token</label>
                <input
                  type="password"
                  placeholder="Seu token de acesso do Mercado Pago"
                  class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded"
                />
                <p class="text-xs text-neutral-400 mt-1">
                  Encontre seu token em: <a href="https://www.mercadopago.com.br/developers" target="_blank" class="text-blue-400 hover:underline">Painel do Desenvolvedor</a>
                </p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-2">Public Key</label>
                <input
                  type="text"
                  placeholder="Sua chave pública do Mercado Pago"
                  class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded"
                />
              </div>

              <div class="bg-neutral-700/50 p-4 rounded border border-neutral-600">
                <p class="text-sm text-neutral-300">
                  <strong>Status:</strong>
                  <span class="inline-block ml-2 px-2 py-1 bg-red-500/20 text-red-300 rounded text-xs">
                    ❌ Não Configurado
                  </span>
                </p>
              </div>

              <div class="pt-4 flex gap-2">
                <button class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                  Salvar Configurações
                </button>
                <button class="px-4 py-2 bg-neutral-700 text-neutral-100 rounded hover:bg-neutral-600">
                  Testar Conexão
                </button>
              </div>
            </div>
          </div>

          <!-- Aba Asaas -->
          <div v-if="activeTab === 'asaas'" class="bg-neutral-800 rounded-lg p-6">
            <h2 class="text-xl font-bold text-neutral-100 mb-4">Configuração Asaas</h2>
            <div class="space-y-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-2">API Key</label>
                <input
                  type="password"
                  placeholder="Sua chave de API do Asaas"
                  class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded"
                />
                <p class="text-xs text-neutral-400 mt-1">
                  Encontre sua chave em: <a href="https://app.asaas.com/settings/account" target="_blank" class="text-blue-400 hover:underline">Configurações da Conta</a>
                </p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-2">Webhook URL</label>
                <div class="bg-neutral-700/50 p-3 rounded border border-neutral-600">
                  <code class="text-xs text-neutral-300">{{ webhookUrl }}</code>
                  <button 
                    @click="copyWebhookUrl"
                    class="ml-2 text-blue-400 hover:text-blue-300 text-xs"
                  >
                    📋 Copiar
                  </button>
                </div>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-2">Ambiente</label>
                <select class="w-full px-3 py-2 bg-neutral-700 text-neutral-100 border border-neutral-600 rounded">
                  <option value="production">Produção</option>
                  <option value="sandbox">Sandbox (Testes)</option>
                </select>
              </div>

              <div class="bg-neutral-700/50 p-4 rounded border border-neutral-600">
                <p class="text-sm text-neutral-300">
                  <strong>Status:</strong>
                  <span class="inline-block ml-2 px-2 py-1 bg-red-500/20 text-red-300 rounded text-xs">
                    ❌ Não Configurado
                  </span>
                </p>
              </div>

              <div class="pt-4 flex gap-2">
                <button class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                  Salvar Configurações
                </button>
                <button class="px-4 py-2 bg-neutral-700 text-neutral-100 rounded hover:bg-neutral-600">
                  Testar Conexão
                </button>
              </div>
            </div>
          </div>
        </main>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const page = usePage()
const activeTab = ref('general')

// Webhook URL para copiar
const webhookUrl = ref('https://seu-dominio.com/webhooks/asaas')

function copyWebhookUrl() {
  navigator.clipboard.writeText(webhookUrl.value)
  alert('URL copiada para a área de transferência!')
}
</script>
