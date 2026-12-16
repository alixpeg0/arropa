<script setup>
import { Head, useForm } from '@inertiajs/vue3'
const form = useForm({ role: 'estudiante', name: '', email: '', phone: '', password: '', password_confirmation: '',
  institution: '', enrollment: '', origin_city: '', study_city: '', photo: null })
</script>
<template>
  <Head title="Registro" />
  <section class="single">
    <h2>Crear cuenta</h2>
    <form @submit.prevent="form.post('/registro')">
      <label>Quiero<select v-model="form.role"><option value="estudiante">Recibir apoyo (estudiante foráneo)</option><option value="persona">Recibir apoyo (otra necesidad)</option><option value="colaborador">Apoyar (colaborador)</option></select></label>
      <label>Nombre completo<input v-model="form.name" required></label>
      <label>Correo<input v-model="form.email" type="email" required><span class="field-error">{{ form.errors.email }}</span></label>
      <label>Teléfono (10 dígitos)<input v-model="form.phone" inputmode="numeric" pattern="[0-9]{10}" required></label>
      <label>Contraseña (mínimo 10)<input v-model="form.password" type="password" minlength="10" required></label>
      <label>Repite la contraseña<input v-model="form.password_confirmation" type="password" required></label>
      <template v-if="form.role === 'estudiante'">
        <label>Institución educativa<input v-model="form.institution" required></label>
        <label>Matrícula (opcional)<input v-model="form.enrollment"></label>
        <label>Ciudad de origen<input v-model="form.origin_city" required></label>
        <label>Ciudad donde estudias<input v-model="form.study_city" required></label>
      </template>
      <label>Fotografía (opcional)<input type="file" accept="image/*" @input="form.photo = $event.target.files[0]"></label>
      <button :disabled="form.processing">Crear cuenta</button>
    </form>
  </section>
</template>
