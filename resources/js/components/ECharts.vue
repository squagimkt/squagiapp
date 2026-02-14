<template>
  <div ref="chartElement" class="w-full h-full"></div>
</template>

<script setup lang="ts">
import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
import * as echarts from 'echarts';

const props = defineProps({
  option: {
    type: Object,
    required: true,
  },
  autoresize: {
    type: Boolean,
    default: true,
  },
  theme: {
    type: String,
    default: 'light',
  },
});

const chartElement = ref(null);
let chart = null;
let resizeObserver = null;

const initChart = () => {
  if (chartElement.value && !chart) {
    chart = echarts.init(chartElement.value, props.theme);
    chart.setOption(props.option);

    if (props.autoresize) {
      resizeObserver = new ResizeObserver(() => {
        if (chart) {
          chart.resize();
        }
      });
      resizeObserver.observe(chartElement.value);
    }

    // Fallback para resize window
    window.addEventListener('resize', handleResize);
  }
};

const handleResize = () => {
  if (chart) {
    chart.resize();
  }
};

watch(
  () => props.option,
  (newOption) => {
    if (chart) {
      chart.setOption(newOption);
    }
  },
  { deep: true }
);

onMounted(() => {
  // Delay para garantir que o elemento está renderizado
  setTimeout(initChart, 0);
});

onBeforeUnmount(() => {
  if (chart) {
    chart.dispose();
    chart = null;
  }
  if (resizeObserver) {
    resizeObserver.disconnect();
  }
  window.removeEventListener('resize', handleResize);
});
</script>
