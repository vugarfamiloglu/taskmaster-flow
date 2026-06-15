<script setup>
import { computed, onMounted, ref } from 'vue';
import {
  startOfMonth, endOfMonth, startOfWeek, endOfWeek, eachDayOfInterval,
  format, isSameMonth, isSameDay, addMonths, parseISO,
} from 'date-fns';
import Icon from '../components/Icon.vue';
import api from '../api';
import { useUiStore } from '../stores/ui';

const ui = useUiStore();
const cursor = ref(new Date());
const tasks = ref([]);

onMounted(async () => { tasks.value = (await api.get('/tasks')).data.filter((t) => t.deadline); });

const days = computed(() => {
  const from = startOfWeek(startOfMonth(cursor.value), { weekStartsOn: 1 });
  const to = endOfWeek(endOfMonth(cursor.value), { weekStartsOn: 1 });
  return eachDayOfInterval({ start: from, end: to });
});
const monthLabel = computed(() => format(cursor.value, 'MMMM yyyy'));
const today = new Date();

function tasksOn(day) {
  return tasks.value.filter((t) => isSameDay(parseISO(t.deadline), day));
}
const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
</script>

<template>
  <div class="stack">
    <div class="page-head">
      <div>
        <h1>Calendar</h1>
        <p>Tasks plotted on their deadline. Click a task to open it.</p>
      </div>
      <div class="cal-nav">
        <button class="icon-btn" @click="cursor = addMonths(cursor, -1)"><Icon name="arrowLeft" :size="16" /></button>
        <span class="cal-month">{{ monthLabel }}</span>
        <button class="icon-btn" @click="cursor = addMonths(cursor, 1)"><Icon name="arrowRight" :size="16" /></button>
        <button class="btn btn-sm" @click="cursor = new Date()">Today</button>
      </div>
    </div>

    <div class="card cal">
      <div class="cal-grid head">
        <div v-for="w in weekdays" :key="w" class="wd">{{ w }}</div>
      </div>
      <div class="cal-grid">
        <div v-for="day in days" :key="day.toISOString()" class="cell"
          :class="{ dim: !isSameMonth(day, cursor), today: isSameDay(day, today) }">
          <div class="daynum">{{ format(day, 'd') }}</div>
          <div class="day-tasks">
            <button v-for="t in tasksOn(day)" :key="t.id" class="evt" :class="{ overdue: t.is_overdue, done: t.status === 'done' }"
              :style="{ borderLeftColor: t.project?.color || 'var(--primary)' }" @click="ui.openTaskModal(t)" :title="t.title">
              <span class="dot" :class="`pr-${t.priority}`" />{{ t.title }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.cal-nav { display: flex; align-items: center; gap: 10px; }
.cal-month { font-family: var(--font-display); font-weight: 700; font-size: 16px; min-width: 150px; text-align: center; }
.cal { overflow: hidden; }
.cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); }
.cal-grid.head { border-bottom: 1px solid var(--line); }
.wd { padding: 11px; font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: 0.05em; text-align: center; }
.cell { min-height: 116px; border-right: 1px solid var(--line); border-bottom: 1px solid var(--line); padding: 7px 8px; display: flex; flex-direction: column; gap: 5px; }
.cell:nth-child(7n) { border-right: none; }
.cell.dim { background: var(--paper-2); }
.cell.dim .daynum { color: var(--faint); }
.cell.today .daynum { background: var(--primary); color: #fff; }
.daynum { width: 24px; height: 24px; border-radius: 7px; display: grid; place-items: center; font-size: 12px; font-weight: 600; font-family: var(--font-mono); }
.day-tasks { display: flex; flex-direction: column; gap: 4px; overflow: hidden; }
.evt { display: flex; align-items: center; gap: 5px; text-align: left; border: none; border-left: 3px solid; background: var(--paper-2); border-radius: 5px; padding: 3px 6px; font-size: 11px; font-weight: 500; color: var(--ink-soft); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.evt:hover { background: var(--primary-soft); }
.evt.overdue { background: var(--coral-soft); color: var(--coral); }
.evt.done { opacity: 0.55; text-decoration: line-through; }
.evt .dot { width: 6px; height: 6px; flex-shrink: 0; }
.pr-high { background: var(--coral); } .pr-medium { background: var(--amber); } .pr-low { background: var(--primary); }
@media (max-width: 800px) { .cell { min-height: 80px; } }
</style>
