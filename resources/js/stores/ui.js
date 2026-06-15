import { defineStore } from 'pinia';

let toastId = 0;

export const useUiStore = defineStore('ui', {
  state: () => ({
    toasts: [],
    confirm: null, // { title, message, confirmLabel, danger, resolve }
    activeTimer: null, // { entryId, taskId, startedAt }
    taskModal: null, // { task, defaults } when open
  }),
  actions: {
    toast(kind, title, message = '') {
      const id = ++toastId;
      this.toasts.push({ id, kind, title, message });
      setTimeout(() => this.dismiss(id), 4200);
    },
    dismiss(id) {
      this.toasts = this.toasts.filter((t) => t.id !== id);
    },
    askConfirm(opts) {
      return new Promise((resolve) => {
        this.confirm = { confirmLabel: 'Confirm', danger: false, ...opts, resolve };
      });
    },
    resolveConfirm(value) {
      this.confirm?.resolve(value);
      this.confirm = null;
    },
    setTimer(entry) {
      this.activeTimer = entry ? { entryId: entry.id, taskId: entry.task_id, startedAt: entry.started_at } : null;
    },
    openTaskModal(task = null, defaults = {}) {
      this.taskModal = { task, defaults };
    },
    closeTaskModal() {
      this.taskModal = null;
    },
  },
});
