<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3'
const props = defineProps({ profile: Object, documents: Array })
const form = useForm({ phone: usePage().props.auth.phone ?? '', study_city: props.profile?.study_city ?? '', document: null })
</script>
<template>
  <Head title="Perfil" />
  <section class="single">
    <h2>{{ $page.props.auth.name }}</h2>
    <template v-if="profile"><p>{{ profile.institution.name }} · de {{ profile.origin_city }} · verificación: <b>{{ profile.verification }}</b></p></template>
    <form @submit.prevent="form.post('/perfil')">
      <label>Teléfono<input v-model="form.phone" pattern="[0-9]{10}" required></label>
      <template v-if="profile">
        <label>Ciudad donde estudias<input v-model="form.study_city"></label>
        <label>Identificación o constancia<input type="file" accept=".pdf,image/*" @input="form.document = $event.target.files[0]"></label>
        <p v-for="d in documents" :key="d.id"><ArropaIcon name="file" /> {{ d.original_name }}</p>
      </template>
      <button :disabled="form.processing">Guardar</button>
    </form>
  </section>
</template>
