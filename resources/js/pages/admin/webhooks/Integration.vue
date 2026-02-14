<template>
  <AppLayout>
    <Head title="Integração - API" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Chaves de API</h1>
        <button
          @click="showForm = true"
          :disabled="showForm"
          class="bg-white hover:bg-neutral-100 text-black rounded-md py-2 px-4 text-sm font-medium cursor-pointer disabled:opacity-50"
        >
          Novo
        </button>
      </div>

      <!-- Formulário de Novo Token -->
      <div v-if="showForm" class="mb-6 bg-neutral-800 rounded-lg p-6 border border-neutral-700">
        <h3 class="text-lg font-semibold text-neutral-100 mb-4">Criar Novo Token</h3>
        <div class="space-y-4">
          <div class="max-w-md">
            <label class="block text-sm font-semibold text-neutral-100 mb-2">Título do Token</label>
            <input
              ref="titleInput"
              v-model="formData.title"
              type="text"
              class="w-full px-4 py-2 rounded-lg border bg-neutral-900 text-neutral-100 border-neutral-700 focus:border-blue-500 focus:outline-none"
              placeholder="Ex: Webhook, Sistema XYZ, Integradora"
              @keyup.enter="handleCreateToken"
            />
            <p v-if="errors.title" class="text-red-500 text-sm mt-1">{{ errors.title }}</p>
          </div>

          <div class="flex gap-2 pt-2">
            <button
              type="button"
              @click="handleCreateToken"
              :disabled="submitting || !formData.title.trim()"
              class="bg-white hover:bg-neutral-100 text-black rounded-md py-2 px-4 text-sm disabled:opacity-50 cursor-pointer font-medium"
            >
              {{ submitting ? 'Criando...' : 'Criar Token' }}
            </button>
            <button
              type="button"
              @click="cancelForm"
              class="bg-neutral-700 hover:bg-neutral-600 text-white rounded-md py-2 px-4 text-sm cursor-pointer"
            >
              Cancelar
            </button>
          </div>
        </div>
      </div>

      <!-- Lista de Tokens -->
      <div class="bg-neutral-800 rounded-lg border border-neutral-700 overflow-hidden">
        <div v-if="tokens.length > 0" class="divide-y divide-neutral-700">
          <div
            v-for="token in tokens"
            :key="token.id"
            class="p-6 hover:bg-neutral-750 transition-colors"
          >
            <div class="flex items-center gap-2">
              <!-- Título do Token -->
              <div class="w-32">
                <h4 class="font-semibold text-neutral-100 truncate">{{ token.title }}</h4>
              </div>

              <!-- Input do Token com Eye Icon e Copy Icon dentro -->
              <div class="flex-1 relative">
                <input
                  :type="visibleTokens.includes(token.id) ? 'text' : 'password'"
                  :value="token.token"
                  readonly
                  class="w-full px-4 py-2 rounded-lg border bg-neutral-900 text-neutral-100 border-neutral-700 font-mono text-sm pr-20"
                />
                
                <!-- Eye Icon (show/hide) - à esquerda -->
                <button
                  type="button"
                  @click="toggleTokenVisibility(token.id)"
                  class="absolute right-10 top-1/2 transform -translate-y-1/2 text-neutral-400 hover:text-neutral-200 transition-colors cursor-pointer"
                  title="Mostrar/Esconder token"
                >
                  <svg v-if="!visibleTokens.includes(token.id)" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                  </svg>
                  <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                  </svg>
                </button>

                <!-- Copy Icon (clipboard) - à direita -->
                <button
                  type="button"
                  @click="copyToClipboard(token.token, token.id)"
                  class="absolute right-3 top-1/2 transform -translate-y-1/2 text-neutral-400 hover:text-neutral-200 transition-colors cursor-pointer"
                  :title="copiedTokenId === token.id ? 'Copiado!' : 'Copiar token'"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" :class="['w-5 h-5 transition-all duration-300', {'text-green-500': copiedTokenId === token.id}]">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                  </svg>
                </button>
              </div>

              <!-- Botão Deletar (X) -->
              <button
                @click="deleteToken(token.id)"
                :disabled="deleting === token.id"
                class="w-10 h-10 flex items-center justify-center text-neutral-600 hover:text-red-500 hover:bg-red-950/50 rounded-lg transition-colors cursor-pointer disabled:opacity-50 font-bold text-lg"
                title="Deletar token"
              >
                ✕
              </button>
            </div>
          </div>
        </div>

        <!-- Estado Vazio -->
        <div v-else class="p-12 text-center text-neutral-400">
          <p class="text-lg font-semibold mb-2">Nenhum token criado</p>
          <p class="text-sm">Clique em "Novo Token" para criar seu primeiro token de integração</p>
        </div>
      </div>

      <!-- Documentação -->
      <div class="mt-8 space-y-6">
        <!-- Tokens Documentation -->
        <div class="bg-blue-950/30 border border-blue-900/50 rounded-lg p-6">
          <h3 class="text-blue-300 font-semibold mb-3">📚 Gerenciamento de Token de API</h3>
          <div class="text-sm text-blue-100 space-y-2">
            <p><strong>URL Base:</strong> <code class="bg-neutral-900 px-2 py-1 rounded">{{ apiBaseUrl }}</code></p>
            <p><strong>Header de Autenticação:</strong></p>
            <pre class="bg-neutral-900 text-neutral-300 p-3 rounded border border-neutral-700 text-xs overflow-auto">Authorization: Bearer &lt;seu_token&gt;</pre>
            <p><strong>Exemplo:</strong></p>
            <pre class="bg-neutral-900 text-neutral-300 p-3 rounded border border-neutral-700 text-xs overflow-auto">curl -H "Authorization: Bearer api_xxxxxxxxxxxx" {{ apiBaseUrl }}/tokens</pre>
          </div>
        </div>

        <!-- Lead Creation Documentation -->
        <div class="bg-emerald-950/30 border border-emerald-900/50 rounded-lg p-6">
          <h3 class="text-emerald-300 font-semibold mb-3">✅ Criar Lead via API</h3>
          <div class="text-sm text-emerald-100 space-y-3">
            <p><strong>Endpoint:</strong> <code class="bg-neutral-900 px-2 py-1 rounded">POST {{ apiBaseUrl }}/leads</code></p>
            
            <div>
              <p><strong>Campos Obrigatórios:</strong></p>
              <ul class="list-disc list-inside ml-2 text-xs space-y-1">
                <li><code>name</code> - Nome da pessoa (pode incluir dois nomes, será dividido automaticamente)</li>
                <li><code>email</code> ou <code>phone</code> - Pelo menos um é obrigatório</li>
              </ul>
            </div>

            <div>
              <p><strong>Campos Opcionais:</strong></p>
              <ul class="list-disc list-inside ml-2 text-xs space-y-1">
                <li><code>last_name</code> - Sobrenome (preenchido automaticamente se name tiver 2 palavras)</li>
                <li><code>phone</code> - Número de telefone</li>
                <li><code>email</code> - Endereço de email</li>
                <li><code>source_id</code> - ID da fonte do lead (ver tabela de fontes abaixo)</li>
                <li><code>notes</code> - Observações adicionais sobre o lead</li>
                <li><code>request_cost</code> - Custo associado à criação do lead</li>
              </ul>
            </div>

            <p><strong>Comportamento:</strong></p>
            <div class="bg-neutral-900/50 p-3 rounded border border-neutral-700 text-xs space-y-2">
              <p><strong class="text-emerald-400">✅ Lead Novo (HTTP 200):</strong> Se não existir lead com o email ou telefone fornecido, um novo lead será criado. Mensagem: "Lead criado com sucesso"</p>
              <p><strong class="text-blue-400">📝 Lead Atualizado (HTTP 200):</strong> Se um lead com o mesmo email ou telefone já existir, ele será atualizado com as notas fornecidas. Mensagem: "Lead atualizado com sucesso"</p>
            </div>

            <div>
              <p><strong>Fontes de Lead Disponíveis:</strong></p>
              <div v-if="sources && sources.length" class="bg-neutral-900/50 rounded border border-neutral-700 overflow-hidden text-xs">
                <table class="w-full">
                  <thead>
                    <tr class="border-b border-neutral-700 bg-neutral-800/70">
                      <th class="px-3 py-2 text-left font-semibold text-emerald-400">ID</th>
                      <th class="px-3 py-2 text-left font-semibold text-emerald-400">Nome da Fonte</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-neutral-700">
                    <tr v-for="source in sources" :key="source.id" class="hover:bg-neutral-800/30">
                      <td class="px-3 py-2 font-mono text-blue-400">{{ source.id }}</td>
                      <td class="px-3 py-2 text-neutral-300">{{ source.name }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <p v-else class="text-neutral-400 text-xs">Nenhuma fonte disponível</p>
            </div>

            <p><strong>Exemplo de Requisição:</strong></p>
            <pre class="bg-neutral-900 text-neutral-300 p-3 rounded border border-neutral-700 text-xs overflow-auto">curl -X POST {{ apiBaseUrl }}/leads \
  -H "Authorization: Bearer api_xxxxxxxxxxxx" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "João Silva",
    "email": "joao@example.com",
    "phone": "+55 11 999999999",
    "source_id": 1,
    "notes": "Cliente em potencial interessado em serviços",
    "request_cost": 10.50
  }'</pre>

            <p><strong>Exemplo de Resposta - Lead Novo (200):</strong></p>
            <pre class="bg-neutral-900 text-neutral-300 p-3 rounded border border-neutral-700 text-xs overflow-auto">{
  "id": 123,
  "name": "João",
  "last_name": "Silva",
  "email": "joao@example.com",
  "phone": "+55 11 999999999",
  "stage": "Lead",
  "source": "API",
  "created_at": "2026-02-14T10:30:00Z",
  "message": "Lead criado com sucesso"
}</pre>

            <p><strong>Exemplo de Resposta - Lead Atualizado (200):</strong></p>
            <pre class="bg-neutral-900 text-neutral-300 p-3 rounded border border-neutral-700 text-xs overflow-auto">{
  "id": 123,
  "name": "João",
  "last_name": "Silva",
  "email": "joao@example.com",
  "phone": "+55 11 999999999",
  "stage": "Lead",
  "source": "API",
  "updated_at": "2026-02-14T16:45:30Z",
  "message": "Lead atualizado com sucesso"
}</pre>

            <p class="text-emerald-200"><strong>Observações:</strong></p>
            <ul class="list-disc list-inside ml-2 text-xs space-y-1">
              <li>Nomes são automaticamente capitalizados (primeira letra de cada palavra maiúscula)</li>
              <li>Se apenas o nome for fornecido com 2 palavras, a primeira se torna first_name e a segunda last_name</li>
              <li><code>source_id</code> é obrigatório e deve ser um dos IDs válidos listados acima (se não fornecido, a API retornará erro de validação)</li>
              <li>Todos os leads criados via API vão automaticamente para o estágio "Lead"</li>
              <li>Notas associadas são vinculadas automaticamente ao lead criado ou atualizado</li>
              <li>Se um lead já existir e um <code>request_cost</code> for enviado, será adicionada uma nota: "Custo adicional por este lead: R$ X,XX"</li>
              <li>O uso do token é rastreado e atualizado a cada requisição</li>
              <li>Ambas as operações (criar e atualizar) retornam HTTP 200 com mensagens diferenciadas</li>
            </ul>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { useToast } from '@/composables/useToast'

