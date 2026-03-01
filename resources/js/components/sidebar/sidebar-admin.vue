<template>
  <ul class="space-y-1">
    <!-- Menu Principal (oculto quando Configurações estiver aberto) -->
    <template v-if="!showConfigMenu">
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
          :class="{ 'open': arteDigitalOpen, 'nav-btn--active': arteDigitalOpen || currentPath.startsWith('/admin/arts'), 'nav-btn--compact': collapsed }"
          @click="toggleMenu('arteDigital')"
        >
          <span class="flex-1 text-sm truncate">Arte Digital</span>
        </button>
        <ul v-show="arteDigitalOpen" class="mt-1 ml-4 space-y-2">
          <li>
            <Link 
              href="/admin/arts"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath === '/admin/arts', 'nav-btn--compact': collapsed }"
            >
              <span class="nav-text-sm">Solicitações</span>
            </Link>
          </li>
          <li>
            <a 
              href="https://squagi.com.br/termos/arte-digital/"
              target="_blank"
              rel="noopener noreferrer"
              class="nav-btn"
              :class="{ 'nav-btn--compact': collapsed }"
            >
              <span class="nav-text-sm">Termos</span>
            </a>
          </li>
        </ul>
      </li>

      <!-- Logotipo -->
      <li>
        <button 
          type="button" 
          class="nav-btn nav-submenu-toggle"
          :class="{ 'open': logotipoOpen, 'nav-btn--active': logotipoOpen || currentPath.startsWith('/admin/logos'), 'nav-btn--compact': collapsed }"
          @click="toggleMenu('logotipo')"
        >
          <span class="flex-1 text-sm truncate">Logotipo</span>
        </button>
        <ul v-show="logotipoOpen" class="mt-1 ml-4 space-y-2">
          <li>
            <Link 
              href="/admin/logos"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath === '/admin/logos', 'nav-btn--compact': collapsed }"
            >
              <span class="nav-text-sm">Solicitações</span>
            </Link>
          </li>
          <li>
            <a 
              href="https://squagi.com.br/termos/logotipo/"
              target="_blank"
              rel="noopener noreferrer"
              class="nav-btn"
              :class="{ 'nav-btn--compact': collapsed }"
            >
              <span class="nav-text-sm">Termos</span>
            </a>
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
          <li>
            <Link 
              href="/admin/finances/statement"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath === '/admin/finances/statement', 'nav-btn--compact': collapsed }"
            >
              <span class="nav-text-sm">Extrato</span>
            </Link>
          </li>
        </ul>
      </li>

      <!-- Leads - Não é submenu pois tem apenas um item -->
      <li>
        <Link 
          href="/admin/leads" 
          class="nav-btn"
          :class="{ 'nav-btn--active': currentPath === '/admin/leads', 'nav-btn--compact': collapsed }"
        >
          <span class="nav-text-sm">Leads</span>
        </Link>
      </li>

      <!-- Relatório -->
      <li>
        <button 
          type="button" 
          class="nav-btn nav-submenu-toggle"
          :class="{ 'open': relatorioOpen, 'nav-btn--active': relatorioOpen || currentPath === '/admin/reports', 'nav-btn--compact': collapsed }"
          @click="toggleMenu('relatorio')"
        >
          <span class="flex-1 text-sm truncate">Relatório</span>
        </button>
        <ul v-show="relatorioOpen" class="mt-1 ml-4 space-y-2">
          <li>
            <Link 
              href="/admin/reports"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath === '/admin/reports', 'nav-btn--compact': collapsed }"
            >
              <span class="nav-text-sm">Geral</span>
            </Link>
          </li>
        </ul>
      </li>

      <!-- Configurações - Botão para abrir menu de configurações -->
      <li>
        <button 
          type="button" 
          class="nav-btn"
          :class="{ 'nav-btn--active': isConfigRoute, 'nav-btn--compact': collapsed }"
          @click="openConfigMenu"
        >
          <span class="flex-1 text-sm truncate">Configurações</span>
        </button>
      </li>
    </template>

    <!-- Menu de Configurações (substitui todo o menu quando aberto) -->
    <template v-if="showConfigMenu">
      <li>
        <button 
          type="button" 
          class="nav-btn nav-btn--back"
          @click="closeConfigMenu"
        >
          <span class="flex-1 text-sm truncate">← Voltar</span>
        </button>
      </li>
      <li class="pt-2 text-neutral-500 text-xs font-semibold px-4">CONFIGURAÇÕES</li>

      <!-- Colaboradores -->
      <li>
        <Link 
          href="/admin/collaborators"
          class="nav-btn"
          :class="{ 'nav-btn--active': isColaboradoresRoute, 'nav-btn--compact': collapsed }"
          @click="closeConfigMenu"
        >
          <span class="nav-text-sm">Colaboradores</span>
        </Link>
      </li>

      <!-- Lead - Submenu -->
      <li>
        <button 
          type="button" 
          class="nav-btn nav-submenu-toggle"
          :class="{ 'open': configLeadOpen, 'nav-btn--active': configLeadOpen || isLeadConfigRoute, 'nav-btn--compact': collapsed }"
          @click="toggleConfigSubmenu('lead')"
        >
          <span class="flex-1 text-sm truncate">Lead</span>
        </button>
        <ul v-show="configLeadOpen" class="mt-1 ml-4 space-y-2">
          <li>
            <Link 
              href="/admin/leads/stages"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/leads/stages'), 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Etapas</span>
            </Link>
          </li>
          <li>
            <Link 
              href="/admin/leads/sources"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/leads/sources'), 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Fontes</span>
            </Link>
          </li>
        </ul>
      </li>

      <!-- Serviços - Submenu -->
      <li>
        <button 
          type="button" 
          class="nav-btn nav-submenu-toggle"
          :class="{ 'open': configServicesOpen, 'nav-btn--active': configServicesOpen || isServicesConfigRoute, 'nav-btn--compact': collapsed }"
          @click="toggleConfigSubmenu('services')"
        >
          <span class="flex-1 text-sm truncate">Serviços</span>
        </button>
        <ul v-show="configServicesOpen" class="mt-1 ml-4 space-y-2">
          <li>
            <Link 
              href="/admin/service-art-models"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/service-art-models'), 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Modelos de Arte</span>
            </Link>
          </li>
        </ul>
      </li>

      <!-- Financeiro - Submenu -->
      <li>
        <button 
          type="button" 
          class="nav-btn nav-submenu-toggle"
          :class="{ 'open': configFinanceiroOpen, 'nav-btn--active': configFinanceiroOpen || isFinanceiroConfigRoute, 'nav-btn--compact': collapsed }"
          @click="toggleConfigSubmenu('financeiro')"
        >
          <span class="flex-1 text-sm truncate">Financeiro</span>
        </button>
        <ul v-show="configFinanceiroOpen" class="mt-1 ml-4 space-y-2">
          <li>
            <Link 
              href="/admin/taxa"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/taxa'), 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Taxas</span>
            </Link>
          </li>
          <li>
            <Link 
              href="/admin/coupons"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/coupons'), 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Cupons</span>
            </Link>
          </li>
          <li>
            <Link 
              href="/admin/items"
              class="nav-btn"
              :class="{ 'nav-btn--active': isItemsRoute, 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Serviços</span>
            </Link>
          </li>
          <li>
            <Link 
              href="/admin/items_categories"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/items_categories'), 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Categoria de Serviços</span>
            </Link>
          </li>
          <li>
            <Link 
              href="/admin/expenses/categories"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/expenses/categories'), 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Categoria de Despesas</span>
            </Link>
          </li>
          <li>
            <Link
              href="/admin/settings/payment-methods"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/settings/payment-methods'), 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Meio de Pagamentos</span>
            </Link>
          </li>
          <li>
            <Link
              href="/admin/settings/collaborators-payments"
              class="nav-btn"
              :class="{ 'nav-btn--active': currentPath.startsWith('/admin/settings/collaborators-payments'), 'nav-btn--compact': collapsed }"
              @click="closeConfigMenu"
            >
              <span class="nav-text-sm">Ganhos de Colaboradores</span>
            </Link>
          </li>
        </ul>
      </li>

      <!-- Webhook -->
      <li>
        <Link 
          href="/admin/webhooks"
          class="nav-btn"
          :class="{ 'nav-btn--active': isWebhookRoute, 'nav-btn--compact': collapsed }"
          @click="closeConfigMenu"
        >
          <span class="nav-text-sm">Webhook</span>
        </Link>
      </li>

      <!-- Cron / Schedule -->
      <li>
        <Link 
          href="/admin/cron"
          class="nav-btn"
          :class="{ 'nav-btn--active': isCronRoute, 'nav-btn--compact': collapsed }"
          @click="closeConfigMenu"
        >
          <span class="nav-text-sm">Cron</span>
        </Link>
      </li>

      <!-- Integração -->
      <li>
        <Link 
          href="/admin/integration"
          class="nav-btn"
          :class="{ 'nav-btn--active': isIntegrationRoute, 'nav-btn--compact': collapsed }"
          @click="closeConfigMenu"
        >
          <span class="nav-text-sm">Integração</span>
        </Link>
      </li>

      <!-- Segurança -->
      <li>
        <Link 
          href="/admin/security"
          class="nav-btn"
          :class="{ 'nav-btn--active': currentPath.startsWith('/admin/security'), 'nav-btn--compact': collapsed }"
          @click="closeConfigMenu"
        >
          <span class="nav-text-sm">Segurança</span>
        </Link>
      </li>

      <!-- Registros de Atividade -->
      <li>
        <Link 
          href="/admin/logs"
          class="nav-btn"
          :class="{ 'nav-btn--active': currentPath.startsWith('/admin/logs'), 'nav-btn--compact': collapsed }"
          @click="closeConfigMenu"
        >
          <span class="nav-text-sm">Registros de Atividade</span>
        </Link>
      </li>
    </template>
  </ul>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

