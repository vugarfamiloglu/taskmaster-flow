import { createRouter, createWebHistory } from 'vue-router';

const routes = [
  { path: '/', name: 'dashboard', component: () => import('./views/DashboardView.vue'), meta: { crumb: 'Overview', title: 'Dashboard' } },
  { path: '/board', name: 'board', component: () => import('./views/BoardView.vue'), meta: { crumb: 'Work', title: 'Task Board' } },
  { path: '/projects', name: 'projects', component: () => import('./views/ProjectsView.vue'), meta: { crumb: 'Work', title: 'Projects' } },
  { path: '/projects/:id', name: 'project', component: () => import('./views/ProjectDetailView.vue'), meta: { crumb: 'Work', title: 'Project' } },
  { path: '/gantt', name: 'gantt', component: () => import('./views/GanttView.vue'), meta: { crumb: 'Planning', title: 'Gantt Timeline' } },
  { path: '/calendar', name: 'calendar', component: () => import('./views/CalendarView.vue'), meta: { crumb: 'Planning', title: 'Calendar' } },
  { path: '/team', name: 'team', component: () => import('./views/TeamView.vue'), meta: { crumb: 'People', title: 'Team Workload' } },
];

export default createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
});
