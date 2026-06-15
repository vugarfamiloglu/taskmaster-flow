<script setup>
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import Icon from './Icon.vue';
import { useMetaStore } from '../stores/meta';

const meta = useMetaStore();
const route = useRoute();

const overdue = computed(() => meta.dashboard?.kpis?.overdue_tasks ?? 0);

const groups = [
  { label: 'Overview', links: [{ to: '/', icon: 'dashboard', label: 'Dashboard' }] },
  { label: 'Work', links: [
    { to: '/board', icon: 'board', label: 'Task Board', badge: 'overdue' },
    { to: '/projects', icon: 'projects', label: 'Projects' },
  ] },
  { label: 'Planning', links: [
    { to: '/gantt', icon: 'gantt', label: 'Gantt Timeline' },
    { to: '/calendar', icon: 'calendar', label: 'Calendar' },
  ] },
  { label: 'People', links: [{ to: '/team', icon: 'team', label: 'Team Workload' }] },
];

function isActive(to) {
  return to === '/' ? route.path === '/' : route.path.startsWith(to);
}
</script>

<template>
  <aside class="sidebar">
    <div class="brand">
      <span class="brand-mark"><Icon name="bolt" :size="20" /></span>
      <div>
        <div class="brand-word">TaskMaster</div>
        <div class="brand-sub">FLOW · TRACKER</div>
      </div>
    </div>

    <nav>
      <div v-for="g in groups" :key="g.label">
        <div class="nav-label">{{ g.label }}</div>
        <RouterLink
          v-for="l in g.links" :key="l.to" :to="l.to"
          class="nav-link" active-class="" exact-active-class=""
          :class="{ 'router-link-active': isActive(l.to) }"
        >
          <Icon :name="l.icon" :size="18" />
          <span>{{ l.label }}</span>
          <span v-if="l.badge === 'overdue' && overdue > 0" class="nav-count">{{ overdue }}</span>
        </RouterLink>
      </div>
    </nav>

    <div class="sidebar-foot">
      Employee task &amp; project tracker.<br />Vue · Laravel · MySQL
    </div>
  </aside>
</template>
