<template>
  <AppLayout>
    <Head title="Novo Colaborador" />

    <section class="p-4 md:p-6 max-w-2xl">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Novo Colaborador</h1>

      <form @submit.prevent="submit" class="space-y-4 bg-neutral-900 p-4 rounded">
        <div>
          <label class="block text-sm text-neutral-300">Nome</label>
          <input v-model="form.first_name" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" @input="onFirstNameInput" />
          <div v-if="errors.first_name" class="text-sm text-red-500 mt-1">{{ errors.first_name }}</div>
        </div>

        <div>
          <label class="block text-sm text-neutral-300">Sobrenome</label>
          <input v-model="form.last_name" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" @input="onLastNameInput" />
          <div v-if="errors.last_name" class="text-sm text-red-500 mt-1">{{ errors.last_name }}</div>
        </div>

        <div>
          <label class="block text-sm text-neutral-300">E-mail</label>
          <input v-model="form.email" type="email" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" @input="onEmailInput" />
          <div v-if="errors.email" class="text-sm text-red-500 mt-1">{{ errors.email }}</div>
        </div>

        <div>
          <label class="block text-sm text-neutral-300">WhatsApp</label>
          <input v-model="phoneDisplay" type="tel" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" placeholder="(11) 99999-9999" @input="onPhoneInput" />
          <div v-if="errors.phone" class="text-sm text-red-500 mt-1">{{ errors.phone }}</div>
        </div>

        <!-- Role selector specifically for collaborators/admins -->
        <div>
          <label class="block text-sm text-neutral-300">Tipo de Conta</label>
          <select v-model="form.role" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
            <option value="designer">Designer</option>
            <option value="traffic_manager">Traffic Manager</option>
            <option value="developer">Desenvolvedor</option>
            <option value="developer_wp">Desenvolvedor WordPress</option>
            <option value="manager">Gerenciador</option>
            <option value="financial">Financeiro</option>
            <option value="accounting">Contabilidade</option>
            <option value="lawyer">Advogado</option>
            <option value="seller">Vendedor</option>
            <option value="admin">Administrador</option>
          </select>
        </div>

        <div>
          <label class="block text-sm text-neutral-300">Senha</label>
          <div class="mt-1 flex items-center gap-2">
            <input :type="showPassword ? 'text' : 'password'" v-model="form.password" class="flex-1 p-2 rounded bg-neutral-800 text-neutral-100" />
            <button type="button" @click="toggleShow" class="px-3 py-2 bg-neutral-700 rounded text-neutral-100 hover:cursor-pointer">
              <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
              </svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
              </svg>
            </button>
            <button type="button" @click="generatePassword" class="px-3 py-2 bg-blue-600 rounded text-white hover:cursor-pointer">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" :class="['h-5 w-5', {'animate-spin-slow': isGenerating}]">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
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

        <div v-if="errorMessages.length" class="mt-4 space-y-2">
          <div v-for="(m, i) in errorMessages" :key="i" class="text-red-500">{{ m.text }}</div>
        </div>

        <div class="flex gap-2">
          <button type="submit" :disabled="processing" class="px-4 py-2 bg-blue-600 rounded text-white disabled:opacity-50 disabled:cursor-not-allowed">Criar</button>
          <button type="button" @click="cancel" class="px-4 py-2 bg-neutral-700 rounded text-white">Voltar</button>
        </div>

        <!-- Modal: copy access -->
        <div v-if="showCopyModal" class="fixed inset-0 z-50 flex items-center justify-center">
          <div class="absolute inset-0 bg-black/60"></div>
          <div class="relative bg-neutral-900 p-6 rounded-lg w-full max-w-md text-white">
            <h2 class="text-lg font-semibold mb-2">Deseja copiar acessos?</h2>
            <p class="text-sm text-neutral-300 mb-4">Se você copiar, as credenciais serão adicionadas à sua área de transferência para colar em outro lugar.</p>
            <div class="mb-4 whitespace-pre-wrap bg-neutral-800 p-3 rounded text-sm font-mono">{{ copyPreview }}</div>
            <div class="flex gap-2 justify-end">
              <button @click="onCopyConfirm" class="px-3 py-2 bg-blue-600 rounded">Copiar</button>
              <button @click="onSkipCopy" class="px-3 py-2 bg-neutral-700 rounded">Continuar</button>
            </div>
            <div v-if="copiedSuccess" class="text-sm text-green-400 mt-2 text-right">Copiado para a área de transferência.</div>
          </div>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'
import { reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'

const form = reactive({
  first_name: '',
  last_name: '',
  email: '',
  phone: '',
  password: '',
  role: 'designer' as 'designer' | 'traffic_manager' | 'developer' | 'developer_wp' | 'manager' | 'financial' | 'accounting' | 'lawyer' | 'seller' | 'admin',
  notify_push: false,
  notify_sms: false,
  notify_whatsapp: true,
  notify_email: false,
})

const showPassword = ref(false)
const isGenerating = ref(false)
const processing = ref(false)
const idempotency_key = ref<string>('')
const errors = reactive({ email: '', phone: '', first_name: '', last_name: '', notify: '' })

// UUID v4 Generator
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = (Math.random() * 16) | 0
    return ((c === 'x' ? r : (r & 0x3) | 0x8).toString(16))
  })
}
const phoneDisplay = ref('')
const errorMessages = ref<Array<{text: string}>>([])
const showCopyModal = ref(false)
const copyPreview = ref('')
const copiedSuccess = ref(false)

