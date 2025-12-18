<template>
  <aside :class="[
    'fixed top-0 left-0 z-40 h-screen transition-transform',
    'bg-[#f8f9fa] border-r border-gray-200',
    isOpen ? 'w-64' : 'w-0',
    isOpen ? 'translate-x-0' : '-translate-x-full'
  ]">
    <div class="h-full px-3 py-4 overflow-y-auto">
      <!-- Logo ou título -->
      <div class="mb-5 px-2.5">
        <h1 class="text-lg font-semibold">Dashboard</h1>
      </div>

      <!-- Menu principal -->
      <ul class="space-y-2 font-medium">
        <template v-for="(item, index) in menuItems" :key="index">
          <!-- Item com submenu -->
          <li v-if="'submenu' in item">
            <button 
              type="button" 
              class="flex items-center w-full p-2 text-base text-gray-900 transition duration-75 rounded-lg group hover:bg-gray-100"
              :class="{ 'bg-gray-100': item.isOpen }"
              @click="toggleSubmenu(item as MenuItemWithSubmenu)"
            >
              <span class="flex-1 text-left">{{ item.label }}</span>
              <svg 
                class="w-3 h-3 transition-transform"
                :class="{ 'rotate-180': item.isOpen }"
                aria-hidden="true" 
                xmlns="http://www.w3.org/2000/svg" 
                fill="none" 
                viewBox="0 0 10 6"
              >
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 4 4 4-4"/>
              </svg>
            </button>
            <!-- Submenu -->
            <ul v-show="item.isOpen" class="py-2 space-y-2">
              <li v-for="(subItem, subIndex) in item.submenu" :key="subIndex">
                <Link 
                  :href="subItem.href"
                  class="flex items-center w-full p-2 text-gray-900 transition duration-75 rounded-lg pl-11 group hover:bg-gray-100"
                  :class="{ 'bg-gray-100': currentPath === subItem.href }"
                >
                  {{ subItem.label }}
                </Link>
              </li>
            </ul>
          </li>

          <!-- Item sem submenu -->
          <li v-else>
            <Link 
              :href="item.href"
              class="flex items-center p-2 text-gray-900 rounded-lg hover:bg-gray-100"
              :class="{ 'bg-gray-100': currentPath === item.href }"
            >
              <span>{{ item.label }}</span>
            </Link>
          </li>
        </template>
      </ul>
    </div>
  </aside>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const props = defineProps<{
  isOpen: boolean
}>()

interface MenuItem {
  label: string
  href: string
  submenu?: MenuItem[]
  isOpen?: boolean
}

interface MenuItemWithSubmenu {
  label: string
  href?: never
  submenu: MenuItem[]
  isOpen: boolean
}

type MenuItemType = MenuItem | MenuItemWithSubmenu

// Lista de itens do menu
const menuItems = ref<MenuItemType[]>([
  { label: 'Dashboard', href: '/dashboard' },
  { label: 'Usuários', href: '/admin/users' },
  { label: 'Empresas', href: '/admin/companies' },
  {
    label: 'Financeiro',
    isOpen: false,
    submenu: [
      { label: 'Despesas', href: '/admin/expenses' },
      { label: 'Categorias', href: '/admin/expenses/categories' },
      { label: 'Relatórios', href: '/admin/reports' }
    ]
  },
  { label: 'Leads', href: '/leads' },
  {
    label: 'Configurações',
    isOpen: false,
    submenu: [
      { label: 'Webhook', href: '/admin/webhooks' },
      { label: 'Registros de Atividade', href: '/admin/logs' }
    ]
  }
])

// Função para alternar submenu
function toggleSubmenu(item: MenuItemWithSubmenu) {
  if (item.isOpen !== undefined) {
    item.isOpen = !item.isOpen
  }
}

// Pega o caminho atual para destacar o item ativo
const page = usePage()
const currentPath = computed(() => {
  return page.url
})

// Verifica se há um submenu ativo no carregamento
onMounted(() => {
  menuItems.value.forEach(item => {
    if (item.submenu) {
      const hasActiveChild = item.submenu.some(subItem => subItem.href === currentPath.value)
      if (hasActiveChild) {
        item.isOpen = true
      }
    }
  })
})
</script>