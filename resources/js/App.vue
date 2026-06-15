<script setup>
import { onMounted } from 'vue';
import Sidebar from './components/Sidebar.vue';
import TopBar from './components/TopBar.vue';
import Toaster from './components/Toaster.vue';
import ConfirmModal from './components/ConfirmModal.vue';
import TaskModal from './components/TaskModal.vue';
import { useMetaStore } from './stores/meta';
import { useUiStore } from './stores/ui';

const meta = useMetaStore();
const ui = useUiStore();

onMounted(async () => {
  try {
    await meta.loadAll();
  } catch (e) {
    ui.toast('error', 'Could not load data', 'Is the API reachable?');
  }
});
</script>

<template>
  <div class="app-shell">
    <Sidebar />
    <TopBar />
    <main class="workbench">
      <router-view v-slot="{ Component }">
        <transition name="fade" mode="out-in">
          <component :is="Component" />
        </transition>
      </router-view>
    </main>
  </div>

  <Toaster />
  <ConfirmModal />
  <TaskModal v-if="ui.taskModal" />
</template>

<style>
.fade-enter-active, .fade-leave-active { transition: opacity 0.18s ease, transform 0.18s ease; }
.fade-enter-from { opacity: 0; transform: translateY(6px); }
.fade-leave-to { opacity: 0; }
</style>
