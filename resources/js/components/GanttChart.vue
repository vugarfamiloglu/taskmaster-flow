<script setup>
import { onMounted, ref, watch, nextTick } from 'vue';
import Gantt from 'frappe-gantt';

const props = defineProps({ tasks: Array, viewMode: { type: String, default: 'Week' } });
const host = ref(null);
let gantt;

function render() {
  if (!host.value || !props.tasks?.length) return;
  host.value.replaceChildren();
  try {
    gantt = new Gantt(host.value, props.tasks, {
      view_mode: props.viewMode,
      bar_height: 22,
      bar_corner_radius: 5,
      padding: 16,
      readonly: true,
      popup_on: 'hover',
    });
  } catch (e) {
    /* frappe-gantt can throw on degenerate ranges; ignore */
  }
}

onMounted(() => nextTick(render));
watch(() => [props.tasks, props.viewMode], () => nextTick(render), { deep: true });
</script>

<template>
  <div v-if="tasks?.length" ref="host" class="gantt-host"></div>
  <div v-else class="empty">No scheduled tasks in this view.</div>
</template>

<style>
.gantt-host { overflow-x: auto; }
.gantt .grid-header { fill: var(--paper-2); }
.gantt .grid-row { fill: var(--paper); }
.gantt .grid-row:nth-child(even) { fill: var(--paper-2); }
.gantt .row-line { stroke: var(--line); }
.gantt .tick { stroke: var(--line-2); }
.gantt .today-highlight { fill: var(--primary-soft); opacity: 0.5; }
.gantt .bar { fill: #e3e4f3; stroke: none; }
.gantt .bar-progress { fill: var(--primary); }
.gantt .g-high .bar-progress { fill: #f0556a; }
.gantt .g-high .bar { fill: #fbdadf; }
.gantt .g-medium .bar-progress { fill: #e6960c; }
.gantt .g-medium .bar { fill: #f9e6c4; }
.gantt .g-low .bar-progress { fill: #5B5BD6; }
.gantt .g-overdue .bar { stroke: var(--coral); stroke-width: 1.5px; stroke-dasharray: 4 3; }
.gantt .bar-label { fill: #fff; font-family: var(--font-sans); font-weight: 600; font-size: 12px; }
.gantt .bar-label.big { fill: var(--ink-soft); }
.gantt .lower-text, .gantt .upper-text { fill: var(--muted); font-family: var(--font-mono); font-size: 10px; }
.gantt-container .popup-wrapper { background: var(--ink); border-radius: 8px; font-family: var(--font-sans); }
</style>
