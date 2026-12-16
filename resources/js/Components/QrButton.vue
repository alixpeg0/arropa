<script setup>
import { ref } from 'vue'
import ShareQr from './ShareQr.vue'
defineProps({ title: String, url: String, text: String })
const dialog = ref(null)
const open = ref(false)
function show() { open.value = true; dialog.value.showModal() }
</script>
<template>
  <button type="button" class="qr-open" aria-haspopup="dialog" :aria-label="`Código QR de ${title}`" @click="show"><ArropaIcon name="qr" /> QR</button>
  <dialog ref="dialog" class="qr-dialog" :aria-label="`Código QR de ${title}`" @click.self="dialog.close()" @close="open = false">
    <div v-if="open">
      <button type="button" class="qr-close" aria-label="Cerrar" autofocus @click="dialog.close()"><ArropaIcon name="close" /></button>
      <strong>{{ title }}</strong>
      <ShareQr :title="title" :url="url" :text="text" />
    </div>
  </dialog>
</template>
<style scoped>
.qr-open{flex:none;width:auto;white-space:nowrap;font-size:14px;padding:12px 14px;background:#fff;color:var(--ink)}
.qr-dialog{margin:auto;padding:26px;border:0;border-radius:22px;background:#fff;color:var(--ink);width:min(92vw,380px);max-height:90dvh;text-align:center}
.qr-dialog::backdrop{background:#092943aa;backdrop-filter:blur(4px)}
.qr-dialog strong{display:block;padding:0 34px;font-size:19px}
.qr-close{position:absolute;right:14px;top:14px;width:34px;height:34px;padding:0;background:#edf4f8;color:var(--ink);border:0;box-shadow:none;font-size:21px}
</style>
