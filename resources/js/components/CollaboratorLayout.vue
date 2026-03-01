<template>
  <div class="max-w-screen-2xl mx-auto">
    <!-- Two-column layout -->
    <div class="flex items-start gap-6">
      <!-- Left column -->
      <aside class="hidden md:flex flex-col w-64 self-start flex-shrink-0">
        <!-- Collaborator name OUTSIDE the menu background -->
        <h2 class="text-lg font-semibold text-white truncate mb-6 px-2.5 pt-1">
          {{ collaborator.first_name }} {{ collaborator.last_name }}
        </h2>

        <!-- Menu with background -->
        <div class="bg-[#121212] border-r border-neutral-800/50 p-3 rounded-sm">
          <nav class="flex flex-col space-y-0.5">
            <Link
              :href="`/admin/collaborators/${collaborator.id}/view`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'view'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Perfil
            </Link>
            <Link
              :href="`/admin/collaborators/${collaborator.id}/earnings`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'earnings'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Ganhos
            </Link>
            <Link
              :href="`/admin/collaborators/${collaborator.id}/expenses`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'expenses'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Despesas
            </Link>
            <Link
              :href="`/admin/collaborators/${collaborator.id}/works`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'works'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Trabalhos
            </Link>
            <Link
              :href="`/admin/collaborators/${collaborator.id}/payment-settings`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'payment-settings'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Configuração de Pagamento
            </Link>
          </nav>
        </div>
      </aside>

      <!-- Main content column -->
      <div class="flex-1">
        <!-- Mobile header (only visible on small screens) -->
        <div class="px-4 md:hidden mb-4">
          <h2 class="text-lg font-semibold text-white truncate mb-2">
            {{ collaborator.first_name }} {{ collaborator.last_name }}
          </h2>

          <nav class="flex space-x-4">
            <Link
              :href="`/admin/collaborators/${collaborator.id}/view`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'view'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Perfil
            </Link>
            <Link
              :href="`/admin/collaborators/${collaborator.id}/earnings`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'earnings'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Ganhos
            </Link>
            <Link
              :href="`/admin/collaborators/${collaborator.id}/expenses`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'expenses'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Despesas
            </Link>
            <Link
              :href="`/admin/collaborators/${collaborator.id}/works`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'works'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Trabalhos
            </Link>
            <Link
              :href="`/admin/collaborators/${collaborator.id}/payment-settings`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'payment-settings'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Pagamento
            </Link>
          </nav>
        </div>

        <!-- Main content -->
        <div class="px-0 md:px-0">
          <slot />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { defineProps } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps<{
  collaborator: any
  current?: string
}>()

const collaborator = props.collaborator || {}
const current = props.current || 'view'
</script>

<style scoped>
.rounded-sm {
  border-radius: 4px;
}
</style>