usePage()

// Props
defineProps<{
  collapsed?: boolean
}>()

// Menu state
const arteDigitalOpen = ref(false)
const logotipoOpen = ref(false)
const financeiroOpenState = ref(false)
const relatorioOpen = ref(false)
const showConfigMenu = ref(false)
const configLeadOpen = ref(false)
const configServicesOpen = ref(false)
const configFinanceiroOpen = ref(false)
const configWebhookOpen = ref(false)

// Rastreia se o usuário fechou manualmente o menu
let lastFinanceiroRouteState = false
let financeiroManuallyClosed = false

// Função para alternar menu com comportamento de accordion
// Se um menu está fechado, abre e fecha os outros
// Se um menu está aberto, fecha (permitindo deixar todos fechados)
const toggleMenu = (menuName: 'arteDigital' | 'logotipo' | 'financeiro' | 'relatorio') => {
  // Se o menu que vamos clicar está fechado, fecha todos os outros
  if (
    (menuName === 'arteDigital' && !arteDigitalOpen.value) ||
    (menuName === 'logotipo' && !logotipoOpen.value) ||
    (menuName === 'financeiro' && !financeiroOpenState.value) ||
    (menuName === 'relatorio' && !relatorioOpen.value)
  ) {
    // Fecha todos os menus
    arteDigitalOpen.value = false
    logotipoOpen.value = false
    financeiroOpenState.value = false
    relatorioOpen.value = false
    financeiroManuallyClosed = false
  }
  
  // Alterna o menu clicado
  switch(menuName) {
    case 'arteDigital':
      arteDigitalOpen.value = !arteDigitalOpen.value
      break
    case 'logotipo':
      logotipoOpen.value = !logotipoOpen.value
      break
    case 'financeiro':
      financeiroOpenState.value = !financeiroOpenState.value
      financeiroManuallyClosed = !financeiroOpenState.value
      break
    case 'relatorio':
      relatorioOpen.value = !relatorioOpen.value
      break
  }
}

