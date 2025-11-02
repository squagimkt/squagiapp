<template>
  <div class="grid grid-cols-12 gap-2 items-center">
    <input v-model="local.name" @input="emitUpdate" placeholder="Descrição" class="col-span-5 px-2 py-1 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
    <input v-model.number="local.qty" @input="emitUpdate" type="number" min="0" step="0.01" class="col-span-2 px-2 py-1 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
    <input v-model="local.unit_value" @input="emitUpdate" placeholder="0,00" class="col-span-2 px-2 py-1 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
    <input v-model="local.tax" @input="emitUpdate" placeholder="Tax %" class="col-span-1 px-2 py-1 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
    <input v-model="local.tax2" @input="emitUpdate" placeholder="Tax2 %" class="col-span-1 px-2 py-1 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" />
    <button @click.prevent="remove" class="col-span-1 px-3 py-1 bg-red-600 hover:bg-red-700 text-white rounded">Rem</button>
  </div>
</template>

<script setup lang="ts">
import { reactive, toRefs, watch } from 'vue'
const props = defineProps({
  item: { type: Object, required: true }
})
const emits = defineEmits(['update','remove'])

const local = reactive({ ...props.item })

watch(() => props.item, (v) => {
  Object.assign(local, v)
})

function emitUpdate() {
  emits('update', { ...local })
}

function remove() {
  emits('remove')
}
</script>