interface ApiToken {
  id: number
  title: string
  token: string
  last_used_at: string | null
  created_at: string
}

interface LeadSource {
  id: number
  name: string
}

defineProps<{
  sources?: LeadSource[]
}>()

const page = usePage()
const toast = useToast()
const tokens = ref<ApiToken[]>([])
const showForm = ref(false)
const submitting = ref(false)
const deleting = ref<number | null>(null)
const copiedTokenId = ref<number | null>(null)
const visibleTokens = ref<number[]>([])
const errors = ref<Record<string, string>>({})
const titleInput = ref<HTMLInputElement | null>(null)
const formData = ref({
  title: '',
})

const apiBaseUrl = computed(() => {
  const location = typeof window !== 'undefined' ? window.location : { origin: '' }
  return location.origin + '/api/integration'
})

onMounted(async () => {
  await fetchTokens()
})

const fetchTokens = async () => {
  try {
    const response = await fetch('/api/integration/tokens')
    if (response.ok) {
      tokens.value = await response.json()
    }
  } catch (error) {
    console.error('Erro ao carregar tokens:', error)
  }
}

const createToken = async () => {
  errors.value = {}

  if (!formData.value.title.trim()) {
    errors.value.title = 'Título é obrigatório'
    return
  }

  submitting.value = true

  try {
    const csrf = (page.props.csrf_token || '') as string

    const response = await fetch('/api/integration/tokens', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrf,
        'Accept': 'application/json',
      },
      body: JSON.stringify({ title: formData.value.title }),
    })

    if (response.ok) {
      const responseData = await response.json()
      tokens.value.push(responseData)
      formData.value.title = ''
      showForm.value = false
      toast.success('Token criado com sucesso!')
    } else {
      const responseData = await response.json()
      errors.value = responseData.errors || { message: responseData.message || 'Erro ao criar token' }
      toast.error(errors.value.message || 'Erro ao criar token')
    }
  } catch (error) {
    const message = error instanceof Error ? error.message : String(error)
    errors.value.message = message
    toast.error(message)
  } finally {
    submitting.value = false
  }
}