// Funções para o menu de Configurações
const openConfigMenu = () => {
  showConfigMenu.value = true
}

const closeConfigMenu = () => {
  showConfigMenu.value = false
}

// Função para alternar submenus com comportamento de accordion
// Se um submenu está fechado, abre e fecha o outro
// Se um submenu está aberto, fecha (permitindo deixar todos fechados)
const toggleConfigSubmenu = (submenuName: 'lead' | 'services' | 'financeiro' | 'webhook') => {
  // Se o submenu que vamos clicar está fechado, fecha os outros
  if (
    (submenuName === 'lead' && !configLeadOpen.value) ||
    (submenuName === 'services' && !configServicesOpen.value) ||
    (submenuName === 'financeiro' && !configFinanceiroOpen.value) ||
    (submenuName === 'webhook' && !configWebhookOpen.value)
  ) {
    // Fecha os outros submenus
    if (submenuName === 'lead') {
      configServicesOpen.value = false
      configFinanceiroOpen.value = false
      configWebhookOpen.value = false
    } else if (submenuName === 'services') {
      configLeadOpen.value = false
      configFinanceiroOpen.value = false
      configWebhookOpen.value = false
    } else if (submenuName === 'financeiro') {
      configLeadOpen.value = false
      configServicesOpen.value = false
      configWebhookOpen.value = false
    } else if (submenuName === 'webhook') {
      configLeadOpen.value = false
      configServicesOpen.value = false
      configFinanceiroOpen.value = false
    }
  }
  
  // Alterna o submenu clicado
  switch(submenuName) {
    case 'lead':
      configLeadOpen.value = !configLeadOpen.value
      break
    case 'services':
      configServicesOpen.value = !configServicesOpen.value
      break
    case 'financeiro':
      configFinanceiroOpen.value = !configFinanceiroOpen.value
      break
    case 'webhook':
      configWebhookOpen.value = !configWebhookOpen.value
      break
  }
}

