<script setup>
import { onMounted, onBeforeUnmount, ref, watch } from 'vue';
import Chart from 'chart.js/auto';

const props = defineProps({ type: String, data: Object, options: Object });
const el = ref(null);
let chart;

function render() {
  if (!el.value) return;
  if (chart) chart.destroy();
  chart = new Chart(el.value, { type: props.type, data: props.data, options: props.options });
}

onMounted(render);
watch(() => props.data, render, { deep: true });
onBeforeUnmount(() => chart?.destroy());
</script>

<template>
  <canvas ref="el"></canvas>
</template>
