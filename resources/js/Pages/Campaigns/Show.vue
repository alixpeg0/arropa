<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { money } from '../../money'
import ShareQr from '../../Components/ShareQr.vue'
const props = defineProps({ campaign: Object, contributions: Array, canPay: Boolean, idempotencyKey: String, canEdit: Boolean })
const photo = useForm({ cover: null })
const upload = e => { photo.cover = e.target.files[0]; if (photo.cover) photo.post(`/campanas/${props.campaign.slug}/portada`, { preserveScroll: true, onFinish: () => e.target.value = '' }) }
const page = usePage()
const form = useForm({ amount: props.campaign.min, channel: 'qr', phone: page.props.auth?.phone ?? '', idempotency_key: props.idempotencyKey })
const pay = () => form.post(`/campanas/${props.campaign.slug}/aportar`)
const share = async () => {
  if (navigator.share) return navigator.share({ title: props.campaign.title, url: location.href }).catch(() => {})
  await navigator.clipboard.writeText(location.href)
  alert('Enlace copiado')
}
</script>
<template>
  <Head :title="campaign.title" />
  <div class="grid">
    <div>
      <section class="trip">
        <figure class="foto" v-if="campaign.cover"><div><img :src="campaign.cover" :alt="campaign.title"></div>
          <figcaption v-if="campaign.credit"><b>{{ campaign.credit.name }}</b><a :href="campaign.credit.page" target="_blank" rel="noopener">Foto: {{ campaign.credit.author }} · {{ campaign.credit.license }}</a></figcaption></figure>
        <div class="row" style="margin-top:16px"><span class="chip">{{ campaign.category }}</span><span class="chip" :class="campaign.open ? 'Confirmada' : 'Rechazada'">{{ campaign.open ? 'Abierta' : campaign.status === 'pendiente' ? 'Por autorizar' : 'No disponible' }}</span></div>
        <h2>{{ campaign.title }}</h2><p>Beneficiario: {{ campaign.student }} · {{ campaign.starts }} a {{ campaign.ends }}</p>
        <p style="white-space:pre-line">{{ campaign.description }}</p>
        <div class="bar"><i :class="{ done: campaign.percent >= 100 }" :style="{ width: campaign.percent + '%' }"></i></div>
        <p><b>{{ money(campaign.collected) }}</b> de {{ money(campaign.goal) }} · {{ campaign.percent }}% · {{ campaign.count }} aportaciones</p>
        <button type="button" class="light" style="width:auto" @click="share">Compartir campaña</button>
        <label v-if="canEdit"><ArropaIcon name="camera" /> {{ photo.processing ? 'Subiendo…' : 'Agregar o cambiar imagen (máx. 5 MB)' }}<input type="file" accept="image/jpeg,image/png,image/webp" :disabled="photo.processing" @change="upload"></label>
        <ShareQr v-if="campaign.status === 'activa'" :title="campaign.title" />
      </section>
      <section>
        <h2>Transparencia</h2>
        <div class="scroll"><table>
          <tr v-for="(x, i) in contributions" :key="i"><td>{{ x.who }}</td><td>{{ money(x.amount) }}</td><td>{{ x.date }}</td><td>{{ x.source === 'pey' ? 'Confirmado por Pey' : 'Registro anterior (manual)' }}</td></tr>
        </table></div>
        <p v-if="!contributions.length">Aún no hay aportaciones.</p>
      </section>
    </div>
    <section>
      <h2>Aportar</h2>
      <template v-if="!campaign.open"><p>Esta campaña no recibe aportaciones por ahora.</p></template>
      <template v-else-if="!page.props.auth"><p>Inicia sesión para aportar.</p><Link href="/entrar" class="button">Entrar</Link></template>
      <p v-else-if="!canPay">Los cobros no están configurados.</p>
      <form v-else @submit.prevent="pay">
        <p><b>Cobro real</b> por CoDi mediante Pey.</p>
        <label>Cantidad en MXN<input v-model="form.amount" type="number" :min="campaign.min" step=".01" required></label>
        <fieldset class="methods" style="grid-template-columns:1fr 1fr"><legend>¿Cómo quieres pagar?</legend>
          <label class="ticket"><input v-model="form.channel" type="radio" value="qr"><b>QR</b><span>Escanéalo en tu banco</span></label>
          <label class="ticket"><input v-model="form.channel" type="radio" value="push"><b>Push</b><span>Aviso a tu celular</span></label>
        </fieldset>
        <label v-if="form.channel === 'push'">Celular ligado a CoDi<input v-model="form.phone" pattern="[0-9]{10}" required></label>
        <button :disabled="form.processing">{{ form.processing ? 'Creando cobro…' : 'Generar cobro CoDi' }}</button>
      </form>
    </section>
  </div>
</template>
