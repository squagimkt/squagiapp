<template>
  <AppLayout>
    <Head title="Senha" />

    <section>
      <div class="max-w-5xl w-full">
        <settings-shell :active-tab="'password'">
          <template #default="{ active }">
            <div class="bg-transparent md:bg-[#0a0a0a] p-4 md:p-4 md:rounded-lg shadow-none">
              <div class="mb-6">
                <h2 class="text-lg font-semibold mb-1">Configurações</h2>
                <p class="text-sm text-neutral-400">Gerencie sua senha de acesso</p>
              </div>

              <div v-if="active === 'password'">
                <form @submit.prevent="submit" class="flex flex-col gap-4">
                  <div class="max-w-md space-y-4">
                    <div>
                      <label class="block text-sm mb-1">Senha atual</label>
                      <input v-model="current_password" type="password" class="custom-input" />
                    </div>

                    <div>
                      <label class="block text-sm mb-1">Nova senha</label>
                      <input v-model="password" type="password" class="custom-input" />
                    </div>

                    <div>
                      <label class="block text-sm mb-1">Confirmar nova senha</label>
                      <input v-model="password_confirmation" type="password" class="custom-input" />
                    </div>
                  </div>

                  <div class="pt-2">
                    <button 
                      :disabled="submitting" 
                      class="bg-white hover:bg-gray-100 text-black rounded-md py-2 px-4 text-sm"
                    >
                      {{ submitting ? 'Alterando...' : 'Alterar senha' }}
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
import { ref } from 'vue'

const current_password = ref('')
const password = ref('')
const password_confirmation = ref('')
const submitting = ref(false)
const message = ref('')

async function submit() {
  submitting.value = true
  message.value = ''

  // Validação frontend
  if (!current_password.value) {
    message.value = 'A senha atual é obrigatória.'
    submitting.value = false
    return
  }

  if (!password.value) {
    message.value = 'A nova senha é obrigatória.'
    submitting.value = false
    return
  }

  if (password.value.length < 8) {
    message.value = 'A nova senha deve ter no mínimo 8 caracteres.'
    submitting.value = false
    return
  }

  if (password.value !== password_confirmation.value) {
    message.value = 'As senhas não conferem.'
    submitting.value = false
    return
  }

  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

  try {
    const res = await fetch('/settings/password', {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      credentials: 'same-origin',
      body: JSON.stringify({
        current_password: current_password.value,
        password: password.value,
        password_confirmation: password_confirmation.value
      })
    })

    if (res.ok) {
      message.value = 'Senha atualizada com sucesso.'
      current_password.value = ''
      password.value = ''
      password_confirmation.value = ''
    } else {
      const data = await res.json()
      if (data.errors) {
        // Exibe o primeiro erro encontrado
        const firstError = Object.values(data.errors)[0]
        message.value = Array.isArray(firstError) ? firstError[0] : firstError
      } else {
        message.value = data.message || 'Erro ao alterar senha.'
      }
    }
  } catch (err) {
    message.value = 'Erro na requisição.'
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
