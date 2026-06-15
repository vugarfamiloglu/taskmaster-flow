<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import Icon from '../components/Icon.vue';
import ChartView from '../components/ChartView.vue';
import api from '../api';
import { useMetaStore } from '../stores/meta';
import { useUiStore } from '../stores/ui';
import { fmtDate, initials } from '../format';

const meta = useMetaStore();
const ui = useUiStore();
const sending = ref(false);

onMounted(() => meta.loadDashboard().catch(() => ui.toast('error', 'Failed to load dashboard')));

const d = computed(() => meta.dashboard);

const kpis = computed(() => {
  const k = d.value?.kpis;
  if (!k) return [];
  return [
    { label: 'Total tasks', value: k.total_tasks, icon: 'board', tone: 'var(--primary)' },
    { label: 'Completion', value: k.completion_rate + '%', icon: 'check', tone: 'var(--teal)' },
    { label: 'In progress', value: k.in_progress, icon: 'clock', tone: 'var(--violet)' },
    { label: 'Overdue', value: k.overdue_tasks, icon: 'alert', tone: 'var(--coral)' },
    { label: 'Tracked', value: k.tracked_hours + 'h', icon: 'clock', tone: 'var(--amber)' },
    { label: 'Active projects', value: k.active_projects, icon: 'projects', tone: 'var(--primary)' },
  ];
});

