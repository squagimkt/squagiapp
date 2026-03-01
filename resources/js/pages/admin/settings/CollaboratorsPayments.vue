<template>
  <AppLayout>
    <Head title="Configurar Ganhos por Serviço" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Configurar Ganhos por Serviço</h1>
      </div>

      <form @submit.prevent="submit" class="max-w-2xl">
        <!-- Logo Section -->
        <div class="bg-neutral-900 border border-neutral-700 rounded-lg p-6 mb-6">
          <h2 class="text-xl font-semibold text-white mb-4">Logo</h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Desenvolvimento -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Desenvolvimento
              </label>
              <div class="relative">
                <span class="absolute left-3 top-2 text-neutral-400">R$</span>
                <input
                  v-model.number="form.logo_development"
                  type="number"
                  step="0.01"
                  min="0"
                  class="w-full pl-10 pr-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white focus:outline-none focus:border-blue-500"
                />
              </div>
            </div>

            <!-- Vetorização -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Vetorização
              </label>
              <div class="relative">
                <span class="absolute left-3 top-2 text-neutral-400">R$</span>
                <input
                  v-model.number="form.logo_vectorization"
                  type="number"
                  step="0.01"
                  min="0"
                  class="w-full pl-10 pr-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white focus:outline-none focus:border-blue-500"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- Art Section -->
        <div class="bg-neutral-900 border border-neutral-700 rounded-lg p-6 mb-6">
          <h2 class="text-xl font-semibold text-white mb-4">Arte</h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Feed -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Feed
              </label>
              <div class="relative">
                <span class="absolute left-3 top-2 text-neutral-400">R$</span>
                <input
                  v-model.number="form.art_feed"
                  type="number"
                  step="0.01"
                  min="0"
                  class="w-full pl-10 pr-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white focus:outline-none focus:border-blue-500"
                />
              </div>
            </div>

            <!-- Story -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Story
              </label>
              <div class="relative">
                <span class="absolute left-3 top-2 text-neutral-400">R$</span>
                <input
                  v-model.number="form.art_story"
                  type="number"
                  step="0.01"
                  min="0"
                  class="w-full pl-10 pr-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white focus:outline-none focus:border-blue-500"
                />
              </div>
            </div>

            <!-- Feed + Story -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Feed + Story
              </label>
              <div class="relative">
                <span class="absolute left-3 top-2 text-neutral-400">R$</span>
                <input
                  v-model.number="form.art_feed_story"
                  type="number"
                  step="0.01"
                  min="0"
                  class="w-full pl-10 pr-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white focus:outline-none focus:border-blue-500"
                />
              </div>
            </div>

            <!-- Custom -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Custom / Especial
              </label>
              <div class="relative">
                <span class="absolute left-3 top-2 text-neutral-400">R$</span>
                <input
                  v-model.number="form.art_custom"
                  type="number"
                  step="0.01"
                  min="0"
                  class="w-full pl-10 pr-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white focus:outline-none focus:border-blue-500"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- Buttons -->
        <div class="flex gap-3 mb-6">
          <button
            type="submit"
            :disabled="loading"
            class="px-6 py-2 bg-blue-600 text-white rounded font-semibold hover:bg-blue-700 disabled:bg-gray-600 transition"
          >
            {{ loading ? 'Salvando...' : 'Salvar Configurações' }}
          </button>
          <button
            type="button"
            @click="resetForm"
            class="px-6 py-2 bg-neutral-700 text-white rounded font-semibold hover:bg-neutral-600 transition"
          >
            Resetar
          </button>
        </div>

        <!-- Message -->
        <div v-if="message" :class="[
          'p-4 rounded',
          messageType === 'success'
            ? 'bg-green-900 text-green-200'
            : 'bg-red-900 text-red-200'
        ]">
          {{ message }}
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, reactive } from 'vue'

const page = usePage()
const props = page.props as any
const loading = ref(false)
const message = ref('')
const messageType = ref<'success' | 'error'>('success')

const form = reactive({
  logo_development: props.settings?.logo_development || 0,
  logo_vectorization: props.settings?.logo_vectorization || 0,
  art_feed: props.settings?.art_feed || 0,
  art_story: props.settings?.art_story || 0,
  art_feed_story: props.settings?.art_feed_story || 0,
  art_custom: props.settings?.art_custom || 0,
})

function submit() {
  loading.value = true

  router.post('/admin/settings/collaborators-payments', form, {
    onSuccess: () => {
      message.value = 'Configurações salvas com sucesso!'
      messageType.value = 'success'
      setTimeout(() => {
        message.value = ''
      }, 4000)
    },
    onError: () => {
      message.value = 'Erro ao salvar configurações'
      messageType.value = 'error'
    },
    onFinish: () => {
      loading.value = false
    }
  })
}

function resetForm() {
  form.logo_development = props.settings?.logo_development || 0
  form.logo_vectorization = props.settings?.logo_vectorization || 0
  form.art_feed = props.settings?.art_feed || 0
  form.art_story = props.settings?.art_story || 0
  form.art_feed_story = props.settings?.art_feed_story || 0
  form.art_custom = props.settings?.art_custom || 0
}
</script>
