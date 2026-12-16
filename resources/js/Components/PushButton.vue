<script setup>
import { onMounted, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
const key = usePage().props.vapid
const supported = !!key && 'serviceWorker' in navigator && 'PushManager' in window
const state = ref('off')
const error = ref('')
onMounted(async () => {
  if (!supported) return
  if (Notification.permission === 'denied') return state.value = 'denied'
  const registration = await navigator.serviceWorker.ready
  if (await registration.pushManager.getSubscription()) state.value = 'on'
})
const bytes = s => Uint8Array.from(atob((s + '='.repeat((4 - s.length % 4) % 4)).replace(/-/g, '+').replace(/_/g, '/')), c => c.charCodeAt(0))
async function enable() {
  error.value = ''
  try {
    if (await Notification.requestPermission() !== 'granted') return state.value = 'denied'
    const registration = await navigator.serviceWorker.ready
    const sub = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(key) })
    router.post('/avisos', sub.toJSON(), { preserveScroll: true, onSuccess: () => state.value = 'on' })
  } catch {
    error.value = 'Este navegador no permitió activar los avisos.'
  }
}
</script>
<template>
  <div v-if="supported" class="row" style="margin-bottom:18px">
    <button type="button" class="light" style="width:auto" :disabled="state === 'denied'" @click="enable">
      <ArropaIcon name="bell" /> {{ state === 'on' ? 'Avisos activados (actualizar)' : state === 'denied' ? 'Avisos bloqueados en el navegador' : 'Activar avisos en este dispositivo' }}
    </button>
    <span class="field-error">{{ error }}</span>
  </div>
</template>
