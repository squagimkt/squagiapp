<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import layout from '@/layouts/AppLayout.vue'

defineProps({ 
    user: Object,
    users: Array
})
</script>

<template>
  <Head title="Dashboard" />
  <layout :users="users"/>
</template>
