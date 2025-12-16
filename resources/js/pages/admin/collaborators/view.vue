<template>
  <AppLayout>

    <Head :title="`Colaborador — ${user?.first_name || ''} ${user?.last_name || ''}`" />

    <CollaboratorLayout :collaborator="user" current="view">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <!-- flashSuccess is shown as a toast via mounted handler; no static banner to avoid duplicates -->
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Perfil do Colaborador</h1>
        </div>

        <form @submit.prevent="submit" class="space-y-4 bg-neutral-900 p-4 rounded">
          <div>
            <label class="block text-sm text-neutral-300">Nome</label>
            <input v-model="form.first_name"
              class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700"
              @input="onFirstNameInput" @keypress="onlyLetters" pattern="[A-Za-zÀ-ÖØ-öø-ÿ]+"
              title="Apenas letras são permitidas" />
            <div v-if="errors.first_name" class="text-sm text-red-500 mt-1">{{ errors.first_name }}</div>
          </div>

          <div>
            <label class="block text-sm text-neutral-300">Sobrenome</label>
            <input v-model="form.last_name"
              class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700"
              @input="onLastNameInput" @keypress="onlyLetters" pattern="[A-Za-zÀ-ÖØ-öø-ÿ]+"
              title="Apenas letras são permitidas" />
            <div v-if="errors.last_name" class="text-sm text-red-500 mt-1">{{ errors.last_name }}</div>
          </div>

          <div>
            <label class="block text-sm text-neutral-300">E-mail</label>
            <div class="relative">
              <input v-model="form.email" type="email"
                class="w-full mt-1 p-2 pr-10 rounded bg-neutral-800 text-neutral-100 border border-neutral-700"
                @input="onEmailInput" />
              <button v-if="form.email" type="button" @click="copyToClipboard(form.email, 'E-mail')"
                class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-neutral-400 hover:text-neutral-100 transition-colors"
                title="Copiar e-mail">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                  stroke="currentColor" class="w-5 h-5">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
                </svg>
              </button>
            </div>
            <div v-if="errors.email" class="text-sm text-red-500 mt-1">{{ errors.email }}</div>
          </div>

          <div>
            <label class="block text-sm text-neutral-300">WhatsApp</label>
            <div class="relative">
              <input v-model="phoneDisplay" type="tel"
                class="w-full mt-1 p-2 pr-10 rounded bg-neutral-800 text-neutral-100 border border-neutral-700"
                placeholder="(11) 99999-9999" @input="onPhoneInput" />
              <button v-if="form.phone" type="button" @click="copyToClipboard(phoneDisplay, 'WhatsApp')"
                class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-neutral-400 hover:text-neutral-100 transition-colors"
                title="Copiar WhatsApp">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                  stroke="currentColor" class="w-5 h-5">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
                </svg>
              </button>
            </div>
            <div v-if="errors.phone" class="text-sm text-red-500 mt-1">{{ errors.phone }}</div>
          </div>

          <div>
            <label class="block text-sm text-neutral-300">Tipo de Chave PIX</label>
            <select v-model="form.pix_type"
              class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 cursor-pointer">
              <option value="">Selecione o tipo...</option>
              <option value="cpf">CPF</option>
              <option value="cnpj">CNPJ</option>
              <option value="email">E-mail</option>
              <option value="phone">Telefone</option>
              <option value="random">Chave Aleatória</option>
            </select>
          </div>

          <div v-show="form.pix_type">
            <label class="block text-sm text-neutral-300">Chave PIX</label>
            <div class="relative">
              <input v-model="form.pix" type="text"
                class="w-full mt-1 p-2 pr-10 rounded bg-neutral-800 text-neutral-100 border border-neutral-700"
                placeholder="Digite a chave PIX" />
              <button v-if="form.pix" type="button" @click="copyToClipboard(form.pix, 'Chave PIX')"
                class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-neutral-400 hover:text-neutral-100 transition-colors"
                title="Copiar chave PIX">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                  stroke="currentColor" class="w-5 h-5">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
                </svg>
              </button>
            </div>
          </div>

          <div>
            <label class="block text-sm text-neutral-300">Senha (deixe em branco para manter)</label>
            <div class="mt-1 flex items-center gap-2">
              <input :type="showPassword ? 'text' : 'password'" v-model="form.password"
                class="flex-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" />
              <button type="button" @click="toggleShow"
                class="px-3 py-2 bg-neutral-700 rounded text-neutral-100 hover:cursor-pointer border border-neutral-700">
                <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                  stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                  stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                </svg>
              </button>
              <button type="button" @click="generatePassword"
                class="px-3 py-2 bg-blue-600 rounded text-white hover:cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                  stroke="currentColor" :class="['h-5 w-5', { 'animate-spin-slow': isGenerating }]">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
              </button>
            </div>
          </div>

          <!-- Notificações -->
          <div class="bg-neutral-800 p-4 rounded">
            <label class="block text-sm text-neutral-300 font-semibold mb-3">Preferências de Notificação</label>
            <p class="text-xs text-neutral-400 mb-3">Selecione pelo menos uma forma de notificação</p>
            
            <div class="space-y-2">
              <label class="flex items-center gap-2 cursor-pointer">
                <input 
                  v-model="form.notify_push" 
                  type="checkbox" 
                  class="w-4 h-4 rounded bg-neutral-700 border border-neutral-600"
                />
                <span class="text-sm text-neutral-300">Push</span>
              </label>
              
              <label class="flex items-center gap-2 cursor-pointer">
                <input 
                  v-model="form.notify_sms" 
                  type="checkbox" 
                  class="w-4 h-4 rounded bg-neutral-700 border border-neutral-600"
                />
                <span class="text-sm text-neutral-300">SMS</span>
              </label>
              
              <label class="flex items-center gap-2 cursor-pointer">
                <input 
                  v-model="form.notify_whatsapp" 
                  type="checkbox" 
                  class="w-4 h-4 rounded bg-neutral-700 border border-neutral-600"
                />
                <span class="text-sm text-neutral-300">WhatsApp</span>
              </label>
              
              <label class="flex items-center gap-2 cursor-pointer">
                <input 
                  v-model="form.notify_email" 
                  type="checkbox" 
                  class="w-4 h-4 rounded bg-neutral-700 border border-neutral-600"
                />
                <span class="text-sm text-neutral-300">Email</span>
              </label>
            </div>
            
            <div v-if="errors.notify" class="text-sm text-red-500 mt-2">{{ errors.notify }}</div>
          </div>

          <div class="flex items-center justify-between gap-2">
            <div class="flex gap-2">
              <button :disabled="isSubmitting" type="submit"
                class="px-4 py-2 bg-blue-600 rounded text-white hover:cursor-pointer hover:bg-blue-700 disabled:opacity-50">
                <svg v-if="isSubmitting" class="animate-spin h-4 w-4 inline-block mr-2"
                  xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span>{{ isSubmitting ? 'Salvando...' : 'Salvar' }}</span>
              </button>
            </div>
            <div class="text-sm text-neutral-400">
              <span v-if="user?.created_at">Criado: {{ createdAtText }}</span>
            </div>
          </div>

          <!-- server-driven simple error messages -->
          <div v-if="errorMessages.length" class="mt-4 space-y-2">
            <div v-for="(m, i) in errorMessages" :key="i" class="text-red-500">
              {{ m.text }}
              <a v-if="m.url" :href="m.url" target="_blank" class="underline ml-2 cursor-pointer">(Confira)</a>
            </div>
          </div>
        </form>
      </section>
    </CollaboratorLayout>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import CollaboratorLayout from '@/components/CollaboratorLayout.vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { reactive, ref, computed, onMounted, watch } from 'vue'
