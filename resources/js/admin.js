import { createApp } from 'vue';
import AdminDashboard from './Admin/AdminDashboard.vue';

const el = document.getElementById('admin-app');
if (el) {
    const props = JSON.parse(el.dataset.props || '{}');
    createApp(AdminDashboard, props).mount(el);
}
