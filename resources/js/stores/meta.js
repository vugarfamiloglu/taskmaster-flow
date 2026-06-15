import { defineStore } from 'pinia';
import api from '../api';

export const useMetaStore = defineStore('meta', {
  state: () => ({
    projects: [],
    employees: [],
    tags: [],
    dashboard: null,
    loaded: false,
  }),
  actions: {
    async loadAll() {
      const [projects, employees, tags] = await Promise.all([
        api.get('/projects'),
        api.get('/employees'),
        api.get('/tags'),
      ]);
      this.projects = projects.data;
      this.employees = employees.data;
      this.tags = tags.data;
      this.loaded = true;
    },
    async loadDashboard() {
      this.dashboard = (await api.get('/dashboard')).data;
    },
    async createProject(payload) {
      const { data } = await api.post('/projects', payload);
      await this.refreshProjects();
      return data;
    },
    async updateProject(id, payload) {
      const { data } = await api.put(`/projects/${id}`, payload);
      await this.refreshProjects();
      return data;
    },
    async deleteProject(id) {
      await api.delete(`/projects/${id}`);
      this.projects = this.projects.filter((p) => p.id !== id);
    },
    async refreshProjects() {
      this.projects = (await api.get('/projects')).data;
    },
    async createEmployee(payload) {
      await api.post('/employees', payload);
      this.employees = (await api.get('/employees')).data;
    },
    async deleteEmployee(id) {
      await api.delete(`/employees/${id}`);
      this.employees = this.employees.filter((e) => e.id !== id);
    },
    async createTag(payload) {
      const { data } = await api.post('/tags', payload);
      this.tags = (await api.get('/tags')).data;
      return data;
    },
    async deleteTag(id) {
      await api.delete(`/tags/${id}`);
      this.tags = this.tags.filter((t) => t.id !== id);
    },
  },
});
