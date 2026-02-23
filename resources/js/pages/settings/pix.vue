<template>
  <AppLayout>
    <Head title="PIX" />

    <section>
      <div class="max-w-5xl w-full">
        <settings-shell :active-tab="'pix'">
          <template #default="{ active }">
            <div class="bg-transparent md:bg-[#0a0a0a] p-4 md:p-4 md:rounded-lg shadow-none">
              <div class="mb-6">
                <h2 class="text-lg font-semibold mb-1">PIX</h2>
                <p class="text-sm text-neutral-400">
                  Cadastre uma chave PIX <strong>no seu próprio nome</strong> para receber pagamentos de forma segura.
                </p>
              </div>

              <div v-if="active === 'pix' && canManagePix">
                <form @submit.prevent="submit" class="flex flex-col gap-4">
                  <div class="max-w-md space-y-4">
                    <div>
                      <label class="block text-sm mb-1">Tipo de Chave PIX</label>
                      <select v-model="pixType" class="custom-input">
                        <option value="">Selecione o tipo</option>
                        <option value="CPF">CPF</option>
                        <option value="CNPJ">CNPJ</option>
                        <option value="EMAIL">E-mail</option>
                        <option value="PHONE">Telefone</option>
                        <option value="RANDOM">Chave Aleatória</option>
                      </select>
                    </div>

                    <div v-if="pixType">
                      <label class="block text-sm mb-1">Chave PIX</label>
                      <input 
                        v-model="pix"
                        :type="inputType"
                        class="custom-input"
                        :placeholder="placeholder"
                        @input="formatPixKey"
                      />
                      <p v-if="error" class="text-red-500 text-sm mt-1">{{ error }}</p>
                    </div>
                  </div>

                  <div class="pt-2">
                    <button 
                      :disabled="submitting || !isValid" 
                      class="bg-white hover:bg-gray-100 text-black rounded-md py-2 px-4 text-sm disabled:opacity-50 cursor-pointer"
                    >
                      {{ submitting ? 'Salvando...' : userPix.pix ? 'Salvar' : 'Cadastrar' }}
                    </button>
                    <span 
                      v-if="message" 
                      class="ml-4 text-sm inline-block" 
                      :class="message.toLowerCase().includes('sucesso') ? 'text-green-400' : 'text-red-500'"
                    >
                      {{ message }}
                    </span>
                  </div>
                </form>
              </div>
              <div v-else-if="!canManagePix" class="text-red-500 text-sm">
                Apenas administradores e colaboradores podem gerenciar chaves PIX.
              </div>
            </div>
          </template>
        </settings-shell>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import SettingsShell from '@/components/settings/SettingsShell.vue'
import { Head } from '@inertiajs/vue3'
import { ref, computed, nextTick } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const canManagePix = computed(() => {
  const role = page.props.auth?.user?.role
  return ['admin', 'designer', 'traffic_manager', 'developer', 'developer_wp', 'manager', 'financial', 'accounting', 'lawyer', 'seller'].includes(role)
})

interface UserPix {
  pix: string
  pixType: string
}

// Obtém os dados do PIX das props do Inertia
const userPix = (page.props.userPix as UserPix) || { pix: '', pixType: '' }

const pixType = ref(userPix.pixType || '')
const pix = ref(userPix.pix || '')
const submitting = ref(false)
const message = ref('')
const error = ref('')

// Formata o PIX inicial se existir
if (pix.value && pixType.value) {
  nextTick(() => {
    formatPixKey()
  })
}

const inputType = computed(() => {
  switch (pixType.value) {
    case 'EMAIL':
      return 'email'
    case 'PHONE':
      return 'tel'
    default:
      return 'text'
  }
})

const placeholder = computed(() => {
  switch (pixType.value) {
    case 'CPF':
      return '000.000.000-00'
    case 'CNPJ':
      return '00.000.000/0000-00'
    case 'EMAIL':
      return 'seu@email.com'
    case 'PHONE':
      return '(00) 90000-0000'
    case 'RANDOM':
      return '00000000-0000-0000-0000-000000000000'
    default:
      return ''
  }
})

const isValid = computed(() => {
  if (!pixType.value || !pix.value) return false
  
  switch (pixType.value) {
    case 'CPF':
      return validateCPF(pix.value)
    case 'CNPJ':
      return validateCNPJ(pix.value)
    case 'EMAIL':
      return validateEmail(pix.value)
    case 'PHONE':
      return validatePhone(pix.value)
    case 'RANDOM':
      return validateUUID(pix.value)
    default:
      return false
  }
})

function validateCPF(cpf: string) {
  const cleaned = cpf.replace(/\D/g, '')
  if (cleaned.length !== 11) {
    error.value = 'CPF inválido'
    return false
  }
  error.value = ''
  return true
}

function validateCNPJ(cnpj: string) {
  const cleaned = cnpj.replace(/\D/g, '')
  if (cleaned.length !== 14) {
    error.value = 'CNPJ inválido'
    return false
  }
  error.value = ''
  return true
}

function validateEmail(email: string) {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  if (!emailRegex.test(email)) {
    error.value = 'E-mail inválido'
    return false
  }
  error.value = ''
  return true
}

function validatePhone(phone: string) {
  const cleaned = phone.replace(/\D/g, '')
  if (cleaned.length < 11 || cleaned.length > 13) {
    error.value = 'Telefone inválido'
    return false
  }
  error.value = ''
  return true
}

function validateUUID(uuid: string) {
  const uuidRegex = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i
  if (!uuidRegex.test(uuid)) {
    error.value = 'Chave aleatória inválida'
    return false
  }
  error.value = ''
  return true
}

function formatPixKey() {
  if (!pix.value) return

  switch (pixType.value) {
    case 'CPF':
      pix.value = pix.value.replace(/\D/g, '')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d{1,2})$/, '$1-$2')
      break
    case 'CNPJ':
      pix.value = pix.value.replace(/\D/g, '')
        .replace(/(\d{2})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1.$2')
        .replace(/(\d{3})(\d)/, '$1/$2')
        .replace(/(\d{4})(\d{1,2})$/, '$1-$2')
      break
    case 'PHONE':
      pix.value = pix.value.replace(/\D/g, '')
        .replace(/(\d{2})(\d)/, '($1) $2')
        .replace(/(\d{5})(\d)/, '$1-$2')
      break
  }
}

async function submit() {
  if (!isValid.value) return

  submitting.value = true
  message.value = ''
  error.value = ''

  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

  try {
    const res = await fetch('/settings/pix', {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        pix: pix.value,
        pix_type: pixType.value
      })
    })

    const data = await res.json()

    if (res.ok) {
      message.value = 'Chave PIX atualizada com sucesso.'
    } else {
      message.value = data.message || 'Erro ao atualizar chave PIX.'
    }
  } catch (err) {
    message.value = 'Erro ao processar a requisição.'
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.custom-input { 
  background-color: #111 !important; 
  color: #fff !important; 
  border: 1px solid #222 !important; 
  border-radius: 8px; 
  padding: 10px 12px; 
  width: 100%;
  min-height: 44px;
  font-size: 16px;
}

select.custom-input {
  padding-right: 36px !important;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='white'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 12px center;
  background-size: 16px;
}
</style>
