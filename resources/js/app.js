import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import Layout from './Layout.vue'

const pages = import.meta.glob('./Pages/**/*.vue', { eager: true })

createInertiaApp({
  title: title => title ? `${title} · Arropa` : 'Arropa',
  resolve: name => {
    const page = pages[`./Pages/${name}.vue`].default
    page.layout ??= Layout
    return page
  },
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) }).use(plugin).mount(el)
  },
})

if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js')
