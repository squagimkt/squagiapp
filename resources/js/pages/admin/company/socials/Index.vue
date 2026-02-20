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
                    <rect width="24" height="24" fill="none"/>
                    <rect x="2" y="2" width="20" height="20" rx="5" ry="5" fill="none" stroke="currentColor" stroke-width="2"/>
                    <circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/>
                    <circle cx="17.5" cy="6.5" r="1.5" fill="currentColor"/>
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
                    <path d="M19.498 6.186a3.016 3.016 0 0 0-2.122-2.136C15.505 3.545 8 3.545 8 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C20 15.93 20 12 20 12s0-3.93-.502-5.814z"/>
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
                    <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a11.955 11.955 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.15.325-.455.922-.674 3.6-1.14 6.622-1.497 8.023-1.25.713.074 1.077.36 1.313.822z"/>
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
                    <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z"/>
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
            <Link
              :href="`/admin/companies/${company.id}`"
              class="px-6 py-2 bg-neutral-800 hover:bg-neutral-700 text-neutral-300 rounded cursor-pointer transition-colors text-sm font-medium"
            >
              Cancelar
            </Link>
          </div>
        </form>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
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
