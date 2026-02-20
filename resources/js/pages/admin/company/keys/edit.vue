<template>
  <AppLayout>
    <Head title="Editar Credencial" />

    <CompanyLayout :company="company" current="keys">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <h1 class="text-lg font-semibold text-white mb-5">Editar Credencial</h1>

        <!-- FALLBACK: Mostrar erro se props não chegaram -->
        <div v-if="!credential" class="mb-4 p-4 bg-yellow-900 border border-yellow-700 rounded text-yellow-100">
          <p><strong>⚠️ Erro ao carregar credencial</strong></p>
          <p>Props não chegaram do servidor. Possíveis causas:</p>
          <ul class="list-disc list-inside mt-2">
            <li>Credencial não existe (ID 22)</li>
            <li>Empresa não existe (ID 2)</li>
            <li>Você não tem permissão para editar</li>
            <li>Erro no servidor (verifique logs)</li>
          </ul>
          <p class="mt-3">
            <Link href="/admin/companies" class="text-blue-300 hover:text-blue-200 underline">
              ← Voltar para lista de empresas
            </Link>
          </p>
        </div>

        <form @submit.prevent="submit" class="max-w-2xl bg-neutral-900 border border-neutral-800 rounded p-6 space-y-4" v-if="credential">
          <!-- Tipo (read-only para não quebrar validação) -->
          <div>
            <label class="block">
              <span class="text-sm text-neutral-300 font-medium">Tipo de Credencial</span>
              <div class="mt-1 px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white">
                {{ getTypeLabel(form.type) }}
              </div>
              <p class="text-xs text-neutral-400 mt-1">Tipo não pode ser alterado após criação</p>
            </label>
          </div>

          <!-- Campos dinâmicos por tipo -->
          <div v-if="form.type" class="space-y-4 pt-4 border-t border-neutral-700">
            <!-- SIMPLE: URL, Login, Password -->
            <template v-if="form.type === 'simple'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">URL *</span>
                  <input
                    v-model="form.host"
                    type="url"
                    placeholder="https://app.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Login / Email *</span>
                  <input
                    v-model="form.login"
                    type="text"
                    placeholder="usuario@example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <input
                    v-model="form.password"
                    type="password"
                    placeholder="Deixe em branco para manter a senha atual"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- FTPS: Host, Port, Login, Password -->
            <template v-if="form.type === 'ftps'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Host *</span>
                  <input
                    v-model="form.host"
                    type="text"
                    placeholder="ftp.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Porta *</span>
                  <input
                    v-model="form.port"
                    type="number"
                    placeholder="21"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.port" class="text-xs text-red-400 mt-1">{{ form.errors.port }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Login / Usuário *</span>
                  <input
                    v-model="form.login"
                    type="text"
                    placeholder="usuario"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <input
                    v-model="form.password"
                    type="password"
                    placeholder="Deixe em branco para manter a senha atual"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- SSH: Host, Port, Login, Password -->
            <template v-if="form.type === 'ssh'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Host *</span>
                  <input
                    v-model="form.host"
                    type="text"
                    placeholder="ssh.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Porta *</span>
                  <input
                    v-model="form.port"
                    type="number"
                    placeholder="22"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.port" class="text-xs text-red-400 mt-1">{{ form.errors.port }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Login / Usuário *</span>
                  <input
                    v-model="form.login"
                    type="text"
                    placeholder="usuario"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <input
                    v-model="form.password"
                    type="password"
                    placeholder="Deixe em branco para manter a senha atual"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- SMTP: Host, Port, Login, Password -->
            <template v-if="form.type === 'smtp'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Host *</span>
                  <input
                    v-model="form.host"
                    type="text"
                    placeholder="smtp.gmail.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Porta *</span>
                  <input
                    v-model="form.port"
                    type="number"
                    placeholder="587"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.port" class="text-xs text-red-400 mt-1">{{ form.errors.port }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Login / Email *</span>
                  <input
                    v-model="form.login"
                    type="email"
                    placeholder="email@example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <input
                    v-model="form.password"
                    type="password"
                    placeholder="Deixe em branco para manter a senha atual"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- DATABASE: Host, Port, Login, Password -->
            <template v-if="form.type === 'database'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Host *</span>
                  <input
                    v-model="form.host"
                    type="text"
                    placeholder="db.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Porta *</span>
                  <input
                    v-model="form.port"
                    type="number"
                    placeholder="3306"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.port" class="text-xs text-red-400 mt-1">{{ form.errors.port }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Usuário *</span>
                  <input
                    v-model="form.login"
                    type="text"
                    placeholder="usuario"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <input
                    v-model="form.password"
                    type="password"
                    placeholder="Deixe em branco para manter a senha atual"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- API: Credentials JSON -->
            <template v-if="form.type === 'api'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">URL Base da API *</span>
                  <input
                    v-model="form.host"
                    type="url"
                    placeholder="https://api.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">API Key *</span>
                  <input
                    v-model="form.credentials.api_key"
                    type="password"
                    placeholder="Deixe em branco para manter o valor atual"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors['credentials.api_key']" class="text-xs text-red-400 mt-1">{{ form.errors['credentials.api_key'] }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">API Secret *</span>
                  <input
                    v-model="form.credentials.api_secret"
                    type="password"
                    placeholder="Deixe em branco para manter o valor atual"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors['credentials.api_secret']" class="text-xs text-red-400 mt-1">{{ form.errors['credentials.api_secret'] }}</span>
                </label>
              </div>
            </template>
          </div>

          <!-- Descrição (por último) -->
          <div class="pt-4 border-t border-neutral-700">
            <label class="block">
              <span class="text-sm text-neutral-300 font-medium">Descrição (Observação)</span>
              <textarea
                v-model="form.description"
                placeholder="Ex: Conta de email do administrativo"
                rows="3"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
              />
              <span v-if="form.errors.description" class="text-xs text-red-400 mt-1">{{ form.errors.description }}</span>
            </label>
          </div>

          <!-- Buttons -->
          <div class="flex gap-3 pt-4 border-t border-neutral-700">
            <button
              type="submit"
              :disabled="form.processing"
              class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-neutral-700 text-white rounded transition-colors"
            >
              {{ form.processing ? 'Salvando...' : 'Salvar Alterações' }}
            </button>
            <Link
              :href="`/admin/companies/${company.id}/keys`"
              class="px-4 py-2 bg-neutral-800 hover:bg-neutral-700 text-white rounded transition-colors"
            >
              Cancelar
            </Link>
          </div>
        </form>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { defineProps, watch, onMounted, ref, computed } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import CompanyLayout from '@/components/CompanyLayout.vue'