function capitalize(s: string) { if (!s) return ''; s = s.trim(); return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase() }
function isOnlyLetters(str: string) { return /^[A-Za-zÀ-ÖØ-öø-ÿ]+$/.test(str) }
function onFirstNameInput(e: Event) { const target = e.target as HTMLInputElement; form.first_name = capitalize(target.value || '') }
function onLastNameInput(e: Event) { const target = e.target as HTMLInputElement; form.last_name = capitalize(target.value || '') }
function formatPhone(value: string) { let cleaned = value.replace(/\D/g,''); if (cleaned.length>11) cleaned = cleaned.slice(0,11); return cleaned.replace(/^(\d{0,2})(\d{0,5})(\d{0,4}).*/, (_, ddd, part1, part2) => [ddd && `(${ddd}`, ddd && part1 ? `) ${part1}` : part1, part2 && `-${part2}`].filter(Boolean).join('')) }
function onPhoneInput(e: Event) { const target = e.target as HTMLInputElement; let digits = (target.value||'').replace(/\D/g,''); if (digits.length>11) digits = digits.slice(0,11); form.phone = digits; phoneDisplay.value = formatPhone(digits); target.value = phoneDisplay.value; if (digits.length<10||digits.length>11) errors.phone = 'O telefone deve ter entre 10 e 11 dígitos' ; else errors.phone = '' }
function validateEmail(email: string) { const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/; return emailRegex.test(email) }
function onEmailInput(){ if(!validateEmail(form.email)) errors.email='E-mail inválido'; else errors.email='' }
function toggleShow(){ showPassword.value = !showPassword.value }
function generatePassword(){
  isGenerating.value = true
  let pw = ''
  const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-='
  for (let i = 0; i < 12; i++) pw += chars.charAt(Math.floor(Math.random() * chars.length))
  form.password = pw
  setTimeout(() => {
    isGenerating.value = false
  }, 800)
}

async function submit(){ 
  // Layer 1: Guard clause - block if already processing
  if (processing.value === true) return
  
  errorMessages.value = []
  if(!form.first_name){ errors.first_name='O primeiro nome é obrigatório'; return } 
  if(!form.last_name){ errors.last_name='O sobrenome é obrigatório'; return } 
  if(!form.email){ errors.email='O e-mail é obrigatório'; return } 
  if(!validateEmail(form.email)){ errors.email='E-mail inválido'; return } 
  if(!form.phone || (form.phone.length!==10 && form.phone.length!==11)){ errors.phone='WhatsApp informado é inválido'; return }
  
  // Validação de notificações
  if (!form.notify_push && !form.notify_sms && !form.notify_whatsapp && !form.notify_email) {
    errors.notify = 'Você deve selecionar pelo menos uma forma de notificação'
    return
  }
  
  // Layer 2: Disable immediately
  processing.value = true
  
  // Layer 3: Generate UUID once
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
  }
  
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')||''
  try{
    const payload = { ...form, idempotency_key: idempotency_key.value }
    const res = await fetch('/admin/collaborators', { method: 'POST', headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body: JSON.stringify(payload) })
    const data = await res.json().catch(()=>null)
    if (!res.ok) { 
      // Layer 4: On error - regenerate key and re-enable
      idempotency_key.value = generateUUID()
      processing.value = false
      if (data && data.errors) { const firstError = Object.values(data.errors)[0]; errorMessages.value.push({ text: Array.isArray(firstError) ? firstError[0] : String(firstError) }) } else { errorMessages.value.push({ text: 'Erro ao criar colaborador' }) } 
      return 
    }
    // success - don't reset processing (redirect handles it)
    copyPreview.value = `SQUAGI\nAcesso: ${window.location.origin}/\nlogin: ${form.email}\nsenha: ${form.password}`
    showCopyModal.value = true
  } catch (e) { 
    // Layer 4: On error - regenerate key and re-enable
    idempotency_key.value = generateUUID()
    processing.value = false
    errorMessages.value.push({ text: 'Erro ao tentar criar colaborador' }) 
  }
}

function cancel(){ router.visit('/admin/collaborators') }

async function copyToClipboard(text: string){ if (navigator.clipboard && navigator.clipboard.writeText) return navigator.clipboard.writeText(text); const ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select(); try{ document.execCommand('copy') } finally { ta.remove() } }
async function onCopyConfirm(){ try{ await copyToClipboard(copyPreview.value); copiedSuccess.value = true } catch { copiedSuccess.value = false } }
function onSkipCopy(){ showCopyModal.value = false; window.location.href = `/admin/collaborators` }
</script>

<style scoped>
.animate-spin-slow { animation: spin 1s linear 1 }
@keyframes spin { from { transform: rotate(0deg) } to { transform: rotate(180deg) } }
</style>
