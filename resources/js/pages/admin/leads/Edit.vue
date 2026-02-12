<template>
  <AppLayout>
    <Head :title="`Editar Lead - ${form.first_name} ${form.last_name}`" />

    <section class="p-4 md:p-6">
      <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Editar Lead</h1>
        <Link href="/admin/leads/kanban" class="px-3 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Voltar</Link>
      </div>

      <div class="max-w-2xl">
        <div class="bg-neutral-800 border border-neutral-700 rounded p-6">
          <form @submit.prevent="saveLead">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
              <div>
                <label class="block text-neutral-300 text-sm font-medium mb-2">Nome</label>
                <input 
                  v-model="form.first_name" 
                  @input="formatName('first_name', $event)"
                  placeholder="Digite o nome" 
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none transition"
                  :class="errors.first_name ? 'border-red-600' : ''"
                />
                <p v-if="errors.first_name" class="text-red-400 text-xs mt-1">{{ errors.first_name[0] }}</p>
              </div>

              <div>
                <label class="block text-neutral-300 text-sm font-medium mb-2">Sobrenome</label>
                <input 
                  v-model="form.last_name" 
                  @input="formatName('last_name', $event)"
                  placeholder="Digite o sobrenome" 
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none transition"
                  :class="errors.last_name ? 'border-red-600' : ''"
                />
                <p v-if="errors.last_name" class="text-red-400 text-xs mt-1">{{ errors.last_name[0] }}</p>
              </div>

              <div class="md:col-span-2">
                <label class="block text-neutral-300 text-sm font-medium mb-2">Email</label>
                <input 
                  v-model="form.email" 
                  placeholder="Digite o email" 
                  type="email"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none transition"
                  :class="errors.email ? 'border-red-600' : ''"
                />
                <p v-if="errors.email" class="text-red-400 text-xs mt-1">{{ errors.email[0] }}</p>
              </div>

              <div class="md:col-span-2">
                <label class="block text-neutral-300 text-sm font-medium mb-2">Telefone</label>
                <input 
                  v-model="form.phone" 
                  placeholder="Digite o telefone" 
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none transition"
                  :class="errors.phone ? 'border-red-600' : ''"
                />
                <p v-if="errors.phone" class="text-red-400 text-xs mt-1">{{ errors.phone[0] }}</p>
              </div>

              <div class="md:col-span-2">
                <label class="block text-neutral-300 text-sm font-medium mb-2">Etapa</label>
                <select 
                  v-model.number="form.stage_id" 
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none transition"
                  :class="errors.stage_id ? 'border-red-600' : ''"
                >
                  <option value="">Selecione uma etapa</option>
                  <option v-for="s in stages" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
                <p v-if="errors.stage_id" class="text-red-400 text-xs mt-1">{{ errors.stage_id[0] }}</p>
              </div>
            </div>

            <div class="flex gap-3 justify-end pt-4 border-t border-neutral-700">
              <Link href="/admin/leads/kanban" class="px-4 py-2 rounded bg-neutral-700 text-neutral-200 hover:bg-neutral-600">Cancelar</Link>
              <button 
                type="button"
                @click="confirmDelete()"
                class="px-4 py-2 rounded bg-red-700 text-white hover:bg-red-600"
              >
                Excluir
              </button>
              <button 
                type="submit"
                :disabled="loading"
                class="px-4 py-2 rounded bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50"
              >
                {{ loading ? 'Salvando...' : 'Salvar' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { defineAsyncComponent, ref } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()
const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'))

const props = defineProps<{ lead: any; stages: any[] }>()

const form = ref({
  first_name: props.lead.first_name || '',
  last_name: props.lead.last_name || '',
  email: props.lead.email || '',
  phone: props.lead.phone || '',
  stage_id: props.lead.stage_id || null
})

const errors = ref<Record<string, string[]>>({})
const loading = ref(false)

function saveLead() {
  loading.value = true
  router.patch(`/admin/leads/${props.lead.id}`, form.value, {
    preserveScroll: true,
    onSuccess: () => {
      loading.value = false
      toast.success('Lead atualizado com sucesso!')
      router.visit('/admin/leads/kanban')
    },
    onError: (err) => {
      loading.value = false
      errors.value = err
      const firstError = Object.values(err)[0]
      if (firstError) {
        toast.error(Array.isArray(firstError) ? firstError[0] : firstError)
      }
    }
  })
}

function formatName(field: 'first_name' | 'last_name', event: Event) {
  const input = event.target as HTMLInputElement
  // Remove espaços (não permite espaços)
  let value = input.value.replace(/\s+/g, '')
  // Primeira letra maiúscula, resto minúsculo
  value = value.charAt(0).toUpperCase() + value.slice(1).toLowerCase()
  form.value[field] = value
  input.value = value
}

function confirmDelete() {
  if (confirm('Tem certeza que deseja excluir este lead? Esta ação não pode ser desfeita.')) {
    router.delete(`/admin/leads/${props.lead.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        toast.success('Lead excluído com sucesso!')
        router.visit('/admin/leads/kanban')
      },
      onError: () => {
        toast.error('Erro ao excluir o lead')
      }
    })
  }
}
</script>
