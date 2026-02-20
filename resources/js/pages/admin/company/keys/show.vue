<template>
  <AppLayout>
    <Head :title="`${getCredentialLabel(key)} — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="keys">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center gap-2 mb-5">
          <Link :href="`/admin/companies/${company.id}/keys`" class="text-neutral-400 hover:text-white transition-colors">
            ← Voltar
          </Link>
          <h1 class="text-lg font-semibold text-white">{{ getCredentialLabel(key) }}</h1>
        </div>

        <!-- Info Card -->
        <div class="bg-neutral-900 border border-neutral-800 rounded p-4 mb-4 space-y-3">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs text-neutral-400">Tipo</p>
              <p class="text-sm font-medium text-white">{{ getTypeLabel(key.type) }}</p>
            </div>
            <div>
              <p class="text-xs text-neutral-400">Status</p>
              <span :class="key.is_active ? 'text-green-400' : 'text-red-400'" class="text-sm font-medium">
                {{ key.is_active ? 'Ativo' : 'Inativo' }}
              </span>
            </div>
            <div>
              <p class="text-xs text-neutral-400">Criado por</p>
              <p class="text-sm text-white">{{ key.creator?.name || '-' }}</p>
            </div>
            <div>
              <p class="text-xs text-neutral-400">Último uso</p>
              <p class="text-sm text-white">{{ key.last_used_at ? formatDate(key.last_used_at) : 'Nunca' }}</p>
            </div>
          </div>
          <div v-if="key.description" class="pt-3 border-t border-neutral-700">
            <p class="text-xs text-neutral-400">Descrição</p>
            <p class="text-sm text-neutral-300">{{ key.description }}</p>
          </div>
        </div>

        <!-- Password Verification Modal -->
        <div v-if="!passwordVerified" class="bg-neutral-900 border border-neutral-800 rounded p-8 text-center max-w-md mx-auto">
          <p class="text-neutral-300 mb-4">
            Por razões de segurança, digite sua senha para visualizar esta credencial
          </p>
          <form @submit.prevent="verifyPassword" class="space-y-3">
            <input
              v-model="verifyForm.password"
              type="password"
              placeholder="Sua senha"
              class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
              autofocus
            />
            <div v-if="verifyForm.errors.password" class="text-xs text-red-400">
              {{ verifyForm.errors.password }}
            </div>
            <button
              type="submit"
              :disabled="verifyForm.processing"
              class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-neutral-700 text-white rounded transition-colors"
            >
              {{ verifyForm.processing ? 'Verificando...' : 'Visualizar' }}
            </button>
          </form>
        </div>

        <!-- Credential Details (only after password verified) -->
        <template v-else>
          <div class="bg-neutral-900 border border-neutral-800 rounded p-6 space-y-4 max-w-2xl">
            <!-- SIMPLE -->
            <template v-if="key.type === 'simple'">
              <CredentialField label="URL" :value="credentials.host" />
              <CredentialField label="Login" :value="credentials.login" />
              <CredentialField label="Senha" :value="credentials.password" is-password />
            </template>

            <!-- FTPS -->
            <template v-if="key.type === 'ftps'">
              <CredentialField label="Host" :value="credentials.host" />
              <CredentialField label="Porta" :value="credentials.port" />
              <CredentialField label="Login" :value="credentials.login" />
              <CredentialField label="Senha" :value="credentials.password" is-password />
            </template>

            <!-- SSH -->
            <template v-if="key.type === 'ssh'">
              <CredentialField label="Host" :value="credentials.host" />
              <CredentialField label="Porta" :value="credentials.port" />
              <CredentialField label="Login" :value="credentials.login" />
              <CredentialField label="Senha" :value="credentials.password" is-password />
            </template>

            <!-- SMTP -->
            <template v-if="key.type === 'smtp'">
              <CredentialField label="Host" :value="credentials.host" />
              <CredentialField label="Porta" :value="credentials.port" />
              <CredentialField label="Login" :value="credentials.login" />
              <CredentialField label="Senha" :value="credentials.password" is-password />
            </template>

            <!-- DATABASE -->
            <template v-if="key.type === 'database'">
              <CredentialField label="Host" :value="credentials.host" />
              <CredentialField label="Porta" :value="credentials.port" />
              <CredentialField label="Usuário" :value="credentials.login" />
              <CredentialField label="Senha" :value="credentials.password" is-password />
            </template>

            <!-- API -->
            <template v-if="key.type === 'api'">
              <CredentialField label="API Key" :value="credentials.api_key" is-password />
              <CredentialField label="API Secret" :value="credentials.api_secret" is-password />
              <CredentialField label="URL Base" :value="credentials.base_url" />
            </template>

            <!-- Actions -->
            <div class="flex gap-3 pt-4 border-t border-neutral-700">
              <Link
                :href="`/admin/companies/${company.id}/keys/${key.id}/edit`"
                class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded transition-colors flex items-center gap-2"
              >
                <Icon icon="pencil" /> Editar
              </Link>
              <button
                @click="deleteKey"
                class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded transition-colors flex items-center gap-2"
              >
                <Icon icon="trash" /> Deletar
              </button>
            </div>
          </div>
        </template>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { defineProps, ref, reactive } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import CompanyLayout from '@/components/CompanyLayout.vue'
import CredentialField from '@/components/CredentialField.vue'
import { Link, Head, router } from '@inertiajs/vue3'
import Icon from '@/components/Icon.vue'

const props = defineProps({
  company: Object,
  key: Object,
})

const passwordVerified = ref(false)
const credentials = ref({})

const verifyForm = reactive({
  password: '',
  errors: {},
  processing: false,
})

const typeLabels = {
  simple: 'Simples',
  ftps: 'FTPS',
  ssh: 'SSH',
  smtp: 'SMTP',
  api: 'API',
  database: 'Banco de Dados',
  custom: 'Customizado',
}

const getTypeLabel = (type) => typeLabels[type] || type

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const verifyPassword = async () => {
  try {
    verifyForm.processing = true
    const response = await fetch(
      `/admin/companies/${props.company.id}/keys/${props.key.id}/verify`,
      {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({
          password: verifyForm.password,
        }),
      }
    )

    if (!response.ok) {
      const error = await response.json()
      if (error.errors) {
        verifyForm.errors = error.errors
      }
      return
    }

    const data = await response.json()
    credentials.value = data
    passwordVerified.value = true
  } catch (error) {
    console.error('Erro ao verificar senha:', error)
    verifyForm.errors.password = 'Erro ao processar requisição'
  } finally {
    verifyForm.processing = false
  }
}

const getCredentialLabel = (key) => `${typeLabels[key?.type] || key?.type} #${key?.id}`

const deleteKey = () => {
  if (confirm(`Tem certeza que deseja deletar "${getCredentialLabel(props.key)}"? Esta ação não pode ser desfeita.`)) {
    router.delete(`/admin/companies/${props.company.id}/keys/${props.key.id}`)
  }
}
</script>