// Computed
const currentPath = computed(() => window.location.pathname)

// Computed para verificar se está em rotas do financeiro
const isFinanceiroRoute = computed(() => {
  const path = currentPath.value
  return path.startsWith('/financeiro') || 
    (path.startsWith('/admin/expenses') && !path.startsWith('/admin/expenses/categories')) || 
    path.startsWith('/admin/invoices') ||
    path.startsWith('/admin/estimates') ||
    path.startsWith('/admin/payments') ||
    path.startsWith('/admin/finances')
})

// Watch para expandir automaticamente o menu Financeiro quando estiver em rotas do financeiro
// Mas respeita se o usuário fechou manualmente
watch(isFinanceiroRoute, (newValue) => {
  // Se entrou em uma rota do financeiro vindo de fora
  if (newValue && !lastFinanceiroRouteState) {
    financeiroManuallyClosed = false
    financeiroOpenState.value = true
  }
  // Se saiu de uma rota do financeiro
  else if (!newValue && lastFinanceiroRouteState) {
    financeiroManuallyClosed = false
  }
  lastFinanceiroRouteState = newValue
}, { immediate: true })

// Menu Financeiro - permite fechar manualmente sem reabertura automática
const financeiroOpen = computed({
  get: () => financeiroOpenState.value,
  set: (value: boolean) => {
    financeiroOpenState.value = value
    if (!value) {
      financeiroManuallyClosed = true
    } else {
      financeiroManuallyClosed = false
    }
  }
})

// Computed para verificar se está em rotas de Relatório
const isRelatorioRoute = computed(() => {
  const path = currentPath.value
  return path === '/admin/reports'
})

// Watch para expandir automaticamente o menu Relatório quando estiver em rota de relatório
watch(isRelatorioRoute, (newValue) => {
  if (newValue) {
    relatorioOpen.value = true
  }
}, { immediate: true })

// Computed para verificar se está em rotas de configurações relacionadas a faturas
const isConfigRoute = computed(() => {
  const path = currentPath.value
  return (
    path.startsWith('/admin/expenses/categories') ||
    path.startsWith('/admin/leads/stages') ||
    path.startsWith('/admin/leads/sources') ||
    path.startsWith('/admin/security') ||
    path.startsWith('/admin/taxa') ||
    path.startsWith('/admin/coupons') ||
    path.startsWith('/admin/items_categories') ||
    path.startsWith('/admin/items') ||
    path.startsWith('/admin/logs') ||
    path.startsWith('/admin/webhooks') ||
    path.startsWith('/admin/cron') ||
    path.startsWith('/admin/integration') ||
    path.startsWith('/admin/settings/payment-methods') ||
    path.startsWith('/admin/settings/collaborators-payments')
  )
})

// Auto-abrir menu de configurações quando estiver em uma rota de config
watch(isConfigRoute, (newValue) => {
  if (newValue) {
    showConfigMenu.value = true
  }
}, { immediate: true })

// Computed para detectar se está em rota de Arte Digital
const isArteDigitalRoute = computed(() => {
  const path = currentPath.value
  return path.startsWith('/admin/arts')
})

