<template>
  <AppLayout>
    <Head :title="`Editar Usuário - ${company.name}`" />

    <section class="p-4 md:p-6 max-w-2xl">
      <h1 class="text-2xl font-bold text-neutral-100 mb-4">Editar Usuário - {{ company.name }}</h1>

      <form @submit.prevent="submit" class="space-y-4 bg-neutral-900 p-4 rounded">
        <div>
          <label class="block text-sm text-neutral-300">Usuário</label>
          <div class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100">
            {{ companyUser.user.name }} ({{ companyUser.user.email }})
          </div>
        </div>

        <div>
          <label class="block text-sm text-neutral-300">Papel</label>
          <select 
            v-model="form.role" 
            class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100"
            @change="clearError('role')"
          >
            <option value="">Selecione um papel</option>
            <option value="owner">Proprietário</option>
            <option value="member">Colaborador</option>
          </select>
          <div v-if="errors.role" class="text-sm text-red-500 mt-1">{{ errors.role }}</div>
        </div>

        <div class="flex gap-2">
          <button type="submit" class="px-4 py-2 bg-blue-600 rounded text-white hover:cursor-pointer hover:bg-blue-700">
            Salvar
          </button>
          <button type="button" @click="cancel" class="px-4 py-2 bg-neutral-700 rounded text-white hover:cursor-pointer hover:bg-neutral-600">
            Voltar
          </button>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { reactive } from 'vue'

const props = defineProps<{
  company: {
    id: number
    name: string
  }
  companyUser: {
    id: number
    role: string
    user: {
      id: number
      name: string
      email: string
    }
  }
}>()

const form = reactive({
  role: props.companyUser.role
})

const errors = reactive({
  role: ''
})

function clearError(field: keyof typeof errors) {
  errors[field] = ''
}

async function submit() {
  clearError('role')

  // Validação
  if (!form.role) {
    errors.role = 'Selecione um papel'
    return
  }

  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

  try {
    const res = await fetch(`/admin/companies/${props.company.id}/users/${props.companyUser.id}`, {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify(form)
    })

    if (res.redirected) {
      window.location.href = res.url
      return
    }

    if (!res.ok) {
      const data = await res.json()
      if (data?.errors) {
        Object.keys(data.errors).forEach(key => {
          if (key in errors) {
            errors[key as keyof typeof errors] = data.errors[key][0]
          }
        })
      }
    }
  } catch (e) {
    console.error(e)
  }
}

function cancel() {
  router.visit(`/admin/companies/${props.company.id}/users`)
}
</script>