<script setup>
import { Head, useForm } from '@inertiajs/vue3'
defineProps({ categories: Array })
const today = new Date().toLocaleDateString('en-CA')
const form = useForm({ title: '', description: '', campaign_category_id: '', goal_amount: '', min_amount: '10',
  starts_at: today, ends_at: '', cover: null, document: null })
</script>
<template>
  <Head title="Crear campaña" />
  <section class="single">
    <h2>Crear campaña</h2>
    <form @submit.prevent="form.post('/campanas')">
      <label>Nombre<input v-model="form.title" maxlength="120" required></label>
      <label>Descripción<textarea v-model="form.description" maxlength="3000" required></textarea></label>
      <label>Categoría<select v-model="form.campaign_category_id" required><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select></label>
      <label>Meta en MXN<input v-model="form.goal_amount" type="number" min="1" step=".01" required></label>
      <label>Aportación mínima<input v-model="form.min_amount" type="number" min=".01" step=".01" required></label>
      <label>Inicio<input v-model="form.starts_at" type="date" :min="today" required></label>
      <label>Fecha límite<input v-model="form.ends_at" type="date" :min="form.starts_at" required></label>
      <label>Portada (opcional)<input type="file" accept="image/*" @input="form.cover = $event.target.files[0]"></label>
      <label>Documento que justifica (PDF o imagen)<input type="file" accept=".pdf,image/*" required @input="form.document = $event.target.files[0]"></label>
      <button :disabled="form.processing">Enviar a autorización</button>
    </form>
  </section>
</template>