// Watch para auto-expandir menu de Arte Digital
watch(isArteDigitalRoute, (newValue) => {
  if (newValue) {
    arteDigitalOpen.value = true
  }
}, { immediate: true })

// Computed para detectar se está em rota de Lead
const isLeadConfigRoute = computed(() => {
  const path = currentPath.value
  return path.startsWith('/admin/leads/stages') || path.startsWith('/admin/leads/sources')
})

// Watch para auto-expandir submenu Lead
watch(isLeadConfigRoute, (newValue) => {
  if (newValue) {
    showConfigMenu.value = true
    configLeadOpen.value = true
  }
}, { immediate: true })

// Computed para detectar se está em rota de Serviços (config)
const isServicesConfigRoute = computed(() => {
  const path = currentPath.value
  return path.startsWith('/admin/service-art-models')
})

// Watch para auto-expandir submenu Serviços
watch(isServicesConfigRoute, (newValue) => {
  if (newValue) {
    showConfigMenu.value = true
    configServicesOpen.value = true
  }
}, { immediate: true })

// Computed para detectar se está em rota de Financeiro (config)
const isFinanceiroConfigRoute = computed(() => {
  const path = currentPath.value
  return (
    path.startsWith('/admin/taxa') ||
    path.startsWith('/admin/coupons') ||
    path.startsWith('/admin/items_categories') ||
    path.startsWith('/admin/items') ||
    path.startsWith('/admin/expenses/categories') ||
    path.startsWith('/admin/settings/payment-methods') ||
    path.startsWith('/admin/settings/collaborators-payments')
  )
})

// Watch para auto-expandir submenu Financeiro
watch(isFinanceiroConfigRoute, (newValue) => {
  if (newValue) {
    showConfigMenu.value = true
    configFinanceiroOpen.value = true
  }
}, { immediate: true })

// Computed para detectar se está em rota de Webhook
const isWebhookRoute = computed(() => {
  const path = currentPath.value
  return path.startsWith('/admin/webhooks')
})

// Computed para detectar se está em rota de Cron
const isCronRoute = computed(() => {
  const path = currentPath.value
  return path.startsWith('/admin/cron')
})

// Computed para detectar se está em rota de Integração
const isIntegrationRoute = computed(() => {
  const path = currentPath.value
  return path.startsWith('/admin/integration')
})

// Watch para auto-abrir menu de Webhook quando estiver em rota de webhook
watch(isWebhookRoute, (newValue) => {
  if (newValue) {
    showConfigMenu.value = true
    configWebhookOpen.value = true
    // Garante que os outros submenus não estejam abertos
    configLeadOpen.value = false
    configFinanceiroOpen.value = false
  }
}, { immediate: true })

// Watch para auto-abrir menu de Cron quando estiver em rota de cron
watch(isCronRoute, (newValue) => {
  if (newValue) {
    showConfigMenu.value = true
    // Garante que os outros submenus não estejam abertos
    configLeadOpen.value = false
    configFinanceiroOpen.value = false
    configWebhookOpen.value = false
  }
}, { immediate: true })

// Watch para auto-abrir menu de Integração quando estiver em rota de integração
watch(isIntegrationRoute, (newValue) => {
  if (newValue) {
    showConfigMenu.value = true
  }
}, { immediate: true })

// Computed para detectar se está em rota de Colaboradores
const isColaboradoresRoute = computed(() => {
  const path = currentPath.value
  return path.startsWith('/admin/collaborators')
})

// Watch para auto-abrir menu de configurações quando estiver em Colaboradores
watch(isColaboradoresRoute, (newValue) => {
  if (newValue) {
    showConfigMenu.value = true
  }
}, { immediate: true })

// Precise detection for the Items page so it doesn't match items_categories
const isItemsRoute = computed(() => {
  const path = currentPath.value
  return path === '/admin/items' || path.startsWith('/admin/items/')
})
</script>

<style scoped>
.nav-btn--back {
  background-color: rgba(59, 130, 246, 0.1);
  border-left: 3px solid rgb(59, 130, 246);
  color: rgb(96, 165, 250);
  font-weight: 500;
  margin-bottom: 0.5rem;
}

.nav-btn--back:hover {
  background-color: rgba(59, 130, 246, 0.2);
}
</style>
