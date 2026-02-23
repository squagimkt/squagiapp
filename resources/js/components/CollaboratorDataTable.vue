<template>
  <div class="w-full">
    <!-- Search and filters -->
    <div class="mb-4 flex flex-col md:flex-row gap-3">
      <input
        type="text"
        v-model="localQuery"
        @input="handleSearchInput"
        placeholder="Buscar por nome, e-mail ou WhatsApp..."
        class="flex-1 px-4 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-100 placeholder-neutral-500 focus:outline-none focus:border-neutral-500"
      />
      <div class="flex gap-2">
        <select
          v-model="localPerPage"
          @change="handlePerPageChange"
          class="px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-neutral-100 focus:outline-none focus:border-neutral-500"
        >
          <option :value="10">10 por página</option>
          <option :value="25">25 por página</option>
          <option :value="50">50 por página</option>
          <option :value="100">100 por página</option>
        </select>
      </div>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto rounded border border-neutral-800">
      <table class="min-w-full bg-neutral-900 text-sm">
        <thead class="bg-neutral-800 text-neutral-100">
          <tr>
            <th class="px-4 py-3 text-left">ID</th>
            <th class="px-4 py-3 text-left">Nome</th>
            <th class="px-4 py-3 text-left">E-mail</th>
            <th class="px-4 py-3 text-left">WhatsApp</th>
            <th class="px-4 py-3 text-left">Cargo</th>
            <th class="px-4 py-3 text-left">Status</th>
          </tr>
        </thead>
        <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
          <tr v-for="item in items" :key="item.id" class="hover:bg-neutral-800">
            <td class="px-4 py-3 align-top">
              <button type="button" @click="copyToClipboard(String(item.id))" class="text-left w-full text-neutral-100 cursor-pointer">
                {{ item.id }}
              </button>
            </td>
            <td class="px-4 py-3 align-top">
              <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-left w-full text-neutral-100 cursor-pointer">
                {{ item.first_name }} {{ item.last_name || '' }}
              </button>
            </td>
            <td class="px-4 py-3 align-top">
              <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-left w-full text-neutral-100 cursor-pointer">
                {{ item.email }}
              </button>
            </td>
            <td class="px-4 py-3 align-top">
              <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-left w-full text-neutral-100 cursor-pointer">
                {{ formatPhone(item.phone) || '' }}
              </button>
            </td>
            <td class="px-4 py-3 align-top">
              <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-left w-full text-neutral-100 cursor-pointer">
                <span :class="getRoleBadgeClass(item.role)">
                  {{ getRoleLabel(item.role) }}
                </span>
              </button>
            </td>
            <td class="px-4 py-3 align-top">
              <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-left w-full text-neutral-100 cursor-pointer">
                <span :class="item.status === 'active' ? 'text-green-500' : 'text-red-500'">
                  {{ item.status === 'active' ? 'Ativo' : 'Inativo' }}
                </span>
              </button>
            </td>
          </tr>
          <tr v-if="!items || items.length === 0">
            <td colspan="6" class="px-4 py-8 text-center text-neutral-500">
              Nenhum colaborador encontrado
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="meta && meta.total > 0" class="mt-4 flex flex-col md:flex-row items-center justify-between gap-4 text-neutral-400 text-sm">
      <div>
        Mostrando {{ ((meta.current_page - 1) * meta.per_page) + 1 }} a {{ Math.min(meta.current_page * meta.per_page, meta.total) }} de {{ meta.total }} resultados
      </div>
      <div class="flex gap-2">
        <button
          @click="goToPage(1)"
          :disabled="meta.current_page === 1"
          class="px-3 py-1 bg-neutral-800 border border-neutral-700 rounded text-neutral-100 disabled:opacity-50 disabled:cursor-not-allowed hover:bg-neutral-700"
        >
          Primeira
        </button>
        <button
          @click="goToPage(meta.current_page - 1)"
          :disabled="meta.current_page === 1"
          class="px-3 py-1 bg-neutral-800 border border-neutral-700 rounded text-neutral-100 disabled:opacity-50 disabled:cursor-not-allowed hover:bg-neutral-700"
        >
          Anterior
        </button>
        <span class="px-3 py-1 bg-neutral-800 border border-neutral-700 rounded">
          {{ meta.current_page }} / {{ meta.last_page }}
        </span>
        <button
          @click="goToPage(meta.current_page + 1)"
          :disabled="meta.current_page === meta.last_page"
          class="px-3 py-1 bg-neutral-800 border border-neutral-700 rounded text-neutral-100 disabled:opacity-50 disabled:cursor-not-allowed hover:bg-neutral-700"
        >
          Próxima
        </button>
        <button
          @click="goToPage(meta.last_page)"
          :disabled="meta.current_page === meta.last_page"
          class="px-3 py-1 bg-neutral-800 border border-neutral-700 rounded text-neutral-100 disabled:opacity-50 disabled:cursor-not-allowed hover:bg-neutral-700"
        >
          Última
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useToast } from 'vue-toastification'

