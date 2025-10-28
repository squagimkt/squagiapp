<script setup lang="ts">
defineProps<{
  collapsed?: boolean
}>()
</script>

<template>
  <div class="flex items-center gap-2">
    <!-- use the same anchor spacing/classes as menu items so the favicon aligns exactly with menu icons -->
    <a href="/dashboard" :class="[
        'group flex items-center gap-3 rounded-md p-2 no-underline w-full',
        collapsed ? 'justify-center' : 'justify-start'
      ]">
      <div :class="[ 
        collapsed ? 'w-6 h-6' : 'w-6 h-6', 
        'flex items-center justify-center rounded bg-sidebar-primary text-sidebar-primary-foreground shrink-0' 
      ]">
        <!-- small inline SVG brand (favicon-sized) -->
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 255.5" class="w-5 h-5" aria-hidden="true" focusable="false">
          <rect fill="#ffffff" x="25" y="15" width="203" height="227"/>
          <path fill="#017afc" d="M2.9,2.9L0,5.8v243.8l3.1,3,3,2.9h243.8l3-2.9,3.1-3V5.8l-2.9-2.9-2.9-2.9H5.8l-2.9,2.9ZM155.4,35c16.1,4.1,30.7,14.4,38.3,27.2,3.7,6,7.6,20,7.1,25l-.3,3.3h-21.5c-20.7,0-21.5-.1-21.8-2-1.7-9.7-5.7-15.5-13.2-18.8-4.3-2-6.3-2-41.2-1.8-20.2.1-37.2,0-37.8-.4-1.8-1.1,4.1-10.3,10.5-16.3,8.7-8.1,21.7-14.6,34.6-17.1,2.4-.5,11.9-.9,21-1,13.5-.1,18,.3,24.3,1.9ZM141,109.6c40.3,14.7,55.6,28.5,59.2,53.1,3.3,22.9-6.7,42-27.2,52.2-20.2,9.9-51.4,11-75.3,2.4-15.7-5.5-30.3-17.7-36.7-30.6-2.8-5.7-5.9-18.3-6-24.5v-2.2l22.2.2,22.2.3.4,4.5c1.3,15.4,11.7,23,31.7,23,14.2,0,20.9-3.2,24.1-11.5,1.5-4,1.5-5.3.5-10-2.1-9.3-8-13.2-33.1-22-23.9-8.5-36.5-15.1-46.6-24.7-5.3-5-11.4-13.4-11.4-15.7,0-.9,7.2-1.1,29.8-.9l29.7.4,16.5,6Z"/>
        </svg>
      </div>
      <span v-if="!collapsed" class="font-semibold">SQUAGI BRASIL</span>
    </a>
  </div>
</template>