<script setup>
import { ref, nextTick, watch } from 'vue'
import { money } from '../money'
import QrButton from './QrButton.vue'

const props = defineProps({ trips: Array, selected: String })
const dialog = ref(null)
const active = ref(null)
const date = iso => iso.split('-').reverse().join('/')
const percent = trip => Math.floor(100 * trip.collected / trip.goal)
async function show(trip) {
  active.value = trip
  await nextTick()
  dialog.value?.showModal()
}
watch(() => [props.trips, props.selected], () => {
  const trip = props.trips?.find(item => item.slug === props.selected)
  if (trip) show(trip)
}, { immediate: true })
</script>

<template>
  <div v-if="trips?.length" class="trip-samples" id="viajes">
    <h2>Viajes de ejemplo</h2>
    <p>Así avanza una colecta. Los montos son simulados y no se incluyen en la recaudación real.</p>
    <div class="cards">
      <section v-for="trip in trips" :key="trip.slug" class="trip">
        <figure class="foto">
          <div><img :src="'/img/'+trip.slug+'.jpg'" :alt="trip.title"></div>
          <figcaption v-if="trip.credit"><a :href="trip.credit.page" target="_blank" rel="noopener">Foto: {{ trip.credit.author }} · {{ trip.credit.license }}</a></figcaption>
        </figure>
        <div class="row badges"><span class="chip">Ejemplo · {{ trip.category }}</span><b>{{ percent(trip) }} %</b></div>
        <h3>{{ trip.title }}</h3>
        <p>{{ trip.purpose }}</p>
        <div class="bar"><i :class="{done: percent(trip) === 100}" :style="{width: percent(trip)+'%'}"></i></div>
        <p><strong>{{ money(trip.collected) }}</strong> de {{ money(trip.goal) }} MXN</p>
        <div class="actions">
          <button type="button" aria-haspopup="dialog" @click="show(trip)">Ver ejemplo <ArropaIcon name="right" /></button>
          <QrButton :title="trip.title" :url="'/campanas?viaje='+trip.slug" text="Escanea para ver este viaje de ejemplo."/>
        </div>
      </section>
    </div>
    <dialog ref="dialog" aria-labelledby="trip-title" @click.self="dialog.close()">
      <div v-if="active" class="sheet">
        <button type="button" aria-label="Cerrar viaje" class="dismiss" @click="dialog.close()"><ArropaIcon name="close" /></button>
        <small>VIAJE DE EJEMPLO</small>
        <h2 id="trip-title">{{ active.title }}</h2>
        <p>{{ active.purpose }} · {{ date(active.starts) }} al {{ date(active.ends) }}</p>
        <h3>{{ active.contributions.length }} aportaciones simuladas</h3>
        <div v-for="(item, i) in active.contributions" :key="i" class="amount">
          <span>{{ date(item.date) }}</span><b>{{ money(item.amount) }}</b>
        </div>
        <div class="total-example">{{ money(active.collected) }} de {{ money(active.goal) }} MXN · {{ percent(active) }} %</div>
        <p>{{ active.collected >= active.goal ? '¡Meta alcanzada!' : 'Faltan '+money(active.goal-active.collected)+' MXN para la meta.' }} Este ejemplo no recibe pagos.</p>
      </div>
    </dialog>
  </div>
</template>

<style scoped>
.trip-samples{margin:30px 0;scroll-margin-top:110px}
.trip-samples>p{margin:0 0 18px}
.badges,.amount,.actions{display:flex;justify-content:space-between;align-items:center;gap:10px}
.badges{margin:16px 0 10px;color:#08716f}
.trip-samples h3{font-size:24px;letter-spacing:-.6px}
.trip-samples p{margin-top:7px}
.actions>button:first-child{flex:1;min-width:0;font-size:14px;padding:12px 6px}
dialog{margin:auto;border:none;border-radius:22px;background:white;color:var(--ink);width:min(94vw,460px);max-height:90dvh;padding:0}
dialog::backdrop{background:#10294aaa;backdrop-filter:blur(5px)}
.sheet{padding:26px}
.sheet h3{font-size:18px;margin:22px 0 10px}
.sheet p{font-size:14px}
.dismiss{position:absolute;right:14px;top:14px;width:36px;height:36px;padding:0;background:#eef4f8;color:var(--ink);border:0;box-shadow:none}
.amount{padding:10px 0;border-top:1px solid #d9e7ea}
.total-example{margin:12px 0;padding:15px;border-radius:12px;color:white;background:#105b65;font-weight:bold}
</style>