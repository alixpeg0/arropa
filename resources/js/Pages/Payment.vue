<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { money } from '../money'
const props = defineProps({ payment: Object })
const busy = ref(false)
const verify = () => {
  if (busy.value) return
  busy.value = true
  router.post(`/pagos/${props.payment.reference}/verificar`, {}, { preserveScroll: true, onFinish: () => busy.value = false })
}
// Consulta a Pey cada 8 segundos mientras el cobro siga pendiente.
let timer
onMounted(() => timer = setInterval(() => props.payment.status === 'pendiente' && !document.hidden && verify(), 8000))
onUnmounted(() => clearInterval(timer))
const label = { creando: 'Creando', pendiente: 'Esperando tu pago', pagada: 'Pago confirmado', error: 'No se pudo crear', expirada: 'Venció sin pago' }
</script>
<template>
  <Head title="Pago CoDi" />
  <section class="single center">
    <small>PAGO CoDi CON PEY</small>
    <h2>{{ money(payment.amount) }}</h2>
    <p>{{ payment.campaign }}<br>Beneficiario: {{ payment.student }}</p>
    <span class="chip" :class="payment.status === 'pagada' ? 'Confirmada' : payment.status === 'pendiente' ? '' : 'Rechazada'" role="status">{{ label[payment.status] }}</span>
    <img v-if="payment.qr" class="qr" :src="`data:image/png;base64,${payment.qr}`" alt="Código QR CoDi">
    <p v-if="payment.status === 'pendiente'">{{ payment.channel === 'qr' ? 'Escanéalo con la opción CoDi de tu banca móvil.' : 'Revisa el aviso de CoDi en tu celular.' }} Vence a las {{ payment.expires }}.</p>
    <button v-if="['pendiente', 'expirada'].includes(payment.status)" :disabled="busy" @click="verify">Verificar con Pey</button>
    <p><small>REFERENCIA</small><br>{{ payment.reference }}</p>
    <Link :href="payment.back"><ArropaIcon name="left" /> Volver</Link>
  </section>
</template>
