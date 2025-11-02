<template>
  <div class="bg-neutral-800 p-4 rounded">
    <div class="flex justify-between"><span>Subtotal</span><span>{{ format(subtotal) }}</span></div>
    <div class="flex justify-between"><span>Impostos</span><span>{{ format(totalTax) }}</span></div>
    <div class="flex justify-between font-bold text-lg mt-2"><span>Total</span><span>{{ format(total) }}</span></div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
const props = defineProps({ subtotal: { type: Number, default: 0 }, totalTax: { type: Number, default: 0 }, total: { type: Number, default: 0 } })

function format(v: number) {
  return v === null || v === undefined ? '0,00' : v.toFixed(2).replace('.', ',')
}
</script>
