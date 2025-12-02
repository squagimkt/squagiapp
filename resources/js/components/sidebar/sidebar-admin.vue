<template>
  <ul class="space-y-1">
    <!-- Dashboard -->
    <li>
      <Link 
        href="/dashboard" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath === '/dashboard', 'nav-btn--compact': collapsed }"
      >
        <span class="nav-text-sm">Dashboard</span>
      </Link>
    </li>

    <!-- Usuários - Não é submenu pois tem apenas um item -->
    <li>
      <Link 
        href="/admin/users" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath === '/admin/users', 'nav-btn--compact': collapsed }"
      >
        <span class="nav-text-sm">Usuários</span>
      </Link>
    </li>

    <!-- Empresas - Não é submenu pois tem apenas um item -->
    <li>
      <Link 
        href="/admin/companies" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath === '/admin/companies', 'nav-btn--compact': collapsed }"
      >
        <span class="nav-text-sm">Empresas</span>
      </Link>
    </li>

    <!-- Arte Digital -->
    <li>
      <button 
        type="button" 
        class="nav-btn nav-submenu-toggle"
        :class="{ 'open': arteDigitalOpen, 'nav-btn--active': arteDigitalOpen || currentPath.startsWith('/arte-digital'), 'nav-btn--compact': collapsed }"
        @click="toggleMenu('arteDigital')"
      >
        <span class="flex-1 text-sm truncate">Arte Digital</span>
      </button>
  <ul v-show="arteDigitalOpen" class="mt-1 ml-4 space-y-2">
        <li>
          <Link 
            href="/arte-digital/solicitacoes"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/arte-digital/solicitacoes', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Solicitações</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/arte-digital/termos"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/arte-digital/termos', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Termos</span>
          </Link>
        </li>
      </ul>
    </li>

    <!-- Logotipo -->
    <li>
      <button 
        type="button" 
        class="nav-btn nav-submenu-toggle"
        :class="{ 'open': logotipoOpen, 'nav-btn--active': logotipoOpen || currentPath.startsWith('/logotipo'), 'nav-btn--compact': collapsed }"
        @click="toggleMenu('logotipo')"
      >
        <span class="flex-1 text-sm truncate">Logotipo</span>
      </button>
  <ul v-show="logotipoOpen" class="mt-1 ml-4 space-y-2">
        <li>
          <Link 
            href="/logotipo/solicitacoes"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/logotipo/solicitacoes', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Solicitações</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/logotipo/termos"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/logotipo/termos', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Termos</span>
          </Link>
        </li>
      </ul>
    </li>

    <!-- Financeiro -->
    <li>
      <button 
        type="button" 
        class="nav-btn nav-submenu-toggle"
        :class="{ 'open': financeiroOpen, 'nav-btn--active': financeiroOpen || isFinanceiroRoute, 'nav-btn--compact': collapsed }"
        @click="toggleMenu('financeiro')"
      >
        <span class="flex-1 text-sm truncate">Financeiro</span>
      </button>
  <ul v-show="financeiroOpen" class="mt-1 ml-4 space-y-2">
        <li>
          <Link 
            href="/admin/estimates"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/estimates'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Orçamentos</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/admin/invoices"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/invoices'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Faturas</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/admin/expenses"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/expenses') && !currentPath.startsWith('/admin/expenses/categories'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Despesas</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/admin/payments"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/payments'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Pagamentos</span>
          </Link>
        </li>
        <!-- categorias de despesas moved to Configurações (below Colaboradores) -->
        <li>
          <Link 
            href="/admin/reports"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/admin/reports', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Relatório</span>
          </Link>
        </li>
      </ul>
    </li>

    <!-- Leads - Não é submenu pois tem apenas um item -->
    <li>
      <Link 
        href="/admin/leads" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath.startsWith('/admin/leads'), 'nav-btn--compact': collapsed }"
      >
        <span class="nav-text-sm">Leads</span>
      </Link>
    </li>

    <!-- Colaboradores - Não é submenu pois tem apenas um item -->
    <li>
      <Link 
        href="/admin/collaborators" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath.startsWith('/admin/collaborators'), 'nav-btn--compact': collapsed }"
      >
        <span class="nav-text-sm">Colaboradores</span>
      </Link>
    </li>
    <!-- Configurações (abaixo de Colaboradores) -->
    <li>
      <button 
        type="button" 
        class="nav-btn nav-submenu-toggle"
        :class="{ 'open': configOpen, 'nav-btn--active': configOpen || currentPath.startsWith('/admin/settings'), 'nav-btn--compact': collapsed }"
        @click="toggleMenu('config')"
      >
        <span class="flex-1 text-sm truncate">Configurações</span>
      </button>
  <ul v-show="configOpen" class="mt-1 ml-4 space-y-2">
        <li>
          <Link 
            href="/admin/leads/stages"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/leads/stages'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Leads - Etapas</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/admin/leads/sources"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/leads/sources'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Leads - Fontes</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/admin/expenses/categories"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/expenses/categories'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Categorias de despesas</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/admin/taxa"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/taxa'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Taxas</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/admin/coupons"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/coupons'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Cupons</span>
          </Link>
        </li>
        <li>
            <Link 
              href="/admin/items_categories"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/items_categories'), 'nav-btn--compact': collapsed }"
            >
              <span class="nav-text-sm">Categoria de Serviços</span>
            </Link>
        </li>
        <li>
          <Link 
            href="/admin/items"
            class="nav-btn"
            :class="{ 'nav-btn--active': isItemsRoute, 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Serviços</span>
          </Link>
        </li>
      </ul>
    </li>
  </ul>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const $page = usePage()

