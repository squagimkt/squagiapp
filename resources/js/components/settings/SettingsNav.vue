<template>
  <nav aria-label="Configurações" class="">
    <!-- Mobile: horizontal tabs -->
    <div class="flex md:hidden gap-2 overflow-x-auto pb-2">
      <Link
        href="/settings/profile"
        class="whitespace-nowrap px-3 py-2 rounded-md text-sm"
        :class="active === 'profile' ? 'bg-neutral-800 text-white' : 'text-neutral-300 hover:bg-neutral-800'"
      >
        Perfil
      </Link>

      <Link
        href="/settings/password"
        class="whitespace-nowrap px-3 py-2 rounded-md text-sm"
        :class="active === 'password' ? 'bg-neutral-800 text-white' : 'text-neutral-300 hover:bg-neutral-800'"
      >
        Senha
      </Link>

      <Link
        v-if="['admin', 'designer', 'traffic_manager', 'developer', 'developer_wp', 'manager', 'financial', 'accounting', 'lawyer', 'seller'].includes(page.props.auth?.user?.role)"
        href="/settings/pix"
        class="whitespace-nowrap px-3 py-2 rounded-md text-sm"
        :class="active === 'pix' ? 'bg-neutral-800 text-white' : 'text-neutral-300 hover:bg-neutral-800'"
      >
        PIX
      </Link>

    </div>

    <!-- Desktop: vertical nav -->
    <div class="hidden md:block">
      <ul class="flex flex-col gap-2">
        <li>
          <Link
            href="/settings/profile"
            class="block text-left w-full p-3 rounded-md text-sm"
            :class="active === 'profile' ? 'bg-neutral-800 text-white' : 'text-neutral-300 hover:bg-neutral-800'"
          >
            Perfil
          </Link>
        </li>

        <li>
          <Link
            href="/settings/password"
            class="block text-left w-full p-3 rounded-md text-sm"
            :class="active === 'password' ? 'bg-neutral-800 text-white' : 'text-neutral-300 hover:bg-neutral-800'"
          >
            Senha
          </Link>
        </li>

        <li v-if="['admin', 'designer', 'traffic_manager', 'developer', 'developer_wp', 'manager', 'financial', 'accounting', 'lawyer', 'seller'].includes(page.props.auth?.user?.role)">
          <Link
            href="/settings/pix"
            class="block text-left w-full p-3 rounded-md text-sm"
            :class="active === 'pix' ? 'bg-neutral-800 text-white' : 'text-neutral-300 hover:bg-neutral-800'"
          >
            PIX
          </Link>
        </li>
      </ul>
    </div>
  </nav>
</template>

<script setup lang="ts">
import { defineProps } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

defineProps<{ active?: string }>()

const page = usePage()
</script>

<style scoped>
/* ensure mobile horizontal scroller has some padding */
.whitespace-nowrap { white-space: nowrap }
</style>
