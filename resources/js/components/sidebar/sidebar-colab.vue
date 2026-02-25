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

    <!-- Serviços -->
    <li>
      <Link 
        href="/colab/services" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath === '/colab/services', 'nav-btn--compact': collapsed }"
      >
        <span class="nav-text-sm">Serviços</span>
      </Link>
    </li>

    <!-- Projetos -->
    <li>
      <Link 
        href="/projetos" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath === '/projetos', 'nav-btn--compact': collapsed }"
      >
        <span class="nav-text-sm">Projetos</span>
      </Link>
    </li>

    <!-- Relatórios -->
    <li>
      <Link 
        href="/relatorios" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath === '/relatorios', 'nav-btn--compact': collapsed }"
      >
        <span class="nav-text-sm">Relatórios</span>
      </Link>
    </li>
  </ul>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

usePage()

// Props
defineProps<{
  collapsed?: boolean
}>()

// Computed
const currentPath = computed(() => window.location.pathname)
</script>