import { Link, Head, useForm } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'

const props = defineProps({
  company: Object,
  credential: Object,
})

const toast = useToast()

// Detectar se os dados estão prontos
const hasKeyData = computed(() => {
  return props.credential && props.credential.id && props.credential.type
})

const form = useForm({
  type: '',
  description: '',
  host: '',
  port: '',
  login: '',
  password: '',
  credentials: {
    api_key: '',
    api_secret: '',
  },
})

// Função para preencher o form com os dados da chave
const initializeForm = () => {
  if (!hasKeyData.value) {
    return
  }

  try {
    form.type = props.credential.type || ''
    form.description = props.credential.description || ''
    form.host = props.credential.host || ''
    form.port = props.credential.port ? String(props.credential.port) : ''
    form.login = props.credential.login || ''
    form.password = ''
    
    // Tratar credentials
    if (props.credential.credentials) {
      if (typeof props.credential.credentials === 'string') {
        try {
          const creds = JSON.parse(props.credential.credentials)
          form.credentials = {
            api_key: creds.api_key || '',
            api_secret: creds.api_secret || '',
          }
        } catch (e) {
          form.credentials = { api_key: '', api_secret: '' }
        }
      } else if (typeof props.credential.credentials === 'object') {
        form.credentials = {
          api_key: props.credential.credentials?.api_key || '',
          api_secret: props.credential.credentials?.api_secret || '',
        }
      }
    } else {
      form.credentials = { api_key: '', api_secret: '' }
    }
  } catch (error) {
    console.error('Erro ao inicializar formulário:', error)
  }
}

// Inicializar quando o componente monta
onMounted(() => {
  initializeForm()
})

// Monitorar mudanças nos props com immediate: true
watch(
  () => props.credential,
  (newCredential) => {
    if (newCredential && newCredential.id && newCredential.type) {
      initializeForm()
    }
  },
  { immediate: true, deep: true }
)

const typeLabels = {
  simple: 'Simples',
  ftps: 'FTPS',
  ssh: 'SSH',
  smtp: 'SMTP',
  api: 'API',
  database: 'Banco de Dados',
}

const getTypeLabel = (type) => typeLabels[type] || type

const submit = () => {
  if (props.credential?.id) {
    form.patch(`/admin/companies/${props.company.id}/keys/${props.credential.id}`, {
      onSuccess: () => {
        toast.success('Credencial atualizada com sucesso!')
      },
      onError: () => {
        toast.error('Erro ao atualizar a credencial')
      },
    })
  }
}
</script>
