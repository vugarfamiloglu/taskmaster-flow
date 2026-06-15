import { defineStore } from 'pinia';
import api from '../api';

const emptyFilters = { search: '', priority: 'all', status: 'all', project_id: '', employee_id: '', tag_id: '' };

export const useTasksStore = defineStore('tasks', {
  state: () => ({
    tasks: [],
    loading: false,
    filters: { ...emptyFilters },
  }),
  getters: {
    byStatus: (state) => (status) => state.tasks.filter((t) => t.status === status),
    activeFilterCount: (state) =>
      Object.entries(state.filters).filter(([k, v]) => v && v !== 'all' && !(k === 'search' && v === '')).length,
  },
  actions: {
    async fetch() {
      this.loading = true;
      try {
        const params = {};
        for (const [k, v] of Object.entries(this.filters)) {
          if (v && v !== 'all') params[k] = v;
        }
        this.tasks = (await api.get('/tasks', { params })).data;
      } finally {
        this.loading = false;
      }
    },
    resetFilters() {
      this.filters = { ...emptyFilters };
      return this.fetch();
    },
    async create(payload) {
      const { data } = await api.post('/tasks', payload);
      this.tasks.unshift(data);
      return data;
    },
    async update(id, payload) {
      const { data } = await api.put(`/tasks/${id}`, payload);
      this.replace(data);
      return data;
    },
    async move(task, status) {
      return this.update(task.id, { status });
    },
    async remove(id) {
      await api.delete(`/tasks/${id}`);
      this.tasks = this.tasks.filter((t) => t.id !== id);
    },
    async startTimer(taskId) {
      const { data } = await api.post(`/tasks/${taskId}/timer/start`);
      this.replace(data.task);
      return data.entry;
    },
    async stopTimer(taskId) {
      const { data } = await api.post(`/tasks/${taskId}/timer/stop`);
      this.replace(data.task);
      return data.entry;
    },
    async activeTimer() {
      return (await api.get('/timer/active')).data.active;
    },
    replace(task) {
      const i = this.tasks.findIndex((t) => t.id === task.id);
      if (i >= 0) this.tasks.splice(i, 1, task);
    },
  },
});
