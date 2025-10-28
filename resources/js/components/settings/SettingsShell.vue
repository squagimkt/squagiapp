<template>
  <div class="flex flex-col md:flex-row gap-4 md:gap-6">
    <!-- Left nav (component) -->
    <aside class="w-full md:w-56">
      <div class="bg-transparent rounded-md p-0 md:p-2 md:sticky md:top-4">
        <settings-nav :active="activeComputed" />
      </div>
    </aside>

    <!-- Content area -->
    <div class="flex-1 min-w-0">
      <slot :active="activeComputed"> </slot>
    </div>
  </div>
</template>

<script setup lang="ts">
import { defineProps, computed } from 'vue'
import SettingsNav from '@/components/settings/SettingsNav.vue'

const props = defineProps<{ defaultTab?: string; activeTab?: string }>()

// active can be controlled via prop 'activeTab' or fallback to defaultTab
const activeComputed = computed(() => {
  return props.activeTab || props.defaultTab || 'profile'
})
</script>

<script lang="ts">
export default {
  components: { SettingsNav }
}
</script>

<style scoped>
.hidden { display: none }
@media (min-width: 640px) {
  .sm\:block { display: block }
}
</style>