import { useToast, POSITION } from 'vue-toastification'

const page = usePage()
const user = (page.props as any).user || null
const toast = useToast()

const flashSuccess = computed<string | undefined>(() => (page.props as any)?.flash?.success || (page.props as any)?.success)

// watch(() => form.pix_type, (newType) => {
//     // Se o tipo for removido/redefinido para vazio, limpa a chave PIX
//     if (!newType) {
//         form.pix = '';
//     }
// });

// flash->toast is handled centrally in AppLayout to avoid duplicate notifications

async function copyToClipboard(text: string, fieldName: string) {
  try {
    let textToCopy = text

    // Se for WhatsApp, remove caracteres especiais e adiciona +55
    if (fieldName === 'WhatsApp') {
      textToCopy = '+55' + text.replace(/\D/g, '')
    }

    await navigator.clipboard.writeText(textToCopy)
    toast.success(`${fieldName} copiado com sucesso!`)
  } catch (err) {
    toast.error('Erro ao copiar')
  }
}

const form = reactive({
  first_name: user?.first_name || '',
  last_name: user?.last_name || '',
  email: user?.email || '',
  phone: user?.phone || '',
  pix_type: user?.pix_type?.toLowerCase() || '',
  pix: user?.pix || '',
  password: '',
  notify_push: user?.notify_push ?? false,
  notify_sms: user?.notify_sms ?? false,
  notify_whatsapp: user?.notify_whatsapp ?? true,
  notify_email: user?.notify_email ?? false,
})

