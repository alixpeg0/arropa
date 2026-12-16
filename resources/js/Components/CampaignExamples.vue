<script setup>
import { computed, onMounted, ref } from 'vue'
import QrButton from './QrButton.vue'
import { money } from '../money'
import { examples } from '../campaignExamples'
import { icons } from '../categoryIcons'

const props = defineProps({ categories: Array, filters: Object, photos: Object })
// Foto ilustrativa por categoría (la misma que usan las campañas reales).
const photoKey = c => 'cat-' + ({ 'Alimentación': 'comida', 'Hospedaje': 'hogar', 'Renta': 'hogar', 'Gastos familiares': 'hogar', 'Salud': 'salud',
  'Material educativo': 'estudios', 'Inscripciones': 'estudios', 'Congresos académicos': 'congreso', 'Competencias': 'deporte',
  'Transporte': 'transporte', 'Intercambios estudiantiles': 'transporte', 'Servicios básicos': 'servicios' }[c] ?? 'apoyo')
const normalize = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim()
const shown = computed(() => {
  const selected = props.categories.find(c => String(c.id) === String(props.filters.category))
  const q = normalize(props.filters.q || '')
  return examples.filter(e => (!props.filters.category || selected?.name === e.category) &&
    normalize([e.category, e.title, e.story].join(' ')).includes(q))
})
const dialog = ref(null)
const current = ref(null)
const people = ref(1)
function preview(example) {
  current.value = example
  people.value = example.people
  dialog.value.showModal()
}
// El QR de un ejemplo abre su simulación (no es un cobro).
const slug = e => normalize(e.category).replace(/\s+/g, '-')
onMounted(() => {
  const wanted = examples.find(e => slug(e) === new URLSearchParams(location.search).get('ejemplo'))
  if (wanted) preview(wanted)
})
</script>

<template>
  <div v-if="shown.length" id="ejemplos">
    <h2>Ejemplos de campañas</h2>
    <p>Historias ficticias para inspirarte. Puedes simular aportaciones sin enviar dinero.</p>
    <div class="cards">
      <article v-for="e in shown" :key="e.category" class="sample">
        <figure class="sample-photo">
          <img :src="`/img/${photoKey(e.category)}.jpg`" :alt="`Foto ilustrativa: ${e.category}`" loading="lazy">
          <figcaption v-if="photos?.[photoKey(e.category)]"><a :href="photos[photoKey(e.category)].page" target="_blank" rel="noopener">Foto ilustrativa: {{ photos[photoKey(e.category)].author }} · {{ photos[photoKey(e.category)].license }}</a></figcaption>
        </figure>
        <div class="sample-head">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons[e.category]"/></svg>
          {{ e.category }}
        </div>
        <h3>{{ e.title }}</h3>
        <p>{{ e.story }}</p>
        <div class="sample-total">Meta de ejemplo <b>{{ money(e.goal) }} MXN</b></div>
        <div class="sample-actions">
          <button type="button" aria-haspopup="dialog" @click="preview(e)">Simular aportes <ArropaIcon name="right" /></button>
          <QrButton :title="e.title" :url="`/campanas?ejemplo=${slug(e)}`" text="Escanea para ver este ejemplo. Es ficticio y no recibe pagos." />
        </div>
      </article>
    </div>
    <dialog ref="dialog" aria-labelledby="example-title" @click.self="dialog.close()">
      <div v-if="current" class="sheet">
        <button type="button" class="close-example" aria-label="Cerrar ejemplo" autofocus @click="dialog.close()"><ArropaIcon name="close" /></button>
        <small>EJEMPLO · {{ current.category }}</small>
        <h2 id="example-title">{{ current.title }}</h2>
        <p>{{ current.story }}</p>
        <dl>
          <div v-for="[item, amount] in current.costs" :key="item"><dt>{{ item }}</dt><dd>{{ money(amount) }}</dd></div>
          <div><dt>Meta en MXN</dt><dd>{{ money(current.goal) }}</dd></div>
        </dl>
        <label for="example-people">¿Entre cuántas personas? <b>{{ people }}</b></label>
        <input id="example-people" type="range" min="1" max="100" v-model.number="people">
        <output for="example-people">{{ money(current.goal / people) }} MXN <span>por persona, aproximadamente</span></output>
        <p class="example-note">Simulación de un solo aporte por persona. Este ejemplo no recibe pagos.</p>
      </div>
    </dialog>
  </div>
