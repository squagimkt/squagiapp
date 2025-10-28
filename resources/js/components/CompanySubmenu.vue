<template>
  <div class="bg-neutral-800 border-b border-neutral-700">
    <div class="max-w-screen-2xl mx-auto">
      <nav class="flex">
        <Link
          :href="`/admin/companies/${companyId}/view`"
          :class="[
            'px-4 py-3 text-sm font-medium transition-colors',
            isActive('view') ? 'text-blue-500 border-b-2 border-blue-500' : 'text-neutral-400 hover:text-neutral-300'
          ]"
        >
          Dados
        </Link>
        <Link
          :href="`/admin/companies/${companyId}/team`"
          :class="[
            'px-4 py-3 text-sm font-medium transition-colors',
            isActive('team') ? 'text-blue-500 border-b-2 border-blue-500' : 'text-neutral-400 hover:text-neutral-300'
          ]"
        >
          Equipe
        </Link>
      </nav>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

defineOptions({ name: 'CompanySubmenu' })

const props = defineProps<{
  companyId: number | string
  current: string
}>()

function isActive(route: string) {
  return props.current === route
}
</script>