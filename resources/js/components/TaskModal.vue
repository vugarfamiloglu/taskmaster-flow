<script setup>
import { reactive, computed, onMounted } from 'vue';
import Icon from './Icon.vue';
import { useUiStore } from '../stores/ui';
import { useMetaStore } from '../stores/meta';
import { useTasksStore } from '../stores/tasks';

const ui = useUiStore();
const meta = useMetaStore();
const tasks = useTasksStore();

const editing = computed(() => !!ui.taskModal.task);
const t = ui.taskModal.task;
const d = ui.taskModal.defaults || {};

const form = reactive({
  title: t?.title || '',
  description: t?.description || '',
  project_id: t?.project_id || t?.project?.id || d.project_id || meta.projects[0]?.id || '',
  employee_id: t?.employee_id || t?.employee?.id || d.employee_id || '',
  priority: t?.priority || 'medium',
  status: t?.status || d.status || 'pending',
  start_date: t?.start_date || '',
  deadline: t?.deadline || '',
  estimate_hours: t?.estimate_hours ?? 0,
  tags: (t?.tags || []).map((x) => x.id),
});

const saving = computed(() => busy.value);
const busy = { value: false };

function toggleTag(id) {
  const i = form.tags.indexOf(id);
  if (i >= 0) form.tags.splice(i, 1); else form.tags.push(id);
}

async function save() {
  if (!form.title.trim()) { ui.toast('warn', 'Title required'); return; }
  if (!form.project_id) { ui.toast('warn', 'Pick a project'); return; }
  const payload = {
    ...form,
    employee_id: form.employee_id || null,
    start_date: form.start_date || null,
    deadline: form.deadline || null,
    estimate_hours: Number(form.estimate_hours) || 0,
  };
  try {
    if (editing.value) {
      await tasks.update(t.id, payload);
      ui.toast('success', 'Task updated');
    } else {
      await tasks.create(payload);
      ui.toast('success', 'Task created', form.title);
    }
    await meta.loadDashboard().catch(() => {});
    ui.closeTaskModal();
  } catch (e) {
    ui.toast('error', 'Could not save', e?.response?.data?.message || '');
  }
}

const priorities = ['low', 'medium', 'high'];
const statuses = ['pending', 'doing', 'done'];
</script>

<template>
  <div class="overlay" @mousedown.self="ui.closeTaskModal()">
    <div class="dialog card">
      <div class="head">
        <h3 class="section-title">{{ editing ? 'Edit task' : 'New task' }}</h3>
        <button class="icon-btn" @click="ui.closeTaskModal()"><Icon name="x" :size="16" /></button>
      </div>

      <div class="body">
        <div>
          <label class="field-label">Title</label>
          <input class="input" v-model="form.title" placeholder="What needs to be done?" autofocus @keydown.enter="save" />
        </div>
        <div>
          <label class="field-label">Description</label>
          <textarea class="textarea" v-model="form.description" placeholder="Details, acceptance criteria…" />
        </div>

        <div class="two">
          <div>
            <label class="field-label">Project</label>
            <select class="select" v-model="form.project_id">
              <option v-for="p in meta.projects" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
          </div>
          <div>
            <label class="field-label">Assignee</label>
            <select class="select" v-model="form.employee_id">
              <option value="">Unassigned</option>
              <option v-for="e in meta.employees" :key="e.id" :value="e.id">{{ e.name }}</option>
            </select>
          </div>
        </div>

        <div class="two">
          <div>
            <label class="field-label">Priority</label>
            <div class="seg">
              <button v-for="p in priorities" :key="p" :class="{ active: form.priority === p, [p]: true }" @click="form.priority = p">{{ p }}</button>
            </div>
          </div>
          <div>
            <label class="field-label">Status</label>
            <div class="seg">
              <button v-for="s in statuses" :key="s" :class="{ active: form.status === s }" @click="form.status = s">{{ s === 'doing' ? 'in progress' : s }}</button>
            </div>
          </div>
        </div>

        <div class="three">
          <div>
            <label class="field-label">Start date</label>
            <input class="input" type="date" v-model="form.start_date" />
          </div>
          <div>
            <label class="field-label">Deadline</label>
            <input class="input" type="date" v-model="form.deadline" />
          </div>
          <div>
            <label class="field-label">Estimate (h)</label>
            <input class="input" type="number" min="0" step="0.5" v-model="form.estimate_hours" />
          </div>
        </div>

        <div>
          <label class="field-label">Tags</label>
          <div class="tagrow">
            <button v-for="tag in meta.tags" :key="tag.id" class="tagpick"
              :class="{ on: form.tags.includes(tag.id) }"
              :style="form.tags.includes(tag.id) ? { background: tag.color, borderColor: tag.color, color: '#fff' } : { color: tag.color, borderColor: tag.color + '55' }"
              @click="toggleTag(tag.id)">
              {{ tag.name }}
            </button>
            <span v-if="!meta.tags.length" class="muted" style="font-size:12px">No tags yet</span>
          </div>
        </div>
      </div>

      <div class="foot">
        <button class="btn btn-ghost" @click="ui.closeTaskModal()">Cancel</button>
        <button class="btn btn-primary" @click="save"><Icon name="check" :size="15" /> {{ editing ? 'Save changes' : 'Create task' }}</button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.overlay { position: fixed; inset: 0; z-index: 92; background: rgba(26, 27, 46, 0.42); display: grid; place-items: start center; padding: 40px 20px; overflow-y: auto; }
.dialog { width: 560px; max-width: 100%; box-shadow: var(--shadow-lg); }
.head { display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid var(--line); }
.body { padding: 20px 22px; display: flex; flex-direction: column; gap: 15px; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 13px; }
.three { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 13px; }
.seg { display: flex; gap: 5px; }
.seg button { flex: 1; height: 38px; border-radius: var(--radius-sm); border: 1px solid var(--line-2); background: var(--paper); color: var(--muted); font-weight: 600; font-size: 12px; text-transform: capitalize; transition: all 0.15s; }
.seg button.active { border-color: var(--primary); background: var(--primary-soft); color: var(--primary); }
.seg button.active.high { border-color: var(--coral); background: var(--coral-soft); color: var(--coral); }
.seg button.active.medium { border-color: var(--amber); background: var(--amber-soft); color: var(--amber); }
.tagrow { display: flex; flex-wrap: wrap; gap: 6px; }
.tagpick { height: 28px; padding: 0 11px; border-radius: 8px; border: 1px solid; background: var(--paper); font-size: 12px; font-weight: 600; transition: all 0.12s; }
.foot { display: flex; justify-content: flex-end; gap: 9px; padding: 0 22px 20px; }
@media (max-width: 560px) { .two, .three { grid-template-columns: 1fr; } }
</style>