</template>

<style scoped>
#ejemplos{margin:32px 0;scroll-margin-top:110px}
#ejemplos>p{margin:8px 0 20px}
.sample-photo{margin:-23px -23px 16px;position:relative;border-radius:19px 19px 0 0;overflow:hidden}
.sample-photo img{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;transition:transform .4s steps(5)}
.sample:hover .sample-photo img{transform:scale(1.07)}
.sample-photo figcaption{position:absolute;inset:auto 0 0;padding:18px 10px 5px;text-align:right;background:linear-gradient(transparent,#0b2328cc)}
.sample-photo a{color:#fff;font-size:10px;font-weight:400}
.sample{display:flex;flex-direction:column;padding:23px;border-radius:20px;background:#fff;box-shadow:0 8px 22px #10294a0d;border:1px solid #d8e3ea}
.sample-head{display:flex;align-items:center;gap:10px;font-size:14px;font-weight:750;color:#06676e}
.sample-head svg{background:#d9f7f1;border-radius:13px;padding:9px;width:44px;height:44px;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;fill:none;flex:none}
.sample:nth-child(3n+2) .sample-head svg{color:#89500a;background:#fff0cc}
.sample:nth-child(3n) .sample-head svg{color:#3f5c99;background:#e6efff}
.sample h3{line-height:1.2;font-size:22px;letter-spacing:-.5px;margin:17px 0 8px}
.sample p,.sheet p{font-size:15px;margin:0 0 18px;color:#42596b}
.sample-total,.sheet dl div,.sheet label{display:flex;justify-content:space-between;align-items:center;gap:8px}
.sample-total{margin-top:auto;flex-wrap:wrap;border-top:1px dashed #bdd2df;padding:16px 0;font-size:14px}
.sample-total b{font-size:16px}
.sample-actions{display:flex;gap:10px}
.sample-actions>button:first-child{flex:1;min-width:0;font-size:14px;padding:12px 8px}
dialog{margin:auto;padding:0;border:0;border-radius:22px;background:white;color:var(--ink);width:min(94vw,490px);max-height:90dvh;overscroll-behavior:contain}
dialog::backdrop{background:#092943aa;backdrop-filter:blur(4px)}
.sheet{padding:clamp(20px,5vw,32px)}
.sheet small{display:block;padding-right:38px;color:#076c71;letter-spacing:1px}
.sheet h2{font-size:26px;margin:16px 0 10px}
.close-example{width:34px;height:34px;position:absolute;right:15px;top:15px;padding:0;background:#edf4f8;color:var(--ink);border:0;box-shadow:none;font-size:21px}
.sheet dl div{padding:7px 0;font-size:15px}
.sheet dl div:last-child{font-weight:bold;border-top:1px solid #d7e4ed}
.sheet label{margin:18px 0 0}
.sheet input{accent-color:var(--teal);padding:0;height:30px;cursor:pointer}
.sheet output{display:block;border-radius:14px;padding:14px;background:#103953;color:#fff;text-align:center;font-size:25px;font-weight:800}
.sheet output span{display:block;font-size:14px;font-weight:400}
.sheet .example-note{margin:12px 0 0;font-size:13px}
:global(body:has(#ejemplos dialog[open])){overflow:hidden}
@media(prefers-reduced-motion:no-preference){
dialog[open]{animation:show-example .24s ease-out}
@keyframes show-example{from{opacity:0;transform:translateY(16px)}}
}
</style>