// Props
defineProps<{
  collapsed?: boolean
}>()

// Menu state
const arteDigitalOpen = ref(false)
const logotipoOpen = ref(false)
const financeiroOpenState = ref(false)
const configOpenState = ref(false)

// Função para fechar todos os menus
const closeAllMenus = () => {
  arteDigitalOpen.value = false
  logotipoOpen.value = false
  financeiroOpenState.value = false
  configOpenState.value = false
}

// Função para alternar menu (fecha os outros)
const toggleMenu = (menuName: 'arteDigital' | 'logotipo' | 'financeiro' | 'config') => {
  closeAllMenus()
  
  switch(menuName) {
    case 'arteDigital':
      arteDigitalOpen.value = true
      break
    case 'logotipo':
      logotipoOpen.value = true
      break
    case 'financeiro':
      financeiroOpenState.value = true
      break
    case 'config':
      configOpenState.value = true
      break
  }
}

// Computed
const currentPath = computed(() => window.location.pathname)

// Computed para verificar se está em rotas do financeiro
const isFinanceiroRoute = computed(() => {
  const path = currentPath.value
  // Treat /admin/expenses/categories as a settings page (moved to Configurações)
  return path.startsWith('/financeiro') || 
    (path.startsWith('/admin/expenses') && !path.startsWith('/admin/expenses/categories')) || 
    path.startsWith('/admin/invoices') ||
    path.startsWith('/admin/estimates') ||
    path.startsWith('/admin/payments') ||
    path.startsWith('/admin/reports')
})

// Menu Financeiro - apenas usa o estado, não o abre automaticamente
const financeiroOpen = computed({
  get: () => financeiroOpenState.value,
  set: (value: boolean) => {
    if (value) {
      toggleMenu('financeiro')
    } else {
      financeiroOpenState.value = false
    }
  }
})

// Computed para verificar se está em rotas de configurações relacionadas a faturas
const isConfigRoute = computed(() => {
  const path = currentPath.value
  return (
    path.startsWith('/admin/expenses/categories') ||
    path.startsWith('/admin/taxa') ||
    path.startsWith('/admin/coupons') ||
    path.startsWith('/admin/items_categories') ||
    path.startsWith('/admin/items')
  )
})

const configOpen = computed({
  get: () => configOpenState.value,
  set: (value: boolean) => { 
    if (value) {
      toggleMenu('config')
    } else {
      configOpenState.value = false
    }
  }
})

// Precise detection for the Items page so it doesn't match items_categories
const isItemsRoute = computed(() => {
  const path = currentPath.value
  return path === '/admin/items' || path.startsWith('/admin/items/')
})
</script>