const statusChart = computed(() => {
  const s = d.value?.status_distribution || {};
  return {
    type: 'doughnut',
    data: { labels: ['Pending', 'In progress', 'Done'], datasets: [{ data: [s.pending, s.doing, s.done], backgroundColor: ['#cdd1de', '#5B5BD6', '#16a394'], borderWidth: 0 }] },
    options: { cutout: '66%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } },
  };
});
const priorityChart = computed(() => {
  const p = d.value?.priority_distribution || {};
  return {
    type: 'doughnut',
    data: { labels: ['High', 'Medium', 'Low'], datasets: [{ data: [p.high, p.medium, p.low], backgroundColor: ['#f0556a', '#e6960c', '#5B5BD6'], borderWidth: 0 }] },
    options: { cutout: '66%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } } },
  };
});

async function sendReminders() {
  sending.value = true;
  try {
    const { data } = await api.post('/reminders/run');
    ui.toast('success', 'Reminders sent', `${data.sent} digest email(s) queued (log mailer in dev).`);
  } catch (e) {
    ui.toast('error', 'Could not send reminders');
  } finally {
    sending.value = false;
  }
}
</script>

<template>
  <div v-if="d" class="stack">
    <div class="page-head">
      <div>
        <h1>Dashboard</h1>
        <p>Project progress, bottlenecks and team workload at a glance.</p>
      </div>
      <button class="btn" :disabled="sending" @click="sendReminders"><Icon name="mail" :size="16" /> {{ sending ? 'Sending…' : 'Send deadline reminders' }}</button>
    </div>

    <!-- KPIs -->
    <div class="kpis">
      <div v-for="k in kpis" :key="k.label" class="card kpi">
        <span class="kpi-ic" :style="{ background: k.tone + '18', color: k.tone }"><Icon :name="k.icon" :size="18" /></span>
        <div>
          <div class="kpi-val num">{{ k.value }}</div>
          <div class="kpi-label">{{ k.label }}</div>
        </div>
      </div>
    </div>

    <!-- Bottleneck alert -->
    <div class="card card-pad bottleneck" :class="{ warn: d.bottleneck.delayed_count > 0 }">
      <div class="bn-head">
        <span class="bn-ic"><Icon name="alert" :size="20" /></span>
        <div style="flex:1">
          <div class="section-title">Bottleneck report</div>
          <p class="muted" style="font-size:12.5px;margin-top:2px">
            <strong :style="{ color: d.bottleneck.delayed_count ? 'var(--coral)' : 'var(--teal)' }">{{ d.bottleneck.delayed_count }}</strong>
            delayed task(s) past their deadline.
          </p>
        </div>
        <div class="bn-projects">
          <span v-for="p in d.bottleneck.by_project" :key="p.project" class="bn-proj">
            <span class="dot" :style="{ background: p.color }" /> {{ p.project }} <b>{{ p.count }}</b>
          </span>
        </div>
      </div>
      <div v-if="d.bottleneck.tasks.length" class="bn-list">
        <div v-for="t in d.bottleneck.tasks" :key="t.id" class="bn-row">
          <span class="pill pill-overdue">{{ t.days_late }}d late</span>
          <span class="bn-title">{{ t.title }}</span>
          <span class="muted bn-meta">{{ t.project }} · {{ t.assignee || 'Unassigned' }}</span>
          <span class="pill" :class="`pill-${t.priority}`">{{ t.priority }}</span>
        </div>
      </div>
      <div v-else class="muted" style="font-size:13px">No delayed tasks — the team is on track. 🎉</div>
    </div>

    <div class="two-col">
      <!-- Project progress -->
      <div class="card card-pad">
        <div class="section-title" style="margin-bottom:16px">Project progress</div>
        <div class="stack" style="gap:15px">
          <RouterLink v-for="p in d.projects" :key="p.id" :to="`/projects/${p.id}`" class="proj-row">
            <div class="proj-top">
              <span class="proj-name"><span class="dot" :style="{ background: p.color }" /> {{ p.name }}</span>
              <span class="num muted">{{ p.done_tasks_count }}/{{ p.tasks_count }} · {{ p.progress }}%</span>
            </div>
            <div class="progress-track">
              <div class="progress-fill" :style="{ width: p.progress + '%', background: p.color }" />
            </div>
            <div v-if="p.overdue_tasks_count > 0" class="proj-warn"><Icon name="alert" :size="11" /> {{ p.overdue_tasks_count }} overdue</div>
          </RouterLink>
        </div>
      </div>

      <!-- Distributions -->
      <div class="card card-pad">
        <div class="section-title" style="margin-bottom:10px">Task distribution</div>
        <div class="donuts">
          <div class="donut">
            <div class="eyebrow" style="text-align:center;margin-bottom:6px">By status</div>
            <ChartView :type="statusChart.type" :data="statusChart.data" :options="statusChart.options" />
          </div>
          <div class="donut">
            <div class="eyebrow" style="text-align:center;margin-bottom:6px">Open by priority</div>
            <ChartView :type="priorityChart.type" :data="priorityChart.data" :options="priorityChart.options" />
          </div>
        </div>
      </div>
    </div>

    <div class="two-col">
      <!-- Workload -->
      <div class="card card-pad">
        <div class="section-title" style="margin-bottom:16px">Team workload</div>
        <div class="stack" style="gap:13px">
          <div v-for="w in d.workload" :key="w.id" class="wl-row">
            <span class="avatar" :style="{ background: w.color }">{{ initials(w.name) }}</span>
            <div style="flex:1;min-width:0">
              <div class="wl-top">
                <span class="wl-name">{{ w.name }}</span>
                <span class="num muted">{{ w.assigned_tasks }} open · {{ w.open_hours }}h</span>
              </div>
              <div class="progress-track" style="height:7px">
                <div class="progress-fill" :style="{ width: Math.min(100, w.load_pct) + '%', background: w.load_pct > 100 ? 'var(--coral)' : w.load_pct > 75 ? 'var(--amber)' : 'var(--teal)' }" />
              </div>
            </div>
            <span class="wl-pct num" :style="{ color: w.load_pct > 100 ? 'var(--coral)' : 'var(--ink-soft)' }">{{ w.load_pct }}%</span>
          </div>
        </div>
      </div>

      <!-- Upcoming -->
      <div class="card card-pad">
        <div class="section-title" style="margin-bottom:14px">Upcoming deadlines</div>
        <div v-if="d.upcoming.length" class="stack" style="gap:9px">
          <div v-for="t in d.upcoming" :key="t.id" class="up-row">
            <span class="avatar" :style="{ background: t.assignee_color || 'var(--faint)', width: '24px', height: '24px', fontSize: '10px' }">{{ initials(t.assignee || '?') }}</span>
            <div style="flex:1;min-width:0">
              <div class="up-title">{{ t.title }}</div>
              <div class="muted" style="font-size:11px">{{ t.project }}</div>
            </div>
            <span class="pill" :class="`pill-${t.priority}`">{{ t.priority }}</span>
            <span class="num up-date">{{ fmtDate(t.deadline) }}</span>
          </div>
        </div>
        <div v-else class="muted" style="font-size:13px">Nothing due in the next 7 days.</div>
      </div>
    </div>
  </div>
  <div v-else class="empty">Loading dashboard…</div>
</template>

<style scoped>
.kpis { display: grid; grid-template-columns: repeat(6, 1fr); gap: 14px; }
.kpi { display: flex; align-items: center; gap: 12px; padding: 16px 16px; }
.kpi-ic { width: 40px; height: 40px; border-radius: 11px; display: grid; place-items: center; flex-shrink: 0; }
.kpi-val { font-size: 22px; font-weight: 700; font-family: var(--font-display); }
.kpi-label { font-size: 11.5px; color: var(--muted); }
.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }

.bottleneck { border-left: 3px solid var(--line-2); }
.bottleneck.warn { border-left-color: var(--coral); }
.bn-head { display: flex; align-items: center; gap: 13px; }
.bn-ic { width: 40px; height: 40px; border-radius: 11px; background: var(--coral-soft); color: var(--coral); display: grid; place-items: center; flex-shrink: 0; }
.bottleneck:not(.warn) .bn-ic { background: var(--teal-soft); color: var(--teal); }
.bn-projects { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; max-width: 50%; }
.bn-proj { display: inline-flex; align-items: center; gap: 5px; font-size: 11.5px; color: var(--ink-soft); background: var(--paper-2); border: 1px solid var(--line); border-radius: 99px; padding: 3px 10px; }
.bn-list { margin-top: 16px; border-top: 1px solid var(--line); padding-top: 12px; display: flex; flex-direction: column; gap: 8px; }
.bn-row { display: flex; align-items: center; gap: 11px; }
.bn-title { font-weight: 600; font-size: 13px; flex-shrink: 0; }
.bn-meta { font-size: 11.5px; flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.proj-row { display: block; }
.proj-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 7px; font-size: 13px; }
.proj-name { display: inline-flex; align-items: center; gap: 8px; font-weight: 600; }
.proj-name .dot { width: 9px; height: 9px; }
.proj-top .num { font-size: 12px; }
.proj-warn { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: var(--coral); margin-top: 5px; font-weight: 600; }

.donuts { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.donut { height: 200px; display: flex; flex-direction: column; }
.donut canvas { flex: 1; }

.wl-row { display: flex; align-items: center; gap: 12px; }
.wl-top { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 12.5px; }
.wl-name { font-weight: 600; }
.wl-top .num { font-size: 11.5px; }
.wl-pct { font-size: 13px; font-weight: 700; width: 42px; text-align: right; }

.up-row { display: flex; align-items: center; gap: 10px; }
.up-title { font-weight: 600; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.up-date { font-size: 12px; color: var(--muted); width: 52px; text-align: right; }

@media (max-width: 1100px) { .kpis { grid-template-columns: repeat(3, 1fr); } .two-col { grid-template-columns: 1fr; } }
</style>
