<script setup>
import { reactive, ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import Icon from '../components/Icon.vue';
import { useMetaStore } from '../stores/meta';
import { useUiStore } from '../stores/ui';
import { fmtDate } from '../format';

const meta = useMetaStore();
const ui = useUiStore();

const creating = ref(false);
const palette = ['#5B5BD6', '#16a394', '#f0556a', '#e6960c', '#8b5cf6', '#0EA5E9'];
const form = reactive({ name: '', description: '', color: palette[0], due_date: '' });

onMounted(() => { if (!meta.projects.length) meta.refreshProjects(); meta.loadDashboard().catch(() => {}); });

function progressOf(p) {
  return p.tasks_count ? Math.round((p.done_tasks_count / p.tasks_count) * 100) : 0;
}

async function create() {
  if (!form.name.trim()) { ui.toast('warn', 'Project name required'); return; }
  await meta.createProject({ ...form, due_date: form.due_date || null });
  ui.toast('success', 'Project created', form.name);
  Object.assign(form, { name: '', description: '', color: palette[0], due_date: '' });
  creating.value = false;
}

async function remove(p) {
  const ok = await ui.askConfirm({ title: 'Delete project?', message: `“${p.name}” and all its tasks will be removed.`, confirmLabel: 'Delete', danger: true });
  if (!ok) return;
  await meta.deleteProject(p.id);
  ui.toast('info', 'Project deleted');
}

const statusLabel = { active: 'Active', on_hold: 'On hold', completed: 'Completed', archived: 'Archived' };
</script>

<template>
  <div class="stack">
    <div class="page-head">
      <div>
        <h1>Projects</h1>
        <p>{{ meta.projects.length }} projects · track scope, progress and deadlines.</p>
      </div>
      <button class="btn btn-primary" @click="creating = !creating"><Icon name="plus" :size="16" /> New project</button>
    </div>

    <div v-if="creating" class="card card-pad create">
      <div class="create-grid">
        <div style="flex:1">
          <label class="field-label">Name</label>
          <input class="input" v-model="form.name" placeholder="Project name" @keydown.enter="create" />
        </div>
        <div>
          <label class="field-label">Due date</label>
          <input class="input" type="date" v-model="form.due_date" />
        </div>
        <div>
          <label class="field-label">Colour</label>
          <div class="swatches">
            <button v-for="c in palette" :key="c" class="sw" :class="{ on: form.color === c }" :style="{ background: c }" @click="form.color = c" />
          </div>
        </div>
      </div>
      <div style="margin-top:12px">
        <label class="field-label">Description</label>
        <input class="input" v-model="form.description" placeholder="Short description (optional)" />
      </div>
      <div style="display:flex;justify-content:flex-end;gap:9px;margin-top:14px">
        <button class="btn btn-ghost" @click="creating = false">Cancel</button>
        <button class="btn btn-primary" @click="create">Create project</button>
      </div>
    </div>

    <div class="proj-grid">
      <div v-for="p in meta.projects" :key="p.id" class="card proj-card">
        <span class="bar" :style="{ background: p.color }" />
        <div class="pc-body">
          <div class="pc-head">
            <RouterLink :to="`/projects/${p.id}`" class="pc-name">{{ p.name }}</RouterLink>
            <button class="icon-btn" style="width:30px;height:30px" @click="remove(p)"><Icon name="trash" :size="14" /></button>
          </div>
          <p v-if="p.description" class="pc-desc">{{ p.description }}</p>
          <div class="pc-progress">
            <div class="progress-track"><div class="progress-fill" :style="{ width: progressOf(p) + '%', background: p.color }" /></div>
            <span class="num">{{ progressOf(p) }}%</span>
          </div>
          <div class="pc-foot">
            <span class="pill" :class="p.status === 'active' ? 'pill-doing' : 'pill-pending'">{{ statusLabel[p.status] }}</span>
            <span class="muted num">{{ p.done_tasks_count }}/{{ p.tasks_count }} tasks</span>
            <span v-if="p.due_date" class="muted" style="margin-left:auto"><Icon name="calendar" :size="12" /> {{ fmtDate(p.due_date) }}</span>
          </div>
        </div>
      </div>
      <div v-if="!meta.projects.length" class="empty">No projects yet — create your first one.</div>
    </div>
  </div>
</template>

<style scoped>
.create-grid { display: flex; gap: 14px; align-items: flex-end; flex-wrap: wrap; }
.swatches { display: flex; gap: 6px; }
.sw { width: 30px; height: 30px; border-radius: 8px; border: 2px solid transparent; }
.sw.on { border-color: var(--ink); box-shadow: 0 0 0 2px var(--paper) inset; }

.proj-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }
.proj-card { display: flex; overflow: hidden; transition: box-shadow 0.15s, transform 0.15s; }
.proj-card:hover { box-shadow: var(--shadow); transform: translateY(-2px); }
.bar { width: 4px; flex-shrink: 0; }
.pc-body { padding: 16px 18px; flex: 1; min-width: 0; }
.pc-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
.pc-name { font-family: var(--font-display); font-weight: 700; font-size: 16px; }
.pc-name:hover { color: var(--primary); }
.pc-desc { font-size: 12.5px; color: var(--muted); margin: 6px 0 14px; line-height: 1.5; }
.pc-progress { display: flex; align-items: center; gap: 10px; margin-bottom: 13px; }
.pc-progress .progress-track { flex: 1; }
.pc-progress .num { font-size: 12.5px; font-weight: 700; }
.pc-foot { display: flex; align-items: center; gap: 10px; font-size: 11.5px; }
.pc-foot .muted { display: inline-flex; align-items: center; gap: 4px; }
</style>
