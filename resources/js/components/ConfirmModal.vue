<script setup>
import Icon from './Icon.vue';
import { useUiStore } from '../stores/ui';

const ui = useUiStore();
</script>

<template>
  <transition name="modal">
    <div v-if="ui.confirm" class="overlay" @mousedown.self="ui.resolveConfirm(false)">
      <div class="dialog card">
        <div class="d-head">
          <span class="ic" :class="{ danger: ui.confirm.danger }"><Icon name="alert" :size="19" /></span>
          <div>
            <h3 class="section-title">{{ ui.confirm.title }}</h3>
            <p v-if="ui.confirm.message" class="muted" style="margin-top:5px;font-size:13px">{{ ui.confirm.message }}</p>
          </div>
        </div>
        <div class="d-actions">
          <button class="btn btn-ghost" @click="ui.resolveConfirm(false)">Cancel</button>
          <button class="btn" :class="ui.confirm.danger ? 'btn-danger' : 'btn-primary'" @click="ui.resolveConfirm(true)">
            {{ ui.confirm.confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </transition>
</template>

<style scoped>
.overlay { position: fixed; inset: 0; z-index: 95; background: rgba(26, 27, 46, 0.42); display: grid; place-items: center; padding: 20px; }
.dialog { width: 420px; max-width: 100%; box-shadow: var(--shadow-lg); }
.d-head { display: flex; gap: 13px; padding: 22px 22px 14px; }
.ic { width: 38px; height: 38px; border-radius: 10px; flex-shrink: 0; display: grid; place-items: center; background: var(--primary-soft); color: var(--primary); }
.ic.danger { background: var(--coral-soft); color: var(--coral); }
.d-actions { display: flex; justify-content: flex-end; gap: 9px; padding: 0 22px 20px; }
.modal-enter-active, .modal-leave-active { transition: opacity 0.2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
</style>
