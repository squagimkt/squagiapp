<template>
  <span :title="title" v-bind="$attrs">
    {{ getIcon() }}
  </span>
</template>

<script setup>
import { defineProps } from 'vue'

const props = defineProps({
  icon: {
    type: String,
    required: true,
  },
  title: String,
})

const iconMap = {
  'eye': '👁️',
  'eye-off': '👁️‍🗨️',
  'copy': '📋',
  'check': '✓',
  'pencil': '✎',
  'trash': '🗑️',
  'toggle-on': '◐',
  'toggle-off': '◑',
  'x': '✕',
}

const getIcon = () => iconMap[props.icon] || props.icon
</script>

