<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3'
import CampaignCard from '../Components/CampaignCard.vue'
import { money } from '../money'
import PushButton from '../Components/PushButton.vue'
defineProps({ summary: Object, campaigns: Array, payments: Array, alerts: Array })
const student = usePage().props.auth.roles.some(r => ['estudiante', 'persona'].includes(r))
</script>
<template>
  <Head title="Mi panel" />
  <div class="row apart"><h1>Mi panel</h1><Link v-if="student" href="/campanas/crear" class="button">＋ Crear campaña</Link></div>
  <PushButton />
  <div class="stats" v-if="student || campaigns.length">
    <div class="stat main"><small>TOTAL RECAUDADO</small><strong>{{ money(summary.collected) }}</strong><span>de {{ money(summary.goal) }}</span></div>
    <div class="stat"><small>AVANCE</small><strong>{{ summary.goal ? Math.floor(summary.collected * 100 / summary.goal) : 0 }}%</strong><span>{{ summary.active }} campañas activas</span></div>
    <div class="stat"><small>COLABORADORES</small><strong>{{ summary.collaborators }}</strong><span>personas</span></div>
  </div>
  <section v-if="alerts.length"><h2>Notificaciones</h2><p v-for="a in alerts" :key="a.id"><Link :href="a.url">{{ a.message }}</Link></p></section>
  <div class="cards" style="margin-bottom:22px"><CampaignCard v-for="c in campaigns" :key="c.slug" :campaign="c" /></div>
  <section><h2>Mis pagos</h2>
    <div class="scroll"><table><tr v-for="p in payments" :key="p.reference"><td>{{ p.date }}</td><td><Link :href="`/pagos/${p.reference}`">{{ p.campaign }}</Link></td><td>{{ money(p.amount) }}</td><td>{{ p.channel }}</td><td>{{ p.status }}</td></tr></table></div>
    <p v-if="!payments.length">Aún no has hecho aportaciones. <Link href="/campanas">Explora campañas</Link></p>
  </section>
</template>
