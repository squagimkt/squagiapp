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

    <!-- Tarefas -->
    <li>
      <Link 
        href="/tarefas" 
        class="nav-btn"
        :class="{ 'nav-btn--active': currentPath === '/tarefas', 'nav-btn--compact': collapsed }"
      >
        <span class="nav-text-sm">Tarefas</span>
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
import { ref, computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const $page = usePage()

// Props
defineProps<{
  collapsed?: boolean
}>()

// Computed
const currentPath = computed(() => window.location.pathname)
</script>
