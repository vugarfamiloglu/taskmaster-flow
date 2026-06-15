<script setup>
import Icon from './Icon.vue';
import { useUiStore } from '../stores/ui';

const ui = useUiStore();
const meta = {
  success: { icon: 'check', color: 'var(--teal)', bg: 'var(--teal-soft)' },
  error: { icon: 'alert', color: 'var(--coral)', bg: 'var(--coral-soft)' },
  info: { icon: 'bolt', color: 'var(--primary)', bg: 'var(--primary-soft)' },
  warn: { icon: 'alert', color: 'var(--amber)', bg: 'var(--amber-soft)' },
};
</script>

<template>
  <div class="toaster">
    <transition-group name="toast">
      <div v-for="t in ui.toasts" :key="t.id" class="toast card">
        <span class="ic" :style="{ background: meta[t.kind]?.bg, color: meta[t.kind]?.color }">
          <Icon :name="meta[t.kind]?.icon || 'bolt'" :size="15" />
        </span>
        <div style="min-width:0">
          <div class="t-title">{{ t.title }}</div>
          <div v-if="t.message" class="t-msg">{{ t.message }}</div>
        </div>
      </div>
    </transition-group>
  </div>
</template>

<style scoped>
.toaster { position: fixed; bottom: 22px; right: 22px; z-index: 90; display: flex; flex-direction: column; gap: 10px; max-width: 360px; }
.toast { display: flex; gap: 11px; align-items: flex-start; padding: 13px 15px; box-shadow: var(--shadow-lg); }
.ic { width: 28px; height: 28px; border-radius: 8px; display: grid; place-items: center; flex-shrink: 0; }
.t-title { font-weight: 700; font-size: 13px; }
.t-msg { font-size: 12px; color: var(--muted); margin-top: 2px; }
.toast-enter-active, .toast-leave-active { transition: all 0.25s var(--ease); }
.toast-enter-from { opacity: 0; transform: translateX(30px); }
.toast-leave-to { opacity: 0; transform: translateX(30px); }
</style>