const toast = useToast()

interface Props {
  items: any[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
  initialQuery?: string
  initialPerPage?: number
}

const props = withDefaults(defineProps<Props>(), {
  initialQuery: '',
  initialPerPage: 10
})

const emit = defineEmits(['rowclick', 'pagechange', 'search', 'perpage'])

const localQuery = ref(props.initialQuery)
const localPerPage = ref(props.initialPerPage)

watch(() => props.initialQuery, (newVal) => {
  localQuery.value = newVal
})

watch(() => props.initialPerPage, (newVal) => {
  localPerPage.value = newVal
})

function handleSearchInput() {
  emit('search', { q: localQuery.value })
}

function handlePerPageChange() {
  emit('perpage', localPerPage.value)
}

function goToPage(page: number) {
  if (page < 1 || page > props.meta.last_page) return
  emit('pagechange', page)
}

function formatPhone(phone: string | null | undefined): string {
  if (!phone) return ''
  const cleaned = phone.replace(/\D/g, '')
  if (cleaned.length === 11) {
    return `(${cleaned.slice(0, 2)}) ${cleaned.slice(2, 7)}-${cleaned.slice(7)}`
  }
  if (cleaned.length === 10) {
    return `(${cleaned.slice(0, 2)}) ${cleaned.slice(2, 6)}-${cleaned.slice(6)}`
  }
  return phone
}

function getRoleLabel(role: string): string {
  switch (role) {
    case 'admin':
      return 'Administrador'
    case 'designer':
      return 'Designer'
    case 'traffic_manager':
      return 'Traffic Manager'
    case 'developer':
      return 'Desenvolvedor'
    case 'developer_wp':
      return 'Desenvolvedor WordPress'
    case 'manager':
      return 'Gerenciador'
    case 'financial':
      return 'Financeiro'
    case 'accounting':
      return 'Contabilidade'
    case 'lawyer':
      return 'Advogado'
    case 'seller':
      return 'Vendedor'
    default:
      return role
  }
}

function getRoleBadgeClass(role: string): string {
  const colors: Record<string, string> = {
    'admin': 'px-2 py-1 bg-purple-900 text-purple-200 rounded text-xs font-semibold',
    'designer': 'px-2 py-1 bg-blue-900 text-blue-200 rounded text-xs font-semibold',
    'traffic_manager': 'px-2 py-1 bg-cyan-900 text-cyan-200 rounded text-xs font-semibold',
    'developer': 'px-2 py-1 bg-green-900 text-green-200 rounded text-xs font-semibold',
    'developer_wp': 'px-2 py-1 bg-emerald-900 text-emerald-200 rounded text-xs font-semibold',
    'manager': 'px-2 py-1 bg-indigo-900 text-indigo-200 rounded text-xs font-semibold',
    'financial': 'px-2 py-1 bg-rose-900 text-rose-200 rounded text-xs font-semibold',
    'accounting': 'px-2 py-1 bg-orange-900 text-orange-200 rounded text-xs font-semibold',
    'lawyer': 'px-2 py-1 bg-yellow-900 text-yellow-200 rounded text-xs font-semibold',
    'seller': 'px-2 py-1 bg-fuchsia-900 text-fuchsia-200 rounded text-xs font-semibold',
  }
  return colors[role] || 'px-2 py-1 bg-gray-700 text-gray-200 rounded text-xs font-semibold'
}

async function copyToClipboard(text: string) {
  try {
    await navigator.clipboard.writeText(text)
    toast.success('Copiado para a área de transferência!')
  } catch {
    toast.error('Erro ao copiar')
  }
}
</script>
