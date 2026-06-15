<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import Icon from '../components/Icon.vue';
import TaskCard from '../components/TaskCard.vue';
import { useTasksStore } from '../stores/tasks';
import { useMetaStore } from '../stores/meta';
import { useUiStore } from '../stores/ui';

const tasks = useTasksStore();
const meta = useMetaStore();
const ui = useUiStore();

const dragId = ref(null);
const dragOver = ref(null);

const columns = [
  { key: 'pending', label: 'Pending', tone: 'var(--muted)' },
  { key: 'doing', label: 'In Progress', tone: 'var(--primary)' },
  { key: 'done', label: 'Done', tone: 'var(--teal)' },
];

onMounted(() => tasks.fetch());

let searchTimer;
watch(() => tasks.filters.search, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => tasks.fetch(), 280);
});
watch(() => [tasks.filters.priority, tasks.filters.project_id, tasks.filters.employee_id, tasks.filters.tag_id], () => tasks.fetch());

function onDrop(status) {
  dragOver.value = null;
  const t = tasks.tasks.find((x) => x.id === dragId.value);
  dragId.value = null;
  if (t && t.status !== status) tasks.move(t, status).then(() => meta.loadDashboard().catch(() => {}));
}
</script>

<template>
  <div class="stack">
    <div class="page-head">
      <div>
        <h1>Task Board</h1>
        <p>Drag cards between columns, or filter by priority, project, person and tag.</p>
      </div>
      <button class="btn btn-primary" @click="ui.openTaskModal()"><Icon name="plus" :size="16" /> New task</button>
    </div>

    <!-- Filters -->
    <div class="card filters">
      <div class="search">
        <Icon name="search" :size="16" />
        <input class="input" style="padding-left:36px" placeholder="Search tasks…" v-model="tasks.filters.search" />
      </div>
      <select class="select" v-model="tasks.filters.priority">
        <option value="all">All priorities</option>
        <option value="high">High</option><option value="medium">Medium</option><option value="low">Low</option>
      </select>
      <select class="select" v-model="tasks.filters.project_id">
        <option value="">All projects</option>
        <option v-for="p in meta.projects" :key="p.id" :value="p.id">{{ p.name }}</option>
      </select>
      <select class="select" v-model="tasks.filters.employee_id">
        <option value="">Everyone</option>
        <option v-for="e in meta.employees" :key="e.id" :value="e.id">{{ e.name }}</option>
      </select>
      <select class="select" v-model="tasks.filters.tag_id">
        <option value="">All tags</option>
        <option v-for="t in meta.tags" :key="t.id" :value="t.id">{{ t.name }}</option>
      </select>
      <button v-if="tasks.activeFilterCount" class="btn btn-ghost btn-sm" @click="tasks.resetFilters()"><Icon name="x" :size="14" /> Clear</button>
    </div>

    <!-- Board -->
    <div class="board">
      <div v-for="col in columns" :key="col.key" class="column" :class="{ over: dragOver === col.key }"
        @dragover.prevent="dragOver = col.key" @dragleave="dragOver = null" @drop="onDrop(col.key)">
        <div class="col-head">
          <span class="col-title"><span class="dot" :style="{ background: col.tone }" /> {{ col.label }}</span>
          <span class="col-count num">{{ tasks.byStatus(col.key).length }}</span>
        </div>
        <button class="add-task" @click="ui.openTaskModal(null, { status: col.key })"><Icon name="plus" :size="14" /> Add task</button>
        <div class="col-body">
          <div v-for="t in tasks.byStatus(col.key)" :key="t.id" draggable="true"
            @dragstart="dragId = t.id" @dragend="dragId = null">
            <TaskCard :task="t" />
          </div>
          <div v-if="!tasks.byStatus(col.key).length && !tasks.loading" class="col-empty">No tasks here.</div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.filters { display: flex; gap: 10px; padding: 13px 15px; align-items: center; flex-wrap: wrap; }
.search { position: relative; flex: 1; min-width: 200px; }
.search svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--faint); }
.filters .select { width: auto; min-width: 130px; }

.board { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; align-items: start; }
.column { background: var(--paper-2); border: 1px solid var(--line); border-radius: var(--radius); padding: 13px; transition: background 0.15s, border-color 0.15s; }
.column.over { background: var(--primary-soft); border-color: var(--primary); }
.col-head { display: flex; align-items: center; justify-content: space-between; padding: 2px 4px 10px; }
.col-title { display: inline-flex; align-items: center; gap: 8px; font-weight: 700; font-size: 13.5px; }
.col-count { font-size: 12px; color: var(--muted); background: var(--paper); border: 1px solid var(--line); border-radius: 99px; padding: 1px 9px; }
.add-task { width: 100%; height: 34px; border: 1px dashed var(--line-2); background: transparent; border-radius: 9px; color: var(--muted); font-weight: 600; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; gap: 5px; margin-bottom: 11px; transition: all 0.15s; }
.add-task:hover { border-color: var(--primary); color: var(--primary); background: var(--paper); }
.col-body { display: flex; flex-direction: column; gap: 11px; min-height: 40px; }
.col-empty { text-align: center; color: var(--faint); font-size: 12.5px; padding: 18px 0; }
@media (max-width: 1000px) { .board { grid-template-columns: 1fr; } }
</style>
