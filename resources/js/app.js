import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { configureEcho } from '@laravel/echo-vue';

configureEcho({
    broadcaster: 'reverb',
});

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const navigating = ref(false);
        router.on('start', () => { navigating.value = true; });
        router.on('finish', () => { navigating.value = false; });

        return createApp({
            setup() {
                return () => h('div', [
                    h(App, props),
                    navigating.value ? h('div', { class: 'global-loading', role: 'status', 'aria-live': 'polite' }, [
                        h('div', { class: 'loading-spinner' }),
                        h('span', 'Cargando…'),
                    ]) : null,
                ]);
            },
        })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
