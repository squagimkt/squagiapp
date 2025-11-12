<template>
  <StagesWrapper :sources="props.sources" />
</template>

<script setup lang="ts">
import { defineAsyncComponent } from 'vue'
const StagesWrapper = defineAsyncComponent(() => import('@/pages/admin/leads/sources/Index.vue'))
const props = defineProps<{ sources: any[] }>()
</script>
