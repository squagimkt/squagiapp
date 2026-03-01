<template>
  <AppLayout>
    <Head :title="`Configuração de Pagamento — ${user?.first_name || ''} ${user?.last_name || ''}`" />

    <CollaboratorLayout :collaborator="user" current="payment-settings">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center justify-between mb-5">
          <h1 class="text-lg font-semibold text-white truncate mb-1 pt-1">Configuração de Pagamento</h1>
        </div>

        <!-- Settings Form -->
        <form @submit.prevent="submit" class="space-y-4 bg-neutral-900 p-4 rounded mb-6">
          <p class="text-sm text-neutral-400 mb-4">Configure os valores de comissão para cada tipo de serviço entregue por este colaborador.</p>

          <!-- Logo Section -->
          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-sm font-semibold text-white mb-3">Logotipos</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Desenvolvimento</label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">R$</span>
                  <input 
                    v-model="form.logo_development" 
                    type="number" 
                    step="0.01" 
                    min="0"
                    class="w-full mt-0 p-2 pl-8 rounded bg-neutral-700 text-neutral-100 border border-neutral-600" 
                    placeholder="0,00"
                  />
                </div>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Vetorização</label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">R$</span>
                  <input 
                    v-model="form.logo_vectorization" 
                    type="number" 
                    step="0.01" 
                    min="0"
                    class="w-full mt-0 p-2 pl-8 rounded bg-neutral-700 text-neutral-100 border border-neutral-600" 
                    placeholder="0,00"
                  />
                </div>
              </div>
            </div>
          </div>

          <!-- Arte Section -->
          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-sm font-semibold text-white mb-3">Artes</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm text-neutral-300 mb-1">Feed</label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">R$</span>
                  <input 
                    v-model="form.art_feed" 
                    type="number" 
                    step="0.01" 
                    min="0"
                    class="w-full mt-0 p-2 pl-8 rounded bg-neutral-700 text-neutral-100 border border-neutral-600" 
                    placeholder="0,00"
                  />
                </div>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Story</label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">R$</span>
                  <input 
                    v-model="form.art_story" 
                    type="number" 
                    step="0.01" 
                    min="0"
                    class="w-full mt-0 p-2 pl-8 rounded bg-neutral-700 text-neutral-100 border border-neutral-600" 
                    placeholder="0,00"
                  />
                </div>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Feed + Story</label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">R$</span>
                  <input 
                    v-model="form.art_feed_story" 
                    type="number" 
                    step="0.01" 
                    min="0"
                    class="w-full mt-0 p-2 pl-8 rounded bg-neutral-700 text-neutral-100 border border-neutral-600" 
                    placeholder="0,00"
                  />
                </div>
              </div>

              <div>
                <label class="block text-sm text-neutral-300 mb-1">Customizado</label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">R$</span>
                  <input 
                    v-model="form.art_custom" 
                    type="number" 
                    step="0.01" 
                    min="0"
                    class="w-full mt-0 p-2 pl-8 rounded bg-neutral-700 text-neutral-100 border border-neutral-600" 
                    placeholder="0,00"
                  />
                </div>
              </div>
            </div>
          </div>

          <div class="flex items-center justify-between gap-2 pt-2">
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
              <button :disabled="isSubmitting" type="button" @click="resetForm"
                class="px-4 py-2 bg-neutral-700 rounded text-neutral-100 hover:cursor-pointer hover:bg-neutral-600 disabled:opacity-50">
                Resetar
              </button>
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
import { reactive, ref } from 'vue'
import { useToast } from 'vue-toastification'

const page = usePage()
const user = (page.props as any).user || null
const settings = (page.props as any).settings || {}
const toast = useToast()

const form = reactive({
  logo_development: settings?.logo_development || 0,
  logo_vectorization: settings?.logo_vectorization || 0,
  art_feed: settings?.art_feed || 0,
  art_story: settings?.art_story || 0,
  art_feed_story: settings?.art_feed_story || 0,
  art_custom: settings?.art_custom || 0,
})

const isSubmitting = ref(false)

async function submit() {
  form.logo_development = settings?.logo_development || 0
  form.logo_vectorization = settings?.logo_vectorization || 0
  form.art_feed = settings?.art_feed || 0
  form.art_story = settings?.art_story || 0
  form.art_feed_story = settings?.art_feed_story || 0
  form.art_custom = settings?.art_custom || 0
}

async function submit() {
  if (!user) return

  try {
    isSubmitting.value = true

    await router.post(`/admin/collaborators/${user.id}/payment-settings`, form, {
      onSuccess: () => {
        toast.success('Configurações de pagamento atualizadas com sucesso!')
        router.reload({ only: ['settings', 'flash'] })
      },
      onError: (errors) => {
        if (errors && Object.keys(errors).length) {
          const first = Object.values(errors)[0]
          const message = Array.isArray(first) ? first[0] : String(first)
          toast.error(message)
        } else {
          toast.error('Erro ao atualizar configurações')
        }
      }
    })
  } catch (error) {
    toast.error('Erro ao tentar atualizar configurações')
  } finally {
    isSubmitting.value = false
  }
}
</script>

<style scoped>
.animate-spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
</style>
