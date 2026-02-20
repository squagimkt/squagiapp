<template>
  <AppLayout>
    <Head :title="`Site — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="site">
      <section class="px-2 sm:px-3 md:px-4 lg:px-6 pt-0 pb-4 md:pb-6 w-full overflow-x-hidden">
        <!-- Header with Title -->
        <div class="mb-4 sm:mb-5 w-full">
          <h1 class="text-base sm:text-lg font-semibold text-white">Gerenciar Site</h1>
        </div>

        <!-- Form Container -->
        <div class="bg-neutral-900 border border-neutral-800 rounded-lg p-4 sm:p-6 w-full">
          <div class="space-y-4">
            <!-- Hospedagem Status -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-3">
                Tem Hospedagem Ativa?
              </label>
              <div class="flex gap-4">
                <label class="flex items-center gap-2 cursor-pointer">
                  <input
                    v-model="formSite.hospedagem_status"
                    type="radio"
                    :value="true"
                    class="w-4 h-4"
                  />
                  <span class="text-sm text-neutral-300">Sim</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input
                    v-model="formSite.hospedagem_status"
                    type="radio"
                    :value="false"
                    class="w-4 h-4"
                  />
                  <span class="text-sm text-neutral-300">Não</span>
                </label>
              </div>
            </div>

            <!-- Hospedagem -->
            <div v-if="formSite.hospedagem_status">
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Nome da Hospedagem
              </label>
              <input
                v-model="formSite.hospedagem"
                type="text"
                placeholder="Ex: Hostinger, Bluehost"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
              />
              <p v-if="errors.hospedagem" class="mt-2 text-xs text-red-500">{{ errors.hospedagem }}</p>
            </div>

            <!-- Domínio -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Domínio (opcional)
              </label>
              <input
                v-model="formSite.dominio"
                type="url"
                placeholder="https://www.exemplo.com"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
              />
              <p v-if="errors.dominio" class="mt-2 text-xs text-red-500">{{ errors.dominio }}</p>
            </div>

            <!-- Domínio Status -->
            <div v-if="formSite.dominio">
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Status do Domínio (opcional)
              </label>
              <select
                v-model="formSite.dominio_status"
                class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-300 text-sm focus:outline-none focus:border-white transition-colors"
              >
                <option value="">Selecionar...</option>
                <option value="Registrado">Registrado</option>
                <option value="Disponível">Disponível</option>
                <option value="Congelado">Congelado</option>
              </select>
              <p v-if="errors.dominio_status" class="mt-2 text-xs text-red-500">{{ errors.dominio_status }}</p>
            </div>

            <!-- Desenvolvido pela SQUAGI -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-3">
                Desenvolvido pela SQUAGI BRASIL?
              </label>
              <div class="flex gap-4">
                <label class="flex items-center gap-2 cursor-pointer">
                  <input
                    v-model="formSite.desenvolvido_pela_squagi"
                    type="radio"
                    :value="true"
                    class="w-4 h-4"
                  />
                  <span class="text-sm text-neutral-300">Sim</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                  <input
                    v-model="formSite.desenvolvido_pela_squagi"
                    type="radio"
                    :value="false"
                    class="w-4 h-4"
                  />
                  <span class="text-sm text-neutral-300">Não</span>
                </label>
              </div>
            </div>
          </div>

          <!-- Save Button -->
          <div class="mt-6 pt-4 border-t border-neutral-700">
            <button
              @click="saveSite"
              :disabled="loadingSave"
              class="px-6 py-2 bg-white hover:bg-neutral-100 disabled:bg-neutral-300 text-black rounded text-sm font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {{ loadingSave ? 'Salvando...' : 'Salvar' }}
            </button>
          </div>

          <p v-if="errors.form" class="mt-3 text-xs text-red-500">{{ errors.form }}</p>
        </div>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'
import AppLayout from '@/Layouts/AppLayout.vue'
import CompanyLayout from '@/Components/CompanyLayout.vue'

const toast = useToast()

const props = defineProps({
  company: {
    type: Object,
    required: true,
  },
  site: {
    type: Object,
    default: null,
  },
})

const loadingSave = ref(false)
const errors = ref({})

const formSite = ref({
  hospedagem: '',
  hospedagem_status: false,
  dominio: '',
  dominio_status: null,
  desenvolvido_pela_squagi: false,
})

onMounted(() => {
  if (props.site) {
    formSite.value = { ...props.site }
  }
})

const saveSite = async () => {
  errors.value = {}
  loadingSave.value = true

  try {
    const method = props.site ? 'PATCH' : 'POST'
    const url = props.site 
      ? `/admin/companies/${props.company.id}/site/${props.site.id}`
      : `/admin/companies/${props.company.id}/site`

    const response = await fetch(url, {
      method,
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content,
      },
      body: JSON.stringify(formSite.value),
    })

    if (!response.ok) throw new Error('Erro na requisição')

    const data = await response.json()

    toast.success(props.site ? 'Site atualizado com sucesso!' : 'Site adicionado com sucesso!')
  } catch (error) {
    errors.value = { form: 'Erro ao processar as informações do site' }
    toast.error('Erro ao salvar as informações do site')
  } finally {
    loadingSave.value = false
  }
}
</script>
