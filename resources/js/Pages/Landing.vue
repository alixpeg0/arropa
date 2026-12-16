<script setup>
import { Head, Link } from '@inertiajs/vue3'
import CampaignCard from '../Components/CampaignCard.vue'
import { money } from '../money'
import advantages from '../Components/peyAdvantages'
defineProps({ campaigns: Array, stats: Object })
</script>
<template>
  <Head title="Inicio" />
  <section class="scene" style="padding:44px 8%">
    <small>APOYO ENTRE TODOS · COBROS CON PEY</small>
    <h1><span>Lejos de casa,</span><span><em>nunca solo.</em></span></h1>
    <p style="color:#dcecf5;max-width:520px">Para estudiantes foráneos y para cualquier persona que necesite una mano: renta, comida, salud, transporte o estudios. Cobros CoDi con Pey y cuentas claras.</p>
    <div class="row"><Link href="/registro" class="button">Crear mi campaña</Link><Link href="/campanas" class="button">Quiero apoyar</Link></div>
  </section>
  <section class="why-pey">
    <small>ASÍ SE PAGA</small>
    <h2>Ventajas de pagar con Pey</h2>
    <ul>
      <li v-for="(a, i) in advantages" :key="a.title" :style="{ animationDelay: i * 0.2 + 's' }"><b>{{ a.icon }}</b><strong>{{ a.title }}</strong><span>{{ a.text }}</span></li>
    </ul>
    <p>Pey puede aplicar comisiones; consúltalas en pey.mx antes de cobrar.</p>
  </section>
  <div class="stats">
    <div class="stat main"><small>RECAUDADO</small><strong>{{ money(stats.collected) }}</strong><span>{{ stats.contributions }} aportaciones</span></div>
    <div class="stat"><small>CAMPAÑAS ACTIVAS</small><strong>{{ stats.active }}</strong><span>{{ stats.average }}% de avance promedio</span></div>
    <div class="stat"><small>ESTUDIANTES</small><strong>{{ stats.students }}</strong><span>{{ stats.successful }} metas logradas</span></div>
  </div>
  <div class="cards"><CampaignCard v-for="c in campaigns" :key="c.slug" :campaign="c" /></div>
</template>