const showPassword = ref(false)
const isGenerating = ref(false)
const isSubmitting = ref(false)
const errors = reactive({
  email: '',
  phone: '',
  first_name: '',
  last_name: '',
  notify: '',
})
const phoneDisplay = ref(formatPhone(form.phone))

function formatDateBRFromISO(input: string): string {
  if (!input) return ''
  const m = input.match(/^(\d{4})-(\d{2})-(\d{2})/)
  if (m) return `${m[3]}/${m[2]}/${m[1]}`
  const d = new Date(input)
  if (isNaN(d.getTime())) return ''
  const dd = String(d.getDate()).padStart(2, '0')
  const mm = String(d.getMonth() + 1).padStart(2, '0')
  const yyyy = d.getFullYear()
  return `${dd}/${mm}/${yyyy}`
}

const createdAtText = computed(() => {
  const dt = (user as any)?.created_at
  return dt ? formatDateBRFromISO(String(dt)) : ''
})

function capitalize(s: string) {
  if (!s) return ''
  s = s.trim()
  return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase()
}

function onlyLetters(e: KeyboardEvent) {
  const char = String.fromCharCode(e.keyCode || e.charCode)
  if (!/^[A-Za-zÀ-ÖØ-öø-ÿ\s]$/.test(char)) {
    e.preventDefault()
    return false
  }
}

function isOnlyLetters(str: string) {
  return /^[A-Za-zÀ-ÖØ-öø-ÿ]+$/.test(str)
}

function onFirstNameInput(e: Event) {
  const target = e.target as HTMLInputElement
  const v = target.value.trim()
  if (!v) {
    form.first_name = ''
    errors.first_name = 'O primeiro nome é obrigatório.'
    target.value = ''
    return
  }
  const parts = v.split(/\s+/)
  if (parts.length > 1) {
    errors.first_name = 'Apenas uma palavra é permitida no primeiro nome.'
    return
  }
  if (!isOnlyLetters(parts[0])) {
    errors.first_name = 'O nome deve conter apenas letras.'
    return
  }
  errors.first_name = ''
  const token = capitalize(parts[0])
  target.value = token
  form.first_name = token
}

function onLastNameInput(e: Event) {
  const target = e.target as HTMLInputElement
  const v = target.value.trim()
  if (!v) {
    form.last_name = ''
    errors.last_name = 'O sobrenome é obrigatório.'
    target.value = ''
    return
  }
  const parts = v.split(/\s+/)
  if (parts.length > 1) {
    errors.last_name = 'Apenas uma palavra é permitida no sobrenome.'
    return
  }
  if (!isOnlyLetters(parts[0])) {
    errors.last_name = 'O sobrenome deve conter apenas letras.'
    return
  }
  errors.last_name = ''
  const token = capitalize(parts[0])
  target.value = token
  form.last_name = token
}

function formatPhone(value: string) {
  let cleaned = value.replace(/\D/g, '')
  if (cleaned.length > 11) cleaned = cleaned.slice(0, 11)

  return cleaned.replace(/^(\d{0,2})(\d{0,5})(\d{0,4}).*/, (_, ddd, part1, part2) =>
    [ddd && `(${ddd}`, ddd && part1 ? `) ${part1}` : part1, part2 && `-${part2}`].filter(Boolean).join('')
  )
}

