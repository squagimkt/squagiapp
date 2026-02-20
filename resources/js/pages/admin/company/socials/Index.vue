<template>
  <AppLayout>
    <Head :title="`Redes Sociais — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="socials">
      <section class="px-3 sm:px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <h1 class="text-xl font-semibold text-white mb-6">Redes Sociais</h1>

        <!-- Form -->
        <form class="bg-neutral-900 border border-neutral-800 rounded-lg p-6" @submit="handleSubmit">
          <div class="space-y-6">
            <!-- Facebook -->
            <div>
              <label for="facebook" class="block text-sm font-medium text-neutral-300 mb-2">
                <span class="flex items-center gap-2">
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                  </svg>
                  Facebook
                </span>
              </label>
              <input
                id="facebook"
                v-model="form.facebook"
                type="url"
                placeholder="https://facebook.com/seu-perfil"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
              />
              <p v-if="errors.facebook" class="mt-1 text-xs text-red-500">{{ errors.facebook }}</p>
            </div>

            <!-- Instagram -->
            <div>
              <label for="instagram" class="block text-sm font-medium text-neutral-300 mb-2">
                <span class="flex items-center gap-2">
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M7.47 2h9.06C19.82 2 22 4.18 22 7.47v9.06c0 3.29-2.18 5.47-5.47 5.47H7.47C4.18 22 2 19.82 2 16.53V7.47C2 4.18 4.18 2 7.47 2zm-.04 1.5c-1.87 0-3.14 1.27-3.14 3.14v9.14c0 1.87 1.27 3.14 3.14 3.14h9.14c1.87 0 3.14-1.27 3.14-3.14V6.64c0-1.87-1.27-3.14-3.14-3.14H7.43zm9.24 2.36c.62 0 1.12.5 1.12 1.12s-.5 1.12-1.12 1.12-1.12-.5-1.12-1.12.5-1.12 1.12-1.12zM12 7c2.76 0 5 2.24 5 5s-2.24 5-5 5-5-2.24-5-5 2.24-5 5-5zm0 1.5c-1.93 0-3.5 1.57-3.5 3.5s1.57 3.5 3.5 3.5 3.5-1.57 3.5-3.5-1.57-3.5-3.5-3.5z"/>
                  </svg>
                  Instagram
                </span>
              </label>
              <input
                id="instagram"
                v-model="form.instagram"
                type="url"
                placeholder="https://instagram.com/seu-perfil"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
              />
              <p v-if="errors.instagram" class="mt-1 text-xs text-red-500">{{ errors.instagram }}</p>
            </div>

            <!-- YouTube -->
            <div>
              <label for="youtube" class="block text-sm font-medium text-neutral-300 mb-2">
                <span class="flex items-center gap-2">
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                  </svg>
                  YouTube
                </span>
              </label>
              <input
                id="youtube"
                v-model="form.youtube"
                type="url"
                placeholder="https://youtube.com/seu-canal"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
              />
              <p v-if="errors.youtube" class="mt-1 text-xs text-red-500">{{ errors.youtube }}</p>
            </div>

            <!-- TikTok -->
            <div>
              <label for="tiktok" class="block text-sm font-medium text-neutral-300 mb-2">
                <span class="flex items-center gap-2">
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.68v13.67a2.4 2.4 0 1 1-2.4-2.4c.29 0 .58.01.86.07V9.36a6.8 6.8 0 0 0-.85-.05A6.75 6.75 0 1 0 20.22 12.78v-3.66a9.04 9.04 0 0 0 5.18 1.61v-3.66a4.73 4.73 0 0 1-5.81-4.4z"/>
                  </svg>
                  TikTok
                </span>
              </label>
              <input
                id="tiktok"
                v-model="form.tiktok"
                type="url"
                placeholder="https://tiktok.com/@seu-perfil"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
              />
              <p v-if="errors.tiktok" class="mt-1 text-xs text-red-500">{{ errors.tiktok }}</p>
            </div>

            <!-- Telegram -->
            <div>
              <label for="telegram" class="block text-sm font-medium text-neutral-300 mb-2">
                <span class="flex items-center gap-2">
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M20.665 3.717l-17.73 6.837c-1.21.486-1.203 1.784-.165 2.1l4.3 1.381 10.177-6.287c.392-.242.812.197.503.567L8.546 14.41v4.547c0 .675.733.812 1.122.359l2.306-2.638 4.872 3.635c.923.686 2.318.236 2.526-1.164l3.595-17.113c.145-.697-.493-1.268-1.169-.824z"/>
                  </svg>
                  Telegram
                </span>
              </label>
              <input
                id="telegram"
                v-model="form.telegram"
                type="url"
                placeholder="https://t.me/seu-canal"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
              />
              <p v-if="errors.telegram" class="mt-1 text-xs text-red-500">{{ errors.telegram }}</p>
            </div>

            <!-- LinkedIn -->
            <div>
              <label for="linkedin" class="block text-sm font-medium text-neutral-300 mb-2">
                <span class="flex items-center gap-2">
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 0c6.627 0 12 5.373 12 12s-5.373 12-12 12S0 18.627 0 12 5.373 0 12 0m-2 9h-2.356v7h2.356V9zm1.175-2.556a1.366 1.366 0 1 1-2.732 0 1.366 1.366 0 0 1 2.732 0m7.681 5.426c0-2.117-1.119-3.681-2.905-3.681-1.337 0-2.119.738-2.481 1.438h-.036v-1.22h-2.277v7h2.356v-3.471c0-.913.174-1.793 1.302-1.793 1.108 0 1.124.994 1.124 1.852v3.412h2.356V11.87z"/>
                  </svg>
                  LinkedIn
                </span>
              </label>
              <input
                id="linkedin"
                v-model="form.linkedin"
                type="url"
                placeholder="https://linkedin.com/company/sua-empresa"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
              />
              <p v-if="errors.linkedin" class="mt-1 text-xs text-red-500">{{ errors.linkedin }}</p>
            </div>
          </div>

          <!-- Buttons -->
          <div class="flex gap-3 mt-8 pt-6 border-t border-neutral-700">
            <button
              type="submit"
              :disabled="loading"
              class="px-6 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors text-sm font-medium disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {{ loading ? 'Salvando...' : 'Salvar' }}
            </button>
          </div>
        </form>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'
import AppLayout from '@/Layouts/AppLayout.vue'
import CompanyLayout from '@/Components/CompanyLayout.vue'

const toast = useToast()

const props = defineProps({
  company: {
    type: Object,
    required: true,
  },
  social: {
    type: Object,
    required: true,
  },
})

const loading = ref(false)

const form = ref({
  facebook: props.social?.facebook || '',
  instagram: props.social?.instagram || '',
  youtube: props.social?.youtube || '',
  tiktok: props.social?.tiktok || '',
  telegram: props.social?.telegram || '',
  linkedin: props.social?.linkedin || '',
})

const errors = ref({})

const handleSubmit = async (e) => {
  e.preventDefault()
  loading.value = true
  errors.value = {}

  try {
    router.post(`/admin/companies/${props.company.id}/socials`, form.value, {
      onSuccess: () => {
        toast.success('Redes sociais atualizadas com sucesso!')
        loading.value = false
      },
      onError: (error) => {
        errors.value = error
        toast.error('Erro ao salvar as redes sociais')
        loading.value = false
      },
    })
  } catch (error) {
    console.error(error)
    toast.error('Erro inesperado')
    loading.value = false
  }
}
</script>
