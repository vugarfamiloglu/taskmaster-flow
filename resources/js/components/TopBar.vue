<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import Icon from './Icon.vue';
import { useUiStore } from '../stores/ui';
import { useTasksStore } from '../stores/tasks';
import { useMetaStore } from '../stores/meta';
import { fmtDuration } from '../format';

const route = useRoute();
const ui = useUiStore();
const tasks = useTasksStore();
const meta = useMetaStore();

const crumb = computed(() => route.meta.crumb || 'TaskMaster');
const title = computed(() => route.meta.title || 'TaskMaster Flow');

// Live elapsed timer.
const now = ref(Date.now());
let tick;
onMounted(async () => {
  tick = setInterval(() => (now.value = Date.now()), 1000);
  try {
    const active = await tasks.activeTimer();
    if (active) ui.setTimer(active);
  } catch (e) { /* ignore */ }
});
onUnmounted(() => clearInterval(tick));

const elapsed = computed(() => {
  if (!ui.activeTimer) return 0;
  return Math.max(0, Math.floor((now.value - new Date(ui.activeTimer.startedAt).getTime()) / 1000));
});

async function stopTimer() {
  if (!ui.activeTimer) return;
  await tasks.stopTimer(ui.activeTimer.taskId);
  ui.setTimer(null);
  ui.toast('success', 'Timer stopped', fmtDuration(elapsed.value) + ' logged');
}
</script>

<template>
  <header class="topbar">
    <div style="display:flex;flex-direction:column;min-width:0">
      <span class="crumb">{{ crumb }}</span>
      <span class="title">{{ title }}</span>
    </div>

    <div style="margin-left:auto;display:flex;align-items:center;gap:12px">
      <button v-if="ui.activeTimer" class="timer-chip" @click="stopTimer" title="Stop running timer">
        <Icon name="stop" :size="13" />
        <span class="num">{{ fmtDuration(elapsed) }}</span>
        <span class="timer-label">tracking</span>
      </button>
      <button class="btn btn-primary" @click="ui.openTaskModal()">
        <Icon name="plus" :size="16" /> New task
      </button>
    </div>
  </header>
</template>

<style scoped>
.timer-chip {
  display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 14px;
  border-radius: var(--radius-sm); border: 1px solid var(--coral); background: var(--coral-soft);
  color: var(--coral); font-weight: 700; font-size: 13px;
}
.timer-chip .num { font-size: 13.5px; }
.timer-label { font-size: 11px; font-weight: 600; opacity: 0.8; text-transform: uppercase; letter-spacing: 0.04em; }
.timer-chip:hover { background: var(--coral); color: #fff; }
</style>
