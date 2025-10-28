<template>
  <!-- Menu flutuante -->
  <div class="absolute bottom-full left-0 w-full mb-2 bg-[#1a1a1a] rounded-lg border border-neutral-800 shadow-lg overflow-hidden">
    <Link
      href="/settings/profile"
      class="block w-full px-4 py-2 text-sm text-white hover:bg-[#292929] transition-colors"
      @click="$emit('close')"
    >
      Configurações
    </Link>
    <button
      @click="handleLogout"
      class="w-full px-4 py-2 text-sm text-white text-left hover:bg-[#292929] transition-colors"
    >
      Sair
    </button>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

defineEmits<{
  (e: 'close'): void
}>()

async function handleLogout() {
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    await fetch('/logout', {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': token
      },
      credentials: 'same-origin'
    })
    window.location.href = '/'
  } catch (error) {
    console.error('Erro ao fazer logout:', error)
  }
}</script>
