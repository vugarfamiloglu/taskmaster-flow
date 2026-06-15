<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import Icon from '../components/Icon.vue';
import GanttChart from '../components/GanttChart.vue';
import api from '../api';
import { useMetaStore } from '../stores/meta';
import { toGanttTask } from '../format';

const meta = useMetaStore();
const projectId = ref('');
const viewMode = ref('Week');
const rows = ref([]);

async function load() {
  const params = {};
  if (projectId.value) params.project_id = projectId.value;
  rows.value = (await api.get('/tasks', { params })).data;
}
onMounted(() => { if (!meta.projects.length) meta.refreshProjects(); load(); });
watch(projectId, load);

const ganttTasks = computed(() => rows.value.filter((t) => t.start_date || t.deadline).map(toGanttTask));
const modes = ['Day', 'Week', 'Month'];
</script>

<template>
  <div class="stack">
    <div class="page-head">
      <div>
        <h1>Gantt Timeline</h1>
        <p>Visualise task schedules across the portfolio. Bars are coloured by priority.</p>
      </div>
      <div style="display:flex;gap:10px;align-items:center">
        <select class="select" style="width:auto" v-model="projectId">
          <option value="">All projects</option>
          <option v-for="p in meta.projects" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
        <div class="seg">
          <button v-for="m in modes" :key="m" :class="{ active: viewMode === m }" @click="viewMode = m">{{ m }}</button>
        </div>
      </div>
    </div>

    <div class="legend">
      <span><span class="dot" style="background:#f0556a" /> High</span>
      <span><span class="dot" style="background:#e6960c" /> Medium</span>
      <span><span class="dot" style="background:#5B5BD6" /> Low</span>
      <span class="muted">{{ ganttTasks.length }} scheduled task(s)</span>
    </div>

    <div class="card card-pad">
      <GanttChart :tasks="ganttTasks" :view-mode="viewMode" />
    </div>
  </div>
</template>

<style scoped>
.seg { display: flex; gap: 4px; background: var(--paper-2); border: 1px solid var(--line); border-radius: var(--radius-sm); padding: 3px; }
.seg button { height: 30px; padding: 0 13px; border: none; background: transparent; border-radius: 7px; font-weight: 600; font-size: 12px; color: var(--muted); }
.seg button.active { background: var(--primary); color: #fff; }
.legend { display: flex; gap: 18px; align-items: center; font-size: 12px; color: var(--ink-soft); }
.legend span { display: inline-flex; align-items: center; gap: 6px; }
.legend .muted { margin-left: auto; }
</style>
