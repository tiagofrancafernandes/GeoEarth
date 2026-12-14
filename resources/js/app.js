import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import 'iconify-icon';
import 'mapbox-gl/dist/mapbox-gl.css';

createInertiaApp({
    title: (title) => (title ? `${title} - GeoEarth` : 'GeoEarth - KML/KMZ Explorer'),
    resolve: (name) => {
        const pages = import.meta.glob('./pages/**/*.vue', { eager: true });
        return pages[`./pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
});