const handleCreateToken = () => {
  createToken()
}

const deleteToken = async (tokenId: number) => {
  if (!confirm('Tem certeza que deseja remover este token? Isso quebrará qualquer integração que o utilize.')) {
    return
  }

  deleting.value = tokenId

  try {
    const response = await fetch(`/api/integration/tokens/${tokenId}`, {
      method: 'DELETE',
      headers: {
        'X-CSRF-Token': (page.props.csrf_token || '') as string,
      },
    })

    if (response.ok) {
      tokens.value = tokens.value.filter((token) => token.id !== tokenId)
      toast.success('Token deletado com sucesso!')
    } else {
      toast.error('Erro ao deletar token')
    }
  } catch (error) {
    console.error('Erro ao deletar token:', error)
    toast.error('Erro ao deletar token')
  } finally {
    deleting.value = null
  }
}

const copyToClipboard = async (text: string, tokenId: number) => {
  try {
    await navigator.clipboard.writeText(text)
    copiedTokenId.value = tokenId
    toast.success('Copiado com sucesso!')
    
    setTimeout(() => {
      copiedTokenId.value = null
    }, 2000)
  } catch (error) {
    console.error('Erro ao copiar:', error)
    toast.error('Erro ao copiar o token')
  }
}

const toggleTokenVisibility = (tokenId: number) => {
  const index = visibleTokens.value.indexOf(tokenId)
  if (index > -1) {
    visibleTokens.value.splice(index, 1)
  } else {
    visibleTokens.value.push(tokenId)
  }
}

const cancelForm = () => {
  showForm.value = false
  formData.value.title = ''
  errors.value = {}
}
</script>
