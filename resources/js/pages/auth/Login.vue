<script setup lang="ts">
import { Head, Link, usePage, router } from '@inertiajs/vue3'
import { ref, onMounted } from 'vue'

const email = ref('')
const password = ref('')
const remember = ref(false)
const message = ref('')
const loading = ref(false)
const page = usePage()

// 🔹 Texto dinâmico baseado no parâmetro 'title' da URL
const dynamicTitle = ref(
  'Cresça tão rápido quanto o carregamento dessa página 🚀 e conte com os melhores serviços para isso acontecer.'
);

onMounted(() => {
  const params = new URLSearchParams(window.location.search);
  const titleParam = params.get('title');
  if (titleParam) {
    dynamicTitle.value = decodeURIComponent(titleParam);
  }

  // Redirect logged-in users away from auth pages
  if ((page.props as any).auth?.user) {
    router.visit('/dashboard')
  }
});

function submit() {
  message.value = ''
  loading.value = true

  // Converte o email para minúsculo antes de enviar
  const emailLower = email.value.toLowerCase()

  // Usar o router do Inertia em vez de fetch direto
  router.post('/login', 
    { 
      email: emailLower, 
      password: password.value, 
      remember: remember.value 
    },
    {
      preserveState: false,
      preserveScroll: false,
      onError: (errors) => {
        loading.value = false
        // Se houver erro de validação, pegar a primeira mensagem
        if (errors.message) {
          message.value = errors.message
        } else if (errors.email) {
          message.value = errors.email
        } else if (errors.password) {
          message.value = errors.password
        } else {
          message.value = 'Erro ao tentar logar'
        }
      },
      onFinish: () => {
        loading.value = false
      }
    }
  )
}
</script>

<template>
  <div class="flex flex-col md:flex-row justify-center items-center min-h-screen relative bg-[#0a0a0a]">
    <!-- Esquerda: logo + frase -->
    <div class="w-full md:w-1/2 flex flex-col justify-center items-center md:items-start px-8 md:px-20 mb-10 md:mb-0">
      <img src="/logobranca.webp" alt="SQUAGI" class="max-w-[250px] mb-4" />
      <p class="hidden md:block text-lg font-semibold leading-snug max-w-md text-center md:text-left text-white">
        {{ dynamicTitle }}
      </p>
    </div>

    <!-- Direita: formulário -->
    <div class="w-full md:w-1/3 flex justify-center px-4 md:px-0">
      <div class="bg-black/0 md:bg-black/40 p-8 rounded-xl shadow-lg w-full max-w-sm">
        <form @submit.prevent="submit" class="flex flex-col gap-6">
          <div class="grid gap-4">
            <!-- Campo E-mail -->
            <div class="grid gap-1">
              <input
                v-model="email"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="E-mail"
                class="bg-white text-black placeholder-gray-500 border-gray-300 focus:border-gray-500 focus:ring-0 rounded-md p-2"
              />
            </div>

            <!-- Campo Senha -->
            <div class="grid gap-1">
              <input
                v-model="password"
                type="password"
                required
                autocomplete="current-password"
                placeholder="Senha"
                class="bg-white text-black placeholder-gray-500 border-gray-300 focus:border-gray-500 focus:ring-0 rounded-md p-2"
              />
            </div>

            <!-- Lembrar e recuperar -->
            <div class="flex items-center justify-between text-sm">
              <label for="remember" class="flex items-center space-x-2 text-white">
                <input type="checkbox" v-model="remember" id="remember" class="rounded border-gray-300" />
                <span>Lembrar-me</span>
              </label>

              <Link
                href="/forgot-password"
                class="text-white hover:text-gray-300 no-underline"
              >
                Esqueceu a senha?
              </Link>
            </div>

            <!-- Mensagem de erro -->
            <div v-if="message" class="text-red-500 text-sm">{{ message }}</div>

            <!-- Botão entrar -->
            <button
              type="submit"
              :disabled="loading"
              class="w-full bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white rounded-md py-2 mt-2 cursor-pointer disabled:cursor-not-allowed"
            >
              {{ loading ? 'Entrando...' : 'ENTRAR' }}
            </button>

            <!-- Separador -->
            <hr
              class="q-separator q-separator--horizontal"
              role="separator"
              aria-orientation="horizontal"
              style="border: none; border-top: 1px solid #ccc; height: 0; opacity: 1;"
            />

            <!-- Criar nova conta -->
            <div class="flex flex-col gap-2 mt-2 text-center">
              <Link
                href="/register"
                class="bg-green-600 hover:bg-green-700 text-white py-2 rounded-md block no-underline"
              >
                CRIAR NOVA CONTA
              </Link>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Versão -->
    <p class="absolute bottom-2 right-4 text-sm text-gray-500">
      Versão: 1.0
    </p>
  </div>
</template>

<style scoped>
/* Estilo unificado para links */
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

a[href="/register"] {
  display: block;
  background-color: #09b63c;
  color: #fff !important;
  text-decoration: none !important;
  padding: 8px 16px;
  border-radius: 6px;
  font-weight: 500;
  transition: background-color 0.3s ease;
}

a[href="/register"]:hover {
  background-color: #079431e1;
}

/* Inputs */
input[type="text"],
input[type="email"],
input[type="password"] {
  background-color: #fff !important;
  color: #000 !important;
  border: 1px solid #ccc !important;
  border-radius: 6px;
  padding: 8px 12px;
  box-shadow: none !important;
  outline: none !important;
  width: 100%;
  font-size: 14px;
}

input::placeholder {
  color: #000 !important;
  opacity: 0.6;
}

/* Remove cinza residual do modo escuro */
.dark input {
  background-color: #fff !important;
  color: #000 !important;
}
</style>
