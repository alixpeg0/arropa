<script setup>
import { reactive } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { money } from '../money'
import ReportForm from '../Components/ReportForm.vue'
const props = defineProps({ stats: Object, campaigns: Array, students: Array, transactions: Array, webhooks: Number })
const accounts = reactive(Object.fromEntries(props.campaigns.map(c => [c.slug, c.account ?? ''])))
const setCampaign = (c, status) => router.post(`/admin/campanas/${c.slug}`, { status, account: accounts[c.slug] || null }, { preserveScroll: true })
const setStudent = (s, verification) => router.post(`/admin/estudiantes/${s.id}`, { verification }, { preserveScroll: true })
</script>
<template>
  <Head title="Administración" />
  <h1>Administración</h1>
  <div class="stats">
    <div class="stat main"><small>RECAUDADO</small><strong>{{ money(stats.collected) }}</strong><span>{{ stats.contributions }} aportaciones</span></div>
    <div class="stat"><small>ESTUDIANTES</small><strong>{{ stats.students }}</strong><span>{{ stats.successful }} metas logradas</span></div>
    <div class="stat"><small>ACTIVAS</small><strong>{{ stats.active }}</strong><span>{{ stats.average }}% promedio · {{ webhooks }} webhooks</span></div>
  </div>
  <ReportForm />
  <section><h2>Campañas</h2>
    <div v-for="c in campaigns" :key="c.slug" class="payment">
      <div class="row apart"><img class="thumb" :src="c.cover" alt=""><b>{{ c.title }} · {{ c.student }}</b><span class="chip">{{ c.status }}</span></div>
      <p><a v-for="d in c.documents" :key="d.id" :href="`/admin/documentos/${d.id}`"><ArropaIcon name="file" /> {{ d.original_name }} </a></p>
      <div class="row">
        <input v-model="accounts[c.slug]" placeholder="ID de cuenta Pey del beneficiario (opcional)" style="flex:1;min-width:220px">
        <button @click="setCampaign(c, 'activa')">Autorizar</button>
        <button class="light" @click="setCampaign(c, 'rechazada')">Rechazar</button>
        <button class="light" @click="setCampaign(c, 'cerrada')">Cerrar</button>
      </div>
    </div>
  </section>
  <section><h2>Estudiantes por verificar</h2>
    <div v-for="s in students" :key="s.id" class="row apart payment">
      <div><b>{{ s.name }}</b><br>{{ s.institution }} {{ s.enrollment }} <a v-for="d in s.documents" :key="d.id" :href="`/admin/documentos/${d.id}`"><ArropaIcon name="file" /> {{ d.original_name }} </a></div>
      <div class="row"><button @click="setStudent(s, 'verificado')">Verificar</button><button class="light" @click="setStudent(s, 'rechazado')">Rechazar</button></div>
    </div>
    <p v-if="!students.length">No hay pendientes.</p>
  </section>
  <section><h2>Transacciones confirmadas</h2>
    <div class="scroll"><table><tr v-for="t in transactions" :key="t.id"><td>{{ t.date }}</td><td>{{ t.campaign }}</td><td>{{ money(t.amount) }}</td><td>{{ t.via }}</td><td>{{ t.id }}</td></tr></table></div>
    <p v-if="!transactions.length">Aún no hay pagos confirmados.</p>
  </section>
</template>
