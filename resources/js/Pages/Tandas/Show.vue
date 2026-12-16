<script setup>
import { ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { money } from '../../money'
import ShareQr from '../../Components/ShareQr.vue'
const props = defineProps({ group: Object, members: Array, joined: Boolean, owner: Boolean, schedule: Array, idempotencyKey: String })
const page = usePage()
const join = useForm({ accept: false })
const pay = useForm({ channel: 'qr', phone: page.props.auth.phone ?? '', idempotency_key: props.idempotencyKey })
const copied = ref(false)
const share = async () => { await navigator.clipboard.writeText(location.href); copied.value = true }
const leave = () => confirm(props.owner ? '¿Cancelar la tanda?' : '¿Salir de la tanda?') && router.post(`/tandas/${props.group.slug}/salir`)
const chip = s => ({ pagada: 'Confirmada', atrasada: 'Rechazada' })[s] ?? ''
</script>
<template>
  <Head :title="group.name" />
  <section>
    <span class="chip">{{ group.status }}</span>
    <h2>{{ group.name }}</h2>
    <p>{{ money(group.quota) }} por persona cada {{ group.every }} días · {{ group.rounds }} rondas · inicio {{ group.starts }}</p>
    <div class="bar"><i :style="{ width: Math.min(100, group.paid * 100 / group.goal) + '%' }"></i></div>
    <p><b>{{ money(group.paid) }}</b> de {{ money(group.goal) }} · cumplimiento {{ group.compliance }}%</p>
    <p style="white-space:pre-line">{{ group.rules }}</p>
    <p><b>Participantes ({{ members.length }} de {{ group.places }}):</b> {{ members.join(', ') }}</p>
    <div class="row">
      <button type="button" class="light" style="width:auto" @click="share">{{ copied ? 'Enlace copiado ✓' : 'Copiar enlace de invitación' }}</button>
      <button v-if="joined && group.status === 'abierta'" type="button" class="light" style="width:auto" @click="leave">{{ owner ? 'Cancelar tanda' : 'Salir' }}</button>
    </div>
    <ShareQr v-if="group.status === 'abierta'" :title="group.name" />
    <form v-if="!joined && group.status === 'abierta' && page.props.auth.roles.some(r => ['estudiante', 'persona'].includes(r))" @submit.prevent="join.post(`/tandas/${group.slug}/unirme`)">
      <label class="row"><input v-model="join.accept" type="checkbox" required style="width:auto"> Leí y acepto las reglas y las cuotas</label>
      <button :disabled="join.processing">Unirme</button>
    </form>
  </section>
  <section v-if="schedule.length">
    <h2>Calendario</h2>
    <fieldset class="methods" style="grid-template-columns:1fr 1fr" v-if="joined"><legend>Pagar mis cuotas con</legend>
      <label class="ticket"><input v-model="pay.channel" type="radio" value="qr"><b>QR</b><span>CoDi</span></label>
      <label class="ticket"><input v-model="pay.channel" type="radio" value="push"><b>Push</b><span>Aviso a tu celular</span></label>
    </fieldset>
    <label v-if="joined && pay.channel === 'push'">Celular ligado a CoDi<input v-model="pay.phone" pattern="[0-9]{10}"></label>
    <div v-for="s in schedule" :key="s.round" class="payment">
      <b>Ronda {{ s.round }} · {{ s.due }}</b>
      <div v-for="q in s.quotas" :key="q.id" class="row apart" style="margin-top:8px">
        <span>{{ q.who }} <span class="chip" :class="chip(q.status)">{{ q.status }}</span></span>
        <button v-if="q.mine && q.status !== 'pagada' && group.status === 'activa'" type="button" style="width:auto" :disabled="pay.processing" @click="pay.post(`/cuotas/${q.id}/pagar`)">Pagar {{ money(group.quota) }}</button>
      </div>
    </div>
  </section>
</template>
