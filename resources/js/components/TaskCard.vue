<script setup>
import { computed } from 'vue';
import Icon from './Icon.vue';
import { useTasksStore } from '../stores/tasks';
import { useUiStore } from '../stores/ui';
import { fmtDate, fmtHours, daysUntil, initials, PRIORITY_LABEL } from '../format';

const props = defineProps({ task: Object, showProject: { type: Boolean, default: true } });
const tasks = useTasksStore();
const ui = useUiStore();

const isTracking = computed(() => ui.activeTimer?.taskId === props.task.id);
const days = computed(() => daysUntil(props.task.deadline));

const deadlineLabel = computed(() => {
  if (!props.task.deadline) return null;
  if (props.task.is_overdue) return `${Math.abs(days.value)}d overdue`;
  if (days.value === 0) return 'Due today';
  if (days.value === 1) return 'Due tomorrow';
  return `Due ${fmtDate(props.task.deadline)}`;
});

async function toggleTimer() {
  try {
    if (isTracking.value) {
      const e = await tasks.stopTimer(props.task.id);
      ui.setTimer(null);
      ui.toast('success', 'Timer stopped', `${props.task.title}`);
    } else {
      const e = await tasks.startTimer(props.task.id);
      ui.setTimer(e);
      ui.toast('info', 'Timer started', `${props.task.title}`);
    }
  } catch (err) {
    ui.toast('error', 'Timer failed', err?.response?.data?.message || '');
  }
}

async function setStatus(status) {
  await tasks.update(props.task.id, { status });
}

async function remove() {
  const ok = await ui.askConfirm({ title: 'Delete task?', message: `“${props.task.title}” will be permanently removed.`, confirmLabel: 'Delete', danger: true });
  if (!ok) return;
  await tasks.remove(props.task.id);
  ui.toast('info', 'Task deleted');
}
</script>

<template>
  <div class="tcard" :class="{ overdue: task.is_overdue }">
    <span class="proj-stripe" :style="{ background: task.project?.color || 'var(--primary)' }" />
    <div class="tcard-body">
      <div class="row1">
        <span class="pill" :class="`pill-${task.priority}`"><Icon name="flag" :size="11" /> {{ PRIORITY_LABEL[task.priority] }}</span>
        <div class="menu">
          <button class="mini" title="Edit" @click="ui.openTaskModal(task)"><Icon name="edit" :size="14" /></button>
          <button class="mini danger" title="Delete" @click="remove"><Icon name="trash" :size="14" /></button>
        </div>
      </div>

      <button class="title" @click="ui.openTaskModal(task)">{{ task.title }}</button>

      <div v-if="showProject && task.project" class="proj">{{ task.project.name }}</div>

      <div v-if="task.tags?.length" class="tags">
        <span v-for="t in task.tags" :key="t.id" class="tag-chip" :style="{ color: t.color, borderColor: t.color + '44' }">
          <span class="dot" :style="{ background: t.color }" />{{ t.name }}
        </span>
      </div>

      <div class="meta">
        <span v-if="task.employee" class="who">
          <span class="avatar" :style="{ background: task.employee.color, width: '22px', height: '22px', fontSize: '10px' }">{{ initials(task.employee.name) }}</span>
          {{ task.employee.name.split(' ')[0] }}
        </span>
        <span v-else class="who muted">Unassigned</span>

        <span v-if="deadlineLabel" class="due" :class="{ bad: task.is_overdue, soon: days !== null && days <= 1 && !task.is_overdue }">
          <Icon name="calendar" :size="12" /> {{ deadlineLabel }}
        </span>
      </div>

      <div class="footer">
        <span class="tracked num"><Icon name="clock" :size="13" /> {{ fmtHours(task.time_entries_sum_seconds) }}</span>
        <div class="actions">
          <button v-if="task.status !== 'done'" class="mini ok" title="Mark done" @click="setStatus('done')"><Icon name="check" :size="14" /></button>
          <button class="mini" :class="{ tracking: isTracking }" :title="isTracking ? 'Stop timer' : 'Start timer'" @click="toggleTimer">
            <Icon :name="isTracking ? 'stop' : 'play'" :size="13" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.tcard { position: relative; background: var(--paper); border: 1px solid var(--line); border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; transition: box-shadow 0.15s, transform 0.15s; }
.tcard:hover { box-shadow: var(--shadow); transform: translateY(-2px); }
.tcard.overdue { border-color: var(--coral-soft); }
.proj-stripe { position: absolute; left: 0; top: 0; bottom: 0; width: 3px; }
.tcard-body { padding: 12px 13px 11px 15px; display: flex; flex-direction: column; gap: 8px; }
.row1 { display: flex; align-items: center; justify-content: space-between; }
.menu { display: flex; gap: 3px; opacity: 0; transition: opacity 0.15s; }
.tcard:hover .menu { opacity: 1; }
.mini { width: 26px; height: 26px; border-radius: 7px; border: none; background: transparent; color: var(--muted); display: grid; place-items: center; }
.mini:hover { background: var(--paper-2); color: var(--ink); }
.mini.danger:hover { background: var(--coral-soft); color: var(--coral); }
.mini.ok:hover { background: var(--teal-soft); color: var(--teal); }
.mini.tracking { background: var(--coral); color: #fff; }
.title { text-align: left; border: none; background: none; padding: 0; font-weight: 600; font-size: 13.5px; color: var(--ink); line-height: 1.35; }
.title:hover { color: var(--primary); }
.proj { font-size: 11.5px; color: var(--muted); }
.tags { display: flex; flex-wrap: wrap; gap: 5px; }
.meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.who { display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 500; }
.due { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 600; color: var(--muted); }
.due.bad { color: var(--coral); }
.due.soon { color: var(--amber); }
.footer { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--line); padding-top: 9px; margin-top: 2px; }
.tracked { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; color: var(--muted); }
.actions { display: flex; gap: 4px; }
</style>
