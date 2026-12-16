<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import Mascot from './Mascot.vue'
import advantages from './peyAdvantages'

const page = usePage()
const open = ref(false)
const topic = ref('hola')
const typed = ref('')
const nudge = ref(false)

const greeting = computed(() => {
  const url = page.url
  if (url.startsWith('/pagos')) return 'Ya casi. Paga en tu banco y yo estaré pendiente de lo que responda Pey.'
  if (url.startsWith('/campanas/crear')) return 'Cuenta para qué es y adjunta tu documento. Una historia clara anima a ayudar.'
  if (url.startsWith('/campanas/')) return 'Puedes aportar con QR o con un aviso a tu celular. ¿Te explico?'
  if (url.startsWith('/tandas')) return 'En una tanda todos acuerdan cuota y fechas. Sin intereses ni ganancias.'
  return '¡Hola! Soy Arro. ¿En qué te ayudo?'
})
const topics = {
  pedir: { icon: 'create', label: 'Pedir apoyo', text: 'Crea tu cuenta, publica tu necesidad con un documento y, cuando la autoricen, comparte tu enlace o tu QR.', link: ['/registro', 'Crear cuenta'], auth: ['/campanas/crear', 'Crear campaña'] },
  apoyar: { icon: 'heart', label: 'Quiero apoyar', text: 'Elige una campaña, escribe la cantidad y genera tu cobro CoDi. Pagas desde tu banco.', link: ['/campanas', 'Ver campañas'] },
  pey: { icon: 'bolt', label: '¿Por qué Pey?', text: '¡Esto es lo que ganas al pagar con Pey!' },
  tandas: { icon: 'group', label: 'Tandas', text: 'Junten dinero en grupo: cuota, calendario y avisos. Cada quien acepta las reglas antes de entrar.', link: ['/tandas', 'Ir a tandas'] },
}
const message = computed(() => topics[topic.value]?.text ?? greeting.value)
const action = computed(() => {
  const t = topics[topic.value]
  return t && (page.props.auth ? t.auth ?? t.link : t.link)
})

// Texto que se escribe poco a poco.
let timer
watch([message, open], () => {
  clearInterval(timer)
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return typed.value = message.value
  let n = 0
  typed.value = ''
  timer = setInterval(() => {
    typed.value = message.value.slice(0, n += 2)
    if (n >= message.value.length) clearInterval(timer)
  }, 28)
}, { immediate: true })
watch(() => page.url, () => { topic.value = 'hola'; open.value = false })

let wake
onMounted(() => wake = setTimeout(() => nudge.value = !open.value, 2500))
onUnmounted(() => { clearInterval(timer); clearTimeout(wake) })
const toggle = () => { open.value = !open.value; nudge.value = false; topic.value = 'hola' }
</script>
<template>
  <div class="assistant" :class="{ open }" @keydown.esc="open = false">
    <transition name="pop">
      <div v-if="open" class="assistant-panel" role="dialog" aria-label="Asistente Arro">
        <button type="button" class="assistant-close" aria-label="Cerrar asistente" @click="open = false"><ArropaIcon name="close" /></button>
        <p class="bubble" aria-live="polite">{{ typed }}<span v-if="typed.length < message.length" class="caret">▍</span></p>
        <ul v-if="topic === 'pey'" class="perks">
          <li v-for="(a, i) in advantages" :key="a.title" :style="{ animationDelay: i * 0.25 + 's' }"><b><ArropaIcon :name="a.icon" /></b><span><strong>{{ a.title }}</strong>{{ a.text }}</span></li>
        </ul>
        <Link v-if="action" :href="action[0]" class="button">{{ action[1] }} <ArropaIcon name="right" /></Link>
        <div class="assistant-options">
          <button v-for="(t, key) in topics" :key="key" type="button" class="light" :aria-pressed="topic === key" @click="topic = key"><ArropaIcon :name="t.icon" /> {{ t.label }}</button>
        </div>
      </div>
    </transition>
    <button v-if="!open && nudge" type="button" class="assistant-nudge" @click="toggle"><ArropaIcon name="chat" /> ¿Te ayudo?</button>
    <button type="button" class="assistant-face" :aria-expanded="open" aria-label="Abrir asistente" @click="toggle"><Mascot /></button>
  </div>
</template>
