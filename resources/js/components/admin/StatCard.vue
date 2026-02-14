<template>
  <div :class="['p-6 rounded-lg border border-gray-200', className]">
    <div class="flex items-center justify-between">
      <div>
        <p class="text-sm font-medium text-gray-600">{{ title }}</p>
        <p class="mt-2 text-3xl font-bold text-gray-900">{{ value }}</p>
        <p v-if="subValue" class="mt-1 text-sm text-gray-600">{{ subValue }}</p>
      </div>
      <div v-if="icon" class="p-3 bg-gray-100 rounded-lg">
        <component :is="icon" class="h-8 w-8 text-gray-600" />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps({
  title: {
    type: String,
    required: true,
  },
  value: {
    type: [String, Number],
    required: true,
  },
  subValue: {
    type: String,
    default: null,
  },
  icon: {
    type: Object,
    default: null,
  },
  className: {
    type: String,
    default: 'bg-white',
  },
})
</script>
