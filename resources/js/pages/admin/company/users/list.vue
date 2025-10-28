<template>
  <AppLayout>
    <Head :title="`Usuários - ${company.name}`" />

    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Usuários - {{ company.name }}</h1>
        <button @click="goNew" class="px-3 py-2 bg-white text-black rounded border border-neutral-300 cursor-pointer">
          Novo Usuário
        </button>
      </div>

      <div class="bg-neutral-900 rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-neutral-800">
          <thead class="bg-neutral-800">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-neutral-300 uppercase tracking-wider">Nome</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-neutral-300 uppercase tracking-wider">E-mail</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-neutral-300 uppercase tracking-wider">Papel</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-neutral-300 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-neutral-300 uppercase tracking-wider">Ações</th>
            </tr>
          </thead>
          <tbody class="bg-neutral-900 divide-y divide-neutral-800">
            <tr v-for="item in users.data" :key="item.id" class="hover:bg-neutral-800">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-neutral-100">
                {{ item.user.name }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-neutral-100">
                {{ item.user.email }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-neutral-100">
                {{ formatRole(item.role) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span :class="['px-2 py-1 text-xs rounded-full', item.status ? 'bg-green-900 text-green-200' : 'bg-red-900 text-red-200']">
                  {{ item.status ? 'Ativo' : 'Inativo' }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-neutral-100">
                <div class="flex items-center gap-2">
                  <button v-if="item.status" @click="edit(item)" class="text-blue-400 hover:text-blue-300">
                    Editar
                  </button>
                  <button v-if="item.status" @click="confirmRemove(item)" class="text-red-400 hover:text-red-300">
                    Remover
                  </button>
                  <button v-if="!item.status" @click="goNew" class="text-green-400 hover:text-green-300">
                    Reativar
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!users.data.length">
              <td colspan="5" class="px-6 py-4 text-center text-sm text-neutral-400">
                Nenhum usuário encontrado
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Paginação -->
      <div v-if="users.data.length" class="mt-4 flex justify-between items-center">
        <div class="text-sm text-neutral-400">
          Mostrando {{ users.from }}-{{ users.to }} de {{ users.total }} registros
        </div>
        <div class="flex gap-1">
          <button
            v-for="page in pages"
            :key="page"
            @click="changePage(page)"
            :class="[
              'px-3 py-1 rounded',
              page === users.current_page
                ? 'bg-blue-600 text-white'
                : 'bg-neutral-800 text-neutral-300 hover:bg-neutral-700'
            ]"
          >
            {{ page }}
          </button>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { computed } from 'vue'

const props = defineProps<{
  company: {
    id: number
    name: string
  }
  users: {
    data: Array<{
      id: number
      user: {
        id: number
        name: string
        email: string
      }
      role: string
      status: boolean
    }>
    total: number
    current_page: number
    last_page: number
    from: number
    to: number
  }
}>()

function formatRole(role: string) {
  const roles = {
    owner: 'Proprietário',
    colab: 'Colaborador'
  }
  return roles[role as keyof typeof roles] || role
}

function goNew() {
  router.visit(`/admin/companies/${props.company.id}/users/create`)
}

function edit(item: any) {
  router.visit(`/admin/companies/${props.company.id}/users/${item.id}/edit`)
}

function confirmRemove(item: any) {
  if (!confirm('Tem certeza que deseja remover este usuário?')) return

  router.delete(`/admin/companies/${props.company.id}/users/${item.id}`)
}

function changePage(page: number) {
  router.get(`/admin/companies/${props.company.id}/users`, 
    { page }, 
    { preserveState: true, preserveScroll: true }
  )
}

const pages = computed(() => {
  const range = []
  for (let i = 1; i <= props.users.last_page; i++) {
    range.push(i)
  }
  return range
})
</script>