<script setup>
import { Head, Link } from '@inertiajs/vue3'
import SupportMark from '../Components/SupportMark.vue'
import TripExamples from '../Components/TripExamples.vue'
import CampaignCard from '../Components/CampaignCard.vue'
import { money } from '../money'
import advantages from '../Components/peyAdvantages'
defineProps({ campaigns: Array, trips: Array, stats: Object })
</script>
<template>
  <Head title="Inicio" />
  <section class="scene" style="padding:44px 8%">
    <SupportMark />
    <small>APOYO ENTRE TODOS · COBROS CON PEY</small>
    <h1><span>Lejos de casa,</span><span><em>nunca solo.</em></span></h1>
    <p style="color:#dcecf5;max-width:520px">Para estudiantes foráneos y para cualquier persona que necesite una mano: renta, comida, salud, transporte o estudios. Cobros CoDi con Pey y cuentas claras.</p>
    <div class="row"><Link href="/registro" class="button"><ArropaIcon name="create" />Crear mi campaña</Link><Link href="/campanas" class="button"><ArropaIcon name="heart" />Quiero apoyar</Link></div>
    <a class="video-link" href="#video"><ArropaIcon name="play" /> Ver video explicativo <span>4 min</span></a>
  </section>
  <section id="video" class="center">
    <small>VIDEO · 4 MINUTOS</small>
    <h2>Mira cómo funciona Arropa</h2>
    <video controls playsinline aria-label="Cómo funciona Arropa" preload="none" :poster="'/video/portada.jpg'" style="display:block;width:100%;max-width:880px;margin:16px auto;border-radius:18px;aspect-ratio:16/9;background:#10294a">
      <source :src="'/video/como-funciona.mp4'" type="video/mp4">
    </video>
    <p><a href="https://github.com/alixpeg0/arropa/raw/main/docs/Arropa-como-funciona.mp4" target="_blank" rel="noopener"><ArropaIcon name="download" /> Descargar video desde GitHub</a></p>
  </section>
  <section class="why-pey">
    <small>ASÍ SE PAGA</small>
    <h2>Ventajas de pagar con Pey</h2>
    <ul>
      <li v-for="(a, i) in advantages" :key="a.title" :style="{ animationDelay: i * 0.2 + 's' }"><b><ArropaIcon :name="a.icon" /></b><strong>{{ a.title }}</strong><span>{{ a.text }}</span></li>
    </ul>
    <p>Pey puede aplicar comisiones; consúltalas en pey.mx antes de cobrar.</p>
  </section>
  <div class="stats">
    <div class="stat main"><small><ArropaIcon name="wallet" />RECAUDADO</small><strong>{{ money(stats.collected) }}</strong><span>{{ stats.contributions }} aportaciones</span></div>
    <div class="stat"><small><ArropaIcon name="flag" />CAMPAÑAS ACTIVAS</small><strong>{{ stats.active }}</strong><span>{{ stats.average }}% de avance promedio</span></div>
    <div class="stat"><small><ArropaIcon name="cap" />ESTUDIANTES</small><strong>{{ stats.students }}</strong><span>{{ stats.successful }} metas logradas</span></div>
  </div>
  <div class="cards"><CampaignCard v-for="c in campaigns" :key="c.slug" :campaign="c" /></div>
  <TripExamples :trips="trips" />
</template>
<style scoped>
.video-link{display:inline-flex;align-items:center;align-self:flex-start;gap:9px;color:white;font-size:16px;margin-top:18px;min-height:42px}
.video-link .ar-icon{color:#96f2df;width:24px;height:24px;margin:0}
.video-link span{background:#ffffff21;border:1px solid #ffffff47;padding:2px 9px;border-radius:30px;font-size:12px;white-space:nowrap}
#video{scroll-margin-top:110px}
@media(max-width:680px){.video-link{align-self:center;font-size:14px;gap:6px}#video{scroll-margin-top:12px}}
</style>
