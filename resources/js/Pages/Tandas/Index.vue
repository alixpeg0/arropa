<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { money } from '../../money'
defineProps({ groups: Array })
const student = usePage().props.auth.roles.some(r => ['estudiante', 'persona'].includes(r))
const today = new Date().toLocaleDateString('en-CA')
const form = useForm({ name: '', goal_amount: '', members_count: 5, every_days: 15, quota_amount: '', starts_at: today,
  rules: 'Cada participante paga su cuota antes de la fecha del calendario. Una cuota vencida se marca como atrasada. No hay intereses ni ganancias.', accept: false })
</script>
<template>
  <Head title="Tandas" />
  <h1>Tandas</h1>
  <div class="grid">
    <div>
      <section v-for="g in groups" :key="g.slug">
        <span class="chip">{{ g.status }}</span>
        <h2>{{ g.name }}</h2>
        <p>{{ g.members_count }} participantes · {{ money(g.quota_amount) }} cada {{ g.every_days }} días</p>
        <Link class="button" :href="`/tandas/${g.slug}`">Ver tanda <ArropaIcon name="right" /></Link>
      </section>
      <section v-if="!groups.length"><p>Aún no participas en ninguna tanda. Pide el enlace a quien la organiza o crea una.</p></section>
    </div>
    <section v-if="student">
      <h2>Nueva tanda</h2>
      <form @submit.prevent="form.post('/tandas')">
        <label>Nombre<input v-model="form.name" required maxlength="120"></label>
        <label>Objetivo en MXN<input v-model="form.goal_amount" type="number" min="1" step=".01" required></label>
        <label>Participantes<input v-model="form.members_count" type="number" min="2" max="50" required></label>
        <label>Cuota por participante<input v-model="form.quota_amount" type="number" min=".01" step=".01" required></label>
        <label>Frecuencia<select v-model="form.every_days"><option :value="7">Cada 7 días</option><option :value="15">Cada 15 días</option><option :value="30">Cada 30 días</option></select></label>
        <label>Fecha de inicio<input v-model="form.starts_at" type="date" :min="today" required></label>
        <label>Reglas<textarea v-model="form.rules" required></textarea></label>
        <label class="row"><input v-model="form.accept" type="checkbox" required style="width:auto"> Acepto las reglas</label>
        <button :disabled="form.processing">Crear tanda</button>
      </form>
    </section>
  </div>
</template>
