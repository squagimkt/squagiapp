<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ref, onUnmounted, onMounted } from 'vue'

const email = ref('')
const message = ref('')
const messageType = ref('') // 'success' | 'error'
const processing = ref(false)
const cooldownTimer = ref(0)
const cooldownInterval = ref<number | null>(null)
const appVersion = ref('')

// Iniciar timer de cooldown
function startCooldown() {
  cooldownTimer.value = 180 // 3 minutos em segundos
  cooldownInterval.value = window.setInterval(() => {
    if (cooldownTimer.value > 0) {
      cooldownTimer.value--
    } else {
      if (cooldownInterval.value) {
        clearInterval(cooldownInterval.value)
        cooldownInterval.value = null
      }
    }
  }, 1000)
}

// Formatar timer para exibição (MM:SS)
function formatCooldown(): string {
  const minutes = Math.floor(cooldownTimer.value / 60)
  const seconds = cooldownTimer.value % 60
  return `${minutes}:${seconds.toString().padStart(2, '0')}`
}

// Limpar timer ao desmontar componente
onUnmounted(() => {
  if (cooldownInterval.value) {
    clearInterval(cooldownInterval.value)
  }
})

// Redirect logged-in users away from auth pages
onMounted(() => {
  const page = usePage()
  appVersion.value = (page.props as any).app_version || '0.0.0'
  if ((page.props as any).auth?.user) {
    router.visit('/dashboard')
  }
})

function onEmailInput(e: Event) {
  const target = e.target as HTMLInputElement
  // força minúsculas enquanto o usuário digita
  email.value = (target?.value || '').toLowerCase()
}

function submit(e: Event) {
    e.preventDefault()
    message.value = ''
    messageType.value = ''
    processing.value = true

    // garante minúsculas antes de enviar
    const payloadEmail = (email.value || '').toLowerCase()
    
    router.post('/forgot-password', { email: payloadEmail })
    
    router.on('success', () => {
        message.value = 'Se existir essa conta, enviaremos um link para recuperar a senha.'
        messageType.value = 'success'
        startCooldown()
        processing.value = false
    })
    
    router.on('error', (errors: any) => {
        message.value = errors.email || 'Erro ao tentar enviar link.'
        messageType.value = 'error'
        processing.value = false
    })
    
    router.on('finish', () => {
        processing.value = false
    })
}
</script>

<template>
  <div class="flex flex-col md:flex-row justify-center items-center min-h-screen relative bg-[#0a0a0a]">
    <!-- Esquerda: logo + frase -->
    <div class="w-full md:w-1/2 flex flex-col justify-center items-center md:items-start px-8 md:px-20 mb-10 md:mb-0">
      <img src="/logobranca.webp" alt="SQUAGI" class="max-w-[250px] mb-4" />
      <p class="hidden md:block text-lg font-semibold leading-snug max-w-md text-center md:text-left text-white">
        Cresça tão rápido quanto o carregamento dessa página 🚀 e conte com os melhores serviços para isso acontecer.
      </p>
    </div>

    <!-- Direita: formulário -->
    <div class="w-full md:w-1/3 flex justify-center px-4 md:px-0">
      <div class="bg-black/0 md:bg-black/40 p-8 rounded-xl shadow-lg w-full max-w-sm text-white">
        <Head title="Recuperar senha" />

        <!-- message moved below submit button -->

        <form @submit="submit" class="flex flex-col gap-6">
          <div class="grid gap-4">
            <div class="grid gap-1">
              <label for="email" class="text-lg font-semibold text-white block mb-1">
                Esqueceu sua senha?
              </label>
              <p class="text-sm text-gray-200 leading-snug mb-3">
                Basta nos informar seu endereço de e-mail e enviaremos um link de redefinição para que você possa escolher uma nova senha.
              </p>
              <input
                id="email"
                v-model="email"
                @input="onEmailInput"
                type="email"
                name="email"
                autocomplete="off"
                required
                autofocus
                placeholder="Digite seu e-mail"
                class="bg-white text-black placeholder-gray-500 border-gray-300 focus:border-gray-500 focus:ring-0 rounded-md p-2"
              />
            </div>

            <button
              type="submit"
              class="w-full bg-blue-600 hover:bg-blue-700 text-white rounded-md py-2 mt-2 cursor-pointer"
              :class="{'opacity-50 cursor-not-allowed': processing || cooldownTimer > 0}"
              :disabled="processing || cooldownTimer > 0"
            >
              <span v-if="processing" class="inline-block animate-spin mr-2">⌛</span>
              <template v-if="cooldownTimer > 0">
                Aguarde {{ formatCooldown() }}
              </template>
              <template v-else>
                Recuperar senha
              </template>
            </button>

            <!-- Mensagem de status/error aparece abaixo do botão -->
            <div v-if="message" class="mt-3 text-center text-sm font-medium" :class="messageType === 'success' ? 'text-green-500' : 'text-red-400'">
              {{ message }}
            </div>

            <hr class="border-t border-gray-300 opacity-50" />

            <div class="text-center text-sm text-white">
              <Link href="/login" class="text-white hover:text-gray-300 no-underline">
                Lembrei minha senha
              </Link>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Versão -->
    <p class="absolute bottom-2 right-4 text-sm text-gray-500">
      Versão: {{ appVersion }}
    </p>
  </div>
</template>

<style scoped>
a,
a[href*="register"],
a[href*="login"],
a[href*="forgot-password"] {
  color: #ffffff !important;
  text-decoration: none !important;
  font-weight: 500;
  font-size: 14px;
  transition: color 0.3s ease;
}

a:hover {
  text-decoration: underline;
}

input[type="email"] {
  background-color: #fff !important;
  color: #000 !important;
  border: 1px solid #ccc !important;
  border-radius: 6px;
  padding: 8px 12px;
  outline: none !important;
  width: 100%;
  font-size: 14px;
}

input::placeholder {
  color: #000 !important;
  opacity: 0.6;
}

/* Fundo transparente no mobile e translúcido no desktop */
@media (max-width: 768px) {
  .bg-black\/0 {
    background-color: transparent !important;
  }
}
</style>
