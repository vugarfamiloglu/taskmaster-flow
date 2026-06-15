<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import Icon from '../components/Icon.vue';
import TaskCard from '../components/TaskCard.vue';
import GanttChart from '../components/GanttChart.vue';
import api from '../api';
import { useUiStore } from '../stores/ui';
import { fmtDate, toGanttTask } from '../format';

const route = useRoute();
const ui = useUiStore();
const project = ref(null);
const loading = ref(true);

async function load() {
  loading.value = true;
  try {
    project.value = (await api.get(`/projects/${route.params.id}`)).data;
  } catch (e) {
    ui.toast('error', 'Project not found');
  } finally {
    loading.value = false;
  }
}
onMounted(load);
watch(() => route.params.id, load);

// Re-load when a task modal closes (so edits reflect).
watch(() => ui.taskModal, (v, old) => { if (old && !v) load(); });

const progress = computed(() => {
  const p = project.value;
  return p?.tasks_count ? Math.round((p.done_tasks_count / p.tasks_count) * 100) : 0;
});
const ganttTasks = computed(() => (project.value?.tasks || []).map(toGanttTask));
const grouped = computed(() => {
  const g = { pending: [], doing: [], done: [] };
  (project.value?.tasks || []).forEach((t) => g[t.status]?.push(t));
  return g;
});
const cols = [
  { key: 'pending', label: 'Pending' },
  { key: 'doing', label: 'In Progress' },
  { key: 'done', label: 'Done' },
];
</script>

<template>
  <div v-if="project" class="stack">
    <RouterLink to="/projects" class="back"><Icon name="arrowLeft" :size="14" /> All projects</RouterLink>

    <div class="card card-pad p-head">
      <span class="p-color" :style="{ background: project.color }" />
      <div style="flex:1;min-width:0">
        <h1>{{ project.name }}</h1>
        <p v-if="project.description" class="muted" style="margin-top:4px">{{ project.description }}</p>
        <div class="p-meta">
          <span class="num">{{ project.done_tasks_count }}/{{ project.tasks_count }} tasks done</span>
          <span v-if="project.due_date"><Icon name="calendar" :size="13" /> Due {{ fmtDate(project.due_date, 'MMM d, yyyy') }}</span>
        </div>
      </div>
      <div class="p-progress">
        <div class="ring" :style="{ background: `conic-gradient(${project.color} ${progress * 3.6}deg, var(--line) 0)` }">
          <span class="num">{{ progress }}%</span>
        </div>
        <button class="btn btn-primary btn-sm" @click="ui.openTaskModal(null, { project_id: project.id })"><Icon name="plus" :size="14" /> Add task</button>
      </div>
    </div>

    <div class="card card-pad">
      <div class="section-title" style="margin-bottom:14px">Project timeline</div>
      <GanttChart :tasks="ganttTasks" view-mode="Week" />
    </div>

    <div class="cols">
      <div v-for="c in cols" :key="c.key" class="col">
        <div class="col-head"><span>{{ c.label }}</span><span class="num muted">{{ grouped[c.key].length }}</span></div>
        <div class="stack" style="gap:11px">
          <TaskCard v-for="t in grouped[c.key]" :key="t.id" :task="t" :show-project="false" />
          <div v-if="!grouped[c.key].length" class="col-empty">—</div>
        </div>
      </div>
    </div>
  </div>
  <div v-else-if="loading" class="empty">Loading project…</div>
</template>

<style scoped>
.back { display: inline-flex; align-items: center; gap: 6px; color: var(--muted); font-size: 13px; font-weight: 600; }
.back:hover { color: var(--primary); }
.p-head { display: flex; align-items: center; gap: 18px; }
.p-color { width: 6px; align-self: stretch; border-radius: 99px; min-height: 60px; }
.p-meta { display: flex; gap: 16px; margin-top: 10px; font-size: 12.5px; color: var(--muted); }
.p-meta span { display: inline-flex; align-items: center; gap: 5px; }
.p-progress { display: flex; flex-direction: column; align-items: center; gap: 11px; }
.ring { width: 72px; height: 72px; border-radius: 99px; display: grid; place-items: center; }
.ring .num { width: 56px; height: 56px; background: var(--paper); border-radius: 99px; display: grid; place-items: center; font-weight: 700; font-size: 15px; }
.cols { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; align-items: start; }
.col-head { display: flex; justify-content: space-between; font-weight: 700; font-size: 13px; padding: 0 2px 12px; }
.col-empty { text-align: center; color: var(--faint); padding: 14px; }
@media (max-width: 1000px) { .cols { grid-template-columns: 1fr; } }
</style>
