import './bootstrap';
import { createApp } from 'vue';
import SalesTerminal from './components/SalesTerminal.vue';

const app = createApp({});

app.component('sales-terminal', SalesTerminal);

app.mount('#app');
