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
        @click="arteDigitalOpen = !arteDigitalOpen"
      >
        <span class="flex-1 text-sm truncate">Arte Digital</span>
      </button>
      <ul v-show="arteDigitalOpen" class="mt-1 ml-4">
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
        @click="logotipoOpen = !logotipoOpen"
      >
        <span class="flex-1 text-sm truncate">Logotipo</span>
      </button>
      <ul v-show="logotipoOpen" class="mt-1 ml-4">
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
        :class="{ 'open': financeiroOpen, 'nav-btn--active': financeiroOpen || currentPath.startsWith('/financeiro') || currentPath.startsWith('/admin/expenses') || currentPath.startsWith('/admin/reports'), 'nav-btn--compact': collapsed }"
        @click="financeiroOpen = !financeiroOpen"
      >
        <span class="flex-1 text-sm truncate">Financeiro</span>
      </button>
      <ul v-show="financeiroOpen" class="mt-1 ml-4">
        <li>
          <Link 
            href="/financeiro/planos"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/financeiro/planos', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Planos</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/financeiro/orcamentos"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/financeiro/orcamentos', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Orçamentos</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/financeiro/faturas"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/financeiro/faturas', 'nav-btn--compact': collapsed }"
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
            href="/admin/expenses/categories"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath.startsWith('/admin/expenses/categories'), 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Categorias de despesas</span>
          </Link>
        </li>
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
        href="/leads" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath === '/leads', 'nav-btn--compact': collapsed }"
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

// Computed
const currentPath = computed(() => window.location.pathname)

// Computed para verificar se está em rotas do financeiro
const isFinanceiroRoute = computed(() => {
  const path = currentPath.value
  return path.startsWith('/financeiro') || 
         path.startsWith('/admin/expenses') || 
         path.startsWith('/admin/reports')
})

// Abre automaticamente o menu Financeiro se estiver em uma de suas rotas
const financeiroOpen = computed({
  get: () => financeiroOpenState.value || isFinanceiroRoute.value,
  set: (value: boolean) => {
    financeiroOpenState.value = value
  }
})
</script>
