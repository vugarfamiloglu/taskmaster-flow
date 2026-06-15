import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import 'frappe-gantt/dist/frappe-gantt.css';

createApp(App).use(createPinia()).use(router).mount('#app');
