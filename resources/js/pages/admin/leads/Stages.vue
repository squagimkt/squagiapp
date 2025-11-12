<template>
  <Index :stages="stages" />
</template>

<script setup lang="ts">
import { defineAsyncComponent, computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const Index = defineAsyncComponent(() => import('./stages/Index.vue'))
const page = usePage()
const stages = computed(() => (page.props as any).stages || [])
</script>
