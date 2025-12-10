<template>
  <AppLayout>

    <Head :title="title" />

    <section>
      <div class="max-w-5xl w-full ml-0 pl-0">
        <settings-shell :active-tab="'profile'">
          <template #default="{ active }">
            <div class="bg-transparent md:bg-[#0a0a0a] p-4 md:p-4 md:rounded-lg shadow-none">
              <div class="mb-6">
                <h2 class="text-lg font-semibold mb-1">Informações do perfil</h2>
                <p class="text-sm text-neutral-400">Atualize seu nome e endereço de e-mail</p>
              </div>

              <div v-if="active === 'profile'">

                <div class="w-full md:max-w-md">
                  <form @submit.prevent="submit" class="flex flex-col gap-4 border-b border-neutral-800 pb-6 mb-6">
                    <div class="max-w-md">
                      <label class="block text-sm mb-1">Primeiro nome</label>
                      <input v-model="form.first_name" type="text" class="custom-input" @input="onFirstNameInput" />
                      <div v-if="firstNameError || errors.first_name" class="text-red-500 text-sm">
                        {{ firstNameError || errors.first_name }}
                      </div>
                    </div>

                    <div class="max-w-md">
                      <label class="block text-sm mb-1">Sobrenome</label>
                      <input v-model="form.last_name" type="text" class="custom-input" @input="onLastNameInput" />
                      <div v-if="lastNameError || errors.last_name" class="text-red-500 text-sm">
                        {{ lastNameError || errors.last_name }}
                      </div>
                    </div>

                    <div class="max-w-md">
                      <label class="block text-sm mb-1">E-mail</label>
                      <input v-model="form.email" type="email" class="custom-input" />
                      <div v-if="errors.email" class="text-red-500 text-sm">{{ errors.email }}</div>
                    </div>

                    <div class="max-w-md">
                      <label class="block text-sm mb-1">WhatsApp / Telefone</label>
                      <input v-model="phoneDisplay" @input="onPhoneInput" type="tel" class="custom-input"
                        placeholder="(11) 99999-9999" />
                      <div v-if="errors.phone" class="text-red-500 text-sm">{{ errors.phone }}</div>
                    </div>

                    <div class="pt-2">
                      <button :disabled="submitting || !hasChanges"
                        class="bg-white hover:bg-neutral-100 text-black rounded-md py-2 px-4 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        {{ submitting ? 'Atualizando...' : 'Atualizar' }}
                      </button>
                      <span v-if="message" class="ml-4 text-sm"
                        :class="message.toLowerCase().includes('sucesso') ? 'text-green-400' : 'text-red-500'">
                        {{ message }}
                      </span>
                    </div>
                  </form>

                  <div class="mt-6">
                    <div class="bg-red-950/30 border border-red-900/50 rounded-lg p-4">
                      <h3 class="text-red-500 text-lg font-medium mb-2">Excluir conta</h3>
                      <p class="text-sm text-neutral-400 mb-4">Uma vez excluída, sua conta não poderá ser recuperada.
                      </p>
                      <div class="flex items-center justify-between">
                        <button type="button"
                          class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700 cursor-pointer"
                          @click="showDeleteModal = true">
                          Excluir conta
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div v-else-if="active === 'password'">
                <div class="text-sm text-neutral-400">Aqui você poderá alterar sua senha.</div>
              </div>
            </div>
          </template>
        </settings-shell>
      </div>
    </section>

    <!-- Modal de confirmação -->
    <div v-if="showDeleteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
      <div class="bg-[#0a0a0a] p-6 rounded-lg max-w-md w-full mx-4" v-click-outside="() => showDeleteModal = false">
        <h3 class="text-lg font-semibold mb-4">Excluir conta</h3>
        <p class="text-sm text-neutral-400 mb-4">
          Por favor, digite sua senha para confirmar a exclusão da conta. Esta ação não pode ser desfeita.
        </p>
        <form @submit.prevent="deleteAccount" class="space-y-4">
          <div>
            <input v-model="deleteForm.password" type="password" class="custom-input" placeholder="Digite sua senha"
              required />
            <p v-if="deleteForm.error" class="text-red-500 text-sm mt-1">{{ deleteForm.error }}</p>
          </div>
          <div class="flex justify-end gap-3">
            <button type="button" class="px-4 py-2 text-sm cursor-pointer hover:text-neutral-400"
              @click="showDeleteModal = false" :disabled="deleteForm.deleting">
              Cancelar
            </button>
            <button type="submit"
              class="bg-red-600 text-white px-4 py-2 rounded-md text-sm cursor-pointer hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed"
              :disabled="deleteForm.deleting">
              {{ deleteForm.deleting ? 'Excluindo...' : 'Excluir conta' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import SettingsShell from '@/components/settings/SettingsShell.vue'
import { Head } from '@inertiajs/vue3'
import { ref, reactive, defineComponent, computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'


const toast = useToast()
// Componente local de título
const ProfileHeading = defineComponent({
  props: {
    title: {
      type: String,
      required: true
    }
  },
  template: `
    <h2 class="text-lg font-semibold">{{ title }}</h2>
  `
})

const page = usePage()
const user = page.props.auth?.user || {}

const title = ref('Perfil')
const showDeleteModal = ref(false)
const deleteForm = reactive({
  password: '',
  deleting: false,
  error: ''
})

// Guardar os valores iniciais para comparação
const initialValues = {
  first_name: user.first_name || '',
  last_name: user.last_name || '',
  email: user.email || '',
  phone: user.phone || ''
}

const form = reactive({
  first_name: user.first_name || '',
  last_name: user.last_name || '',
  email: user.email || '',
  phone: user.phone || ''
})

const phoneDisplay = ref(formatPhone(form.phone || ''))
const errors = reactive<{ [k: string]: string }>({})
const message = ref('')
const submitting = ref(false)
const firstNameError = ref('')
const lastNameError = ref('')
const phoneError = ref('')

// Computed para verificar se houve mudanças
const hasChanges = computed(() => {
  return form.first_name !== initialValues.first_name ||
    form.last_name !== initialValues.last_name ||
    form.email !== initialValues.email ||
    form.phone !== initialValues.phone
})

function capitalize(s: string) {
  if (!s) return ''
  s = s.trim()
  return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase()
}

function onFirstNameInput(e: Event) {
  const target = e.target as HTMLInputElement
  const v = target.value.trim()
  if (!v) {
    form.first_name = ''
    firstNameError.value = 'O primeiro nome é obrigatório.'
    target.value = ''
    return
  }
  const parts = v.split(/\s+/)
  firstNameError.value = parts.length > 1 ? 'Apenas uma palavra é permitida no primeiro nome.' : ''
  const token = capitalize(parts[0])
  target.value = token
  form.first_name = token
}

function onLastNameInput(e: Event) {
  const target = e.target as HTMLInputElement
  const v = target.value.trim()
  if (!v) {
    form.last_name = ''
    lastNameError.value = 'O sobrenome é obrigatório.'
    target.value = ''
    return
  }
  const parts = v.split(/\s+/)
  lastNameError.value = parts.length > 1 ? 'Apenas uma palavra é permitida no sobrenome.' : ''
  const token = capitalize(parts[0])
  target.value = token
  form.last_name = token
}

function formatPhone(digits: string) {
  if (!digits) return ''
  const cleaned = digits.replace(/\D/g, '')
  if (cleaned.length <= 10)
    return cleaned.replace(/^(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3').replace(/-$/, '')
  return cleaned.replace(/^(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3').replace(/-$/, '')
}

function onPhoneInput(e: Event) {
  const t = e.target as HTMLInputElement
  const raw = t.value || ''
  let digits = raw.replace(/\D/g, '')
  if (digits.length > 11) digits = digits.slice(0, 11)
  form.phone = digits
  phoneDisplay.value = formatPhone(digits)
  t.value = phoneDisplay.value
}

async function deleteAccount() {
  if (!deleteForm.password) {
    deleteForm.error = 'A senha é obrigatória'
    return
  }

  deleteForm.deleting = true
  deleteForm.error = ''

  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

  try {
    // 1️⃣ Exclui a conta
    const res = await fetch('/settings/delete-account', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        Accept: 'application/json'
      },
      credentials: 'same-origin',
      body: JSON.stringify({ password: deleteForm.password })
    })

    if (res.ok) {
      // 2️⃣ Logout via POST para evitar erro Method Not Allowed
      await fetch('/logout', {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': token,
          Accept: 'application/json'
        },
        credentials: 'same-origin'
      })

      // 3️⃣ Redireciona para a página inicial ou login
      window.location.href = '/'
    } else if (res.status === 422) {
      const data = await res.json()
      deleteForm.error = data.message || 'Senha incorreta'
    } else {
      deleteForm.error = 'Erro ao excluir conta'
    }
  } catch (err) {
    deleteForm.error = 'Erro na requisição'
  } finally {
    deleteForm.deleting = false
  }
}


async function submit() {
  submitting.value = true
  // Limpeza dos erros locais para evitar mostrar o 'message' duplicado
  errors.first_name = errors.last_name = errors.email = errors.phone = ''
  message.value = ''
  firstNameError.value = ''
  lastNameError.value = ''
  phoneError.value = ''

  // 1. Validações Locais
  if (!form.first_name) {
    firstNameError.value = 'O primeiro nome é obrigatório.'
    submitting.value = false
    return
  }
  if (!form.last_name) {
    lastNameError.value = 'O sobrenome é obrigatório.'
    submitting.value = false
    return
  }
  if (form.phone && form.phone.replace(/\D/g, '').length < 10) {
    phoneError.value = 'O telefone deve ter entre 10 e 11 dígitos.'
    submitting.value = false
    return
  }

  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

  try {
    // 2. Requisição PATCH
    const res = await fetch('/settings/profile', {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        Accept: 'application/json'
      },
      credentials: 'same-origin',
      body: JSON.stringify(form)
    })

    // 3. Ler o JSON (sempre que a requisição não falha na rede)
    let data = { message: 'Erro ao salvar.' };
    try {
      data = await res.json();
    } catch (e) {
      // Se não for JSON (erro 500 sem body JSON), usa o status text como mensagem
      data.message = res.statusText || 'Erro desconhecido.';
    }


    if (res.ok) {
      // 4. SUCESSO (Status 200-299)
      toast.success(data.message || 'Perfil atualizado com sucesso.');
      message.value = '' // Limpa a mensagem estática

      // 5. Isolar a Recarga do Inertia (para evitar que falhas de recarga disparem o 'catch' externo)
      try {
        // Recarrega apenas a prop 'user' para atualizar o nome na sidebar e o formulário
        await router.reload({ only: ['user'], preserveScroll: true });
      } catch (reloadError) {
        console.error("Erro ao recarregar Inertia após sucesso:", reloadError);
      }

    } else if (res.status === 422) {
      // 6. ERRO DE VALIDAÇÃO (Status 422)
      if (data.errors) {
        let errorMessage = 'Erro de validação. Verifique os campos.';

        // Lógica de erro de campos únicos (do seu código anterior)
        const emailUnique = data.errors.email && data.errors.email.includes('validation.unique')
        const phoneUnique = data.errors.phone && data.errors.phone.includes('validation.unique')

        if (emailUnique && phoneUnique) {
          errorMessage = 'E-mail e WhatsApp já cadastrados.';
        } else if (emailUnique) {
          errorMessage = 'E-mail já cadastrado.';
        } else if (phoneUnique) {
          errorMessage = 'WhatsApp já cadastrado.';
        } else {
          const firstError = Object.values(data.errors)[0]
          errorMessage = Array.isArray(firstError) ? firstError[0] : firstError;
        }

        // Exibe o Toast de erro (barra vermelha)
        toast.error(errorMessage);
        message.value = errorMessage; // Mantém o erro no span estático
      }
    } else {
      // 7. OUTROS ERROS (Ex: 500, 403)
      const msg = 'Erro ao salvar: ' + (data.message || res.statusText);
      toast.error(msg);
      message.value = msg;
    }
  } catch (err) {
    // 8. FALHA DE REDE (Rejeição do fetch)
    toast.error('Erro na requisição');
    message.value = 'Erro na requisição';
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
</style>
