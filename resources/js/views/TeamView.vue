<script setup>
import { computed, onMounted, reactive } from 'vue';
import Icon from '../components/Icon.vue';
import { useMetaStore } from '../stores/meta';
import { useUiStore } from '../stores/ui';
import { initials } from '../format';

const meta = useMetaStore();
const ui = useUiStore();

const palette = ['#5B5BD6', '#16a394', '#f0556a', '#e6960c', '#8b5cf6', '#0EA5E9', '#EC4899', '#10B981'];
const emp = reactive({ name: '', email: '', role: 'Member', color: palette[0], weekly_capacity: 40 });
const tag = reactive({ name: '', color: palette[1] });

onMounted(() => meta.loadDashboard().catch(() => {}));

const workload = computed(() => meta.dashboard?.workload || []);

async function addEmployee() {
  if (!emp.name.trim() || !emp.email.trim()) { ui.toast('warn', 'Name and email required'); return; }
  try {
    await meta.createEmployee({ ...emp });
    await meta.loadDashboard().catch(() => {});
    ui.toast('success', 'Member added', emp.name);
    Object.assign(emp, { name: '', email: '', role: 'Member', color: palette[0], weekly_capacity: 40 });
  } catch (e) {
    ui.toast('error', 'Could not add', e?.response?.data?.message || '');
  }
}
async function removeEmployee(e) {
  const ok = await ui.askConfirm({ title: 'Remove member?', message: `${e.name} will be unassigned from their tasks.`, confirmLabel: 'Remove', danger: true });
  if (!ok) return;
  await meta.deleteEmployee(e.id);
  ui.toast('info', 'Member removed');
}
async function addTag() {
  if (!tag.name.trim()) { ui.toast('warn', 'Tag name required'); return; }
  try {
    await meta.createTag({ ...tag });
    ui.toast('success', 'Tag created', tag.name);
    tag.name = '';
  } catch (e) {
    ui.toast('error', 'Could not create tag', e?.response?.data?.message || '');
  }
}
async function removeTag(t) {
  const ok = await ui.askConfirm({ title: 'Delete tag?', message: `“${t.name}” will be removed from all tasks.`, confirmLabel: 'Delete', danger: true });
  if (!ok) return;
  await meta.deleteTag(t.id);
  ui.toast('info', 'Tag deleted');
}
</script>

