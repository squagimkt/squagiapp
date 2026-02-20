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
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M12 18C15.3137 18 18 15.3137 18 12C18 8.68629 15.3137 6 12 6C8.68629 6 6 8.68629 6 12C6 15.3137 8.68629 18 12 18ZM12 16C14.2091 16 16 14.2091 16 12C16 9.79086 14.2091 8 12 8C9.79086 8 8 9.79086 8 12C8 14.2091 9.79086 16 12 16Z"/>
                    <path d="M18 5C17.4477 5 17 5.44772 17 6C17 6.55228 17.4477 7 18 7C18.5523 7 19 6.55228 19 6C19 5.44772 18.5523 5 18 5Z"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M1.65396 4.27606C1 5.55953 1 7.23969 1 10.6V13.4C1 16.7603 1 18.4405 1.65396 19.7239C2.2292 20.8529 3.14708 21.7708 4.27606 22.346C5.55953 23 7.23969 23 10.6 23H13.4C16.7603 23 18.4405 23 19.7239 22.346C20.8529 21.7708 21.7708 20.8529 22.346 19.7239C23 18.4405 23 16.7603 23 13.4V10.6C23 7.23969 23 5.55953 22.346 4.27606C21.7708 3.14708 20.8529 2.2292 19.7239 1.65396C18.4405 1 16.7603 1 13.4 1H10.6C7.23969 1 5.55953 1 4.27606 1.65396C3.14708 2.2292 2.2292 3.14708 1.65396 4.27606ZM13.4 3H10.6C8.88684 3 7.72225 3.00156 6.82208 3.0751C5.94524 3.14674 5.49684 3.27659 5.18404 3.43597C4.43139 3.81947 3.81947 4.43139 3.43597 5.18404C3.27659 5.49684 3.14674 5.94524 3.0751 6.82208C3.00156 7.72225 3 8.88684 3 10.6V13.4C3 15.1132 3.00156 16.2777 3.0751 17.1779C3.14674 18.0548 3.27659 18.5032 3.43597 18.816C3.81947 19.5686 4.43139 20.1805 5.18404 20.564C5.49684 20.7234 5.94524 20.8533 6.82208 20.9249C7.72225 20.9984 8.88684 21 10.6 21H13.4C15.1132 21 16.2777 20.9984 17.1779 20.9249C18.0548 20.8533 18.5032 20.7234 18.816 20.564C19.5686 20.1805 20.1805 19.5686 20.564 18.816C20.7234 18.5032 20.8533 18.0548 20.9249 17.1779C20.9984 16.2777 21 15.1132 21 13.4V10.6C21 8.88684 20.9984 7.72225 20.9249 6.82208C20.8533 5.94524 20.7234 5.49684 20.564 5.18404C20.1805 4.43139 19.5686 3.81947 18.816 3.43597C18.5032 3.27659 18.0548 3.14674 17.1779 3.0751C16.2777 3.00156 15.1132 3 13.4 3Z"/>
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
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 -3 20 20">
                    <g>
                      <path d="M19.776 8.617c0 0-0.191-1.336-0.777-1.923C18.232 5.895 17.453 5.557 16.54 5.52c-2.302-0.155-5.778-0.155-5.778-0.155h-0.004c0 0-3.476 0-5.778 0.155C3.067 5.557 2.288 5.895 1.503 6.694c-0.585 0.588-0.777 1.923-0.777 1.923C0.51 9.995 0.5 11.448 0.5 11.448c0 0 0.011 1.453 0.448 2.831c0.586 1.589 1.365 1.926 2.278 1.963C4.528 16.397 7.998 16.45 7.998 16.45h0.004c0 0 3.476 0 5.778-0.154c0.913-0.037 1.692-0.374 2.477-1.173c0.586-0.588 0.777-1.923 0.777-1.923c0.437-1.378 0.448-2.831 0.448-2.831S20.213 9.995 19.776 8.617zM8.174 14.348V9.547l4.005 2.401L8.174 14.348z"/>
                    </g>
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
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 32 32">
                    <path d="M16.656 1.029c1.637-0.025 3.262-0.012 4.886-0.025 0.054 2.031 0.878 3.859 2.189 5.213l-0.002-0.002c1.411 1.271 3.247 2.095 5.271 2.235l0.028 0.002v5.036c-1.912-0.048-3.71-0.489-5.331-1.247l0.082 0.034c-0.784-0.377-1.447-0.764-2.077-1.196l0.052 0.034c-0.012 3.649 0.012 7.298-0.025 10.934-0.103 1.853-0.719 3.543-1.707 4.954l0.020-0.031c-1.652 2.366-4.328 3.919-7.371 4.011l-0.014 0c-0.123 0.006-0.268 0.009-0.414 0.009-1.73 0-3.347-0.482-4.725-1.319l0.040 0.023c-2.508-1.509-4.238-4.091-4.558-7.094l-0.004-0.041c-0.025-0.625-0.037-1.25-0.012-1.862 0.49-4.779 4.494-8.476 9.361-8.476 0.547 0 1.083 0.047 1.604 0.136l-0.056-0.008c0.025 1.849-0.050 3.699-0.050 5.548-0.423-0.153-0.911-0.242-1.42-0.242-1.868 0-3.457 1.194-4.045 2.861l-0.009 0.030c-0.133 0.427-0.21 0.918-0.21 1.426 0 0.206 0.013 0.41 0.037 0.61l-0.002-0.024c0.332 2.046 2.086 3.59 4.201 3.59 0.061 0 0.121-0.001 0.181-0.004l-0.009 0c1.463-0.044 2.733-0.831 3.451-1.994l0.010-0.018c0.267-0.372 0.45-0.822 0.511-1.311l0.001-0.014c0.125-2.237 0.075-4.461 0.087-6.698 0.012-5.036-0.012-10.060 0.025-15.083z"/>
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
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M23.1117 4.49449C23.4296 2.94472 21.9074 1.65683 20.4317 2.227L2.3425 9.21601C0.694517 9.85273 0.621087 12.1572 2.22518 12.8975L6.1645 14.7157L8.03849 21.2746C8.13583 21.6153 8.40618 21.8791 8.74917 21.968C9.09216 22.0568 9.45658 21.9576 9.70712 21.707L12.5938 18.8203L16.6375 21.8531C17.8113 22.7334 19.5019 22.0922 19.7967 20.6549L23.1117 4.49449ZM3.0633 11.0816L21.1525 4.0926L17.8375 20.2531L13.1 16.6999C12.7019 16.4013 12.1448 16.4409 11.7929 16.7928L10.5565 18.0292L10.928 15.9861L18.2071 8.70703C18.5614 8.35278 18.5988 7.79106 18.2947 7.39293C17.9906 6.99479 17.4389 6.88312 17.0039 7.13168L6.95124 12.876L3.0633 11.0816ZM8.17695 14.4791L8.78333 16.6015L9.01614 15.321C9.05253 15.1209 9.14908 14.9366 9.29291 14.7928L11.5128 12.573L8.17695 14.4791Z"/>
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
                  <svg class="w-4 h-4" fill="currentColor" viewBox="-143 145 512 512">
                    <path d="M329,145h-432c-22.1,0-40,17.9-40,40v432c0,22.1,17.9,40,40,40h432c22.1,0,40-17.9,40-40V185C369,162.9,351.1,145,329,145z M41.4,508.1H-8.5V348.4h49.9V508.1z M15.1,328.4h-0.4c-18.1,0-29.8-12.2-29.8-27.7c0-15.8,12.1-27.7,30.5-27.7c18.4,0,29.7,11.9,30.1,27.7C45.6,316.1,33.9,328.4,15.1,328.4z M241,508.1h-56.6v-82.6c0-21.6-8.8-36.4-28.3-36.4c-14.9,0-23.2,10-27,19.6c-1.4,3.4-1.2,8.2-1.2,13.1v86.3H71.8c0,0,0.7-146.4,0-159.7h56.1v25.1c3.3-11,21.2-26.6,49.8-26.6c35.5,0,63.3,23,63.3,72.4V508.1z"/>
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
