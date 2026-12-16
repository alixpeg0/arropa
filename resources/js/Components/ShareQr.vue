<script setup>
import { onMounted, ref } from 'vue'
import QRCode from 'qrcode'
const props = defineProps({ title: String, url: String, text: String })
const image = ref('')
// Solo comparte el enlace de esta página. El cobro CoDi tiene su propio QR, generado por Pey.
const url = new URL(props.url ?? location.pathname, location.origin).href
const local = ['127.0.0.1', 'localhost'].includes(location.hostname)
onMounted(async () => image.value = await QRCode.toDataURL(url, { width: 640, margin: 2, color: { dark: '#10294a', light: '#ffffff' } }))
const file = 'qr-' + (props.title ?? 'arropa').normalize('NFD').replace(/[^\w]+/g, '-').toLowerCase() + '.png'
</script>
<template>
  <div class="center share-qr">
    <img v-if="image" class="qr" :src="image" :alt="`Código QR para abrir ${title}`">
    <p>{{ text ?? 'Escanea para abrir esta página y apoyar.' }}</p>
    <p v-if="local" class="field-error">Este equipo usa una dirección local: el código abrirá en celulares cuando el sitio esté publicado.</p>
    <a v-if="image" class="button" :href="image" :download="file"><ArropaIcon name="download" /> Descargar QR</a>
  </div>
</template>