<template>
  <div class="stack">
    <div class="page-head">
      <div>
        <h1>Team Workload</h1>
        <p>Capacity, open hours and assignments across the team.</p>
      </div>
    </div>

    <div class="card card-pad">
      <div class="section-title" style="margin-bottom:16px">Workload by member</div>
      <div class="stack" style="gap:16px">
        <div v-for="w in workload" :key="w.id" class="wl">
          <span class="avatar" :style="{ background: w.color, width: '36px', height: '36px', fontSize: '13px' }">{{ initials(w.name) }}</span>
          <div style="flex:1;min-width:0">
            <div class="wl-top">
              <span class="wl-name">{{ w.name }}</span>
              <span class="num muted">{{ w.assigned_tasks }} open · {{ w.open_hours }}h / {{ w.capacity }}h cap · {{ w.done }} done</span>
            </div>
            <div class="progress-track" style="height:9px">
              <div class="progress-fill" :style="{ width: Math.min(100, w.load_pct) + '%', background: w.load_pct > 100 ? 'var(--coral)' : w.load_pct > 75 ? 'var(--amber)' : 'var(--teal)' }" />
            </div>
          </div>
          <span class="wl-pct num" :style="{ color: w.load_pct > 100 ? 'var(--coral)' : w.load_pct > 75 ? 'var(--amber)' : 'var(--teal)' }">{{ w.load_pct }}%</span>
        </div>
        <div v-if="!workload.length" class="empty">No team members yet.</div>
      </div>
    </div>

    <div class="two-col">
      <!-- Members -->
      <div class="card card-pad">
        <div class="section-title" style="margin-bottom:14px">Members</div>
        <div class="stack" style="gap:9px;margin-bottom:16px">
          <div v-for="e in meta.employees" :key="e.id" class="member">
            <span class="avatar" :style="{ background: e.color }">{{ initials(e.name) }}</span>
            <div style="flex:1;min-width:0">
              <div class="m-name">{{ e.name }}</div>
              <div class="muted" style="font-size:11.5px">{{ e.role }} · {{ e.email }}</div>
            </div>
            <span class="num muted">{{ e.open_tasks_count ?? 0 }} open</span>
            <button class="icon-btn" style="width:30px;height:30px" @click="removeEmployee(e)"><Icon name="trash" :size="14" /></button>
          </div>
        </div>
        <div class="form-row">
          <input class="input" v-model="emp.name" placeholder="Name" />
          <input class="input" v-model="emp.email" placeholder="email@team.test" />
        </div>
        <div class="form-row" style="margin-top:9px">
          <input class="input" v-model="emp.role" placeholder="Role" style="flex:1" />
          <input class="input" type="number" v-model="emp.weekly_capacity" min="1" max="80" style="width:90px" title="Weekly capacity (h)" />
          <div class="swatches">
            <button v-for="c in palette.slice(0,6)" :key="c" class="sw" :class="{ on: emp.color === c }" :style="{ background: c }" @click="emp.color = c" />
          </div>
          <button class="btn btn-primary btn-sm" @click="addEmployee"><Icon name="plus" :size="14" /> Add</button>
        </div>
      </div>

      <!-- Tags -->
      <div class="card card-pad">
        <div class="section-title" style="margin-bottom:14px">Tags</div>
        <div class="tags-wrap">
          <span v-for="t in meta.tags" :key="t.id" class="tag-chip lg" :style="{ color: t.color, borderColor: t.color + '55' }">
            <span class="dot" :style="{ background: t.color }" />{{ t.name }}
            <span class="muted num">{{ t.tasks_count ?? 0 }}</span>
            <button class="tag-x" @click="removeTag(t)"><Icon name="x" :size="11" /></button>
          </span>
          <span v-if="!meta.tags.length" class="muted" style="font-size:12.5px">No tags yet.</span>
        </div>
        <div class="form-row" style="margin-top:16px">
          <input class="input" v-model="tag.name" placeholder="New tag name" @keydown.enter="addTag" />
          <div class="swatches">
            <button v-for="c in palette" :key="c" class="sw" :class="{ on: tag.color === c }" :style="{ background: c }" @click="tag.color = c" />
          </div>
          <button class="btn btn-primary btn-sm" @click="addTag"><Icon name="plus" :size="14" /> Add</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.wl { display: flex; align-items: center; gap: 14px; }
.wl-top { display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 13px; }
.wl-name { font-weight: 600; }
.wl-top .num { font-size: 11.5px; }
.wl-pct { font-size: 14px; font-weight: 700; width: 46px; text-align: right; }
.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
.member { display: flex; align-items: center; gap: 11px; padding: 8px 10px; border: 1px solid var(--line); border-radius: 10px; }
.m-name { font-weight: 600; font-size: 13px; }
.form-row { display: flex; gap: 9px; align-items: center; }
.swatches { display: flex; gap: 5px; }
.sw { width: 28px; height: 28px; border-radius: 7px; border: 2px solid transparent; flex-shrink: 0; }
.sw.on { border-color: var(--ink); }
.tags-wrap { display: flex; flex-wrap: wrap; gap: 8px; }
.tag-chip.lg { height: 30px; padding: 0 6px 0 11px; font-size: 12.5px; }
.tag-x { width: 20px; height: 20px; border: none; background: transparent; color: inherit; opacity: 0.6; border-radius: 5px; display: grid; place-items: center; }
.tag-x:hover { opacity: 1; background: rgba(0,0,0,0.06); }
@media (max-width: 1000px) { .two-col { grid-template-columns: 1fr; } }
</style>
