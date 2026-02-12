<template>
  <div class="max-w-screen-2xl mx-auto">
    <!-- Two-column layout -->
    <div class="flex items-start gap-6">
      <!-- Left column -->
      <aside class="hidden md:flex flex-col w-64 self-start flex-shrink-0">
        <!-- Lead name OUTSIDE the menu background -->
        <h2 class="text-lg font-semibold text-white truncate mb-6 px-2.5 pt-1">
          {{ lead.first_name }} {{ lead.last_name }}
        </h2>

        <!-- Menu with background -->
        <div class="bg-[#121212] border-r border-neutral-800/50 p-3 rounded-sm">
          <nav class="flex flex-col space-y-0.5">
            <Link
              :href="`/admin/leads/${lead.id}/show`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'show'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Dados
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/company`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'company'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Empresa
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/history`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'history'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Histórico
            </Link>
            <button
              @click="handleDelete"
              class="px-2.5 py-2 rounded text-sm text-left transition-colors text-red-400 hover:bg-red-900/30 w-full"
            >
              Deletar
            </button>
          </nav>
        </div>
      </aside>

      <!-- Main content column -->
      <div class="flex-1">
        <!-- Mobile header (only visible on small screens) -->
        <div class="px-4 md:hidden mb-4">
          <h2 class="text-lg font-semibold text-white truncate mb-2">
            {{ lead.first_name }} {{ lead.last_name }}
          </h2>

          <nav class="flex space-x-4">
            <Link
              :href="`/admin/leads/${lead.id}/show`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'show'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Dados
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/company`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'company'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Empresa
            </Link>
            <Link
              :href="`/admin/leads/${lead.id}/history`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'history'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Histórico
            </Link>
            <button
              @click="handleDelete"
              class="px-3 py-1.5 rounded text-sm transition-colors text-red-400 hover:bg-red-900/30"
            >
              Deletar
            </button>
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
import { defineProps, defineEmits } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps<{
  lead: any
  current?: string
}>()

const emit = defineEmits<{
  delete: []
}>()

const lead = props.lead || {}
const current = props.current || 'show'

function handleDelete() {
  emit('delete')
}
</script>

<style scoped>
.rounded-sm {
  border-radius: 4px;
}
</style>
