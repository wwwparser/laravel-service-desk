import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import Home from './Home.vue';
import '../app.css';

createInertiaApp({
    defaults: {
        visitOptions: (_href, options) => options.method === 'get' ? {} : {
            headers: { ...options.headers, 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        },
    },
    resolve: () => Home,
    setup: ({ el, App, props, plugin }) => createApp({ render: () => h(App, props) }).use(plugin).mount(el),
});
