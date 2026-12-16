<script setup>
import { Link } from '@inertiajs/vue3'
import { money } from '../money'
import QrButton from './QrButton.vue'
defineProps({ campaign: Object })
</script>
<template>
  <section class="trip">
    <figure class="foto" v-if="campaign.cover">
      <div><img :src="campaign.cover" :alt="campaign.title"></div>
      <figcaption v-if="campaign.credit"><b></b><!-- crédito obligatorio --><a :href="campaign.credit.page" target="_blank" rel="noopener">Foto: {{ campaign.credit.author }} · {{ campaign.credit.license }}</a></figcaption>
    </figure>
    <div class="row" style="margin-top:16px"><span class="chip">{{ campaign.category }}</span>
      <span v-if="campaign.status !== 'activa'" class="chip Rechazada">{{ campaign.status }}</span></div>
    <h2>{{ campaign.title }}</h2>
    <p>Por {{ campaign.student }} · hasta {{ campaign.ends }}</p>
    <div class="bar"><i :class="{ done: campaign.percent >= 100 }" :style="{ width: campaign.percent + '%' }"></i></div>
    <p><b>{{ money(campaign.collected) }}</b> de {{ money(campaign.goal) }} · {{ campaign.percent }}%</p>
    <div class="row">
      <Link class="button" :href="`/campanas/${campaign.slug}`">Ver campaña <ArropaIcon name="right" /></Link>
      <QrButton v-if="campaign.status === 'activa'" :title="campaign.title" :url="`/campanas/${campaign.slug}`" text="Escanea para abrir la campaña y apoyar." />
    </div>
  </section>
</template>
