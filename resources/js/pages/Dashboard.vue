<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { defineProps } from 'vue'
import layout from '@/layouts/AppLayout.vue';

const props = defineProps({ 
    user: Object,
    users: Array
})

async function logout() {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    await fetch('/logout', { method: 'POST', headers: { 'X-CSRF-TOKEN': token }, credentials: 'same-origin' })
    window.location.href = '/'
}
</script>

<template>
  <Head title="Dashboard" />
  <layout :users="users"/>
</template>
