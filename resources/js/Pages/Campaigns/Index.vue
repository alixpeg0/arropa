<script setup>
import { reactive } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import CategoryPicker from '../../Components/CategoryPicker.vue'
import CampaignExamples from '../../Components/CampaignExamples.vue'
import TripExamples from '../../Components/TripExamples.vue'
import CampaignCard from '../../Components/CampaignCard.vue'
const props = defineProps({ campaigns: Array, trips: Array, categories: Array, filters: Object, selectedTrip: String, photos: Object })
const f = reactive({ q: props.filters.q ?? '', category: props.filters.category ?? '' })
const pick = id => { f.category = id; search() }
const search = () => router.get('/campanas', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true })
</script>
<template>
  <Head title="Explorar campañas" />
  <h1>Explorar campañas</h1>
  <form class="campaign-search" @submit.prevent="search">
    <input v-model="f.q" placeholder="Buscar campañas" aria-label="Buscar campañas" maxlength="80" type="search">
    <CategoryPicker :categories="categories" :value="f.category" @select="pick" />
    <button style="width:auto">Buscar</button>
  </form>
  <a v-if="campaigns.length && !filters.q" href="#ejemplos" style="display:inline-block;margin-bottom:18px">Ver ejemplos de campañas <ArropaIcon name="down" /></a>
  <div class="cards"><CampaignCard v-for="c in campaigns" :key="c.slug" :campaign="c" /></div>
  <p v-if="!campaigns.length && !trips?.length">No hay campañas activas con ese filtro.</p>
  <TripExamples :trips="trips" :selected="selectedTrip" />
  <CampaignExamples :photos="photos" :categories="categories" :filters="filters" />
</template>

<style scoped>
.campaign-search{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:14px;align-items:center;margin-bottom:22px}
.campaign-search>input{margin:0;min-width:0;height:52px}
@media(max-width:760px){
  .campaign-search{grid-template-columns:minmax(0,1fr) auto;gap:10px}
  .campaign-search>input{grid-column:1/-1}
  .campaign-search>button:last-child{padding-inline:12px}
}
@media(max-width:380px){
  .campaign-search{grid-template-columns:1fr}
}
</style>