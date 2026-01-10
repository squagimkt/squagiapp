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
            href="/arte-digital/solicitar"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/arte-digital/solicitar', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Solicitar</span>
          </Link>
        </li>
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
            href="/logotipo/solicitar"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/logotipo/solicitar', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Solicitar</span>
          </Link>
        </li>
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

    <!-- Site WordPress -->
    <li>
      <button 
        type="button" 
        class="nav-btn nav-submenu-toggle"
        :class="{ 'open': wordpressOpen, 'nav-btn--active': wordpressOpen || currentPath.startsWith('/wordpress'), 'nav-btn--compact': collapsed }"
        @click="wordpressOpen = !wordpressOpen"
      >
        <span class="flex-1 text-sm truncate">Site WordPress</span>
      </button>
      <ul v-show="wordpressOpen" class="mt-1 ml-4">
        <li>
          <Link 
            href="/wordpress/solicitar"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/wordpress/solicitar', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Solicitar</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/wordpress/solicitacoes"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/wordpress/solicitacoes', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Solicitações</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/wordpress/hospedagem"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/wordpress/hospedagem', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Hospedagem</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/wordpress/plugin"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/wordpress/plugin', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Plugin</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/wordpress/termos"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/wordpress/termos', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Termos</span>
          </Link>
        </li>
      </ul>
    </li>

    <!-- Tráfego Pago -->
    <li>
      <button 
        type="button" 
        class="nav-btn nav-submenu-toggle"
        :class="{ 'open': trafegoOpen, 'nav-btn--active': trafegoOpen || currentPath.startsWith('/trafego'), 'nav-btn--compact': collapsed }"
        @click="trafegoOpen = !trafegoOpen"
      >
        <span class="flex-1 text-sm truncate">Tráfego Pago</span>
      </button>
      <ul v-show="trafegoOpen" class="mt-1 ml-4">
        <li>
          <Link 
            href="/trafego/solicitar"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/trafego/solicitar', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Solicitar</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/trafego/solicitacoes"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/trafego/solicitacoes', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Solicitações</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/trafego/anuncios"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/trafego/anuncios', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Anúncios</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/trafego/termos"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/trafego/termos', 'nav-btn--compact': collapsed }"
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
        :class="{ 'open': financeiroOpen, 'nav-btn--active': financeiroOpen || currentPath.startsWith('/financeiro'), 'nav-btn--compact': collapsed }"
        @click="financeiroOpen = !financeiroOpen"
      >
        <span class="flex-1 text-sm truncate">Financeiro</span>
      </button>
      <ul v-show="financeiroOpen" class="mt-1 ml-4">
        <li>
          <Link 
            href="/financeiro/extrato"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/financeiro/extrato', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Extrato</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/financeiro/comprar-creditos"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/financeiro/comprar-creditos', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Comprar Créditos</span>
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
      </ul>
    </li>

    <!-- Configuração -->
    <li>
      <button 
        type="button" 
        class="nav-btn nav-submenu-toggle"
        :class="{ 'open': configOpen, 'nav-btn--active': configOpen || currentPath.startsWith('/configuracao'), 'nav-btn--compact': collapsed }"
        @click="configOpen = !configOpen"
      >
        <span class="flex-1 text-sm truncate">Configuração</span>
      </button>
      <ul v-show="configOpen" class="mt-1 ml-4">
        <li>
          <Link 
            href="/configuracao/empresa"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/configuracao/empresa', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Empresa</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/configuracao/branding"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/configuracao/branding', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Branding</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/configuracao/logotipo"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/configuracao/logotipo', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Logotipo</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/configuracao/senhas"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/configuracao/senhas', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Senhas</span>
          </Link>
        </li>
        <li>
          <Link 
            href="/configuracao/colaborador"
            class="nav-btn"
            :class="{ 'nav-btn--active': currentPath === '/configuracao/colaborador', 'nav-btn--compact': collapsed }"
          >
            <span class="nav-text-sm">Colaborador</span>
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
const wordpressOpen = ref(false)
const trafegoOpen = ref(false)
const financeiroOpen = ref(false)
const configOpen = ref(false)

// Computed
const currentPath = computed(() => window.location.pathname)
</script>