function onPhoneInput(e: Event) {
  const target = e.target as HTMLInputElement
  let digits = (target.value || '').replace(/\D/g, '')
  if (digits.length > 11) digits = digits.slice(0, 11)
  form.phone = digits
  phoneDisplay.value = formatPhone(digits)
  target.value = phoneDisplay.value

  if (digits.length < 10 || digits.length > 11) {
    errors.phone = 'O telefone deve ter entre 10 e 11 dígitos'
  } else {
    errors.phone = ''
  }
}

function validateEmail(email: string) {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  return emailRegex.test(email)
}

function onEmailInput() {
  if (!validateEmail(form.email)) {
    errors.email = 'E-mail inválido'
  } else {
    errors.email = ''
  }
}

function toggleShow() {
  showPassword.value = !showPassword.value
}

function generatePassword() {
  isGenerating.value = true
  const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-='
  let pw = ''
  for (let i = 0; i < 12; i++) pw += chars.charAt(Math.floor(Math.random() * chars.length))
  form.password = pw

  setTimeout(() => {
    isGenerating.value = false
  }, 1000)
}

const errorMessages = ref<Array<{ text: string; url?: string }>>([])

async function submit() {
  if (!user) return
  errorMessages.value = []

  // Validações front-end
  if (!form.first_name) {
    errors.first_name = 'O primeiro nome é obrigatório'
    return
  }
  if (!form.last_name) {
    errors.last_name = 'O sobrenome é obrigatório'
    return
  }
  if (!form.email) {
    errors.email = 'O e-mail é obrigatório'
    return
  }
  if (!validateEmail(form.email)) {
    errors.email = 'E-mail inválido'
    return
  }
  // O Controller valida min:10|max:11, vamos manter o filtro aqui
  if (!form.phone || form.phone.length < 10 || form.phone.length > 11) {
    errors.phone = 'WhatsApp informado é inválido (10 ou 11 dígitos)'
    return
  }

  // Validação de notificações
  if (!form.notify_push && !form.notify_sms && !form.notify_whatsapp && !form.notify_email) {
    errors.notify = 'Você deve selecionar pelo menos uma forma de notificação'
    return
  }

  form.first_name = capitalize(form.first_name)
  form.last_name = capitalize(form.last_name)

  // const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
  // Token não é necessário aqui pois o Inertia/router cuida disso.

  try {
    // Validação para garantir que se o tipo for removido, a chave PIX não seja enviada.
    if (!form.pix_type) {
      form.pix = '';
    }
    isSubmitting.value = true
    console.log('Submitting collaborator update:', JSON.parse(JSON.stringify(form)))

    // Usa o router.patch do Inertia
    await router.patch(`/admin/collaborators/${user.id}`, form, {
      // Não usamos preserveState/preserveScroll, pois a navegação completa para o 'show'

      // ➡️ CORREÇÃO PRINCIPAL AQUI: O onSuccess deve completar a visita para o Controller.
      onSuccess: () => {
        // O Controller redireciona para a rota 'show'. O Inertia completa esta visita
        // e o Toast global (que lê as props flash) será disparado.
        // NÃO é necessário usar router.visit() ou router.reload() aqui,
        // pois o patch/put já gerencia o redirecionamento.
        // O `onSuccess` é disparado APÓS o redirecionamento ter sido concluído.
        router.reload({ only: ['flash', 'user'] });
      },

      onError: (errors) => {
        // errors é um objeto chaveado por campo
        if (errors && Object.keys(errors).length) {
          // Handle notify error specifically
          if (errors.notify) {
            errors.notify = Array.isArray(errors.notify) ? errors.notify[0] : String(errors.notify)
            return
          }
          
          const first = Object.values(errors)[0]
          const message = Array.isArray(first) ? first[0] : String(first)
          errorMessages.value.push({ text: message })
          toast.error(message)
        } else {
          toast.error('Erro ao atualizar colaborador')
        }
      }
    })
  } catch (error) {
    errorMessages.value.push({ text: 'Erro ao tentar atualizar colaborador' })
    toast.error('Erro ao tentar atualizar colaborador')
  }
  finally {
    isSubmitting.value = false
  }
}
</script>

<style scoped>
.animate-spin-slow {
  animation: spin 1s linear 1;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }

  to {
    transform: rotate(180deg);
  }
}
</style>
